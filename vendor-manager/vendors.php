<?php
$pageTitle = 'My Vendors';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorManagerLogin();
$db = getDB();
$vmId = $_SESSION['vm_id'];

// Save support note
if ($_SERVER['REQUEST_METHOD']==='POST' && verifyCsrf($_POST['csrf']??'')) {
    $vendorId = (int)($_POST['vendor_id']??0);
    $note = sanitize($_POST['note']??'');
    // Store note in vendor description (simple approach) or a dedicated table
    // We'll use the vendor's own notes by adding to a notes table (using settings-style)
    $key = "vm_note_vendor_{$vendorId}";
    setSetting($key, json_encode(['note'=>$note,'by'=>$_SESSION['vm_name'],'at'=>date('Y-m-d H:i:s')]));
    setFlash('success','Note saved.');
    header('Location: '.$_SERVER['PHP_SELF'].'?id='.$vendorId); exit;
}

// View specific vendor
$activeVendor = null;
if (isset($_GET['id'])) {
    $vStmt = $db->prepare("SELECT * FROM vendors WHERE id=? AND managed_by=?");
    $vStmt->bind_param('ii',(int)$_GET['id'],$vmId); $vStmt->execute();
    $activeVendor = $vStmt->get_result()->fetch_assoc();
}

$vendors = $db->prepare("SELECT v.*, (SELECT COUNT(*) FROM orders o WHERE o.vendor_id=v.id) as order_count FROM vendors v WHERE v.managed_by=? ORDER BY v.status,v.name");
$vendors->bind_param('i',$vmId); $vendors->execute();
$vendors = $vendors->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>
<div class="orders-split-layout">
  <div class="orders-list-col" style="max-height:80vh;overflow-y:auto">
    <?php foreach ($vendors as $v): ?>
    <a href="?id=<?= $v['id'] ?>" class="order-item-card <?= ($activeVendor&&$activeVendor['id']==$v['id'])?'active':'' ?>" style="text-decoration:none;color:var(--dark)">
      <div style="display:flex;gap:10px;align-items:center">
        <img src="<?= imgUrl($v['logo'],'logo') ?>" style="width:40px;height:40px;border-radius:8px;object-fit:cover;flex-shrink:0">
        <div style="flex:1;min-width:0">
          <div style="font-weight:700;font-size:14px"><?= htmlspecialchars($v['name']) ?></div>
          <div style="font-size:12px;color:var(--gray-500)"><?= htmlspecialchars($v['town']) ?>, <?= htmlspecialchars($v['lga']) ?></div>
          <div style="margin-top:4px"><span class="badge status-<?= $v['status']==='active'?'delivered':($v['status']==='pending'?'pending':'cancelled') ?>"><?= ucfirst($v['status']) ?></span></div>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
    <?php if (empty($vendors)): ?><div class="empty-state"><div class="icon">🏪</div><p>No vendors assigned</p></div><?php endif; ?>
  </div>

  <div>
    <?php if ($activeVendor): ?>
    <div class="card mb-3">
      <div class="card-header">
        <div style="display:flex;gap:14px;align-items:flex-start">
          <img src="<?= imgUrl($activeVendor['logo'],'logo') ?>" style="width:60px;height:60px;border-radius:12px;object-fit:cover">
          <div>
            <h3><?= htmlspecialchars($activeVendor['name']) ?></h3>
            <p class="text-gray text-small"><?= htmlspecialchars($activeVendor['email']) ?> · <?= htmlspecialchars($activeVendor['phone']) ?></p>
            <p class="text-gray text-small">📍 <?= htmlspecialchars($activeVendor['address']??'') ?>, <?= htmlspecialchars($activeVendor['town']) ?>, <?= htmlspecialchars($activeVendor['lga']) ?></p>
            <div style="margin-top:8px"><span class="badge status-<?= $activeVendor['status']==='active'?'delivered':($activeVendor['status']==='pending'?'pending':'cancelled') ?>"><?= ucfirst($activeVendor['status']) ?></span></div>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div class="grid-3" style="margin-bottom:20px">
          <div class="stat-card" style="box-shadow:none;border:1px solid var(--gray-100)"><div><div class="stat-value" style="font-size:1.3rem"><?= $activeVendor['total_orders'] ?></div><div class="stat-label">Total Orders</div></div></div>
          <div class="stat-card" style="box-shadow:none;border:1px solid var(--gray-100)"><div><div class="stat-value" style="font-size:1.3rem"><?= number_format($activeVendor['rating'],1) ?>⭐</div><div class="stat-label">Rating</div></div></div>
          <div class="stat-card" style="box-shadow:none;border:1px solid var(--gray-100)"><div><div class="stat-value" style="font-size:1.3rem"><?= formatMoney($activeVendor['wallet_balance']) ?></div><div class="stat-label">Wallet Balance</div></div></div>
        </div>
        <?php if ($activeVendor['description']): ?><p style="font-size:14px;color:var(--gray-700);margin-bottom:16px"><?= htmlspecialchars($activeVendor['description']) ?></p><?php endif; ?>
        <div style="display:flex;gap:8px">
          <a href="<?= SITE_URL ?>/public/restaurant.php?id=<?= $activeVendor['id'] ?>" class="btn btn-secondary btn-sm" target="_blank">View Restaurant</a>
          <a href="tel:<?= htmlspecialchars($activeVendor['phone']) ?>" class="btn btn-primary btn-sm">📞 Call Vendor</a>
        </div>
      </div>
    </div>

    <!-- SUPPORT NOTE -->
    <?php
      $noteData = getSetting("vm_note_vendor_{$activeVendor['id']}");
      $savedNote = $noteData ? json_decode($noteData, true) : null;
    ?>
    <div class="card">
      <div class="card-header"><h3>📝 Support Notes</h3></div>
      <div class="card-body">
        <?php if ($savedNote): ?>
        <div class="flash flash-info" style="margin-bottom:16px">
          <div style="font-size:13px"><?= htmlspecialchars($savedNote['note']) ?></div>
          <div style="font-size:11px;margin-top:4px;opacity:.7">Saved by <?= htmlspecialchars($savedNote['by']) ?> on <?= formatDate($savedNote['at']) ?></div>
        </div>
        <?php endif; ?>
        <form method="POST">
          <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
          <input type="hidden" name="vendor_id" value="<?= $activeVendor['id'] ?>">
          <div class="form-group"><label class="form-label">Add/Update Note</label><textarea name="note" class="form-control" rows="4" placeholder="Document issues, calls, onboarding status, etc."><?= $savedNote ? htmlspecialchars($savedNote['note']) : '' ?></textarea></div>
          <button type="submit" class="btn btn-primary">Save Note</button>
        </form>
      </div>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="icon">👈</div><h3>Select a vendor</h3><p>Click a vendor from the list to view details and add support notes.</p></div>
    <?php endif; ?>
  </div>
</div>
<style>
.orders-split-layout{display:grid;grid-template-columns:280px 1fr;gap:24px;align-items:start}
.order-item-card{display:block;background:var(--white);border-radius:var(--radius-sm);padding:14px;box-shadow:var(--shadow);cursor:pointer;text-decoration:none;color:var(--dark);border:2px solid transparent;transition:var(--transition);margin-bottom:8px}
.order-item-card:hover,.order-item-card.active{border-color:var(--orange)}
@media(max-width:900px){.orders-split-layout{grid-template-columns:1fr}}
</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
