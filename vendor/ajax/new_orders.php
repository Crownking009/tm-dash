<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
requireVendorLogin();
$since = (int)($_GET['since'] ?? 0);
$sinceDate = $since > 0 ? date('Y-m-d H:i:s', $since / 1000) : date('Y-m-d H:i:s', strtotime('-30 seconds'));
$db = getDB();
$stmt = $db->prepare("SELECT o.id, o.order_number, o.total_amount, o.created_at, c.name as customer_name FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.vendor_id=? AND o.order_status='pending' AND o.payment_status='paid' AND o.created_at > ? ORDER BY o.created_at DESC");
$stmt->bind_param('is', $_SESSION['vendor_id'], $sinceDate);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
echo json_encode(['orders' => $orders, 'timestamp' => round(microtime(true) * 1000)]);
