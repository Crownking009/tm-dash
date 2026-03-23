<?php
$pageTitle = 'Dashboard — Vendor Portal';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorLogin();
$vendor = getCurrentVendor();
$db = getDB();
$stats = getVendorStats($vendor['id']);
$isOpen = isVendorOpen($vendor);

// Today's orders
$todayOrders = $db->prepare("SELECT COUNT(*) FROM orders WHERE vendor_id=? AND DATE(created_at)=CURDATE()");
$todayOrders->bind_param('i',$vendor['id']); $todayOrders->execute();
$todayOrdersCount = $todayOrders->get_result()->fetch_row()[0];

// Today revenue
$todayRev = $db->prepare("SELECT COALESCE(SUM(vendor_amount),0) FROM orders WHERE vendor_id=? AND DATE(created_at)=CURDATE() AND payment_status='paid'");
$todayRev->bind_param('i',$vendor['id']); $todayRev->execute();
$todayRevAmount = $todayRev->get_result()->fetch_row()[0];

// Pending orders
$pendingStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE vendor_id=? AND order_status IN ('pending','confirmed','preparing')");
$pendingStmt->bind_param('i',$vendor['id']); $pendingStmt->execute();
$pendingCount = $pendingStmt->get_result()->fetch_row()[0];

// Recent orders
$recentStmt = $db->prepare("SELECT o.*, c.name as customer_name FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.vendor_id=? ORDER BY o.created_at DESC LIMIT 5");
$recentStmt->bind_param('i',$vendor['id']); $recentStmt->execute();
$recentOrders = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<!-- VENDOR STATUS BANNER -->
<?php if ($vendor['status'] === 'pending'): ?>
<div class="flash flash-warning" style="margin-bottom:24px">⏳ Your restaurant is pending approval. Our team will review and activate it shortly.</div>
<?php elseif ($vendor['status'] === 'suspended'): ?>
<div class="flash flash-error" style="margin-bottom:24px">🚫 Your account is suspended. Please contact support at <?= getSetting('site_email') ?>.</div>
<?php endif; ?>

<!-- STATS GRID -->
<div class="grid-4" style="margin-bottom:32px">
  <div class="stat-card">
    <div class="stat-icon orange">💰</div>
    <div><div class="stat-value"><?= formatMoney($vendor['wallet_balance']) ?></div><div class="stat-label">Wallet Balance</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">📦</div>
    <div><div class="stat-value"><?= number_format($todayOrdersCount) ?></div><div class="stat-label">Today's Orders</div><div class="stat-change up">+<?= formatMoney($todayRevAmount) ?> today</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">⏳</div>
    <div><div class="stat-value"><?= $pendingCount ?></div><div class="stat-label">Active Orders</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange">⭐</div>
    <div><div class="stat-value"><?= number_format($vendor['rating'],1) ?></div><div class="stat-label">Rating (<?= $vendor['total_reviews'] ?> reviews)</div></div>
  </div>
</div>

<div class="grid-2">
  <!-- RECENT ORDERS -->
  <div>
    <div class="flex-between mb-2">
      <h3>Recent Orders</h3>
      <a href="<?= SITE_URL ?>/vendor/orders.php" class="btn btn-sm btn-secondary">View All</a>
    </div>
    <?php if (empty($recentOrders)): ?>
      <div class="empty-state"><div class="icon">🧾</div><p>No orders yet</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Order</th><th>Customer</th><th>Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td><strong>#<?= $o['order_number'] ?></strong><br><span class="text-gray text-xs"><?= timeAgo($o['created_at']) ?></span></td>
          <td><?= htmlspecialchars($o['customer_name']) ?></td>
          <td><?= formatMoney($o['total_amount']) ?></td>
          <td><span class="badge status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
          <td><a href="<?= SITE_URL ?>/vendor/orders.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-secondary">Manage</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- QUICK ACTIONS -->
  <div>
    <h3 class="mb-2">Quick Actions</h3>
    <div class="quick-actions">
      <a href="<?= SITE_URL ?>/vendor/orders.php" class="qa-card <?= $pendingCount > 0 ? 'qa-orange' : '' ?>">
        <span class="qa-icon">🧾</span>
        <div><strong>Manage Orders</strong><p><?= $pendingCount ?> active order<?= $pendingCount!=1?'s':'' ?></p></div>
        <?php if ($pendingCount > 0): ?><span class="qa-badge"><?= $pendingCount ?></span><?php endif; ?>
      </a>
      <a href="<?= SITE_URL ?>/vendor/menu.php" class="qa-card">
        <span class="qa-icon">🍽️</span>
        <div><strong>Menu Manager</strong><p>Add &amp; edit menu items</p></div>
      </a>
      <a href="<?= SITE_URL ?>/vendor/earnings.php" class="qa-card">
        <span class="qa-icon">💰</span>
        <div><strong>View Earnings</strong><p><?= formatMoney($vendor['total_earned']) ?> total earned</p></div>
      </a>
      <a href="<?= SITE_URL ?>/vendor/profile.php" class="qa-card">
        <span class="qa-icon">⚙️</span>
        <div><strong>Profile &amp; Settings</strong><p>Update restaurant info</p></div>
      </a>
      <a href="<?= SITE_URL ?>/vendor/withdrawal.php" class="qa-card">
        <span class="qa-icon">🏦</span>
        <div><strong>Request Payout</strong><p>Balance: <?= formatMoney($vendor['wallet_balance']) ?></p></div>
      </a>
    </div>

    <!-- Open/Closed Status -->
    <div class="open-status-card <?= $isOpen ? 'open' : 'closed' ?>" style="margin-top:20px">
      <div>
        <strong>Restaurant Status</strong>
        <p><?= $isOpen ? 'You are currently Open and accepting orders' : 'Currently Closed — outside opening hours' ?></p>
        <p class="text-small" style="opacity:.7">Hours: <?= date('g:i A',strtotime($vendor['opening_time'])) ?> – <?= date('g:i A',strtotime($vendor['closing_time'])) ?></p>
      </div>
      <span class="status-dot"><?= $isOpen ? '● Open' : '● Closed' ?></span>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<style>
.quick-actions{display:flex;flex-direction:column;gap:10px}
.qa-card{display:flex;align-items:center;gap:14px;background:var(--white);border-radius:var(--radius-sm);padding:14px 16px;text-decoration:none;color:var(--dark);box-shadow:var(--shadow);transition:var(--transition);border:2px solid transparent;position:relative}
.qa-card:hover{border-color:var(--orange);color:var(--dark)}
.qa-card.qa-orange{border-color:var(--orange);background:var(--orange-light)}
.qa-icon{font-size:24px;flex-shrink:0}
.qa-card p{font-size:12px;color:var(--gray-500);margin:0}
.qa-badge{position:absolute;top:8px;right:12px;background:var(--orange);color:var(--white);border-radius:100px;padding:1px 8px;font-size:11px;font-weight:800}
.open-status-card{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-radius:var(--radius-sm)}
.open-status-card.open{background:#DCFCE7;color:#166534}
.open-status-card.closed{background:#FEE2E2;color:#991B1B}
.open-status-card strong{display:block;margin-bottom:4px}
.open-status-card p{font-size:13px;margin:0}
.status-dot{font-weight:800;font-size:14px;flex-shrink:0}
</style>
