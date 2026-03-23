<?php
require_once __DIR__ . '/../config/database.php';

// ============================================================
// SESSION MANAGEMENT
// ============================================================
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

// ============================================================
// AUTHENTICATION HELPERS
// ============================================================
function isCustomerLoggedIn() {
    startSession();
    return isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id']);
}
function isVendorLoggedIn() {
    startSession();
    return isset($_SESSION['vendor_id']) && !empty($_SESSION['vendor_id']);
}
function isAdminLoggedIn() {
    startSession();
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}
function isVendorManagerLoggedIn() {
    startSession();
    return isset($_SESSION['vm_id']) && !empty($_SESSION['vm_id']);
}
function requireCustomerLogin() {
    if (!isCustomerLoggedIn()) {
        header('Location: ' . SITE_URL . '/public/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}
function requireVendorLogin() {
    if (!isVendorLoggedIn()) {
        header('Location: ' . SITE_URL . '/vendor/login.php');
        exit;
    }
}
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}
function requireVendorManagerLogin() {
    if (!isVendorManagerLoggedIn()) {
        header('Location: ' . SITE_URL . '/vendor-manager/login.php');
        exit;
    }
}
function getCurrentCustomer() {
    startSession();
    if (!isCustomerLoggedIn()) return null;
    $db = getDB();
    $id = (int)$_SESSION['customer_id'];
    $stmt = $db->prepare("SELECT * FROM customers WHERE id = ? AND status = 'active'");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
function getCurrentVendor() {
    startSession();
    if (!isVendorLoggedIn()) return null;
    $db = getDB();
    $id = (int)$_SESSION['vendor_id'];
    $stmt = $db->prepare("SELECT * FROM vendors WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
function getCurrentAdmin() {
    startSession();
    if (!isAdminLoggedIn()) return null;
    $db = getDB();
    $id = (int)$_SESSION['admin_id'];
    $stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// ============================================================
// SECURITY
// ============================================================
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}
function generateOrderNumber() {
    return 'TM' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}
function csrfToken() {
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verifyCsrf($token) {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ============================================================
// FORMATTING
// ============================================================
function formatMoney($amount) {
    return '&#8358;' . number_format((float)$amount, 2);
}
function formatDate($date, $format = 'd M Y, h:i A') {
    if (!$date) return 'N/A';
    return date($format, strtotime($date));
}
function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff/60) . ' min ago';
    if ($diff < 86400) return floor($diff/3600) . ' hrs ago';
    return date('d M Y', strtotime($datetime));
}
function slugify($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

// ============================================================
// FLASH MESSAGES
// ============================================================
function setFlash($type, $message) {
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash() {
    startSession();
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
function showFlash() {
    $f = getFlash();
    if ($f) {
        $t = $f['type'];
        $m = htmlspecialchars($f['message']);
        echo "<div class='flash flash-{$t}'>{$m}</div>";
    }
}

// ============================================================
// FILE UPLOADS
// ============================================================
function uploadImage($file, $folder = 'general', $maxSize = 5) {
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if ($file['error'] !== UPLOAD_ERR_OK) return ['error' => 'Upload failed'];
    if ($file['size'] > $maxSize * 1024 * 1024) return ['error' => "Max {$maxSize}MB"];
    if (!in_array($file['type'], $allowed)) return ['error' => 'JPEG/PNG/WebP only'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid('img_', true) . '.' . $ext;
    $dir = UPLOAD_PATH . $folder . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        return ['success' => true, 'filename' => $folder . '/' . $filename];
    }
    return ['error' => 'Save failed'];
}
function deleteImage($filename) {
    if ($filename && file_exists(UPLOAD_PATH . $filename)) unlink(UPLOAD_PATH . $filename);
}

// ============================================================
// VENDORS
// ============================================================
function getVendor($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM vendors WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
function getActiveVendors($town = null, $lga = null, $limit = 20, $offset = 0) {
    $db = getDB();
    $sql = "SELECT * FROM vendors WHERE status = 'active'";
    $params = []; $types = '';
    if ($town) {
        $like = "%\"{$town}\"%";
        $sql .= " AND (coverage_areas LIKE ? OR town = ?)";
        $params[] = $like; $params[] = $town; $types .= 'ss';
    } elseif ($lga) {
        $sql .= " AND lga = ?";
        $params[] = $lga; $types .= 's';
    }
    $sql .= " ORDER BY is_featured DESC, rating DESC LIMIT ? OFFSET ?";
    $params[] = $limit; $params[] = $offset; $types .= 'ii';
    $stmt = $db->prepare($sql);
    if (!empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
function isVendorOpen($vendor) {
    $now = date('H:i:s');
    $day = date('D');
    $days = explode(',', $vendor['open_days'] ?? 'Mon,Tue,Wed,Thu,Fri,Sat,Sun');
    if (!in_array($day, $days)) return false;
    return $now >= $vendor['opening_time'] && $now <= $vendor['closing_time'];
}
function getVendorMenuItems($vendorId, $categoryId = null) {
    $db = getDB();
    if ($categoryId) {
        $stmt = $db->prepare("SELECT * FROM menu_items WHERE vendor_id=? AND menu_cat_id=? AND status='active' ORDER BY sort_order ASC");
        $stmt->bind_param('ii', $vendorId, $categoryId);
    } else {
        $stmt = $db->prepare("SELECT * FROM menu_items WHERE vendor_id=? AND status='active' ORDER BY sort_order ASC");
        $stmt->bind_param('i', $vendorId);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
function getVendorMenuCategories($vendorId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM vendor_menu_categories WHERE vendor_id=? AND status='active' ORDER BY sort_order ASC");
    $stmt->bind_param('i', $vendorId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ============================================================
// CART
// ============================================================
function getCart() {
    startSession();
    return $_SESSION['cart'] ?? [];
}
function addToCart($menuItemId, $quantity = 1, $instructions = '') {
    startSession();
    $db = getDB();
    $stmt = $db->prepare("SELECT mi.*, v.name as vendor_name, v.id as vid, v.delivery_fee, v.free_delivery FROM menu_items mi JOIN vendors v ON mi.vendor_id = v.id WHERE mi.id = ? AND mi.status = 'active'");
    $stmt->bind_param('i', $menuItemId);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    if (!$item) return ['error' => 'Item not found'];
    if (isset($_SESSION['cart']['vendor_id']) && $_SESSION['cart']['vendor_id'] != $item['vid']) {
        return ['error' => 'clear_cart', 'vendor_name' => $item['vendor_name']];
    }
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = ['vendor_id' => $item['vid'], 'vendor_name' => $item['vendor_name'], 'delivery_fee' => $item['free_delivery'] ? 0 : $item['delivery_fee'], 'items' => []];
    }
    $price = $item['discount_price'] > 0 ? $item['discount_price'] : $item['price'];
    if (isset($_SESSION['cart']['items'][$menuItemId])) {
        $_SESSION['cart']['items'][$menuItemId]['quantity'] += $quantity;
        $_SESSION['cart']['items'][$menuItemId]['subtotal'] = $_SESSION['cart']['items'][$menuItemId]['quantity'] * $price;
    } else {
        $_SESSION['cart']['items'][$menuItemId] = ['id' => $menuItemId, 'name' => $item['name'], 'price' => $price, 'quantity' => $quantity, 'subtotal' => $price * $quantity, 'image' => $item['image'], 'instructions' => $instructions];
    }
    return ['success' => true, 'count' => getCartCount()];
}
function updateCartQuantity($menuItemId, $quantity) {
    startSession();
    if ($quantity <= 0) { removeFromCart($menuItemId); return; }
    if (isset($_SESSION['cart']['items'][$menuItemId])) {
        $price = $_SESSION['cart']['items'][$menuItemId]['price'];
        $_SESSION['cart']['items'][$menuItemId]['quantity'] = $quantity;
        $_SESSION['cart']['items'][$menuItemId]['subtotal'] = $price * $quantity;
    }
}
function removeFromCart($menuItemId) {
    startSession();
    unset($_SESSION['cart']['items'][$menuItemId]);
    if (empty($_SESSION['cart']['items'])) unset($_SESSION['cart']);
}
function clearCart() {
    startSession();
    unset($_SESSION['cart']);
}
function getCartCount() {
    startSession();
    if (!isset($_SESSION['cart']['items'])) return 0;
    return array_sum(array_column($_SESSION['cart']['items'], 'quantity'));
}
function getCartTotal() {
    startSession();
    if (!isset($_SESSION['cart']['items'])) return 0;
    return array_sum(array_column($_SESSION['cart']['items'], 'subtotal'));
}

// ============================================================
// ORDERS
// ============================================================
function createOrder($customerId, $vendorId, $items, $deliveryAddress, $deliveryTown, $deliveryLga, $paymentMethod, $deliveryFee = 0, $scheduledTime = null, $notes = '') {
    $db = getDB();
    $subtotal = array_sum(array_column($items, 'subtotal'));
    $total = $subtotal + $deliveryFee;
    $commission = round($total * (COMMISSION_RATE / 100), 2);
    $vendorAmt = $total - $commission;
    $orderNum = generateOrderNumber();
    $isScheduled = $scheduledTime ? '1' : '0';

    $stmt = $db->prepare("INSERT INTO orders (order_number,customer_id,vendor_id,delivery_address,delivery_town,delivery_lga,delivery_notes,subtotal,delivery_fee,total_amount,commission_amount,vendor_amount,payment_method,order_status,is_scheduled,scheduled_time) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',?,?)");
    // s=orderNum, i=customerId, i=vendorId, s=addr, s=town, s=lga, s=notes, d=subtotal, d=delivFee, d=total, d=commission, d=vendorAmt, s=payMethod, i=isScheduled, s=scheduledTime
    $stmt->bind_param('siissssdddddsss', $orderNum, $customerId, $vendorId, $deliveryAddress, $deliveryTown, $deliveryLga, $notes, $subtotal, $deliveryFee, $total, $commission, $vendorAmt, $paymentMethod, $isScheduled, $scheduledTime);
    if (!$stmt->execute()) return ['error' => 'Order creation failed: ' . $stmt->error];
    $orderId = $db->insert_id;

    foreach ($items as $item) {
        $stmt2 = $db->prepare("INSERT INTO order_items (order_id,menu_item_id,item_name,item_price,quantity,subtotal,special_instructions) VALUES (?,?,?,?,?,?,?)");
        $stmt2->bind_param('iisdids', $orderId, $item['id'], $item['name'], $item['price'], $item['quantity'], $item['subtotal'], $item['instructions']);
        $stmt2->execute();
    }
    sendNotification('vendor', $vendorId, 'New Order!', "Order #{$orderNum} — " . formatMoney($total), 'order', $orderId);
    return ['success' => true, 'order_id' => $orderId, 'order_number' => $orderNum];
}

function updateOrderStatus($orderId, $status, $extra = []) {
    $db = getDB();
    $timeFields = ['confirmed'=>'confirmed_at','preparing'=>'preparing_at','dispatched'=>'dispatched_at','delivered'=>'delivered_at','cancelled'=>'cancelled_at'];
    $sql = "UPDATE orders SET order_status=?";
    $params = [$status]; $types = 's';
    if (isset($timeFields[$status])) { $sql .= ", {$timeFields[$status]}=NOW()"; }
    if (!empty($extra['rider_name'])) { $sql .= ", rider_name=?, rider_phone=?"; $params[]=$extra['rider_name']; $params[]=$extra['rider_phone']??''; $types.='ss'; }
    if (!empty($extra['cancel_reason'])) { $sql .= ", cancellation_reason=?"; $params[]=$extra['cancel_reason']; $types.='s'; }
    $sql .= " WHERE id=?"; $params[]=$orderId; $types.='i';
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $ok = $stmt->execute();

    if ($status === 'delivered') {
        $order = getOrder($orderId);
        if ($order) {
            $db->query("UPDATE orders SET payment_status='paid' WHERE id={$orderId}");
            $stmt2 = $db->prepare("UPDATE vendors SET wallet_balance=wallet_balance+?, total_earned=total_earned+?, total_orders=total_orders+1 WHERE id=?");
            $stmt2->bind_param('ddi', $order['vendor_amount'], $order['vendor_amount'], $order['vendor_id']);
            $stmt2->execute();
            $desc = "Order #{$order['order_number']} completed";
            $bal = $order['vendor_amount'];
            $stmt3 = $db->prepare("INSERT INTO vendor_transactions (vendor_id,order_id,type,amount,description,balance_after) VALUES (?,?,'credit',?,?,?)");
            $stmt3->bind_param('iidsd', $order['vendor_id'], $orderId, $order['vendor_amount'], $desc, $bal);
            $stmt3->execute();
            $cust = "Your order #{$order['order_number']} has been delivered!";
            sendNotification('customer', $order['customer_id'], 'Order Delivered!', $cust, 'order', $orderId);
        }
    }
    return $ok;
}

function getOrder($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email, v.name as vendor_name, v.phone as vendor_phone, v.logo as vendor_logo FROM orders o JOIN customers c ON o.customer_id=c.id JOIN vendors v ON o.vendor_id=v.id WHERE o.id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
function getOrderByNumber($num) {
    $db = getDB();
    $stmt = $db->prepare("SELECT o.*, c.name as customer_name, v.name as vendor_name FROM orders o JOIN customers c ON o.customer_id=c.id JOIN vendors v ON o.vendor_id=v.id WHERE o.order_number=?");
    $stmt->bind_param('s', $num);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
function getOrderItems($orderId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM order_items WHERE order_id=?");
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ============================================================
// NOTIFICATIONS
// ============================================================
function sendNotification($userType, $userId, $title, $message, $type = 'system', $refId = null) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_type,user_id,title,message,type,reference_id) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param('sisssi', $userType, $userId, $title, $message, $type, $refId);
    return $stmt->execute();
}
function getUnreadNotifications($userType, $userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_type=? AND user_id=? AND is_read=0 ORDER BY created_at DESC LIMIT 20");
    $stmt->bind_param('si', $userType, $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
function getUnreadCount($userType, $userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_type=? AND user_id=? AND is_read=0");
    $stmt->bind_param('si', $userType, $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_row()[0];
}
function markNotificationsRead($userType, $userId) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE user_type=? AND user_id=?");
    $stmt->bind_param('si', $userType, $userId);
    $stmt->execute();
}

// ============================================================
// SETTINGS
// ============================================================
function getSetting($key) {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key=?");
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? $row['setting_value'] : null;
}
function setSetting($key, $value) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?");
    $stmt->bind_param('sss', $key, $value, $value);
    return $stmt->execute();
}

// ============================================================
// LOCATIONS
// ============================================================
function getAllLGAs() {
    $db = getDB();
    return $db->query("SELECT DISTINCT lga FROM locations WHERE status='active' ORDER BY lga")->fetch_all(MYSQLI_ASSOC);
}
function getTownsByLGA($lga) {
    $db = getDB();
    $stmt = $db->prepare("SELECT DISTINCT town FROM locations WHERE lga=? AND status='active' ORDER BY town");
    $stmt->bind_param('s', $lga);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
function getAllTowns() {
    $db = getDB();
    return $db->query("SELECT DISTINCT town, lga FROM locations WHERE status='active' ORDER BY town")->fetch_all(MYSQLI_ASSOC);
}

// ============================================================
// PAYSTACK
// ============================================================
function initializePaystack($email, $amount, $reference, $callbackUrl) {
    $data = ['email'=>$email, 'amount'=>(int)($amount*100), 'reference'=>$reference, 'callback_url'=>$callbackUrl];
    $ch = curl_init('https://api.paystack.co/transaction/initialize');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>json_encode($data), CURLOPT_HTTPHEADER=>['Authorization: Bearer '.PAYSTACK_SECRET_KEY,'Content-Type: application/json']]);
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $res;
}
function verifyPaystack($reference) {
    $ch = curl_init("https://api.paystack.co/transaction/verify/{$reference}");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HTTPHEADER=>['Authorization: Bearer '.PAYSTACK_SECRET_KEY]]);
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $res;
}

// ============================================================
// STATS
// ============================================================
function getVendorStats($vendorId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as total_orders, COALESCE(SUM(vendor_amount),0) as total_earned, SUM(CASE WHEN order_status='delivered' THEN 1 ELSE 0 END) as completed, SUM(CASE WHEN order_status='cancelled' THEN 1 ELSE 0 END) as cancelled FROM orders WHERE vendor_id=? AND payment_status='paid'");
    $stmt->bind_param('i', $vendorId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
function getAdminStats() {
    $db = getDB();
    return [
        'total_vendors'      => $db->query("SELECT COUNT(*) FROM vendors WHERE status='active'")->fetch_row()[0],
        'total_customers'    => $db->query("SELECT COUNT(*) FROM customers WHERE status='active'")->fetch_row()[0],
        'total_orders'       => $db->query("SELECT COUNT(*) FROM orders WHERE payment_status='paid'")->fetch_row()[0],
        'total_revenue'      => $db->query("SELECT COALESCE(SUM(commission_amount),0) FROM orders WHERE payment_status='paid'")->fetch_row()[0],
        'pending_vendors'    => $db->query("SELECT COUNT(*) FROM vendors WHERE status='pending'")->fetch_row()[0],
        'pending_withdrawals'=> $db->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetch_row()[0],
        'today_orders'       => $db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE() AND payment_status='paid'")->fetch_row()[0],
        'today_revenue'      => $db->query("SELECT COALESCE(SUM(commission_amount),0) FROM orders WHERE DATE(created_at)=CURDATE() AND payment_status='paid'")->fetch_row()[0],
    ];
}

// ============================================================
// IMAGE HELPER
// ============================================================
function imgUrl($path, $placeholder = 'food') {
    if ($path && file_exists(UPLOAD_PATH . $path)) return UPLOAD_URL . $path;
    $placeholders = ['food'=>'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=400&q=80','restaurant'=>'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=400&q=80','logo'=>'https://via.placeholder.com/80x80/FF9900/ffffff?text=TM'];
    return $placeholders[$placeholder] ?? $placeholders['food'];
}
