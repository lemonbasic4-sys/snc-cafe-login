<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../config/database.php';require __DIR__.'/../includes/shared-stock.php';require __DIR__.'/../includes/checkout.php';require __DIR__.'/../includes/void-requests.php';require __DIR__.'/../includes/coffee-inventory.php';
$p=snc_get_db();if(!preg_match('/^snc_void_qa_[a-f0-9]+$/D',$p->query('SELECT DATABASE()')->fetchColumn()))throw new LogicException('Isolated QA database required.');
function shared_check(bool $ok,string $label):void{if(!$ok)throw new LogicException($label);echo "PASS: $label\n";}
function shared_reject(callable $fn,string $label):void{try{$fn();}catch(InvalidArgumentException|RuntimeException $e){if($e instanceof PDOException)throw $e;echo "PASS: $label\n";return;}throw new LogicException($label);}
$users=array_column($p->query('SELECT * FROM users WHERE is_active=1')->fetchAll(),null,'role');$owner=$users['admin'];$cashier=$users['cashier'];
$p->exec("INSERT INTO menu_items(name,category,price,medium_price,large_price,is_available) VALUES('QA Shared Fries','QA',59,79,99,1)");$id=(int)$p->lastInsertId();
foreach(['Small','Medium','Large'] as $size)$p->prepare("INSERT INTO inventory_ingredients(product_id,product_size,name,base_unit,current_stock) VALUES(?,?,?,'pcs',5)")->execute([$id,$size,'QA original '.$size.' fries']);
$identity=function($id,$action)use($p){$q=$p->prepare('SELECT m.availability_revision,s.revision,i.current_stock FROM menu_items m LEFT JOIN shared_stock_products s ON s.menu_item_id=m.id LEFT JOIN inventory_ingredients i ON i.id=s.ingredient_id WHERE m.id=?');$q->execute([$id]);$r=$q->fetch();return ['item_id'=>$id,'action'=>$action,'revision'=>(string)($r['revision']??0),'menu_revision'=>(string)$r['availability_revision'],'expected_stock'=>$r['current_stock']??'0.000','request_key'=>bin2hex(random_bytes(16))];};
$balance=function($id)use($p){$q=$p->prepare('SELECT i.current_stock FROM shared_stock_products s JOIN inventory_ingredients i ON i.id=s.ingredient_id WHERE s.menu_item_id=?');$q->execute([$id]);return (float)$q->fetchColumn();};
$setup=$identity($id,'setup')+['quantity'=>'1000','portions'=>['Small'=>'100','Medium'=>'150','Large'=>'200']];
shared_reject(fn()=>snc_shared_stock_save($p,$cashier,$setup),'cashier cannot configure shared stock');
$bad=$setup;$bad['portions']['Large']='0';shared_reject(fn()=>snc_shared_stock_save($p,$owner,$bad),'zero portion rejected');
$q=$p->prepare('SELECT COUNT(*) FROM shared_stock_products WHERE menu_item_id=?');$q->execute([$id]);shared_check((int)$q->fetchColumn()===0,'invalid conversion rolls back supply, movements and recipe changes');
snc_shared_stock_save($p,$owner,$setup);snc_shared_stock_save($p,$owner,$setup);shared_check($balance($id)===1000.0,'measured starting stock saves exactly once');
$q=$p->prepare('SELECT SUM(current_stock) FROM inventory_ingredients WHERE product_id=?');$q->execute([$id]);shared_check((float)$q->fetchColumn()===15.0,'old piece counts remain unchanged and are not converted to grams');
$q=$p->prepare('SELECT ingredient_id FROM shared_stock_products WHERE menu_item_id=?');$q->execute([$id]);$ingredient=(int)$q->fetchColumn();
$recipes=array_map(fn($size)=>snc_order_recipe($p,$id,$size),['Small','Medium','Large']);shared_check(count(array_unique(array_map(fn($r)=>$r['parts'][0]['ingredient_id'],$recipes)))===1,'all sizes use the same supply');
$order=['request_key'=>bin2hex(random_bytes(16)),'items'=>[['menu_item_id'=>$id,'size'=>'Small','quantity'=>1],['menu_item_id'=>$id,'size'=>'Medium','quantity'=>2],['menu_item_id'=>$id,'size'=>'Large','quantity'=>1]],'payment_method'=>'cash','amount_tendered'=>'1000'];
$sale=snc_checkout_create($p,$cashier,$order);snc_checkout_create($p,$cashier,$order);shared_check($balance($id)===400.0,'mixed sizes deduct 600 g from one stock exactly once');
$snapshot=snc_menu_stock($p,[['id'=>$id,'is_available'=>1,'price'=>59,'medium_price'=>79,'large_price'=>99]],true)[0];shared_check($snapshot['stock_remaining']===['Small'=>4,'Medium'=>2,'Large'=>2],'remaining portions reflect the same shared balance');
$over=$order;$over['request_key']=bin2hex(random_bytes(16));$over['items']=[['menu_item_id'=>$id,'size'=>'Large','quantity'=>3]];shared_reject(fn()=>snc_checkout_create($p,$cashier,$over),'insufficient shared supply blocks checkout');
$stale=$identity($id,'count')+['quantity'=>'0','reason'=>'Physical stock depleted'];$stale['expected_stock']='1000.000';shared_reject(fn()=>snc_shared_stock_save($p,$owner,$stale),'stale physical count cannot overwrite a sale');
$add=$identity($id,'add')+['quantity'=>'100','reason'=>'New delivery'];snc_shared_stock_save($p,$owner,$add);snc_shared_stock_save($p,$owner,$add);shared_check($balance($id)===500.0,'stock addition is safe to retry');
$portions=$identity($id,'portions')+['portions'=>['Small'=>'125','Medium'=>'175','Large'=>'250']];snc_shared_stock_save($p,$owner,$portions);shared_check($balance($id)===500.0,'editing portions does not change stock');
snc_shared_stock_save($p,$owner,$identity($id,'count')+['quantity'=>'0','reason'=>'Measured supply used up']);shared_check($balance($id)===0.0,'physical stock count can set the supply to zero');
shared_reject(fn()=>snc_checkout_create($p,$cashier,array_replace($order,['request_key'=>bin2hex(random_bytes(16))])),'zero shared stock blocks every size');
shared_reject(fn()=>snc_coffee_mutate($p,$owner,['action'=>'enroll','item_id'=>$id,'request_key'=>bin2hex(random_bytes(16))]),'shared-stock product cannot accidentally become coffee');
$q=$p->prepare('SELECT id FROM inventory_ingredients WHERE product_id=? LIMIT 1');$q->execute([$id]);$old=(int)$q->fetchColumn();
shared_reject(fn()=>snc_inventory_mutate($p,$owner,['action'=>'movement','id'=>$old,'request_key'=>bin2hex(random_bytes(16))]),'old per-piece stock cannot be adjusted after conversion');
snc_submit_void_request($p,$cashier,['order_id'=>$sale['id'],'request_key'=>bin2hex(random_bytes(16)),'reason'=>'Wrong fries order']);$restore=[];foreach(snc_void_stock_lines($p,$sale['id'],'pending') as $line)$restore[$line['id']]=$line['max'];
snc_review_void_request($p,$owner,['request_id'=>snc_void_request_latest($p,$sale['id'])['id'],'decision'=>'approved','kitchen_status'=>'pending','inventory_action'=>'restore','restore_qty'=>$restore]);shared_check($balance($id)===600.0,'approved void restores original grams even after portions change');
$p->exec("INSERT INTO menu_items(name,category,price,is_available) VALUES('QA Shared Single','QA',50,1)");$single=(int)$p->lastInsertId();snc_shared_stock_save($p,$owner,$identity($single,'setup')+['quantity'=>'500','portions'=>['Standard'=>'80']]);shared_check($balance($single)===500.0,'single-size shared stock accepts a Standard portion');
$optional=$identity($single,'add')+['quantity'=>'10'];snc_shared_stock_save($p,$owner,$optional);snc_shared_stock_save($p,$owner,$optional);shared_check($balance($single)===510.0,'stock addition accepts a missing reason and retries safely');
snc_shared_stock_save($p,$owner,$identity($single,'count')+['quantity'=>'400','reason'=>'']);shared_check($balance($single)===400.0,'stock count accepts a blank reason');
snc_shared_stock_save($p,$owner,$identity($single,'add')+['quantity'=>'5','reason'=>'   ']);shared_check($balance($single)===405.0,'stock addition accepts a whitespace-only reason');
shared_reject(fn()=>snc_shared_stock_save($p,$owner,$identity($single,'add')+['quantity'=>'5','reason'=>['invalid']]),'supplied stock reason must be text');
