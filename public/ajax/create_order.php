<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
requireCustomerLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST only']); exit; }
if (!verifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['error'=>'Invalid request']); exit; }

$cart = getCart();
if (empty($cart['items'])) { echo json_encode(['error'=>'Cart is empty']); exit; }

$customerId     = (int)$_SESSION['customer_id'];
$vendorId       = (int)$cart['vendor_id'];
$items          = array_values($cart['items']);
$deliveryAddr   = sanitize($_POST['delivery_address'] ?? '');
$deliveryTown   = sanitize($_POST['delivery_town'] ?? '');
$deliveryLga    = sanitize($_POST['delivery_lga'] ?? '');
$notes          = sanitize($_POST['delivery_notes'] ?? '');
$payMethod      = sanitize($_POST['payment_method'] ?? 'paystack');
$scheduledTime  = sanitize($_POST['scheduled_time'] ?? '');
$deliveryFee    = (float)($cart['delivery_fee'] ?? 0);

if (!$deliveryAddr || !$deliveryTown || !$deliveryLga) { echo json_encode(['error'=>'Delivery address incomplete']); exit; }

$result = createOrder($customerId, $vendorId, $items, $deliveryAddr, $deliveryTown, $deliveryLga, $payMethod, $deliveryFee, $scheduledTime ?: null, $notes);
if (!$result['success']) { echo json_encode(['error' => $result['error'] ?? 'Order failed']); exit; }

$orderId    = $result['order_id'];
$orderNum   = $result['order_number'];
$total      = getCartTotal() + $deliveryFee;
$reference  = 'TM_' . $orderId . '_' . time();

// Store reference in session for verification
$_SESSION['pending_order_id']  = $orderId;
$_SESSION['pending_reference'] = $reference;

echo json_encode(['success'=>true, 'order_id'=>$orderId, 'order_number'=>$orderNum, 'reference'=>$reference, 'amount'=>$total]);
