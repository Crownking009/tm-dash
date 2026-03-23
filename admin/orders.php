<?php
// admin/orders.php
$pageTitle = 'Orders — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();
$filter = sanitize($_GET['filter'] ?? 'all');
$search = sanitize($_GET['q'] ?? '');
$page = max(1,(int)($_GET['page']??1)); $perPage=20; $offset=($page-1)*$perPage;
$where = ['1=1']; $params=[]; $types='';
if ($filter !== 'all') { $where[] = "o.order_status=?"; $params[]=$filter; $types.='s'; }
if ($search) { $where[] = "(o.order_number LIKE ? OR c.name LIKE ? OR v.name LIKE ?)"; $like="%$search%"; $params[]=$like;$params[]=$like;$params[]=$like; $types.='sss'; }
$whereStr = implode(' AND ', $where);
$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o JOIN customers c ON o.customer_id=c.id JOIN vendors v ON o.vendor_id=v.id WHERE $whereStr");
if (!empty($params)) $countStmt->bind_param($types,...$params); $countStmt->execute();
$total = $countStmt->get_result()->fetch_row()[0];
$totalPages = ceil($total/$perPage);
$allP = $params; $allP[]=$perPage; $allP[]=$offset;
$stmt = $db->prepare("SELECT o.*, c.name as customer_name, v.name as vendor_name FROM orders o JOIN customers c ON o.customer_id=c.id JOIN vendors v ON o.vendor_id=v.id WHERE $whereStr ORDER BY o.created_at DESC LIMIT ? OFFSET ?");
if (!empty($allP)) $stmt->bind_param($types.'ii',...$allP); $stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>
<div class="flex-between mb-3">
  <form method="GET" class="flex-gap">
    <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Search order, customer, vendor..." style="width:280px">
    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
    <button type="submit" class="btn btn-secondary btn-sm">Search</button>
  </form>
</div>
<div class="filter-tabs mb-3">
  <?php foreach (['all'=>'All','pending'=>'Pending','confirmed'=>'Confirmed','preparing'=>'Preparing','dispatched'=>'Dispatched','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $k=>$l): ?>
  <a href="?filter=<?= $k ?>&q=<?= urlencode($search) ?>" class="filter-tab <?= $filter===$k?'active':'' ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>
<div class="table-wrap">
  <table>
    <thead><tr><th>Order #</th><th>Customer</th><th>Restaurant</th><th>Amount</th><th>Commission</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
    <tr>
      <td><a href="?id=<?= $o['id'] ?>" style="font-weight:700;color:var(--orange)">#<?= $o['order_number'] ?></a></td>
      <td class="text-small"><?= htmlspecialchars($o['customer_name']) ?></td>
      <td class="text-small"><?= htmlspecialchars($o['vendor_name']) ?></td>
      <td style="font-weight:700"><?= formatMoney($o['total_amount']) ?></td>
      <td style="color:var(--orange);font-weight:700"><?= formatMoney($o['commission_amount']) ?></td>
      <td><span class="badge <?= $o['payment_status']==='paid'?'badge-green':'badge-pending' ?>"><?= ucfirst($o['payment_status']) ?></span></td>
      <td><span class="badge status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
      <td class="text-small text-gray"><?= formatDate($o['created_at'],'d M Y') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($orders)): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-500)">No orders found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php if ($totalPages > 1): ?><div class="pagination"><?php if($page>1): ?><a href="?filter=<?=$filter?>&page=<?=$page-1?>">←</a><?php endif; ?><?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?><?php if($i===$page): ?><span class="active"><?=$i?></span><?php else: ?><a href="?filter=<?=$filter?>&page=<?=$i?>"><?=$i?></a><?php endif; ?><?php endfor; ?><?php if($page<$totalPages): ?><a href="?filter=<?=$filter?>&page=<?=$page+1?>">→</a><?php endif; ?></div><?php endif; ?>
<style>.filter-tabs{display:flex;gap:8px;flex-wrap:wrap}.filter-tab{padding:8px 16px;border-radius:100px;border:2px solid var(--gray-100);background:var(--white);font-size:13px;font-weight:600;text-decoration:none;color:var(--dark);transition:var(--transition)}.filter-tab:hover,.filter-tab.active{background:var(--orange);border-color:var(--orange);color:var(--white)}</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
