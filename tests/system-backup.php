<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/backup.php';

function backup_expect(bool $ok, string $label): void
{
    if (!$ok) {
        throw new LogicException('FAIL: ' . $label);
    }
    echo "PASS: $label\n";
}

$livePdo = snc_get_db();
$qaDb = 'snc_cafe_backup_qa_' . bin2hex(random_bytes(4));
$testZipName = 'qa-test-backup-' . bin2hex(random_bytes(4)) . '.zip';
$testZipPath = snc_backup_ensure_dir() . '/' . $testZipName;

try {
    // 1. Verify status inspection
    $status = snc_backup_status($livePdo);
    backup_expect($status['table_count'] >= 25, 'live database has all system tables (' . $status['table_count'] . ')');
    backup_expect($status['image_count'] >= 1, 'live database has menu images (' . $status['image_count'] . ')');
    backup_expect($status['zip_supported'] === true, 'ZipArchive extension is enabled');

    // 2. Create backup archive from live DB
    $created = snc_backup_create($livePdo, $testZipName);
    backup_expect(is_file($testZipPath) && $created['size_bytes'] > 0, 'backup archive created on disk');
    backup_expect($created['image_count'] === $status['image_count'], 'all menu images exported (' . $created['image_count'] . ')');

    // 3. Inspect ZIP structure & manifest
    $zip = new ZipArchive();
    backup_expect($zip->open($testZipPath) === true, 'backup archive opens cleanly');
    $manifestRaw = $zip->getFromName('manifest.json');
    $indexRaw = $zip->getFromName('images/menu_items/index.json');
    $sqlRaw = $zip->getFromName('database.sql');
    backup_expect(is_string($manifestRaw) && is_string($indexRaw) && is_string($sqlRaw), 'manifest.json, images/menu_items/index.json, and database.sql exist in ZIP');
    $manifest = json_decode($manifestRaw, true);
    backup_expect(($manifest['format'] ?? '') === 'snc-cafe-backup-v1', 'manifest format is snc-cafe-backup-v1');
    backup_expect(
        $zip->getFromName('assets/images/snc-dreamcatcher-emblem.svg') !== false,
        'static brand emblem image is included in ZIP'
    );
    $zip->close();

    // 4. Simulate restoring onto a brand-new empty device database
    $host = getenv('SNC_DB_HOST') ?: '127.0.0.1';
    $port = getenv('SNC_DB_PORT') ?: '3306';
    $user = getenv('SNC_DB_USER') ?: 'root';
    $pass = getenv('SNC_DB_PASS');
    $pass = $pass === false ? '' : $pass;

    $livePdo->exec('CREATE DATABASE `' . $qaDb . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $qaPdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $qaDb),
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $restored = snc_backup_restore($qaPdo, $testZipPath);
    backup_expect($restored['tables_restored'] === $status['table_count'], 'all tables restored into fresh device database');
    backup_expect($restored['images_restored'] === $status['image_count'], 'all menu images restored and checksum-verified (' . $restored['images_restored'] . ')');

    // 5. Byte-for-byte SHA-256 comparison of every menu image between live DB and restored DB
    $liveImgs = $livePdo->query('SELECT menu_item_id, mime_type, SHA2(image_data, 256) AS sha FROM menu_item_images ORDER BY menu_item_id')->fetchAll();
    $qaImgs = $qaPdo->query('SELECT menu_item_id, mime_type, SHA2(image_data, 256) AS sha FROM menu_item_images ORDER BY menu_item_id')->fetchAll();
    backup_expect($liveImgs === $qaImgs, 'every restored menu image matches live database byte-for-byte (SHA-256)');

    // 6. Verify filename sanitization rejects path traversal
    $rejected = false;
    try {
        snc_backup_sanitize_filename('../evil.zip');
    } catch (InvalidArgumentException $e) {
        $rejected = true;
    }
    backup_expect($rejected, 'path traversal filename is rejected');

    echo "All backup & image-retention checks passed.\n";
} finally {
    try {
        $livePdo->exec('DROP DATABASE IF EXISTS `' . $qaDb . '`');
    } catch (Throwable $e) {
    }
    if (is_file($testZipPath)) {
        unlink($testZipPath);
    }
}
