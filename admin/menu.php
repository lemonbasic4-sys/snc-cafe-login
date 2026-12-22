<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/menu-sizes.php';
require_once __DIR__ . '/../includes/menu-categories.php';
$user = snc_require_auth(['admin']);
$csrfToken = snc_csrf_token();
$flash = snc_pop_flash();
header('Cache-Control: no-store');
function snc_menu_escape(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
$search = is_string($_GET['search'] ?? null) ? trim(substr($_GET['search'], 0, 120)) : '';
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$archive = ($_GET['view'] ?? '') === 'archive';
$archiveCount = 0;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$items = $categories = $allCategories = [];
$error = '';
$total = 0;
$pages = 1;
try {
    $pdo = snc_get_db();
    $allCategories = snc_menu_categories($pdo);
    $categories = array_values(array_filter($allCategories, fn($c) => $c['archived_at'] === null));
    $archiveCount = (int)$pdo->query('SELECT COUNT(*) FROM menu_items WHERE archived_at IS NOT NULL')->fetchColumn();
    $conditions = [$archive ? 'archived_at IS NOT NULL' : 'archived_at IS NULL'];
    $order = $archive ? 'archived_at DESC, id DESC' : 'category, name';
    $params = [];
    if ($search !== '') { $conditions[] = 'LOCATE(?, name) > 0'; $params[] = $search; }
    if ($category !== '') { $conditions[] = 'category = ?'; $params[] = $category; }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM menu_items' . $where);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pages = max(1, (int) ceil($total / 12));
    $page = min($page, $pages);
    $offset = ($page - 1) * 12;
    $stmt = $pdo->prepare("SELECT id, name, category, price, medium_price, large_price, is_available, availability_status, small_status, medium_status, large_status, archived_at, availability_revision, EXISTS(SELECT 1 FROM order_items o WHERE o.menu_item_id=menu_items.id) AS has_orders, EXISTS(SELECT 1 FROM coffee_inventory_products c WHERE c.menu_item_id=menu_items.id) AS has_coffee_inventory, EXISTS(SELECT 1 FROM shared_stock_products s WHERE s.menu_item_id=menu_items.id) AS has_shared_stock, EXISTS(SELECT 1 FROM inventory_ingredients i WHERE i.product_id=menu_items.id AND i.current_stock<>0) AS has_stock, EXISTS(SELECT 1 FROM inventory_ingredients i JOIN inventory_movements m ON m.ingredient_id=i.id WHERE i.product_id=menu_items.id) AS has_inventory_history, EXISTS(SELECT 1 FROM menu_item_images i WHERE i.menu_item_id=menu_items.id) AS has_image FROM menu_items{$where} ORDER BY {$order} LIMIT 12 OFFSET {$offset}");
    $stmt->execute($params);
    $items = $stmt->fetchAll();
    if (!$archive) $items = snc_menu_stock($pdo, $items, true);
} catch (Throwable $e) { http_response_code(503); $error = 'Menu management is unavailable. Please try again.'; }
$filters = ['view' => $archive ? 'archive' : 'menu', 'search' => $search, 'category' => $category];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Menu Management | SNC 2018 Café &amp; Resto</title>
  <link rel="icon" type="image/svg+xml" href="../assets/images/snc-dreamcatcher-emblem.svg">
  <link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0">
  <link rel="stylesheet" href="../assets/css/snc-navigation.css?v=1.4">
  <link rel="stylesheet" href="../assets/css/snc-dashboard.css?v=1.16">
  <link rel="stylesheet" href="../assets/css/snc-menu-card.css?v=2">
  <link rel="stylesheet" href="../assets/css/snc-menu.css?v=2.9">
  <link rel="stylesheet" href="../assets/css/snc-products.css?v=1.0">
  <link rel="stylesheet" href="../assets/css/snc-menu-grid.css?v=<?= filemtime(__DIR__ . '/../assets/css/snc-menu-grid.css') ?>">
  <link rel="stylesheet" href="../assets/css/snc-notifications.css?v=1.0">
  <script src="../assets/js/snc-notifications.js?v=1.0" defer></script>
  <script src="../assets/js/snc-navigation.js?v=1.1" defer></script>
  <script src="../assets/js/snc-menu.js?v=3.7" defer></script>
</head>
<body<?= $flash ? ' data-snc-flash="' . snc_menu_escape(json_encode($flash)) . '"' : '' ?>>
  <div class="snc-shell" id="snc-shell" data-compact-default>
    <?php $adminPage = 'menu'; require __DIR__ . '/../includes/admin-shell.php'; ?>
    <main class="snc-dashboard snc-owner-overview snc-menu-workspace">
      <section class="snc-dashboard__header">
        <div><h1 class="snc-dashboard__title">Menu Management</h1><p class="snc-dashboard__subtitle">Manage item names, categories, prices and photos.</p></div>
        <?php if (!$error): ?><div class="snc-menu-actions">
          <button class="snc-menu-button" id="snc-manage-categories" type="button"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h12M4 18h8"/></svg></span>Manage Categories</button><button class="snc-menu-button snc-menu-button--primary" id="snc-add-item" type="button"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span>Add Item</button>
        </div><?php endif; ?>
      </section>
      <section class="snc-card snc-stock-panel">
        <?php if ($error): ?><p role="alert"><?= snc_menu_escape($error) ?></p><?php else: ?>
        <div class="snc-stock-tools">
          <form class="snc-stock-search" method="get" action="menu.php">
            <label>
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path d="m16 16 6 6"/></svg>
              <input type="search" aria-label="Search items" name="search" maxlength="120" value="<?= snc_menu_escape($search) ?>" placeholder="Search items...">
            </label>
            <select name="category" aria-label="Category"><option value="">All Categories</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= snc_menu_escape($cat['name']) ?>"<?= $category === $cat['name']?' selected':'' ?>><?= snc_menu_escape($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if ($archive): ?><input type="hidden" name="view" value="archive"><?php endif; ?>
            <button class="snc-menu-button" type="submit">Search</button>
            <a class="snc-menu-button" href="menu.php<?= $archive?'?view=archive':'' ?>">Reset</a>
          </form>
          <nav class="snc-menu-actions" aria-label="Menu views">
            <a class="snc-menu-button<?= !$archive?' snc-menu-button--primary':'' ?>" href="menu.php" <?= !$archive?'aria-current="page"':'' ?>>Menu Items</a>
            <a class="snc-menu-button<?= $archive?' snc-menu-button--primary':'' ?>" href="menu.php?view=archive" <?= $archive?'aria-current="page"':'' ?>>Archived Items (<?= $archiveCount ?>)</a>
          </nav>
        </div>
        <p class="snc-menu-error snc-menu-search-status" id="snc-menu-search-status" role="status"></p>
        <div class="snc-menu-results-region" id="snc-menu-results-region">
        <div class="snc-menu-grid">
        <?php foreach ($items as $product):
          $prices=isset($product['medium_price'],$product['large_price'])
            ? ['Small'=>'price','Medium'=>'medium_price','Large'=>'large_price'] : ['Standard'=>'price'];
          $name=snc_menu_escape($product['name']);
          $badgeStatus=$archive?'archived':($product['is_available']?'available':($product['availability_status']==='temporarily_unavailable'?'unavailable':'sold_out'));
          $badgeLabel=['archived'=>'Archived','available'=>'Available','unavailable'=>'Unavailable','sold_out'=>'Sold out'][$badgeStatus];
        ?>
          <article class="snc-menu-product" aria-labelledby="menu-item-<?= (int)$product['id'] ?>">
            <div class="snc-menu-product__media">
              <span class="snc-menu-product__status" data-status="<?= $badgeStatus ?>"><?= $badgeLabel ?></span>
              <?php if ($product['has_image']): require __DIR__.'/../includes/product-photo.php'; else: ?>
                <span class="snc-stock-photo snc-menu-product__placeholder">
                  <span><img class="snc-menu-product__emblem" src="../assets/images/snc-dreamcatcher-emblem.svg" alt=""><span>SNC 2018</span><small>No photo</small></span>
                </span>
              <?php endif; ?>
                <details class="snc-menu-product__more">
                  <summary aria-label="More actions for <?= $name ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg></summary>
                  <div class="snc-menu-product__popover">
                  <?php if ($archive): ?>
                    <?php if ($product['has_orders']||$product['has_stock']||$product['has_inventory_history']||$product['has_coffee_inventory']): ?>
                      <div class="snc-menu-product__retained"><strong>Deletion unavailable</strong><p><?= $product['has_orders']?'This item has past orders. Its records are preserved.':($product['has_inventory_history']?'This item has inventory history. Its records are preserved.':($product['has_coffee_inventory']?'This item has coffee supplies and recipes. Its records are preserved.':'This item still has stock. Restore it to manage quantities in Inventory.')) ?></p></div>
                    <?php else: ?>
                      <button class="snc-menu-button snc-delete" type="button" data-delete-item="<?= (int)$product['id'] ?>" data-name="<?= snc_menu_escape($product['name']) ?>">Delete permanently</button>
                    <?php endif; ?>
                  <?php else: ?>
                  <a class="snc-menu-inventory-action" href="inventory.php?item_id=<?= (int)$product['id'] ?>" aria-label="Manage inventory for <?= $name ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 9 5v9l-9 5-9-5V8zM3 8l9 5 9-5M12 13v9M7.5 5.5l9 5"/></svg>Manage inventory</a>
                  <button class="snc-menu-button snc-delete" type="button" data-archive-item="<?= (int)$product['id'] ?>" data-name="<?= snc_menu_escape($product['name']) ?>" aria-label="Archive <?= snc_menu_escape($product['name']) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg>Archive item</button>
                  <?php endif; ?>
                  </div>
                </details>
            </div>
            <div class="snc-menu-product__body">
              <header>
                <span class="snc-menu-product__category" data-product-category><?= snc_menu_escape($product['category']) ?></span>
                <h2 id="menu-item-<?= (int)$product['id'] ?>"><?= $name ?></h2>
              </header>
              <?php if ($archive): ?><small class="snc-menu-product__archived">Archived <?= snc_menu_escape((new DateTimeImmutable($product['archived_at']))->format('M j, Y · g:i A')) ?></small><?php endif; ?>
              <dl class="snc-menu-product__prices<?= count($prices)===1?' snc-menu-product__prices--single':'' ?>" aria-label="<?= $name ?> prices">
                <?php foreach ($prices as $size=>$field): ?>
                  <div><dt<?= count($prices)===1?' class="snc-menu-product__sr-only"':'' ?>><?= count($prices)===1?'Price':$size ?></dt><dd>&#8369;<?= number_format((float)$product[$field],2) ?></dd>
                    <?php if (!$archive && isset($product['stock_remaining'][$size])):
                      $remaining=(int)$product['stock_remaining'][$size];
                      $recipe=$product['stock_tracking'][$size]==='recipe';
                      $coffeeStock=!empty($product['has_coffee_inventory']);
                      $stockText=$coffeeStock?($remaining===1?' cup remaining':' cups remaining'):($recipe?' servings available':' in stock');
                    ?><dd class="snc-menu-product__stock" data-empty="<?= $remaining===0?'1':'0' ?>" title="<?= $coffeeStock?'Cups possible from this coffee’s own ingredient supply.':($recipe?'Servings possible from current ingredients; shared ingredients may also be used by other sizes or items.':'Current product stock. Adjust quantities in Inventory.') ?>"><?= number_format($remaining) ?><?= $stockText ?></dd><?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </dl>
              <?php if ($archive): ?>
                <button type="button" class="snc-menu-button snc-menu-product__edit" data-restore-item="<?= (int)$product['id'] ?>" data-name="<?= snc_menu_escape($product['name']) ?>" data-revision="<?= (int)$product['availability_revision'] ?>" aria-label="Restore <?= $name ?>">Restore item</button>
              <?php else: ?>
                <button class="snc-menu-button snc-menu-product__edit" type="button" data-edit-item="<?= snc_menu_escape(json_encode($product)) ?>" aria-label="Edit <?= $name ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15z"/></svg>Edit item</button>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
        </div>
        <?php if (!$items): ?><p class="snc-menu-empty"><?= $search!=='' || $category!==''?'No items match your filters.':($archive?'No archived items yet.':'No menu items yet. Add your first item to get started.') ?></p><?php endif; ?>
        <?php
          $stockHint=$archive?'Restored items remain unavailable until enabled in Inventory.':'New items start with zero stock. Set quantities and recipes in Inventory.';
          $pageFilters=$filters;
          require __DIR__.'/../includes/product-footer.php';
        ?>
        </div>
        <?php endif; ?>
      </section>
    </main>
    </div>
  </div>
  <input type="hidden" id="snc-menu-csrf" value="<?= snc_menu_escape($csrfToken) ?>">
  <dialog class="snc-menu-dialog" id="snc-restore-dialog" aria-labelledby="snc-restore-title">
    <form data-menu-save>
      <input type="hidden" name="action" value="restore_item">
      <input type="hidden" name="id">
      <input type="hidden" name="revision">
      <div class="snc-menu-dialog__head"><h2 id="snc-restore-title"></h2></div>
      <p>Prices, sizes, photo and recipe will be kept. Select Make Available in Inventory when you are ready to sell it.</p>
      <p class="snc-menu-error" role="alert" data-form-message></p>
      <div class="snc-menu-actions">
        <button class="snc-menu-button" type="button" data-close-dialog autofocus>Cancel</button>
        <button class="snc-menu-button snc-menu-button--primary" type="submit">Restore Item</button>
      </div>
    </form>
  </dialog>
  <dialog class="snc-menu-dialog" id="snc-delete-dialog" aria-labelledby="snc-delete-title" aria-describedby="snc-delete-detail">
    <form data-menu-save>
      <input type="hidden" name="action" value="delete_item">
      <input type="hidden" name="id">
      <input type="hidden" name="name">

      <div class="snc-menu-dialog__head"><h2 id="snc-delete-title"></h2></div>
      <p id="snc-delete-detail"></p>
      <p class="snc-menu-error" role="alert" data-form-message></p>
      <div class="snc-menu-actions">
        <button class="snc-menu-button" type="button" data-close-dialog autofocus>Cancel</button>
        <button class="snc-menu-button snc-delete" type="submit">Delete Item</button>
      </div>
    </form>
  </dialog>
  <dialog class="snc-menu-dialog" id="snc-item-dialog" aria-labelledby="snc-item-title">
    <div class="snc-menu-dialog__head">
      <h2 id="snc-item-title">Add Item</h2>
      <button class="snc-menu-button" type="button" data-close-dialog aria-label="Close">&times;</button>
    </div>
    <form data-menu-save id="snc-item-form" enctype="multipart/form-data"<?= ($_GET['new_coffee']??'')==='1'?' data-new-coffee':'' ?><?= ($_GET['new_shared']??'')==='1'?' data-new-shared':'' ?>>
      <input type="hidden" name="action" value="save_item"><input type="hidden" name="id" value="0">
      <div class="snc-item-fields">
        <label>Item name<input name="name" maxlength="120" required placeholder="e.g. Iced Spanish Latte"></label>
        <label>Category<select name="category_id" required><option value="">Choose a category</option><?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>" data-category-name="<?= snc_menu_escape($cat['name']) ?>"><?= snc_menu_escape($cat['name']) ?></option><?php endforeach; ?></select></label>
        <fieldset class="snc-item-fields__wide snc-stock-mode" data-item-type-field><legend>Stock tracking</legend><div class="snc-stock-mode__choices">
          <label><input type="radio" name="stock_mode" value="piece" checked><span><strong>Per piece</strong><small>Count individual items</small></span></label>
          <label><input type="radio" name="stock_mode" value="weight"><span><strong>Shared stock (grams)</strong><small>For fries and size portions</small></span></label>
          <label><input type="radio" name="stock_mode" value="coffee"><span><strong>Coffee recipe</strong><small>Separate recipe per coffee</small></span></label>
        </div><p data-coffee-next hidden></p><a class="snc-menu-button" data-switch-shared hidden>Switch to shared stock (grams)</a></fieldset>
        <?php if (!$categories): ?><p class="snc-menu-hint snc-item-fields__wide">Add a category using Manage Categories first.</p><?php endif; ?>
        <fieldset class="snc-item-fields__wide snc-stock-mode"><legend>Sizes</legend><div class="snc-stock-mode__choices snc-size-choices">
          <label><input type="radio" name="pricing" value="single" checked><span><strong>One size</strong></span></label>
          <label><input type="radio" name="pricing" value="sizes"><span><strong>Small, Medium, Large</strong></span></label>
        </div></fieldset>
        <div class="snc-item-fields__wide snc-item-prices" data-item-prices data-sized="false">
        <label><span id="snc-price-label">Selling price (₱)</span><input name="price" type="number" min="0.01" max="99999999.99" step="0.01" required placeholder="0.00"></label>
        <?php foreach (['medium'=>'Medium','large'=>'Large'] as $field=>$size): ?>
          <div data-size-price hidden><label><?= $size ?> (&#8369;)<input name="<?= $field ?>_price" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="0.00" disabled></label></div>
        <?php endforeach; ?>
        </div>
        <section class="snc-item-fields__wide snc-photo-panel" aria-labelledby="snc-photo-title">
          <div class="snc-photo-panel__head">
            <div><strong id="snc-photo-title">Product image <small>(optional)</small></strong><p>JPEG, PNG or WebP &middot; Up to 2 MB</p></div>
            <label class="snc-photo-upload-button"><span data-photo-upload-label>Upload photo</span><input class="snc-photo-file" type="file" name="product_image" accept="image/jpeg,image/png,image/webp"></label>
          </div>
          <p class="snc-photo-filename" data-photo-filename role="status"></p>
        <div class="snc-photo-editor" hidden>
          <canvas width="800" height="450" tabindex="0" aria-label="Menu image crop" aria-describedby="snc-pan-help"></canvas>
          <div>
            <small id="snc-pan-help">Drag the photo or use arrow keys to reposition. This frame matches the POS photo.</small>
            <label><span>Zoom <output></output></span>
              <input type="range" min="25" max="200" value="100">
            </label>
            <button type="button" data-reset-photo>Reset crop</button>
          </div>
        </div>
        </section>
      </div>
      <aside class="snc-pos-preview">
        <strong>Live POS preview</strong>
        <div class="snc-menu-item">
          <span class="snc-menu-item__photo">
            <img class="snc-menu-item__placeholder" src="../assets/images/snc-dreamcatcher-emblem.svg" alt="">
            <canvas width="800" height="450" hidden></canvas>
          </span>
          <span class="snc-menu-item__cat"></span>
          <span class="snc-menu-item__name"></span>
          <span class="snc-menu-item__availability" hidden></span>
          <span class="snc-menu-item__price"></span>
        </div>
        <a class="snc-item-inventory-link" id="snc-item-inventory-link" href="inventory.php" hidden>Manage inventory <span aria-hidden="true">&#8594;</span></a>
      </aside>
      <p class="snc-menu-error" role="status" data-form-message></p>
      <div class="snc-menu-actions"><button class="snc-menu-button" type="button" data-close-dialog>Cancel</button><button class="snc-menu-button snc-menu-button--primary" type="submit">Save Item</button></div>
    </form>
  </dialog>
  <dialog class="snc-menu-dialog snc-category-dialog" id="snc-category-dialog" aria-labelledby="snc-category-title">
    <div class="snc-menu-dialog__head"><div><h2 id="snc-category-title">Manage Categories</h2><p class="snc-menu-hint">Select Edit beside a category, enter its new name, then Save.</p></div><button class="snc-menu-button" type="button" data-close-dialog>Close</button></div>
    <form data-menu-save class="snc-category-row snc-category-row--new"><input type="hidden" name="action" value="add_category"><label>New category<input name="name" maxlength="60" required placeholder="Category name"></label><button class="snc-menu-button snc-menu-button--primary" type="submit">Add Category</button><span class="snc-menu-error" role="status" data-form-message></span></form>
    <p class="snc-category-feedback" id="snc-category-feedback" role="status"></p>
    <div class="snc-menu-results"><h3>Existing Categories</h3><span id="snc-category-total"><?= count($allCategories) ?> total</span></div>
    <div class="snc-category-list" role="region" aria-label="Existing categories" tabindex="0">
      <div class="snc-category-columns" aria-hidden="true"><span>Category name</span><span>Items</span><span>Action</span></div>
      <?php foreach ($allCategories as $cat): ?>
      <form data-menu-save class="snc-category-row snc-category-row--existing" data-archived-at="<?= snc_menu_escape($cat['archived_at']??'') ?>" data-total-count="<?= (int)$cat['total_count'] ?>">
        <input type="hidden" name="action" value="rename_category"><input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
        <div class="snc-category-name"><span data-category-name><?= snc_menu_escape($cat['name']) ?></span><input name="name" maxlength="60" required value="<?= snc_menu_escape($cat['name']) ?>" aria-label="New name for <?= snc_menu_escape($cat['name']) ?>" hidden></div>
        <span class="snc-menu-count" aria-label="<?= (int) $cat['total_count'] ?> items including archived items in <?= snc_menu_escape($cat['name']) ?>"><?= (int) $cat['total_count'] ?></span>
        <div class="snc-category-actions"><button class="snc-menu-button" type="button" data-category-edit aria-label="Edit <?= snc_menu_escape($cat['name']) ?>">Edit</button><button class="snc-menu-button snc-menu-button--primary" type="submit" hidden>Save</button><button class="snc-menu-button" type="button" data-category-cancel hidden>Cancel</button></div>
        <span class="snc-menu-error" role="status" data-form-message></span>
      </form>
      <?php endforeach; ?>
      <?php if (!$allCategories): ?><p class="snc-menu-hint">No categories yet. Add your first category above.</p><?php endif; ?>
    </div>
    <p class="snc-menu-hint snc-menu-note">Item counts include archived items. Move all items before archiving or deleting a category. Past orders stay unchanged.</p>
  </dialog>
</body>
</html>
