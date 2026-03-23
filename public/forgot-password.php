<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
$message = '';
$error   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM customers WHERE email=? AND status='active'");
    $stmt->bind_param('s',$email); $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();
    // Always show success to prevent email enumeration
    $message = 'If that email exists, a reset link has been sent.';
    if ($customer) {
        $token = generateToken();
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $upd = $db->prepare("UPDATE customers SET reset_token=?, reset_expires=? WHERE id=?");
        $upd->bind_param('ssi',$token,$expires,$customer['id']); $upd->execute();
        // In production: send email with SITE_URL/public/reset-password.php?token=$token
        // For now we skip actual email sending (requires mail configuration)
    }
}
$pageTitle = 'Forgot Password — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>
<section class="auth-section">
  <div class="container">
    <div class="auth-card" style="max-width:440px;background:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);padding:40px;margin:0 auto">
      <div style="text-align:center;margin-bottom:28px">
        <a href="<?= SITE_URL ?>/" style="font-family:var(--font-display);font-size:1.5rem;font-weight:800;color:var(--dark);text-decoration:none">🍛 TM<span style="color:var(--orange)">-Dash</span></a>
        <h2 style="margin-top:16px;margin-bottom:8px">Reset Password</h2>
        <p style="color:var(--gray-500)">Enter your email to receive a reset link</p>
      </div>
      <?php if ($message): ?><div class="flash flash-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="flash flash-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if (!$message): ?>
      <form method="POST">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <div class="form-group"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" required autofocus placeholder="your@email.com"></div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Send Reset Link</button>
      </form>
      <?php endif; ?>
      <p style="text-align:center;margin-top:20px;font-size:14px"><a href="<?= SITE_URL ?>/public/login.php">← Back to Login</a></p>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>
<style>.auth-section{min-height:80vh;display:flex;align-items:center;padding:60px 0;background:var(--gray-100)}</style>
