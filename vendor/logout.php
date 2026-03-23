<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
unset($_SESSION['vendor_id'], $_SESSION['vendor_name']);
session_destroy();
header('Location: ' . SITE_URL . '/vendor/login.php');
exit;
