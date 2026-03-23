-- TM-Dash Full Database Schema
-- Run this in phpMyAdmin or MySQL CLI


-- ============================================================
-- USERS TABLE (customers)
-- ============================================================
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    address TEXT,
    town VARCHAR(100),
    lga VARCHAR(100),
    state VARCHAR(100) DEFAULT 'Ogun',
    lat DECIMAL(10,8),
    lng DECIMAL(11,8),
    profile_image VARCHAR(255),
    is_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_expires DATETIME,
    status ENUM('active','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- ADMIN TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin','admin') DEFAULT 'admin',
    status ENUM('active','inactive') DEFAULT 'active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default super admin (password: Admin@1234 - change after first login)
INSERT INTO admins (name, email, password, role) VALUES
('Super Admin', 'admin@tm-dash.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- ============================================================
-- VENDOR MANAGERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS vendor_managers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    assigned_lgas TEXT, -- JSON array of LGA names they manage
    status ENUM('active','inactive') DEFAULT 'active',
    created_by INT,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- VENDORS (RESTAURANTS) TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS vendors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    email VARCHAR(191) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    description TEXT,
    address TEXT,
    town VARCHAR(100),
    lga VARCHAR(100),
    state VARCHAR(100) DEFAULT 'Ogun',
    lat DECIMAL(10,8),
    lng DECIMAL(11,8),
    logo VARCHAR(255),
    banner VARCHAR(255),
    opening_time TIME DEFAULT '08:00:00',
    closing_time TIME DEFAULT '22:00:00',
    open_days VARCHAR(255) DEFAULT 'Mon,Tue,Wed,Thu,Fri,Sat,Sun',
    delivery_fee DECIMAL(10,2) DEFAULT 0.00,
    free_delivery TINYINT(1) DEFAULT 0,
    min_order DECIMAL(10,2) DEFAULT 0.00,
    delivery_time_min INT DEFAULT 30, -- in minutes
    delivery_time_max INT DEFAULT 60,
    coverage_areas TEXT, -- JSON array of towns/LGAs served
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_reviews INT DEFAULT 0,
    total_orders INT DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    featured_expires DATETIME,
    commission_rate DECIMAL(5,2) DEFAULT 30.00,
    bank_name VARCHAR(100),
    bank_account_number VARCHAR(20),
    bank_account_name VARCHAR(150),
    wallet_balance DECIMAL(10,2) DEFAULT 0.00,
    total_earned DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('pending','active','suspended','rejected') DEFAULT 'pending',
    approved_by INT,
    approved_at DATETIME,
    managed_by INT,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (approved_by) REFERENCES admins(id) ON DELETE SET NULL,
    FOREIGN KEY (managed_by) REFERENCES vendor_managers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- FOOD CATEGORIES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS food_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(255),
    slug VARCHAR(100) UNIQUE,
    sort_order INT DEFAULT 0,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO food_categories (name, icon, slug, sort_order) VALUES
('Rice Dishes', '🍚', 'rice-dishes', 1),
('Soups & Stews', '🍲', 'soups-stews', 2),
('Grills & BBQ', '🍖', 'grills-bbq', 3),
('Shawarma & Wraps', '🌯', 'shawarma-wraps', 4),
('Burgers', '🍔', 'burgers', 5),
('Pizza', '🍕', 'pizza', 6),
('Chicken', '🍗', 'chicken', 7),
('Seafood', '🦐', 'seafood', 8),
('Pasta & Noodles', '🍝', 'pasta-noodles', 9),
('Snacks & Small Chops', '🍟', 'snacks', 10),
('Breakfast', '🍳', 'breakfast', 11),
('Salads & Healthy', '🥗', 'salads-healthy', 12),
('Drinks & Beverages', '🥤', 'drinks', 13),
('Desserts & Sweets', '🍰', 'desserts', 14),
('Local Delicacies', '🫕', 'local-delicacies', 15);

-- ============================================================
-- MENU CATEGORIES (per vendor)
-- ============================================================
CREATE TABLE IF NOT EXISTS vendor_menu_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    sort_order INT DEFAULT 0,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- MENU ITEMS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    category_id INT,
    menu_cat_id INT, -- vendor's own menu category
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2),
    image VARCHAR(255),
    is_available TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    is_spicy TINYINT(1) DEFAULT 0,
    is_vegetarian TINYINT(1) DEFAULT 0,
    prep_time INT DEFAULT 15, -- minutes
    sort_order INT DEFAULT 0,
    total_orders INT DEFAULT 0,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES food_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (menu_cat_id) REFERENCES vendor_menu_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- OGUN STATE LGAs & TOWNS
