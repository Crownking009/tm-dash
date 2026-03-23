<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
requireVendorLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST only']); exit; }
if (!verifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['error'=>'Invalid CSRF']); exit; }
$orderId = (int)($_POST['order_id'] ?? 0);
$status  = sanitize($_POST['status'] ?? '');
$allowed = ['confirmed','preparing','dispatched','delivered','cancelled'];
if (!in_array($status, $allowed)) { echo json_encode(['error'=>'Invalid status']); exit; }
$db = getDB();
$check = $db->prepare("SELECT * FROM orders WHERE id=? AND vendor_id=?");
$check->bind_param('ii', $orderId, $_SESSION['vendor_id']);
$check->execute();
$order = $check->get_result()->fetch_assoc();
if (!$order) { echo json_encode(['error'=>'Order not found']); exit; }
$extra = ['rider_name'=>sanitize($_POST['rider_name']??''), 'rider_phone'=>sanitize($_POST['rider_phone']??''), 'cancel_reason'=>sanitize($_POST['cancel_reason']??'Rejected by restaurant')];
$ok = updateOrderStatus($orderId, $status, $extra);
if ($ok) {
    $statusLabels = ['confirmed'=>'Confirmed','preparing'=>'Preparing','dispatched'=>'Out for delivery','delivered'=>'Delivered','cancelled'=>'Cancelled'];
    sendNotification('customer', $order['customer_id'], 'Order Update', "Your order #{$order['order_number']} is now: " . ($statusLabels[$status]??$status), 'order', $orderId);
    echo json_encode(['success'=>true, 'status'=>$status]);
} else {
    echo json_encode(['error'=>'Update failed']);
}
