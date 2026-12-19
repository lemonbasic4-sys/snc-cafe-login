<?php
declare(strict_types=1);
require_once __DIR__.'/discounts.php';
require_once __DIR__.'/inventory.php';

function snc_discount_public_request(array $row): array
{
    unset($row['cart_hash'],$row['request_key']);
    $row['items']=json_decode($row['items_json'],true,512,JSON_THROW_ON_ERROR);
    unset($row['items_json']);
    return $row;
}
function snc_discount_held_list(PDO $pdo,array $user,int $page=1): array
{
    if(($user['role']??'')!=='cashier')throw new RuntimeException('Only cashiers can access held orders.',403);
    $where=" FROM discount_requests WHERE requester_id=? AND held_status='held' AND used_order_id IS NULL AND status IN ('pending','approved','rejected')";
    $q=$pdo->prepare('SELECT COUNT(*)'.$where);$q->execute([$user['id']]);$total=(int)$q->fetchColumn();$pages=max(1,(int)ceil($total/20));$page=max(1,min($page,$pages));$offset=($page-1)*20;
    $q=$pdo->prepare('SELECT *'.$where." ORDER BY id DESC LIMIT 20 OFFSET $offset");$q->execute([$user['id']]);
    return ['ok'=>true,'requests'=>array_map('snc_discount_public_request',$q->fetchAll()),'total'=>$total,'page'=>$page,'pages'=>$pages];
}
function snc_discount_cancel(PDO $pdo,array $user,mixed $requestId): array
{
    $id=filter_var($requestId,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new InvalidArgumentException('Choose a valid request.');
    $owns=!$pdo->inTransaction();if($owns)$pdo->beginTransaction();
    try{
        $actor=snc_discount_actor($pdo,$user,'cashier');$q=$pdo->prepare('SELECT * FROM discount_requests WHERE id=? FOR UPDATE');$q->execute([$id]);$row=$q->fetch();
        if(!$row||(int)$row['requester_id']!==(int)$actor['id'])throw new RuntimeException('Discount request not found.',404);
        if($row['used_order_id']||$row['held_status']==='completed')throw new RuntimeException('This request was already paid. Open the saved order instead.',409);
        if($row['status']!=='cancelled'){
            $pdo->prepare("UPDATE discount_requests SET status='cancelled',held_status='dismissed' WHERE id=?")->execute([$id]);
            snc_audit_write($pdo,$actor,'discount','cancelled','discount_request',$id,$row['discount_name'],['request_status'=>$row['status']],['request_status'=>'cancelled','reason'=>'Cashier removed the discount request.']);
        }
        if($owns)$pdo->commit();return ['ok'=>true,'request_id'=>$id,'message'=>'Request removed. You can continue at the regular price.'];
    }catch(Throwable $e){if($owns&&$pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Read-only recheck. A held cart never reserves or deducts ingredients. */
function snc_discount_resume(PDO $pdo,array $user,int $id): array
{
    if(($user['role']??'')!=='cashier')throw new RuntimeException('Only cashiers can resume held orders.',403);
    $owns=!$pdo->inTransaction();if($owns)$pdo->beginTransaction();
    try{
        $q=$pdo->prepare('SELECT * FROM discount_requests WHERE id=?');$q->execute([$id]);$row=$q->fetch();
        if(!$row||(int)$row['requester_id']!==(int)$user['id'])throw new RuntimeException('Held order not found.',404);
        if($row['held_status']!=='held'||$row['used_order_id']||$row['status']==='cancelled')throw new RuntimeException('This held order was already paid or removed.',409);
        $result=snc_discount_public_request($row);$current=[];$issues=[];$demands=[];$stockOk=true;
        foreach($result['items'] as $item){
            $q=$pdo->prepare('SELECT id,name,price,medium_price,large_price,small_status,medium_status,large_status,is_available FROM menu_items WHERE id=?');$q->execute([$item['id']]);$menu=$q->fetch();
            if ($menu && (bool)snc_menu_sizes($menu) !== isset($item['size'])) {
                $issues[]=$item['name'].' size options changed. Remove it and add it again.';
                $stockOk=false;
            } elseif ($menu) {
                $menu=snc_sized_menu($menu,snc_line_key((int)$item['id'],$item));
            }
            if(!$menu||!(int)$menu['is_available']){$issues[]=$item['name'].' is no longer available.';$stockOk=false;}
            $current[]=['id'=>(int)$item['id'],'name'=>$menu['name']??$item['name'],'qty'=>(int)$item['qty'],'price'=>$menu?snc_discount_cents($menu['price']):(int)$item['price']]+snc_size_field($item)+(isset($item['notes']) && $item['notes'] !== ''?['notes'=>$item['notes']]:[]);
            $size=$item['size']??'';
            if ($menu && $size!=='' && snc_size_status($menu,$size)!=='available') {
                $issues[]=$item['name'].' is unavailable.';$stockOk=false;
            }
            $recipe=snc_order_recipe($pdo,(int)$item['id'],$size);
            if(!$recipe)continue;
            $parts=$recipe['parts'];
            if(!$parts){$issues[]=$item['name'].' has no recipe configured.';$stockOk=false;}
            foreach($parts as $part)$demands[(int)$part['ingredient_id']]=($demands[(int)$part['ingredient_id']]??0)+snc_inventory_parse($part['quantity'])*(int)$item['qty'];
        }
        foreach($demands as $ingredientId=>$needed){
            $q=$pdo->prepare('SELECT name,base_unit,is_active,current_stock FROM inventory_ingredients WHERE id=?');$q->execute([$ingredientId]);$ingredient=$q->fetch();
            if(!$ingredient||!(int)$ingredient['is_active']||$needed>snc_inventory_parse($ingredient['current_stock'])||($ingredient['base_unit']==='pcs'&&$needed%1000)){$issues[]='Ingredient stock needs attention: '.($ingredient['name']??'missing ingredient').'.';$stockOk=false;}
        }
        $approvalValid=hash_equals($row['cart_hash'],snc_discount_hash($current,$row['order_type'],$row['table_or_note']));
        if($row['preset_id']){
            $q=$pdo->prepare('SELECT is_active,revision FROM discount_presets WHERE id=?');$q->execute([$row['preset_id']]);$preset=$q->fetch();
            if(!$preset||!(int)$preset['is_active']||(int)$preset['revision']!==(int)$row['preset_revision'])$approvalValid=false;
        }
        if(!$approvalValid)array_unshift($issues,'Cart prices, items, or discount rules changed. Remove this request and request approval again.');
        $result['current_items']=$current;$result['approval_valid']=$approvalValid;$result['stock_ok']=$stockOk;$result['issues']=$issues;
        if($owns)$pdo->commit();return ['ok'=>true,'request'=>$result];
    }catch(Throwable $e){if($owns&&$pdo->inTransaction())$pdo->rollBack();throw $e;}
}
