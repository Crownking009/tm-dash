<?php
$pageTitle = 'Earnings — Vendor Portal';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorLogin();
$vendor = getCurrentVendor();
$db = getDB();
$stats = getVendorStats($vendor['id']);

// Monthly chart data (last 6 months)
$chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $stmt = $db->prepare("SELECT COALESCE(SUM(vendor_amount),0) as rev, COUNT(*) as orders FROM orders WHERE vendor_id=? AND DATE_FORMAT(created_at,'%Y-%m')=? AND payment_status='paid'");
    $stmt->bind_param('is', $vendor['id'], $month);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $chartData[] = ['month' => $label, 'revenue' => (float)$row['rev'], 'orders' => (int)$row['orders']];
}

// Transactions
$page = max(1,(int)($_GET['page']??1));
$perPage = 20; $offset = ($page-1)*$perPage;
$totalTx = $db->prepare("SELECT COUNT(*) FROM vendor_transactions WHERE vendor_id=?");
$totalTx->bind_param('i',$vendor['id']); $totalTx->execute();
$totalCount = $totalTx->get_result()->fetch_row()[0];
$totalPages = ceil($totalCount/$perPage);
$txStmt = $db->prepare("SELECT vt.*, o.order_number FROM vendor_transactions vt LEFT JOIN orders o ON vt.order_id=o.id WHERE vt.vendor_id=? ORDER BY vt.created_at DESC LIMIT ? OFFSET ?");
$txStmt->bind_param('iii',$vendor['id'],$perPage,$offset);
$txStmt->execute();
$transactions = $txStmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<!-- STAT CARDS -->
<div class="grid-4 mb-4">
  <div class="stat-card"><div class="stat-icon orange">💰</div><div><div class="stat-value"><?= formatMoney($vendor['wallet_balance']) ?></div><div class="stat-label">Available Balance</div></div></div>
  <div class="stat-card"><div class="stat-icon green">📈</div><div><div class="stat-value"><?= formatMoney($vendor['total_earned']) ?></div><div class="stat-label">Total Earned</div></div></div>
  <div class="stat-card"><div class="stat-icon blue">📦</div><div><div class="stat-value"><?= number_format($stats['completed']??0) ?></div><div class="stat-label">Completed Orders</div></div></div>
  <div class="stat-card"><div class="stat-icon orange">💸</div><div><div class="stat-value"><?= $vendor['commission_rate'] ?>%</div><div class="stat-label">Commission Rate</div></div></div>
</div>

<div class="grid-2 mb-4">
  <!-- CHART -->
  <div class="card">
    <div class="card-header"><h3>Monthly Earnings</h3></div>
    <div class="card-body">
      <canvas id="earningsChart" height="200"></canvas>
    </div>
  </div>

  <!-- BREAKDOWN -->
  <div class="card">
    <div class="card-header"><h3>Earnings Breakdown</h3></div>
    <div class="card-body">
      <div class="breakdown-row"><span>Gross Revenue (total orders)</span><strong><?= formatMoney($stats['total_earned'] ?? 0) ?></strong></div>
      <div class="breakdown-row text-gray"><span>TM-Dash Commission (<?= $vendor['commission_rate'] ?>%)</span><strong>— <?= formatMoney(($stats['total_earned']??0) * ($vendor['commission_rate']/100 / (1 - $vendor['commission_rate']/100))) ?></strong></div>
      <div class="divider"></div>
      <div class="breakdown-row"><span>Your Net Earnings</span><strong style="color:var(--green)"><?= formatMoney($vendor['total_earned']) ?></strong></div>
      <div class="breakdown-row text-gray text-small"><span>Pending withdrawals deducted</span></div>
      <div class="divider"></div>
      <div class="breakdown-row" style="font-size:1.1rem"><span>Available to Withdraw</span><strong style="color:var(--orange)"><?= formatMoney($vendor['wallet_balance']) ?></strong></div>
      <a href="<?= SITE_URL ?>/vendor/withdrawal.php" class="btn btn-primary btn-block mt-2">Request Payout 🏦</a>
    </div>
  </div>
</div>

<!-- TRANSACTION HISTORY -->
<div class="card">
  <div class="card-header flex-between">
    <h3>Transaction History</h3>
    <span class="text-gray text-small"><?= $totalCount ?> transactions</span>
  </div>
  <?php if (empty($transactions)): ?>
    <div class="card-body"><div class="empty-state"><div class="icon">💳</div><p>No transactions yet</p></div></div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Date</th><th>Description</th><th>Type</th><th>Amount</th><th>Balance After</th></tr></thead>
      <tbody>
      <?php foreach ($transactions as $tx): ?>
      <tr>
        <td class="text-small"><?= formatDate($tx['created_at'],'d M Y') ?></td>
        <td><?= htmlspecialchars($tx['description']) ?><?= $tx['order_number'] ? " <span class='text-gray text-xs'>(#".$tx['order_number'].")</span>" : '' ?></td>
        <td><span class="badge <?= $tx['type']==='credit'?'badge-green':'badge-red' ?>"><?= ucfirst($tx['type']) ?></span></td>
        <td style="font-weight:700;color:<?= $tx['type']==='credit'?'var(--green)':'var(--red)' ?>"><?= ($tx['type']==='credit'?'+':'-') . formatMoney($tx['amount']) ?></td>
        <td><?= $tx['balance_after'] !== null ? formatMoney($tx['balance_after']) : '—' ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
  <div class="card-footer">
    <div class="pagination" style="padding:0">
      <?php if ($page>1): ?><a href="?page=<?=$page-1?>">←</a><?php endif; ?>
      <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?><?php if($i===$page): ?><span class="active"><?=$i?></span><?php else: ?><a href="?page=<?=$i?>"><?=$i?></a><?php endif; ?><?php endfor; ?>
      <?php if ($page<$totalPages): ?><a href="?page=<?=$page+1?>">→</a><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<style>
.breakdown-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;font-size:14px;border-bottom:1px solid var(--gray-100)}
.breakdown-row:last-of-type{border-bottom:none}
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('earningsChart').getContext('2d');
const data = <?= json_encode($chartData) ?>;
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: data.map(d => d.month),
    datasets: [{
      label: 'Earnings (₦)',
      data: data.map(d => d.revenue),
      backgroundColor: 'rgba(255,153,0,0.8)',
      borderColor: '#FF9900',
      borderWidth: 2,
      borderRadius: 8,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { callback: v => '₦'+v.toLocaleString() } },
      x: { grid: { display: false } }
    }
  }
});
</script>
