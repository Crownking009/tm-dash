<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . SITE_URL . '/public/restaurants.php'); exit; }
$v = getVendor($id);
if (!$v || $v['status'] !== 'active') { header('Location: ' . SITE_URL . '/public/restaurants.php'); exit; }
$db = getDB();
$menuCats = getVendorMenuCategories($id);
$isOpen = isVendorOpen($v);
$coverageAreas = json_decode($v['coverage_areas'] ?? '[]', true) ?: [];

// Reviews
$reviews = $db->prepare("SELECT o.rating, o.review, o.reviewed_at, c.name as customer_name FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.vendor_id=? AND o.rating IS NOT NULL ORDER BY o.reviewed_at DESC LIMIT 10");
$reviews->bind_param('i', $id);
$reviews->execute();
$reviews = $reviews->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = htmlspecialchars($v['name']) . ' — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>

<!-- RESTAURANT BANNER -->
<div class="rest-banner-wrap">
  <img src="<?= imgUrl($v['banner'], 'restaurant') ?>" alt="<?= htmlspecialchars($v['name']) ?>" class="rest-banner">
  <div class="rest-banner-overlay"></div>
</div>

<section class="rest-info-section">
  <div class="container">
    <div class="rest-info-card">
      <div class="rest-info-main">
        <div class="rest-logo-wrap">
          <img src="<?= imgUrl($v['logo'], 'logo') ?>" alt="Logo" class="rest-logo">
        </div>
        <div class="rest-details">
          <div class="rest-name-row">
            <h1><?= htmlspecialchars($v['name']) ?></h1>
            <?php if ($v['is_featured']): ?><span class="badge badge-orange">⭐ Featured</span><?php endif; ?>
            <span class="open-tag <?= $isOpen ? 'open' : 'closed' ?>">
              <?= $isOpen ? '● Open Now' : '● Closed' ?>
            </span>
          </div>
          <?php if ($v['description']): ?>
            <p class="rest-desc"><?= htmlspecialchars($v['description']) ?></p>
          <?php endif; ?>
          <div class="rest-meta-row">
            <?php if ($v['rating'] > 0): ?>
              <div class="rest-meta-item">
                <span class="stars"><?= str_repeat('★', round($v['rating'])) . str_repeat('☆', 5 - round($v['rating'])) ?></span>
                <strong><?= number_format($v['rating'], 1) ?></strong>
                <span class="text-gray">(<?= $v['total_reviews'] ?> reviews)</span>
              </div>
            <?php endif; ?>
            <div class="rest-meta-item">⏱ <?= $v['delivery_time_min'] ?>–<?= $v['delivery_time_max'] ?> min</div>
            <div class="rest-meta-item"><?= $v['free_delivery'] ? '🆓 Free Delivery' : '🚗 Delivery: ' . formatMoney($v['delivery_fee']) ?></div>
            <?php if ($v['min_order'] > 0): ?>
              <div class="rest-meta-item">🛒 Min. order: <?= formatMoney($v['min_order']) ?></div>
            <?php endif; ?>
            <div class="rest-meta-item">📍 <?= htmlspecialchars($v['town']) ?>, <?= htmlspecialchars($v['lga']) ?></div>
          </div>
          <?php if (!empty($coverageAreas)): ?>
          <div class="coverage-row">
            <span class="text-gray text-small">Delivers to: </span>
            <?php foreach (array_slice($coverageAreas, 0, 6) as $area): ?>
              <span class="coverage-tag"><?= htmlspecialchars($area) ?></span>
            <?php endforeach; ?>
            <?php if (count($coverageAreas) > 6): ?><span class="text-gray text-small">+<?= count($coverageAreas)-6 ?> more</span><?php endif; ?>
          </div>
          <?php endif; ?>
          <div class="hours-row">
            <span class="text-gray text-small">⏰ Hours: <?= date('g:i A', strtotime($v['opening_time'])) ?> – <?= date('g:i A', strtotime($v['closing_time'])) ?></span>
            <span class="text-gray text-small" style="margin-left:12px">Days: <?= $v['open_days'] ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- MENU SECTION -->
