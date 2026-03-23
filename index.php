<?php
$pageTitle = 'TM-Dash — Order Food Fast in Ogun State';
require_once __DIR__ . '/includes/functions.php';
startSession();
$db = getDB();
$featuredVendors = getActiveVendors(null, null, 8, 0);
$catResult = $db->query("SELECT * FROM food_categories WHERE status='active' ORDER BY sort_order ASC");
$allCategories = $catResult->fetch_all(MYSQLI_ASSOC);
$customerTown = $_SESSION['customer_town'] ?? null;
$localVendors = $customerTown ? getActiveVendors($customerTown, null, 8, 0) : [];
$totalVendors = $db->query("SELECT COUNT(*) FROM vendors WHERE status='active'")->fetch_row()[0];
$totalItems   = $db->query("SELECT COUNT(*) FROM menu_items WHERE status='active'")->fetch_row()[0];
$popularItems = $db->query("SELECT mi.*, v.name as vendor_name FROM menu_items mi JOIN vendors v ON mi.vendor_id=v.id WHERE mi.status='active' AND v.status='active' ORDER BY mi.total_orders DESC LIMIT 12")->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header_public.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg">
    <div class="hero-blob hero-blob-1"></div>
    <div class="hero-blob hero-blob-2"></div>
  </div>
  <div class="container">
    <div class="hero-inner">
      <div class="hero-content">
        <div class="hero-badge">🍽️ Delivering Across Ogun State</div>
        <h1 class="hero-title">Hungry?<br><span class="hero-highlight">Great Food</span> is<br>One Tap Away</h1>
        <p class="hero-sub">Order from the best restaurants near you. Fast delivery, fresh meals — right to your door across all of Ogun State.</p>
        <form action="<?= SITE_URL ?>/public/restaurants.php" method="GET" class="hero-form">
          <div class="hero-input-wrap">
            <span class="hero-input-icon">🔍</span>
            <input type="search" name="q" placeholder="Search food or restaurant..." class="hero-input" autocomplete="off">
          </div>
          <button type="submit" class="btn btn-primary btn-lg">Find Food</button>
        </form>
        <div class="hero-stats">
          <div class="hero-stat"><strong><?= number_format($totalVendors) ?>+</strong><span>Restaurants</span></div>
          <div class="hero-stat-divider"></div>
          <div class="hero-stat"><strong><?= number_format($totalItems) ?>+</strong><span>Menu Items</span></div>
          <div class="hero-stat-divider"></div>
          <div class="hero-stat"><strong>20 LGAs</strong><span>Coverage</span></div>
        </div>
      </div>
      <div class="hero-visual">
        <div class="hero-phone-mock">
          <div class="phone-screen">
            <div class="phone-notch"></div>
            <div class="phone-app-header"><span style="font-weight:800;font-family:var(--font-display)">🍛 TM-Dash</span><span class="phone-cart-badge">🛒 2</span></div>
            <div class="phone-food-cards">
              <div class="pfc"><div class="pfc-img pfc-orange">🍗</div><div class="pfc-t"><strong>Chicken &amp; Chips</strong><span>₦2,500</span></div></div>
              <div class="pfc"><div class="pfc-img pfc-green">🍚</div><div class="pfc-t"><strong>Jollof Rice</strong><span>₦1,800</span></div></div>
              <div class="pfc"><div class="pfc-img pfc-blue">🌯</div><div class="pfc-t"><strong>Shawarma</strong><span>₦2,000</span></div></div>
            </div>
            <div class="phone-order-cta">Order Now →</div>
          </div>
          <div class="pfloat pfloat-1">🚀 Fast Delivery</div>
          <div class="pfloat pfloat-2">⭐ Top Rated</div>
          <div class="pfloat pfloat-3">🔥 Hot Deals</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- PROMO BANNERS -->
<section style="padding:0 0 48px">
  <div class="container">
    <div class="promo-grid">
      <div class="promo-card promo-orange">
        <div><h3>Free Delivery 🚀</h3><p>On your first order</p><a href="<?= SITE_URL ?>/public/register.php" class="btn btn-dark btn-sm">Sign Up Free</a></div>
        <div class="promo-emoji">🍔</div>
      </div>
      <div class="promo-card promo-dark">
        <div><h3>Partner With Us 🏪</h3><p>Grow your restaurant online</p><a href="<?= SITE_URL ?>/vendor/register.php" class="btn btn-primary btn-sm">Get Started</a></div>
        <div class="promo-emoji">📱</div>
      </div>
    </div>
  </div>
</section>

<!-- FOOD CATEGORIES -->
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="section-title"><h2>Browse by Category</h2><p>Find exactly what you're craving</p></div>
    <div class="categories-scroll">
      <?php foreach ($allCategories as $cat): ?>
      <a href="<?= SITE_URL ?>/public/restaurants.php?category=<?= urlencode($cat['slug']) ?>" class="category-pill">
        <span><?= $cat['icon'] ?></span><span><?= htmlspecialchars($cat['name']) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- NEARBY -->
