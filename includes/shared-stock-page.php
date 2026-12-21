<?php
declare(strict_types=1);
require_once __DIR__.'/menu-sizes.php';
$search=is_string($_GET['search']??null)?mb_substr(trim($_GET['search']),0,120):'';
$status=in_array($_GET['status']??'',['ready','attention'],true)?$_GET['status']:'';
$rows=[];$error='';$page=1;$pages=1;
try{
    $p=snc_get_db();$q=$p->prepare('SELECT m.*,m.is_available AS manual_available,s.ingredient_id,s.revision AS shared_revision,i.current_stock AS shared_quantity,i.is_active AS supply_active,EXISTS(SELECT 1 FROM menu_item_images img WHERE img.menu_item_id=m.id) AS has_image FROM shared_stock_products s JOIN menu_items m ON m.id=s.menu_item_id JOIN inventory_ingredients i ON i.id=s.ingredient_id WHERE m.archived_at IS NULL AND LOCATE(?,m.name)>0 ORDER BY m.name,m.id');$q->execute([$search]);
    $rows=snc_menu_stock($p,$q->fetchAll(),true);
    $rows=array_values(array_filter($rows,fn($row)=>$status===''||($status==='ready'?(bool)$row['is_available']:!(bool)$row['is_available'])));
    $pages=max(1,(int)ceil(count($rows)/6));$page=min(max(1,(int)($_GET['page']??1)),$pages);$rows=array_slice($rows,($page-1)*6,6);
}catch(Throwable $e){http_response_code(503);$error='Shared stock is unavailable. Please try again.';}
snc_inventory_page_start($user,$csrfToken,'Shared Stock',$flash);
?>
<section class="snc-dashboard__header"><div><h1 class="snc-dashboard__title">Inventory</h1><p class="snc-dashboard__subtitle">Manage product stock and ingredient supplies.</p></div><a class="snc-menu-button" href="inventory-history.php">Stock History</a></section>
<section class="snc-card snc-coffee-workspace">
<nav class="snc-menu-actions" aria-label="Inventory views"><a class="snc-menu-button" href="inventory.php">All Products</a><a class="snc-menu-button snc-menu-button--primary" href="inventory.php?view=shared" aria-current="page">Shared Stock</a><a class="snc-menu-button" href="inventory.php?view=coffee">Coffee</a></nav>
<div class="snc-coffee-top"><h2>Shared stock</h2><a class="snc-menu-button" href="menu.php?new_shared=1">Add Product</a></div>
<p class="snc-coffee-hint">One supply for all sizes. Orders deduct the portion used by the size sold.</p>
<?php if($error): ?><p class="snc-menu-error" role="alert"><?= snc_inventory_escape($error) ?></p><?php else: ?>
<form class="snc-menu-filters snc-coffee-search" method="get"><input type="hidden" name="view" value="shared"><label>Search products<input name="search" maxlength="120" placeholder="Product name" value="<?= snc_inventory_escape($search) ?>"></label><label>Availability<select name="status"><option value="">All products</option><option value="ready"<?= $status==='ready'?' selected':'' ?>>Ready to sell</option><option value="attention"<?= $status==='attention'?' selected':'' ?>>Needs attention</option></select></label><button class="snc-menu-button" type="submit">Search</button><a class="snc-menu-button" href="inventory.php?view=shared">Reset</a></form>
<div class="snc-coffee-list">
<?php foreach($rows as $product):$id=(int)$product['id'];$sizes=array_keys(snc_menu_sizes($product)?:[''=>0]);
    $label=!(int)$product['manual_available']?'Selling paused':((int)$product['shared_revision']===0?'Portions needed':(!$product['supply_active']?'Supply inactive':($product['is_available']?'Ready to sell':'Unavailable')));
    $healthy=(bool)$product['is_available'];
?>
<article class="snc-coffee-card" id="shared-<?= $id ?>">
<header class="snc-coffee-card__head"><img src="<?= $product['has_image']?'../api/menu-image.php?id='.$id:'../assets/images/snc-dreamcatcher-emblem.svg' ?>" alt=""><div class="snc-coffee-card__identity"><div class="snc-coffee-card__title"><h3><?= snc_inventory_escape($product['name']) ?></h3><span class="snc-coffee-status <?= $healthy?'snc-coffee-status--available':'snc-coffee-status--paused' ?>"><?= $label ?></span></div><small><?= snc_inventory_escape($product['category']) ?></small></div><div class="snc-coffee-capacity"><strong><?= snc_inventory_qty($product['shared_quantity']) ?> g</strong><span>shared stock</span></div><div class="snc-menu-actions"><a class="snc-menu-button snc-menu-button--primary" href="shared-stock.php?from=shared&amp;item_id=<?= $id ?>">Manage Stock</a></div></header>
<div class="snc-table-wrap"><table class="snc-shared-list-table"><thead><tr><th>Size</th><th>Per serving</th><th>Estimated servings</th><th>Availability</th></tr></thead><tbody>
<?php foreach($sizes as $size):$recipe=snc_order_recipe($p,$id,$size);$part=null;foreach($recipe['parts']??[] as $entry)if((int)$entry['ingredient_id']===(int)$product['ingredient_id'])$part=$entry;
    $remaining=(int)($product['stock_remaining'][$size?:'Standard']??0);
    $sizeLabel=!(int)$product['manual_available']?'Selling paused':(!$part?'Portions needed':(!$product['supply_active']?'Supply inactive':($size!==''&&snc_size_status($product,$size)!=='available'?'Unavailable':($remaining>0?'Ready to sell':'Out of stock'))));
?>
<tr><td><?= snc_inventory_escape($size?:'Standard') ?></td><td><?= $part?snc_inventory_qty($part['quantity']).' g':'Not set' ?></td><td><?= number_format($remaining) ?> <?= $remaining===1?'serving':'servings' ?></td><td><span class="snc-coffee-ingredient-status <?= $sizeLabel==='Ready to sell'?'is-healthy':'is-blocked' ?>"><?= $sizeLabel ?></span></td></tr>
<?php endforeach; ?></tbody></table></div>
<footer class="snc-shared-list-footer"><span>All sizes use this stock. Serving estimates are not added together.</span><a href="inventory-history.php?ingredient_id=<?= (int)$product['ingredient_id'] ?>">Stock History</a></footer>
</article>
<?php endforeach; ?>
<?php if(!$rows): ?><p class="snc-coffee-hint">No shared-stock products match this view. Add an item with Shared stock (grams), or set up an existing product in All Products.</p><?php endif; ?>
</div>
<nav class="snc-menu-pagination" aria-label="Shared stock pages"><?php if($page>1): ?><a class="snc-menu-button" href="?<?= snc_inventory_escape(http_build_query(['view'=>'shared','search'=>$search,'status'=>$status,'page'=>$page-1])) ?>">Previous</a><?php endif; ?><span>Page <?= $page ?> of <?= $pages ?></span><?php if($page<$pages): ?><a class="snc-menu-button" href="?<?= snc_inventory_escape(http_build_query(['view'=>'shared','search'=>$search,'status'=>$status,'page'=>$page+1])) ?>">Next</a><?php endif; ?></nav>
<?php endif; ?></section>
<?php snc_inventory_page_end(); ?>
