<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
snc_require_auth(['kitchen']);

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function field(string $key, string $default = ''): string {
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : $default;
}
$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
$from = field('from', $today);
$to = field('to', $today);
$type = field('type');
$product = field('product');
$ticket = ltrim(field('ticket'), '#');
$page = max(1, (int)field('page'));
$error = '';
$where = ["o.payment_status='paid'", "o.kitchen_status='completed'", 'o.completed_at IS NOT NULL'];
$params = [];
foreach ([$from, $to] as $date) {
    if ($date !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || !checkdate((int)substr($date,5,2), (int)substr($date,8), (int)substr($date,0,4)))) {
        $error = 'Enter valid dates.';
    }
}
if ($from && $to && $from > $to) $error = 'Start date must be on or before end date.';
if ($from) { $where[] = 'o.completed_at >= ?'; $params[] = $from; }
if ($to) { $where[] = 'o.completed_at < DATE_ADD(?, INTERVAL 1 DAY)'; $params[] = $to; }
if (in_array($type, ['dine_in','takeout'], true)) { $where[] = 'o.order_type = ?'; $params[] = $type; }
if ($product !== '') { $where[] = 'LOCATE(?, i.item_name) > 0'; $params[] = $product; }
if ($ticket !== '') { $where[] = 'RIGHT(o.order_number, CHAR_LENGTH(?)) = ?'; array_push($params, $ticket, $ticket); }
$sql = ' FROM orders o JOIN order_items i ON i.order_id=o.id WHERE ' . implode(' AND ', $where);
if (!$error) {
    try {
        $db = snc_get_db();
        $stmt = $db->prepare('SELECT COUNT(DISTINCT o.id) AS tickets, COALESCE(SUM(i.quantity),0) AS servings, COUNT(*) AS total_rows' . $sql);
        $stmt->execute($params);
        $stats = $stmt->fetch();
        $pages = max(1, (int)ceil($stats['total_rows']/20));
        $page = min($page, $pages);
        $offset = ($page - 1) * 20;
        $stmt = $db->prepare('SELECT o.order_number,o.completed_at,o.order_type,o.table_or_note,i.item_name,i.quantity' . $sql .
            " ORDER BY o.completed_at DESC,o.id DESC,i.id LIMIT 20 OFFSET $offset");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = 'Serving history is unavailable. Please try again.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Serving history | SNC Kitchen</title>
<link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0">
<link rel="stylesheet" href="../assets/css/snc-kitchen.css?v=2.7">
<link rel="stylesheet" href="../assets/css/snc-serving-history.css?v=1">
</head>
<body>
<main class="snc-kitchen-main">
<header><div><small>SNC 2018 &middot; KITCHEN</small><h1>Serving history</h1></div><a href="index.php">Kitchen queue</a></header>
<form>
<label>Completed from<input type="date" name="from" value="<?= h($from) ?>"></label>
<label>To<input type="date" name="to" value="<?= h($to) ?>"></label>
<label>Order type<select name="type"><option value="">All types</option>
<option value="dine_in" <?= $type==='dine_in'?'selected':'' ?>>Dine-in</option>
<option value="takeout" <?= $type==='takeout'?'selected':'' ?>>Takeout</option></select></label>
<label>Product<input type="search" name="product" placeholder="Product name" value="<?= h($product) ?>"></label>
<label>Order number<input type="search" name="ticket" placeholder="#0002" value="<?= h($ticket) ?>"></label>
<div class="actions"><button>Apply filters</button><a href="history.php">Reset to today</a><a href="?from=&amp;to=">All time</a></div>
</form>
<?php if ($error): ?><p role="alert"><?= h($error) ?></p>
<?php else: ?>
<section aria-label="Filtered totals">
<div>Servings<strong><?= number_format((int)$stats['servings']) ?></strong></div>
<div>Completed orders<strong><?= number_format((int)$stats['tickets']) ?></strong></div>
</section>
<p>Each unit counts as one serving. Totals include matching items across all pages of paid, completed orders.</p>
<?php if (!$rows): ?><p>No completed orders match these filters.</p>
<?php else: ?>
<div class="results"><table>
<thead><tr><th>Completed</th><th>Order</th><th>Type</th><th>Product</th><th>Servings</th></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr><td><?= h((new DateTimeImmutable($row['completed_at']))->format('M j, Y · g:i A')) ?></td>
<td><?= h($row['order_number']) ?></td><td><?= $row['order_type']==='takeout'?'Takeout':'Dine-in' ?>
<?php if ($row['table_or_note']): ?><small><?= h($row['table_or_note']) ?></small><?php endif; ?></td>
<td><?= h($row['item_name']) ?></td><td><?= (int)$row['quantity'] ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($pages > 1): ?>
<nav>
<?php if ($page > 1): ?><a href="?<?= h(http_build_query(array_merge(compact('from','to','type','product','ticket'),['page'=>$page-1]))) ?>">Previous</a><?php endif; ?>
Page <?= $page ?> of <?= $pages ?>
<?php if ($page < $pages): ?><a href="?<?= h(http_build_query(array_merge(compact('from','to','type','product','ticket'),['page'=>$page+1]))) ?>">Next</a><?php endif; ?>
</nav>
<?php endif; endif; endif; ?>
</main></body></html>
