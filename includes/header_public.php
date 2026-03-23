<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
$cartCount = getCartCount();
$customer = isCustomerLoggedIn() ? getCurrentCustomer() : null;
$pageTitle = $pageTitle ?? 'TM-Dash — Order Food Fast in Ogun State';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="Order food online from the best restaurants in Ogun State. Fast delivery, great food — TM-Dash.">
  <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png" type="image/png">
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
  <script>
    window.SITE_URL = '<?= SITE_URL ?>';
    window.CSRF_TOKEN = '<?= csrfToken() ?>';
    window.PAYSTACK_PUBLIC_KEY = '<?= PAYSTACK_PUBLIC_KEY ?>';
    window.IS_LOGGED_IN = <?= isCustomerLoggedIn() ? 'true' : 'false' ?>;
  </script>
</head>
<body>

<!-- NAVBAR -->
<header class="navbar" id="navbar">
  <div class="container">
    <div class="nav-inner">

      <!-- Logo -->
      <a href="<?= SITE_URL ?>/" class="nav-logo">
        <span class="logo-icon">🍛</span>
        <span class="logo-text">TM<span>-Dash</span></span>
      </a>

      <!-- Location Picker -->
      <div class="nav-location" id="location-picker">
        <span class="loc-icon">📍</span>
        <span class="loc-text" id="loc-display">
          <?php
            if (isset($_SESSION['customer_town'])) {
              echo htmlspecialchars($_SESSION['customer_town']);
            } else {
              echo 'Pick Location';
            }
          ?>
        </span>
        <span class="loc-arrow">▾</span>
        <div class="location-dropdown" id="location-dropdown">
          <div class="loc-drop-header">
            <strong>Set your location</strong>
            <button onclick="detectAndSetLocation()" class="btn btn-sm btn-primary" id="gps-btn">
              📍 Use GPS
            </button>
          </div>
          <div class="loc-drop-search">
            <input type="text" placeholder="Search town..." id="loc-search" class="form-control" oninput="filterLocations(this.value)">
          </div>
          <div class="loc-list" id="loc-list">
            <?php
              $towns = getAllTowns();
              foreach ($towns as $t) {
                $selected = (isset($_SESSION['customer_town']) && $_SESSION['customer_town'] === $t['town']) ? 'selected' : '';
                echo "<div class='loc-item {$selected}' onclick='setLocation(\"{$t['town']}\",\"{$t['lga']}\")'>
                  <span>{$t['town']}</span>
                  <small>{$t['lga']}</small>
                </div>";
              }
            ?>
          </div>
        </div>
      </div>

      <!-- Search -->
      <div class="nav-search">
        <form action="<?= SITE_URL ?>/public/search.php" method="GET">
          <div class="search-wrap">
            <span class="search-icon">🔍</span>
            <input type="search" name="q" placeholder="Search food or restaurant..." class="form-control" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" autocomplete="off" id="global-search">
            <button type="submit" class="search-btn">Search</button>
          </div>
        </form>
      </div>

      <!-- Nav Actions -->
      <div class="nav-actions">
        <!-- Cart -->
        <button onclick="openCart()" class="nav-cart-btn" aria-label="Cart">
          <span class="cart-icon">🛒</span>
          <span class="cart-badge" style="display:<?= $cartCount > 0 ? 'flex' : 'none' ?>"><?= $cartCount ?></span>
        </button>

        <!-- User Menu -->
        <?php if ($customer): ?>
        <div class="nav-user" id="user-menu-btn">
          <div class="user-avatar"><?= strtoupper(substr($customer['name'], 0, 1)) ?></div>
          <span class="user-name"><?= htmlspecialchars(explode(' ', $customer['name'])[0]) ?></span>
          <span>▾</span>
          <div class="user-dropdown">
            <a href="<?= SITE_URL ?>/public/dashboard.php">📋 My Orders</a>
            <a href="<?= SITE_URL ?>/public/profile.php">👤 Profile</a>
            <div class="drop-divider"></div>
            <a href="<?= SITE_URL ?>/public/logout.php" class="text-danger">🚪 Logout</a>
          </div>
        </div>
        <?php else: ?>
        <a href="<?= SITE_URL ?>/public/login.php" class="btn btn-outline btn-sm">Login</a>
        <a href="<?= SITE_URL ?>/public/register.php" class="btn btn-primary btn-sm">Sign Up</a>
        <?php endif; ?>

        <!-- Mobile Menu Toggle -->
        <button class="mobile-menu-btn" id="mobile-menu-btn" aria-label="Menu">
          <span></span><span></span><span></span>
        </button>
      </div>

    </div>
  </div>
