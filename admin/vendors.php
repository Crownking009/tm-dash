<?php
$pageTitle = 'Vendors — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();

// Quick actions via GET
if (isset($_GET['action']) && isset($_GET['id']) && verifyCsrf($_GET['csrf'] ?? '')) {
    $id = (int)$_GET['id'];
    $action = sanitize($_GET['action']);
    if ($action === 'approve') {
        $stmt = $db->prepare("UPDATE vendors SET status='active', approved_by=?, approved_at=NOW() WHERE id=?");
        $stmt->bind_param('ii', $_SESSION['admin_id'], $id); $stmt->execute();
        $vendor = getVendor($id);
        if ($vendor) sendNotification('vendor', $id, '✅ Account Approved!', 'Your restaurant is now live on TM-Dash. Start receiving orders!', 'system');
        setFlash('success', 'Vendor approved.');
    } elseif ($action === 'reject') {
        $stmt = $db->prepare("UPDATE vendors SET status='rejected', approved_by=? WHERE id=?");
        $stmt->bind_param('ii', $_SESSION['admin_id'], $id); $stmt->execute();
        setFlash('info', 'Vendor rejected.');
    } elseif ($action === 'suspend') {
        $db->prepare("UPDATE vendors SET status='suspended' WHERE id=?")->bind_param('i',$id);
        $upd = $db->prepare("UPDATE vendors SET status='suspended' WHERE id=?");
        $upd->bind_param('i',$id); $upd->execute();
        setFlash('info', 'Vendor suspended.');
    } elseif ($action === 'activate') {
        $upd = $db->prepare("UPDATE vendors SET status='active' WHERE id=?");
        $upd->bind_param('i',$id); $upd->execute();
        setFlash('success', 'Vendor reactivated.');
    } elseif ($action === 'feature') {
        $days = (int)($_GET['days'] ?? 30);
        $expires = date('Y-m-d H:i:s', strtotime("+$days days"));
        $upd = $db->prepare("UPDATE vendors SET is_featured=1, featured_expires=? WHERE id=?");
        $upd->bind_param('si',$expires,$id); $upd->execute();
        setFlash('success', "Vendor featured for $days days.");
    } elseif ($action === 'unfeature') {
        $db->prepare("UPDATE vendors SET is_featured=0, featured_expires=NULL WHERE id=?")->bind_param('i',$id);
        $upd = $db->prepare("UPDATE vendors SET is_featured=0, featured_expires=NULL WHERE id=?");
        $upd->bind_param('i',$id); $upd->execute();
        setFlash('info', 'Vendor unfeatured.');
    }
    header('Location: ' . SITE_URL . '/admin/vendors.php?filter=' . sanitize($_GET['filter'] ?? 'all')); exit;
}

$filter = sanitize($_GET['filter'] ?? 'all');
$search = sanitize($_GET['q'] ?? '');
$page   = max(1,(int)($_GET['page']??1));
$perPage = 20; $offset = ($page-1)*$perPage;

$where = ['1=1'];
$params = []; $types = '';
if ($filter !== 'all') { $where[] = "status=?"; $params[] = $filter; $types .= 's'; }
if ($search) { $where[] = "(name LIKE ? OR email LIKE ? OR town LIKE ?)"; $like="%$search%"; $params[]=$like;$params[]=$like;$params[]=$like; $types.='sss'; }
$whereStr = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM vendors WHERE $whereStr");
if (!empty($params)) $countStmt->bind_param($types,...$params); $countStmt->execute();
$total = $countStmt->get_result()->fetch_row()[0];
$totalPages = ceil($total/$perPage);

$allParams = $params; $allParams[]=$perPage; $allParams[]=$offset;
$allTypes = $types.'ii';
$stmt = $db->prepare("SELECT * FROM vendors WHERE $whereStr ORDER BY created_at DESC LIMIT ? OFFSET ?");
if (!empty($allParams)) $stmt->bind_param($allTypes,...$allParams); $stmt->execute();
$vendors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>

<div class="flex-between mb-3">
  <form method="GET" class="flex-gap">
    <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Search vendors..." style="width:250px">
    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
    <button type="submit" class="btn btn-secondary btn-sm">Search</button>
  </form>
</div>

