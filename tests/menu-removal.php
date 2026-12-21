<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';require __DIR__.'/../includes/menu-removal.php';require __DIR__.'/../includes/audit.php';
$p=snc_get_db();$tag='QA removal '.bin2hex(random_bytes(5));
function removal_expect(bool $ok,string $label): void{if(!$ok)throw new LogicException($label);echo "PASS: $label\n";}
function removal_reject(callable $fn,string $label):void{try{$fn();}catch(RuntimeException $e){if($e instanceof PDOException)throw $e;echo "PASS: $label\n";return;}throw new LogicException($label);}
$p->beginTransaction();
try{
    $owner=$p->query("SELECT id,full_name FROM users WHERE role='admin' LIMIT 1")->fetch();
    $new=function(string $suffix)use($p,$tag){$p->prepare('INSERT INTO menu_items(name,category,price,is_available) VALUES(?,?,10,1)')->execute([$tag.$suffix,'QA']);return (int)$p->lastInsertId();};
    $id=$new(' stock');
    $p->prepare("INSERT INTO inventory_ingredients(name,base_unit,current_stock,product_id) VALUES(?,'pcs',3,?)")->execute([$tag,$id]);$stock=(int)$p->lastInsertId();
    removal_reject(fn()=>snc_menu_remove($p,$id,$tag.' stock','delete_item'),'active item must be archived first');
    $r=snc_menu_remove($p,$id,$tag.' stock','archive_item');snc_audit_write($p,$owner,'menu',$r['action'],'menu_item',$id,$tag,$r['before'],$r['after']);
    $q=$p->prepare('SELECT is_available,archived_at FROM menu_items WHERE id=?');$q->execute([$id]);$row=$q->fetch();
    removal_expect(!(int)$row['is_available']&&$row['archived_at']!==null,'archive stops sales and retains menu record');
    $q=$p->prepare('SELECT current_stock FROM inventory_ingredients WHERE id=?');$q->execute([$stock]);removal_expect($q->fetchColumn()==='3.000','archive preserves stock quantity');
    removal_reject(fn()=>snc_menu_remove($p,$id,$tag.' stock','delete_item'),'archived item with stock cannot be deleted');
    $p->prepare('UPDATE inventory_ingredients SET current_stock=0 WHERE id=?')->execute([$stock]);
    $p->prepare("INSERT INTO inventory_movements(ingredient_id,ingredient_name,base_unit,movement_type,quantity_delta,balance_before,balance_after,reason,actor_id,actor_name,request_key,request_hash) VALUES(?,?,'pcs','waste',-3,3,0,'QA',?,?,?,?)")->execute([$stock,$tag,$owner['id'],$owner['full_name'],bin2hex(random_bytes(16)),str_repeat('0',64)]);
    removal_reject(fn()=>snc_menu_remove($p,$id,$tag.' stock','delete_item'),'zero stock with inventory history cannot be deleted');
    $sold=$new(' sold');$p->prepare('INSERT INTO orders(order_number) VALUES(?)')->execute([$tag]);$order=(int)$p->lastInsertId();
    $p->prepare('INSERT INTO order_items(order_id,menu_item_id,item_name,unit_price,quantity,line_total) VALUES(?,?,?,10,1,10)')->execute([$order,$sold,$tag]);
    snc_menu_remove($p,$sold,$tag.' sold','archive_item');
    removal_reject(fn()=>snc_menu_remove($p,$sold,$tag.' sold','delete_item'),'order history blocks permanent deletion');
    $q=$p->prepare('SELECT menu_item_id FROM order_items WHERE order_id=?');$q->execute([$order]);removal_expect((int)$q->fetchColumn()===$sold,'archive preserves order links');
    $unused=$new(' unused');snc_menu_remove($p,$unused,$tag.' unused','archive_item');$r=snc_menu_remove($p,$unused,$tag.' unused','delete_item');
    snc_audit_write($p,$owner,'menu',$r['action'],'menu_item',$unused,$tag,$r['before'],$r['after']);
    $q=$p->prepare('SELECT COUNT(*) FROM menu_items WHERE id=?');$q->execute([$unused]);removal_expect((int)$q->fetchColumn()===0,'unused archived item can be permanently deleted');
    removal_expect(snc_audit_report($p,['search'=>$tag,'activity'=>'menu:item_deleted'])['total']===1,'permanent deletion is audited');
}finally{$p->rollBack();}
echo "QA removal fixtures rolled back.\n";
