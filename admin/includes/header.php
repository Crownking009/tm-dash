<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
requireAdminLogin();
$adminUser = getCurrentAdmin();
$unreadCount = getUnreadCount('admin', $adminUser['id']);
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$pageTitle = $pageTitle ?? 'Admin Dashboard — TM-Dash';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <script>window.SITE_URL='<?= SITE_URL ?>';window.CSRF_TOKEN='<?= csrfToken() ?>';</script>
</head>
<body>
<div class="dash-layout" id="dash-layout">
  <aside class="dash-sidebar" id="dash-sidebar">
    <div class="sidebar-logo">
      <a href="<?= SITE_URL ?>/admin/dashboard.php">🍛 TM<span style="color:var(--orange)">-Dash</span></a>
      <div style="font-size:11px;color:rgba(255,255,255,.4);margin-top:4px">Admin Panel</div>
    </div>
    <nav>
      <div class="nav-group">Overview</div>
      <a href="<?= SITE_URL ?>/admin/dashboard.php" class="<?= $currentPage==='dashboard'?'active':'' ?>"><span class="icon">📊</span> Dashboard</a>
      <div class="nav-group">Management</div>
      <a href="<?= SITE_URL ?>/admin/vendors.php" class="<?= $currentPage==='vendors'?'active':'' ?>"><span class="icon">🏪</span> Vendors
        <?php $pendV = getDB()->query("SELECT COUNT(*) FROM vendors WHERE status='pending'")->fetch_row()[0]; if ($pendV > 0): ?><span style="margin-left:auto;background:var(--orange);color:var(--white);border-radius:100px;padding:1px 8px;font-size:11px"><?= $pendV ?></span><?php endif; ?>
      </a>
      <a href="<?= SITE_URL ?>/admin/customers.php" class="<?= $currentPage==='customers'?'active':'' ?>"><span class="icon">👥</span> Customers</a>
      <a href="<?= SITE_URL ?>/admin/orders.php" class="<?= $currentPage==='orders'?'active':'' ?>"><span class="icon">🧾</span> Orders</a>
      <div class="nav-group">Finance</div>
      <a href="<?= SITE_URL ?>/admin/payouts.php" class="<?= $currentPage==='payouts'?'active':'' ?>"><span class="icon">💰</span> Payouts
        <?php $pendW = getDB()->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetch_row()[0]; if ($pendW > 0): ?><span style="margin-left:auto;background:var(--red);color:var(--white);border-radius:100px;padding:1px 8px;font-size:11px"><?= $pendW ?></span><?php endif; ?>
      </a>
      <a href="<?= SITE_URL ?>/admin/revenue.php" class="<?= $currentPage==='revenue'?'active':'' ?>"><span class="icon">📈</span> Revenue</a>
      <div class="nav-group">Config</div>
      <a href="<?= SITE_URL ?>/admin/locations.php" class="<?= $currentPage==='locations'?'active':'' ?>"><span class="icon">📍</span> Locations</a>
      <a href="<?= SITE_URL ?>/admin/ads.php" class="<?= $currentPage==='ads'?'active':'' ?>"><span class="icon">📢</span> Ads & Featured</a>
      <a href="<?= SITE_URL ?>/admin/vendor-managers.php" class="<?= $currentPage==='vendor-managers'?'active':'' ?>"><span class="icon">👤</span> Vendor Managers</a>
      <a href="<?= SITE_URL ?>/admin/settings.php" class="<?= $currentPage==='settings'?'active':'' ?>"><span class="icon">⚙️</span> Settings</a>
      <div class="nav-group">Account</div>
      <a href="<?= SITE_URL ?>/admin/account.php" class="<?= $currentPage==='account'?'active':'' ?>"><span class="icon">👤</span> My Account</a>
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-user">
        <div style="width:36px;height:36px;border-radius:50%;background:var(--orange);display:flex;align-items:center;justify-content:center;font-weight:800;flex-shrink:0"><?= strtoupper(substr($adminUser['name'],0,1)) ?></div>
        <div style="min-width:0"><strong><?= htmlspecialchars(mb_strimwidth($adminUser['name'],0,18,'…')) ?></strong><span style="font-size:11px;display:block;opacity:.5"><?= ucfirst($adminUser['role']) ?></span></div>
      </div>
      <a href="<?= SITE_URL ?>/admin/logout.php" style="display:block;text-align:center;margin-top:12px;font-size:12px;color:rgba(255,255,255,.4);text-decoration:none">Sign Out</a>
    </div>
  </aside>
  <div class="dash-main">
    <div class="dash-topbar">
      <div style="display:flex;align-items:center;gap:12px">
        <button onclick="document.getElementById('dash-layout').classList.toggle('sidebar-open')" style="background:none;border:none;cursor:pointer;font-size:20px" id="sidebar-toggle">☰</button>
        <h1 id="page-title"><?= $pageTitle ?? 'Dashboard' ?></h1>
      </div>
      <div style="display:flex;align-items:center;gap:12px">
        <a href="<?= SITE_URL ?>/admin/account.php" style="font-size:13px;font-weight:600;color:var(--gray-700);text-decoration:none;display:flex;align-items:center;gap:6px;padding:6px 12px;border-radius:var(--radius-sm);border:2px solid var(--gray-100);transition:var(--transition)" onmouseover="this.style.borderColor='var(--orange)'" onmouseout="this.style.borderColor='var(--gray-100)'">
          <span style="width:26px;height:26px;border-radius:50%;background:var(--orange);color:var(--white);display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:12px"><?= strtoupper(substr($adminUser['name'],0,1)) ?></span>
          <?= htmlspecialchars(explode(' ',$adminUser['name'])[0]) ?>
        </a>
        <a href="<?= SITE_URL ?>/" style="font-size:13px;color:var(--gray-500)" target="_blank">View Site ↗</a>
      </div>
    </div>
    <div class="dash-content">
<?php markNotificationsRead('admin', 1); ?>
