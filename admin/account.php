<?php
$pageTitle = 'My Account — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$adminUser = getCurrentAdmin();
$db = getDB();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $section = $_POST['section'] ?? '';

    // ── Change Password ──────────────────────────────────────
    if ($section === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!verifyPassword($current, $adminUser['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        } elseif ($new === $current) {
            $errors[] = 'New password must be different from current password.';
        } else {
            $hash = hashPassword($new);
            $stmt = $db->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->bind_param('si', $hash, $adminUser['id']);
            if ($stmt->execute()) {
                setFlash('success', '✅ Password changed successfully.');
                header('Location: ' . $_SERVER['PHP_SELF']); exit;
            } else {
                $errors[] = 'Failed to update password. Please try again.';
            }
        }
    }

    // ── Update Profile ───────────────────────────────────────
    if ($section === 'profile') {
        $name  = sanitize($_POST['name'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);

        if (!$name) { $errors[] = 'Name is required.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Valid email required.'; }
        else {
            // Check email not taken by another admin
            $check = $db->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
            $check->bind_param('si', $email, $adminUser['id']); $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $errors[] = 'That email is already used by another admin.';
            } else {
                $stmt = $db->prepare("UPDATE admins SET name = ?, email = ? WHERE id = ?");
                $stmt->bind_param('ssi', $name, $email, $adminUser['id']);
                if ($stmt->execute()) {
                    $_SESSION['admin_name'] = $name;
                    setFlash('success', '✅ Profile updated successfully.');
                    header('Location: ' . $_SERVER['PHP_SELF']); exit;
                } else {
                    $errors[] = 'Failed to update profile.';
                }
            }
        }
    }
}

// Refresh admin data after any update
$adminUser = getCurrentAdmin();
require_once __DIR__ . '/includes/header.php';
?>

