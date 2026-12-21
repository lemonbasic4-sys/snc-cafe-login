<?php
declare(strict_types=1);

/** Caller owns the transaction and writes the returned audit snapshot. */
function snc_menu_remove(PDO $pdo,int $id,string $name,string $action): array
{
    if(!$pdo->inTransaction())throw new LogicException('Menu removal requires a transaction.');
    if(!in_array($action,['archive_item','delete_item'],true))throw new InvalidArgumentException('Invalid removal action.');
    $q=$pdo->prepare('SELECT name,category,price,medium_price,large_price,is_available,availability_status,archived_at FROM menu_items WHERE id=? FOR UPDATE');
    $q->execute([$id]);$item=$q->fetch();
    if(!$item||$item['name']!==$name)throw new RuntimeException('Item changed or removed. Refresh the menu.');
    $before=$item;$before['archived']=$item['archived_at']!==null;unset($before['archived_at']);
    if($action==='archive_item'){
        if($item['archived_at']!==null)throw new RuntimeException('This item is already archived. Refresh the menu.');
        $pdo->prepare("UPDATE menu_items SET archived_at=NOW(),is_available=0,availability_status='temporarily_unavailable',availability_revision=availability_revision+1 WHERE id=?")->execute([$id]);
        return ['before'=>$before,'after'=>array_replace($before,['archived'=>true,'is_available'=>0,'availability_status'=>'temporarily_unavailable']),'action'=>'item_archived','message'=>'Item archived. Stock, recipes, photos, and past orders are preserved.'];
    }
    if($item['archived_at']===null)throw new RuntimeException('Archive this item first. Permanent deletion is only for unused archived items.');
    $q=$pdo->prepare('SELECT 1 FROM coffee_inventory_products WHERE menu_item_id=?');$q->execute([$id]);
    if($q->fetchColumn())throw new RuntimeException('This item has a coffee inventory setup. Keep it archived to preserve its supplies and history.');
    $q=$pdo->prepare('SELECT 1 FROM shared_stock_products WHERE menu_item_id=?');$q->execute([$id]);if($q->fetchColumn())throw new RuntimeException('This item has shared stock. Keep it archived to preserve its supply and history.');
    $q=$pdo->prepare('SELECT 1 FROM order_items WHERE menu_item_id=? LIMIT 1 FOR UPDATE');$q->execute([$id]);
    if($q->fetchColumn())throw new RuntimeException('This item has order history. Keep it archived to preserve its records.');
    $q=$pdo->prepare('SELECT id,current_stock FROM inventory_ingredients WHERE product_id=? ORDER BY id FOR UPDATE');$q->execute([$id]);$stock=$q->fetchAll();
    foreach($stock as $row){
        if((float)$row['current_stock']!==0.0)throw new RuntimeException('This item still has stock. Keep it archived, or restore it and handle the stock in Inventory.');
        $history=$pdo->prepare('SELECT 1 FROM inventory_movements WHERE ingredient_id=? LIMIT 1 FOR UPDATE');$history->execute([$row['id']]);
        if($history->fetchColumn())throw new RuntimeException('This item has inventory history. Keep it archived to preserve its records.');
    }
    $pdo->prepare('UPDATE inventory_ingredients SET is_active=0 WHERE product_id=?')->execute([$id]);
    $pdo->prepare('DELETE FROM menu_recipe_ingredients WHERE menu_item_id=?')->execute([$id]);
    $pdo->prepare('DELETE FROM menu_recipes WHERE menu_item_id=?')->execute([$id]);
    $pdo->prepare('DELETE FROM menu_items WHERE id=?')->execute([$id]);
    return ['before'=>$before,'after'=>null,'action'=>'item_deleted','message'=>'Unused item permanently deleted.'];
}
