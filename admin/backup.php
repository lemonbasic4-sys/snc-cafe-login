<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cashier-view.php';
require_once __DIR__ . '/../includes/backup.php';

$user = snc_require_auth(['admin']);
$csrfToken = snc_csrf_token();
header('Cache-Control: no-store');

function snc_backup_format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / 1048576, 2) . ' MB';
}

if (isset($_GET['download']) && is_string($_GET['download'])) {
    try {
        $filename = snc_backup_sanitize_filename($_GET['download']);
        $path = snc_backup_ensure_dir() . '/' . $filename;
        if (!is_file($path)) {
            http_response_code(404);
            exit('Backup file not found.');
        }
        session_write_close();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        exit('Invalid backup filename.');
    }
}

$error = '';
$flash = snc_pop_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!snc_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            throw new RuntimeException('Session expired. Refresh before running backup or restore.', 403);
        }

        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $pdo = snc_get_db();

        if ($action === 'create') {
            $created = snc_backup_create($pdo);
            if (($_POST['download_now'] ?? '') === '1') {
                session_write_close();
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $created['filename'] . '"');
                header('Content-Length: ' . (string) $created['size_bytes']);
                header('X-Content-Type-Options: nosniff');
                readfile($created['path']);
                exit;
            }
            snc_set_flash(
                'success',
                sprintf(
                    'Backup created (%s): %d tables and %d menu images retained.',
                    $created['filename'],
                    $created['table_count'],
                    $created['image_count']
                ),
                'System Backup'
            );
            header('Location: backup.php', true, 303);
            exit;
        } elseif ($action === 'delete') {
            $filename = snc_backup_sanitize_filename((string) ($_POST['filename'] ?? ''));
            $path = snc_backup_ensure_dir() . '/' . $filename;
            if (!is_file($path)) {
                throw new InvalidArgumentException('Backup file not found.');
            }
            if (!unlink($path)) {
                throw new RuntimeException('Could not delete backup file.');
            }
            snc_set_flash('success', 'Deleted backup ' . $filename . '.', 'System Backup');
            header('Location: backup.php', true, 303);
            exit;
        } elseif ($action === 'restore_saved') {
            $filename = snc_backup_sanitize_filename((string) ($_POST['filename'] ?? ''));
            $path = snc_backup_ensure_dir() . '/' . $filename;
            $result = snc_backup_restore($pdo, $path);
            snc_set_flash(
                'success',
                sprintf(
                    'System restored from %s (%d tables, %d menu images verified).',
                    $filename,
                    $result['tables_restored'],
                    $result['images_restored']
                ),
                'System Restore'
            );
            header('Location: backup.php', true, 303);
            exit;
        } elseif ($action === 'restore_upload') {
            $upload = $_FILES['backup_zip'] ?? null;
            if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Please choose a valid .zip backup file to upload.');
            }
            $origName = (string) ($upload['name'] ?? '');
            if (strtolower(pathinfo($origName, PATHINFO_EXTENSION)) !== 'zip') {
                throw new InvalidArgumentException('Only .zip backup archives created by SNC Backup are supported.');
            }
            $tmpPath = (string) ($upload['tmp_name'] ?? '');
            $result = snc_backup_restore($pdo, $tmpPath);
            snc_set_flash(
                'success',
                sprintf(
                    'System restored from uploaded archive (%d tables, %d menu images verified).',
                    $result['tables_restored'],
                    $result['images_restored']
                ),
                'System Restore'
            );
            header('Location: backup.php', true, 303);
            exit;
        } else {
            throw new InvalidArgumentException('Unsupported backup action.');
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        $error = $e->getMessage();
    } catch (Throwable $e) {
        http_response_code($e->getCode() === 403 ? 403 : 500);
        $error = $e->getMessage();
    }
}

