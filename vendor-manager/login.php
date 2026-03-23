<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (isVendorManagerLoggedIn()) { header('Location: ' . SITE_URL . '/vendor-manager/dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $email    = filter_var(trim($_POST['email']??''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM vendor_managers WHERE email=? AND status='active'");
        $stmt->bind_param('s',$email); $stmt->execute();
        $vm = $stmt->get_result()->fetch_assoc();
        if ($vm && verifyPassword($password, $vm['password'])) {
            $_SESSION['vm_id']   = $vm['id'];
            $_SESSION['vm_name'] = $vm['name'];
            $db->prepare("UPDATE vendor_managers SET last_login=NOW() WHERE id=?")->bind_param('i',$vm['id']);
            $upd = $db->prepare("UPDATE vendor_managers SET last_login=NOW() WHERE id=?");
            $upd->bind_param('i',$vm['id']); $upd->execute();
            header('Location: ' . SITE_URL . '/vendor-manager/dashboard.php'); exit;
        } else { $error = 'Incorrect email or password.'; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vendor Manager Login — TM-Dash</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body style="background:var(--dark);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px">
<div style="background:var(--white);border-radius:var(--radius-lg);padding:40px;width:100%;max-width:420px;box-shadow:var(--shadow-lg)">
  <div style="text-align:center;margin-bottom:32px">
    <div style="font-size:40px;margin-bottom:12px">🍛</div>
    <h2 style="margin-bottom:4px">Vendor Manager Login</h2>
    <p style="color:var(--gray-500);font-size:14px">TM-Dash Vendor Manager Portal</p>
  </div>
  <?php if ($error): ?><div class="flash flash-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="POST">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required autofocus></div>
    <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
    <button type="submit" class="btn btn-primary btn-block btn-lg">Login</button>
  </form>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
