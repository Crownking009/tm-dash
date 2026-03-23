<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireCustomerLogin();
$cart = getCart();
if (empty($cart['items'])) {
    setFlash('error', 'Your cart is empty.');
    header('Location: ' . SITE_URL . '/public/restaurants.php'); exit;
}
$customer = getCurrentCustomer();
$vendor   = getVendor($cart['vendor_id']);
$towns    = getAllTowns();
$lgas     = getAllLGAs();
$subtotal = getCartTotal();
$deliveryFee = $cart['delivery_fee'] ?? 0;
$total = $subtotal + $deliveryFee;
$pageTitle = 'Checkout — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>

<section class="section" style="padding-top:40px">
  <div class="container">
    <h2 style="margin-bottom:32px">🛒 Checkout</h2>
    <?php showFlash(); ?>
    <div class="checkout-layout">

      <!-- LEFT: FORM -->
      <div class="checkout-form-col">

        <!-- Delivery Address -->
        <div class="checkout-block">
          <h3 class="checkout-block-title">📍 Delivery Address</h3>
          <div class="form-group">
            <label class="form-label">Street Address *</label>
            <input type="text" id="delivery_address" class="form-control" value="<?= htmlspecialchars($customer['address'] ?? '') ?>" placeholder="e.g. 5 Akin Street, beside First Bank" required>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">LGA *</label>
              <select id="delivery_lga" class="form-control" onchange="loadCheckoutTowns(this.value)">
                <option value="">Select LGA</option>
                <?php foreach ($lgas as $l): ?>
                  <option value="<?= htmlspecialchars($l['lga']) ?>" <?= ($customer['lga']??'')===$l['lga']?'selected':'' ?>><?= htmlspecialchars($l['lga']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Town *</label>
              <select id="delivery_town" class="form-control">
                <option value="">Select Town</option>
                <?php foreach ($towns as $t): ?>
                  <option value="<?= htmlspecialchars($t['town']) ?>" <?= ($customer['town']??'')===$t['town']?'selected':'' ?>><?= htmlspecialchars($t['town']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Delivery Notes (Optional)</label>
            <textarea id="delivery_notes" class="form-control" rows="2" placeholder="e.g. Gate code, landmark, call on arrival..."></textarea>
          </div>
        </div>

        <!-- Schedule -->
        <div class="checkout-block">
          <h3 class="checkout-block-title">⏰ Schedule Order</h3>
          <div class="schedule-toggle">
            <label class="toggle-opt">
              <input type="radio" name="schedule" value="now" checked onchange="toggleSchedule(false)">
              <span>Order Now</span>
            </label>
            <label class="toggle-opt">
              <input type="radio" name="schedule" value="later" onchange="toggleSchedule(true)">
              <span>Schedule for Later</span>
            </label>
          </div>
          <div id="schedule-field" style="display:none;margin-top:16px">
            <label class="form-label">Delivery Time</label>
            <input type="datetime-local" id="scheduled_time" class="form-control" min="<?= date('Y-m-d\TH:i') ?>">
          </div>
        </div>

        <!-- Payment Method -->
        <div class="checkout-block">
          <h3 class="checkout-block-title">💳 Payment Method</h3>
          <div class="payment-methods">
            <label class="payment-opt">
              <input type="radio" name="payment_method" value="paystack" checked>
              <div class="payment-opt-inner">
                <span class="payment-icon">💳</span>
                <div>
                  <strong>Pay Online</strong>
                  <p>Card, Bank Transfer, USSD via Paystack</p>
                </div>
              </div>
            </label>
          </div>
        </div>

        <button onclick="placeOrder(this)" class="btn btn-primary btn-block btn-lg" id="place-order-btn">
          Place Order — <?= formatMoney($total) ?>
        </button>
        <p class="text-gray text-small text-center mt-1">By ordering you agree to our <a href="<?= SITE_URL ?>/public/terms.php">Terms of Service</a></p>
      </div>

      <!-- RIGHT: ORDER SUMMARY -->
      <aside class="checkout-summary">
        <div class="summary-card">
          <h3 class="checkout-block-title">📋 Order Summary</h3>
          <div class="summary-restaurant">
            <img src="<?= imgUrl($vendor['logo'],'logo') ?>" alt="Logo" style="width:40px;height:40px;border-radius:8px;object-fit:cover">
            <div><strong><?= htmlspecialchars($vendor['name']) ?></strong><p class="text-gray text-small"><?= htmlspecialchars($vendor['town']) ?></p></div>
          </div>
          <div class="summary-items">
            <?php foreach ($cart['items'] as $item): ?>
            <div class="summary-item">
              <span class="s-qty"><?= $item['quantity'] ?>×</span>
              <span class="s-name"><?= htmlspecialchars($item['name']) ?></span>
              <span class="s-price"><?= formatMoney($item['subtotal']) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="summary-totals">
            <div class="s-total-row"><span>Subtotal</span><span><?= formatMoney($subtotal) ?></span></div>
            <div class="s-total-row"><span>Delivery</span><span><?= $deliveryFee > 0 ? formatMoney($deliveryFee) : '<span style="color:var(--green);font-weight:700">Free</span>' ?></span></div>
            <div class="s-total-row grand"><span>Total</span><span><?= formatMoney($total) ?></span></div>
          </div>
        </div>
        <div class="summary-badge">🔒 Secured by Paystack</div>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>

<script src="https://js.paystack.co/v1/inline.js"></script>
<style>
.checkout-layout{display:grid;grid-template-columns:1fr 360px;gap:32px;align-items:start}
.checkout-block{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;margin-bottom:20px}
.checkout-block-title{font-size:1rem;margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid var(--gray-100)}
.schedule-toggle{display:flex;gap:16px}
.toggle-opt{display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px;font-weight:600}
.payment-methods{display:flex;flex-direction:column;gap:12px}
.payment-opt{cursor:pointer}
.payment-opt input{display:none}
.payment-opt-inner{display:flex;align-items:center;gap:14px;padding:14px 16px;border:2px solid var(--gray-100);border-radius:var(--radius-sm);transition:var(--transition)}
.payment-opt input:checked + .payment-opt-inner{border-color:var(--orange);background:var(--orange-light)}
.payment-icon{font-size:24px}
.payment-opt-inner p{font-size:12px;color:var(--gray-500);margin:0}
.summary-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px;position:sticky;top:90px}
.summary-restaurant{display:flex;gap:12px;align-items:center;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--gray-100)}
.summary-items{margin-bottom:16px;max-height:300px;overflow-y:auto}
.summary-item{display:flex;align-items:center;gap:8px;padding:6px 0;font-size:14px}
.s-qty{background:var(--orange-light);color:var(--orange-dark);padding:1px 6px;border-radius:4px;font-weight:700;font-size:12px;flex-shrink:0}
.s-name{flex:1;color:var(--gray-700)}
.s-price{font-weight:700;color:var(--dark)}
.summary-totals{border-top:1px solid var(--gray-100);padding-top:12px}
.s-total-row{display:flex;justify-content:space-between;font-size:14px;margin-bottom:6px;color:var(--gray-700)}
.s-total-row.grand{font-family:var(--font-display);font-size:1.1rem;font-weight:800;color:var(--dark);padding-top:8px;border-top:1px dashed var(--gray-300);margin-top:8px}
.summary-badge{text-align:center;font-size:12px;color:var(--gray-500);margin-top:12px}
@media(max-width:1024px){.checkout-layout{grid-template-columns:1fr}}
@media(max-width:768px){.grid-2{grid-template-columns:1fr}}
</style>

