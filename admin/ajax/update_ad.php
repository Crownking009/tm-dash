<?php
require_once __DIR__ . '/../../includes/functions.php';
startSession();
header('Content-Type: application/json');
requireAdminLogin();
if (!verifyCsrf($_POST['csrf']??'')) { echo json_encode(['error'=>'CSRF']); exit; }
$id = (int)($_POST['ad_id']??0);
$status = sanitize($_POST['status']??'');
if (!in_array($status,['pending','active','expired','rejected'])) { echo json_encode(['error'=>'Invalid status']); exit; }
$db = getDB();
$s = $db->prepare("UPDATE ads SET status=? WHERE id=?"); $s->bind_param('si',$status,$id);
echo json_encode(['success'=>$s->execute()]);
