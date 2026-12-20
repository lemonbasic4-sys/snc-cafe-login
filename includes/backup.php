<?php
declare(strict_types=1);

/**
 * Full system backup & restore helpers with guaranteed menu image retention
 * for device migration and disaster recovery.
 */

function snc_backup_dir(): string
{
    return dirname(__DIR__) . '/backups';
}

function snc_backup_ensure_dir(): string
{
    $dir = snc_backup_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create the backups directory.');
    }
    $htaccess = $dir . '/.htaccess';
    if (!is_file($htaccess)) {
        file_put_contents($htaccess, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
    }
    $index = $dir . '/index.php';
    if (!is_file($index)) {
        file_put_contents($index, "<?php\nhttp_response_code(403);\nexit;\n");
    }
    return $dir;
}

function snc_backup_sanitize_filename(string $name): string
{
    $trimmed = trim($name);
    if ($trimmed === '' || str_contains($trimmed, '/') || str_contains($trimmed, '\\') || str_contains($trimmed, '..') || !preg_match('/^[a-zA-Z0-9._-]+\.zip$/', $trimmed)) {
        throw new InvalidArgumentException('Invalid backup filename.');
    }
    return $trimmed;
}

function snc_backup_mime_to_ext(string $mime): string
{
    return match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'bin',
    };
}

function snc_backup_status(PDO $pdo): array
{
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
    $tableCount = count($tables);

    $menuCount = 0;
    try {
        $menuCount = (int) $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
    } catch (Throwable $e) {
    }

    $imageCount = 0;
    $imageBytes = 0;
    try {
        $row = $pdo->query('SELECT COUNT(*) AS cnt, COALESCE(SUM(LENGTH(image_data)), 0) AS total_bytes FROM menu_item_images')->fetch();
        if ($row) {
            $imageCount = (int) $row['cnt'];
            $imageBytes = (int) $row['total_bytes'];
        }
    } catch (Throwable $e) {
    }

    $staticImages = snc_backup_collect_static_images();

    return [
        'database_name' => (string) $pdo->query('SELECT DATABASE()')->fetchColumn(),
        'table_count' => $tableCount,
        'menu_item_count' => $menuCount,
        'image_count' => $imageCount,
        'image_bytes' => $imageBytes,
        'static_image_count' => count($staticImages),
        'zip_supported' => class_exists('ZipArchive'),
    ];
}

function snc_backup_collect_static_images(): array
{
    $root = dirname(__DIR__) . '/assets/images';
    if (!is_dir($root)) {
        return [];
    }
    $items = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $fullPath = str_replace('\\', '/', $file->getPathname());
        $baseRoot = str_replace('\\', '/', $root) . '/';
        $rel = str_starts_with($fullPath, $baseRoot) ? substr($fullPath, strlen($baseRoot)) : $file->getFilename();
        $items[] = [
            'relative_path' => 'assets/images/' . $rel,
            'full_path' => $fullPath,
            'bytes' => $file->getSize(),
            'sha256' => hash_file('sha256', $fullPath),
        ];
    }
    usort($items, static fn(array $a, array $b): int => strcmp($a['relative_path'], $b['relative_path']));
    return $items;
}

function snc_backup_list_files(): array
{
    $dir = snc_backup_ensure_dir();
    $files = glob($dir . '/*.zip') ?: [];
    $list = [];
    foreach ($files as $path) {
        $name = basename($path);
        $meta = [
            'filename' => $name,
            'size_bytes' => filesize($path) ?: 0,
            'modified_at' => date('Y-m-d H:i:s', filemtime($path) ?: time()),
            'image_count' => null,
            'table_count' => null,
            'created_at' => null,
        ];
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($path) === true) {
                $manifestRaw = $zip->getFromName('manifest.json');
                if (is_string($manifestRaw)) {
                    $manifest = json_decode($manifestRaw, true);
                    if (is_array($manifest)) {
                        $meta['image_count'] = isset($manifest['images']['count']) ? (int) $manifest['images']['count'] : null;
                        $meta['table_count'] = isset($manifest['tables']) && is_array($manifest['tables']) ? count($manifest['tables']) : null;
                        $meta['created_at'] = is_string($manifest['created_at'] ?? null) ? $manifest['created_at'] : null;
                    }
                }
                $zip->close();
            }
        }
        $list[] = $meta;
    }
    usort($list, static fn(array $a, array $b): int => strcmp($b['filename'], $a['filename']));
    return $list;
}

