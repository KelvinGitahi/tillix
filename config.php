<?php
/**
 * Tillix — Retail POS Configuration
 */

// App info
define('APP_NAME', 'Tillix');
define('APP_VERSION', '2.0.0');
define('APP_TAGLINE', 'Retail POS');

// Paths
define('BASE_PATH', __DIR__);
define('DATA_PATH', BASE_PATH . '/data');
define('DB_FILE', DATA_PATH . '/tillix.db');

// Database driver: 'sqlite' or 'mysql'
// Override via config.local.php or environment variable TILLIX_DB_DRIVER
define('DB_DRIVER', getenv('TILLIX_DB_DRIVER') ?: 'sqlite');

// MySQL configuration (only used when DB_DRIVER === 'mysql')
// Override via config.local.php or environment variables
define('DB_HOST', getenv('TILLIX_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('TILLIX_DB_PORT') ?: 3306);
define('DB_NAME', getenv('TILLIX_DB_NAME') ?: 'tillix');
define('DB_USER', getenv('TILLIX_DB_USER') ?: 'root');
define('DB_PASS', getenv('TILLIX_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Load local config overrides (gitignored, never committed)
$configLocal = BASE_PATH . '/config.local.php';
if (file_exists($configLocal)) {
    require_once $configLocal;
}

// Server
define('APP_PORT', 8080);
define('APP_HOST', 'localhost');

// Session
define('SESSION_TIMEOUT', 900); // 15 minutes of inactivity
define('PIN_MIN_LENGTH', 4);
define('PIN_MAX_LENGTH', 6);

// Currency
define('CURRENCY_CODE', 'KES');
define('CURRENCY_SYMBOL', 'KSh');

// Tax (VAT in Kenya = 16%, disabled by default)
define('TAX_ENABLED', false);
define('TAX_RATE', 16);

// Order number prefix
define('ORDER_PREFIX', 'TLX');

// Timezone
date_default_timezone_set('Africa/Nairobi');

// Error reporting (disable in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