</header>

<!-- CART SIDEBAR -->
<div class="cart-overlay" id="cart-overlay"></div>
<div class="cart-sidebar" id="cart-sidebar">
  <div class="cart-header">
    <h3>🛒 Your Cart</h3>
    <button onclick="closeCart()" class="modal-close">✕</button>
  </div>
  <div class="cart-items" id="cart-items-body">
    <div class="empty-state">
      <div class="icon">🛒</div>
      <p>Your cart is empty</p>
    </div>
  </div>
  <div id="cart-footer"></div>
</div>

<!-- CLEAR CART MODAL -->
<div class="modal-backdrop" id="clear-cart-modal">
  <div class="modal">
    <div class="modal-header">
      <h3>Start New Cart?</h3>
      <button class="modal-close">✕</button>
    </div>
    <div class="modal-body">
      <p>Your cart has items from another restaurant. Starting a new order from <strong class="vendor-name"></strong> will clear your current cart.</p>
    </div>
    <div class="modal-footer">
      <button onclick="closeModal('clear-cart-modal')" class="btn btn-secondary">Keep Current Cart</button>
      <button onclick="confirmClearCart()" class="btn btn-primary">Start New Cart</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>

<style>
/* NAVBAR */
.navbar {
  background: var(--white);
  position: sticky;
  top: 0;
  z-index: 200;
  box-shadow: 0 2px 16px rgba(0,0,0,0.06);
  transition: var(--transition);
}
.navbar.scrolled { box-shadow: 0 4px 24px rgba(0,0,0,0.1); }
.nav-inner { display: flex; align-items: center; gap: 16px; height: 68px; }
.nav-logo { display: flex; align-items: center; gap: 8px; text-decoration: none; flex-shrink: 0; }
.logo-icon { font-size: 24px; }
.logo-text { font-family: var(--font-display); font-size: 1.3rem; font-weight: 800; color: var(--dark); }
.logo-text span { color: var(--orange); }
.nav-search { flex: 1; max-width: 440px; }
.search-wrap { position: relative; display: flex; align-items: center; }
.search-icon { position: absolute; left: 14px; font-size: 16px; z-index: 1; }
.search-wrap .form-control { padding-left: 40px; padding-right: 90px; border-radius: 100px; background: var(--gray-100); border-color: var(--gray-100); }
.search-wrap .form-control:focus { background: var(--white); border-color: var(--orange); }
.search-btn { position: absolute; right: 4px; background: var(--orange); color: var(--white); border: none; border-radius: 100px; padding: 7px 16px; font-size: 13px; font-weight: 600; cursor: pointer; }
/* Location */
.nav-location { position: relative; display: flex; align-items: center; gap: 6px; cursor: pointer; padding: 8px 12px; border-radius: var(--radius-sm); border: 2px solid var(--gray-100); font-size: 13px; font-weight: 600; flex-shrink: 0; user-select: none; }
.nav-location:hover { border-color: var(--orange); }
.loc-icon { font-size: 14px; }
.loc-text { max-width: 120px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.location-dropdown { position: absolute; top: calc(100% + 8px); left: 0; width: 300px; background: var(--white); border-radius: var(--radius); box-shadow: var(--shadow-lg); border: 1px solid var(--gray-100); z-index: 300; display: none; }
.nav-location:hover .location-dropdown, .nav-location.open .location-dropdown { display: block; }
.loc-drop-header { padding: 16px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--gray-100); }
.loc-drop-search { padding: 12px 16px 8px; }
.loc-list { max-height: 220px; overflow-y: auto; }
.loc-item { padding: 10px 16px; cursor: pointer; display: flex; align-items: center; justify-content: space-between; font-size: 14px; }
.loc-item:hover, .loc-item.selected { background: var(--orange-light); color: var(--orange-dark); }
.loc-item small { color: var(--gray-500); font-size: 11px; }
/* Cart btn */
.nav-cart-btn { position: relative; background: none; border: none; cursor: pointer; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); transition: var(--transition); }
.nav-cart-btn:hover { background: var(--gray-100); }
.cart-icon { font-size: 20px; }
.cart-badge { position: absolute; top: 2px; right: 2px; width: 18px; height: 18px; background: var(--orange); color: var(--white); border-radius: 50%; font-size: 10px; font-weight: 800; align-items: center; justify-content: center; }
/* User */
.nav-user { position: relative; display: flex; align-items: center; gap: 8px; cursor: pointer; padding: 6px 10px; border-radius: var(--radius-sm); border: 2px solid var(--gray-100); font-size: 13px; font-weight: 600; }
.nav-user:hover { border-color: var(--orange); }
.user-avatar { width: 28px; height: 28px; border-radius: 50%; background: var(--orange); color: var(--white); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px; }
.user-dropdown { position: absolute; top: calc(100%+8px); right: 0; width: 180px; background: var(--white); border-radius: var(--radius); box-shadow: var(--shadow-lg); border: 1px solid var(--gray-100); z-index: 300; display: none; overflow: hidden; }
.nav-user:hover .user-dropdown { display: block; }
.user-dropdown a { display: flex; align-items: center; gap: 8px; padding: 12px 16px; font-size: 13px; color: var(--dark); text-decoration: none; transition: var(--transition); }
.user-dropdown a:hover { background: var(--gray-100); }
.drop-divider { border-top: 1px solid var(--gray-100); }
.nav-actions { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
.mobile-menu-btn { display: none; flex-direction: column; gap: 5px; background: none; border: none; cursor: pointer; padding: 4px; }
.mobile-menu-btn span { display: block; width: 22px; height: 2px; background: var(--dark); border-radius: 2px; transition: var(--transition); }
@media(max-width:768px) {
  .nav-search { display: none; }
  .nav-location .loc-text { max-width: 80px; }
  .mobile-menu-btn { display: flex; }
  .user-name { display: none; }
}
@media(max-width:480px) {
  .nav-location { display: none; }
  .btn-outline.btn-sm { display: none; }
}
</style>

<script>
// Navbar scroll effect
window.addEventListener('scroll', () => {
  document.getElementById('navbar')?.classList.toggle('scrolled', window.scrollY > 20);
});

// Location picker
function detectAndSetLocation() {
  const btn = document.getElementById('gps-btn');
  btn.innerHTML = '⏳ Detecting...';
  btn.disabled = true;
  detectLocation(data => {
    setLocation(data.town || 'Ogun State', data.lga || '');
    btn.innerHTML = '✓ Done'; btn.disabled = false;
  }, err => {
    showToast(err || 'Could not detect location', 'error');
    btn.innerHTML = '📍 Use GPS'; btn.disabled = false;
  });
}
function setLocation(town, lga) {
  document.getElementById('loc-display').textContent = town;
  fetch(window.SITE_URL+'/public/ajax/set_location.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`town=${encodeURIComponent(town)}&lga=${encodeURIComponent(lga)}&csrf=${window.CSRF_TOKEN}`})
  .then(()=>{ window.location.reload(); });
}
function filterLocations(q) {
  document.querySelectorAll('.loc-item').forEach(el => {
    el.style.display = el.textContent.toLowerCase().includes(q.toLowerCase()) ? '' : 'none';
  });
}
</script>
