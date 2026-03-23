<?php
$pageTitle = 'Admin Dashboard — TM-Dash';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();
$stats = getAdminStats();

// Chart data - last 7 days
$dailyData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('D', strtotime("-$i days"));
    $stmt = $db->prepare("SELECT COALESCE(SUM(commission_amount),0) as rev, COUNT(*) as orders FROM orders WHERE DATE(created_at)=? AND payment_status='paid'");
    $stmt->bind_param('s',$date); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $dailyData[] = ['day'=>$label,'rev'=>(float)$row['rev'],'orders'=>(int)$row['orders']];
}

// Recent orders
$recentOrders = $db->query("SELECT o.*, c.name as customer_name, v.name as vendor_name FROM orders o JOIN customers c ON o.customer_id=c.id JOIN vendors v ON o.vendor_id=v.id ORDER BY o.created_at DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);

// Pending vendors
$pendingVendors = $db->query("SELECT * FROM vendors WHERE status='pending' ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>

<!-- STATS -->
<div class="grid-4 mb-4">
  <div class="stat-card"><div class="stat-icon orange">💰</div><div><div class="stat-value"><?= formatMoney($stats['total_revenue']) ?></div><div class="stat-label">Total Revenue</div><div class="stat-change up">↑ <?= formatMoney($stats['today_revenue']) ?> today</div></div></div>
  <div class="stat-card"><div class="stat-icon green">📦</div><div><div class="stat-value"><?= number_format($stats['total_orders']) ?></div><div class="stat-label">Total Orders</div><div class="stat-change up"><?= $stats['today_orders'] ?> today</div></div></div>
  <div class="stat-card"><div class="stat-icon blue">🏪</div><div><div class="stat-value"><?= number_format($stats['total_vendors']) ?></div><div class="stat-label">Active Vendors</div><?php if ($stats['pending_vendors'] > 0): ?><div class="stat-change"><a href="<?= SITE_URL ?>/admin/vendors.php?filter=pending" style="color:var(--orange)"><?= $stats['pending_vendors'] ?> pending</a></div><?php endif; ?></div></div>
  <div class="stat-card"><div class="stat-icon green">👥</div><div><div class="stat-value"><?= number_format($stats['total_customers']) ?></div><div class="stat-label">Customers</div><?php if ($stats['pending_withdrawals'] > 0): ?><div class="stat-change"><a href="<?= SITE_URL ?>/admin/payouts.php" style="color:var(--red)"><?= $stats['pending_withdrawals'] ?> payout<?= $stats['pending_withdrawals']!=1?'s':'' ?> pending</a></div><?php endif; ?></div></div>
</div>

<div class="grid-2 mb-4">
  <!-- REVENUE CHART -->
  <div class="card">
    <div class="card-header flex-between">
      <h3>Revenue (Last 7 Days)</h3>
      <a href="<?= SITE_URL ?>/admin/revenue.php" class="btn btn-sm btn-secondary">Full Report</a>
    </div>
    <div class="card-body"><canvas id="revenueChart" height="220"></canvas></div>
  </div>

  <!-- PENDING VENDORS -->
  <div class="card">
    <div class="card-header flex-between">
      <h3>⏳ Pending Vendors (<?= $stats['pending_vendors'] ?>)</h3>
      <a href="<?= SITE_URL ?>/admin/vendors.php?filter=pending" class="btn btn-sm btn-secondary">View All</a>
    </div>
    <?php if (empty($pendingVendors)): ?>
      <div class="card-body"><div class="empty-state" style="padding:24px 0"><div class="icon">✅</div><p>No pending approvals</p></div></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Restaurant</th><th>Location</th><th>Registered</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($pendingVendors as $v): ?>
        <tr>
          <td><strong><?= htmlspecialchars($v['name']) ?></strong><br><span class="text-gray text-xs"><?= htmlspecialchars($v['email']) ?></span></td>
          <td class="text-small"><?= htmlspecialchars($v['town']) ?>, <?= htmlspecialchars($v['lga']) ?></td>
          <td class="text-small text-gray"><?= timeAgo($v['created_at']) ?></td>
          <td>
            <a href="<?= SITE_URL ?>/admin/vendors.php?action=approve&id=<?= $v['id'] ?>&csrf=<?= csrfToken() ?>" class="btn btn-success btn-sm">Approve</a>
            <a href="<?= SITE_URL ?>/admin/vendors.php?action=reject&id=<?= $v['id'] ?>&csrf=<?= csrfToken() ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this vendor?')">Reject</a>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- RECENT ORDERS -->
<div class="card">
  <div class="card-header flex-between">
    <h3>Recent Orders</h3>
    <a href="<?= SITE_URL ?>/admin/orders.php" class="btn btn-sm btn-secondary">View All</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Order #</th><th>Customer</th><th>Restaurant</th><th>Amount</th><th>Commission</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($recentOrders as $o): ?>
      <tr>
        <td><a href="<?= SITE_URL ?>/admin/orders.php?id=<?= $o['id'] ?>" style="font-weight:700">#<?= $o['order_number'] ?></a></td>
        <td class="text-small"><?= htmlspecialchars($o['customer_name']) ?></td>
        <td class="text-small"><?= htmlspecialchars($o['vendor_name']) ?></td>
        <td style="font-weight:700"><?= formatMoney($o['total_amount']) ?></td>
        <td style="color:var(--orange);font-weight:700"><?= formatMoney($o['commission_amount']) ?></td>
        <td><span class="badge <?= $o['payment_status']==='paid'?'badge-green':'badge-pending' ?>"><?= ucfirst($o['payment_status']) ?></span></td>
        <td><span class="badge status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
        <td class="text-small text-gray"><?= timeAgo($o['created_at']) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('revenueChart').getContext('2d');
const data = <?= json_encode($dailyData) ?>;
new Chart(ctx, {
  type: 'line',
  data: {
    labels: data.map(d => d.day),
    datasets: [{
      label: 'Commission (₦)',
      data: data.map(d => d.rev),
      borderColor: '#FF9900',
      backgroundColor: 'rgba(255,153,0,0.1)',
      fill: true,
      tension: 0.4,
      pointBackgroundColor: '#FF9900',
      pointRadius: 5,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { callback: v => '₦'+v.toLocaleString() } }, x: { grid: { display: false } } }
  }
});
</script>