function snc_backup_quote_ident(string $name): string
{
    return '`' . str_replace('`', '``', $name) . '`';
}

function snc_backup_format_sql_value(PDO $pdo, mixed $value, bool $isBinary): string
{
    if ($value === null) {
        return 'NULL';
    }
    if ($isBinary) {
        $bin = (string) $value;
        return $bin === '' ? "''" : '0x' . bin2hex($bin);
    }
    return $pdo->quote((string) $value);
}

function snc_backup_export_database_sql(PDO $pdo, string $dbName): array
{
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
    $tableNames = array_map(static fn(array $row): string => (string) $row[0], $tables);

    $colStmt = $pdo->prepare(
        'SELECT COLUMN_NAME, DATA_TYPE, EXTRA
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
         ORDER BY ORDINAL_POSITION ASC'
    );

    $lines = [];
    $lines[] = '-- SNC 2018 Cafe & Resto Full System Database Backup';
    $lines[] = '-- Generated at: ' . date('c');
    $lines[] = 'SET NAMES utf8mb4;';
    $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
    $lines[] = "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';";
    $lines[] = '';

    $tableCounts = [];

    foreach ($tableNames as $table) {
        $quotedTable = snc_backup_quote_ident($table);
        $createRow = $pdo->query('SHOW CREATE TABLE ' . $quotedTable)->fetch(PDO::FETCH_NUM);
        $createSql = (string) ($createRow[1] ?? '');

        $lines[] = 'DROP TABLE IF EXISTS ' . $quotedTable . ';';
        $lines[] = $createSql . ';';
        $lines[] = '';

        $colStmt->execute([$dbName, $table]);
        $columns = $colStmt->fetchAll();

        $insertCols = [];
        $binaryCols = [];
        foreach ($columns as $col) {
            $extra = strtoupper((string) ($col['EXTRA'] ?? ''));
            if (str_contains($extra, 'GENERATED')) {
                continue;
            }
            $colName = (string) $col['COLUMN_NAME'];
            $dataType = strtolower((string) $col['DATA_TYPE']);
            $insertCols[] = $colName;
            $binaryCols[$colName] = str_contains($dataType, 'blob') || str_contains($dataType, 'binary');
        }

        if (!$insertCols) {
            $tableCounts[$table] = 0;
            continue;
        }

        $colListSql = implode(', ', array_map('snc_backup_quote_ident', $insertCols));
        $stmt = $pdo->query('SELECT ' . $colListSql . ' FROM ' . $quotedTable);
        $rowCount = 0;
        $batch = [];
        // Keep BLOB-heavy tables (like menu_item_images) to 1 row per INSERT so restores never exceed max_allowed_packet.
        $hasBinary = in_array(true, $binaryCols, true);
        $batchLimit = $hasBinary ? 1 : 100;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rowCount++;
            $vals = [];
            foreach ($insertCols as $colName) {
                $vals[] = snc_backup_format_sql_value($pdo, $row[$colName] ?? null, $binaryCols[$colName]);
            }
            $batch[] = '(' . implode(', ', $vals) . ')';
            if (count($batch) >= $batchLimit) {
                $lines[] = 'INSERT INTO ' . $quotedTable . ' (' . $colListSql . ') VALUES ' . implode(",\n", $batch) . ';';
                $batch = [];
            }
        }
        if ($batch) {
            $lines[] = 'INSERT INTO ' . $quotedTable . ' (' . $colListSql . ') VALUES ' . implode(",\n", $batch) . ';';
        }
        $lines[] = '';
        $tableCounts[$table] = $rowCount;
    }

    $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
    $lines[] = '';

    return [
        'sql' => implode("\n", $lines),
        'table_counts' => $tableCounts,
    ];
}

