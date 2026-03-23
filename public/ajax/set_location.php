<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST only']); exit; }
if (!verifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['error'=>'CSRF']); exit; }
$town = sanitize($_POST['town'] ?? '');
$lga  = sanitize($_POST['lga'] ?? '');
$lat  = (float)($_POST['lat'] ?? 0);
$lng  = (float)($_POST['lng'] ?? 0);
if ($town) { $_SESSION['customer_town'] = $town; $_SESSION['customer_lga'] = $lga; if($lat) $_SESSION['customer_lat']=$lat; if($lng) $_SESSION['customer_lng']=$lng; }
echo json_encode(['success'=>true,'town'=>$town,'lga'=>$lga]);
