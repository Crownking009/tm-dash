<?php
$pageTitle = 'Revenue Report — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();
$period = sanitize($_GET['period'] ?? 'monthly');

// Build chart data
$chartData = [];
if ($period === 'daily') {
    for ($i = 29; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $row = $db->query("SELECT COALESCE(SUM(commission_amount),0) as rev, COUNT(*) as orders FROM orders WHERE DATE(created_at)='$date' AND payment_status='paid'")->fetch_assoc();
        $chartData[] = ['label' => date('d M', strtotime($date)), 'rev' => (float)$row['rev'], 'orders' => (int)$row['orders']];
    }
} else {
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $label = date('M Y', strtotime("-$i months"));
        $row = $db->query("SELECT COALESCE(SUM(commission_amount),0) as rev, COUNT(*) as orders FROM orders WHERE DATE_FORMAT(created_at,'%Y-%m')='$month' AND payment_status='paid'")->fetch_assoc();
        $chartData[] = ['label' => $label, 'rev' => (float)$row['rev'], 'orders' => (int)$row['orders']];
    }
}

$totalRev  = $db->query("SELECT COALESCE(SUM(commission_amount),0) FROM orders WHERE payment_status='paid'")->fetch_row()[0];
$totalPaid = $db->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='paid'")->fetch_row()[0];
$netBalance = $totalRev - $totalPaid;

// Top vendors
$topVendors = $db->query("SELECT v.name, COUNT(o.id) as orders, SUM(o.commission_amount) as commission FROM orders o JOIN vendors v ON o.vendor_id=v.id WHERE o.payment_status='paid' GROUP BY o.vendor_id ORDER BY commission DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>
<div class="grid-3 mb-4">
  <div class="stat-card"><div class="stat-icon orange">💰</div><div><div class="stat-value"><?= formatMoney($totalRev) ?></div><div class="stat-label">Total Commission Earned</div></div></div>
  <div class="stat-card"><div class="stat-icon red">💸</div><div><div class="stat-value"><?= formatMoney($totalPaid) ?></div><div class="stat-label">Total Paid Out to Vendors</div></div></div>
  <div class="stat-card"><div class="stat-icon green">🏦</div><div><div class="stat-value"><?= formatMoney($netBalance) ?></div><div class="stat-label">Net Platform Balance</div></div></div>
</div>

<div class="card mb-4">
  <div class="card-header flex-between">
    <h3>Revenue Chart</h3>
    <div class="flex-gap">
      <a href="?period=daily" class="btn btn-sm <?= $period==='daily'?'btn-primary':'btn-secondary' ?>">30 Days</a>
      <a href="?period=monthly" class="btn btn-sm <?= $period==='monthly'?'btn-primary':'btn-secondary' ?>">12 Months</a>
    </div>
  </div>
  <div class="card-body"><canvas id="revChart" height="200"></canvas></div>
</div>

<div class="card">
  <div class="card-header"><h3>Top 10 Vendors by Commission</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Restaurant</th><th>Orders</th><th>Commission Paid</th></tr></thead>
      <tbody>
      <?php foreach ($topVendors as $i => $v): ?>
      <tr>
        <td style="font-weight:800;color:var(--orange)"><?= $i+1 ?></td>
        <td style="font-weight:600"><?= htmlspecialchars($v['name']) ?></td>
        <td><?= number_format($v['orders']) ?></td>
        <td style="font-weight:700"><?= formatMoney($v['commission']) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const data = <?= json_encode($chartData) ?>;
new Chart(document.getElementById('revChart').getContext('2d'), {
  type: 'bar',
  data: { labels: data.map(d=>d.label), datasets: [{ label:'Commission (₦)', data: data.map(d=>d.rev), backgroundColor:'rgba(255,153,0,0.8)', borderColor:'#FF9900', borderWidth:2, borderRadius:8 }] },
  options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: v=>'₦'+v.toLocaleString() } }, x: { grid: { display: false } } } }
});
</script>
