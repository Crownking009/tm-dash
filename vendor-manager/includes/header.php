<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
requireVendorManagerLogin();
$db = getDB();
$vmId = $_SESSION['vm_id'];
$vmName = $_SESSION['vm_name'];
$currentPage = basename($_SERVER['PHP_SELF'],'.php');
$pageTitle = $pageTitle ?? 'Vendor Manager Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — TM-Dash</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <script>window.SITE_URL='<?= SITE_URL ?>';window.CSRF_TOKEN='<?= csrfToken() ?>';</script>
</head>
<body>
<div class="dash-layout">
  <aside class="dash-sidebar">
    <div class="sidebar-logo">
      <a href="<?= SITE_URL ?>/vendor-manager/dashboard.php">🍛 TM<span style="color:var(--orange)">-Dash</span></a>
      <div style="font-size:11px;color:rgba(255,255,255,.4);margin-top:4px">Vendor Manager</div>
    </div>
    <nav>
      <a href="<?= SITE_URL ?>/vendor-manager/dashboard.php" class="<?= $currentPage==='dashboard'?'active':'' ?>"><span class="icon">📊</span> Dashboard</a>
      <a href="<?= SITE_URL ?>/vendor-manager/vendors.php" class="<?= $currentPage==='vendors'?'active':'' ?>"><span class="icon">🏪</span> My Vendors</a>
      <a href="<?= SITE_URL ?>/vendor-manager/onboarding.php" class="<?= $currentPage==='onboarding'?'active':'' ?>"><span class="icon">📋</span> Onboarding</a>
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-user">
        <div style="width:36px;height:36px;border-radius:50%;background:var(--orange);display:flex;align-items:center;justify-content:center;font-weight:800;flex-shrink:0"><?= strtoupper(substr($vmName,0,1)) ?></div>
        <div style="min-width:0"><strong><?= htmlspecialchars(mb_strimwidth($vmName,0,18,'…')) ?></strong><span style="font-size:11px;display:block;opacity:.5">Vendor Manager</span></div>
      </div>
      <a href="<?= SITE_URL ?>/vendor-manager/logout.php" style="display:block;text-align:center;margin-top:12px;font-size:12px;color:rgba(255,255,255,.4);text-decoration:none">Sign Out</a>
    </div>
  </aside>
  <div class="dash-main">
    <div class="dash-topbar">
      <h1><?= htmlspecialchars($pageTitle) ?></h1>
      <a href="<?= SITE_URL ?>/" style="font-size:13px;color:var(--gray-500)" target="_blank">View Site ↗</a>
    </div>
    <div class="dash-content">
