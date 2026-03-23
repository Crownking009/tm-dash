<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
$q = sanitize($_GET['q'] ?? '');
$db = getDB();

$vendors = []; $menuItems = [];
if ($q) {
    // Search vendors
    $stmt = $db->prepare("SELECT * FROM vendors WHERE status='active' AND (name LIKE ? OR description LIKE ?) ORDER BY is_featured DESC, rating DESC LIMIT 12");
    $like = "%$q%"; $stmt->bind_param('ss',$like,$like); $stmt->execute();
    $vendors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    // Search menu items
    $stmt2 = $db->prepare("SELECT mi.*, v.name as vendor_name, v.id as vendor_id, v.logo as vendor_logo FROM menu_items mi JOIN vendors v ON mi.vendor_id=v.id WHERE v.status='active' AND mi.status='active' AND (mi.name LIKE ? OR mi.description LIKE ?) ORDER BY mi.total_orders DESC LIMIT 20");
    $stmt2->bind_param('ss',$like,$like); $stmt2->execute();
    $menuItems = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
}
$pageTitle = $q ? "\"$q\" Search Results — TM-Dash" : 'Search — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>
<section class="section" style="padding-top:32px">
  <div class="container">
    <!-- Search Bar -->
    <div style="max-width:600px;margin:0 auto 40px">
      <form action="" method="GET" class="hero-form" style="box-shadow:var(--shadow-lg);padding:6px 6px 6px 16px;border-radius:14px;display:flex;gap:10px;background:var(--white)">
        <div style="flex:1;position:relative"><span style="position:absolute;left:0;top:50%;transform:translateY(-50%)">🔍</span><input type="search" name="q" class="hero-input" style="border:none;outline:none;font-family:var(--font-body);font-size:15px;width:100%;padding:10px 8px 10px 22px;background:transparent" value="<?= htmlspecialchars($q) ?>" placeholder="Search food or restaurant..." autofocus></div>
        <button type="submit" class="btn btn-primary">Search</button>
      </form>
    </div>

    <?php if (!$q): ?>
      <div class="empty-state"><div class="icon">🔍</div><h3>Search for food or restaurants</h3><p>Type a dish name, cuisine, or restaurant name above</p></div>
    <?php elseif (empty($vendors) && empty($menuItems)): ?>
      <div class="empty-state"><div class="icon">😕</div><h3>No results for "<?= htmlspecialchars($q) ?>"</h3><p>Try a different search or <a href="<?= SITE_URL ?>/public/restaurants.php">browse all restaurants</a></p></div>
    <?php else: ?>
      <p class="text-gray mb-3"><?= count($vendors) + count($menuItems) ?> results for "<strong><?= htmlspecialchars($q) ?></strong>"</p>

      <?php if (!empty($vendors)): ?>
      <h3 class="mb-2">🏪 Restaurants (<?= count($vendors) ?>)</h3>
      <div class="restaurants-grid mb-4">
        <?php foreach ($vendors as $v): include __DIR__ . '/partials/restaurant_card.php'; endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($menuItems)): ?>
      <h3 class="mb-2">🍽️ Menu Items (<?= count($menuItems) ?>)</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
        <?php foreach ($menuItems as $item): ?>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:16px;display:flex;gap:14px;align-items:center">
          <img src="<?= imgUrl($item['image'],'food') ?>" style="width:70px;height:70px;border-radius:12px;object-fit:cover;flex-shrink:0" alt="">
          <div style="flex:1;min-width:0">
            <div style="font-weight:700;margin-bottom:2px"><?= htmlspecialchars($item['name']) ?></div>
            <div style="font-size:12px;color:var(--gray-500);margin-bottom:6px">🏪 <a href="<?= SITE_URL ?>/public/restaurant.php?id=<?= $item['vendor_id'] ?>"><?= htmlspecialchars($item['vendor_name']) ?></a></div>
            <div style="display:flex;align-items:center;justify-content:space-between">
              <span style="font-family:var(--font-display);font-weight:800;color:var(--orange)"><?= formatMoney($item['discount_price']>0?$item['discount_price']:$item['price']) ?></span>
              <button class="add-btn" onclick="addToCart(<?= $item['id'] ?>,this)" style="width:30px;height:30px;border-radius:50%;background:var(--orange);color:var(--white);border:none;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center">+</button>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>
<style>
.restaurants-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:24px}
.hero-input{border:none;outline:none}
</style>
