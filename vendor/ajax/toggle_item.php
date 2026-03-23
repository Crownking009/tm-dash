<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
requireVendorLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST only']); exit; }
if (!verifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['error'=>'CSRF']); exit; }
$itemId = (int)($_POST['item_id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("UPDATE menu_items SET is_available = 1 - is_available WHERE id=? AND vendor_id=?");
$stmt->bind_param('ii', $itemId, $_SESSION['vendor_id']);
echo json_encode(['success' => $stmt->execute()]);
