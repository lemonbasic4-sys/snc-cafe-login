<?php
if (!isset($products,$user) || !$products || $user['role']!=='admin') exit;
$stockActions = static function (array $product, array $balance): void {
    $size=$balance['product_size'];
    $label=$product['name'].($size?' ('.$size.')':'');
    $balance['name']=$label;
    $recipe=$balance['tracking']==='recipe';
    $menuId='stock-actions-'.(int)$balance['id'];
?>
  <div class="snc-stock-row-actions">
    <?php if (!$recipe || (int)$balance['current_stock']): ?>
      <button type="button" class="snc-menu-button snc-stock-adjust" data-stock-movement="<?= snc_inventory_escape(json_encode($balance)) ?>" aria-label="Adjust stock for <?= snc_inventory_escape($label) ?>"><?= $recipe?'Stored units ('.(int)$balance['current_stock'].')':'Adjust stock' ?></button>
    <?php else: ?><a class="snc-stock-derived" href="inventory.php?view=ingredients">Adjust ingredients</a><?php endif; ?>
    <button type="button" class="snc-menu-button snc-stock-more" popovertarget="<?= $menuId ?>" aria-label="More actions for <?= snc_inventory_escape($label) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg></button>
    <div class="snc-stock-action-menu" id="<?= $menuId ?>" popover>
      <a href="recipe.php?item_id=<?= (int)$product['id'] ?>&amp;size=<?= rawurlencode($size) ?>">Manage recipe</a>
      <a href="inventory-history.php?ingredient_id=<?= (int)$balance['id'] ?>">View history</a>
    </div>
  </div>
<?php };
$stockQuantity = static function (array $balance): void {
    if ($balance['tracking']==='recipe'): ?>
      <span class="snc-stock-derived">From ingredients</span>
    <?php else: ?>
      <span class="snc-inventory-status" data-stock-status="<?= (int)$balance['current_stock']?'healthy':'out' ?>"><?= number_format((int)$balance['current_stock']) ?> pcs</span>
      <?php if (!(int)$balance['current_stock']): ?><small class="snc-stock-note">Out of stock</small><?php endif; ?>
    <?php endif;
};
?>
<div class="snc-stock-table-scroll" role="region" aria-label="Product stock" tabindex="0">
  <table class="snc-stock-list">
    <colgroup><col class="snc-stock-col-product"><col class="snc-stock-col-stock"><col class="snc-stock-col-tracking"><col class="snc-stock-col-availability"><col class="snc-stock-col-actions"></colgroup>
    <thead><tr><th scope="col">Product</th><th scope="col">Stock</th><th scope="col">Tracking</th><th scope="col" title="Manual selling setting. Stock must also be available to sell.">Selling status</th><th scope="col">Actions</th></tr></thead>
    <?php foreach ($items as $product):
      $productName=snc_inventory_escape($product['name']);
      $sized=isset($product['medium_price'],$product['large_price']);
      $balance=$product['balances'][0]??null;
      $groupId='stock-product-'.(int)$product['id'];
      $tracks=array_values(array_unique(array_column($product['balances'],'tracking')));
      $tracking=count($tracks)>1?'Mixed':(($tracks[0]??'manual')==='recipe'?'Recipe':'Direct stock');
    ?>
    <tbody>
      <tr>
        <th scope="row"><div class="snc-stock-identity">
          <?php require __DIR__.'/product-photo.php'; ?>
          <div><strong><?= $productName ?></strong><small><?= snc_inventory_escape($product['category']) ?></small>
          <?php if ($sized): ?><span class="snc-stock-size-note">3 sizes</span><?php endif; ?></div>
        </div></th>
        <td><?php if ($sized): ?>
          <button type="button" class="snc-stock-size-toggle" data-stock-expand="<?= $groupId ?>" aria-expanded="false" aria-controls="<?= $groupId ?>-sizes" aria-label="View sizes for <?= $productName ?>">View sizes <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
        <?php elseif ($balance): $stockQuantity($balance); else: ?><span class="snc-stock-derived">Not configured</span><?php endif; ?></td>
        <td><span class="snc-stock-tracking"><?= $tracking ?></span></td>
        <td><div class="snc-stock-availability">
          <span class="snc-stock-state" data-available="<?= (int)$product['is_available'] ?>"><?= $product['is_available']?'Enabled':'Disabled' ?></span>
          <span class="snc-stock-change-wrap"><select class="snc-stock-status-change" data-product-status="<?= (int)$product['id'] ?>" aria-label="Change selling status for <?= $productName ?>">
            <option value="" selected disabled>Change</option>
            <option value="1"<?= $product['is_available']?' disabled':'' ?>>Enabled</option>
            <option value="0"<?= !$product['is_available']?' disabled':'' ?>>Disabled</option>
          </select></span>
          <small role="alert" class="snc-menu-error"></small>
        </div></td>
        <td><?php if ($sized): ?><span class="snc-stock-derived">Choose a size to manage</span><?php elseif ($balance): $stockActions($product,$balance); else: ?><a class="snc-menu-button" href="recipe.php?item_id=<?= (int)$product['id'] ?>">Manage recipe</a><?php endif; ?></td>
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
        <td><?php $stockQuantity($balance); ?></td>
        <td><span class="snc-stock-tracking"><?= $balance['tracking']==='recipe'?'Recipe':'Direct stock' ?></span></td>
        <td><span class="snc-stock-derived"><?= !$product['is_available']?'Product disabled':($manual==='available'?'Enabled':($manual==='sold_out'?'Sold out':'Disabled')) ?></span></td>
        <td><?php $stockActions($product,$balance); ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$product['balances']): ?><tr><td colspan="5">Stock sizes are not configured for this product.</td></tr><?php endif; ?>
    </tbody>
    <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!$items): ?><tbody><tr><td colspan="5"><?= $search!=='' || $category!==''?'No matching products.':'Add an item in Menu Management to start tracking stock.' ?></td></tr></tbody><?php endif; ?>
  </table>
</div>
<?php
$pageFilters=['search'=>$search,'category'=>$category];
?>
<footer class="snc-stock-footer">
  <span><?= $total?'Showing '.(($page-1)*$productPageSize+1).'–'.min($page*$productPageSize,$total).' of '.$total.' products':'No products found' ?></span>
  <nav aria-label="Product pages">
    <a class="snc-stock-page-prev" <?= $page>1?'href="?'.snc_inventory_escape(http_build_query($pageFilters+['page'=>$page-1])).'"':'aria-disabled="true"' ?>>&#8249; Previous</a>
    <span>Page <?= $page ?> of <?= $pages ?></span>
    <a class="snc-stock-page-next" <?= $page<$pages?'href="?'.snc_inventory_escape(http_build_query($pageFilters+['page'=>$page+1])).'"':'aria-disabled="true"' ?>>Next &#8250;</a>
  </nav>
</footer>
