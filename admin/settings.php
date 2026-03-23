<?php
$pageTitle = 'Settings — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $fields = ['site_name','site_tagline','site_email','site_phone','commission_rate','min_withdrawal','paystack_public','paystack_secret','whatsapp_number','facebook_url','instagram_url','twitter_url','maintenance_mode'];
    foreach ($fields as $f) {
        if (isset($_POST[$f])) setSetting($f, sanitize($_POST[$f]));
    }
    setFlash('success', 'Settings saved successfully.');
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}
require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>
<form method="POST" action="">
  <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
  <div class="grid-2">
    <div class="card">
      <div class="card-header"><h3>🌐 Site Information</h3></div>
      <div class="card-body">
        <div class="form-group"><label class="form-label">Site Name</label><input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars(getSetting('site_name')?:'TM-Dash') ?>"></div>
        <div class="form-group"><label class="form-label">Tagline</label><input type="text" name="site_tagline" class="form-control" value="<?= htmlspecialchars(getSetting('site_tagline')?:'Order Food Fast in Ogun State') ?>"></div>
        <div class="form-group"><label class="form-label">Contact Email</label><input type="email" name="site_email" class="form-control" value="<?= htmlspecialchars(getSetting('site_email')?:'admin@tm-dash.com') ?>"></div>
        <div class="form-group"><label class="form-label">Contact Phone</label><input type="text" name="site_phone" class="form-control" value="<?= htmlspecialchars(getSetting('site_phone')?:'') ?>"></div>
        <div class="form-group"><label class="form-label">WhatsApp Number</label><input type="text" name="whatsapp_number" class="form-control" value="<?= htmlspecialchars(getSetting('whatsapp_number')?:'') ?>" placeholder="+234..."></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><h3>💰 Business Settings</h3></div>
      <div class="card-body">
        <div class="form-group">
          <label class="form-label">Commission Rate (%)</label>
          <input type="number" name="commission_rate" class="form-control" value="<?= htmlspecialchars(getSetting('commission_rate')?:'30') ?>" min="1" max="50">
          <div class="form-hint">Platform takes this % from each order total. Vendors receive the rest.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Minimum Withdrawal (₦)</label>
          <input type="number" name="min_withdrawal" class="form-control" value="<?= htmlspecialchars(getSetting('min_withdrawal')?:'1000') ?>" min="100">
        </div>
        <div class="form-group">
          <label class="form-label">Maintenance Mode</label>
          <select name="maintenance_mode" class="form-control">
            <option value="0" <?= getSetting('maintenance_mode')==='0'?'selected':'' ?>>Off — Site is live</option>
            <option value="1" <?= getSetting('maintenance_mode')==='1'?'selected':'' ?>>On — Show maintenance page</option>
          </select>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><h3>💳 Paystack API Keys</h3></div>
      <div class="card-body">
        <div class="flash flash-info" style="margin-bottom:16px">Get your keys from <a href="https://dashboard.paystack.com" target="_blank">dashboard.paystack.com</a></div>
        <div class="form-group"><label class="form-label">Public Key</label><input type="text" name="paystack_public" class="form-control" value="<?= htmlspecialchars(getSetting('paystack_public')?:'') ?>" placeholder="pk_live_..."></div>
        <div class="form-group"><label class="form-label">Secret Key</label><input type="password" name="paystack_secret" class="form-control" value="<?= htmlspecialchars(getSetting('paystack_secret')?:'') ?>" placeholder="sk_live_..."></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><h3>📱 Social Links</h3></div>
      <div class="card-body">
        <div class="form-group"><label class="form-label">Facebook URL</label><input type="url" name="facebook_url" class="form-control" value="<?= htmlspecialchars(getSetting('facebook_url')?:'') ?>" placeholder="https://facebook.com/..."></div>
        <div class="form-group"><label class="form-label">Instagram URL</label><input type="url" name="instagram_url" class="form-control" value="<?= htmlspecialchars(getSetting('instagram_url')?:'') ?>" placeholder="https://instagram.com/..."></div>
        <div class="form-group"><label class="form-label">Twitter/X URL</label><input type="url" name="twitter_url" class="form-control" value="<?= htmlspecialchars(getSetting('twitter_url')?:'') ?>" placeholder="https://twitter.com/..."></div>
      </div>
    </div>
  </div>
  <div style="margin-top:24px;text-align:right">
    <button type="submit" class="btn btn-primary btn-lg" onclick="showLoading(this)">💾 Save All Settings</button>
  </div>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