<section class="section" style="padding-top:24px">
  <div class="container">
    <div class="menu-layout">

      <!-- LEFT: MENU -->
      <div class="menu-main">
        <!-- Category Tabs -->
        <?php if (!empty($menuCats)): ?>
        <div class="menu-cat-tabs">
          <button class="menu-tab active" onclick="filterMenuCat('all', this)">All Items</button>
          <?php foreach ($menuCats as $cat): ?>
            <button class="menu-tab" onclick="filterMenuCat(<?= $cat['id'] ?>, this)"><?= htmlspecialchars($cat['name']) ?></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Menu Items -->
        <?php if (!empty($menuCats)): ?>
          <?php foreach ($menuCats as $cat): ?>
            <?php $items = getVendorMenuItems($id, $cat['id']); if (empty($items)) continue; ?>
            <div class="menu-cat-section" data-cat="<?= $cat['id'] ?>">
              <h3 class="menu-cat-heading"><?= htmlspecialchars($cat['name']) ?></h3>
              <div class="menu-items-list">
                <?php foreach ($items as $item): ?>
                  <?php include __DIR__ . '/partials/menu_item_card.php'; ?>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
          <?php
            // Items without category
            $uncatItems = $db->prepare("SELECT * FROM menu_items WHERE vendor_id=? AND menu_cat_id IS NULL AND status='active' ORDER BY sort_order ASC");
            $uncatItems->bind_param('i', $id);
            $uncatItems->execute();
            $uncatItems = $uncatItems->get_result()->fetch_all(MYSQLI_ASSOC);
            if (!empty($uncatItems)):
          ?>
          <div class="menu-cat-section" data-cat="0">
            <h3 class="menu-cat-heading">Other Items</h3>
            <div class="menu-items-list">
              <?php foreach ($uncatItems as $item): include __DIR__ . '/partials/menu_item_card.php'; endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
        <?php else: ?>
          <?php $items = getVendorMenuItems($id); ?>
          <?php if (empty($items)): ?>
            <div class="empty-state"><div class="icon">🍽️</div><h3>Menu coming soon</h3><p>This restaurant hasn't added items yet.</p></div>
          <?php else: ?>
            <div class="menu-items-list" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
              <?php foreach ($items as $item): include __DIR__ . '/partials/menu_item_card.php'; endforeach; ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <!-- REVIEWS -->
        <?php if (!empty($reviews)): ?>
        <div style="margin-top:48px">
          <h3 class="mb-3">⭐ Customer Reviews</h3>
          <div class="reviews-list">
            <?php foreach ($reviews as $r): ?>
            <div class="review-card">
              <div class="review-header">
                <div class="review-avatar"><?= strtoupper(substr($r['customer_name'],0,1)) ?></div>
                <div>
                  <strong><?= htmlspecialchars($r['customer_name']) ?></strong>
                  <div class="stars"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5-$r['rating']) ?></div>
                </div>
                <span class="text-gray text-xs ml-auto"><?= timeAgo($r['reviewed_at']) ?></span>
              </div>
              <?php if ($r['review']): ?><p class="review-text"><?= htmlspecialchars($r['review']) ?></p><?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- RIGHT: CART SUMMARY (sticky) -->
      <aside class="menu-cart-aside" id="menu-cart-aside">
        <div class="aside-cart-card">
          <h3>🛒 Your Order</h3>
          <p class="text-gray text-small" style="margin-top:4px">from <?= htmlspecialchars($v['name']) ?></p>
          <div id="aside-cart-items">
            <div class="empty-state" style="padding:32px 0"><div class="icon">🛒</div><p>Add items to start your order</p></div>
          </div>
          <div id="aside-cart-footer"></div>
        </div>
        <?php if (!$isOpen): ?>
        <div class="flash flash-warning mt-2">⏰ Restaurant is currently closed. You can still schedule an order.</div>
        <?php endif; ?>
      </aside>

    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>

