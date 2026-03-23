<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (isVendorLoggedIn()) { header('Location: ' . SITE_URL . '/vendor/dashboard.php'); exit; }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) { $errors[] = 'Invalid request.'; }
    else {
        $name     = sanitize($_POST['name'] ?? '');
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $phone    = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $address  = sanitize($_POST['address'] ?? '');
        $town     = sanitize($_POST['town'] ?? '');
        $lga      = sanitize($_POST['lga'] ?? '');
        $desc     = sanitize($_POST['description'] ?? '');
        if (strlen($name) < 2) $errors[] = 'Restaurant name required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
        if (!$phone) $errors[] = 'Phone number required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
        if (!$lga || !$town) $errors[] = 'Location required.';
        if (empty($errors)) {
            $db = getDB();
            $check = $db->prepare("SELECT id FROM vendors WHERE email=?");
            $check->bind_param('s',$email); $check->execute();
            if ($check->get_result()->num_rows > 0) { $errors[] = 'Email already registered.'; }
            else {
                $hash = hashPassword($password);
                $stmt = $db->prepare("INSERT INTO vendors (name,email,phone,password,address,town,lga,description,status) VALUES (?,?,?,?,?,?,?,?,'pending')");
                $stmt->bind_param('ssssssss',$name,$email,$phone,$hash,$address,$town,$lga,$desc);
                if ($stmt->execute()) {
                    $vid = $db->insert_id;
                    $_SESSION['vendor_id'] = $vid; $_SESSION['vendor_name'] = $name;
                    sendNotification('admin', 1, 'New Vendor Registration', "{$name} registered and awaiting approval.", 'vendor', $vid);
                    setFlash('success', 'Registration successful! Your application is pending review. We'll notify you once approved.');
                    header('Location: ' . SITE_URL . '/vendor/dashboard.php'); exit;
                } else { $errors[] = 'Registration failed. Try again.'; }
            }
        }
    }
}
$towns = getAllTowns(); $lgas = getAllLGAs();
$pageTitle = 'Register Your Restaurant — TM-Dash';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <script>window.SITE_URL='<?= SITE_URL ?>';window.CSRF_TOKEN='<?= csrfToken() ?>';</script>
</head>
<body style="background:var(--gray-100);padding:40px 20px">
<div style="max-width:680px;margin:0 auto">
  <div style="text-align:center;margin-bottom:32px">
    <a href="<?= SITE_URL ?>/" style="font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:var(--dark);text-decoration:none">🍛 TM<span style="color:var(--orange)">-Dash</span></a>
    <h2 style="margin-top:16px;margin-bottom:8px">List Your Restaurant</h2>
    <p style="color:var(--gray-500)">Join TM-Dash and reach hungry customers across Ogun State</p>
  </div>
  <?php if ($errors): ?><div class="flash flash-error"><?= implode('<br>',array_map('htmlspecialchars',$errors)) ?></div><?php endif; ?>
  <div class="card">
    <div class="card-body">
      <form method="POST" action="">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <h3 style="margin-bottom:20px">Restaurant Information</h3>
        <div class="grid-2">
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Restaurant Name *</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name']??'') ?>" required placeholder="Your restaurant's name">
          </div>
          <div class="form-group">
            <label class="form-label">Email Address *</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number *</label>
            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone']??'') ?>" required>
          </div>
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Restaurant Address</label>
            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($_POST['address']??'') ?>" placeholder="Street address">
          </div>
          <div class="form-group">
            <label class="form-label">LGA *</label>
            <select name="lga" class="form-control" id="reg-lga" onchange="loadTowns(this.value)" required>
              <option value="">Select LGA</option>
              <?php foreach ($lgas as $l): ?><option value="<?= htmlspecialchars($l['lga']) ?>" <?= ($_POST['lga']??'')===$l['lga']?'selected':'' ?>><?= htmlspecialchars($l['lga']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Town *</label>
            <select name="town" class="form-control" id="reg-town" required>
              <option value="">Select Town</option>
              <?php foreach ($towns as $t): ?><option value="<?= htmlspecialchars($t['town']) ?>" <?= ($_POST['town']??'')===$t['town']?'selected':'' ?>><?= htmlspecialchars($t['town']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">About Your Restaurant</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Tell customers what makes your restaurant special..."><?= htmlspecialchars($_POST['description']??'') ?></textarea>
          </div>
        </div>
        <hr class="divider">
        <h3 style="margin-bottom:20px">Account Password</h3>
        <div class="grid-2">
          <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" required minlength="6"></div>
          <div class="form-group"><label class="form-label">Confirm Password *</label><input type="password" name="confirm_password" class="form-control" required></div>
        </div>
        <div class="form-group">
          <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer">
            <input type="checkbox" name="agree" required style="margin-top:3px;flex-shrink:0">
            <span style="font-size:13px">I agree to TM-Dash's <a href="<?= SITE_URL ?>/public/terms.php" target="_blank">Terms of Service</a>. I understand my restaurant will be reviewed before going live.</span>
          </label>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" onclick="showLoading(this)">Submit Application</button>
      </form>
    </div>
  </div>
  <p style="text-align:center;margin-top:16px;font-size:14px">Already registered? <a href="<?= SITE_URL ?>/vendor/login.php">Login here</a></p>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<script>
const allTowns = <?= json_encode($towns) ?>;
function loadTowns(lga) {
  const sel = document.getElementById('reg-town');
  sel.innerHTML = '<option value="">Select Town</option>';
  allTowns.filter(t => t.lga === lga).forEach(t => { sel.innerHTML += `<option value="${t.town}">${t.town}</option>`; });
}
</script>
</body>
</html>
