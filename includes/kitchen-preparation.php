<?php
declare(strict_types=1);
require_once __DIR__.'/audit.php';
require_once __DIR__.'/in-app-notifications.php';

/** All kitchen writes lock the order so item progress, voiding and status agree. */
function snc_kitchen_prepare(PDO $p,array $user,array $data): array {
    if(($user['role']??'')!=='kitchen')throw new RuntimeException('Only kitchen staff can update preparation.',403);
    $orderId=filter_var($data['order_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$orderId)throw new InvalidArgumentException('Choose a valid order.');
    if($p->inTransaction())throw new LogicException('Kitchen preparation must own its transaction.');
    $p->beginTransaction();
    try{
        $q=$p->prepare("SELECT id FROM users WHERE id=? AND role='kitchen' AND is_active=1 FOR UPDATE");$q->execute([$user['id']]);
        if(!$q->fetch())throw new RuntimeException('Your kitchen account is unavailable. Sign in again.',403);
        $q=$p->prepare("SELECT order_number,kitchen_status FROM orders WHERE id=? AND payment_status='paid' FOR UPDATE");$q->execute([$orderId]);$order=$q->fetch();
        if(!$order)throw new RuntimeException('This order is unavailable or was voided. Refresh the queue.',409);
        if(($data['action']??'status')==='all_items'){
            if($order['kitchen_status']!=='preparing')throw new RuntimeException('Only preparing orders can have all items marked prepared.',409);
            $expected=$data['expected_items']??null;
            if(!is_array($expected)||!$expected||count($expected)>100)throw new InvalidArgumentException('Provide the current item preparation quantities.');
            $quantities=[];
            foreach($expected as $entry){
                if(!is_array($entry))throw new InvalidArgumentException('Invalid item preparation quantities.');
                $itemId=filter_var($entry['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $quantity=filter_var($entry['prepared_quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                if(!$itemId||$quantity===false||isset($quantities[$itemId]))throw new InvalidArgumentException('Invalid item preparation quantities.');
                $quantities[$itemId]=$quantity;
            }
            $q=$p->prepare('SELECT id,item_name,quantity,prepared_quantity FROM order_items WHERE order_id=? ORDER BY id FOR UPDATE');$q->execute([$orderId]);$items=$q->fetchAll();
            if(!$items||count($items)!==count($quantities))throw new RuntimeException('Order items changed. Refresh and try again.',409);
            foreach($items as $item){
                $itemId=(int)$item['id'];$before=(int)$item['prepared_quantity'];$quantity=(int)$item['quantity'];
                if(!isset($quantities[$itemId])||$quantities[$itemId]>$quantity)throw new InvalidArgumentException('Provide valid quantities for every item in this order.');
                if($before!==$quantity && $before!==$quantities[$itemId])throw new RuntimeException('Item progress changed on another screen. Refresh and try again.',409);
            }
            foreach($items as $item){
                $before=(int)$item['prepared_quantity'];$quantity=(int)$item['quantity'];
                if($before===$quantity)continue;
                $p->prepare('UPDATE order_items SET prepared_quantity=? WHERE id=? AND order_id=?')->execute([$quantity,$item['id'],$orderId]);
                snc_audit_write($p,$user,'kitchen','item_prepared','order',$orderId,$order['order_number'],['prepared_quantity'=>$before],['prepared_quantity'=>$quantity,'item_name'=>$item['item_name']]);
            }
            $p->commit();return ['ok'=>true,'message'=>'All items prepared. Review the order, then select Mark Ready.','order_id'=>$orderId];
        }
        if(($data['action']??'status')==='item'){
            $itemId=filter_var($data['item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $quantity=filter_var($data['prepared_quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            $expected=filter_var($data['expected_quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            if(!$itemId||$quantity===false||$expected===false)throw new InvalidArgumentException('Choose a valid prepared quantity.');
            if($order['kitchen_status']!=='preparing')throw new RuntimeException('Start preparing this order before checking items. Ready orders cannot be edited.',409);
            $q=$p->prepare('SELECT item_name,quantity,prepared_quantity FROM order_items WHERE id=? AND order_id=? FOR UPDATE');$q->execute([$itemId,$orderId]);$item=$q->fetch();
            if(!$item||$quantity>(int)$item['quantity'])throw new InvalidArgumentException('Prepared quantity must be between zero and the ordered quantity.');
            $before=(int)$item['prepared_quantity'];
            if($before!==$quantity){
                if($before!==$expected)throw new RuntimeException('Item progress changed on another screen. Refresh and try again.',409);
                $p->prepare('UPDATE order_items SET prepared_quantity=? WHERE id=?')->execute([$quantity,$itemId]);
                snc_audit_write($p,$user,'kitchen','item_prepared','order',$orderId,$order['order_number'],['prepared_quantity'=>$before],['prepared_quantity'=>$quantity,'item_name'=>$item['item_name']]);
            }
            $p->commit();return ['ok'=>true,'message'=>'Item preparation saved.','order_id'=>$orderId,'item_id'=>$itemId,'prepared_quantity'=>$quantity];
        }
        if(($data['action']??'status')!=='status')throw new InvalidArgumentException('Choose a valid kitchen action.');
        $next=$data['next_status']??'';$transitions=['preparing'=>'pending','ready'=>'preparing','completed'=>'ready'];
        if(!is_string($next)||!isset($transitions[$next]))throw new InvalidArgumentException('Choose a valid status transition.');
        if($order['kitchen_status']!==$transitions[$next])throw new RuntimeException('Order status already changed. Refresh the queue.',409);
        if($next==='ready'){
            $q=$p->prepare('SELECT quantity,prepared_quantity FROM order_items WHERE order_id=? FOR UPDATE');$q->execute([$orderId]);$items=$q->fetchAll();
            if(!$items||array_filter($items,fn($i)=>(int)$i['prepared_quantity']!==(int)$i['quantity']))throw new RuntimeException('Prepare every item before marking the order ready.',409);
        }
        $extra=match($next){'preparing'=>', preparation_started_at=NOW(),preparation_ready_at=NULL','ready'=>', preparation_ready_at=NOW()','completed'=>', completed_at=NOW()'};
        $p->prepare("UPDATE orders SET kitchen_status=?$extra WHERE id=?")->execute([$next,$orderId]);
        snc_audit_write($p,$user,'kitchen','status_changed','order',$orderId,$order['order_number'],['kitchen_status'=>$transitions[$next]],['kitchen_status'=>$next]);
        if($next==='ready')snc_notify_order_ready($p,$orderId);
        $p->commit();return ['ok'=>true,'message'=>'Order marked as '.$next.'.','order_id'=>$orderId,'kitchen_status'=>$next];
    }catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
}
