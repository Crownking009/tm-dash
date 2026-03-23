<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (isCustomerLoggedIn()) { header('Location: ' . SITE_URL . '/public/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM customers WHERE email=? AND status='active'");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $customer = $stmt->get_result()->fetch_assoc();
        if ($customer && verifyPassword($password, $customer['password'])) {
            $_SESSION['customer_id'] = $customer['id'];
            $_SESSION['customer_name'] = $customer['name'];
            if ($customer['town']) { $_SESSION['customer_town'] = $customer['town']; $_SESSION['customer_lga'] = $customer['lga']; }
            $redirect = $_GET['redirect'] ?? SITE_URL . '/public/dashboard.php';
            header('Location: ' . $redirect); exit;
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}
$pageTitle = 'Login — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>
<section class="auth-section">
  <div class="container">
    <div class="auth-card" style="max-width:460px">
      <div class="auth-header">
        <a href="<?= SITE_URL ?>/" class="auth-logo">🍛 TM<span>-Dash</span></a>
        <h2>Welcome Back!</h2>
        <p>Login to order your favourite food</p>
      </div>
      <?php showFlash(); ?>
      <?php if ($error): ?><div class="flash flash-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="POST" action="">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email']??'') ?>" required placeholder="your@email.com" autofocus>
        </div>
        <div class="form-group">
          <label class="form-label" style="display:flex;justify-content:space-between">
            <span>Password</span>
            <a href="<?= SITE_URL ?>/public/forgot-password.php" style="font-size:12px;font-weight:400">Forgot password?</a>
          </label>
          <input type="password" name="password" class="form-control" required placeholder="Your password">
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" onclick="showLoading(this)">Login</button>
      </form>
      <p class="auth-switch">Don't have an account? <a href="<?= SITE_URL ?>/public/register.php">Sign up free</a></p>
      <div class="auth-divider"><span>restaurant?</span></div>
      <a href="<?= SITE_URL ?>/vendor/login.php" class="btn btn-secondary btn-block">🏪 Restaurant Login</a>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>
<style>
.auth-section{min-height:80vh;display:flex;align-items:center;padding:60px 0;background:var(--gray-100)}
.auth-card{background:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);padding:40px;margin:0 auto;width:100%}
.auth-header{text-align:center;margin-bottom:32px}
.auth-logo{font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:var(--dark);text-decoration:none;display:inline-block;margin-bottom:16px}
.auth-logo span{color:var(--orange)}
.auth-header h2{margin-bottom:8px}.auth-header p{color:var(--gray-500)}
.auth-switch{text-align:center;margin-top:20px;font-size:14px}
.auth-divider{display:flex;align-items:center;gap:12px;margin:20px 0;color:var(--gray-500);font-size:13px}
.auth-divider::before,.auth-divider::after{content:'';flex:1;height:1px;background:var(--gray-100)}
</style>