$status = null;
$backups = [];
try {
    try {
        $status = snc_backup_status(snc_get_db());
    } catch (Throwable $e) {
        $status = snc_backup_status(snc_get_db(true));
    }
    $backups = snc_backup_list_files();
} catch (Throwable $e) {
    $error = $error !== '' ? $error : 'Could not inspect system backup status.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>System Backup &amp; Restore | SNC 2018 Café &amp; Resto</title>
  <link rel="icon" type="image/svg+xml" href="../assets/images/snc-dreamcatcher-emblem.svg">
  <link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0">
  <link rel="stylesheet" href="../assets/css/snc-navigation.css?v=1.4">
  <link rel="stylesheet" href="../assets/css/snc-dashboard.css?v=1.16">
  <link rel="stylesheet" href="../assets/css/snc-menu.css?v=2.7">
  <link rel="stylesheet" href="../assets/css/snc-notifications.css?v=1.0">
  <script src="../assets/js/snc-navigation.js?v=1.0" defer></script>
  <script src="../assets/js/snc-notifications.js?v=1.0" defer></script>
  <style>
    .snc-backup-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 22px; }
    .snc-backup-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-top: 12px; }
    .snc-backup-stat { padding: 12px 14px; border-radius: var(--snc-radius-md); background: var(--snc-color-surface-alt, #f8f3ed); border: 1px solid #e6dacb; }
    .snc-backup-stat strong { display: block; font-size: 20px; color: var(--snc-text-primary); margin-top: 4px; }
    .snc-backup-stat span { font-size: 12px; color: var(--snc-text-secondary); }
    .snc-backup-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
    .snc-backup-table-wrap { overflow-x: auto; }
    .snc-backup-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .snc-backup-table th, .snc-backup-table td { padding: 10px 12px; border-bottom: 1px solid #e6dacb; text-align: left; vertical-align: middle; }
    .snc-backup-table th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--snc-text-secondary); }
    .snc-backup-row-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .snc-backup-file-input { width: 100%; padding: 10px 12px; border: 1px dashed #cdb9a3; border-radius: var(--snc-radius-md); background: var(--snc-color-surface); margin-top: 8px; }
  </style>
</head>
<body<?= $flash ? ' data-snc-flash="' . snc_cashier_escape(json_encode($flash)) . '"' : '' ?>>
<div class="snc-shell" id="snc-shell">
  <?php $adminPage = 'backup'; require __DIR__ . '/../includes/admin-shell.php'; ?>
  <main class="snc-dashboard snc-owner-overview">
    <section class="snc-dashboard__header">
      <div>
        <h1 class="snc-dashboard__title">System Backup &amp; Restore</h1>
        <p class="snc-dashboard__subtitle">Full database &amp; menu image archive for device migration and safe recovery.</p>
      </div>
      <div class="snc-menu-actions">
        <a class="snc-menu-button" href="settings.php">System Settings</a>
      </div>
    </section>

    <?php if ($error): ?>
      <p class="snc-menu-error" role="alert"><?= snc_cashier_escape($error) ?></p>
    <?php endif; ?>

    <?php if ($status): ?>
    <div class="snc-backup-grid">
      <section class="snc-card">
        <h2 class="snc-card__title">Current System Snapshot</h2>
        <p class="snc-menu-hint">Every backup archive packages all database tables, hex-safe BLOBs, and individual copies of every menu item image in <code>images/menu_items/</code> plus brand assets.</p>
        <div class="snc-backup-stats">
          <div class="snc-backup-stat">
            <span>Database Tables</span>
            <strong><?= (int) $status['table_count'] ?></strong>
          </div>
          <div class="snc-backup-stat">
            <span>Menu Items</span>
            <strong><?= (int) $status['menu_item_count'] ?></strong>
          </div>
          <div class="snc-backup-stat">
            <span>Retained Menu Images</span>
            <strong><?= (int) $status['image_count'] ?> (<?= snc_cashier_escape(snc_backup_format_bytes((int) $status['image_bytes'])) ?>)</strong>
          </div>
          <div class="snc-backup-stat">
            <span>Static Brand Images</span>
            <strong><?= (int) $status['static_image_count'] ?></strong>
          </div>
        </div>
        <div class="snc-backup-actions">
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= snc_cashier_escape($csrfToken) ?>">
            <input type="hidden" name="action" value="create">
            <button class="snc-menu-button snc-menu-button--primary" type="submit">Save Backup on Server</button>
          </form>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= snc_cashier_escape($csrfToken) ?>">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="download_now" value="1">
            <button class="snc-menu-button" type="submit">Create &amp; Download .ZIP</button>
          </form>
        </div>
      </section>

      <section class="snc-card">
        <h2 class="snc-card__title">Restore / Device Migration</h2>
        <p class="snc-menu-hint">Moving to a new device? Upload a <code>.zip</code> archive created by SNC Backup. All database records and retained menu images will be restored and SHA-256 verified.</p>
        <form method="post" enctype="multipart/form-data" onsubmit="return confirm('Restoring will replace all current database records and menu images with the backup archive. Continue?');">
          <input type="hidden" name="csrf_token" value="<?= snc_cashier_escape($csrfToken) ?>">
          <input type="hidden" name="action" value="restore_upload">
          <label>
            Backup archive (.zip)
            <input class="snc-backup-file-input" type="file" name="backup_zip" accept=".zip,application/zip" required>
          </label>
          <div class="snc-backup-actions">
            <button class="snc-menu-button snc-menu-button--primary" type="submit">Upload &amp; Restore System</button>
          </div>
        </form>
      </section>
    </div>

    <section class="snc-card">
      <h2 class="snc-card__title">Saved Backups on Server (<?= count($backups) ?>)</h2>
      <?php if (!$backups): ?>
        <p class="snc-menu-hint">No backup archives saved yet. Click <strong>Save Backup on Server</strong> above to create one.</p>
      <?php else: ?>
        <div class="snc-backup-table-wrap">
          <table class="snc-backup-table">
            <thead>
              <tr>
                <th>Archive File</th>
                <th>Size</th>
                <th>Tables</th>
                <th>Retained Images</th>
                <th>Modified</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($backups as $b): ?>
              <tr>
                <td><code><?= snc_cashier_escape($b['filename']) ?></code></td>
                <td><?= snc_cashier_escape(snc_backup_format_bytes((int) $b['size_bytes'])) ?></td>
                <td><?= $b['table_count'] !== null ? (int) $b['table_count'] : '—' ?></td>
                <td><?= $b['image_count'] !== null ? (int) $b['image_count'] : '—' ?></td>
                <td><?= snc_cashier_escape($b['modified_at']) ?></td>
                <td>
                  <div class="snc-backup-row-actions">
                    <a class="snc-menu-button" href="backup.php?download=<?= urlencode($b['filename']) ?>">Download</a>
                    <form method="post" onsubmit="return confirm('Restore the entire system from <?= snc_cashier_escape($b['filename']) ?>?');">
                      <input type="hidden" name="csrf_token" value="<?= snc_cashier_escape($csrfToken) ?>">
                      <input type="hidden" name="action" value="restore_saved">
                      <input type="hidden" name="filename" value="<?= snc_cashier_escape($b['filename']) ?>">
                      <button class="snc-menu-button" type="submit">Restore</button>
                    </form>
                    <form method="post" onsubmit="return confirm('Delete backup archive <?= snc_cashier_escape($b['filename']) ?>?');">
                      <input type="hidden" name="csrf_token" value="<?= snc_cashier_escape($csrfToken) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="filename" value="<?= snc_cashier_escape($b['filename']) ?>">
                      <button class="snc-menu-button" type="submit">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
