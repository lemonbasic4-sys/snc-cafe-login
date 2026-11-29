<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';require __DIR__.'/../includes/kitchen-availability.php';require __DIR__.'/../includes/checkout.php';
function availability_expect(bool $ok,string $label): void {if(!$ok)throw new LogicException($label);echo "PASS: $label\n";}
function availability_reject(callable $fn,int $code,string $label): void {
    try{$fn();}catch(InvalidArgumentException $e){if($code!==422)throw $e;echo "PASS: $label\n";return;}
    catch(RuntimeException $e){if($e instanceof PDOException||$e->getCode()!==$code)throw $e;echo "PASS: $label\n";return;}throw new LogicException($label);
}
$p=snc_get_db();$tag='QA availability '.bin2hex(random_bytes(5));$item=0;$orderId=0;
try{
    $kitchen=$p->query("SELECT id,full_name,role FROM users WHERE role='kitchen' AND is_active=1 LIMIT 1")->fetch();
    $cashier=$p->query("SELECT id,full_name,role FROM users WHERE role='cashier' AND is_active=1 LIMIT 1")->fetch();
    if(!$kitchen||!$cashier)throw new LogicException('Active cashier and kitchen required.');
    $p->prepare('INSERT INTO menu_items(name,category,price,is_available) VALUES(?,?,10,1)')->execute([$tag,'QA']);$item=(int)$p->lastInsertId();
    $data=['id'=>$item,'status'=>'sold_out','expected_revision'=>1];
    availability_reject(fn()=>snc_availability_save($p,$cashier,$data),403,'cashier cannot change kitchen availability');
    availability_reject(fn()=>snc_availability_list($p,array_replace($kitchen,['id'=>$cashier['id']])),403,'database role is checked rather than trusting supplied role');
    availability_reject(fn()=>snc_availability_save($p,$kitchen,array_replace($data,['status'=>'invalid'])),422,'invalid status rejected');
    $method=array_key_first(snc_settings_methods(snc_settings_get($p)));
    $payload=['request_key'=>bin2hex(random_bytes(16)),'items'=>[['menu_item_id'=>$item,'quantity'=>1]],'payment_method'=>$method,'amount_tendered'=>'10.00','table_or_note'=>$tag];
    $order=snc_checkout_create($p,$cashier,$payload);$orderId=$order['id'];
    $saved=snc_availability_save($p,$kitchen,$data)['item'];availability_expect($saved['is_available']===0&&$saved['availability_status']==='sold_out'&&$saved['availability_revision']===2,'sold-out update disables selling and advances revision');
    availability_expect(snc_availability_save($p,$kitchen,$data)['item']['availability_revision']===2,'retrying the same status is idempotent');
    availability_reject(fn()=>snc_checkout_create($p,$cashier,array_replace($payload,['request_key'=>bin2hex(random_bytes(16))])),422,'sold-out products cannot be checked out');
    availability_reject(fn()=>snc_availability_save($p,$kitchen,array_replace($data,['status'=>'available'])),409,'stale conflicting update rejected');
    $saved=snc_availability_save($p,$kitchen,['id'=>$item,'status'=>'temporarily_unavailable','expected_revision'=>2])['item'];
    availability_expect($saved['is_available']===0&&$saved['availability_status']==='temporarily_unavailable','temporary status is distinct while keeping checkout disabled');
    availability_reject(fn()=>snc_checkout_create($p,$cashier,array_replace($payload,['request_key'=>bin2hex(random_bytes(16))])),422,'temporary products cannot be checked out');
    $q=$p->prepare('SELECT kitchen_status,payment_status FROM orders WHERE id=?');$q->execute([$orderId]);$paid=$q->fetch();availability_expect($paid['kitchen_status']==='pending'&&$paid['payment_status']==='paid','availability changes preserve existing paid kitchen orders');
    $list=array_column(snc_availability_list($p,$kitchen)['items'],null,'id');availability_expect($list[$item]['availability_status']==='temporarily_unavailable','kitchen list shows current temporary availability');
    $saved=snc_availability_save($p,$kitchen,['id'=>$item,'status'=>'available','expected_revision'=>3])['item'];availability_expect($saved['is_available']===1&&$saved['availability_status']==='available','restoring availability enables selling again');
    $q=$p->prepare("SELECT after_details FROM audit_events WHERE module='menu' AND action='availability_changed' AND target_id=? ORDER BY id");$q->execute([$item]);$audit=$q->fetchAll();availability_expect(count($audit)===3&&json_decode($audit[1]['after_details'],true)['availability_status']==='temporarily_unavailable','each actual change is audited with its specific status; retries are not duplicated');
    availability_expect(snc_checkout_create($p,$cashier,$payload)['id']===$orderId,'original paid checkout remains safely retryable after availability changes');
}finally{
    if($p->inTransaction())$p->rollBack();$p->beginTransaction();
    if($orderId){$p->prepare('DELETE FROM order_requests WHERE order_id=?')->execute([$orderId]);$p->prepare("DELETE FROM audit_events WHERE target_type='order' AND target_id=?")->execute([$orderId]);$p->prepare('DELETE FROM orders WHERE id=?')->execute([$orderId]);}
    if($item){$p->prepare("DELETE FROM audit_events WHERE target_type='menu_item' AND target_id=?")->execute([$item]);$p->prepare('DELETE FROM menu_items WHERE id=?')->execute([$item]);}
    $p->commit();echo "Disposable availability fixtures removed.\n";
}
