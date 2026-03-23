<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireCustomerLogin();
$customer = getCurrentCustomer();
$db = getDB();
$page = max(1,(int)($_GET['page']??1));
$perPage = 10;
$offset  = ($page-1)*$perPage;
$total = $db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=?");
$total->bind_param('i',$customer['id']); $total->execute();
$totalOrders = $total->get_result()->fetch_row()[0];
$totalPages  = ceil($totalOrders/$perPage);
$stmt = $db->prepare("SELECT o.*, v.name as vendor_name, v.logo as vendor_logo FROM orders o JOIN vendors v ON o.vendor_id=v.id WHERE o.customer_id=? ORDER BY o.created_at DESC LIMIT ? OFFSET ?");
$stmt->bind_param('iii',$customer['id'],$perPage,$offset);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pageTitle = 'My Orders — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>
<section class="section" style="padding-top:40px">
  <div class="container">
    <?php showFlash(); ?>
    <div class="dash-public-layout">
      <aside class="dash-public-sidebar">
        <div class="dash-pub-card">
          <div class="dash-pub-avatar"><?= strtoupper(substr($customer['name'],0,1)) ?></div>
          <h4><?= htmlspecialchars($customer['name']) ?></h4>
          <p class="text-gray text-small"><?= htmlspecialchars($customer['email']) ?></p>
          <p class="text-gray text-small"><?= htmlspecialchars($customer['phone']??'') ?></p>
          <hr class="divider">
          <nav class="dash-pub-nav">
            <a href="<?= SITE_URL ?>/public/dashboard.php" class="active">📋 My Orders</a>
            <a href="<?= SITE_URL ?>/public/profile.php">👤 Profile</a>
            <a href="<?= SITE_URL ?>/public/logout.php" class="text-danger">🚪 Logout</a>
          </nav>
        </div>
      </aside>
      <div class="dash-public-main">
        <div class="flex-between mb-3">
          <h2>📋 My Orders</h2>
          <a href="<?= SITE_URL ?>/public/restaurants.php" class="btn btn-primary btn-sm">+ New Order</a>
        </div>
        <?php if (empty($orders)): ?>
          <div class="empty-state"><div class="icon">🍽️</div><h3>No orders yet</h3><p>Your food orders will appear here.</p><a href="<?= SITE_URL ?>/public/restaurants.php" class="btn btn-primary mt-2">Browse Restaurants</a></div>
        <?php else: ?>
          <div class="orders-list">
            <?php foreach ($orders as $o): ?>
            <div class="order-row">
              <img src="<?= imgUrl($o['vendor_logo'],'logo') ?>" class="order-vendor-logo" alt="">
              <div class="order-row-info">
                <div class="order-row-top">
                  <strong><?= htmlspecialchars($o['vendor_name']) ?></strong>
                  <span class="badge badge-gray">#<?= $o['order_number'] ?></span>
                </div>
                <div class="order-row-meta text-gray text-small"><?= formatDate($o['created_at']) ?></div>
                <div class="order-row-price"><?= formatMoney($o['total_amount']) ?></div>
              </div>
              <div class="order-row-actions">
                <span class="badge status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span>
                <a href="<?= SITE_URL ?>/public/order-tracking.php?id=<?= $o['id'] ?>" class="btn btn-secondary btn-sm">View</a>
                <?php if ($o['order_status'] === 'delivered'): ?>
                  <a href="<?= SITE_URL ?>/public/restaurant.php?id=<?= $o['vendor_id'] ?>" class="btn btn-outline btn-sm">Reorder</a>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php if ($totalPages > 1): ?>
          <div class="pagination">
            <?php if ($page>1): ?><a href="?page=<?=$page-1?>">←</a><?php endif; ?>
            <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
              <?php if($i===$page): ?><span class="active"><?=$i?></span><?php else: ?><a href="?page=<?=$i?>"><?=$i?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($page<$totalPages): ?><a href="?page=<?=$page+1?>">→</a><?php endif; ?>
          </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>
<style>
.dash-public-layout{display:grid;grid-template-columns:240px 1fr;gap:32px;align-items:start}
.dash-pub-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;text-align:center;position:sticky;top:90px}
.dash-pub-avatar{width:64px;height:64px;background:var(--orange);color:var(--white);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:800;margin:0 auto 12px}
.dash-pub-card h4{margin-bottom:4px}
.dash-pub-nav{text-align:left;margin-top:16px;display:flex;flex-direction:column;gap:4px}
.dash-pub-nav a{display:block;padding:10px 14px;border-radius:var(--radius-sm);font-size:14px;font-weight:600;color:var(--dark);text-decoration:none;transition:var(--transition)}
.dash-pub-nav a:hover,.dash-pub-nav a.active{background:var(--orange-light);color:var(--orange-dark)}
.orders-list{display:flex;flex-direction:column;gap:12px}
.order-row{display:flex;align-items:center;gap:16px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:16px}
.order-vendor-logo{width:52px;height:52px;border-radius:10px;object-fit:cover;flex-shrink:0}
.order-row-info{flex:1;min-width:0}
.order-row-top{display:flex;align-items:center;gap:8px;margin-bottom:4px;flex-wrap:wrap}
.order-row-price{font-family:var(--font-display);font-weight:800;color:var(--orange)}
.order-row-actions{display:flex;align-items:center;gap:8px;flex-shrink:0;flex-wrap:wrap}
@media(max-width:900px){.dash-public-layout{grid-template-columns:1fr}.dash-pub-card{position:static}}
@media(max-width:600px){.order-row{flex-wrap:wrap}.order-row-actions{width:100%;justify-content:flex-end}}
</style>
