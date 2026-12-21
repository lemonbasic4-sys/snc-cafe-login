<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';require __DIR__.'/../includes/kitchen-preparation.php';
function prep_expect(bool $ok,string $label): void {if(!$ok)throw new LogicException($label);echo "PASS: $label\n";}
function prep_reject(callable $fn,int $code,string $label): void {
    try{$fn();}catch(InvalidArgumentException $e){if($code!==422)throw $e;echo "PASS: $label\n";return;}
    catch(RuntimeException $e){if($e instanceof PDOException||$e->getCode()!==$code)throw $e;echo "PASS: $label\n";return;}
    throw new LogicException($label);
}
$p=snc_get_db();$orderIds=[];$tag='QA preparation '.bin2hex(random_bytes(6));
try{
    $kitchen=$p->query("SELECT id,full_name,role FROM users WHERE role='kitchen' AND is_active=1 LIMIT 1")->fetch();
    $cashier=$p->query("SELECT id,full_name,role FROM users WHERE role='cashier' AND is_active=1 LIMIT 1")->fetch();
    if(!$kitchen||!$cashier)throw new LogicException('Active kitchen and cashier accounts required.');
    $p->prepare("INSERT INTO orders(order_number,table_or_note,cashier_id,payment_status,kitchen_status) VALUES(?,?,?,'paid','pending')")->execute([$tag,$tag,$cashier['id']]);$id=(int)$p->lastInsertId();$orderIds[]=$id;
    $p->prepare('INSERT INTO order_items(order_id,item_name,quantity,unit_price,line_total) VALUES(?,?,2,10,20)')->execute([$id,'QA Latte']);$item=(int)$p->lastInsertId();
    $payload=['order_id'=>$id,'action'=>'item','item_id'=>$item,'prepared_quantity'=>1,'expected_quantity'=>0];
    prep_reject(fn()=>snc_kitchen_prepare($p,$cashier,$payload),403,'cashier cannot change kitchen preparation');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,$payload),409,'pending items cannot be checked before preparing');
    snc_kitchen_prepare($p,$kitchen,['order_id'=>$id,'next_status'=>'preparing']);
    $q=$p->prepare('SELECT * FROM orders WHERE id=?');$q->execute([$id]);$r=$q->fetch();prep_expect($r['preparation_started_at']!==null&&$r['preparation_ready_at']===null,'Start Preparing records a server start time');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,['order_id'=>$id,'next_status'=>'ready']),409,'unprepared order cannot be marked ready');
    snc_kitchen_prepare($p,$kitchen,$payload);snc_kitchen_prepare($p,$kitchen,$payload);
    $count=$p->prepare("SELECT COUNT(*) FROM audit_events WHERE target_type='order' AND target_id=? AND action='item_prepared'");$count->execute([$id]);prep_expect((int)$count->fetchColumn()===1,'repeated item update does not duplicate preparation or audit');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,array_replace($payload,['prepared_quantity'=>2])),409,'stale item progress rejects conflicting changes');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,array_replace($payload,['prepared_quantity'=>3,'expected_quantity'=>1])),422,'prepared quantity cannot exceed ordered quantity');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,array_replace($payload,['prepared_quantity'=>-1])),422,'negative prepared quantity rejected');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,array_replace($payload,['prepared_quantity'=>1.5])),422,'fractional prepared quantity rejected');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,['order_id'=>$id,'next_status'=>'ready']),409,'partially prepared quantities do not enable ready');
    snc_kitchen_prepare($p,$kitchen,array_replace($payload,['prepared_quantity'=>0,'expected_quantity'=>1]));
    $p->prepare('INSERT INTO order_items(order_id,item_name,quantity,prepared_quantity,unit_price,line_total) VALUES(?,?,2,1,10,20)')->execute([$id,'QA Tea']);$second=(int)$p->lastInsertId();
    $bulk=['order_id'=>$id,'action'=>'all_items','expected_items'=>[['id'=>$item,'prepared_quantity'=>0],['id'=>$second,'prepared_quantity'=>1]]];
    $stale=$bulk;$stale['expected_items'][1]['prepared_quantity']=0;
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,$stale),409,'stale bulk preparation rejects conflicting progress');
    $check=$p->prepare('SELECT prepared_quantity FROM order_items WHERE id=?');$check->execute([$item]);prep_expect((int)$check->fetchColumn()===0,'conflicting bulk preparation makes no partial changes');
    $missing=$bulk;array_pop($missing['expected_items']);prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,$missing),409,'bulk preparation requires the complete order item list');
    snc_kitchen_prepare($p,$kitchen,$bulk);
    $count->execute([$id]);$auditCount=(int)$count->fetchColumn();snc_kitchen_prepare($p,$kitchen,$bulk);$count->execute([$id]);prep_expect((int)$count->fetchColumn()===$auditCount,'bulk preparation retries do not duplicate audits');
    $q->execute([$id]);prep_expect($q->fetch()['kitchen_status']==='preparing','marking all prepared leaves the final Ready step separate');
    $check->execute([$item]);prep_expect((int)$check->fetchColumn()===2,'bulk preparation completes all units');
    $p->prepare('UPDATE orders SET preparation_started_at=DATE_SUB(NOW(),INTERVAL 10 MINUTE) WHERE id=?')->execute([$id]);
    snc_kitchen_prepare($p,$kitchen,['order_id'=>$id,'next_status'=>'ready']);
    $q->execute([$id]);$r=$q->fetch();prep_expect($r['kitchen_status']==='ready'&&$r['preparation_ready_at']!==null,'complete item quantities allow ready and freeze preparation end');
    $notification=$p->prepare("SELECT * FROM in_app_notifications WHERE order_id=? AND event_type='order_ready'");$notification->execute([$id]);$notice=$notification->fetch();
    prep_expect($notice&&(int)$notice['recipient_id']===(int)$cashier['id']&&str_contains($notice['message'],$tag),'Mark Ready saves the cashier notification with customer details');
    $p->beginTransaction();snc_notify_order_ready($p,$id);$p->commit();$notification->execute([$id]);prep_expect(count($notification->fetchAll())===1,'ready notification delivery retries do not duplicate notices');
    $events=snc_notification_events($p,$cashier,(int)$notice['id']-1,(int)$notice['id']);
    prep_expect(in_array((int)$notice['id'],array_map('intval',array_column($events['notices'],'id')),true),'poll events include the ready notification');
    $other=array_replace($cashier,['id'=>$kitchen['id']]);$otherEvents=snc_notification_events($p,$other,(int)$notice['id']-1,(int)$notice['id']);
    prep_expect(!in_array((int)$notice['id'],array_map('intval',array_column($otherEvents['notices'],'id')),true),'ready notification remains private to its cashier');
    $opened=snc_notification_read($p,$cashier,(int)$notice['id']);prep_expect((int)$opened['order_id']===$id,'opening a ready notification links to the original order');
    prep_expect(!in_array((int)$notice['id'],array_map('intval',array_column(snc_notification_events($p,$cashier,(int)$notice['id']-1,(int)$notice['id'])['notices'],'id')),true),'read notifications are not replayed by polling');
    $p->beginTransaction();$p->prepare("INSERT INTO orders(order_number,cashier_id,payment_status,kitchen_status) VALUES(?,?,'paid','ready')")->execute([$tag.' rollback',$cashier['id']]);$rollbackId=(int)$p->lastInsertId();snc_notify_order_ready($p,$rollbackId);$p->rollBack();$notification->execute([$rollbackId]);prep_expect(!$notification->fetch(),'rolled-back ready changes leave no notification');
    $duration=$p->prepare('SELECT TIMESTAMPDIFF(SECOND,preparation_started_at,preparation_ready_at) FROM orders WHERE id=?');$duration->execute([$id]);prep_expect((int)$duration->fetchColumn()===600,'preparation duration uses start-to-ready time separately from order age');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,array_replace($payload,['prepared_quantity'=>0,'expected_quantity'=>2])),409,'ready item progress cannot be changed');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,$bulk),409,'ready orders reject bulk preparation');
    snc_kitchen_prepare($p,$kitchen,['order_id'=>$id,'next_status'=>'completed']);$q->execute([$id]);prep_expect($q->fetch()['completed_at']!==null,'completion retains existing completion timestamp behavior');
    $p->prepare("INSERT INTO orders(order_number,payment_status,kitchen_status) VALUES(?,'voided','preparing')")->execute([$tag.' void']);$void=(int)$p->lastInsertId();$orderIds[]=$void;
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,array_replace($payload,['order_id'=>$void])),409,'voided order cannot be prepared');
    $p->prepare("INSERT INTO orders(order_number,payment_status,kitchen_status) VALUES(?,'paid','preparing')")->execute([$tag.' legacy']);$legacy=(int)$p->lastInsertId();$orderIds[]=$legacy;
    $q->execute([$legacy]);prep_expect($q->fetch()['preparation_started_at']===null,'legacy start times remain unknown');
    prep_reject(fn()=>snc_kitchen_prepare($p,$kitchen,array_replace($payload,['order_id'=>$legacy])),422,'item from another order cannot be updated');
}finally{
    if($p->inTransaction())$p->rollBack();$p->beginTransaction();
    foreach($orderIds as $id){$p->prepare("DELETE FROM audit_events WHERE target_type='order' AND target_id=?")->execute([$id]);$p->prepare('DELETE FROM orders WHERE id=?')->execute([$id]);}
    $p->commit();echo "Disposable preparation fixtures removed.\n";
}
