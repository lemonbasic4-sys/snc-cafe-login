<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/recipe.php';
require __DIR__.'/../includes/checkout.php';
require __DIR__.'/../includes/void-requests.php';
$p=snc_get_db();
if(!preg_match('/^snc_void_qa_[a-f0-9]+$/',$p->query('SELECT DATABASE()')->fetchColumn())) throw new LogicException('Disposable DB required');
function check_return(bool $ok,string $label):void{
    if(!$ok) throw new LogicException($label);
    echo "PASS $label\n";
}
$users=array_column($p->query('SELECT * FROM users WHERE is_active=1')->fetchAll(),null,'role');
$owner=$users['admin'];
$tag=bin2hex(random_bytes(5));
$p->exec("INSERT INTO menu_items(name,category,price,medium_price,large_price,is_available) VALUES('$tag','QA',100,120,140,1)");
$id=(int)$p->lastInsertId();
$p->exec("INSERT INTO inventory_ingredients(product_id,product_size,name,base_unit,current_stock) VALUES($id,'Large','$tag Large','pcs',10)");
$direct=(int)$p->lastInsertId();
$p->exec("INSERT INTO inventory_ingredients(name,base_unit,current_stock,is_active) VALUES('$tag fries','g',1000,1)");
$fries=(int)$p->lastInsertId();
snc_recipe_save($p,$owner,$id,0,[$fries],['100'],'recipe','Small');
snc_recipe_save($p,$owner,$id,0,[$fries],['150'],'recipe','Medium');
$order=snc_checkout_create($p,$users['cashier'],['request_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cash','amount_tendered'=>'1000',
    'items'=>array_map(fn($s)=>['menu_item_id'=>$id,'size'=>$s,'quantity'=>$s==='Large'?3:2],['Small','Medium','Large'])]);
$o=$order['id'];
snc_submit_void_request($p,$users['cashier'],['order_id'=>$o,'request_key'=>bin2hex(random_bytes(16)),'reason'=>'Wrong order']);
snc_recipe_save($p,$owner,$id,1,[$fries],['200'],'recipe','Small');
$p->exec("UPDATE orders SET kitchen_status='preparing' WHERE id=$o");
$p->exec("UPDATE order_items SET prepared_quantity=1 WHERE order_id=$o AND item_name LIKE '%(Large)'");
$lines=snc_void_stock_lines($p,$o,'preparing');
check_return(count($lines)===3 && array_sum(array_column($lines,'max'))===6,'prepared excluded');
$review=['request_id'=>snc_void_request_latest($p,$o)['id'],'decision'=>'approved','kitchen_status'=>'preparing','inventory_action'=>'restore'];
foreach($lines as $key=>$line) $qty[$key]=str_ends_with($line['item_name'],'(Large)')?2:1;
try{
    snc_review_void_request($p,$owner,$review+['restore_qty'=>$qty+[99999999=>1]]);
    throw new LogicException('Invalid return accepted');
}catch(InvalidArgumentException $e){}
check_return((int)$p->query("SELECT SUM(restored_quantity) FROM order_items WHERE order_id=$o")->fetchColumn()===0,'rollback invalid return');
for($i=0;$i<2;$i++) snc_review_void_request($p,$owner,$review+['restore_qty'=>$qty]);
$stock=fn($key)=>(float)$p->query("SELECT current_stock FROM inventory_ingredients WHERE id=$key")->fetchColumn();
check_return($stock($direct)===9.0 && $stock($fries)===750.0,'partial direct and original recipe amounts');
check_return((int)$p->query("SELECT COUNT(*) FROM inventory_movements WHERE order_id=$o AND movement_type='void_return'")->fetchColumn()===2,'shared ingredient and safe retry');
