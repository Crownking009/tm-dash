<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
unset($_SESSION['vm_id'], $_SESSION['vm_name']);
session_destroy();
header('Location: ' . SITE_URL . '/vendor-manager/login.php');
exit;
