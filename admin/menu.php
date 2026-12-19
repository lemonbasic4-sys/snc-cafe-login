<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
$user = snc_require_auth(['admin']);
$csrfToken = snc_csrf_token();
$flash = snc_pop_flash();
header('Cache-Control: no-store');
function snc_menu_escape(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
$search = is_string($_GET['search'] ?? null) ? trim(substr($_GET['search'], 0, 120)) : '';
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$availability = in_array($_GET['availability'] ?? '', ['0', '1'], true) ? $_GET['availability'] : '';
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$items = $categories = [];
$error = '';
$total = 0;
$pages = 1;
try {
    $pdo = snc_get_db();
    $categories = $pdo->query('SELECT c.id, c.name, COUNT(m.id) AS item_count FROM menu_categories c LEFT JOIN menu_items m ON m.category = c.name GROUP BY c.id, c.name ORDER BY c.name')->fetchAll();
    $conditions = [];
    $params = [];
    if ($search !== '') { $conditions[] = 'LOCATE(?, name) > 0'; $params[] = $search; }
    if ($category !== '') { $conditions[] = 'category = ?'; $params[] = $category; }
    if ($availability !== '') { $conditions[] = 'is_available = ?'; $params[] = (int) $availability; }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM menu_items' . $where);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pages = max(1, (int) ceil($total / 10));
    $page = min($page, $pages);
    $offset = ($page - 1) * 10;
    $stmt = $pdo->prepare("SELECT id, name, category, price, is_available, availability_status, EXISTS(SELECT 1 FROM menu_item_images i WHERE i.menu_item_id=menu_items.id) AS has_image, (SELECT COUNT(*) FROM menu_recipe_ingredients r WHERE r.menu_item_id=menu_items.id) AS recipe_count, COALESCE((SELECT stock_tracking FROM menu_recipes r WHERE r.menu_item_id=menu_items.id),'manual') AS stock_tracking FROM menu_items{$where} ORDER BY category, name LIMIT 10 OFFSET {$offset}");
    $stmt->execute($params);
    $items = $stmt->fetchAll();
} catch (Throwable $e) { http_response_code(503); $error = 'Menu management is unavailable. Please try again.'; }
$filters = ['search' => $search, 'category' => $category, 'availability' => $availability];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Menu Management | SNC 2018 Café &amp; Resto</title>
  <link rel="icon" type="image/svg+xml" href="../assets/images/snc-dreamcatcher-emblem.svg">
  <link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0">
  <link rel="stylesheet" href="../assets/css/snc-navigation.css?v=1.4">
  <link rel="stylesheet" href="../assets/css/snc-dashboard.css?v=1.13">
  <link rel="stylesheet" href="../assets/css/snc-menu-card.css?v=1">
  <link rel="stylesheet" href="../assets/css/snc-menu.css?v=2.3">
  <link rel="stylesheet" href="../assets/css/snc-notifications.css?v=1.0">
  <script src="../assets/js/snc-notifications.js?v=1.0" defer></script>
  <script src="../assets/js/snc-navigation.js?v=1.0" defer></script>
  <script src="../assets/js/snc-menu.js?v=2.3" defer></script>
</head>
<body<?= $flash ? ' data-snc-flash="' . snc_menu_escape(json_encode($flash)) . '"' : '' ?>>
  <div class="snc-shell" id="snc-shell">
    <?php $adminPage = 'menu'; require __DIR__ . '/../includes/admin-shell.php'; ?>
    <main class="snc-dashboard snc-owner-overview snc-menu-workspace">
      <section class="snc-dashboard__header">
        <div><h1 class="snc-dashboard__title">Menu Management</h1><p class="snc-dashboard__subtitle">Manage products, prices, and availability on the cashier POS.</p></div>
        <?php if (!$error): ?><div class="snc-menu-actions"><button class="snc-menu-button" id="snc-manage-categories" type="button"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h12M4 18h8"/></svg></span>Manage Categories</button><button class="snc-menu-button snc-menu-button--primary" id="snc-add-item" type="button"><span class="snc-menu-hero-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span>Add Item</button></div><?php endif; ?>
      </section>
      <section class="snc-card snc-menu-panel">
        <?php if ($error): ?><p role="alert"><?= snc_menu_escape($error) ?></p><?php else: ?>
        <form class="snc-menu-filters" method="get" action="menu.php">
          <label>Search items<input name="search" maxlength="120" value="<?= snc_menu_escape($search) ?>" placeholder="Search by item name"></label>
          <label>Category<select name="category"><option value="">All Categories</option><?php foreach ($categories as $cat): ?><option value="<?= snc_menu_escape($cat['name']) ?>"<?= $category === $cat['name'] ? ' selected' : '' ?>><?= snc_menu_escape($cat['name']) ?></option><?php endforeach; ?></select></label>
          <label>Availability<select name="availability"><option value="">All Items</option><option value="1"<?= $availability === '1' ? ' selected' : '' ?>>Available</option><option value="0"<?= $availability === '0' ? ' selected' : '' ?>>Unavailable</option></select></label>
          <button class="snc-menu-button" type="submit">Search</button><a class="snc-menu-button" href="menu.php">Reset</a>
        </form>
        <div class="snc-card__head snc-menu-list-heading">
          <span class="snc-overview-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l2 13H3L5 8Zm4 2V6a3 3 0 0 1 6 0v4"/></svg></span>
          <div><h2 class="snc-card__title">Menu Items</h2><p class="snc-card__subtitle">Page <?= $page ?> of <?= $pages ?></p></div>
          <span class="snc-tag"><?= $total ?> items</span>
        </div>
        <div class="snc-table-wrap" role="region" aria-label="Menu items" tabindex="0">
          <table class="snc-table snc-menu-table">
            <thead><tr><th>Item Name</th><th>Category</th><th>Price</th><th>Availability</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($items as $item): ?>
              <tr><td><span class="snc-overview-product">
                <?php if ($item['has_image']): ?>
                  <img src="../api/menu-image.php?id=<?= (int) $item['id'] ?>" alt="" width="56" height="42" loading="lazy">
                <?php else: ?>
                  <img class="is-placeholder" src="../assets/images/snc-dreamcatcher-emblem.svg" alt="" width="56" height="42">
                <?php endif; ?>
                <span><?= snc_menu_escape($item['name']) ?><br><small class="snc-menu-hint"><?= (int)$item['recipe_count'] ? (int)$item['recipe_count'].' recipe ingredient'.((int)$item['recipe_count']===1?'':'s') : 'No recipe yet' ?> · <?= $item['stock_tracking']==='recipe'?'Automatic deduction':'Manual tracking' ?></small></span>
              </span></td><td><?= snc_menu_escape($item['category']) ?></td><td><span class="snc-overview-pill">&#8369;<?= number_format((float) $item['price'], 2) ?></span></td><td><span class="snc-menu-status<?= (int) $item['is_available'] ? ' is-available' : '' ?>"><?= (int) $item['is_available'] ? 'Available' : 'Unavailable' ?></span></td><td><div class="snc-menu-actions">
                <button class="snc-menu-button" type="button" data-edit-item="<?= snc_menu_escape(json_encode($item)) ?>" aria-label="Edit <?= snc_menu_escape($item['name']) ?>">Edit</button>
                <a class="snc-menu-button" href="recipe.php?item_id=<?= (int)$item['id'] ?>" aria-label="Manage recipe for <?= snc_menu_escape($item['name']) ?>">Manage Recipe</a>
                <form data-menu-save><input type="hidden" name="action" value="availability"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="is_available" value="<?= (int) $item['is_available'] ? '0' : '1' ?>"><button class="snc-menu-button" type="submit" aria-label="<?= (int) $item['is_available'] ? 'Make unavailable: ' : 'Make available: ' ?><?= snc_menu_escape($item['name']) ?>"><?= (int) $item['is_available'] ? 'Make Unavailable' : 'Make Available' ?></button><span class="snc-menu-error" role="status" data-form-message></span></form>
              </div></td></tr>
            <?php endforeach; ?>
            <?php if (!$items): ?><tr><td colspan="5"><?= $search !== '' || $category !== '' || $availability !== '' ? 'No items match your filters.' : 'No menu items yet. Add your first item to get started.' ?></td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="snc-menu-pagination"><?php if ($page > 1): ?><a class="snc-menu-button" href="?<?= snc_menu_escape(http_build_query($filters + ['page' => $page - 1])) ?>">Previous</a><?php endif; ?><?php if ($page < $pages): ?><a class="snc-menu-button" href="?<?= snc_menu_escape(http_build_query($filters + ['page' => $page + 1])) ?>">Next</a><?php endif; ?></div>
        <p class="snc-menu-hint snc-menu-note">Availability is set manually. Changes apply to future orders; past orders retain their recorded names and prices.</p>
        <?php endif; ?>
      </section>
    </main>
    </div>
  </div>
  <input type="hidden" id="snc-menu-csrf" value="<?= snc_menu_escape($csrfToken) ?>">
  <dialog class="snc-menu-dialog" id="snc-item-dialog" aria-labelledby="snc-item-title">
    <div class="snc-menu-dialog__head">
      <h2 id="snc-item-title">Add Item</h2>
      <button class="snc-menu-button" type="button" data-close-dialog aria-label="Close">&times;</button>
    </div>
    <form data-menu-save id="snc-item-form" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save_item"><input type="hidden" name="id" value="0">
      <div class="snc-item-fields">
        <label>Item name<input name="name" maxlength="120" required placeholder="e.g. Iced Spanish Latte"></label>
        <label>Category<select name="category_id" required><option value="">Choose a category</option><?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>" data-category-name="<?= snc_menu_escape($cat['name']) ?>"><?= snc_menu_escape($cat['name']) ?></option><?php endforeach; ?></select></label>
        <?php if (!$categories): ?><p class="snc-menu-hint snc-item-fields__wide">Add a category using Manage Categories first.</p><?php endif; ?>
        <label>Price (₱)<input name="price" type="number" min="0.01" max="99999999.99" step="0.01" required placeholder="0.00"></label>
        <label>Availability<select name="is_available"><option value="1">Available</option><option value="0">Unavailable</option></select></label>
        <label class="snc-item-fields__wide snc-item-upload">
          <span>Product image <small>(optional)</small></span>
          <input type="file" name="product_image" accept="image/jpeg,image/png,image/webp">
          <small>JPEG, PNG or WebP &middot; Up to 2 MB</small>
        </label>
        <div class="snc-item-fields__wide snc-photo-editor" hidden>
          <canvas width="800" height="600" tabindex="0" aria-label="Menu image preview" aria-describedby="snc-pan-help"></canvas>
          <div>
            <small id="snc-pan-help">Drag the photo or use arrow keys to reposition.</small>
            <label><span>Zoom <output></output></span>
              <input type="range" min="25" max="200" value="100">
            </label>
            <button type="button" data-reset-photo>Reset zoom &amp; position</button>
          </div>
        </div>
      </div>
      <aside class="snc-pos-preview">
        <strong>Live POS preview</strong>
        <div class="snc-menu-item">
          <span class="snc-menu-item__photo">
            <img class="snc-menu-item__placeholder" src="../assets/images/snc-dreamcatcher-emblem.svg" alt="">
            <canvas width="800" height="600" hidden></canvas>
          </span>
          <span class="snc-menu-item__cat"></span>
          <span class="snc-menu-item__name"></span>
          <span class="snc-menu-item__availability" hidden></span>
          <span class="snc-menu-item__price"></span>
        </div>
      </aside>
      <p class="snc-menu-error" role="status" data-form-message></p>
      <div class="snc-menu-actions"><button class="snc-menu-button" type="button" data-close-dialog>Cancel</button><button class="snc-menu-button snc-menu-button--primary" type="submit">Save Item</button></div>
    </form>
  </dialog>
  <dialog class="snc-menu-dialog snc-category-dialog" id="snc-category-dialog" aria-labelledby="snc-category-title">
    <div class="snc-menu-dialog__head"><div><h2 id="snc-category-title">Manage Categories</h2><p class="snc-menu-hint">Select Edit beside a category, enter its new name, then Save.</p></div><button class="snc-menu-button" type="button" data-close-dialog>Close</button></div>
    <form data-menu-save class="snc-category-row snc-category-row--new"><input type="hidden" name="action" value="add_category"><label>New category<input name="name" maxlength="60" required placeholder="Category name"></label><button class="snc-menu-button snc-menu-button--primary" type="submit">Add Category</button><span class="snc-menu-error" role="status" data-form-message></span></form>
    <p class="snc-category-feedback" id="snc-category-feedback" role="status"></p>
    <div class="snc-menu-results"><h3>Existing Categories</h3><span id="snc-category-total"><?= count($categories) ?> total</span></div>
    <div class="snc-category-list" role="region" aria-label="Existing categories" tabindex="0">
      <div class="snc-category-columns" aria-hidden="true"><span>Category name</span><span>Items</span><span>Action</span></div>
      <?php foreach ($categories as $cat): ?>
      <form data-menu-save class="snc-category-row snc-category-row--existing">
        <input type="hidden" name="action" value="rename_category"><input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
        <div class="snc-category-name"><span data-category-name><?= snc_menu_escape($cat['name']) ?></span><input name="name" maxlength="60" required value="<?= snc_menu_escape($cat['name']) ?>" aria-label="New name for <?= snc_menu_escape($cat['name']) ?>" hidden></div>
        <span class="snc-menu-count" aria-label="<?= (int) $cat['item_count'] ?> items in <?= snc_menu_escape($cat['name']) ?>"><?= (int) $cat['item_count'] ?></span>
        <div class="snc-category-actions"><button class="snc-menu-button" type="button" data-category-edit aria-label="Edit <?= snc_menu_escape($cat['name']) ?>">Edit</button><button class="snc-menu-button snc-menu-button--primary" type="submit" hidden>Save</button><button class="snc-menu-button" type="button" data-category-cancel hidden>Cancel</button></div>
        <span class="snc-menu-error" role="status" data-form-message></span>
      </form>
      <?php endforeach; ?>
      <?php if (!$categories): ?><p class="snc-menu-hint">No categories yet. Add your first category above.</p><?php endif; ?>
    </div>
    <p class="snc-menu-hint snc-menu-note">Category renames apply to menu items. Past orders stay unchanged.</p>
  </dialog>
</body>
</html>
