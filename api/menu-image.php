<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (!in_array(snc_current_user()['role'] ?? '', ['admin', 'cashier', 'kitchen'], true)) {
    http_response_code(403);
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(404);
    exit;
}

try {
    $source = ($_GET['source'] ?? '') === '1';
    if ($source && (snc_current_user()['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit;
    }
    $stmt = snc_get_db()->prepare($source
        ? 'SELECT COALESCE(s.mime_type,i.mime_type) AS mime_type, COALESCE(s.image_data,i.image_data) AS image_data, s.crop_state FROM menu_item_images i LEFT JOIN menu_item_image_sources s ON s.menu_item_id=i.menu_item_id WHERE i.menu_item_id=?'
        : 'SELECT mime_type, image_data FROM menu_item_images WHERE menu_item_id = ?');
    $stmt->execute([$id]);
    $image = $stmt->fetch();
} catch (PDOException $e) {
    http_response_code(503);
    exit;
}

if (!$image || !in_array($image['mime_type'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}

session_write_close();
if ($source) {
    header('Cache-Control: private, no-store');
    header('X-SNC-Image-Crop: ' . ($image['crop_state'] ?? '{"zoom":100,"panX":0,"panY":0}'));
    header('Content-Type: ' . $image['mime_type']);
    header('X-Content-Type-Options: nosniff');
    echo $image['image_data'];
    exit;
}
$etag = '"' . hash('sha256', $image['image_data']) . '"';
header('Cache-Control: private, no-cache');
header('ETag: ' . $etag);
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}

header('Content-Type: ' . $image['mime_type']);
header('X-Content-Type-Options: nosniff');
echo $image['image_data'];
