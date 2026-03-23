<?php
$pageTitle = 'Profile & Settings — Vendor Portal';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorLogin();
$vendor = getCurrentVendor();
$db = getDB();
$lgas  = getAllLGAs();
$towns = getAllTowns();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $section = $_POST['section'] ?? '';

    if ($section === 'profile') {
        $name        = sanitize($_POST['name'] ?? '');
        $desc        = sanitize($_POST['description'] ?? '');
        $phone       = sanitize($_POST['phone'] ?? '');
        $address     = sanitize($_POST['address'] ?? '');
        $town        = sanitize($_POST['town'] ?? '');
        $lga         = sanitize($_POST['lga'] ?? '');
        $openTime    = sanitize($_POST['opening_time'] ?? '08:00');
        $closeTime   = sanitize($_POST['closing_time'] ?? '22:00');
        $openDays    = isset($_POST['open_days']) ? implode(',', array_map('sanitize', $_POST['open_days'])) : 'Mon,Tue,Wed,Thu,Fri,Sat,Sun';
        $delivFee    = (float)($_POST['delivery_fee'] ?? 0);
        $freeDeliv   = isset($_POST['free_delivery']) ? 1 : 0;
        $minOrder    = (float)($_POST['min_order'] ?? 0);
        $delivMin    = (int)($_POST['delivery_time_min'] ?? 30);
        $delivMax    = (int)($_POST['delivery_time_max'] ?? 60);
        $coverage    = isset($_POST['coverage_areas']) ? json_encode(array_map('sanitize', $_POST['coverage_areas'])) : $vendor['coverage_areas'];

        $logo = $vendor['logo'];
        $banner = $vendor['banner'];
        if (!empty($_FILES['logo']['name'])) { $up = uploadImage($_FILES['logo'], 'restaurants'); if (!isset($up['error'])) { deleteImage($logo); $logo = $up['filename']; } else setFlash('error', $up['error']); }
        if (!empty($_FILES['banner']['name'])) { $up = uploadImage($_FILES['banner'], 'restaurants'); if (!isset($up['error'])) { deleteImage($banner); $banner = $up['filename']; } else setFlash('error', $up['error']); }

        $stmt = $db->prepare("UPDATE vendors SET name=?,description=?,phone=?,address=?,town=?,lga=?,opening_time=?,closing_time=?,open_days=?,delivery_fee=?,free_delivery=?,min_order=?,delivery_time_min=?,delivery_time_max=?,coverage_areas=?,logo=?,banner=? WHERE id=?");
        $stmt->bind_param('sssssssssddiisssi', $name,$desc,$phone,$address,$town,$lga,$openTime,$closeTime,$openDays,$delivFee,$freeDeliv,$minOrder,$delivMin,$delivMax,$coverage,$logo,$banner,$vendor['id']);
        if ($stmt->execute()) setFlash('success','Profile updated successfully.');
        else setFlash('error','Update failed.');
    } elseif ($section === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!verifyPassword($current, $vendor['password'])) { setFlash('error','Current password incorrect.'); }
        elseif (strlen($new) < 6) { setFlash('error','New password must be at least 6 characters.'); }
        elseif ($new !== $confirm) { setFlash('error','Passwords do not match.'); }
        else {
            $hash = hashPassword($new);
            $db->prepare("UPDATE vendors SET password=? WHERE id=?")->bind_param('si',$hash,$vendor['id']);
            $db->prepare("UPDATE vendors SET password=? WHERE id=?")->execute();
            $upd = $db->prepare("UPDATE vendors SET password=? WHERE id=?");
            $upd->bind_param('si',$hash,$vendor['id']); $upd->execute();
            setFlash('success','Password changed.');
        }
    } elseif ($section === 'bank') {
        $bankName = sanitize($_POST['bank_name'] ?? '');
        $accNum   = sanitize($_POST['account_number'] ?? '');
        $accName  = sanitize($_POST['account_name'] ?? '');
        $stmt = $db->prepare("UPDATE vendors SET bank_name=?,bank_account_number=?,bank_account_name=? WHERE id=?");
        $stmt->bind_param('sssi',$bankName,$accNum,$accName,$vendor['id']);
        if ($stmt->execute()) setFlash('success','Bank details saved.');
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

$coverageAreas = json_decode($vendor['coverage_areas'] ?? '[]', true) ?: [];
$allLGATowns = [];
foreach ($towns as $t) { $allLGATowns[$t['lga']][] = $t['town']; }
require_once __DIR__ . '/includes/header.php';
?>

<?php showFlash(); ?>
<div class="settings-tabs">
  <button class="stab active" onclick="showTab('profile',this)">🏪 Restaurant Info</button>
  <button class="stab" onclick="showTab('delivery',this)">🚗 Delivery Settings</button>
  <button class="stab" onclick="showTab('bank',this)">🏦 Bank Details</button>
  <button class="stab" onclick="showTab('security',this)">🔒 Security</button>
</div>

<form method="POST" action="" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

  <!-- PROFILE TAB -->
  <div class="tab-pane active" id="tab-profile">
    <input type="hidden" name="section" value="profile">
    <div class="grid-2">
      <div class="card">
        <div class="card-header"><h3>Restaurant Details</h3></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Restaurant Name *</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($vendor['name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($vendor['description'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($vendor['phone']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($vendor['address'] ?? '') ?>">
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">LGA</label>
              <select name="lga" class="form-control" onchange="loadSettingsTowns(this.value)">
                <option value="">Select LGA</option>
                <?php foreach ($lgas as $l): ?><option value="<?= htmlspecialchars($l['lga']) ?>" <?= $vendor['lga']===$l['lga']?'selected':'' ?>><?= htmlspecialchars($l['lga']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Town</label>
              <select name="town" class="form-control" id="settings-town">
                <option value="">Select Town</option>
                <?php foreach ($towns as $t): ?><option value="<?= htmlspecialchars($t['town']) ?>" <?= $vendor['town']===$t['town']?'selected':'' ?>><?= htmlspecialchars($t['town']) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>
      <div>
        <div class="card mb-3">
          <div class="card-header"><h3>Logo & Banner</h3></div>
          <div class="card-body">
            <div class="form-group">
              <label class="form-label">Restaurant Logo</label>
              <img id="logo-prev" src="<?= imgUrl($vendor['logo'],'logo') ?>" style="width:80px;height:80px;border-radius:12px;object-fit:cover;display:block;margin-bottom:10px">
              <input type="file" name="logo" accept="image/*" data-preview="logo-prev" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label">Banner Image</label>
              <img id="banner-prev" src="<?= imgUrl($vendor['banner'],'restaurant') ?>" style="width:100%;height:120px;border-radius:10px;object-fit:cover;display:block;margin-bottom:10px">
              <input type="file" name="banner" accept="image/*" data-preview="banner-prev" class="form-control">
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3>Opening Hours</h3></div>
          <div class="card-body">
            <div class="grid-2">
              <div class="form-group"><label class="form-label">Opens At</label><input type="time" name="opening_time" class="form-control" value="<?= $vendor['opening_time'] ?>"></div>
              <div class="form-group"><label class="form-label">Closes At</label><input type="time" name="closing_time" class="form-control" value="<?= $vendor['closing_time'] ?>"></div>
            </div>
            <div class="form-group">
              <label class="form-label">Open Days</label>
              <div style="display:flex;flex-wrap:wrap;gap:8px">
                <?php $days=['Mon','Tue','Wed','Thu','Fri','Sat','Sun']; $openDays=explode(',',$vendor['open_days']??'Mon,Tue,Wed,Thu,Fri,Sat,Sun'); foreach($days as $d): ?>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;font-weight:600">
                  <input type="checkbox" name="open_days[]" value="<?= $d ?>" <?= in_array($d,$openDays)?'checked':'' ?>>
                  <?= $d ?>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div style="text-align:right;margin-top:20px"><button type="submit" class="btn btn-primary btn-lg" onclick="showLoading(this)">Save Changes</button></div>
  </div>

  <!-- DELIVERY TAB -->
  <div class="tab-pane" id="tab-delivery" style="display:none">
    <input type="hidden" name="section" value="profile">
    <div class="card" style="max-width:600px">
      <div class="card-header"><h3>Delivery Settings</h3></div>
      <div class="card-body">
        <div class="form-group">
          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px;font-weight:600">
            <input type="checkbox" name="free_delivery" value="1" <?= $vendor['free_delivery']?'checked':'' ?> onchange="document.getElementById('delivery-fee-wrap').style.display=this.checked?'none':''">
            Offer Free Delivery
          </label>
        </div>
        <div id="delivery-fee-wrap" style="<?= $vendor['free_delivery']?'display:none':'' ?>">
          <div class="form-group">
            <label class="form-label">Delivery Fee (₦)</label>
            <input type="number" name="delivery_fee" class="form-control" value="<?= $vendor['delivery_fee'] ?>" min="0" step="50">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Minimum Order Amount (₦)</label>
          <input type="number" name="min_order" class="form-control" value="<?= $vendor['min_order'] ?>" min="0" step="100">
        </div>
        <div class="grid-2">
          <div class="form-group"><label class="form-label">Min Delivery Time (min)</label><input type="number" name="delivery_time_min" class="form-control" value="<?= $vendor['delivery_time_min'] ?>" min="5"></div>
          <div class="form-group"><label class="form-label">Max Delivery Time (min)</label><input type="number" name="delivery_time_max" class="form-control" value="<?= $vendor['delivery_time_max'] ?>" min="5"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Coverage Areas (towns you deliver to)</label>
          <p class="form-hint">Hold Ctrl/Cmd to select multiple</p>
          <div class="coverage-picker">
            <?php foreach ($allLGATowns as $lgaName => $lgaTowns): ?>
            <div class="coverage-lga">
              <div class="coverage-lga-name"><?= htmlspecialchars($lgaName) ?></div>
              <div class="coverage-towns">
                <?php foreach ($lgaTowns as $t): ?>
                <label class="coverage-town-label <?= in_array($t,$coverageAreas)?'selected':'' ?>">
                  <input type="checkbox" name="coverage_areas[]" value="<?= htmlspecialchars($t) ?>" <?= in_array($t,$coverageAreas)?'checked':'' ?>>
                  <?= htmlspecialchars($t) ?>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <div style="text-align:right;margin-top:20px"><button type="submit" class="btn btn-primary btn-lg" onclick="showLoading(this)">Save Delivery Settings</button></div>
  </div>
</form>

<!-- BANK TAB -->
<div class="tab-pane" id="tab-bank" style="display:none">
  <div class="card" style="max-width:500px">
    <div class="card-header"><h3>Bank Account Details</h3></div>
    <div class="card-body">
      <form method="POST" action="">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="section" value="bank">
        <div class="form-group"><label class="form-label">Bank Name *</label><input type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars($vendor['bank_name']??'') ?>" required placeholder="e.g. First Bank"></div>
        <div class="form-group"><label class="form-label">Account Number *</label><input type="text" name="account_number" class="form-control" value="<?= htmlspecialchars($vendor['bank_account_number']??'') ?>" maxlength="10" pattern="[0-9]{10}" required placeholder="10-digit NUBAN"></div>
        <div class="form-group"><label class="form-label">Account Name *</label><input type="text" name="account_name" class="form-control" value="<?= htmlspecialchars($vendor['bank_account_name']??'') ?>" required placeholder="As on account"></div>
        <button type="submit" class="btn btn-primary btn-block" onclick="showLoading(this)">Save Bank Details</button>
      </form>
    </div>
  </div>
</div>

<!-- SECURITY TAB -->
<div class="tab-pane" id="tab-security" style="display:none">
  <div class="card" style="max-width:500px">
    <div class="card-header"><h3>Change Password</h3></div>
    <div class="card-body">
      <form method="POST" action="">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="section" value="password">
        <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
        <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
        <div class="form-group"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
        <button type="submit" class="btn btn-primary btn-block" onclick="showLoading(this)">Change Password</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<style>
.settings-tabs{display:flex;gap:8px;margin-bottom:28px;flex-wrap:wrap}
.stab{padding:10px 20px;border-radius:100px;border:2px solid var(--gray-100);background:var(--white);font-family:var(--font-body);font-size:13px;font-weight:600;cursor:pointer;transition:var(--transition)}
.stab:hover,.stab.active{background:var(--orange);border-color:var(--orange);color:var(--white)}
.coverage-picker{max-height:300px;overflow-y:auto;border:2px solid var(--gray-100);border-radius:var(--radius-sm);padding:12px}
.coverage-lga{margin-bottom:12px}
.coverage-lga-name{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--gray-500);margin-bottom:6px}
.coverage-towns{display:flex;flex-wrap:wrap;gap:6px}
.coverage-town-label{display:flex;align-items:center;gap:4px;padding:4px 10px;border-radius:100px;border:1px solid var(--gray-100);font-size:12px;cursor:pointer;transition:var(--transition)}
.coverage-town-label:has(input:checked),.coverage-town-label.selected{background:var(--orange-light);border-color:var(--orange);color:var(--orange-dark)}
.coverage-town-label input{display:none}
</style>
<script>
const allTowns = <?= json_encode($towns) ?>;
function showTab(id, btn) {
  document.querySelectorAll('.tab-pane').forEach(p => p.style.display='none');
  document.querySelectorAll('.stab').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-'+id).style.display='';
  btn.classList.add('active');
}
function loadSettingsTowns(lga) {
  const sel = document.getElementById('settings-town');
  sel.innerHTML = '<option value="">Select Town</option>';
  allTowns.filter(t => t.lga === lga).forEach(t => { sel.innerHTML += `<option value="${t.town}">${t.town}</option>`; });
}
</script>
