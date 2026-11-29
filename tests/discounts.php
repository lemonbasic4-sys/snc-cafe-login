<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';require __DIR__.'/../includes/checkout.php';require __DIR__.'/../includes/held-discounts.php';require __DIR__.'/../includes/in-app-notifications.php';require __DIR__.'/../includes/recipe.php';
$p=snc_get_db();$tag='QA discount '.bin2hex(random_bytes(6));$item=0;$ingredient=0;$presetIds=[];$requestIds=[];$orderIds=[];
function discount_expect(bool $ok,string $label): void {if(!$ok)throw new LogicException($label);echo "PASS: $label\n";}
function discount_reject(callable $fn,int $code,string $label): void {try{$fn();}catch(InvalidArgumentException $e){if($code!==422)throw $e;echo "PASS: $label\n";return;}catch(RuntimeException $e){if($e instanceof PDOException||$e->getCode()!==$code)throw $e;echo "PASS: $label\n";return;}throw new LogicException($label);}
try{
 $owner=$p->query("SELECT id,full_name,role FROM users WHERE role='admin' AND is_active=1 LIMIT 1")->fetch();$cashier=$p->query("SELECT id,full_name,role FROM users WHERE role='cashier' AND is_active=1 LIMIT 1")->fetch();if(!$owner||!$cashier)throw new LogicException('Active owner and cashier required.');
 discount_expect(snc_discount_amount(105,'percent','10')===11,'percentage rounds half up in cents');discount_expect(snc_discount_amount(105,'fixed','999')===105,'fixed amount caps at subtotal');
 discount_reject(fn()=>snc_discount_amount(100,'percent','100.01'),422,'percentage cannot exceed 100');
 $input=['name'=>$tag,'discount_type'=>'percent','discount_value'=>'10','is_active'=>'1'];
 discount_reject(fn()=>snc_discount_preset_save($p,$cashier,$input),403,'cashier cannot configure presets');snc_discount_preset_save($p,$owner,$input);$q=$p->prepare('SELECT * FROM discount_presets WHERE name=?');$q->execute([$tag]);$preset=$q->fetch();$presetIds[]=(int)$preset['id'];
 $p->prepare('INSERT INTO menu_items(name,category,price,is_available) VALUES(?,?,10.05,1)')->execute([$tag,'QA']);$item=(int)$p->lastInsertId();
 $p->prepare("INSERT INTO inventory_ingredients(name,base_unit,current_stock,is_active) VALUES(?,'ml',100,1)")->execute([$tag]);$ingredient=(int)$p->lastInsertId();
 snc_recipe_save($p,$owner,$item,0,[$ingredient],['5'],'recipe');
 $method=array_key_first(snc_settings_methods(snc_settings_get($p)));$base=['items'=>[['menu_item_id'=>$item,'quantity'=>1]],'payment_method'=>$method,'amount_tendered'=>'20.00','table_or_note'=>$tag];
 $choice=['kind'=>'preset','preset_id'=>$preset['id'],'reason'=>'QA promotion'];$payload=$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$choice];
 discount_expect(snc_discount_choice($p,['kind'=>'preset','preset_id'=>$preset['id']])['reason']==='','owner presets need no reason or approval');
 $o=snc_checkout_create($p,$cashier,$payload);$orderIds[]=$o['id'];$query=$p->prepare('SELECT * FROM orders WHERE id=?');$query->execute([$o['id']]);$order=$query->fetch();$profile=json_decode($order['discount_profile'],true);
 discount_expect($order['subtotal']==='10.05'&&$order['discount_amount']==='1.01'&&$order['total_amount']==='9.04','checkout stores gross subtotal, rounded discount, and net total');
 discount_expect($profile['name']===$tag&&$profile['reason']==='','owner preset is saved without a reason even if an old client supplies one');
 discount_expect($o['change_amount']===($method==='cash'?'10.96':'0.00'),'payment and change use the discounted total');
 discount_expect(snc_checkout_create($p,$cashier,$payload)['id']===$o['id'],'checkout retry returns the same discounted order');
 $stock=$p->prepare('SELECT current_stock FROM inventory_ingredients WHERE id=?');$stock->execute([$ingredient]);discount_expect($stock->fetchColumn()==='95.000','discount and checkout retry do not change recipe quantities');
 discount_reject(fn()=>snc_checkout_create($p,$cashier,array_replace($payload,['discount'=>['kind'=>'none']])),409,'checkout key cannot be reused with a changed discount');
 $p->prepare('UPDATE discount_presets SET requires_approval=1,reason_required=1 WHERE id=?')->execute([$preset['id']]);
 $legacy=snc_discount_choice($p,['kind'=>'preset','preset_id'=>$preset['id']]);discount_expect(!$legacy['requires_approval']&&!$legacy['reason_required']&&$legacy['reason']==='','legacy preset flags do not reintroduce reason or approval requirements');
 discount_reject(fn()=>snc_discount_request($p,$cashier,$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$choice]),422,'owner presets never create approval requests');
 $settingsInput=array_replace($input,['id'=>$preset['id'],'revision'=>1,'requires_approval'=>'1','reason_required'=>'1']);snc_discount_preset_save($p,$owner,$settingsInput);
 $q->execute([$tag]);$savedPreset=$q->fetch();discount_expect(!(int)$savedPreset['requires_approval']&&!(int)$savedPreset['reason_required'],'preset saves enforce direct application regardless of obsolete form fields');
 $staleChoice=array_replace($choice,['preset_revision'=>2]);
 snc_discount_preset_save($p,$owner,array_replace($settingsInput,['revision'=>2,'discount_value'=>'20']));
 discount_reject(fn()=>snc_checkout_create($p,$cashier,$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$staleChoice]),409,'edited owner preset requires reviewing its latest value');
 $custom=['kind'=>'custom','discount_type'=>'fixed','discount_value'=>'2.00','reason'=>'QA custom courtesy'];
 discount_reject(fn()=>snc_checkout_create($p,$cashier,$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$custom]),409,'custom discounts require approval before payment');
 $request=$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$custom];$result=snc_discount_request($p,$cashier,$request);$rid=$result['request_id'];$customRequestId=$rid;$requestIds[]=$rid;
 discount_expect(snc_discount_request($p,$cashier,$request)['request_id']===$rid,'approval request retries do not duplicate requests');
 $held=snc_discount_held_list($p,$cashier);discount_expect(in_array($rid,array_map('intval',array_column($held['requests'],'id')),true),'pending request is a persistent held cart for its cashier');
 discount_reject(fn()=>snc_discount_held_list($p,$owner),403,'owner cannot impersonate a cashier held queue');
 discount_reject(fn()=>snc_discount_resume($p,array_replace($cashier,['id'=>$owner['id']]),$rid),404,'another account cannot resume the held cart');
 $resume=snc_discount_resume($p,$cashier,$rid)['request'];discount_expect($resume['status']==='pending'&&$resume['approval_valid']&&$resume['stock_ok'],'pending cart resumes with price and recipe stock checks');
 $count=$p->prepare('SELECT COUNT(*) FROM orders WHERE table_or_note=?');$count->execute([$tag]);discount_expect((int)$count->fetchColumn()===1,'holding and resuming do not create a paid or kitchen order');
 $stock->execute([$ingredient]);discount_expect($stock->fetchColumn()==='95.000','holding and resuming never reserve or deduct stock');
 $notices=$p->prepare('SELECT * FROM in_app_notifications WHERE discount_request_id=? AND recipient_id=?');$notices->execute([$rid,$owner['id']]);$notice=$notices->fetch();discount_expect((bool)$notice,'owner receives the discount approval notification');
 $opened=snc_notification_read($p,$owner,(int)$notice['id']);discount_expect((int)$opened['discount_request_id']===$rid,'notification opens the correct discount request');
 discount_reject(fn()=>snc_discount_review($p,$cashier,['request_id'=>$rid,'decision'=>'approved']),403,'cashier cannot approve a discount');
 $decision=['request_id'=>$rid,'decision'=>'approved'];snc_discount_review($p,$owner,$decision);snc_discount_review($p,$owner,$decision);
 $notices->execute([$rid,$cashier['id']]);discount_expect(count($notices->fetchAll())===1,'approval retries send only one cashier decision notification');
 $approved=array_replace($custom,['request_id'=>$rid]);
 discount_reject(fn()=>snc_checkout_create($p,array_replace($cashier,['id'=>$owner['id']]),$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$approved]),409,'another account cannot consume the custom approval');
 discount_reject(fn()=>snc_checkout_create($p,$cashier,array_replace($base,['request_key'=>bin2hex(random_bytes(16)),'items'=>[['menu_item_id'=>$item,'quantity'=>2]],'discount'=>$approved])),409,'approval cannot cover changed quantities');
 discount_reject(fn()=>snc_checkout_create($p,$cashier,$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>array_replace($approved,['discount_value'=>'3'])]),409,'approval cannot cover a larger discount');
 discount_reject(fn()=>snc_checkout_create($p,$cashier,array_replace($base,['table_or_note'=>$tag.' different','request_key'=>bin2hex(random_bytes(16)),'discount'=>$approved])),409,'approval is tied to the customer context');
 $p->prepare('UPDATE menu_items SET price=11 WHERE id=?')->execute([$item]);
 discount_expect(snc_discount_request($p,$cashier,$request)['request_id']===$rid,'lost hold response can be recovered after menu prices change');
 $resume=snc_discount_resume($p,$cashier,$rid)['request'];discount_expect(!$resume['approval_valid']&&$resume['current_items'][0]['price']===1100,'resume exposes current prices and invalidates stale approval');
 discount_reject(fn()=>snc_checkout_create($p,$cashier,$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$approved]),409,'price changes invalidate approval');$p->prepare('UPDATE menu_items SET price=10.05 WHERE id=?')->execute([$item]);
 $p->prepare('UPDATE inventory_ingredients SET current_stock=4 WHERE id=?')->execute([$ingredient]);
 discount_expect(!snc_discount_resume($p,$cashier,$rid)['request']['stock_ok'],'resume detects insufficient recipe stock');
 $p->prepare('UPDATE inventory_ingredients SET current_stock=95 WHERE id=?')->execute([$ingredient]);
 $approvedPayload=$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$approved];$o=snc_checkout_create($p,$cashier,$approvedPayload);$orderIds[]=$o['id'];discount_expect($o['total_amount']==='8.05','approved custom discount applies to the paid order');
 $held=snc_discount_held_list($p,$cashier);discount_expect(!in_array($rid,array_map('intval',array_column($held['requests'],'id')),true),'paid held order leaves the held queue');
 discount_reject(fn()=>snc_discount_resume($p,$cashier,$rid),409,'paid held cart cannot be resumed a second time');
 discount_expect(snc_checkout_create($p,$cashier,$approvedPayload)['id']===$o['id'],'consumed approval still permits the original checkout retry');
 discount_reject(fn()=>snc_checkout_create($p,$cashier,array_replace($approvedPayload,['request_key'=>bin2hex(random_bytes(16))])),409,'approval can be consumed only once');
 $request['request_key']=bin2hex(random_bytes(16));$rid=snc_discount_request($p,$cashier,$request)['request_id'];$requestIds[]=$rid;
 discount_reject(fn()=>snc_discount_review($p,$owner,['request_id'=>$rid,'decision'=>'rejected','reason'=>'']),422,'rejection requires a reason');snc_discount_review($p,$owner,['request_id'=>$rid,'decision'=>'rejected','reason'=>'QA not eligible']);
 discount_reject(fn()=>snc_checkout_create($p,$cashier,$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>array_replace($custom,['request_id'=>$rid])]),409,'rejected request cannot discount an order');
 snc_discount_cancel($p,$cashier,$rid);snc_discount_cancel($p,$cashier,$rid);
 discount_reject(fn()=>snc_discount_review($p,$owner,['request_id'=>$rid,'decision'=>'approved']),409,'removed request cannot later be approved');
 discount_reject(fn()=>snc_discount_resume($p,$cashier,$rid),409,'removed request cannot be resumed');
 $q=$p->prepare("SELECT COUNT(*) FROM audit_events WHERE module='discount' AND action='cancelled' AND target_id=?");$q->execute([$rid]);discount_expect((int)$q->fetchColumn()===1,'remove retries create one cancellation audit event');
 $request['request_key']=bin2hex(random_bytes(16));$cancelledId=snc_discount_request($p,$cashier,$request)['request_id'];$requestIds[]=$cancelledId;
 snc_discount_review($p,$owner,['request_id'=>$cancelledId,'decision'=>'approved']);snc_discount_cancel($p,$cashier,$cancelledId);
 discount_reject(fn()=>snc_checkout_create($p,$cashier,$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>array_replace($custom,['request_id'=>$cancelledId])]),409,'removing an approved request revokes checkout authorization');
 $input=array_replace($input,['id'=>$preset['id'],'revision'=>3,'is_active'=>'0']);snc_discount_preset_save($p,$owner,$input);
 discount_reject(fn()=>snc_checkout_create($p,$cashier,$base+['request_key'=>bin2hex(random_bytes(16)),'discount'=>$choice]),409,'inactive preset cannot be applied');
 $query->execute([$orderIds[0]]);discount_expect(json_decode($query->fetch()['discount_profile'],true)===$profile,'preset changes preserve previous order discount details');
 $q=$p->prepare("SELECT COUNT(*) FROM audit_events WHERE module='discount' AND target_type='discount_request' AND target_id=?");$q->execute([$customRequestId]);discount_expect((int)$q->fetchColumn()===2,'request and decision have one audit event each');
}finally{
 if($p->inTransaction())$p->rollBack();$p->beginTransaction();
 foreach($requestIds as $id){$p->prepare('DELETE FROM in_app_notifications WHERE discount_request_id=?')->execute([$id]);$p->prepare("DELETE FROM audit_events WHERE target_type='discount_request' AND target_id=?")->execute([$id]);$p->prepare('DELETE FROM discount_requests WHERE id=?')->execute([$id]);}
 foreach($orderIds as $id){foreach(['inventory_movements','order_recipe_usage','order_requests'] as $table)$p->prepare("DELETE FROM $table WHERE order_id=?")->execute([$id]);$p->prepare("DELETE FROM audit_events WHERE target_type='order' AND target_id=?")->execute([$id]);$p->prepare('DELETE FROM orders WHERE id=?')->execute([$id]);}
 if($item){$p->prepare('DELETE FROM menu_recipe_ingredients WHERE menu_item_id=?')->execute([$item]);$p->prepare('DELETE FROM menu_recipes WHERE menu_item_id=?')->execute([$item]);$p->prepare("DELETE FROM audit_events WHERE target_type='recipe' AND target_id=?")->execute([$item]);$p->prepare('DELETE FROM menu_items WHERE id=?')->execute([$item]);}
 if($ingredient)$p->prepare('DELETE FROM inventory_ingredients WHERE id=?')->execute([$ingredient]);
 foreach($presetIds as $id){$p->prepare("DELETE FROM audit_events WHERE target_type='discount_preset' AND target_id=?")->execute([$id]);$p->prepare('DELETE FROM discount_presets WHERE id=?')->execute([$id]);}$p->commit();echo "Disposable discount fixtures removed.\n";
}
