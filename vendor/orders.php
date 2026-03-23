<?php
$pageTitle = 'Orders — Vendor Portal';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorLogin();
$vendor = getCurrentVendor();
$db = getDB();

$filter = sanitize($_GET['filter'] ?? 'active');
$page   = max(1,(int)($_GET['page']??1));
$perPage = 15; $offset = ($page-1)*$perPage;

$allowedFilters = ['active'=>"o.order_status IN ('pending','confirmed','preparing','dispatched')",'all'=>'1=1','pending'=>"o.order_status='pending'",'delivered'=>"o.order_status='delivered'",'cancelled'=>"o.order_status='cancelled'"];
$where = $allowedFilters[$filter] ?? $allowedFilters['active'];

$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o WHERE o.vendor_id=? AND $where");
$countStmt->bind_param('i',$vendor['id']); $countStmt->execute();
$total = $countStmt->get_result()->fetch_row()[0];
$totalPages = ceil($total/$perPage);

$stmt = $db->prepare("SELECT o.*, c.name as customer_name, c.phone as customer_phone FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.vendor_id=? AND $where ORDER BY FIELD(o.order_status,'pending','confirmed','preparing','dispatched','delivered','cancelled'), o.created_at DESC LIMIT ? OFFSET ?");
$stmt->bind_param('iii',$vendor['id'],$perPage,$offset);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// If viewing specific order
$activeOrder = null;
if (isset($_GET['id'])) {
    $orderStmt = $db->prepare("SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.id=? AND o.vendor_id=?");
    $orderStmt->bind_param('ii',(int)$_GET['id'],$vendor['id']);
    $orderStmt->execute();
    $activeOrder = $orderStmt->get_result()->fetch_assoc();
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="orders-page">
  <!-- Filter Tabs -->
  <div class="filter-tabs mb-3">
    <?php
      $tabs = ['active'=>'Active','pending'=>'Pending','all'=>'All Orders','delivered'=>'Delivered','cancelled'=>'Cancelled'];
      foreach ($tabs as $key => $label):
        $count = '';
        if ($key === 'active') { $cnt = $db->prepare("SELECT COUNT(*) FROM orders WHERE vendor_id=? AND order_status IN ('pending','confirmed','preparing','dispatched')"); $cnt->bind_param('i',$vendor['id']); $cnt->execute(); $c=$cnt->get_result()->fetch_row()[0]; $count = $c>0 ? " ($c)" : ''; }
    ?>
    <a href="?filter=<?= $key ?>" class="filter-tab <?= $filter===$key?'active':'' ?>"><?= $label ?><?= $count ?></a>
    <?php endforeach; ?>
  </div>

  <div class="orders-split-layout">
    <!-- ORDER LIST -->
    <div class="orders-list-col">
      <?php if (empty($orders)): ?>
        <div class="empty-state"><div class="icon">🧾</div><p>No orders found</p></div>
      <?php else: ?>
        <?php foreach ($orders as $o): ?>
        <a href="?filter=<?= $filter ?>&id=<?= $o['id'] ?>" class="order-item-card <?= ($activeOrder && $activeOrder['id']==$o['id'])?'active':'' ?> <?= $o['order_status']==='pending'?'has-new':'' ?>">
          <div class="oic-top">
            <strong>#<?= $o['order_number'] ?></strong>
            <span class="badge status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span>
          </div>
          <div class="oic-customer"><?= htmlspecialchars($o['customer_name']) ?></div>
          <div class="oic-bottom">
            <span class="oic-amount"><?= formatMoney($o['total_amount']) ?></span>
            <span class="text-gray text-xs"><?= timeAgo($o['created_at']) ?></span>
          </div>
        </a>
        <?php endforeach; ?>
        <?php if ($totalPages > 1): ?>
        <div class="pagination" style="padding:16px 0">
          <?php if ($page>1): ?><a href="?filter=<?= $filter ?>&page=<?=$page-1?>">←</a><?php endif; ?>
          <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
            <?php if($i===$page): ?><span class="active"><?=$i?></span><?php else: ?><a href="?filter=<?= $filter ?>&page=<?=$i?>"><?=$i?></a><?php endif; ?>
          <?php endfor; ?>
          <?php if ($page<$totalPages): ?><a href="?filter=<?= $filter ?>&page=<?=$page+1?>">→</a><?php endif; ?>
        </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <!-- ORDER DETAIL -->
    <div class="order-detail-col">
      <?php if ($activeOrder): ?>
      <?php $orderItems = getOrderItems($activeOrder['id']); ?>
      <div class="order-detail-card">
        <div class="od-header">
          <div>
            <h3>Order #<?= $activeOrder['order_number'] ?></h3>
            <p class="text-gray text-small"><?= formatDate($activeOrder['created_at']) ?></p>
          </div>
          <span class="badge status-<?= $activeOrder['order_status'] ?>"><?= ucfirst($activeOrder['order_status']) ?></span>
        </div>

        <!-- Customer Info -->
        <div class="od-section">
          <h4>👤 Customer</h4>
          <p><strong><?= htmlspecialchars($activeOrder['customer_name']) ?></strong></p>
          <p>📞 <a href="tel:<?= htmlspecialchars($activeOrder['customer_phone']) ?>"><?= htmlspecialchars($activeOrder['customer_phone']) ?></a></p>
          <p>📍 <?= htmlspecialchars($activeOrder['delivery_address']) ?>, <?= htmlspecialchars($activeOrder['delivery_town']) ?></p>
          <?php if ($activeOrder['delivery_notes']): ?><p class="text-gray text-small">Note: <?= htmlspecialchars($activeOrder['delivery_notes']) ?></p><?php endif; ?>
        </div>

        <!-- Items -->
        <div class="od-section">
          <h4>🍽️ Items</h4>
          <?php foreach ($orderItems as $item): ?>
          <div class="od-item"><span class="od-qty"><?= $item['quantity'] ?>×</span><span><?= htmlspecialchars($item['item_name']) ?></span><span><?= formatMoney($item['subtotal']) ?></span></div>
          <?php endforeach; ?>
          <div class="od-totals">
            <div class="od-total-row"><span>Subtotal</span><span><?= formatMoney($activeOrder['subtotal']) ?></span></div>
            <div class="od-total-row"><span>Delivery</span><span><?= formatMoney($activeOrder['delivery_fee']) ?></span></div>
            <div class="od-total-row grand"><span>Total</span><span><?= formatMoney($activeOrder['total_amount']) ?></span></div>
            <div class="od-total-row" style="color:var(--green)"><span>Your Earnings (70%)</span><span><?= formatMoney($activeOrder['vendor_amount']) ?></span></div>
          </div>
        </div>

        <!-- Status Actions -->
        <?php if (!in_array($activeOrder['order_status'],['delivered','cancelled'])): ?>
        <div class="od-section">
          <h4>⚡ Update Status</h4>
          <?php
            $nextMap = [
              'pending'   => ['status'=>'confirmed',  'label'=>'✓ Confirm Order',   'cls'=>'btn-primary'],
              'confirmed' => ['status'=>'preparing',  'label'=>'🍳 Start Preparing', 'cls'=>'btn-primary'],
              'preparing' => ['status'=>'dispatched', 'label'=>'🚀 Mark Dispatched', 'cls'=>'btn-success'],
              'dispatched'=> ['status'=>'delivered',  'label'=>'✓ Mark Delivered',   'cls'=>'btn-success'],
            ];
            $next = $nextMap[$activeOrder['order_status']] ?? null;
          ?>
          <?php if ($next): ?>
          <button onclick="updateStatus(<?= $activeOrder['id'] ?>,'<?= $next['status'] ?>')" class="btn <?= $next['cls'] ?> btn-block mb-1" id="status-btn"><?= $next['label'] ?></button>
          <?php endif; ?>
          <?php if ($activeOrder['order_status'] === 'dispatched'): ?>
          <div class="form-group mt-2">
            <label class="form-label">Rider Name (optional)</label>
            <input type="text" id="rider_name" class="form-control form-control-sm" placeholder="Rider's name">
            <input type="text" id="rider_phone" class="form-control form-control-sm mt-1" placeholder="Rider's phone">
          </div>
          <?php endif; ?>
          <?php if ($activeOrder['order_status'] === 'pending'): ?>
          <button onclick="updateStatus(<?= $activeOrder['id'] ?>,'cancelled')" class="btn btn-danger btn-sm btn-block">✗ Reject Order</button>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($activeOrder['is_scheduled']): ?>
        <div class="od-section">
          <div class="flash flash-info" style="margin:0">⏰ Scheduled for: <?= formatDate($activeOrder['scheduled_time']) ?></div>
        </div>
        <?php endif; ?>
      </div>

      <?php else: ?>
      <div class="empty-state" style="padding:60px 20px">
        <div class="icon">👈</div>
        <h3>Select an Order</h3>
        <p>Click an order from the list to manage it</p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<style>
.filter-tabs{display:flex;gap:8px;flex-wrap:wrap}
.filter-tab{padding:8px 16px;border-radius:100px;border:2px solid var(--gray-100);background:var(--white);font-size:13px;font-weight:600;text-decoration:none;color:var(--dark);transition:var(--transition)}
.filter-tab:hover,.filter-tab.active{background:var(--orange);border-color:var(--orange);color:var(--white)}
.orders-split-layout{display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start}
.orders-list-col{max-height:80vh;overflow-y:auto;display:flex;flex-direction:column;gap:8px}
.order-item-card{display:block;background:var(--white);border-radius:var(--radius-sm);padding:14px;box-shadow:var(--shadow);cursor:pointer;text-decoration:none;color:var(--dark);border:2px solid transparent;transition:var(--transition)}
.order-item-card:hover,.order-item-card.active{border-color:var(--orange);color:var(--dark)}
.order-item-card.has-new{border-left:4px solid var(--orange)}
.oic-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:4px}
.oic-customer{font-size:13px;color:var(--gray-700);margin-bottom:6px}
.oic-bottom{display:flex;justify-content:space-between;align-items:center}
.oic-amount{font-weight:800;color:var(--orange);font-family:var(--font-display)}
.order-detail-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden}
.od-header{padding:20px 24px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:flex-start}
.od-section{padding:16px 24px;border-bottom:1px solid var(--gray-100)}
.od-section h4{font-size:13px;text-transform:uppercase;letter-spacing:.06em;color:var(--gray-500);margin-bottom:10px}
.od-section p{font-size:13px;margin-bottom:4px}
.od-item{display:flex;gap:8px;align-items:center;font-size:13px;padding:4px 0}
.od-qty{background:var(--orange-light);color:var(--orange-dark);padding:1px 6px;border-radius:4px;font-weight:700;font-size:11px}
.od-item span:last-child{margin-left:auto;font-weight:700}
.od-totals{margin-top:10px;border-top:1px solid var(--gray-100);padding-top:8px}
.od-total-row{display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;color:var(--gray-700)}
.od-total-row.grand{font-family:var(--font-display);font-size:1rem;font-weight:800;color:var(--dark);padding-top:4px}
.form-control-sm{padding:8px 12px;font-size:13px}
@media(max-width:900px){.orders-split-layout{grid-template-columns:1fr}}
</style>
<script>
function updateStatus(orderId, status) {
  const btn = document.getElementById('status-btn');
  const riderName = document.getElementById('rider_name')?.value || '';
  const riderPhone = document.getElementById('rider_phone')?.value || '';
  if (btn) showLoading(btn);
  fetch(window.SITE_URL + '/vendor/ajax/update_order.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `csrf=${window.CSRF_TOKEN}&order_id=${orderId}&status=${status}&rider_name=${encodeURIComponent(riderName)}&rider_phone=${encodeURIComponent(riderPhone)}`
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) { showToast('Order updated!', 'success'); setTimeout(()=>location.reload(),800); }
    else { if(btn)hideLoading(btn); showToast(d.error||'Error','error'); }
  });
}
// Auto-refresh active orders every 15s
setTimeout(() => location.reload(), 15000);
</script>
