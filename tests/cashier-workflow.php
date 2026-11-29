<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/checkout.php';
require __DIR__.'/../includes/active-orders.php';
require __DIR__.'/../includes/recipe.php';
function workflow_expect(bool $ok,string $label): void {if(!$ok)throw new LogicException($label);echo "PASS: $label\n";}
function workflow_reject(callable $fn,int $code,string $label): void {
    try{$fn();}catch(InvalidArgumentException $e){if($code!==422)throw $e;echo "PASS: $label\n";return;}
    catch(RuntimeException $e){if($e instanceof PDOException||$e->getCode()!==$code)throw $e;echo "PASS: $label\n";return;}
    throw new LogicException($label);
}
$p=snc_get_db();$tag='QA workflow '.bin2hex(random_bytes(6));$item=0;$ingredient=0;$orders=[];$carts=[];$requests=[];$preset=0;
try{
    $cashier=$p->query("SELECT id,full_name,role FROM users WHERE role='cashier' AND is_active=1 LIMIT 1")->fetch();
    $owner=$p->query("SELECT id,full_name,role FROM users WHERE role='admin' AND is_active=1 LIMIT 1")->fetch();
    if(!$cashier||!$owner)throw new LogicException('Active cashier and owner required.');
    $other=array_replace($cashier,['id'=>$owner['id']]);
    $p->prepare('INSERT INTO menu_items(name,category,price,is_available) VALUES(?,?,10,1)')->execute([$tag,'QA']);$item=(int)$p->lastInsertId();
    $p->prepare("INSERT INTO inventory_ingredients(name,base_unit,current_stock,is_active) VALUES(?,'ml',100,1)")->execute([$tag]);$ingredient=(int)$p->lastInsertId();
    snc_recipe_save($p,$owner,$item,0,[$ingredient],['5'],'recipe');
    $method=array_key_first(snc_settings_methods(snc_settings_get($p)));
    $base=['request_key'=>bin2hex(random_bytes(16)),'items'=>[['menu_item_id'=>$item,'quantity'=>2,'notes'=>'Less ice']],'order_type'=>'takeout','table_or_note'=>$tag,'payment_method'=>$method,'discount'=>['kind'=>'none']];
    $stock=function()use($p,$ingredient){$q=$p->prepare('SELECT current_stock FROM inventory_ingredients WHERE id=?');$q->execute([$ingredient]);return $q->fetchColumn();};
    workflow_reject(fn()=>snc_held_save($p,$owner,$base),403,'owner cannot hold cashier carts');
    $save=snc_held_save($p,$cashier,$base);$carts[]=$save['id'];
    workflow_expect(snc_held_save($p,$cashier,$base)===$save,'hold retry returns the same saved cart');
    workflow_expect($stock()==='100.000','holding does not reserve or deduct ingredients');
    $q=$p->prepare('SELECT COUNT(*) FROM orders WHERE table_or_note=?');$q->execute([$tag]);workflow_expect((int)$q->fetchColumn()===0,'holding creates no paid or kitchen order');
    workflow_expect(in_array($save['id'],array_map('intval',array_column(snc_held_list($p,$cashier)['carts'],'id')),true),'saved cart appears in cashier held queue');
    workflow_reject(fn()=>snc_held_resume($p,$other,$save['id']),404,'other account cannot resume the cart');
    workflow_reject(fn()=>snc_held_dismiss($p,$other,['id'=>$save['id'],'revision'=>1]),404,'other account cannot remove the cart');
    $r=snc_held_resume($p,$cashier,$save['id'])['cart'];workflow_expect($r['items'][0]['notes']==='Less ice'&&$r['order_type']==='takeout'&&$r['table_or_note']===$tag,'resume preserves item notes, quantity, type, and customer');
    $p->prepare('UPDATE menu_items SET price=11,is_available=0 WHERE id=?')->execute([$item]);
    $r=snc_held_resume($p,$cashier,$save['id'])['cart'];workflow_expect($r['items'][0]['price']===1100&&count($r['issues'])===2,'resume exposes changed prices and sold-out items');
    $checkout=$base;unset($checkout['discount']);$checkout['request_key']=bin2hex(random_bytes(16));$checkout['amount_tendered']='30.00';$checkout['held_cart']=['id'=>$save['id'],'revision'=>1];
    workflow_reject(fn()=>snc_checkout_create($p,$cashier,$checkout),422,'sold-out item cannot be charged');workflow_expect($stock()==='100.000','sold-out checkout leaves stock unchanged');
    $p->prepare('UPDATE menu_items SET price=10,is_available=1 WHERE id=?')->execute([$item]);
    $updated=$base;$updated['request_key']=bin2hex(random_bytes(16));$updated['held_cart']=['id'=>$save['id'],'revision'=>1];$updated['items'][0]['notes']='No sugar';
    $save2=snc_held_save($p,$cashier,$updated);workflow_expect($save2['id']===$save['id']&&$save2['revision']===2,'reholding updates the existing cart and revision');
    workflow_expect(snc_held_save($p,$cashier,$base)===$save,'old save retry remains idempotent after later edits');
    workflow_reject(fn()=>snc_checkout_create($p,$cashier,$checkout),409,'stale resumed cart cannot be charged');
    $checkout['held_cart']['revision']=2;$checkout['items'][0]['notes']='No sugar';$checkout['request_key']=bin2hex(random_bytes(16));
    $o=snc_checkout_create($p,$cashier,$checkout);$orders[]=$o['id'];
    workflow_expect($stock()==='90.000','resumed checkout deducts recipe stock exactly once');
    workflow_expect(snc_checkout_create($p,$cashier,$checkout)['id']===$o['id'],'checkout retry returns original paid order');
    workflow_reject(fn()=>snc_checkout_create($p,$cashier,array_replace($checkout,['request_key'=>bin2hex(random_bytes(16))])),409,'second checkout key cannot pay the held cart again');
    workflow_reject(fn()=>snc_held_resume($p,$cashier,$save['id']),409,'paid cart cannot be resumed');
    $save=snc_held_save($p,$cashier,array_replace($base,['request_key'=>bin2hex(random_bytes(16))]));$carts[]=$save['id'];
    snc_held_dismiss($p,$cashier,['id'=>$save['id'],'revision'=>1]);workflow_reject(fn()=>snc_held_resume($p,$cashier,$save['id']),409,'removed hold cannot be resumed');
    $p->prepare("INSERT INTO discount_presets(name,discount_type,discount_value,is_active) VALUES(?,'fixed',1,1)")->execute([$tag]);$preset=(int)$p->lastInsertId();
    $withDiscount=$base;$withDiscount['request_key']=bin2hex(random_bytes(16));$withDiscount['discount']=['kind'=>'preset','preset_id'=>$preset,'preset_revision'=>1];
    $save=snc_held_save($p,$cashier,$withDiscount);$carts[]=$save['id'];
    workflow_expect(snc_held_resume($p,$cashier,$save['id'])['cart']['discount']['preset_id']===$preset,'owner discount survives a general hold');
    $p->prepare('UPDATE discount_presets SET revision=revision+1 WHERE id=?')->execute([$preset]);
    $r=snc_held_resume($p,$cashier,$save['id'])['cart'];workflow_expect($r['discount']['kind']==='none'&&count($r['issues'])===1,'changed preset is removed with a review message');
    $convert=$base;$convert['request_key']=bin2hex(random_bytes(16));$save=snc_held_save($p,$cashier,$convert);$carts[]=$save['id'];
    $convert['request_key']=bin2hex(random_bytes(16));$convert['held_cart']=['id'=>$save['id'],'revision'=>1];$convert['discount']=['kind'=>'custom','discount_type'=>'fixed','discount_value'=>'1','reason'=>'QA approval'];
    $request=snc_discount_request($p,$cashier,$convert);$requests[]=$request['request_id'];
    workflow_expect(snc_discount_request($p,$cashier,$convert)['request_id']===$request['request_id'],'approval conversion can be retried');
    workflow_reject(fn()=>snc_held_resume($p,$cashier,$save['id']),409,'approval conversion closes original general hold');
    $sample=[];
    foreach(['preparing','ready','completed','voided','unpaid'] as $state){$pay=array_replace($base,['request_key'=>bin2hex(random_bytes(16)),'amount_tendered'=>'30.00']);$order=snc_checkout_create($p,$cashier,$pay);$orders[]=$order['id'];$sample[$state]=$order['id'];
        if(in_array($state,['voided','unpaid'],true))$p->prepare('UPDATE orders SET payment_status=? WHERE id=?')->execute([$state,$order['id']]);
        else $p->prepare('UPDATE orders SET kitchen_status=? WHERE id=?')->execute([$state,$order['id']]);
    }
    $seen=[];$pages=1;for($page=1;$page<=$pages;$page++){$active=snc_cashier_active_orders($p,'all',$page);$pages=$active['pages'];$seen=array_merge($seen,array_map('intval',array_column($active['orders'],'id')));}
    workflow_expect(in_array($o['id'],$seen,true)&&in_array($sample['preparing'],$seen,true)&&in_array($sample['ready'],$seen,true),'active view includes pending, preparing, and ready paid orders');
    workflow_expect(!in_array($sample['completed'],$seen,true)&&!in_array($sample['voided'],$seen,true)&&!in_array($sample['unpaid'],$seen,true),'active view excludes completed, voided, and unpaid orders');
    $ready=snc_cashier_active_orders($p,'ready');workflow_expect(count(array_filter($ready['orders'],fn($r)=>$r['kitchen_status']!=='ready'))===0,'status filter returns only selected kitchen status');
    workflow_reject(fn()=>snc_cashier_active_orders($p,'voided'),422,'invalid active status rejected');
    workflow_expect(snc_cashier_active_orders($p,'all',999999)['page']===snc_cashier_active_orders($p)['pages'],'active pages clamp to available results');
}finally{
    if($p->inTransaction())$p->rollBack();$p->beginTransaction();
    foreach($carts as $id)$p->prepare('DELETE FROM held_carts WHERE id=?')->execute([$id]);
    foreach($requests as $id){$p->prepare('DELETE FROM in_app_notifications WHERE discount_request_id=?')->execute([$id]);$p->prepare("DELETE FROM audit_events WHERE target_type='discount_request' AND target_id=?")->execute([$id]);$p->prepare('DELETE FROM discount_requests WHERE id=?')->execute([$id]);}
    foreach($orders as $id){foreach(['inventory_movements','order_recipe_usage','order_requests'] as $table)$p->prepare("DELETE FROM $table WHERE order_id=?")->execute([$id]);$p->prepare("DELETE FROM audit_events WHERE target_type='order' AND target_id=?")->execute([$id]);$p->prepare('DELETE FROM orders WHERE id=?')->execute([$id]);}
    if($item){$p->prepare('DELETE FROM menu_recipe_ingredients WHERE menu_item_id=?')->execute([$item]);$p->prepare('DELETE FROM menu_recipes WHERE menu_item_id=?')->execute([$item]);$p->prepare("DELETE FROM audit_events WHERE target_type='recipe' AND target_id=?")->execute([$item]);$p->prepare('DELETE FROM menu_items WHERE id=?')->execute([$item]);}
    if($ingredient)$p->prepare('DELETE FROM inventory_ingredients WHERE id=?')->execute([$ingredient]);
    if($preset)$p->prepare('DELETE FROM discount_presets WHERE id=?')->execute([$preset]);
    $p->commit();echo "Disposable workflow fixtures removed.\n";
}
