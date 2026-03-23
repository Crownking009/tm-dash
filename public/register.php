<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (isCustomerLoggedIn()) { header('Location: ' . SITE_URL . '/public/dashboard.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) { $errors[] = 'Invalid request.'; }
    else {
        $name     = sanitize($_POST['name'] ?? '');
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $phone    = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $town     = sanitize($_POST['town'] ?? '');
        $lga      = sanitize($_POST['lga'] ?? '');

        if (strlen($name) < 2) $errors[] = 'Full name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $db = getDB();
            $check = $db->prepare("SELECT id FROM customers WHERE email=?");
            $check->bind_param('s', $email);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $hash = hashPassword($password);
                $stmt = $db->prepare("INSERT INTO customers (name,email,phone,password,town,lga) VALUES (?,?,?,?,?,?)");
                $stmt->bind_param('ssssss', $name, $email, $phone, $hash, $town, $lga);
                if ($stmt->execute()) {
                    $customerId = $db->insert_id;
                    $_SESSION['customer_id'] = $customerId;
                    $_SESSION['customer_name'] = $name;
                    if ($town) { $_SESSION['customer_town'] = $town; $_SESSION['customer_lga'] = $lga; }
                    setFlash('success', 'Welcome to TM-Dash, ' . $name . '! Start ordering now.');
                    $redirect = $_GET['redirect'] ?? SITE_URL . '/public/dashboard.php';
                    header('Location: ' . $redirect); exit;
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
$towns = getAllTowns();
$lgas  = getAllLGAs();
$pageTitle = 'Create Account — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>

<section class="auth-section">
  <div class="container">
    <div class="auth-card">
      <div class="auth-header">
        <a href="<?= SITE_URL ?>/" class="auth-logo">🍛 TM<span>-Dash</span></a>
        <h2>Create Account</h2>
        <p>Join thousands ordering food across Ogun State</p>
      </div>
      <?php showFlash(); ?>
      <?php if ($errors): ?>
        <div class="flash flash-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
      <?php endif; ?>
      <form method="POST" action="">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name']??'') ?>" required placeholder="e.g. Adaeze Okafor">
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone']??'') ?>" placeholder="e.g. 08012345678">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address *</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email']??'') ?>" required placeholder="your@email.com">
        </div>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Password *</label>
            <input type="password" name="password" class="form-control" required placeholder="Min. 6 characters">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password *</label>
            <input type="password" name="confirm_password" class="form-control" required placeholder="Repeat password">
          </div>
        </div>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Your LGA</label>
            <select name="lga" class="form-control" id="reg-lga" onchange="loadTowns(this.value)">
              <option value="">Select LGA</option>
              <?php foreach ($lgas as $l): ?>
                <option value="<?= htmlspecialchars($l['lga']) ?>" <?= ($_POST['lga']??'')===$l['lga']?'selected':'' ?>><?= htmlspecialchars($l['lga']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Your Town</label>
            <select name="town" class="form-control" id="reg-town">
              <option value="">Select Town</option>
              <?php foreach ($towns as $t): ?>
                <option value="<?= htmlspecialchars($t['town']) ?>" <?= ($_POST['town']??'')===$t['town']?'selected':'' ?>><?= htmlspecialchars($t['town']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group" style="display:flex;align-items:flex-start;gap:10px">
          <input type="checkbox" id="terms" name="terms" required style="margin-top:3px;flex-shrink:0">
          <label for="terms" style="font-size:13px;cursor:pointer">I agree to the <a href="<?= SITE_URL ?>/public/terms.php" target="_blank">Terms of Service</a> and <a href="<?= SITE_URL ?>/public/privacy.php" target="_blank">Privacy Policy</a></label>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" onclick="showLoading(this)">Create Account</button>
      </form>
      <p class="auth-switch">Already have an account? <a href="<?= SITE_URL ?>/public/login.php">Login here</a></p>
      <div class="auth-divider"><span>or register as</span></div>
      <a href="<?= SITE_URL ?>/vendor/register.php" class="btn btn-secondary btn-block">🏪 Register Your Restaurant</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>
<style>
.auth-section{min-height:80vh;display:flex;align-items:center;padding:60px 0;background:var(--gray-100)}
.auth-card{background:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);padding:40px;max-width:600px;margin:0 auto;width:100%}
.auth-header{text-align:center;margin-bottom:32px}
.auth-logo{font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:var(--dark);text-decoration:none;display:inline-block;margin-bottom:16px}
.auth-logo span{color:var(--orange)}
.auth-header h2{margin-bottom:8px}
.auth-header p{color:var(--gray-500)}
.auth-switch{text-align:center;margin-top:20px;font-size:14px}
.auth-divider{display:flex;align-items:center;gap:12px;margin:20px 0;color:var(--gray-500);font-size:13px}
.auth-divider::before,.auth-divider::after{content:'';flex:1;height:1px;background:var(--gray-100)}
@media(max-width:600px){.auth-card{padding:24px;border-radius:var(--radius)}.grid-2{grid-template-columns:1fr}}
</style>
<script>
const allTowns = <?= json_encode($towns) ?>;
function loadTowns(lga) {
  const sel = document.getElementById('reg-town');
  sel.innerHTML = '<option value="">Select Town</option>';
  allTowns.filter(t => t.lga === lga).forEach(t => {
    sel.innerHTML += `<option value="${t.town}">${t.town}</option>`;
  });
}
</script>