function snc_backup_create(PDO $pdo, ?string $customFilename = null): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('PHP ZipArchive extension is required to create system backups.');
    }

    $dir = snc_backup_ensure_dir();
    $filename = $customFilename !== null
        ? snc_backup_sanitize_filename($customFilename)
        : 'snc-cafe-backup-' . date('Y-m-d_His') . '.zip';
    $zipPath = $dir . '/' . $filename;

    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $exported = snc_backup_export_database_sql($pdo, $dbName);
    $sqlContent = $exported['sql'];
    $sqlHash = hash('sha256', $sqlContent);

    $imageRows = $pdo->query(
        'SELECT img.menu_item_id, img.mime_type, img.image_data, COALESCE(mi.name, "") AS item_name
         FROM menu_item_images img
         LEFT JOIN menu_items mi ON mi.id = img.menu_item_id
         ORDER BY img.menu_item_id ASC'
    )->fetchAll();

    $staticImages = snc_backup_collect_static_images();

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Could not open backup archive for writing.');
    }

    $imageIndex = [];
    $totalImageBytes = 0;

    try {
        $zip->addFromString('database.sql', $sqlContent);

        foreach ($imageRows as $img) {
            $id = (int) $img['menu_item_id'];
            $mime = (string) $img['mime_type'];
            $data = (string) $img['image_data'];
            $ext = snc_backup_mime_to_ext($mime);
            $imgFilename = $id . '.' . $ext;
            $archivePath = 'images/menu_items/' . $imgFilename;
            $bytes = strlen($data);
            $totalImageBytes += $bytes;

            $zip->addFromString($archivePath, $data);
            $imageIndex[] = [
                'menu_item_id' => $id,
                'item_name' => (string) $img['item_name'],
                'mime_type' => $mime,
                'filename' => $imgFilename,
                'archive_path' => $archivePath,
                'bytes' => $bytes,
                'sha256' => hash('sha256', $data),
            ];
        }

        $zip->addFromString(
            'images/menu_items/index.json',
            json_encode($imageIndex, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );

        foreach ($staticImages as $static) {
            $zip->addFile($static['full_path'], $static['relative_path']);
        }

        $manifest = [
            'format' => 'snc-cafe-backup-v1',
            'created_at' => date('c'),
            'database' => $dbName,
            'database_sql_sha256' => $sqlHash,
            'tables' => $exported['table_counts'],
            'images' => [
                'count' => count($imageIndex),
                'total_bytes' => $totalImageBytes,
                'items' => $imageIndex,
            ],
            'static_images' => array_map(
                static fn(array $s): array => [
                    'path' => $s['relative_path'],
                    'bytes' => $s['bytes'],
                    'sha256' => $s['sha256'],
                ],
                $staticImages
            ),
        ];

        $zip->addFromString(
            'manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );

        $guide = "SNC 2018 Cafe & Resto - System Backup & Device Migration Guide\n"
            . "=============================================================\n\n"
            . "Created: " . $manifest['created_at'] . "\n"
            . "Database: " . $dbName . "\n"
            . "Tables: " . count($exported['table_counts']) . "\n"
            . "Retained Menu Images: " . count($imageIndex) . " (" . $totalImageBytes . " bytes)\n"
            . "Static Brand Images: " . count($staticImages) . "\n\n"
            . "HOW TO RESTORE ON A NEW DEVICE:\n"
            . "1. Copy the snc-cafe-login project folder to the new device (e.g., C:\\xampp\\htdocs\\snc-cafe-login).\n"
            . "2. Create an empty MySQL database named `snc_cafe_db` (utf8mb4) and configure `config/database.php` if needed.\n"
            . "3. Recommended: Open Admin -> System Backup & Restore (admin/backup.php), upload this .zip file, and click Restore.\n"
            . "   This restores the entire database AND verifies all retained product images in `images/menu_items/`.\n"
            . "4. Alternative manual import: Import `database.sql` via phpMyAdmin or `mysql -u root snc_cafe_db < database.sql`,\n"
            . "   and copy `assets/images/` into the project's `assets/images/` folder.\n";

        $zip->addFromString('RESTORE_GUIDE.txt', $guide);
    } finally {
        $zip->close();
    }

    return [
        'filename' => $filename,
        'path' => $zipPath,
        'size_bytes' => filesize($zipPath) ?: 0,
        'table_count' => count($exported['table_counts']),
        'image_count' => count($imageIndex),
        'image_bytes' => $totalImageBytes,
        'static_image_count' => count($staticImages),
    ];
}

function snc_backup_split_sql(string $sql): array
{
    $statements = [];
    $len = strlen($sql);
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $i = 0;

    while ($i < $len) {
        if (!$inSingle && !$inDouble && !$inBacktick) {
            $span = strcspn($sql, "-/'\"`;", $i);
            if ($span > 0) {
                $buffer .= substr($sql, $i, $span);
                $i += $span;
                if ($i >= $len) {
                    break;
                }
            }

            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($ch === '-' && $next === '-') {
                $nl = strpos($sql, "\n", $i);
                if ($nl === false) {
                    break;
                }
                $i = $nl + 1;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    break;
                }
                $i = $end + 2;
                continue;
            }
            if ($ch === "'") {
                $inSingle = true;
                $buffer .= $ch;
                $i++;
                continue;
            }
            if ($ch === '"') {
                $inDouble = true;
                $buffer .= $ch;
                $i++;
                continue;
            }
            if ($ch === '`') {
                $inBacktick = true;
                $buffer .= $ch;
                $i++;
                continue;
            }
            if ($ch === ';') {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                $i++;
                continue;
            }

            $buffer .= $ch;
            $i++;
            continue;
        }

        if ($inSingle) {
            $span = strcspn($sql, "\\'", $i);
            if ($span > 0) {
                $buffer .= substr($sql, $i, $span);
                $i += $span;
                if ($i >= $len) {
                    break;
                }
            }
            if ($sql[$i] === '\\') {
                $buffer .= substr($sql, $i, $i + 1 < $len ? 2 : 1);
                $i += $i + 1 < $len ? 2 : 1;
                continue;
            }
            $buffer .= "'";
            $inSingle = false;
            $i++;
            continue;
        }

        if ($inDouble) {
            $span = strcspn($sql, '\\"', $i);
            if ($span > 0) {
                $buffer .= substr($sql, $i, $span);
                $i += $span;
                if ($i >= $len) {
                    break;
                }
            }
            if ($sql[$i] === '\\') {
                $buffer .= substr($sql, $i, $i + 1 < $len ? 2 : 1);
                $i += $i + 1 < $len ? 2 : 1;
                continue;
            }
            $buffer .= '"';
            $inDouble = false;
            $i++;
            continue;
        }

        // Inside backtick identifier
        $close = strpos($sql, '`', $i);
        if ($close === false) {
            $buffer .= substr($sql, $i);
            break;
        }
        $buffer .= substr($sql, $i, $close - $i + 1);
        $inBacktick = false;
        $i = $close + 1;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

function snc_backup_extract_covered_image_insert_id(string $sql): ?int
{
    if (!preg_match('/^INSERT\s+INTO\s+`?menu_item_images`?\s*\(([^)]+)\)\s*VALUES\s*\((.+)\)$/is', $sql, $m)) {
        return null;
    }
    $cols = array_map(static fn(string $c): string => trim($c, " \t\r\n`"), explode(',', $m[1]));
    if (($cols[0] ?? '') !== 'menu_item_id') {
        return null;
    }
    if (preg_match('/^\s*\'?(\d+)\'?\s*,\s*\'image\/(?:jpeg|png|webp)\'\s*,\s*(?:0x[0-9a-f]*|\'\')\s*$/i', $m[2], $idMatch)) {
        return (int) $idMatch[1];
    }
    return null;
}

function snc_backup_restore(PDO $pdo, string $zipPath): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('PHP ZipArchive extension is required to restore system backups.');
    }
    if (!is_file($zipPath)) {
        throw new InvalidArgumentException('Backup archive was not found.');
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        throw new InvalidArgumentException('Could not open the backup archive. Ensure it is a valid .zip file.');
    }

    try {
        $manifestRaw = $zip->getFromName('manifest.json');
        $sqlRaw = $zip->getFromName('database.sql');
        if (!is_string($manifestRaw) || !is_string($sqlRaw)) {
            throw new InvalidArgumentException('Invalid backup archive: missing manifest.json or database.sql.');
        }

        $manifest = json_decode($manifestRaw, true);
        if (!is_array($manifest) || ($manifest['format'] ?? '') !== 'snc-cafe-backup-v1') {
            throw new InvalidArgumentException('Unsupported or corrupted backup manifest.');
        }

        $expectedSqlHash = (string) ($manifest['database_sql_sha256'] ?? '');
        if ($expectedSqlHash !== '' && !hash_equals($expectedSqlHash, hash('sha256', $sqlRaw))) {
            throw new RuntimeException('Backup integrity check failed: database.sql checksum mismatch.');
        }

        $statements = snc_backup_split_sql($sqlRaw);
        if (!$statements) {
            throw new InvalidArgumentException('Backup database.sql contains no executable statements.');
        }

        $packetRow = $pdo->query("SHOW VARIABLES LIKE 'max_allowed_packet'")->fetch(PDO::FETCH_NUM);
        $maxPacket = isset($packetRow[1]) && (int) $packetRow[1] > 0 ? (int) $packetRow[1] : 1048576;
        // Leave headroom for MySQL protocol framing and CONCAT() evaluation.
        $maxSafePacketBytes = max(65536, $maxPacket - 4096);
        $chunkSize = max(65536, min(524288, (int) floor($maxPacket * 0.5)));

        // Pre-validate retained menu images before dropping/replacing any database tables.
        $indexRaw = $zip->getFromName('images/menu_items/index.json');
        $imageItems = is_string($indexRaw) ? json_decode($indexRaw, true) : ($manifest['images']['items'] ?? []);
        $validatedImages = [];
        $coveredImageIds = [];
        if (is_array($imageItems) && $imageItems) {
            foreach ($imageItems as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $menuItemId = (int) ($item['menu_item_id'] ?? 0);
                $mimeType = (string) ($item['mime_type'] ?? '');
                $archivePath = (string) ($item['archive_path'] ?? ('images/menu_items/' . ($item['filename'] ?? '')));
                $expectedHash = (string) ($item['sha256'] ?? '');
                if ($menuItemId <= 0 || !in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    continue;
                }
                $bin = $zip->getFromName($archivePath);
                if (!is_string($bin)) {
                    throw new RuntimeException('Backup is missing retained image file: ' . $archivePath);
                }
                if ($expectedHash !== '' && !hash_equals($expectedHash, hash('sha256', $bin))) {
                    throw new RuntimeException('Image checksum mismatch for ' . $archivePath);
                }
                $binLen = strlen($bin);
                if ($binLen > $maxSafePacketBytes) {
                    throw new RuntimeException(sprintf(
                        'Retained image %s (%s KB) exceeds MySQL max_allowed_packet (%s KB). Increase max_allowed_packet (e.g. 64M) under [mysqld] in my.ini, restart MySQL, and try restoring again.',
                        basename($archivePath),
                        number_format($binLen / 1024, 1),
                        number_format($maxPacket / 1024, 1)
                    ));
                }
                unset($bin);
                $validatedImages[] = [
                    'menu_item_id' => $menuItemId,
                    'mime_type' => $mimeType,
                    'archive_path' => $archivePath,
                    'expected_bytes' => $binLen,
                ];
                $coveredImageIds[$menuItemId] = true;
            }
        }

        // Check that no executable SQL statement exceeds max_allowed_packet.
        $filteredStatements = [];
        foreach ($statements as $sql) {
            if ($coveredImageIds) {
                $coveredId = snc_backup_extract_covered_image_insert_id($sql);
                if ($coveredId !== null && isset($coveredImageIds[$coveredId])) {
                    // Restored below from raw binary file in images/menu_items/ to avoid doubled hex SQL packets.
                    continue;
                }
            }
            if (strlen($sql) > $maxSafePacketBytes) {
                throw new RuntimeException(sprintf(
                    'A SQL statement in database.sql (%s KB) exceeds MySQL max_allowed_packet (%s KB). Increase max_allowed_packet (e.g. 64M) under [mysqld] in my.ini, restart MySQL, and try restoring again.',
                    number_format(strlen($sql) / 1024, 1),
                    number_format($maxPacket / 1024, 1)
                ));
            }
            $filteredStatements[] = $sql;
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($filteredStatements as $sql) {
                $pdo->exec($sql);
            }
        } finally {
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            } catch (Throwable $ignore) {
                // Keep the original restore exception visible if the connection was dropped.
            }
        }

        // Explicitly restore and verify every retained menu image from images/menu_items/
        // using chunked binary appends so restores stay safely under low max_allowed_packet limits.
        $restoredImages = 0;
        if ($validatedImages) {
            $imgStmt = $pdo->prepare(
                'INSERT INTO menu_item_images (menu_item_id, mime_type, image_data)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE mime_type = VALUES(mime_type), image_data = VALUES(image_data)'
            );
            $appendStmt = $pdo->prepare(
                'UPDATE menu_item_images SET image_data = CONCAT(image_data, ?) WHERE menu_item_id = ?'
            );
            $lenStmt = $pdo->prepare('SELECT LENGTH(image_data) FROM menu_item_images WHERE menu_item_id = ?');

            foreach ($validatedImages as $item) {
                $bin = $zip->getFromName($item['archive_path']);
                if (!is_string($bin)) {
                    throw new RuntimeException('Backup is missing retained image file: ' . $item['archive_path']);
                }
                $binLen = strlen($bin);
                if ($binLen <= $chunkSize) {
                    $imgStmt->execute([$item['menu_item_id'], $item['mime_type'], $bin]);
                } else {
                    $imgStmt->execute([$item['menu_item_id'], $item['mime_type'], substr($bin, 0, $chunkSize)]);
                    for ($offset = $chunkSize; $offset < $binLen; $offset += $chunkSize) {
                        $appendStmt->execute([substr($bin, $offset, $chunkSize), $item['menu_item_id']]);
                    }
                    $lenStmt->execute([$item['menu_item_id']]);
                    $storedLen = (int) $lenStmt->fetchColumn();
                    if ($storedLen !== $binLen) {
                        throw new RuntimeException(sprintf(
                            'Image restore size mismatch for %s (expected %d bytes, got %d bytes). Check MySQL max_allowed_packet.',
                            $item['archive_path'],
                            $binLen,
                            $storedLen
                        ));
                    }
                }
                $restoredImages++;
            }
        }

        // Restore static brand images safely into assets/images/
        $restoredStatic = 0;
        $assetsRoot = dirname(__DIR__) . '/assets/images';
        $allowedExt = ['svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico'];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if (!is_string($entryName) || !str_starts_with($entryName, 'assets/images/') || str_ends_with($entryName, '/')) {
                continue;
            }
            $rel = substr($entryName, strlen('assets/images/'));
            if ($rel === '' || str_contains($rel, '..') || str_starts_with($rel, '/')) {
                continue;
            }
            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }
            $content = $zip->getFromIndex($i);
            if (!is_string($content)) {
                continue;
            }
            $target = $assetsRoot . '/' . $rel;
            $targetDir = dirname($target);
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            file_put_contents($target, $content);
            $restoredStatic++;
        }

        return [
            'tables_restored' => is_array($manifest['tables'] ?? null) ? count($manifest['tables']) : 0,
            'images_restored' => $restoredImages,
            'static_images_restored' => $restoredStatic,
            'backup_created_at' => (string) ($manifest['created_at'] ?? ''),
        ];
    } finally {
        $zip->close();
    }
}