-- ============================================================
CREATE TABLE IF NOT EXISTS locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lga VARCHAR(100) NOT NULL,
    town VARCHAR(100) NOT NULL,
    status ENUM('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB;

INSERT INTO locations (lga, town) VALUES
('Abeokuta North', 'Abeokuta'),('Abeokuta North', 'Ibereko'),('Abeokuta North', 'Ilugun'),
('Abeokuta South', 'Abeokuta'),('Abeokuta South', 'Ago Oba'),('Abeokuta South', 'Kemta'),
('Ado-Odo/Ota', 'Ota'),('Ado-Odo/Ota', 'Ado-Odo'),('Ado-Odo/Ota', 'Owode'),
('Egbado North', 'Ilaro'),('Egbado North', 'Ajegunle'),('Egbado North', 'Ilobi'),
('Egbado South', 'Owode Egba'),('Egbado South', 'Ilaro'),('Egbado South', 'Igan'),
('Ewekoro', 'Ewekoro'),('Ewekoro', 'Itori'),('Ewekoro', 'Obafemi'),
('Ifo', 'Ifo'),('Ifo', 'Sango-Ota'),('Ifo', 'Akute'),
('Ijebu East', 'Ijebu Igbo'),('Ijebu East', 'Ago-Iwoye'),('Ijebu East', 'Oru'),
('Ijebu North', 'Ijebu-Ode'),('Ijebu North', 'Idowa'),('Ijebu North', 'Oke-Agbo'),
('Ijebu North East', 'Ijebu Igbo'),('Ijebu North East', 'Ago-Iwoye'),
('Ijebu Ode', 'Ijebu-Ode'),('Ijebu Ode', 'Ijasi'),('Ijebu Ode', 'Oke-Sopen'),
('Ikenne', 'Ikenne'),('Ikenne', 'Ilishan'),('Ikenne', 'Sagamu'),
('Imeko Afon', 'Imeko'),('Imeko Afon', 'Afon'),
('Ipokia', 'Ipokia'),('Ipokia', 'Idiroko'),('Ipokia', 'Owode Ketu'),
('Obafemi Owode', 'Ofada'),('Obafemi Owode', 'Owode'),('Obafemi Owode', 'Mowe'),
('Odeda', 'Odeda'),('Odeda', 'Abeokuta'),
('Odogbolu', 'Odogbolu'),('Odogbolu', 'Ijebu-Ode'),
('Ogun Waterside', 'Abigi'),('Ogun Waterside', 'Iwoye Ketu'),
('Remo North', 'Sagamu'),('Remo North', 'Shagamu'),('Remo North', 'Ogijo'),
('Sagamu', 'Sagamu'),('Sagamu', 'Makun'),('Sagamu', 'Oke-Ado'),
('Yewa North', 'Ayetoro'),('Yewa North', 'Ilaro'),
('Yewa South', 'Ilaro'),('Yewa South', 'Owode');

-- ============================================================
-- ORDERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    vendor_id INT NOT NULL,
    delivery_address TEXT NOT NULL,
    delivery_town VARCHAR(100),
    delivery_lga VARCHAR(100),
    delivery_lat DECIMAL(10,8),
    delivery_lng DECIMAL(11,8),
    delivery_notes TEXT,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    commission_amount DECIMAL(10,2) NOT NULL,
    vendor_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('paystack','bank_transfer') NOT NULL,
    payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    payment_reference VARCHAR(100),
    payment_date DATETIME,
    order_status ENUM('pending','confirmed','preparing','dispatched','delivered','cancelled') DEFAULT 'pending',
    scheduled_time DATETIME,
    is_scheduled TINYINT(1) DEFAULT 0,
    confirmed_at DATETIME,
    preparing_at DATETIME,
    dispatched_at DATETIME,
    delivered_at DATETIME,
    cancelled_at DATETIME,
    cancellation_reason TEXT,
    rider_name VARCHAR(150),
    rider_phone VARCHAR(20),
    vendor_note TEXT,
    rating INT, -- 1-5
    review TEXT,
    reviewed_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- ORDER ITEMS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT,
    item_name VARCHAR(200) NOT NULL, -- snapshot
    item_price DECIMAL(10,2) NOT NULL, -- snapshot
    quantity INT NOT NULL DEFAULT 1,
    subtotal DECIMAL(10,2) NOT NULL,
    special_instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- WITHDRAWAL REQUESTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS withdrawals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    bank_name VARCHAR(100),
    account_number VARCHAR(20),
    account_name VARCHAR(150),
    status ENUM('pending','approved','paid','rejected') DEFAULT 'pending',
    admin_note TEXT,
    processed_by INT,
    processed_at DATETIME,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- VENDOR TRANSACTIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS vendor_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    order_id INT,
    withdrawal_id INT,
    type ENUM('credit','debit') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description TEXT,
    balance_after DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    FOREIGN KEY (withdrawal_id) REFERENCES withdrawals(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- ADS / FEATURED LISTINGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS ads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    type ENUM('homepage_banner','featured_restaurant','top_listing','category_banner') NOT NULL,
    image VARCHAR(255),
    title VARCHAR(200),
    link VARCHAR(255),
    position INT DEFAULT 0,
    start_date DATE,
    end_date DATE,
    amount_paid DECIMAL(10,2) DEFAULT 0.00,
    views INT DEFAULT 0,
    clicks INT DEFAULT 0,
    status ENUM('pending','active','expired','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- NOTIFICATIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('customer','vendor','admin','vendor_manager') NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50), -- order_update, payment, payout, system
    reference_id INT, -- order_id or withdrawal_id
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SITE SETTINGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'TM-Dash'),
('site_tagline', 'Order Food Fast in Ogun State'),
('site_email', 'admin@tm-dash.com'),
('site_phone', '+234 000 000 0000'),
('commission_rate', '30'),
('min_withdrawal', '1000'),
('paystack_public', 'YOUR_SECRET_KEY'),
('paystack_secret', 'YOUR_STRIPE_SECRET_KEY'),
('maintenance_mode', '0'),
('whatsapp_number', '+234 000 000 0000'),
('facebook_url', ''),
('instagram_url', ''),
('twitter_url', '');

-- ============================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================
CREATE INDEX idx_vendors_status ON vendors(status);
CREATE INDEX idx_vendors_lga ON vendors(lga);
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_vendor ON orders(vendor_id);
CREATE INDEX idx_orders_status ON orders(order_status);
CREATE INDEX idx_menu_vendor ON menu_items(vendor_id);
CREATE INDEX idx_notifications_user ON notifications(user_type, user_id, is_read);
