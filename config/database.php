<?php
// TM-Dash Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'oohphvro_tmdashuser');         // Change to your cPanel DB username
define('DB_PASS', 'Jesusislord666');             // Change to your cPanel DB password
define('DB_NAME', 'oohphvro_tmdash');       // Change to your cPanel DB name

// Site Configuration
define('SITE_NAME', 'TM-Dash');
define('SITE_URL', 'https://tm-dash.com'); // Change to https://tm-dash.com in production
define('SITE_EMAIL', 'admin@tm-dash.com');
define('COMMISSION_RATE', 30); // Admin takes 30%, vendor gets 70%

// Paystack Keys (Replace with real keys from dashboard.paystack.com)
define('PAYSTACK_PUBLIC_KEY', 'pk_test_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
define('PAYSTACK_SECRET_KEY', 'sk_test_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');

// Upload paths
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/tm-dash/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');

// Session
define('SESSION_NAME', 'tmdash_session');

// Timezone
date_default_timezone_set('Africa/Lagos');

// Create DB Connection
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
