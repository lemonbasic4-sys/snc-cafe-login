<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/menu-sizes.php';

$user = snc_require_auth(['cashier']);
$csrfToken = snc_csrf_token();
$flash = snc_pop_flash();

$paymentMethods=[];
$menuItems = [];
$categories = [];
$menuLoadFailed = false;
try {
    $pdo = snc_get_db();
    require_once __DIR__.'/../includes/system-settings.php';
    $paymentMethods=snc_settings_methods(snc_settings_get($pdo));
    $stmt = $pdo->query(
        'SELECT id, name, category, small_status, medium_status, large_status, price, medium_price, large_price, is_available, availability_status,
                EXISTS(SELECT 1 FROM menu_item_images i WHERE i.menu_item_id=menu_items.id) AS has_image
         FROM menu_items WHERE archived_at IS NULL
         ORDER BY category ASC, name ASC'
    );
    $menuItems = snc_menu_stock($pdo,$stmt->fetchAll());
    foreach ($menuItems as $item) {
        $cat = (string) $item['category'];
        if (!in_array($cat, $categories, true)) {
            $categories[] = $cat;
        }
    }
    $categoryOrder = array_flip([
        'starters',
        'mini pizza',
        'waffle bites',
        'platter',
        'soup',
        'pasta',
        'silog meals',
        'rice meals',
    ]);
    usort($categories, static function (string $a, string $b) use ($categoryOrder): int {
        $aOrder = $categoryOrder[strtolower($a)] ?? PHP_INT_MAX;
        $bOrder = $categoryOrder[strtolower($b)] ?? PHP_INT_MAX;
        return $aOrder === $bOrder ? strcasecmp($a, $b) : $aOrder <=> $bOrder;
    });
} catch (Throwable $e) {
    error_log('Cashier menu load failed: ' . $e->getMessage());
    $menuLoadFailed = true;
    $menuItems = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cashier POS | SNC 2018 Café &amp; Resto</title>
  <link rel="icon" type="image/svg+xml" href="../assets/images/snc-dreamcatcher-emblem.svg">
  <link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0">
  <link rel="stylesheet" href="../assets/css/snc-pos.css?v=3.21">
  <link rel="stylesheet" href="../assets/css/snc-discounts.css?v=1.9">
  <link rel="stylesheet" href="../assets/css/snc-notifications.css?v=1.0">
  <script src="../assets/js/snc-notifications.js?v=1.0" defer></script>
  <script src="../assets/js/snc-pos-workspace.js?v=1.0" defer></script>
  <script src="../assets/js/snc-pos.js?v=3.28" defer></script>
  <script src="../assets/js/snc-active-orders.js?v=1.2" defer></script>
  <script src="../assets/js/snc-void-order.js?v=1.1" defer></script>
  <script src="../assets/js/snc-void-request.js?v=1.2" defer></script>
  <script src="../assets/js/snc-order-details.js?v=2.1" defer></script>
<link rel="stylesheet" href="../assets/css/snc-table-pagination.css?v=1"><script src="../assets/js/snc-table-pagination.js?v=1" defer></script>  <link rel="stylesheet" href="../assets/css/snc-staff-workspace.css?v=1">
</head>
<body class="snc-pos-workspace snc-staff-surface"<?= $flash ? ' data-snc-flash="' . htmlspecialchars((string) json_encode($flash), ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
  <header class="snc-pos-bar">
    <div class="snc-pos-bar__brand">
      <img class="snc-pos-bar__emblem" src="../assets/images/snc-dreamcatcher-emblem.svg" alt="">
      <div>
        <p class="snc-pos-bar__title">SNC 2018 · Cashier POS</p>
        <p class="snc-pos-bar__sub">CAFÉ &amp; RESTO</p>
      </div>
    </div>
    <div class="snc-pos-bar__actions">
      <button class="snc-pos-logout" id="snc-pos-fullscreen" type="button" aria-pressed="false" hidden>Full screen</button>
      <?php require_once __DIR__.'/../includes/notification-link.php';snc_notification_link('cashier'); ?>
      <span class="snc-pos-bar__user"><?= htmlspecialchars((string) $user['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
      <form action="../logout.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <button class="snc-pos-logout" type="submit">Sign Out</button>
      </form>
    </div>
  </header>

  <main class="snc-pos-layout">
    <div class="snc-pos-main" role="region" aria-label="Menu and orders" tabindex="0">
      <div class="snc-pos-card snc-workspace-nav">
        <div class="snc-workspace-tabs" role="tablist" aria-label="Cashier workspace">
          <button type="button" class="snc-cat-btn is-active" id="snc-menu-tab" role="tab" aria-selected="true" aria-controls="snc-menu-panel" data-pos-view="menu">Menu</button>
          <button type="button" class="snc-cat-btn" id="snc-active-tab" role="tab" aria-selected="false" aria-controls="snc-active-panel" tabindex="-1" data-pos-view="active">Active Orders <span class="snc-held-count" data-active-count="all" data-count-badge>…</span></button>
          <button type="button" class="snc-cat-btn" id="snc-held-open" role="tab" aria-selected="false" aria-controls="snc-held-panel" tabindex="-1" data-pos-view="held">Held Orders <span class="snc-held-count" id="snc-held-count" hidden>0</span></button>
        </div>
        <a class="snc-workspace-history" href="history.php" target="_blank" rel="noopener">View history ↗</a>
      </div>
      <section class="snc-pos-card snc-payment-saved" id="snc-payment-saved" aria-label="Payment saved" aria-live="polite" hidden>
        <div><h2>Payment saved</h2><p id="snc-payment-saved-detail"></p></div>
        <a class="snc-cat-btn snc-receipt-link" id="snc-last-receipt" target="_blank" rel="noopener">Print Receipt</a>
      </section>
      <section class="snc-pos-card" id="snc-menu-panel" role="tabpanel" aria-labelledby="snc-menu-tab" data-pos-panel="menu">
        <div class="snc-pos-head snc-menu-heading">
          <h2><span class="snc-staff-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 8h14l2 13H3L5 8Zm4 2V6a3 3 0 0 1 6 0v4"/></svg></span>Menu</h2>
          <input class="snc-input snc-menu-search" id="snc-menu-search" type="search" aria-label="Search menu by name or category" placeholder="Search menu…" autocomplete="off">
        </div>
          <div class="snc-cat-tabs snc-menu-categories" role="group" aria-label="Filter by category">
            <button class="snc-cat-btn is-active" type="button" data-category="all">All</button>
            <?php foreach ($categories as $cat): ?>
              <button class="snc-cat-btn" type="button" data-category="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
              </button>
            <?php endforeach; ?>
          </div>
        <p id="snc-menu-results" class="snc-menu-results" role="status" hidden></p>
        <div class="snc-menu-grid">
          <?php if ($menuLoadFailed): ?>
            <p>Unable to load the menu. Please contact an administrator.</p>
          <?php elseif ($menuItems === []): ?>
            <p>No menu items available. Add items in Menu Management.</p>
          <?php else: ?>
            <?php foreach ($menuItems as $item): $sizes=snc_menu_sizes($item); ?>
              <button
                class="snc-menu-item"
                type="button"
                data-available="<?= (int) $item['is_available'] ?>"
                <?= !(int) $item['is_available'] ? 'disabled' : '' ?>
                data-id="<?= (int) $item['id'] ?>"
                data-name="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8') ?>"
                data-category="<?= htmlspecialchars((string) $item['category'], ENT_QUOTES, 'UTF-8') ?>"
                <?php if ($sizes): ?>data-size-status="<?= htmlspecialchars(json_encode($item['size_status']), ENT_QUOTES, 'UTF-8') ?>" data-sizes="<?= htmlspecialchars(json_encode($sizes), ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>
                data-price="<?= htmlspecialchars(number_format((float) $item['price'], 2, '.', ''), ENT_QUOTES, 'UTF-8') ?>"
              >
                <span class="snc-menu-item__photo" aria-hidden="true">
                  <?php if ($item['has_image']): ?>
                    <img src="../api/menu-image.php?id=<?= (int) $item['id'] ?>" alt="" loading="lazy" decoding="async">
                  <?php else: ?>
                    <img class="snc-menu-item__placeholder" src="../assets/images/snc-dreamcatcher-emblem.svg" alt="" loading="lazy">
                  <?php endif; ?>
                </span>
                <span class="snc-cart-marker" hidden></span>
                <span class="snc-stock-line">
                  <span class="snc-menu-item__cat"><?= htmlspecialchars((string) $item['category'], ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="snc-qty-badges">
                    <?php foreach ($item['stock_qty'] as $size=>$qty): ?>
                      <span class="snc-stock-qty" data-stock-size="<?= $size ?>" data-empty="<?= (int)($qty===0) ?>" aria-label="<?= $size ?> available <?= $qty ?>"><?php if ($sizes): ?><?= $size[0] ?> <b><?= number_format($qty) ?></b><?php else: ?><b><?= number_format($qty) ?></b> in stock<?php endif; ?></span>
                    <?php endforeach; ?>
                  </span>
                </span>
                <span class="snc-menu-item__name"><?= htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="snc-menu-item__availability" data-status="<?= htmlspecialchars($item['availability_status'], ENT_QUOTES, 'UTF-8') ?>" title="<?= $item['availability_status']==='temporarily_unavailable'?'Selling temporarily paused by staff.':'Marked sold out or insufficient stock.' ?>" <?= (int) $item['is_available'] ? 'hidden' : '' ?>><?= $item['availability_status']==='temporarily_unavailable'?'Unavailable':'Sold out' ?></span>
                <span class="snc-menu-item__price"><?= $sizes ? 'From ' : '' ?>₱<?= number_format((float) ($item['starting_price'] ?? $item['price']), 2) ?></span>
              </button>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>

      <section class="snc-pos-card" id="snc-active-panel" role="tabpanel" aria-labelledby="snc-active-tab" data-pos-panel="active" hidden>
        <div class="snc-pos-head"><h2><span class="snc-staff-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 3h14v18H5z M8 8h8 M8 12h8"/></svg></span>Active Orders</h2><span class="snc-orders-refresh" id="snc-active-status" role="status">Loading updates…</span></div>
        <div class="snc-cat-tabs snc-active-tabs" role="group" aria-label="Filter active orders">
          <?php foreach (['all'=>'All Active','pending'=>'Pending','preparing'=>'Preparing','ready'=>'Ready'] as $value=>$label): ?>
            <button type="button" class="snc-cat-btn<?= $value==='all'?' is-active':'' ?>" data-active-status="<?= $value ?>" aria-pressed="<?= $value==='all'?'true':'false' ?>"><?= $label ?> <span data-active-count="<?= $value ?>">(…)</span></button>
          <?php endforeach; ?>
        </div>
        <div class="snc-orders-scroll" role="region" aria-label="Active orders table" tabindex="0">
          <table class="snc-orders-table"><thead><tr><th>Order / Time</th><th>Type / Customer</th><th>Status</th><th>Action</th></tr></thead><tbody id="snc-active-body"><tr><td colspan="4">Loading active orders…</td></tr></tbody></table>
        </div>
        <nav class="snc-held-pagination" aria-label="Active order pages"><button type="button" class="snc-cat-btn" id="snc-active-previous" hidden>Previous</button><span id="snc-active-page"></span><button type="button" class="snc-cat-btn" id="snc-active-next" hidden>Next</button></nav>
      </section>
      <section class="snc-pos-card" id="snc-held-panel" role="tabpanel" aria-labelledby="snc-held-open" data-pos-panel="held" hidden>
        <div class="snc-pos-head"><h2>Held Orders</h2></div>
    <div class="snc-held-orders">
      <div class="snc-held-dialog__toolbar"><p class="snc-held-hint" id="snc-held-description">Saved carts and discount requests for later payment. Holds do not record payment or send orders to the kitchen.</p><button type="button" class="snc-cat-btn" id="snc-held-refresh">Refresh</button></div>
      <p class="snc-held-message" id="snc-held-status" role="status">Loading held orders…</p>
      <div class="snc-held-list" id="snc-held-list"></div>
      <nav class="snc-held-pagination" aria-label="Held order pages"><button type="button" class="snc-cat-btn" id="snc-held-previous" hidden>Previous</button><span id="snc-held-page"></span><button type="button" class="snc-cat-btn" id="snc-held-next" hidden>Next</button></nav>
    </div>
      </section>
    </div>

    <aside class="snc-pos-card snc-cart" aria-label="Current order">
      <input type="hidden" id="snc-pos-csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <div class="snc-pos-head snc-cart-head">
        <h2 id="snc-current-order-title" tabindex="-1"><span class="snc-staff-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 4h2l3 11h11l2-8H6m3 13h.01m9 0h.01"/></svg></span>Current Order <span class="snc-cart-count" id="snc-cart-count">0 items</span></h2>
        <button class="snc-cat-btn" id="snc-pos-clear" type="button" aria-label="Clear current order">Clear</button>
      </div>
      <div class="snc-cart-scroll" role="region" aria-label="Current order details and payment" tabindex="0">

      <div class="snc-cart-meta">
        <div class="snc-field">
          <label for="snc-order-type">Order Type</label>
          <select class="snc-input" id="snc-order-type">
            <option value="dine_in">Dine-In</option>
            <option value="takeout">Takeout</option>
          </select>
        </div>
        <div class="snc-field">
          <label for="snc-order-note">Table / Customer</label>
          <input class="snc-input" id="snc-order-note" type="text" maxlength="80" placeholder="e.g. Table 4">
        </div>
      </div>

      <ul class="snc-cart-list" id="snc-cart-list"></ul>

      <div class="snc-discount-applied" id="snc-discount-applied" role="group" aria-label="Applied discount" hidden>
        <div class="snc-discount-applied__info">
          <strong id="snc-discount-name"></strong><span class="snc-discount-applied__separator" aria-hidden="true">·</span><span class="snc-discount-applied__amount" id="snc-discount-amount"></span>
        </div>
        <div class="snc-discount-applied__actions"><button type="button" class="snc-cat-btn" id="snc-discount-hold-applied" hidden>Hold &amp; Next Customer</button><button type="button" class="snc-cat-btn" id="snc-discount-change">Change</button><button type="button" class="snc-cat-btn" id="snc-discount-remove-applied">Remove</button></div>
      </div>
      <section class="snc-discount-pending" id="snc-discount-pending" aria-label="Discount request" hidden>
        <h3 id="snc-discount-pending-title"></h3><span class="snc-discount-request-badge" id="snc-discount-pending-badge" role="status"></span>
        <p id="snc-discount-pending-reason"></p><div class="snc-discount-pending-total"><span>Total if approved</span><strong id="snc-discount-pending-total"></strong></div>
        <p class="snc-held-hint" id="snc-discount-pending-note"></p>
        <div class="snc-discount-actions"><button type="button" class="snc-cat-btn" id="snc-discount-pending-check">Check Status</button><button type="button" class="snc-cat-btn" id="snc-discount-pending-remove">Remove Request</button><button type="button" class="snc-cat-btn" id="snc-discount-pending-hold">Hold &amp; Next Customer</button></div>
      </section>
      <details class="snc-discount-controls" id="snc-discount-panel"><summary id="snc-discount-heading">Apply Discount</summary>
        <div class="snc-discount-fields">
          <label>Discount<select id="snc-discount-choice"><option value="">Choose a discount</option></select></label>
          <div id="snc-discount-custom" hidden class="snc-discount-fields"><label>Type<select id="snc-discount-type"><option value="percent">Percentage (%)</option><option value="fixed">Fixed amount (₱)</option></select></label><label><span id="snc-discount-value-label">Discount rate (%)</span><input id="snc-discount-value" type="number" min="0.01" step="0.01"></label></div>
          <label id="snc-discount-reason-field" hidden><span>Reason <span id="snc-discount-reason-hint">(optional)</span></span><input id="snc-discount-reason" maxlength="240"></label>
          <div class="snc-discount-actions"><button type="button" class="snc-cat-btn" id="snc-discount-apply">Apply Discount</button><button type="button" class="snc-cat-btn" id="snc-discount-keep" hidden>Keep Discount</button><button type="button" class="snc-cat-btn" id="snc-discount-refresh" hidden>Check Status</button><button type="button" class="snc-cat-btn" id="snc-discount-remove" hidden>Remove Discount</button><button type="button" class="snc-cat-btn" id="snc-discount-load" hidden>Resume Order</button></div>
        </div><p class="snc-discount-message" id="snc-discount-status" role="status">Choose an owner-created discount. One discount per order.</p>
      </details>
      <section class="snc-cart-payment" aria-labelledby="snc-cart-payment-title">
        <h3 id="snc-cart-payment-title">Payment</h3>
      <div class="snc-summary-box">
        <div class="snc-summary-line"><span>Subtotal</span><span id="snc-pos-subtotal">₱0.00</span></div>
        <div class="snc-summary-line"><span>Discount</span><span id="snc-pos-discount">₱0.00</span></div>
        <div class="snc-summary-line">
          <span>Change</span>
          <span id="snc-pos-change">₱0.00</span>
        </div>
      </div>

      <div class="snc-pay-grid">
        <div class="snc-field">
          <label for="snc-pay-method">Payment method</label>
          <select class="snc-input" id="snc-pay-method">
            <?php foreach($paymentMethods as $value=>$label): ?><option value="<?= $value ?>"><?= $label ?></option><?php endforeach; ?>
            <?php if(!$paymentMethods): ?><option value="">Payments unavailable</option><?php endif; ?>
          </select>
        </div>
        <div class="snc-field">
          <label for="snc-amount-tendered">Amount Received</label>
          <input class="snc-input" id="snc-amount-tendered" type="number" min="0" step="0.01" placeholder="0.00">
          <div class="snc-cash-shortcuts" role="group" aria-label="Cash amount shortcuts">
            <button class="snc-cat-btn" type="button" data-cash-amount="exact" disabled>Exact</button>
            <button class="snc-cat-btn" type="button" data-cash-amount="500" disabled>₱500</button>
            <button class="snc-cat-btn" type="button" data-cash-amount="1000" disabled>₱1,000</button>
          </div>
        </div>
      </div>

      </section>
      </div>
      <div class="snc-cart-footer">
        <p class="snc-checkout-status" id="snc-checkout-status" role="status" aria-live="polite"></p>
        <p class="snc-payment-shortfall" id="snc-payment-shortfall" role="status" hidden></p>
        <div class="snc-summary-line snc-summary-line--total">
          <span>Amount due</span>
          <span id="snc-pos-total">₱0.00</span>
        </div>
        <div class="snc-cart-actions" role="group" aria-label="Order actions">
        <button class="snc-cat-btn snc-hold-order" id="snc-hold-order" type="button" disabled>Hold Order</button>
        <button class="snc-pos-submit" id="snc-pos-submit" type="button" disabled>Charge &amp; Send to Kitchen</button>
        </div>
      </div>
    </aside>
  </main>
  <dialog class="snc-checkout-confirm" id="snc-checkout-confirm" aria-labelledby="snc-confirm-title" aria-describedby="snc-confirm-description">
    <header><h2 id="snc-confirm-title">Confirm payment &amp; send</h2><p id="snc-confirm-description">Review this order before sending it to the kitchen.</p></header>
    <div class="snc-checkout-confirm__body">
      <div class="snc-checkout-confirm__context"><span id="snc-confirm-context"></span><span id="snc-confirm-count"></span></div>
      <div class="snc-checkout-confirm__columns" aria-hidden="true"><span>Product</span><span>Qty</span><span>Total</span></div>
      <ul id="snc-confirm-items" aria-label="Order items"></ul>
      <dl class="snc-checkout-confirm__amounts">
        <div id="snc-confirm-subtotal-row"><dt>Subtotal</dt><dd id="snc-confirm-subtotal"></dd></div>
        <div id="snc-confirm-discount-row"><dt id="snc-confirm-discount-label">Discount</dt><dd id="snc-confirm-discount"></dd></div>
        <div class="snc-checkout-confirm__total"><dt>Amount due</dt><dd id="snc-confirm-total"></dd></div>
      </dl>
      <dl class="snc-checkout-confirm__amounts snc-checkout-confirm__payment">
        <div><dt>Payment method</dt><dd id="snc-confirm-method"></dd></div>
        <div><dt>Amount received</dt><dd id="snc-confirm-received"></dd></div>
        <div id="snc-confirm-change-row"><dt>Change</dt><dd id="snc-confirm-change"></dd></div>
      </dl>
      <p class="snc-checkout-confirm__hint">Confirm only after receiving payment.</p>
    </div>
    <footer><button type="button" class="snc-cat-btn" id="snc-confirm-back" autofocus>Back to order</button><button type="button" class="snc-pos-submit" id="snc-confirm-send">Confirm &amp; Send to Kitchen</button></footer>
  </dialog>
  <?php require __DIR__ . '/../includes/cashier-order-dialog.php'; ?>
  <dialog id="snc-size-picker" aria-labelledby="snc-size-name">
    <form method="dialog">
      <h2 id="snc-size-name"></h2>
      <p>Choose a size</p>
      <div id="snc-size-options"></div>
      <button class="snc-size-cancel">Cancel</button>
    </form>
  </dialog>
</body>
</html>
