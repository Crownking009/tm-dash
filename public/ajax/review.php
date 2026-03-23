<?php
// review.php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
requireCustomerLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST only']); exit; }
if (!verifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['error'=>'Invalid CSRF']); exit; }
$orderId = (int)($_POST['order_id'] ?? 0);
$rating  = (int)($_POST['rating'] ?? 0);
$review  = sanitize($_POST['review'] ?? '');
if ($rating < 1 || $rating > 5) { echo json_encode(['error'=>'Invalid rating']); exit; }
$order = getOrder($orderId);
if (!$order || $order['customer_id'] != $_SESSION['customer_id'] || $order['order_status'] !== 'delivered') { echo json_encode(['error'=>'Order not eligible']); exit; }
if ($order['rating']) { echo json_encode(['error'=>'Already reviewed']); exit; }
$db = getDB();
$stmt = $db->prepare("UPDATE orders SET rating=?, review=?, reviewed_at=NOW() WHERE id=?");
$stmt->bind_param('isi', $rating, $review, $orderId);
$stmt->execute();
// Update vendor rating
$db->query("UPDATE vendors v SET rating=(SELECT AVG(o.rating) FROM orders o WHERE o.vendor_id=v.id AND o.rating IS NOT NULL), total_reviews=(SELECT COUNT(*) FROM orders o WHERE o.vendor_id=v.id AND o.rating IS NOT NULL) WHERE v.id={$order['vendor_id']}");
echo json_encode(['success'=>true]);