<script>
const allTowns = <?= json_encode($towns) ?>;
const TOTAL = <?= $total ?>;
const CUSTOMER_EMAIL = '<?= htmlspecialchars($customer['email']) ?>';

function toggleSchedule(show) {
  document.getElementById('schedule-field').style.display = show ? '' : 'none';
}
function loadCheckoutTowns(lga) {
  const sel = document.getElementById('delivery_town');
  sel.innerHTML = '<option value="">Select Town</option>';
  allTowns.filter(t => t.lga === lga).forEach(t => {
    sel.innerHTML += `<option value="${t.town}">${t.town}</option>`;
  });
}

function placeOrder(btn) {
  const address = document.getElementById('delivery_address').value.trim();
  const lga     = document.getElementById('delivery_lga').value;
  const town    = document.getElementById('delivery_town').value;
  const notes   = document.getElementById('delivery_notes').value;
  const scheduleType = document.querySelector('[name="schedule"]:checked').value;
  const scheduledTime = scheduleType === 'later' ? document.getElementById('scheduled_time').value : '';
  const payMethod = document.querySelector('[name="payment_method"]:checked').value;

  if (!address) { showToast('Please enter your delivery address', 'error'); return; }
  if (!lga)     { showToast('Please select your LGA', 'error'); return; }
  if (!town)    { showToast('Please select your town', 'error'); return; }
  if (scheduleType === 'later' && !scheduledTime) { showToast('Please select a delivery time', 'error'); return; }

  showLoading(btn);

  // Create order first
  fetch(window.SITE_URL + '/public/ajax/create_order.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({csrf: window.CSRF_TOKEN, delivery_address: address, delivery_lga: lga, delivery_town: town, delivery_notes: notes, payment_method: payMethod, scheduled_time: scheduledTime})
  })
  .then(r => r.json())
  .then(data => {
    if (!data.success) { hideLoading(btn); showToast(data.error || 'Could not create order', 'error'); return; }
    const orderId   = data.order_id;
    const reference = data.reference;
    // Pay with Paystack
    payWithPaystack(CUSTOMER_EMAIL, TOTAL, reference, (ref) => {
      // Verify payment
      fetch(window.SITE_URL + '/public/ajax/verify_payment.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `csrf=${window.CSRF_TOKEN}&reference=${ref}&order_id=${orderId}`
      })
      .then(r => r.json())
      .then(v => {
        if (v.success) {
          window.location.href = window.SITE_URL + '/public/order-tracking.php?id=' + orderId;
        } else {
          hideLoading(btn); showToast('Payment verification failed. Please contact support.', 'error');
        }
      });
    });
  })
  .catch(() => { hideLoading(btn); showToast('Network error', 'error'); });
}
</script>