<div class="filter-tabs mb-3">
  <?php foreach (['all'=>'All','pending'=>'Pending','active'=>'Active','suspended'=>'Suspended','rejected'=>'Rejected'] as $k=>$l): ?>
  <a href="?filter=<?= $k ?>&q=<?= urlencode($search) ?>" class="filter-tab <?= $filter===$k?'active':'' ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>Restaurant</th><th>Contact</th><th>Location</th><th>Orders</th><th>Wallet</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($vendors as $v): ?>
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:10px">
          <img src="<?= imgUrl($v['logo'],'logo') ?>" style="width:36px;height:36px;border-radius:8px;object-fit:cover" alt="">
          <div>
            <div style="font-weight:700"><?= htmlspecialchars($v['name']) ?></div>
            <?php if ($v['is_featured']): ?><span class="badge badge-orange">⭐ Featured</span><?php endif; ?>
          </div>
        </div>
      </td>
      <td class="text-small"><?= htmlspecialchars($v['email']) ?><br><?= htmlspecialchars($v['phone']) ?></td>
      <td class="text-small"><?= htmlspecialchars($v['town']) ?>, <?= htmlspecialchars($v['lga']) ?></td>
      <td style="text-align:center"><?= $v['total_orders'] ?></td>
      <td style="font-weight:700;color:var(--orange)"><?= formatMoney($v['wallet_balance']) ?></td>
      <td><span class="badge status-<?= $v['status'] === 'active' ? 'delivered' : ($v['status'] === 'pending' ? 'pending' : 'cancelled') ?>"><?= ucfirst($v['status']) ?></span></td>
      <td class="text-small text-gray"><?= formatDate($v['created_at'],'d M Y') ?></td>
      <td>
        <div style="display:flex;gap:4px;flex-wrap:wrap">
          <?php if ($v['status']==='pending'): ?>
            <a href="?action=approve&id=<?= $v['id'] ?>&filter=<?= $filter ?>&csrf=<?= csrfToken() ?>" class="btn btn-success btn-sm">Approve</a>
            <a href="?action=reject&id=<?= $v['id'] ?>&filter=<?= $filter ?>&csrf=<?= csrfToken() ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject?')">Reject</a>
          <?php elseif ($v['status']==='active'): ?>
            <a href="?action=suspend&id=<?= $v['id'] ?>&filter=<?= $filter ?>&csrf=<?= csrfToken() ?>" class="btn btn-danger btn-sm" onclick="return confirm('Suspend?')">Suspend</a>
            <?php if (!$v['is_featured']): ?>
              <a href="?action=feature&id=<?= $v['id'] ?>&days=30&filter=<?= $filter ?>&csrf=<?= csrfToken() ?>" class="btn btn-secondary btn-sm">⭐ Feature</a>
            <?php else: ?>
              <a href="?action=unfeature&id=<?= $v['id'] ?>&filter=<?= $filter ?>&csrf=<?= csrfToken() ?>" class="btn btn-secondary btn-sm">Unfeature</a>
            <?php endif; ?>
          <?php elseif (in_array($v['status'],['suspended','rejected'])): ?>
            <a href="?action=activate&id=<?= $v['id'] ?>&filter=<?= $filter ?>&csrf=<?= csrfToken() ?>" class="btn btn-success btn-sm">Reactivate</a>
          <?php endif; ?>
          <a href="<?= SITE_URL ?>/public/restaurant.php?id=<?= $v['id'] ?>" class="btn btn-secondary btn-sm" target="_blank">View</a>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($vendors)): ?>
    <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-500)">No vendors found</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?php if ($totalPages > 1): ?>
<div class="pagination">
  <?php if ($page>1): ?><a href="?filter=<?= $filter ?>&q=<?= urlencode($search) ?>&page=<?=$page-1?>">←</a><?php endif; ?>
  <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?><?php if($i===$page): ?><span class="active"><?=$i?></span><?php else: ?><a href="?filter=<?= $filter ?>&q=<?= urlencode($search) ?>&page=<?=$i?>"><?=$i?></a><?php endif; ?><?php endfor; ?>
  <?php if ($page<$totalPages): ?><a href="?filter=<?= $filter ?>&q=<?= urlencode($search) ?>&page=<?=$page+1?>">→</a><?php endif; ?>
</div>
<?php endif; ?>
<style>
.filter-tabs{display:flex;gap:8px;flex-wrap:wrap}
.filter-tab{padding:8px 16px;border-radius:100px;border:2px solid var(--gray-100);background:var(--white);font-size:13px;font-weight:600;text-decoration:none;color:var(--dark);transition:var(--transition)}
.filter-tab:hover,.filter-tab.active{background:var(--orange);border-color:var(--orange);color:var(--white)}
</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
