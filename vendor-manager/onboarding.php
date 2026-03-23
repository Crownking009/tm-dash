<?php
$pageTitle = 'Onboarding';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorManagerLogin();
$db = getDB();
$vmId = $_SESSION['vm_id'];

$vendors = $db->prepare("SELECT v.*, (SELECT COUNT(*) FROM menu_items mi WHERE mi.vendor_id=v.id AND mi.status='active') as menu_count FROM vendors v WHERE v.managed_by=? ORDER BY v.status,v.name");
$vendors->bind_param('i',$vmId); $vendors->execute();
$vendors = $vendors->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>
<p class="text-gray mb-3">Track onboarding progress for each vendor you manage. Help them complete all steps to go live.</p>

<?php if (empty($vendors)): ?>
  <div class="empty-state"><div class="icon">📋</div><h3>No vendors assigned</h3></div>
<?php else: ?>
<?php foreach ($vendors as $v):
  $checks = [
    'profile_complete' => !empty($v['description']) && !empty($v['address']),
    'logo_uploaded'    => !empty($v['logo']),
    'banner_uploaded'  => !empty($v['banner']),
    'menu_added'       => $v['menu_count'] > 0,
    'bank_details'     => !empty($v['bank_account_number']),
    'coverage_set'     => !empty($v['coverage_areas']) && $v['coverage_areas'] !== '[]',
    'approved'         => $v['status'] === 'active',
  ];
  $checkLabels = [
    'profile_complete' => 'Profile info complete (description + address)',
    'logo_uploaded'    => 'Logo uploaded',
    'banner_uploaded'  => 'Banner image uploaded',
    'menu_added'       => "Menu items added ({$v['menu_count']} items)",
    'bank_details'     => 'Bank account details set',
    'coverage_set'     => 'Delivery coverage areas configured',
    'approved'         => 'Account approved and live',
  ];
  $done = count(array_filter($checks));
  $total = count($checks);
  $pct = round(($done/$total)*100);
?>
<div class="card mb-3">
  <div class="card-header">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <div style="display:flex;gap:12px;align-items:center">
        <img src="<?= imgUrl($v['logo'],'logo') ?>" style="width:40px;height:40px;border-radius:8px;object-fit:cover">
        <div>
          <h4 style="margin-bottom:2px"><?= htmlspecialchars($v['name']) ?></h4>
          <span class="badge status-<?= $v['status']==='active'?'delivered':($v['status']==='pending'?'pending':'cancelled') ?>"><?= ucfirst($v['status']) ?></span>
        </div>
      </div>
      <div style="text-align:right">
        <div style="font-family:var(--font-display);font-size:1.4rem;font-weight:800;color:<?= $pct===100?'var(--green)':'var(--orange)' ?>"><?= $pct ?>%</div>
        <div style="font-size:12px;color:var(--gray-500)"><?= $done ?>/<?= $total ?> steps</div>
      </div>
    </div>
    <div style="margin-top:12px;background:var(--gray-100);border-radius:100px;height:8px;overflow:hidden">
      <div style="width:<?= $pct ?>%;height:100%;background:<?= $pct===100?'var(--green)':'var(--orange)' ?>;border-radius:100px;transition:width 0.5s"></div>
    </div>
  </div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:8px">
      <?php foreach ($checks as $key => $done): ?>
      <div style="display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:var(--radius-sm);background:<?= $done?'#DCFCE7':'var(--gray-100)' ?>">
        <span style="font-size:18px"><?= $done ? '✅' : '⬜' ?></span>
        <span style="font-size:13px;color:<?= $done?'#15803D':'var(--gray-700)' ?>"><?= $checkLabels[$key] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if ($pct < 100): ?>
    <div style="margin-top:16px">
      <a href="<?= SITE_URL ?>/vendor-manager/vendors.php?id=<?= $v['id'] ?>" class="btn btn-secondary btn-sm">Add Support Note →</a>
      <a href="tel:<?= htmlspecialchars($v['phone']) ?>" class="btn btn-primary btn-sm">📞 Call to Assist</a>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
