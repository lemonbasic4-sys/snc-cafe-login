<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
snc_require_auth(['cashier']);
require_once __DIR__.'/../includes/system-settings.php';
$receiptProfile=snc_receipt_profile(snc_settings_defaults());$paperWidth='80';
header('Cache-Control: no-store');

function snc_receipt_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function snc_receipt_money(mixed $value): string
{
    return '₱' . number_format((float) $value, 2);
}

$order = null;
$items = [];
$error = '';
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$orderId) {
    http_response_code(400);
    $error = 'Choose an order from Recent Orders to view its receipt.';
} else {
    try {
        $pdo = snc_get_db();
        $paperWidth=snc_settings_get($pdo)['paper_width'];
        // Use recorded names and prices, never the current menu. Payment is separate from kitchen completion.
        $stmt = $pdo->prepare(
            "SELECT o.order_number, o.order_type, o.table_or_note, o.subtotal, o.discount_amount,
                    o.total_amount, o.discount_profile, o.receipt_profile, p.method, p.amount_tendered, p.change_amount, p.paid_at,
                    u.full_name AS cashier_name
             FROM orders o
             JOIN payments p ON p.order_id = o.id
             LEFT JOIN users u ON u.id = p.cashier_id
             WHERE o.id = :id AND o.payment_status = 'paid'
             ORDER BY p.id ASC LIMIT 1"
        );
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch() ?: null;
        if ($order === null) {
            http_response_code(404);
            $error = 'A paid receipt is not available for this order.';
        } else {
            $discountProfile=json_decode($order['discount_profile']??'null',true);
            $saved=json_decode($order['receipt_profile']??'null',true);
            if(is_array($saved))foreach($receiptProfile as $key=>$value)if(is_string($saved[$key]??null))$receiptProfile[$key]=$saved[$key];
            $stmt = $pdo->prepare('SELECT item_name, notes, unit_price, quantity, line_total FROM order_items WHERE order_id = :id ORDER BY id ASC');
            $stmt->execute([':id' => $orderId]);
            $items = $stmt->fetchAll();
        }
    } catch (Throwable $e) {
        http_response_code(503);
        $order = null;
        $error = 'The receipt could not be loaded. Return to the cashier and try again. Your saved order has not changed.';
    }
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    if (!snc_verify_csrf(is_string($_SERVER['HTTP_X_CSRF_TOKEN']??null)?$_SERVER['HTTP_X_CSRF_TOKEN']:null)) {
        http_response_code(403);echo json_encode(['ok'=>false,'message'=>'Session expired. Reload the receipt page.']);exit;
    }
    if (!$order) { echo json_encode(['ok'=>false,'message'=>$error]);exit; }
    try {
        require_once __DIR__.'/../includes/raw-receipt.php';
        echo json_encode(snc_raw_receipt($order,$items,$receiptProfile,is_array($discountProfile)?$discountProfile:null));
    } catch (Throwable $e) {
        http_response_code(503);echo json_encode(['ok'=>false,'message'=>$e instanceof RuntimeException?$e->getMessage():'Unable to prepare this receipt. Reload and try again.']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $order ? snc_receipt_escape($order['order_number']) . ' · ' : '' ?>Receipt | SNC 2018 Café &amp; Resto</title>
  <link rel="icon" type="image/svg+xml" href="../assets/images/snc-dreamcatcher-emblem.svg">
  <link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0">
  <link rel="stylesheet" href="../assets/css/snc-pos.css?v=1.1">
  <link rel="stylesheet" href="../assets/css/snc-receipt.css?v=1.8">
  <script src="../assets/js/snc-receipt.js?v=1.5" defer></script>
</head>
<body class="snc-receipt-page<?= $paperWidth==='58'?' snc-receipt-page--58':'' ?>">
  <header class="snc-pos-bar snc-receipt-controls">
    <div class="snc-pos-bar__brand">
      <img class="snc-pos-bar__emblem" src="../assets/images/snc-dreamcatcher-emblem.svg" alt="">
      <div><p class="snc-pos-bar__title">SNC 2018 · Receipt</p><p class="snc-pos-bar__sub">CAFÉ &amp; RESTO</p></div>
    </div>
    <a class="snc-pos-logout snc-receipt-link" href="index.php">Back to Cashier</a>
  </header>
  <main class="snc-receipt-workspace">
    <section class="snc-pos-card snc-receipt-controls" aria-labelledby="snc-receipt-heading">
      <div class="snc-pos-head">
        <div>
          <p class="snc-print-eyebrow">ORDER RECEIPT</p>
          <h1 id="snc-receipt-heading">Print receipt</h1>
          <?php if ($order): ?>
          <p class="snc-print-order-number"><?= snc_receipt_escape($order['order_number']) ?></p>
          <div class="snc-print-order-summary">
            <span class="snc-print-paid">Paid</span>
            <strong><?= snc_receipt_money($order['total_amount']) ?></strong>
          </div>
          <p class="snc-print-method">Payment: <?= snc_receipt_escape(['cash'=>'Cash','gcash'=>'GCash','card'=>'Card'][$order['method']] ?? ucfirst($order['method'])) ?> · <?= $order['order_type']==='takeout'?'Takeout':'Dine-In' ?></p>
          <?php endif; ?>
          <?php if ($order): ?>
          <div class="snc-receipt-sent" id="snc-receipt-sent" role="status" aria-live="polite" hidden>
            <strong>✓ Receipt sent to printer</strong>
            <span>Check the paper before printing another copy.</span>
          </div>
          <?php endif; ?>
        </div>
        <?php if ($order): ?>
        <div class="snc-receipt-actions">
          <input type="hidden" id="snc-receipt-csrf" value="<?= snc_receipt_escape(snc_csrf_token()) ?>">
          <button class="snc-pos-submit" type="button" id="snc-print-receipt">Print Receipt</button>
          <button class="snc-cat-btn" type="button" id="snc-reprint-receipt" hidden>Reprint Receipt</button>
        </div>
        <?php endif; ?>
      </div>
      <?php if ($error !== ''): ?>
      <p role="alert"><?= snc_receipt_escape($error) ?></p>
      <?php else: ?>
      <p id="snc-raw-print-status" role="status" aria-live="polite"></p>
      <details class="snc-receipt-options"><summary>Other print options</summary>
        <div class="snc-receipt-actions snc-receipt-options__controls">
          <div class="snc-field">
            <label for="snc-paper-width">Paper width</label>
            <select class="snc-input" id="snc-paper-width" aria-describedby="snc-paper-width-help"><option value="80"<?= $paperWidth==='80'?' selected':'' ?>>80 mm</option><option value="58"<?= $paperWidth==='58'?' selected':'' ?>>58 mm</option></select>
          </div>
          <button class="snc-cat-btn" type="button" id="snc-browser-print">Print / Save PDF…</button>
        </div>
        <p id="snc-paper-width-help">Opens the system print preview to choose another printer or save a PDF. Paper width applies to this preview and this option.</p>
      </details>
      <details class="snc-receipt-help"><summary>Printing help</summary>
        <p>Print Receipt uses your configured receipt printer. Start <code>local-printer/start-helper.cmd</code> on this computer first and keep it running.</p>
        <p>The receipt printer uses the helper’s configured width. Other print options lets you adjust the preview width and open the print dialog.</p>
        <p>“Sent to printer” confirms submission to the Windows queue. Check the paper before reprinting. For Print / Save PDF, use matching paper size, Portrait, 100% scale, no margins, and no headers or footers.</p>
      </details>
      <noscript><p>Use your browser’s Print command to print this <?= snc_receipt_escape($paperWidth) ?> mm receipt.</p></noscript>
      <?php endif; ?>
    </section>
    <?php if ($order): ?>
    <section class="snc-receipt-stage" aria-label="Receipt preview">
      <div class="snc-receipt-stage__head snc-receipt-controls"><h2>Receipt preview</h2><span>Paper copy</span></div>
    <article class="snc-receipt" aria-label="Paid order receipt">
      <header class="snc-receipt-brand">
        <img src="../assets/images/snc-dreamcatcher-emblem.svg" alt="" width="30" height="38">
        <h2><?= snc_receipt_escape($receiptProfile['business_name']) ?></h2>
        <?php foreach(['receipt_header','business_address','contact_number'] as $key): if($receiptProfile[$key]!==''): ?><p class="snc-receipt-profile"><?= snc_receipt_escape($receiptProfile[$key]) ?></p><?php endif; endforeach; ?><p>TRANSACTION SUMMARY</p>
      </header>
      <dl class="snc-receipt-meta">
        <div class="snc-receipt-meta__full"><dt>Order</dt><dd><?= snc_receipt_escape($order['order_number']) ?></dd></div>
        <div class="snc-receipt-meta__full"><dt>Paid at</dt><dd><?= snc_receipt_escape($order['paid_at']) ?></dd></div>
        <div><dt>Cashier</dt><dd><?= snc_receipt_escape($order['cashier_name'] ?? 'Staff') ?></dd></div>
        <div><dt>Type</dt><dd><?= $order['order_type'] === 'takeout' ? 'Takeout' : 'Dine-In' ?></dd></div>
        <?php if ($order['table_or_note'] !== ''): ?>
        <div><dt>Table / Customer</dt><dd><?= snc_receipt_escape($order['table_or_note']) ?></dd></div>
        <?php endif; ?>
      </dl>
      <table class="snc-receipt-items">
        <thead><tr><th scope="col">Item / Qty × Price</th><th scope="col">Amount</th></tr></thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr><td><?= snc_receipt_escape($item['item_name']) ?><?php if (isset($item['notes']) && $item['notes'] !== ''): ?><span>Note: <?= snc_receipt_escape($item['notes']) ?></span><?php endif; ?><span><?= (int) $item['quantity'] ?> × <?= snc_receipt_money($item['unit_price']) ?></span></td><td><?= snc_receipt_money($item['line_total']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php if(!empty($discountProfile['reason'])): ?><p>Discount reason: <?= snc_receipt_escape($discountProfile['reason']) ?></p><?php endif; ?>
      <?php if(!empty($discountProfile['approved_by'])): ?><p>Approved by: <?= snc_receipt_escape($discountProfile['approved_by']) ?></p><?php endif; ?>
      <dl class="snc-receipt-meta snc-receipt-totals">
        <div><dt>Subtotal</dt><dd><?= snc_receipt_money($order['subtotal']) ?></dd></div>
        <?php if ((float) $order['discount_amount'] > 0): ?>
        <div><dt><?= snc_receipt_escape(isset($discountProfile['name'])?'Discount · '.$discountProfile['name']:'Discount') ?></dt><dd><?= snc_receipt_money($order['discount_amount']) ?></dd></div>
        <?php endif; ?>
        <div class="snc-receipt-total"><dt>Total</dt><dd><?= snc_receipt_money($order['total_amount']) ?></dd></div>
        <div><dt>Payment method</dt><dd><?= snc_receipt_escape(['cash'=>'Cash','gcash'=>'GCash','card'=>'Card'][$order['method']] ?? ucfirst($order['method'])) ?></dd></div>
        <div><dt>Payment status</dt><dd>Paid</dd></div>
        <div><dt>Amount received</dt><dd><?= snc_receipt_money($order['amount_tendered']) ?></dd></div>
        <div><dt>Change</dt><dd><?= snc_receipt_money($order['change_amount']) ?></dd></div>
      </dl>
      <footer class="snc-receipt-footer">
        <p>For inventory purposes only.<br>This is not an official receipt.</p>
        <p>Please ask the cashier if you need an official receipt.</p>
        <?php if($receiptProfile['receipt_footer']!==''): ?><p class="snc-receipt-profile"><?= snc_receipt_escape($receiptProfile['receipt_footer']) ?></p><?php endif; ?>
      </footer>
    </article>
    </section>
    <?php endif; ?>
  </main>
</body>
</html>
