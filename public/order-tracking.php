<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireCustomerLogin();
$orderId = (int)($_GET['id'] ?? 0);
if (!$orderId) { header('Location: ' . SITE_URL . '/public/dashboard.php'); exit; }
$order = getOrder($orderId);
if (!$order || $order['customer_id'] != $_SESSION['customer_id']) {
    setFlash('error', 'Order not found.');
    header('Location: ' . SITE_URL . '/public/dashboard.php'); exit;
}
$items = getOrderItems($orderId);
$statuses = ['pending','confirmed','preparing','dispatched','delivered'];
$currentIdx = array_search($order['order_status'], $statuses);
$pageTitle = 'Track Order #' . $order['order_number'] . ' — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>

<section class="section" style="padding-top:40px">
  <div class="container">
    <div class="track-layout">

      <!-- LEFT: TRACKING -->
      <div class="track-main">
        <div class="track-header">
          <div>
            <h2>Order #<?= $order['order_number'] ?></h2>
            <p class="text-gray text-small">Placed <?= formatDate($order['created_at']) ?></p>
          </div>
          <?php if ($order['order_status'] !== 'cancelled'): ?>
          <span class="badge badge-<?= $order['order_status'] === 'delivered' ? 'green' : 'orange' ?> status-badge">
            <?= ucfirst($order['order_status']) ?>
          </span>
          <?php else: ?>
          <span class="badge badge-red">Cancelled</span>
          <?php endif; ?>
        </div>

        <?php if ($order['order_status'] !== 'cancelled'): ?>
        <!-- TIMELINE -->
        <div class="track-card">
          <h3 style="margin-bottom:24px">Order Progress</h3>
          <ul class="order-timeline" id="order-timeline">
            <?php
              $steps = [
                ['key'=>'pending',    'label'=>'Order Placed',     'desc'=>'Your order has been received'],
                ['key'=>'confirmed',  'label'=>'Order Confirmed',   'desc'=>'Restaurant accepted your order'],
                ['key'=>'preparing',  'label'=>'Being Prepared',    'desc'=>'Your food is being prepared'],
                ['key'=>'dispatched', 'label'=>'Out for Delivery',  'desc'=>'Your order is on the way'],
                ['key'=>'delivered',  'label'=>'Delivered!',        'desc'=>'Enjoy your meal! 🎉'],
              ];
              foreach ($steps as $i => $step):
                $isDone   = $i < $currentIdx;
                $isActive = $i === $currentIdx;
                $cls = $isDone ? 'done' : ($isActive ? 'active' : '');
                $timeField = ['confirmed'=>'confirmed_at','preparing'=>'preparing_at','dispatched'=>'dispatched_at','delivered'=>'delivered_at'][$step['key']] ?? null;
                $timeValue = $timeField ? $order[$timeField] : ($i === 0 ? $order['created_at'] : null);
            ?>
            <li class="<?= $cls ?>" id="step-<?= $step['key'] ?>">
              <div class="tl-title"><?= $step['label'] ?></div>
              <div class="tl-time text-gray text-small">
                <?= $isActive ? '<span style="color:var(--orange);font-weight:600">In progress...</span>' : ($timeValue ? formatDate($timeValue) : $step['desc']) ?>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- RIDER INFO (when dispatched) -->
        <?php if (in_array($order['order_status'], ['dispatched','delivered']) && $order['rider_name']): ?>
        <div class="track-card rider-card">
          <div class="rider-info">
            <div class="rider-avatar">🏍️</div>
            <div>
              <strong><?= htmlspecialchars($order['rider_name']) ?></strong>
              <p class="text-gray text-small">Your delivery rider</p>
            </div>
            <?php if ($order['rider_phone']): ?>
            <a href="tel:<?= htmlspecialchars($order['rider_phone']) ?>" class="btn btn-primary btn-sm" style="margin-left:auto">📞 Call</a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- REVIEW (after delivery) -->
        <?php if ($order['order_status'] === 'delivered' && !$order['rating']): ?>
        <div class="track-card">
          <h3 style="margin-bottom:16px">⭐ Rate Your Order</h3>
          <div class="star-rating" id="star-rating">
            <?php for ($s = 5; $s >= 1; $s--): ?>
              <span class="star" data-val="<?= $s ?>" onclick="selectStar(<?= $s ?>)">★</span>
            <?php endfor; ?>
          </div>
          <textarea id="review-text" class="form-control mt-2" rows="2" placeholder="Tell us about your experience (optional)"></textarea>
          <button onclick="submitReview(<?= $orderId ?>)" class="btn btn-primary btn-sm mt-2" id="review-btn">Submit Review</button>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="track-card">
          <div class="empty-state" style="padding:32px 0">
            <div class="icon">❌</div>
            <h3>Order Cancelled</h3>
            <?php if ($order['cancellation_reason']): ?>
              <p><?= htmlspecialchars($order['cancellation_reason']) ?></p>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/public/restaurants.php" class="btn btn-primary mt-2">Order Again</a>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- RIGHT: ORDER DETAILS -->
      <aside class="track-aside">
        <div class="track-card">
          <h3 style="margin-bottom:16px">📋 Order Details</h3>
          <div class="summary-restaurant" style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--gray-100);display:flex;gap:12px;align-items:center">
            <img src="<?= imgUrl($order['vendor_logo'],'logo') ?>" style="width:40px;height:40px;border-radius:8px;object-fit:cover" alt="">
            <div><strong><?= htmlspecialchars($order['vendor_name']) ?></strong><p class="text-gray text-small">📞 <?= htmlspecialchars($order['vendor_phone']) ?></p></div>
          </div>
          <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:16px">
            <?php foreach ($items as $item): ?>
            <div style="display:flex;justify-content:space-between;font-size:14px">
              <span><?= $item['quantity'] ?>× <?= htmlspecialchars($item['item_name']) ?></span>
              <span style="font-weight:700"><?= formatMoney($item['subtotal']) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <div style="border-top:1px solid var(--gray-100);padding-top:12px">
            <div class="s-total-row" style="display:flex;justify-content:space-between;font-size:13px;color:var(--gray-700);margin-bottom:4px"><span>Subtotal</span><span><?= formatMoney($order['subtotal']) ?></span></div>
            <div class="s-total-row" style="display:flex;justify-content:space-between;font-size:13px;color:var(--gray-700);margin-bottom:4px"><span>Delivery</span><span><?= $order['delivery_fee'] > 0 ? formatMoney($order['delivery_fee']) : 'Free' ?></span></div>
            <div style="display:flex;justify-content:space-between;font-family:var(--font-display);font-weight:800;font-size:1.1rem;margin-top:8px;padding-top:8px;border-top:1px dashed var(--gray-300)">
              <span>Total</span><span><?= formatMoney($order['total_amount']) ?></span>
            </div>
          </div>
          <div style="margin-top:16px;padding-top:12px;border-top:1px solid var(--gray-100)">
            <div class="text-small text-gray" style="margin-bottom:4px">📍 Delivering to:</div>
            <div style="font-size:14px"><?= htmlspecialchars($order['delivery_address']) ?></div>
            <div class="text-small text-gray"><?= htmlspecialchars($order['delivery_town']) ?>, <?= htmlspecialchars($order['delivery_lga']) ?></div>
          </div>
          <div style="margin-top:12px">
            <span class="badge badge-<?= $order['payment_status']==='paid'?'green':'pending' ?>">
              💳 <?= ucfirst($order['payment_status']) ?>
            </span>
          </div>
        </div>

        <div style="margin-top:16px">
          <a href="<?= SITE_URL ?>/public/dashboard.php" class="btn btn-secondary btn-block">← My Orders</a>
        </div>

        <?php if (in_array($order['order_status'], ['pending','confirmed'])): ?>
        <div style="margin-top:8px">
          <button onclick="cancelOrder(<?= $orderId ?>)" class="btn btn-danger btn-block btn-sm">Cancel Order</button>
        </div>
        <?php endif; ?>
      </aside>

    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>
