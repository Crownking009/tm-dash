<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireCustomerLogin();
$customer = getCurrentCustomer();
$db = getDB();
$towns = getAllTowns();
$lgas  = getAllLGAs();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $section = $_POST['section'] ?? '';
    if ($section === 'profile') {
        $name    = sanitize($_POST['name'] ?? '');
        $phone   = sanitize($_POST['phone'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $town    = sanitize($_POST['town'] ?? '');
        $lga     = sanitize($_POST['lga'] ?? '');
        if (!$name) { $errors[] = 'Name required.'; }
        else {
            $stmt = $db->prepare("UPDATE customers SET name=?,phone=?,address=?,town=?,lga=? WHERE id=?");
            $stmt->bind_param('sssssi',$name,$phone,$address,$town,$lga,$customer['id']);
            if ($stmt->execute()) {
                $_SESSION['customer_name'] = $name;
                if ($town) { $_SESSION['customer_town']=$town; $_SESSION['customer_lga']=$lga; }
                setFlash('success','Profile updated.'); header('Location: '.$_SERVER['PHP_SELF']); exit;
            } else { $errors[] = 'Update failed.'; }
        }
    } elseif ($section === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!verifyPassword($current, $customer['password'])) { $errors[] = 'Current password incorrect.'; }
        elseif (strlen($new) < 6) { $errors[] = 'Password min 6 characters.'; }
        elseif ($new !== $confirm) { $errors[] = 'Passwords don\'t match.'; }
        else {
            $hash = hashPassword($new);
            $db->prepare("UPDATE customers SET password=? WHERE id=?")->bind_param('si',$hash,$customer['id']);
            $upd = $db->prepare("UPDATE customers SET password=? WHERE id=?"); $upd->bind_param('si',$hash,$customer['id']); $upd->execute();
            setFlash('success','Password changed.'); header('Location: '.$_SERVER['PHP_SELF']); exit;
        }
    }
}
$customer = getCurrentCustomer();
$pageTitle = 'My Profile — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>
<section class="section" style="padding-top:40px">
  <div class="container">
    <?php showFlash(); ?>
    <?php if ($errors): ?><div class="flash flash-error"><?= implode('<br>',array_map('htmlspecialchars',$errors)) ?></div><?php endif; ?>
    <div class="dash-public-layout">
      <aside class="dash-public-sidebar">
        <div class="dash-pub-card">
          <div class="dash-pub-avatar"><?= strtoupper(substr($customer['name'],0,1)) ?></div>
          <h4><?= htmlspecialchars($customer['name']) ?></h4>
          <p class="text-gray text-small"><?= htmlspecialchars($customer['email']) ?></p>
          <hr class="divider">
          <nav class="dash-pub-nav">
            <a href="<?= SITE_URL ?>/public/dashboard.php">📋 My Orders</a>
            <a href="<?= SITE_URL ?>/public/profile.php" class="active">👤 Profile</a>
            <a href="<?= SITE_URL ?>/public/logout.php" class="text-danger">🚪 Logout</a>
          </nav>
        </div>
      </aside>
      <div>
        <div class="card mb-3">
          <div class="card-header"><h3>👤 Edit Profile</h3></div>
          <div class="card-body">
            <form method="POST">
              <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
              <input type="hidden" name="section" value="profile">
              <div class="grid-2">
                <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" value="<?= htmlspecialchars($customer['name']) ?>" required></div>
                <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($customer['phone']??'') ?>"></div>
                <div class="form-group" style="grid-column:1/-1"><label class="form-label">Delivery Address</label><input type="text" name="address" class="form-control" value="<?= htmlspecialchars($customer['address']??'') ?>" placeholder="Your street address"></div>
                <div class="form-group">
                  <label class="form-label">LGA</label>
                  <select name="lga" class="form-control" onchange="loadProfileTowns(this.value)">
                    <option value="">Select LGA</option>
                    <?php foreach ($lgas as $l): ?><option value="<?= htmlspecialchars($l['lga']) ?>" <?= $customer['lga']===$l['lga']?'selected':'' ?>><?= htmlspecialchars($l['lga']) ?></option><?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label">Town</label>
                  <select name="town" class="form-control" id="profile-town">
                    <option value="">Select Town</option>
                    <?php foreach ($towns as $t): ?><option value="<?= htmlspecialchars($t['town']) ?>" <?= $customer['town']===$t['town']?'selected':'' ?>><?= htmlspecialchars($t['town']) ?></option><?php endforeach; ?>
                  </select>
                </div>
              </div>
              <button type="submit" class="btn btn-primary" onclick="showLoading(this)">Save Profile</button>
            </form>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3>🔒 Change Password</h3></div>
          <div class="card-body">
            <form method="POST" style="max-width:400px">
              <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
              <input type="hidden" name="section" value="password">
              <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
              <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
              <div class="form-group"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
              <button type="submit" class="btn btn-primary" onclick="showLoading(this)">Change Password</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>
<style>
.dash-public-layout{display:grid;grid-template-columns:240px 1fr;gap:32px;align-items:start}
.dash-pub-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;text-align:center;position:sticky;top:90px}
.dash-pub-avatar{width:64px;height:64px;background:var(--orange);color:var(--white);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:800;margin:0 auto 12px}
.dash-pub-nav{text-align:left;margin-top:16px;display:flex;flex-direction:column;gap:4px}
.dash-pub-nav a{display:block;padding:10px 14px;border-radius:var(--radius-sm);font-size:14px;font-weight:600;color:var(--dark);text-decoration:none;transition:var(--transition)}
.dash-pub-nav a:hover,.dash-pub-nav a.active{background:var(--orange-light);color:var(--orange-dark)}
@media(max-width:900px){.dash-public-layout{grid-template-columns:1fr}.dash-pub-card{position:static}}
</style>
<script>
const allTowns = <?= json_encode($towns) ?>;
function loadProfileTowns(lga) {
  const sel = document.getElementById('profile-town');
  sel.innerHTML = '<option value="">Select Town</option>';
  allTowns.filter(t=>t.lga===lga).forEach(t=>{sel.innerHTML+=`<option value="${t.town}">${t.town}</option>`;});
}
</script>
