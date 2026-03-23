<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? 'get';

// CSRF check for mutations
if (in_array($action, ['add','update','remove','clear'])) {
    if (!verifyCsrf($_POST['csrf'] ?? '')) {
        echo json_encode(['error' => 'Invalid request']); exit;
    }
}

switch ($action) {
    case 'add':
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $instructions = sanitize($_POST['instructions'] ?? '');
        $result = addToCart($itemId, $qty, $instructions);
        echo json_encode($result);
        break;

    case 'update':
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 0);
        updateCartQuantity($itemId, $qty);
        echo json_encode(['success' => true, 'count' => getCartCount(), 'total' => getCartTotal()]);
        break;

    case 'remove':
        $itemId = (int)($_POST['item_id'] ?? 0);
        removeFromCart($itemId);
        echo json_encode(['success' => true, 'count' => getCartCount()]);
        break;

    case 'clear':
        clearCart();
        echo json_encode(['success' => true, 'count' => 0]);
        break;

    case 'get':
    default:
        $cart = getCart();
        ob_start();
        if (empty($cart['items'])) {
            echo '<div class="empty-state" style="padding:32px 0"><div class="icon">🛒</div><p>Your cart is empty</p></div>';
        } else {
            foreach ($cart['items'] as $item): ?>
            <div class="cart-item" id="citem-<?= $item['id'] ?>">
                <img src="<?= imgUrl($item['image'], 'food') ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                <div style="flex:1;min-width:0">
                    <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="item-price"><?= formatMoney($item['price']) ?> each</div>
                    <div class="qty-ctrl">
                        <button class="qty-btn" onclick="updateCartQty(<?= $item['id'] ?>, <?= $item['quantity']-1 ?>)">−</button>
                        <span class="qty-num"><?= $item['quantity'] ?></span>
                        <button class="qty-btn" onclick="updateCartQty(<?= $item['id'] ?>, <?= $item['quantity']+1 ?>)">+</button>
                        <button onclick="removeFromCart(<?= $item['id'] ?>)" style="margin-left:auto;background:none;border:none;cursor:pointer;color:var(--gray-500);font-size:16px" title="Remove">✕</button>
                    </div>
                </div>
                <div style="font-weight:800;color:var(--orange);font-family:var(--font-display);white-space:nowrap"><?= formatMoney($item['subtotal']) ?></div>
            </div>
            <?php endforeach;
        }
        $html = ob_get_clean();

        // Footer HTML
        ob_start();
        if (!empty($cart['items'])) {
            $subtotal = getCartTotal();
            $delivery = $cart['delivery_fee'] ?? 0;
            $total = $subtotal + $delivery;
            ?>
            <div class="cart-total-row"><span>Subtotal</span><span><?= formatMoney($subtotal) ?></span></div>
            <div class="cart-total-row"><span>Delivery</span><span><?= $delivery > 0 ? formatMoney($delivery) : '<span style="color:var(--green)">Free</span>' ?></span></div>
            <div class="cart-total-row grand"><span>Total</span><span><?= formatMoney($total) ?></span></div>
            <a href="<?= SITE_URL ?>/public/checkout.php" class="btn btn-primary btn-block mt-2" style="margin-top:16px">Proceed to Checkout →</a>
            <button onclick="if(confirm('Clear cart?')){fetch(window.SITE_URL+'/public/ajax/cart.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=clear&csrf='+window.CSRF_TOKEN}).then(()=>{updateCartBadge(0);closeCart();})}" class="btn btn-secondary btn-block btn-sm" style="margin-top:8px">Clear Cart</button>
            <?php
        }
        $footerHtml = ob_get_clean();

        echo json_encode([
            'success' => true,
            'count'   => getCartCount(),
            'html'    => $html,
            'footer_html' => $footerHtml,
            'total'   => getCartTotal(),
        ]);
        break;
}