<?php showFlash(); ?>
<?php if (!empty($errors)): ?>
  <div class="flash flash-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<div class="account-layout">

  <!-- ── LEFT: Profile info ───────────────────────────── -->
  <div>
    <!-- Admin Info Card -->
    <div class="card mb-3">
      <div class="card-body" style="text-align:center;padding:32px 24px">
        <div class="admin-avatar"><?= strtoupper(substr($adminUser['name'], 0, 1)) ?></div>
        <h3 style="margin-top:16px;margin-bottom:4px"><?= htmlspecialchars($adminUser['name']) ?></h3>
        <p class="text-gray text-small"><?= htmlspecialchars($adminUser['email']) ?></p>
        <span class="badge badge-orange" style="margin-top:8px"><?= ucwords(str_replace('_', ' ', $adminUser['role'])) ?></span>
        <?php if ($adminUser['last_login']): ?>
          <p class="text-gray text-xs" style="margin-top:12px">Last login: <?= formatDate($adminUser['last_login']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Update Profile -->
    <div class="card">
      <div class="card-header"><h3>👤 Update Profile</h3></div>
      <div class="card-body">
        <form method="POST" action="">
          <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
          <input type="hidden" name="section" value="profile">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control"
              value="<?= htmlspecialchars($adminUser['name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control"
              value="<?= htmlspecialchars($adminUser['email']) ?>" required>
          </div>
          <button type="submit" class="btn btn-primary btn-block" onclick="showLoading(this)">
            Save Profile
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- ── RIGHT: Change Password ───────────────────────── -->
  <div>
    <div class="card">
      <div class="card-header">
        <h3>🔒 Change Password</h3>
        <p class="text-gray text-small" style="margin-top:4px">Choose a strong password with at least 8 characters</p>
      </div>
      <div class="card-body">
        <form method="POST" action="" id="pw-form">
          <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
          <input type="hidden" name="section" value="password">

          <div class="form-group">
            <label class="form-label">Current Password</label>
            <div class="pw-input-wrap">
              <input type="password" name="current_password" id="current_password"
                class="form-control" required placeholder="Your current password"
                autocomplete="current-password">
              <button type="button" class="pw-toggle" onclick="togglePw('current_password',this)" title="Show/hide">👁</button>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">New Password</label>
            <div class="pw-input-wrap">
              <input type="password" name="new_password" id="new_password"
                class="form-control" required placeholder="At least 8 characters"
                autocomplete="new-password" oninput="checkStrength(this.value)">
              <button type="button" class="pw-toggle" onclick="togglePw('new_password',this)" title="Show/hide">👁</button>
            </div>
            <!-- Strength meter -->
            <div class="strength-wrap" id="strength-wrap" style="display:none">
              <div class="strength-bar">
                <div class="strength-fill" id="strength-fill"></div>
              </div>
              <span class="strength-label" id="strength-label"></span>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <div class="pw-input-wrap">
              <input type="password" name="confirm_password" id="confirm_password"
                class="form-control" required placeholder="Repeat new password"
                autocomplete="new-password" oninput="checkMatch()">
              <button type="button" class="pw-toggle" onclick="togglePw('confirm_password',this)" title="Show/hide">👁</button>
            </div>
            <div class="form-hint" id="match-hint"></div>
          </div>

          <!-- Password requirements checklist -->
          <div class="pw-requirements">
            <div class="pw-req" id="req-length"><span class="req-icon">○</span> At least 8 characters</div>
            <div class="pw-req" id="req-upper"><span class="req-icon">○</span> One uppercase letter</div>
            <div class="pw-req" id="req-number"><span class="req-icon">○</span> One number</div>
            <div class="pw-req" id="req-special"><span class="req-icon">○</span> One special character (!@#$...)</div>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg"
            id="pw-submit-btn" onclick="return validateForm(this)">
            🔒 Change Password
          </button>
        </form>
      </div>
    </div>

    <!-- Security tips -->
    <div class="card mt-3" style="background:var(--orange-light);box-shadow:none;border:2px solid var(--orange-muted)">
      <div class="card-body">
        <h4 style="margin-bottom:12px;color:var(--orange-dark)">🛡️ Security Tips</h4>
        <ul style="font-size:13px;color:var(--gray-700);line-height:2;padding-left:16px">
          <li>Never share your admin password with anyone</li>
          <li>Use a unique password not used on other sites</li>
          <li>Consider a password manager like Bitwarden or 1Password</li>
          <li>Change your password every 3–6 months</li>
          <li>Log out when using shared or public computers</li>
        </ul>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<style>
.account-layout {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 32px;
  align-items: start;
}
.admin-avatar {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: var(--orange);
  color: var(--white);
  font-family: var(--font-display);
  font-size: 2rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
  box-shadow: var(--shadow-orange);
}
/* Password input with toggle */
.pw-input-wrap {
  position: relative;
}
.pw-input-wrap .form-control {
  padding-right: 44px;
}
.pw-toggle {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  font-size: 16px;
  opacity: 0.5;
  transition: var(--transition);
  padding: 4px;
}
.pw-toggle:hover { opacity: 1; }

/* Strength meter */
.strength-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 8px;
}
.strength-bar {
  flex: 1;
  height: 6px;
  background: var(--gray-100);
  border-radius: 100px;
  overflow: hidden;
}
.strength-fill {
  height: 100%;
  border-radius: 100px;
  width: 0%;
  transition: width 0.3s, background 0.3s;
}
.strength-label {
  font-size: 12px;
  font-weight: 700;
  min-width: 60px;
}

/* Requirements checklist */
.pw-requirements {
  background: var(--gray-100);
  border-radius: var(--radius-sm);
  padding: 14px 16px;
  margin-bottom: 20px;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
}
.pw-req {
  font-size: 12px;
  color: var(--gray-500);
  display: flex;
  align-items: center;
  gap: 6px;
  transition: var(--transition);
}
.pw-req.met {
  color: var(--green);
}
.req-icon {
  font-size: 14px;
  font-weight: 800;
}

@media (max-width: 900px) {
  .account-layout { grid-template-columns: 1fr; }
}
</style>

<script>
function togglePw(id, btn) {
  const input = document.getElementById(id);
  const isText = input.type === 'text';
  input.type = isText ? 'password' : 'text';
  btn.style.opacity = isText ? '0.5' : '1';
}

function checkStrength(val) {
  const wrap = document.getElementById('strength-wrap');
  const fill = document.getElementById('strength-fill');
  const label = document.getElementById('strength-label');
  wrap.style.display = val.length ? 'flex' : 'none';

  const checks = {
    length:  val.length >= 8,
    upper:   /[A-Z]/.test(val),
    number:  /[0-9]/.test(val),
    special: /[^A-Za-z0-9]/.test(val),
  };

  // Update requirement icons
  updateReq('req-length',  checks.length);
  updateReq('req-upper',   checks.upper);
  updateReq('req-number',  checks.number);
  updateReq('req-special', checks.special);

  const score = Object.values(checks).filter(Boolean).length;
  const colors = ['#EF4444','#F97316','#EAB308','#22C55E'];
  const labels = ['Weak','Fair','Good','Strong'];
  const pcts   = ['25%','50%','75%','100%'];
  const idx = Math.max(0, score - 1);

  fill.style.width      = val.length ? pcts[idx] : '0%';
  fill.style.background = colors[idx];
  label.textContent     = val.length ? labels[idx] : '';
  label.style.color     = colors[idx];
}

function updateReq(id, met) {
  const el = document.getElementById(id);
  el.classList.toggle('met', met);
  el.querySelector('.req-icon').textContent = met ? '✓' : '○';
}

function checkMatch() {
  const pw  = document.getElementById('new_password').value;
  const cpw = document.getElementById('confirm_password').value;
  const hint = document.getElementById('match-hint');
  if (!cpw) { hint.textContent = ''; return; }
  if (pw === cpw) {
    hint.textContent = '✓ Passwords match';
    hint.style.color = 'var(--green)';
  } else {
    hint.textContent = '✗ Passwords do not match';
    hint.style.color = 'var(--red)';
  }
}

function validateForm(btn) {
  const pw  = document.getElementById('new_password').value;
  const cpw = document.getElementById('confirm_password').value;
  if (pw.length < 8) { showToast('Password must be at least 8 characters', 'error'); return false; }
  if (pw !== cpw)    { showToast('Passwords do not match', 'error'); return false; }
  showLoading(btn);
  return true;
}
</script>
