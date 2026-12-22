<?php
declare(strict_types=1);
require __DIR__.'/../config/database.php';require __DIR__.'/../includes/inventory.php';
$p=snc_get_db();if(!preg_match('/^snc_void_qa_[a-f0-9]+$/D',$p->query('SELECT DATABASE()')->fetchColumn()))throw new LogicException('Isolated QA database required.');
$user=$p->query("SELECT * FROM users WHERE role='admin' LIMIT 1")->fetch();
$p->exec("INSERT INTO menu_items(name,category,price,is_available) VALUES('QA Piece Count','QA',10,1)");$product=(int)$p->lastInsertId();
$p->prepare("INSERT INTO inventory_ingredients(name,base_unit,current_stock,product_id,product_size,is_active) VALUES('QA Piece Count','pcs',3,?,'',1)")->execute([$product]);$id=(int)$p->lastInsertId();
$stock=fn()=>$p->query('SELECT current_stock FROM inventory_ingredients WHERE id='.$id)->fetchColumn();
$call=fn($data)=>snc_inventory_mutate($p,$user,$data);
$add=['action'=>'movement','id'=>(string)$id,'request_key'=>bin2hex(random_bytes(16)),'movement_type'=>'delivery','entry_unit'=>'pcs','quantity'=>'5','reason'=>''];$call($add);$call($add);
if((float)$stock()!==8.0)throw new RuntimeException('Addition duplicated.');
$count=['action'=>'piece_count','id'=>(string)$id,'request_key'=>bin2hex(random_bytes(16)),'quantity'=>'0','expected_stock'=>'8.000','reason'=>''];$call($count);$call($count);
if((float)$stock()!==0.0)throw new RuntimeException('Zero count failed.');
$count['request_key']=bin2hex(random_bytes(16));$count['quantity']='4';$count['expected_stock']='0.000';$call($count);
$count['request_key']=bin2hex(random_bytes(16));$count['quantity']='2';
try{$call($count);throw new LogicException('Stale count accepted.');}catch(RuntimeException $e){if($e->getCode()!==409)throw $e;}
$count['request_key']=bin2hex(random_bytes(16));$count['expected_stock']='4.000';$count['quantity']='1.5';
try{$call($count);throw new LogicException('Fractional pieces accepted.');}catch(InvalidArgumentException $e){}
if((float)$stock()!==4.0)throw new RuntimeException('Failed count changed stock.');
echo "PASS: per-piece additions and actual counts support zero, safe retries, stale-count rejection and whole pieces.\n";
