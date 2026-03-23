<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
requireVendorLogin();
$vendor = getCurrentVendor();
$unreadCount = getUnreadCount('vendor', $vendor['id']);
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$pageTitle = $pageTitle ?? 'Vendor Dashboard — TM-Dash';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <script>window.SITE_URL='<?= SITE_URL ?>';window.CSRF_TOKEN='<?= csrfToken() ?>';window.PAYSTACK_PUBLIC_KEY='<?= PAYSTACK_PUBLIC_KEY ?>';</script>
</head>
<body>
<div class="dash-layout" id="dash-layout">

  <!-- SIDEBAR -->
  <aside class="dash-sidebar" id="dash-sidebar">
    <div class="sidebar-logo">
      <a href="<?= SITE_URL ?>/vendor/dashboard.php">🍛 TM<span style="color:var(--orange)">-Dash</span></a>
      <div style="font-size:11px;color:rgba(255,255,255,.4);margin-top:4px">Vendor Portal</div>
    </div>
    <nav>
      <a href="<?= SITE_URL ?>/vendor/dashboard.php" class="<?= $currentPage==='dashboard'?'active':'' ?>">
        <span class="icon">📊</span> Dashboard
      </a>
      <a href="<?= SITE_URL ?>/vendor/orders.php" class="<?= $currentPage==='orders'?'active':'' ?>" id="nav-orders">
        <span class="icon">🧾</span> Orders
        <span id="new-order-badge" style="display:none;margin-left:auto;background:var(--orange);color:var(--white);border-radius:100px;padding:1px 8px;font-size:11px;font-weight:800">New!</span>
      </a>
      <a href="<?= SITE_URL ?>/vendor/menu.php" class="<?= $currentPage==='menu'?'active':'' ?>">
        <span class="icon">🍽️</span> Menu Manager
      </a>
      <a href="<?= SITE_URL ?>/vendor/earnings.php" class="<?= $currentPage==='earnings'?'active':'' ?>">
        <span class="icon">💰</span> Earnings
      </a>
      <a href="<?= SITE_URL ?>/vendor/withdrawal.php" class="<?= $currentPage==='withdrawal'?'active':'' ?>">
        <span class="icon">🏦</span> Withdrawals
      </a>
      <a href="<?= SITE_URL ?>/vendor/profile.php" class="<?= $currentPage==='profile'?'active':'' ?>">
        <span class="icon">⚙️</span> Profile & Settings
      </a>
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-user">
        <div style="width:36px;height:36px;border-radius:50%;background:var(--orange);display:flex;align-items:center;justify-content:center;font-weight:800;flex-shrink:0"><?= strtoupper(substr($vendor['name'],0,1)) ?></div>
        <div style="min-width:0">
          <strong><?= htmlspecialchars(mb_strimwidth($vendor['name'],0,20,'…')) ?></strong>
          <span style="font-size:11px;display:block">Restaurant</span>
        </div>
      </div>
      <a href="<?= SITE_URL ?>/vendor/logout.php" style="display:block;text-align:center;margin-top:12px;font-size:12px;color:rgba(255,255,255,.4);text-decoration:none">Sign Out</a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="dash-main">
    <div class="dash-topbar">
      <div style="display:flex;align-items:center;gap:12px">
        <button onclick="document.getElementById('dash-layout').classList.toggle('sidebar-open')" style="background:none;border:none;cursor:pointer;font-size:20px;display:none" id="sidebar-toggle">☰</button>
        <h1 id="page-title"><?= $pageTitle ?? 'Dashboard' ?></h1>
      </div>
      <div style="display:flex;align-items:center;gap:12px">
        <!-- Notifications -->
        <div style="position:relative">
          <button onclick="toggleNotifications()" style="background:none;border:none;cursor:pointer;font-size:20px;position:relative" id="notif-btn">
            🔔
            <?php if ($unreadCount > 0): ?>
            <span style="position:absolute;top:-2px;right:-2px;width:16px;height:16px;background:var(--orange);color:var(--white);border-radius:50%;font-size:10px;font-weight:800;display:flex;align-items:center;justify-content:center"><?= $unreadCount ?></span>
            <?php endif; ?>
          </button>
          <div id="notif-dropdown" style="display:none;position:absolute;top:calc(100%+8px);right:0;width:320px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow-lg);z-index:300;overflow:hidden">
            <div style="padding:14px 16px;border-bottom:1px solid var(--gray-100);font-weight:700;font-size:14px">Notifications</div>
            <div id="notif-list" style="max-height:300px;overflow-y:auto">
              <?php
                $notifs = getUnreadNotifications('vendor', $vendor['id']);
                if (empty($notifs)):
              ?><div style="padding:24px;text-align:center;color:var(--gray-500);font-size:13px">No new notifications</div><?php
                else: foreach ($notifs as $n): ?>
                <div style="padding:12px 16px;border-bottom:1px solid var(--gray-100)">
                  <div style="font-size:13px;font-weight:600"><?= htmlspecialchars($n['title']) ?></div>
                  <div style="font-size:12px;color:var(--gray-500)"><?= htmlspecialchars($n['message']) ?></div>
                  <div style="font-size:11px;color:var(--gray-500);margin-top:2px"><?= timeAgo($n['created_at']) ?></div>
                </div>
                <?php endforeach; endif; ?>
            </div>
          </div>
        </div>
        <a href="<?= SITE_URL ?>/" style="font-size:13px;color:var(--gray-500)" target="_blank">View Site ↗</a>
      </div>
    </div>

    <div class="dash-content">
<?php
// Mark notifications read on each load
markNotificationsRead('vendor', $vendor['id']);
?>
