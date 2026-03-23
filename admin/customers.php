<?php
$pageTitle = 'Customers — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();
if (isset($_GET['action']) && verifyCsrf($_GET['csrf']??'')) {
    $id = (int)$_GET['id'];
    $action = sanitize($_GET['action']);
    if ($action === 'suspend') { $db->prepare("UPDATE customers SET status='suspended' WHERE id=?")->bind_param('i',$id); $db->prepare("UPDATE customers SET status='suspended' WHERE id=?")->execute(); $s=$db->prepare("UPDATE customers SET status='suspended' WHERE id=?");$s->bind_param('i',$id);$s->execute(); setFlash('info','Customer suspended.'); }
    elseif ($action === 'activate') { $s=$db->prepare("UPDATE customers SET status='active' WHERE id=?");$s->bind_param('i',$id);$s->execute(); setFlash('success','Customer reactivated.'); }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}
$search = sanitize($_GET['q'] ?? '');
$page = max(1,(int)($_GET['page']??1)); $perPage=20; $offset=($page-1)*$perPage;
$where = ['1=1']; $params=[]; $types='';
if ($search) { $where[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)"; $like="%$search%"; $params[]=$like;$params[]=$like;$params[]=$like; $types.='sss'; }
$whereStr = implode(' AND ', $where);
$total = $db->query("SELECT COUNT(*) FROM customers WHERE $whereStr")->fetch_row()[0];
$totalPages = ceil($total/$perPage);
$stmt = $db->prepare("SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id=c.id AND o.payment_status='paid') as order_count FROM customers c WHERE $whereStr ORDER BY c.created_at DESC LIMIT ? OFFSET ?");
$allP = $params; $allP[]=$perPage; $allP[]=$offset;
$stmt->bind_param($types.'ii',...$allP); $stmt->execute();
$customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>
<div class="flex-between mb-3">
  <form method="GET" class="flex-gap">
    <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Search customers..." style="width:280px">
    <button type="submit" class="btn btn-secondary btn-sm">Search</button>
  </form>
  <span class="text-gray text-small"><?= $total ?> total customers</span>
</div>
<div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Location</th><th>Orders</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($customers as $c): ?>
    <tr>
      <td style="font-weight:600"><?= htmlspecialchars($c['name']) ?></td>
      <td class="text-small"><?= htmlspecialchars($c['email']) ?></td>
      <td class="text-small"><?= htmlspecialchars($c['phone']??'—') ?></td>
      <td class="text-small"><?= htmlspecialchars($c['town']??'—') ?><?= $c['lga']?', '.htmlspecialchars($c['lga']):'' ?></td>
      <td style="text-align:center;font-weight:700"><?= $c['order_count'] ?></td>
      <td><span class="badge <?= $c['status']==='active'?'badge-green':'badge-red' ?>"><?= ucfirst($c['status']) ?></span></td>
      <td class="text-small text-gray"><?= formatDate($c['created_at'],'d M Y') ?></td>
      <td>
        <?php if ($c['status']==='active'): ?>
          <a href="?action=suspend&id=<?= $c['id'] ?>&csrf=<?= csrfToken() ?>" class="btn btn-danger btn-sm" onclick="return confirm('Suspend?')">Suspend</a>
        <?php else: ?>
          <a href="?action=activate&id=<?= $c['id'] ?>&csrf=<?= csrfToken() ?>" class="btn btn-success btn-sm">Activate</a>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($customers)): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-500)">No customers found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php if ($totalPages>1): ?><div class="pagination"><?php if($page>1): ?><a href="?q=<?=urlencode($search)?>&page=<?=$page-1?>">←</a><?php endif; ?><?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?><?php if($i===$page): ?><span class="active"><?=$i?></span><?php else: ?><a href="?q=<?=urlencode($search)?>&page=<?=$i?>"><?=$i?></a><?php endif; ?><?php endfor; ?><?php if($page<$totalPages): ?><a href="?q=<?=urlencode($search)?>&page=<?=$page+1?>">→</a><?php endif; ?></div><?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
