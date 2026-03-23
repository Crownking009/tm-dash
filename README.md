# TM-Dash — Multivendor Food Delivery Platform
## Ogun State, Nigeria

---

## 🚀 SETUP INSTRUCTIONS

### Step 1: Upload Files
Extract this folder to your cPanel public_html directory (or a subdirectory like `public_html/tm-dash`).

### Step 2: Create Database
1. Log into cPanel → MySQL Databases
2. Create a new database (e.g. `yourusername_tmdash`)
3. Create a database user and assign ALL privileges
4. Open phpMyAdmin → select your database → Import → choose `config/schema.sql`

### Step 3: Configure the App
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'yourusername_dbuser');   // Your cPanel DB username
define('DB_PASS', 'your_db_password');       // Your DB password
define('DB_NAME', 'yourusername_tmdash');    // Your DB name
define('SITE_URL', 'https://tm-dash.com');  // Your domain (no trailing slash)
```

### Step 4: Set Paystack Keys
Edit `config/database.php` OR go to Admin Panel → Settings after login:
```php
define('PAYSTACK_PUBLIC_KEY', 'pk_live_XXXXXXXXXXXXXXXX');
define('PAYSTACK_SECRET_KEY', 'sk_live_XXXXXXXXXXXXXXXX');
```
Get keys at: https://dashboard.paystack.com

### Step 5: Set Folder Permissions
Via cPanel File Manager or FTP, set the `uploads/` folder to **755**:
```
chmod 755 uploads/
chmod 755 uploads/restaurants/
chmod 755 uploads/foods/
chmod 755 uploads/banners/
```

### Step 6: Login as Admin
- URL: `https://yourdomain.com/admin/login.php`
- Email: `admin@tm-dash.com`
- **Default password: `password`** ← CHANGE THIS IMMEDIATELY after first login!

---

## 📁 FOLDER STRUCTURE

```
tm-dash/
├── index.php               ← Homepage
├── .htaccess               ← Security & caching rules
├── config/
│   ├── database.php        ← DB config & site settings ⚠️ EDIT THIS
│   └── schema.sql          ← Full database schema (import to MySQL)
├── includes/
│   ├── functions.php       ← All helper functions
│   ├── header_public.php   ← Public site header/navbar
│   └── footer_public.php   ← Public site footer
├── assets/
│   ├── css/style.css       ← Global styles
│   └── js/main.js          ← Global JavaScript
├── public/                 ← Customer-facing pages
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   ├── dashboard.php       ← Customer order history
│   ├── profile.php
│   ├── restaurants.php     ← Restaurant listing
│   ├── restaurant.php      ← Restaurant detail + menu
│   ├── search.php
│   ├── checkout.php
│   ├── order-tracking.php
│   ├── forgot-password.php
│   ├── ajax/               ← AJAX endpoints
│   └── partials/           ← Reusable HTML components
├── vendor/                 ← Restaurant owner portal
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── orders.php
│   ├── menu.php
│   ├── earnings.php
│   ├── withdrawal.php
│   ├── profile.php
│   ├── ajax/
│   └── includes/
├── admin/                  ← Admin panel
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── vendors.php
│   ├── customers.php
│   ├── orders.php
│   ├── payouts.php
│   ├── revenue.php
│   ├── locations.php
│   ├── ads.php
│   ├── vendor-managers.php
│   ├── settings.php
│   ├── ajax/
│   └── includes/
├── vendor-manager/         ← Vendor manager portal
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── vendors.php
│   ├── onboarding.php
│   └── includes/
└── uploads/                ← User-uploaded images
    ├── restaurants/
    ├── foods/
    └── banners/
```

---

## 🔐 DEFAULT LOGINS

| Role | URL | Email | Password |
|------|-----|-------|----------|
| Super Admin | /admin/login.php | admin@tm-dash.com | password |
| Vendor | /vendor/login.php | Register at /vendor/register.php | — |
| Customer | /public/login.php | Register at /public/register.php | — |
| Vendor Manager | /vendor-manager/login.php | Created by admin | — |

⚠️ **CHANGE THE ADMIN PASSWORD IMMEDIATELY AFTER FIRST LOGIN!**

---

## 💰 BUSINESS LOGIC

- **Commission**: Admin takes 30% of every order total (configurable in Settings)
- **Vendor earns**: 70% of order total credited to vendor wallet on delivery
- **Delivery fee**: Set by vendor, goes to vendor (not platform)
- **Payouts**: Vendor requests withdrawal → Admin manually pays via bank transfer
- **Paystack**: Admin collects all payments, handles settlement

---

## 📱 PAYMENT SETUP

1. Create Paystack account at paystack.com
2. Complete KYC/Business verification
3. Get your live API keys from dashboard.paystack.com
4. Add keys to config/database.php or Admin → Settings
5. In Paystack dashboard, set webhook URL to: `https://yourdomain.com/public/ajax/verify_payment.php`

---

## 🗺️ LOCATION SYSTEM

Three-layer location detection:
1. **GPS** (browser geolocation) → OpenStreetMap reverse geocoding
2. **Dropdown** of all Ogun State towns/LGAs (preloaded in database)
3. **Manual entry** as fallback

---

## ⚙️ CUSTOMIZATION

- **Colors**: Edit CSS variables in `assets/css/style.css` (change `--orange: #FF9900`)
- **Commission rate**: Admin Panel → Settings → Commission Rate
- **Commission can also be per-vendor**: Each vendor has a `commission_rate` field
- **Min withdrawal**: Admin Panel → Settings → Minimum Withdrawal

---

## 🛠️ TECH STACK

- **Backend**: PHP 7.4+ (Core PHP, no framework)
- **Database**: MySQL 5.7+ / MariaDB 10+
- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Payments**: Paystack API
- **Maps**: OpenStreetMap + Nominatim (free, no API key)
- **Charts**: Chart.js (CDN)
- **Fonts**: Google Fonts (Syne + DM Sans)
- **Hosting**: Shared hosting / cPanel compatible

---

## 🐛 TROUBLESHOOTING

**Blank page / errors**: Enable PHP error display by adding to top of database.php:
```php
ini_set('display_errors', 1); error_reporting(E_ALL);
```

**Upload not working**: Check uploads/ folder permissions (must be 755 or 777)

**Sessions not working**: Make sure SITE_URL in database.php matches your actual domain exactly

**Paystack not working**: Ensure you're using live keys (not test keys) in production

---

Built with ❤️ for Ogun State, Nigeria.