<?php if ($customerTown && !empty($localVendors)): ?>
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="section-header flex-between mb-3">
      <div><h2>Near You in <?= htmlspecialchars($customerTown) ?> 📍</h2><p class="text-gray">Delivering to your area</p></div>
      <a href="<?= SITE_URL ?>/public/restaurants.php" class="btn btn-outline btn-sm">See All</a>
    </div>
    <div class="restaurants-grid">
      <?php foreach ($localVendors as $v): include __DIR__ . '/public/partials/restaurant_card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FEATURED -->
<section class="section" style="background:var(--gray-100)">
  <div class="container">
    <div class="section-header flex-between mb-3">
      <div><h2>🌟 Featured Restaurants</h2><p class="text-gray">Top-rated spots in Ogun State</p></div>
      <a href="<?= SITE_URL ?>/public/restaurants.php" class="btn btn-outline btn-sm">See All</a>
    </div>
    <?php if (empty($featuredVendors)): ?>
      <div class="empty-state"><div class="icon">🏪</div><h3>Restaurants Coming Soon</h3><p>We're onboarding the best restaurants. Check back soon!</p><a href="<?= SITE_URL ?>/vendor/register.php" class="btn btn-primary mt-2">Register Your Restaurant</a></div>
    <?php else: ?>
      <div class="restaurants-grid">
        <?php foreach ($featuredVendors as $v): include __DIR__ . '/public/partials/restaurant_card.php'; endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section">
  <div class="container">
    <div class="section-title"><h2>How TM-Dash Works</h2><p>Order food in 3 easy steps</p></div>
    <div class="how-grid">
      <div class="how-step"><div class="how-num">01</div><div class="how-ico">📍</div><h3>Set Your Location</h3><p>Tell us where you are in Ogun State.</p></div>
      <div class="how-arrow">→</div>
      <div class="how-step"><div class="how-num">02</div><div class="how-ico">🍽️</div><h3>Choose Your Food</h3><p>Browse menus and add items to cart.</p></div>
      <div class="how-arrow">→</div>
      <div class="how-step"><div class="how-num">03</div><div class="how-ico">🚀</div><h3>Fast Delivery</h3><p>Pay securely and track your order live.</p></div>
    </div>
  </div>
</section>

<!-- POPULAR NOW -->
<section class="section pop-section">
  <div class="container">
    <div class="section-title"><h2 style="color:var(--white)">🔥 Popular Right Now</h2><p style="color:rgba(255,255,255,0.5)">Everyone's ordering these</p></div>
    <div class="popular-scroll" id="pop-scroll">
      <?php foreach ($popularItems as $item): ?>
      <div class="pop-card">
        <div class="pop-img-wrap"><img src="<?= imgUrl($item['image'],'food') ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy"><?php if($item['is_spicy']): ?><span class="pop-tag spicy">🌶 Hot</span><?php endif; ?></div>
        <div class="pop-info">
          <h4><?= htmlspecialchars($item['name']) ?></h4>
          <p class="pop-vendor">🏪 <?= htmlspecialchars($item['vendor_name']) ?></p>
          <div class="pop-footer">
            <span class="pop-price"><?= formatMoney($item['discount_price']>0?$item['discount_price']:$item['price']) ?></span>
            <button class="add-btn" onclick="addToCart(<?= $item['id'] ?>,this)">+</button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if(empty($popularItems)): ?><p style="color:rgba(255,255,255,0.4);padding:40px">Menu items appear here once restaurants are onboarded.</p><?php endif; ?>
    </div>
    <div class="scroll-ctrls"><button onclick="document.getElementById('pop-scroll').scrollBy({left:-440,behavior:'smooth'})" class="scrl-btn">←</button><button onclick="document.getElementById('pop-scroll').scrollBy({left:440,behavior:'smooth'})" class="scrl-btn">→</button></div>
  </div>
</section>

<!-- WHY US -->
<section class="section">
  <div class="container">
    <div class="section-title"><h2>Why Choose TM-Dash?</h2></div>
    <div class="grid-4">
      <div class="why-card"><div class="why-ico">⚡</div><h4>Fast Delivery</h4><p>Restaurant riders deliver straight to you, quick and fresh.</p></div>
      <div class="why-card"><div class="why-ico">🔒</div><h4>Secure Payment</h4><p>Pay safely with Paystack or bank transfer.</p></div>
      <div class="why-card"><div class="why-ico">📍</div><h4>Ogun State Focus</h4><p>Serving every LGA across Ogun State.</p></div>
      <div class="why-card"><div class="why-ico">⭐</div><h4>Verified Restaurants</h4><p>All restaurants are approved and verified by our team.</p></div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="container">
    <div class="cta-inner">
      <div><h2>Ready to Order?</h2><p>Join thousands of happy customers across Ogun State</p></div>
      <div class="cta-btns">
        <a href="<?= SITE_URL ?>/public/restaurants.php" class="btn btn-dark btn-lg">Order Now 🍔</a>
        <a href="<?= SITE_URL ?>/vendor/register.php" class="btn btn-outline btn-lg" style="border-color:var(--white);color:var(--white)">Partner With Us</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer_public.php'; ?>