<style>
.track-layout{display:grid;grid-template-columns:1fr 340px;gap:32px;align-items:start}
.track-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:24px}
.track-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;margin-bottom:20px}
.track-aside{position:sticky;top:90px}
.rider-card .rider-info{display:flex;align-items:center;gap:14px}
.rider-avatar{font-size:36px}
.star-rating{display:flex;gap:4px;flex-direction:row-reverse;justify-content:flex-end}
.star{font-size:32px;color:var(--gray-300);cursor:pointer;transition:var(--transition)}
.star:hover,.star.active,.star-rating:hover .star:hover~.star{color:#F59E0B}
.star-rating .star.active{color:#F59E0B}
@media(max-width:900px){.track-layout{grid-template-columns:1fr}.track-aside{position:static}}
</style>
<script>
let selectedRating = 0;
function selectStar(val) {
  selectedRating = val;
  document.querySelectorAll('.star').forEach(s => {
    s.classList.toggle('active', parseInt(s.dataset.val) <= val);
  });
}
function submitReview(orderId) {
  if (!selectedRating) { showToast('Please select a star rating', 'error'); return; }
  const review = document.getElementById('review-text').value;
  const btn = document.getElementById('review-btn');
  showLoading(btn);
  fetch(window.SITE_URL + '/public/ajax/review.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `csrf=${window.CSRF_TOKEN}&order_id=${orderId}&rating=${selectedRating}&review=${encodeURIComponent(review)}`
  })
  .then(r => r.json())
  .then(d => {
    hideLoading(btn);
    if (d.success) { showToast('Thank you for your review!', 'success'); document.querySelector('.track-card:has(#review-btn)').innerHTML = '<p style="text-align:center;padding:16px;color:var(--green)">✓ Review submitted. Thank you!</p>'; }
    else showToast(d.error || 'Error', 'error');
  });
}
function cancelOrder(orderId) {
  if (!confirm('Are you sure you want to cancel this order?')) return;
  fetch(window.SITE_URL + '/public/ajax/cancel_order.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `csrf=${window.CSRF_TOKEN}&order_id=${orderId}`
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) { showToast('Order cancelled', 'info'); setTimeout(()=>location.reload(), 1000); }
    else showToast(d.error || 'Cannot cancel order', 'error');
  });
}
// Poll for updates
<?php if (!in_array($order['order_status'], ['delivered','cancelled'])): ?>
pollOrderStatus(<?= $orderId ?>, '<?= $order['order_status'] ?>', function(data) {
  showToast('Order status updated: ' + data.status.charAt(0).toUpperCase() + data.status.slice(1), 'success');
  setTimeout(() => location.reload(), 1500);
});
<?php endif; ?>
</script>
