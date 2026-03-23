<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
requireCustomerLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST only']); exit; }
if (!verifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['error'=>'Invalid CSRF']); exit; }

$reference = sanitize($_POST['reference'] ?? '');
$orderId   = (int)($_POST['order_id'] ?? 0);

if (!$reference || !$orderId) { echo json_encode(['error'=>'Missing data']); exit; }

// Verify order belongs to customer
$order = getOrder($orderId);
if (!$order || $order['customer_id'] != $_SESSION['customer_id']) {
    echo json_encode(['error'=>'Order not found']); exit;
}

// Verify payment with Paystack
$verification = verifyPaystack($reference);
if (!$verification || !isset($verification['status']) || !$verification['status']) {
    echo json_encode(['error'=>'Paystack error']); exit;
}

$data = $verification['data'] ?? [];
if (($data['status'] ?? '') !== 'success') {
    echo json_encode(['error'=>'Payment not successful: ' . ($data['gateway_response'] ?? 'Unknown error')]); exit;
}

// Check amount matches (amount in kobo)
$paidKobo   = (int)($data['amount'] ?? 0);
$orderTotal = (float)$order['total_amount'];
if ($paidKobo < ($orderTotal * 100 - 100)) { // allow ₦1 tolerance
    echo json_encode(['error'=>'Amount mismatch']); exit;
}

// Update order payment status
$db = getDB();
$stmt = $db->prepare("UPDATE orders SET payment_status='paid', payment_reference=?, payment_date=NOW() WHERE id=?");
$stmt->bind_param('si', $reference, $orderId);
$stmt->execute();

// Notify vendor
sendNotification('vendor', $order['vendor_id'], '💰 Payment Received!', "Order #{$order['order_number']} paid. " . formatMoney($order['total_amount']), 'order', $orderId);

// Clear cart
clearCart();
unset($_SESSION['pending_order_id'], $_SESSION['pending_reference']);

echo json_encode(['success'=>true, 'order_id'=>$orderId]);
