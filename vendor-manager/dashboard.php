<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorManagerLogin();
$db = getDB();
$vmId = $_SESSION['vm_id'];
$vm   = $db->prepare("SELECT * FROM vendor_managers WHERE id=?");
$vm->bind_param('i',$vmId); $vm->execute();
$vm   = $vm->get_result()->fetch_assoc();
$assignedLgas = json_decode($vm['assigned_lgas']??'[]', true) ?: [];

// Fetch my vendors
$myVendors = $db->prepare("SELECT * FROM vendors WHERE managed_by=? ORDER BY status,name");
$myVendors->bind_param('i',$vmId); $myVendors->execute();
$myVendors = $myVendors->get_result()->fetch_all(MYSQLI_ASSOC);

// Stats
$totalManaged  = count($myVendors);
$activeVendors = count(array_filter($myVendors, fn($v)=>$v['status']==='active'));
$pendingVendors= count(array_filter($myVendors, fn($v)=>$v['status']==='pending'));

require_once __DIR__ . '/includes/header.php';
?>
<div class="grid-3 mb-4">
  <div class="stat-card"><div class="stat-icon orange">🏪</div><div><div class="stat-value"><?= $totalManaged ?></div><div class="stat-label">Total Managed Vendors</div></div></div>
  <div class="stat-card"><div class="stat-icon green">✅</div><div><div class="stat-value"><?= $activeVendors ?></div><div class="stat-label">Active Vendors</div></div></div>
  <div class="stat-card"><div class="stat-icon blue">⏳</div><div><div class="stat-value"><?= $pendingVendors ?></div><div class="stat-label">Pending Approval</div></div></div>
</div>

<?php if (!empty($assignedLgas)): ?>
<div class="flash flash-info mb-3">📍 You manage vendors in: <strong><?= implode(', ', $assignedLgas) ?></strong></div>
<?php endif; ?>

<div class="card">
  <div class="card-header flex-between">
    <h3>My Vendors</h3>
    <a href="<?= SITE_URL ?>/vendor-manager/vendors.php" class="btn btn-secondary btn-sm">View All</a>
  </div>
  <?php if (empty($myVendors)): ?>
    <div class="card-body"><div class="empty-state"><div class="icon">🏪</div><p>No vendors assigned to you yet.</p><p class="text-small text-gray">Contact admin to get vendors assigned.</p></div></div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Restaurant</th><th>Location</th><th>Phone</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($myVendors as $v): ?>
      <tr>
        <td><div style="display:flex;align-items:center;gap:8px"><img src="<?= imgUrl($v['logo'],'logo') ?>" style="width:32px;height:32px;border-radius:6px;object-fit:cover"><strong><?= htmlspecialchars($v['name']) ?></strong></div></td>
        <td class="text-small"><?= htmlspecialchars($v['town']) ?>, <?= htmlspecialchars($v['lga']) ?></td>
        <td class="text-small"><?= htmlspecialchars($v['phone']) ?></td>
        <td><span class="badge status-<?= $v['status']==='active'?'delivered':($v['status']==='pending'?'pending':'cancelled') ?>"><?= ucfirst($v['status']) ?></span></td>
        <td class="text-small text-gray"><?= formatDate($v['created_at'],'d M Y') ?></td>
        <td><a href="<?= SITE_URL ?>/vendor-manager/vendors.php?id=<?= $v['id'] ?>" class="btn btn-secondary btn-sm">View</a></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
