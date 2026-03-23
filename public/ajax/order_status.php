<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error'=>'No ID']); exit; }

// Only customer who owns order or any logged-in user with same order
$order = getOrder($id);
if (!$order) { echo json_encode(['error'=>'Not found']); exit; }

// Optional: verify ownership
if (isCustomerLoggedIn() && $order['customer_id'] != $_SESSION['customer_id']) {
    echo json_encode(['error'=>'Unauthorized']); exit;
}

echo json_encode([
    'status'       => $order['order_status'],
    'payment'      => $order['payment_status'],
    'confirmed_at' => $order['confirmed_at'],
    'preparing_at' => $order['preparing_at'],
    'dispatched_at'=> $order['dispatched_at'],
    'delivered_at' => $order['delivered_at'],
    'rider_name'   => $order['rider_name'],
    'rider_phone'  => $order['rider_phone'],
]);
