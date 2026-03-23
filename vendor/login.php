<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (isVendorLoggedIn()) { header('Location: ' . SITE_URL . '/vendor/dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM vendors WHERE email=?");
        $stmt->bind_param('s', $email); $stmt->execute();
        $vendor = $stmt->get_result()->fetch_assoc();
        if ($vendor && verifyPassword($password, $vendor['password'])) {
            if ($vendor['status'] === 'rejected') { $error = 'Your application was rejected. Contact support.'; }
            else {
                $_SESSION['vendor_id'] = $vendor['id'];
                $_SESSION['vendor_name'] = $vendor['name'];
                $db->prepare("UPDATE vendors SET last_login=NOW() WHERE id=?")->bind_param('i',$vendor['id']);
                $db->prepare("UPDATE vendors SET last_login=NOW() WHERE id=?")->execute();
                $upd = $db->prepare("UPDATE vendors SET last_login=NOW() WHERE id=?");
                $upd->bind_param('i',$vendor['id']); $upd->execute();
                header('Location: ' . SITE_URL . '/vendor/dashboard.php'); exit;
            }
        } else { $error = 'Incorrect email or password.'; }
    }
}
$pageTitle = 'Vendor Login — TM-Dash';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body style="background:var(--gray-100);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 20px">
<div class="auth-card" style="max-width:440px;background:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);padding:40px;width:100%">
  <div style="text-align:center;margin-bottom:32px">
    <a href="<?= SITE_URL ?>/" style="font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:var(--dark);text-decoration:none">🍛 TM<span style="color:var(--orange)">-Dash</span></a>
    <h2 style="margin-top:16px;margin-bottom:8px">Restaurant Login</h2>
    <p style="color:var(--gray-500)">Access your vendor dashboard</p>
  </div>
  <?php if ($error): ?><div class="flash flash-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="POST" action="">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <div class="form-group"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email']??'') ?>" required autofocus></div>
    <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
    <button type="submit" class="btn btn-primary btn-block btn-lg">Login to Dashboard</button>
  </form>
  <p style="text-align:center;margin-top:20px;font-size:14px">Don't have a restaurant account? <a href="<?= SITE_URL ?>/vendor/register.php">Register here</a></p>
  <p style="text-align:center;margin-top:8px;font-size:14px;color:var(--gray-500)">Customer? <a href="<?= SITE_URL ?>/public/login.php">Login here</a></p>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