<style>
/* HERO */
.hero{position:relative;padding:80px 0 60px;overflow:hidden;background:linear-gradient(135deg,#FFF9F0 0%,#fff 60%,#FFF3DC 100%)}
.hero-bg{position:absolute;inset:0;pointer-events:none}
.hero-blob{position:absolute;border-radius:50%;filter:blur(80px);opacity:.25}
.hero-blob-1{width:500px;height:500px;background:var(--orange);top:-200px;right:-100px}
.hero-blob-2{width:300px;height:300px;background:#FFD700;bottom:-100px;left:-50px}
.hero-inner{display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center;position:relative}
.hero-badge{display:inline-flex;align-items:center;gap:8px;background:var(--orange-light);color:var(--orange-dark);padding:6px 16px;border-radius:100px;font-size:13px;font-weight:700;margin-bottom:20px}
.hero-title{font-size:clamp(2.2rem,5vw,3.8rem);font-weight:800;line-height:1.1;margin-bottom:20px}
.hero-highlight{color:var(--orange);position:relative}
.hero-highlight::after{content:'';position:absolute;left:0;bottom:-4px;width:100%;height:4px;background:var(--orange);border-radius:4px;opacity:.4}
.hero-sub{font-size:1.05rem;color:var(--gray-700);max-width:480px;margin-bottom:32px;line-height:1.7}
.hero-form{display:flex;gap:10px;background:var(--white);padding:6px 6px 6px 16px;border-radius:16px;box-shadow:var(--shadow-lg);max-width:500px}
.hero-input-wrap{flex:1;position:relative}
.hero-input-icon{position:absolute;left:0;top:50%;transform:translateY(-50%)}
.hero-input{border:none;outline:none;font-family:var(--font-body);font-size:15px;width:100%;padding:10px 8px 10px 24px;background:transparent}
.hero-stats{display:flex;align-items:center;gap:20px;margin-top:32px}
.hero-stat strong{display:block;font-family:var(--font-display);font-size:1.4rem;font-weight:800;color:var(--dark)}
.hero-stat span{font-size:12px;color:var(--gray-500);font-weight:600}
.hero-stat-divider{width:1px;height:36px;background:var(--gray-300)}
/* Phone mock */
.hero-visual{display:flex;justify-content:center;align-items:center}
.hero-phone-mock{position:relative;padding:20px}
.phone-screen{width:220px;height:400px;background:var(--white);border-radius:32px;box-shadow:0 24px 80px rgba(0,0,0,.18),0 0 0 8px var(--dark);padding:20px 14px;overflow:hidden}
.phone-notch{width:70px;height:18px;background:var(--dark);border-radius:0 0 14px 14px;margin:0 auto 12px}
.phone-app-header{display:flex;justify-content:space-between;font-size:12px;font-weight:700;margin-bottom:14px}
.phone-cart-badge{background:var(--orange-light);color:var(--orange);padding:2px 8px;border-radius:100px}
.phone-food-cards{display:flex;flex-direction:column;gap:8px}
.pfc{display:flex;align-items:center;gap:8px;background:var(--gray-100);border-radius:10px;padding:8px}
.pfc-img{width:40px;height:40px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.pfc-orange{background:linear-gradient(135deg,#FF9900,#FFB84D)}
.pfc-green{background:linear-gradient(135deg,#22C55E,#4ADE80)}
.pfc-blue{background:linear-gradient(135deg,#3B82F6,#60A5FA)}
.pfc-t strong{display:block;font-size:11px;font-weight:700}
.pfc-t span{font-size:10px;color:var(--orange);font-weight:700}
.phone-order-cta{margin-top:14px;background:var(--orange);color:var(--white);text-align:center;padding:10px;border-radius:10px;font-size:12px;font-weight:700}
.pfloat{position:absolute;background:var(--white);border-radius:12px;box-shadow:var(--shadow-lg);padding:8px 14px;font-size:12px;font-weight:700;white-space:nowrap;animation:float 3s ease-in-out infinite}
.pfloat-1{top:0;right:-10px;animation-delay:0s}
.pfloat-2{top:50%;left:-20px;animation-delay:1s}
.pfloat-3{bottom:20px;right:-10px;animation-delay:2s}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
/* PROMO */
.promo-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.promo-card{border-radius:var(--radius-lg);padding:32px;display:flex;justify-content:space-between;align-items:center}
.promo-card h3{color:var(--white);font-size:1.3rem;margin-bottom:8px}
.promo-card p{color:rgba(255,255,255,.8);font-size:14px;margin-bottom:16px}
.promo-orange{background:linear-gradient(135deg,var(--orange) 0%,#FFB84D 100%)}
.promo-dark{background:linear-gradient(135deg,var(--dark) 0%,var(--gray-900) 100%)}
.promo-emoji{font-size:72px;opacity:.4}
/* CATEGORIES */
.categories-scroll{display:flex;gap:12px;overflow-x:auto;padding-bottom:8px;scrollbar-width:none;flex-wrap:wrap}
.category-pill{display:flex;align-items:center;gap:8px;padding:10px 20px;background:var(--white);border-radius:100px;font-size:14px;font-weight:600;color:var(--dark);text-decoration:none;box-shadow:var(--shadow);transition:var(--transition);white-space:nowrap;border:2px solid transparent}
.category-pill:hover{border-color:var(--orange);color:var(--orange);transform:translateY(-2px)}
/* RESTAURANTS GRID */
.restaurants-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:24px}
/* HOW */
.how-grid{display:flex;align-items:flex-start;gap:0}
.how-step{flex:1;text-align:center;padding:32px 20px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow)}
.how-num{font-family:var(--font-display);font-size:3rem;font-weight:800;color:var(--orange-light);line-height:1;margin-bottom:8px}
.how-ico{font-size:40px;margin-bottom:12px}
.how-step h3{margin-bottom:8px}
.how-step p{color:var(--gray-500);font-size:14px}
.how-arrow{font-size:28px;color:var(--gray-300);flex-shrink:0;padding:0 16px;font-weight:700;padding-top:80px}
/* POPULAR */
.pop-section{background:var(--dark);color:var(--white)}
.popular-scroll{display:flex;gap:20px;overflow-x:auto;padding-bottom:8px;scrollbar-width:none;scroll-behavior:smooth}
.popular-scroll::-webkit-scrollbar{display:none}
.pop-card{flex-shrink:0;width:200px;background:rgba(255,255,255,.06);border-radius:var(--radius);overflow:hidden;transition:var(--transition)}
.pop-card:hover{transform:translateY(-4px);background:rgba(255,255,255,.1)}
.pop-img-wrap{position:relative;height:140px;overflow:hidden}
.pop-img-wrap img{width:100%;height:100%;object-fit:cover}
.pop-tag{position:absolute;top:8px;right:8px;font-size:10px;font-weight:700;padding:3px 8px;border-radius:100px}
.pop-tag.spicy{background:#EF4444;color:#fff}
.pop-info{padding:12px}
.pop-info h4{font-size:13px;font-weight:700;color:var(--white);margin-bottom:4px}
.pop-vendor{font-size:11px;color:rgba(255,255,255,.5);margin-bottom:8px}
.pop-footer{display:flex;align-items:center;justify-content:space-between}
.pop-price{font-family:var(--font-display);font-weight:800;color:var(--orange);font-size:1rem}
.scroll-ctrls{display:flex;justify-content:center;gap:12px;margin-top:24px}
.scrl-btn{width:44px;height:44px;background:rgba(255,255,255,.1);color:var(--white);border:none;border-radius:50%;font-size:18px;cursor:pointer;transition:var(--transition)}
.scrl-btn:hover{background:var(--orange)}
/* WHY */
.why-card{text-align:center;padding:32px 20px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow)}
.why-ico{font-size:48px;margin-bottom:14px}
.why-card h4{margin-bottom:8px}
.why-card p{color:var(--gray-500);font-size:14px}
/* CTA */
.cta-section{background:linear-gradient(135deg,var(--orange) 0%,#FF6B00 100%);padding:64px 0}
.cta-inner{display:flex;align-items:center;justify-content:space-between;gap:40px}
.cta-inner h2{color:var(--white);font-size:2rem;margin-bottom:8px}
.cta-inner p{color:rgba(255,255,255,.85)}
.cta-btns{display:flex;gap:16px;flex-shrink:0}
/* RESPONSIVE */
@media(max-width:1024px){
  .hero-inner{grid-template-columns:1fr;text-align:center}
  .hero-visual{display:none}
  .hero-stats{justify-content:center}
  .how-grid{flex-direction:column}
  .how-arrow{transform:rotate(90deg);padding:0;text-align:center;width:100%}
}
@media(max-width:768px){
  .promo-grid{grid-template-columns:1fr}
  .cta-inner{flex-direction:column;text-align:center}
  .cta-btns{flex-direction:column;width:100%}
}
</style>
