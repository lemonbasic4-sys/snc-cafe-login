<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = snc_require_auth(['kitchen']);
$csrfToken = snc_csrf_token();
$flash = snc_pop_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kitchen Orders | SNC 2018 Café &amp; Resto</title>
  <link rel="icon" type="image/svg+xml" href="../assets/images/snc-dreamcatcher-emblem.svg">
  <link rel="stylesheet" href="../assets/css/snc-tokens.css?v=1.0">
  <link rel="stylesheet" href="../assets/css/snc-kitchen.css?v=<?= filemtime(__DIR__ . '/../assets/css/snc-kitchen.css') ?>">
  <link rel="stylesheet" href="../assets/css/snc-notifications.css?v=1.0">
  <script src="../assets/js/snc-notifications.js?v=1.0" defer></script>
  <script src="../assets/js/snc-kitchen-availability.js?v=<?= filemtime(__DIR__ . '/../assets/js/snc-kitchen-availability.js') ?>" defer></script>
  <script src="../assets/js/snc-kitchen.js?v=2.16" defer></script>
  <link rel="stylesheet" href="../assets/css/snc-staff-workspace.css?v=1.1">
</head>
<body class="snc-staff-surface"<?= $flash ? ' data-snc-flash="' . htmlspecialchars((string) json_encode($flash), ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
  <header class="snc-kitchen-bar">
    <div class="snc-kitchen-bar__brand">
      <img class="snc-kitchen-bar__emblem" src="../assets/images/snc-dreamcatcher-emblem.svg" alt="">
      <div>
        <p class="snc-kitchen-bar__title">SNC 2018 · Kitchen Orders</p>
        <p class="snc-kitchen-bar__sub">CAFÉ &amp; RESTO</p>
      </div>
    </div>
    <div class="snc-kitchen-bar__actions">
      <span class="snc-kitchen-bar__user"><?= htmlspecialchars((string) $user['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
      <form action="../logout.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <button class="snc-kitchen-logout" type="submit">Sign Out</button>
      </form>
    </div>
  </header>

  <main class="snc-kitchen-main">
    <input type="hidden" id="snc-kitchen-csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <div class="snc-kitchen-toolbar">
      <div class="snc-kitchen-tabs" role="group" aria-label="Filter kitchen tickets">
        <button class="snc-kitchen-tab is-active" type="button" data-status="all" aria-pressed="true">All Active <span class="snc-kitchen-count">(—)</span></button>
        <button class="snc-kitchen-tab" type="button" data-status="pending" aria-pressed="false">Pending <span class="snc-kitchen-count">(—)</span></button>
        <button class="snc-kitchen-tab" type="button" data-status="preparing" aria-pressed="false">Preparing <span class="snc-kitchen-count">(—)</span></button>
        <button class="snc-kitchen-tab" type="button" data-status="ready" aria-pressed="false">Ready <span class="snc-kitchen-count">(—)</span></button>
      </div>
      <div class="snc-kitchen-updates">
        <span class="snc-kitchen-update-status" id="snc-kitchen-update-status" role="status" title="Auto-refresh every 10 seconds">Loading queue…</span>
        <a class="snc-history-link" href="history.php" target="_blank" rel="noopener">Serving history &#8599;</a>
        <button class="snc-kitchen-refresh" id="snc-availability-open" type="button" aria-haspopup="dialog" aria-controls="snc-availability-dialog">Item availability</button>
        <button class="snc-kitchen-refresh" id="snc-kitchen-fullscreen" type="button" aria-pressed="false" hidden>Full screen</button>
        <button class="snc-kitchen-refresh" type="button" popovertarget="snc-kitchen-settings" aria-controls="snc-kitchen-settings">⚙ Settings</button>
      </div>
    </div>

    <div class="snc-kitchen-settings" id="snc-kitchen-settings" popover="auto" aria-labelledby="snc-kitchen-settings-title">
      <div class="snc-kitchen-settings__head"><h2 id="snc-kitchen-settings-title">Kitchen Settings</h2><button type="button" class="snc-kitchen-refresh" popovertarget="snc-kitchen-settings" popovertargetaction="hide">Close</button></div>
      <div class="snc-kitchen-alerts" aria-label="Kitchen alert controls">
      <div class="snc-kitchen-settings__sound"><span>Sound alerts</span><button type="button" class="snc-kitchen-refresh" id="snc-kitchen-sound" aria-pressed="false">Enable sound</button></div>
      <label class="snc-kitchen-volume" for="snc-kitchen-volume">Volume
        <input id="snc-kitchen-volume" type="range" min="0" max="100" step="5" value="70" aria-valuetext="70%">
        <output id="snc-kitchen-volume-value" for="snc-kitchen-volume">70%</output>
      </label>
      <label for="snc-kitchen-overdue">Mark overdue after:
        <select id="snc-kitchen-overdue" aria-describedby="snc-kitchen-overdue-hint">
          <option value="10">10 minutes</option>
          <option value="15" selected>15 minutes</option>
          <option value="20">20 minutes</option>
          <option value="30">30 minutes</option>
          <option value="45">45 minutes</option>
          <option value="60">60 minutes</option>
        </select>
      </label>
      <span class="snc-kitchen-alert-hint" id="snc-kitchen-overdue-hint">Based on total waiting time. Applies to Pending and Preparing orders.</span>
      <span class="snc-kitchen-alert-status" id="snc-kitchen-alert-status" role="status"></span>
    </div>

      <div class="snc-kitchen-settings__footer"><span class="snc-kitchen-alert-hint">Auto-refresh every 10s</span><button class="snc-kitchen-refresh" id="snc-kitchen-refresh" type="button">Refresh now</button></div>
    </div>

    <section class="snc-ticket-grid" id="snc-ticket-grid" aria-label="Active kitchen tickets">
      <div class="snc-kitchen-empty">Loading kitchen tickets...</div>
    </section>
  </main>
  <dialog class="snc-availability-dialog" id="snc-availability-dialog" aria-labelledby="snc-availability-title" aria-describedby="snc-availability-description">
    <div class="snc-availability-head"><div><h2 id="snc-availability-title"><span class="snc-staff-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 9 5v8l-9 5-9-5V8l9-5ZM3 8l9 5 9-5m-9 5v8"/></svg></span>Item availability</h2><p id="snc-availability-description">Unavailable items stay paused until you turn them back on. Stock is managed separately.</p></div><button class="snc-kitchen-refresh" id="snc-availability-close" type="button">Close</button></div>
    <div class="snc-availability-filters">
      <input id="snc-availability-search" type="search" placeholder="Search products or categories…" aria-label="Search products or categories">
      <select id="snc-availability-filter" aria-label="Filter availability"><option value="all">All products</option><option value="available">Available</option><option value="unavailable">Unavailable</option></select>
      <button id="snc-availability-refresh" class="snc-kitchen-refresh" type="button">Refresh</button>
    </div>
    <p id="snc-availability-message" class="snc-availability-message" role="status">Loading availability…</p>
    <div id="snc-availability-list" class="snc-availability-list" role="region" aria-label="Product availability table" tabindex="0"></div>
    <nav class="snc-availability-pages" aria-label="Availability pages"><button id="snc-availability-previous" class="snc-kitchen-refresh" type="button" hidden>Previous</button><span id="snc-availability-page"></span><button id="snc-availability-next" class="snc-kitchen-refresh" type="button" hidden>Next</button></nav>
  </dialog>
</body>
</html>
