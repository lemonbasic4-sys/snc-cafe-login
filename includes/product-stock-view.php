<?php
if (!isset($products,$user) || !$products || $user['role']!=='admin') exit;
$stockActions = static function (array $product, array $balance): void {
    if(!empty($product['shared_stock'])){ ?><a class="snc-menu-button" href="shared-stock.php?item_id=<?= (int)$product['id'] ?>">Manage Stock</a><?php return; }
    if(!empty($product['coffee_inventory'])){ ?><a class="snc-menu-button" href="inventory.php?view=coffee#coffee-<?= (int)$product['id'] ?>">Manage Ingredients</a><?php return; }
    $size=$balance['product_size'];
    $label=$product['name'].($size?' ('.$size.')':'');
    $balance['name']=$label;
    $recipe=$balance['tracking']==='recipe';
?>
  <div class="snc-stock-row-actions">
    <?php if(!$recipe): ?>
      <button type="button" class="snc-menu-button snc-stock-adjust" data-piece-stock="<?= snc_inventory_escape(json_encode($balance)) ?>" data-piece-action="add" aria-label="Add stock for <?= snc_inventory_escape($label) ?>">Add Stock</button>
      <button type="button" class="snc-menu-button" data-piece-stock="<?= snc_inventory_escape(json_encode($balance)) ?>" data-piece-action="count" aria-label="Update stock for <?= snc_inventory_escape($label) ?>">Update Stock</button>
    <?php elseif ((int)$balance['current_stock']): ?>
      <button type="button" class="snc-menu-button snc-stock-adjust" data-stock-movement="<?= snc_inventory_escape(json_encode($balance)) ?>" aria-label="Adjust stock for <?= snc_inventory_escape($label) ?>"><?= $recipe?'Stored units ('.(int)$balance['current_stock'].')':'Adjust stock' ?></button>
    <?php else: ?><a class="snc-stock-derived" href="inventory.php?view=ingredients">Adjust ingredients</a><?php endif; ?>
    <a class="snc-menu-button snc-stock-history" href="inventory-history.php?ingredient_id=<?= (int)$balance['id'] ?>" aria-label="Stock history for <?= snc_inventory_escape($label) ?>">History</a>
  </div>
<?php };
$stockQuantity = static function (array $balance, array $product): void {
    if ($balance['tracking']==='recipe'): ?>
      <?php $remaining=(int)($balance['remaining']??0);$shared=!empty($product['shared_stock']); ?><span class="snc-inventory-status<?= $shared?' snc-stock-serving-count':'' ?>" data-stock-status="<?= $remaining?'healthy':'out' ?>"><?= number_format($remaining) ?> <?= $shared?($remaining===1?'serving':'servings'):(!empty($product['coffee_inventory'])?($remaining===1?'cup remaining':'cups remaining'):($remaining===1?'serving remaining':'servings remaining')) ?></span>
    <?php else: ?>
      <span class="snc-inventory-status" data-stock-status="<?= (int)$balance['current_stock']?'healthy':'out' ?>"><?= number_format((int)$balance['current_stock']) ?> pcs</span>
    <?php endif;
};
$readyStatus=static function(array $product,array $balances):array {
    if(!$product['is_available'])return ['inactive','Selling paused'];
    if(!$balances)return ['inactive','Not configured'];
    $missingRecipe=true;$sizeEnabled=false;
    foreach($balances as $balance){
        $recipe=$balance['tracking']==='recipe';
        if(!$recipe||!empty($balance['has_recipe']))$missingRecipe=false;
        $size=$balance['product_size'];
        if($size===''||($product[strtolower($size).'_status']??'available')==='available')$sizeEnabled=true;
        if(($size===''||($product[strtolower($size).'_status']??'available')==='available')&&(!$recipe||!empty($balance['has_recipe']))&&($balance['remaining']??0)>0)return ['healthy','Ready to sell'];
    }
    if(!$sizeEnabled)return ['inactive','Sizes unavailable'];
    return $missingRecipe?['low',!empty($product['shared_stock'])?'Portions needed':'Recipe needed']:['out','Out of stock'];
};
?>
<div class="snc-stock-table-scroll" role="region" aria-label="Product stock" tabindex="0">
  <table class="snc-stock-list">
    <colgroup><col class="snc-stock-col-product"><col class="snc-stock-col-stock"><col class="snc-stock-col-tracking"><col class="snc-stock-col-availability"><col class="snc-stock-col-actions"></colgroup>
    <thead><tr><th scope="col">Product</th><th scope="col">Stock</th><th scope="col">Tracking</th><th scope="col">Availability</th><th scope="col">Actions</th></tr></thead>
    <?php foreach ($items as $product):
      $productName=snc_inventory_escape($product['name']);
      $sized=isset($product['medium_price'],$product['large_price']);
      $balance=$product['balances'][0]??null;
      $groupId='stock-product-'.(int)$product['id'];
      $tracks=array_values(array_unique(array_column($product['balances'],'tracking')));
      $tracking=count($tracks)>1?'Mixed':(($tracks[0]??'manual')==='recipe'?'Recipe':'Per piece');
      if(!empty($product['coffee_inventory']))$tracking='Coffee recipe';
      if(!empty($product['shared_stock']))$tracking='Shared stock (g)';
    ?>
    <tbody>
      <tr>
        <th scope="row"><div class="snc-stock-identity">
          <?php require __DIR__.'/product-photo.php'; ?>
          <div><strong><?= $productName ?></strong><small><?= snc_inventory_escape($product['category']) ?></small>
          <?php if ($sized): ?><span class="snc-stock-size-note">3 sizes</span><?php endif; ?></div>
        </div></th>
        <td><div class="snc-stock-quantity"><?php if(!empty($product['shared_stock'])): ?><strong class="snc-stock-shared-amount"><?= snc_inventory_qty($product['shared_quantity']) ?> g</strong><?php endif; ?><?php if ($sized): ?>
          <button type="button" class="snc-stock-size-toggle" data-stock-expand="<?= $groupId ?>" aria-expanded="false" aria-controls="<?= $groupId ?>-sizes" aria-label="View sizes for <?= $productName ?>">View sizes <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
        <?php elseif ($balance): $stockQuantity($balance,$product); else: ?><span class="snc-stock-derived">Not configured</span><?php endif; ?></div></td>
        <td><span class="snc-stock-tracking"><?= $tracking ?></span></td>
        <td><div class="snc-stock-availability">
          <button type="button" class="snc-stock-selling-switch" role="switch" aria-checked="<?= $product['is_available']?'true':'false' ?>" aria-label="Availability for <?= $productName ?>" data-product-status="<?= (int)$product['id'] ?>" data-next="<?= (int)!$product['is_available'] ?>">
            <span class="snc-stock-switch-track" aria-hidden="true"></span>
            <span><?= $product['is_available']?'Available':'Unavailable' ?></span>
          </button>
          <small role="alert" class="snc-menu-error"></small>
        </div></td>
        <td><?php if(!empty($product['shared_stock'])): ?><a class="snc-menu-button" href="shared-stock.php?item_id=<?= (int)$product['id'] ?>">Manage Stock</a><?php elseif ($sized): ?><span class="snc-stock-derived">Manage stock by size</span><?php elseif ($balance): $stockActions($product,$balance); else: ?><span class="snc-stock-derived">Not configured</span><?php endif; ?></td>
      </tr>
    </tbody>
    <?php if ($sized): ?>
    <tbody id="<?= $groupId ?>-sizes" class="snc-stock-size-rows" hidden>
      <?php foreach ($product['balances'] as $balance):
        $size=$balance['product_size'];
        $manual=$product[strtolower($size).'_status']??'available';
      ?>
      <tr>
        <th scope="row"><span class="snc-stock-child-name"><?= snc_inventory_escape($size) ?><small><?= $productName ?></small></span></th>
        <td><?php $stockQuantity($balance,$product); ?></td>
        <td><?php if(!empty($product['shared_stock'])): ?><span class="snc-stock-derived"><?= !empty($balance['portion_quantity'])?snc_inventory_qty($balance['portion_quantity']).' g per serving':'Portion not set' ?></span><?php elseif(!empty($product['coffee_inventory'])||$balance['tracking']==='recipe'): ?><span class="snc-stock-tracking"><?= !empty($product['coffee_inventory'])?'Coffee recipe':($balance['tracking']==='recipe'?'Recipe':'Per piece') ?></span><?php endif; ?></td>
        <td><?php [$state,$label]=$readyStatus($product,[$balance]); ?><span class="snc-stock-derived"><?= $state==='healthy'?'Available':'Unavailable' ?></span></td>
        <td><?php if(empty($product['shared_stock']))$stockActions($product,$balance); ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if(!empty($product['shared_stock'])&&$product['balances']): ?><tr><td colspan="5" class="snc-stock-shared-note">All sizes use the same stock. These estimates are not added together.</td></tr><?php endif; ?>
      <?php if (!$product['balances']): ?><tr><td colspan="5">Stock sizes are not configured for this product.</td></tr><?php endif; ?>
    </tbody>
    <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!$items): ?><tbody><tr><td colspan="5"><?= $search!=='' || $category!==''?'No matching products.':'Add an item in Menu Management to start tracking stock.' ?></td></tr></tbody><?php endif; ?>
  </table>
</div>
<?php
$pageFilters=['search'=>$search,'category'=>$category];
if(!empty($pieceOnly))$pageFilters['view']='piece';
if (isset($_GET['item_id'])) $pageFilters['item_id']=$focusedItem;
?>
<footer class="snc-stock-footer">
  <span><?= $total?'Showing '.(($page-1)*$productPageSize+1).'–'.min($page*$productPageSize,$total).' of '.$total.' products':'No products found' ?></span>
  <nav aria-label="Product pages">
    <a class="snc-stock-page-prev" <?= $page>1?'href="?'.snc_inventory_escape(http_build_query($pageFilters+['page'=>$page-1])).'"':'aria-disabled="true"' ?>>&#8249; Previous</a>
    <span>Page <?= $page ?> of <?= $pages ?></span>
    <a class="snc-stock-page-next" <?= $page<$pages?'href="?'.snc_inventory_escape(http_build_query($pageFilters+['page'=>$page+1])).'"':'aria-disabled="true"' ?>>Next &#8250;</a>
  </nav>
</footer>
