<?php
declare(strict_types=1);
// Run only on a disposable database initialized with the schema and seed accounts.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../config/database.php';
require __DIR__.'/../includes/recipe.php';
require __DIR__.'/../includes/checkout.php';
require __DIR__.'/../includes/kitchen-availability.php';
$p=snc_get_db();
if (!preg_match('/^snc_(size_inventory|product_stock)_qa_[0-9]+$/',$p->query('SELECT DATABASE()')->fetchColumn())) {
    throw new LogicException('Use a disposable snc_size_inventory_qa_ database.');
}
function size_check(bool $ok,string $message): void {
    if (!$ok) throw new LogicException($message);
    echo "PASS $message\n";
}
$actors=$p->query('SELECT id,full_name,role FROM users WHERE is_active=1')->fetchAll();
$actors=array_column($actors,null,'role');
$tag='QA '.bin2hex(random_bytes(5));
$p->prepare("INSERT INTO menu_items(name,category,price,medium_price,large_price,is_available) VALUES(?,'QA',100,120,140,1)")->execute([$tag]);
$id=(int)$p->lastInsertId();
$stock=$p->prepare("INSERT INTO inventory_ingredients(product_id,product_size,name,base_unit) VALUES(?,?,?,'pcs')");
foreach (['Small','Medium','Large'] as $size) {
    $stock->execute([$id,$size,$tag.' '.$size]);
    $units[$size]=(int)$p->lastInsertId();
}
$readCard=fn()=>snc_menu_stock($p,$p->query("SELECT * FROM menu_items WHERE id=$id")->fetchAll())[0];
size_check(!$readCard()['is_available'],'zero stock blocks all sizes');
foreach (['Medium'=>10,'Large'=>15] as $size=>$count) {
    $change=['action'=>'movement','id'=>$units[$size],'request_key'=>bin2hex(random_bytes(16)),
        'entry_unit'=>'pcs','quantity'=>(string)$count,'movement_type'=>'delivery','reason'=>'QA'];
    snc_inventory_mutate($p,$actors['admin'],$change);
    snc_inventory_mutate($p,$actors['admin'],$change);
}
size_check($readCard()['stock_qty']===['Small'=>0,'Medium'=>10,'Large'=>15],'cashier shows direct stock by size');
size_check($readCard()['size_status']===['Small'=>'sold_out','Medium'=>'available','Large'=>'available'],'independent direct quantities');
$payment=['request_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cash','amount_tendered'=>'500',
    'items'=>[['menu_item_id'=>$id,'size'=>'Medium','quantity'=>2]]];
snc_checkout_create($p,$actors['cashier'],$payment);
snc_checkout_create($p,$actors['cashier'],$payment);
$balance=fn($size)=>(int)$p->query("SELECT current_stock FROM inventory_ingredients WHERE id=".$units[$size])->fetchColumn();
size_check([$balance('Small'),$balance('Medium'),$balance('Large')]===[0,8,15],'only Medium deducted once');
$ingredient=$p->prepare('INSERT INTO inventory_ingredients(name,base_unit,current_stock,is_active) VALUES(?,?,?,1)');
$ingredient->execute([$tag.' fries','g',1000]);$fries=(int)$p->lastInsertId();
$ingredient->execute([$tag.' small container','pcs',0]);$cup=(int)$p->lastInsertId();
$owner=$actors['admin'];
snc_recipe_save($p,$owner,$id,0,[$fries],['200'],'recipe');
snc_recipe_save($p,$owner,$id,0,[$fries,$cup],['100','1'],'recipe','Small');
snc_recipe_save($p,$owner,$id,0,[$fries],['150'],'recipe','Medium');
$status=fn()=>snc_menu_stock($p,$p->query("SELECT * FROM menu_items WHERE id=$id")->fetchAll())[0]['size_status'];
size_check($status()===['Small'=>'sold_out','Medium'=>'available','Large'=>'available'],'only Small sold out');
$pay=fn($sizes)=>snc_checkout_create($p,$actors['cashier'],[
    'request_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cash','amount_tendered'=>'1000',
    'items'=>array_map(fn($s)=>['menu_item_id'=>$id,'size'=>$s,'quantity'=>1],$sizes)
]);
$reject=function()use($pay){
    try {$pay(['Small']);} catch(RuntimeException $e) {
        if ($e instanceof PDOException || $e->getCode()!==409) throw $e;
        return true;
    }
    return false;
};
size_check($reject(),'no charge with missing packaging');
$card=snc_menu_stock($p,$p->query("SELECT * FROM menu_items WHERE id=$id")->fetchAll())[0];
size_check($card['stock_qty']===['Small'=>0,'Medium'=>6,'Large'=>5],'recipe quantities use the limiting ingredient');
size_check((float)$card['starting_price']===120.0,'starting price excludes sold-out size');
$p->exec("UPDATE inventory_ingredients SET current_stock=1 WHERE id=$cup");
size_check($status()['Small']==='available','restock enables Small');
$data=['id'=>$id,'expected_revision'=>1,'size'=>'Small','status'=>'sold_out'];
snc_availability_save($p,$actors['kitchen'],$data);
size_check($status()['Small']==='sold_out' && $reject(),'manual kitchen block enforced at checkout');
$data['expected_revision']=2;$data['status']='available';
snc_save_menu_status($p,$owner,$data);
$order=$pay(['Small','Medium','Large']);
size_check((float)$order['total_amount']===360.0,'mixed-size payment');
size_check((float)$p->query("SELECT current_stock FROM inventory_ingredients WHERE id=$fries")->fetchColumn()===550.0,'shared stock deducted with default and size overrides');
size_check($status()['Small']==='sold_out','last container consumed');
size_check($readCard()['stock_qty']===['Small'=>0,'Medium'=>3,'Large'=>2],'cashier quantities reflect mixed checkout');
size_check((int)$p->query("SELECT COUNT(*) FROM order_recipe_usage WHERE menu_item_id=$id")->fetchColumn()===4,'size-specific usage records');
size_check($balance('Medium')===8 && $balance('Large')===15,'recipe mode does not deduct direct stock');
