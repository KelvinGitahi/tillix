<?php
/**
 * Viva Trends Salon POS — Configuration
 */

// App info
define('APP_NAME', 'Viva Trends');
define('APP_VERSION', '1.0.0');
define('APP_TAGLINE', 'Salon & Spa');

// Paths
define('BASE_PATH', __DIR__);
define('DATA_PATH', BASE_PATH . '/data');
define('DB_FILE', DATA_PATH . '/salon_pos.db');

// Server
define('APP_PORT', 8080);
define('APP_HOST', 'localhost');

// Session
define('SESSION_TIMEOUT', 900); // 15 minutes of inactivity
define('PIN_MIN_LENGTH', 4);
define('PIN_MAX_LENGTH', 6);

// Currency
define('CURRENCY_CODE', 'KES');
define('VT_CURRENCY_SYMBOL', 'KSh');

// Tax (VAT in Kenya = 16%, disabled by default)
define('TAX_ENABLED', false);
define('TAX_RATE', 16);

// Order number prefix
define('ORDER_PREFIX', 'VT');

// Timezone
date_default_timezone_set('Africa/Nairobi');

// Error reporting (disable in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
