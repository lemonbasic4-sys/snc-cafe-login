<?php
if (!isset($products,$user) || !$products || $user['role']!=='admin') exit;
?>
<?php foreach ($items as $product):
    $productName=snc_inventory_escape($product['name']);
    $count=count($product['balances']);
?>
  <article class="snc-stock-product">
    <header class="snc-stock-heading">
      <?php require __DIR__.'/product-photo.php'; ?>
      <div><h2><?= $productName ?></h2><span><?= $count ?> <?= $count===1?'size':'sizes' ?></span></div>
      <div class="snc-stock-toggle">
        <button type="button" class="snc-menu-button" data-product-status="<?= (int)$product['id'] ?>" data-next="<?= (int)!$product['is_available'] ?>"><?= $product['is_available']?'Make Unavailable':'Make Available' ?></button>
        <small role="alert" class="snc-menu-error"></small>
      </div>
    </header>
    <div class="snc-table-wrap" role="region" aria-label="<?= $productName ?> stock" tabindex="0">
      <table class="snc-table snc-stock-table">
        <thead><tr><th>Size</th><th>Quantity</th><th>Tracking</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($product['balances'] as $balance):
          $size=$balance['product_size'];
          $recipe=$balance['tracking']==='recipe';
          $label=$product['name'].($size?' ('.$size.')':'');
          $balance['name']=$label;
          $manual=$size?$product[strtolower($size).'_status']:'available';
        ?>
          <tr>
            <td><?= $size?:'Standard' ?>
              <?php if ($manual!=='available'): ?><small class="snc-menu-error"><?= $manual==='sold_out'?'Sold out':'Unavailable' ?></small><?php endif; ?>
            </td>
            <td class="snc-inventory-number">
              <?php if ($recipe): ?>From ingredients<?php else: ?>
                <span class="snc-inventory-status" data-stock-status="<?= (int)$balance['current_stock']?'healthy':'out' ?>"><?= number_format((int)$balance['current_stock']) ?> pcs</span>
              <?php endif; ?>
            </td>
            <td><?= $recipe?'Recipe':'Direct' ?></td>
            <td><div class="snc-menu-actions">
              <?php if (!$recipe || (int)$balance['current_stock']): ?>
                <button type="button" class="snc-menu-button" data-stock-movement="<?= snc_inventory_escape(json_encode($balance)) ?>" aria-label="Adjust stock for <?= snc_inventory_escape($label) ?>"><?= $recipe?'Stored units ('.(int)$balance['current_stock'].')':'Adjust Stock' ?></button>
              <?php endif; ?>
              <a class="snc-menu-button" href="recipe.php?item_id=<?= (int)$product['id'] ?>&amp;size=<?= $size ?>">Manage Recipe</a>
              <a class="snc-menu-button" href="inventory-history.php?ingredient_id=<?= (int)$balance['id'] ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>History</a>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </article>
<?php endforeach; ?>
<?php if (!$items): ?><p><?= $search!=='' || $category!==''?'No matching products.':'Add an item in Menu Management to start tracking stock.' ?></p><?php endif; ?>
<?php
$stockHint='Recipe tracking deducts ingredients instead of product units.';
$pageFilters=['search'=>$search,'category'=>$category];
require __DIR__.'/product-footer.php';
?>
