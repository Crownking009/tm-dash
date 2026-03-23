<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
requireCustomerLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST only']); exit; }
if (!verifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['error'=>'Invalid CSRF']); exit; }
$orderId = (int)($_POST['order_id'] ?? 0);
$order = getOrder($orderId);
if (!$order || $order['customer_id'] != $_SESSION['customer_id']) { echo json_encode(['error'=>'Order not found']); exit; }
if (!in_array($order['order_status'], ['pending','confirmed'])) { echo json_encode(['error'=>'Order cannot be cancelled at this stage']); exit; }
$ok = updateOrderStatus($orderId, 'cancelled', ['cancel_reason' => 'Cancelled by customer']);
if ($ok) {
    sendNotification('vendor', $order['vendor_id'], 'Order Cancelled', "Order #{$order['order_number']} was cancelled by customer.", 'order', $orderId);
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['error'=>'Could not cancel order']);
}
