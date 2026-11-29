<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/checkout.php';
require __DIR__.'/../includes/held-discounts.php';
function notes_expect(bool $ok, string $label): void {
    if (!$ok) throw new LogicException($label);
    echo "PASS: $label\n";
}
function notes_reject(callable $call, string $label): void {
    try { $call(); } catch (InvalidArgumentException $e) { echo "PASS: $label\n"; return; }
    catch (RuntimeException $e) { if ($e instanceof PDOException || $e->getCode() !== 409) throw $e; echo "PASS: $label\n"; return; }
    throw new LogicException($label);
}
notes_expect(snc_item_notes([['menu_item_id'=>1,'notes'=>'  Less ice  ']]) === [1=>'Less ice'], 'notes are trimmed');
notes_expect(snc_item_notes([['menu_item_id'=>1]]) === [], 'old clients need no notes');
foreach ([str_repeat('x',241), "no\nonions", ['bad'], "\xFF"] as $bad) {
    notes_reject(fn()=>snc_item_notes([['menu_item_id'=>1,'notes'=>$bad]]), 'invalid notes rejected');
}
notes_reject(fn()=>snc_item_notes([['menu_item_id'=>1,'notes'=>'Hot'],['menu_item_id'=>1,'notes'=>'Cold']]), 'conflicting duplicate notes rejected');
$p=snc_get_db();$tag='QA notes '.bin2hex(random_bytes(6));$item=0;$orders=[];$requests=[];
try {
    $cashier=$p->query("SELECT id,full_name,role FROM users WHERE role='cashier' AND is_active=1 LIMIT 1")->fetch();
    if (!$cashier) throw new LogicException('Active cashier required.');
    $p->prepare('INSERT INTO menu_items(name,category,price,is_available) VALUES(?,?,10,1)')->execute([$tag,'QA']);$item=(int)$p->lastInsertId();
    $method=array_key_first(snc_settings_methods(snc_settings_get($p)));
    $base=['request_key'=>bin2hex(random_bytes(16)),'items'=>[['menu_item_id'=>$item,'quantity'=>2,'notes'=>'Less ice <test>']],'payment_method'=>$method,'amount_tendered'=>'20.00','table_or_note'=>$tag];
    $o=snc_checkout_create($p,$cashier,$base);$orders[]=$o['id'];
    $q=$p->prepare('SELECT notes,quantity,line_total FROM order_items WHERE order_id=?');$q->execute([$o['id']]);$row=$q->fetch();
    notes_expect($row['notes']==='Less ice <test>'&&(int)$row['quantity']===2&&$row['line_total']==='20.00','checkout saves note with its quantity and unchanged price');
    notes_expect(snc_checkout_create($p,$cashier,$base)['id']===$o['id'],'identical retry returns original order');
    $changed=$base;$changed['items'][0]['notes']='No onions';
    notes_reject(fn()=>snc_checkout_create($p,$cashier,$changed),'retry key rejects changed notes');
    $hold=$base;$hold['request_key']=bin2hex(random_bytes(16));$hold['discount']=['kind'=>'custom','discount_type'=>'fixed','discount_value'=>'1.00','reason'=>'QA notes hold'];
    $r=snc_discount_request($p,$cashier,$hold);$requests[]=$r['request_id'];
    notes_expect(snc_discount_request($p,$cashier,$hold)['request_id']===$r['request_id'],'held request retries retain notes');
    $resume=snc_discount_resume($p,$cashier,$r['request_id'])['request'];
    notes_expect($resume['current_items'][0]['notes']==='Less ice <test>'&&$resume['approval_valid'],'resume preserves notes and cart identity');
    $changed=$hold;$changed['items'][0]['notes']='Changed';
    notes_reject(fn()=>snc_discount_request($p,$cashier,$changed),'held retry rejects changed notes');
    $without=$resume['current_items'];unset($without[0]['notes']);
    notes_expect(snc_discount_hash($without,'dine_in',$tag)!==snc_discount_hash($resume['current_items'],'dine_in',$tag),'approval identity includes notes');
    $owner=$p->query("SELECT id,full_name,role FROM users WHERE role='admin' AND is_active=1 LIMIT 1")->fetch();
    if (!$owner) throw new LogicException('Active owner required.');
    snc_discount_review($p,$owner,['request_id'=>$r['request_id'],'decision'=>'approved']);
    $approved=$hold;$approved['request_key']=bin2hex(random_bytes(16));$approved['discount']['request_id']=$r['request_id'];
    $changed=$approved;$changed['items'][0]['notes']='Changed';
    notes_reject(fn()=>snc_checkout_create($p,$cashier,$changed),'approved checkout rejects changed notes');
    $paid=snc_checkout_create($p,$cashier,$approved);$orders[]=$paid['id'];
    $q->execute([$paid['id']]);
    notes_expect($q->fetch()['notes']==='Less ice <test>'&&$paid['total_amount']==='19.00','approved held checkout preserves notes and discount');
} finally {
    if($p->inTransaction())$p->rollBack();$p->beginTransaction();
    foreach($requests as $id){$p->prepare('DELETE FROM in_app_notifications WHERE discount_request_id=?')->execute([$id]);$p->prepare("DELETE FROM audit_events WHERE target_type='discount_request' AND target_id=?")->execute([$id]);$p->prepare('DELETE FROM discount_requests WHERE id=?')->execute([$id]);}
    foreach($orders as $id){$p->prepare('DELETE FROM order_requests WHERE order_id=?')->execute([$id]);$p->prepare("DELETE FROM audit_events WHERE target_type='order' AND target_id=?")->execute([$id]);$p->prepare('DELETE FROM orders WHERE id=?')->execute([$id]);}
    if($item)$p->prepare('DELETE FROM menu_items WHERE id=?')->execute([$item]);
    $p->commit();echo "Disposable note fixtures removed.\n";
}
