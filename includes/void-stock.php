<?php
declare(strict_types=1);
require_once __DIR__.'/inventory.php';

// Reconstruct only deductions recorded at checkout. Product names include the size.
function snc_void_stock_lines(PDO $pdo, int $orderId, string $status, bool $lock=false): array
{
    $q=$pdo->prepare('SELECT id,menu_item_id,item_name,quantity,prepared_quantity,restored_quantity FROM order_items WHERE order_id=? ORDER BY id'.($lock?' FOR UPDATE':''));
    $q->execute([$orderId]);
    $lines=array_column($q->fetchAll(),null,'id');
    $q=$pdo->prepare("SELECT m.ingredient_id,m.base_unit,-m.quantity_delta AS sold,i.product_id,i.product_size
        FROM inventory_movements m JOIN inventory_ingredients i ON i.id=m.ingredient_id
        WHERE m.order_id=? AND m.movement_type='sale'");
    $q->execute([$orderId]);
    $sales=array_column($q->fetchAll(),null,'ingredient_id');
    $q=$pdo->prepare('SELECT * FROM order_recipe_usage WHERE order_id=?');
    $q->execute([$orderId]);
    $recipes=[];
    foreach($q as $row) $recipes[$row['menu_item_id']][$row['item_name']][]=$row;
    foreach($lines as &$line){
        $product=$line['menu_item_id'];
        $parts=[];
        $recipe=$recipes[$product][$line['item_name']]??[];
        foreach($recipe as $row){
            $id=$row['ingredient_id'];
            $per=snc_inventory_parse($row['quantity_per_item']);
            if(($sales[$id]['base_unit']??null)!==$row['base_unit'] || $row['quantity_sold']!=$line['quantity']
                || $per*$line['quantity']!==snc_inventory_parse($row['quantity_used'])){
                $parts=[];
                break;
            }
            $parts[$id]=$per;
        }
        if(!$recipe){
            foreach($sales as $id=>$sale){
                $size=$sale['product_size'];
                if($sale['product_id']!==null && $sale['product_id']==$product
                    && ($size==='' || str_ends_with($line['item_name'],' ('.$size.')'))
                    && snc_inventory_parse($sale['sold'])===1000*$line['quantity']) $parts[$id]=1000;
            }
        }
        $line['parts']=$parts;
        $line['sales']=$sales;
        $line['max']=$parts && in_array($status,['pending','preparing'],true)
            ? max(0,$line['quantity']-$line['prepared_quantity']-$line['restored_quantity']) : 0;
    }
    return $lines;
}

function snc_restore_void_stock(PDO $pdo,array $order,array $actor,array $data): int
{
    if(!$pdo->inTransaction()) throw new LogicException('Stock return requires the approval transaction.');
    $action=$data['inventory_action']??'keep';
    if($action==='keep') return 0;
    $qty=$data['restore_qty']??null;
    if($action!=='restore'||!is_array($qty)) throw new InvalidArgumentException('Choose how to handle inventory.');
    $lines=snc_void_stock_lines($pdo,(int)$order['id'],$order['kitchen_status'],true);
    $total=0;
    $amounts=[];
    $record=$pdo->prepare('UPDATE order_items SET restored_quantity=? WHERE id=?');
    foreach($qty as $key=>$value){
        $line=$lines[$key]??null;
        if(!$line || !is_scalar($value) || !preg_match('/^[0-9]+$/D',(string)$value) || (int)$value>$line['max'])
            throw new InvalidArgumentException('Check return quantities against the latest unprepared items.');
        $units=(int)$value;
        if(!$units) continue;
        foreach($line['parts'] as $id=>$per){
            $sales=$line['sales'];
            $amounts[$id]=($amounts[$id]??0)+$units*$per;
            if($amounts[$id]>snc_inventory_parse($sales[$id]['sold'])) throw new RuntimeException('Return exceeds the original stock deduction.',409);
        }
        $total+=$units;
        $record->execute([$units,$key]);
    }
    if(!$total) throw new InvalidArgumentException('Enter a return quantity or choose Do Not Restore Stock.');
    ksort($amounts,SORT_NUMERIC);
    $lock=$pdo->prepare('SELECT name,base_unit,current_stock FROM inventory_ingredients WHERE id=? FOR UPDATE');
    $update=$pdo->prepare('UPDATE inventory_ingredients SET current_stock=? WHERE id=?');
    $log=$pdo->prepare("INSERT INTO inventory_movements(ingredient_id,ingredient_name,base_unit,movement_type,quantity_delta,balance_before,balance_after,reason,actor_id,actor_name,request_key,request_hash,order_id) VALUES(?,?,?,'void_return',?,?,?,?,?,?,?,?,?)");
    foreach($amounts as $id=>$amount){
        $lock->execute([$id]);
        $stock=$lock->fetch();
        if(!$stock || $stock['base_unit']!==$sales[$id]['base_unit']) throw new RuntimeException('Stock unit changed. Review inventory before approving.',409);
        $balance=snc_inventory_parse($stock['current_stock'])+$amount;
        if($balance>9999999999) throw new InvalidArgumentException('Return exceeds the stock limit.');
        $after=snc_inventory_decimal($balance);
        $update->execute([$after,$id]);
        $log->execute([$id,$stock['name'],$stock['base_unit'],snc_inventory_decimal($amount),$stock['current_stock'],$after,
            'Void return for '.$order['order_number'],$actor['id'],$actor['full_name'],bin2hex(random_bytes(16)),hash('sha256','void:'.$order['id'].':'.$id.':'.$amount),$order['id']]);
    }
    return $total;
}