<style>
.rest-banner-wrap{height:280px;overflow:hidden;position:relative}
.rest-banner{width:100%;height:100%;object-fit:cover}
.rest-banner-overlay{position:absolute;inset:0;background:linear-gradient(to bottom,rgba(0,0,0,.1),rgba(0,0,0,.5))}
.rest-info-section{margin-top:-48px;position:relative;z-index:2}
.rest-info-card{background:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);padding:28px}
.rest-info-main{display:flex;gap:20px;align-items:flex-start}
.rest-logo-wrap{flex-shrink:0}
.rest-logo{width:80px;height:80px;border-radius:16px;object-fit:cover;box-shadow:var(--shadow);border:3px solid var(--white)}
.rest-details{flex:1}
.rest-name-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:8px}
.rest-name-row h1{font-size:1.5rem}
.rest-desc{color:var(--gray-700);font-size:14px;margin-bottom:12px}
.rest-meta-row{display:flex;flex-wrap:wrap;gap:16px;margin-bottom:10px}
.rest-meta-item{font-size:13px;display:flex;align-items:center;gap:6px}
.coverage-row{display:flex;align-items:center;flex-wrap:wrap;gap:6px;margin-bottom:8px}
.coverage-tag{font-size:11px;background:var(--orange-light);color:var(--orange-dark);padding:3px 10px;border-radius:100px;font-weight:600}
.hours-row{font-size:13px}
/* MENU */
.menu-layout{display:grid;grid-template-columns:1fr 340px;gap:32px;align-items:start}
.menu-main{min-width:0}
.menu-cat-tabs{display:flex;gap:8px;overflow-x:auto;padding-bottom:8px;margin-bottom:28px;scrollbar-width:none}
.menu-cat-tabs::-webkit-scrollbar{display:none}
.menu-tab{padding:8px 18px;border-radius:100px;border:2px solid var(--gray-100);background:none;font-family:var(--font-body);font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;transition:var(--transition)}
.menu-tab:hover,.menu-tab.active{background:var(--orange);border-color:var(--orange);color:var(--white)}
.menu-cat-heading{font-size:1.1rem;margin-bottom:16px;padding-bottom:10px;border-bottom:2px solid var(--gray-100)}
.menu-cat-section{margin-bottom:36px}
.menu-items-list{display:flex;flex-direction:column;gap:12px}
/* ASIDE CART */
.menu-cart-aside{position:sticky;top:90px}
.aside-cart-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px}
.aside-cart-card h3{margin-bottom:4px}
/* REVIEWS */
.reviews-list{display:flex;flex-direction:column;gap:16px}
.review-card{background:var(--gray-100);border-radius:var(--radius-sm);padding:16px}
.review-header{display:flex;align-items:center;gap:10px;margin-bottom:8px}
.review-avatar{width:36px;height:36px;background:var(--orange);color:var(--white);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;flex-shrink:0}
.review-text{font-size:14px;color:var(--gray-700)}
@media(max-width:1024px){.menu-layout{grid-template-columns:1fr}.menu-cart-aside{display:none}}
</style>

<script>
function filterMenuCat(catId, btn) {
  document.querySelectorAll('.menu-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('.menu-cat-section').forEach(s => {
    s.style.display = catId === 'all' || s.dataset.cat == catId ? '' : 'none';
  });
}
// Refresh aside cart on load
document.addEventListener('DOMContentLoaded', () => {
  fetch(window.SITE_URL + '/public/ajax/cart.php?action=get')
    .then(r => r.json()).then(data => {
      const b = document.getElementById('aside-cart-items');
      const f = document.getElementById('aside-cart-footer');
      if (b && data.html) b.innerHTML = data.html;
      if (f && data.footer_html) f.innerHTML = data.footer_html;
    });
});
</script>
