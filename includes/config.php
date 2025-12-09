<?php
// ============================================
// COCKROACHDB CONFIGURATION
// ============================================

// Connection string dari CockroachDB Cloud
// Format: postgresql://username:password@host:port/database?options
define('COCKROACH_DSN', getenv('COCKROACH_DSN') ?: '');

// Parse DSN jika diberikan
if (defined('COCKROACH_DSN') && COCKROACH_DSN) {
    $dsn_parts = parse_url(COCKROACH_DSN);
    
    define('DB_HOST', $dsn_parts['host'] ?? 'localhost');
    define('DB_PORT', $dsn_parts['port'] ?? 26257);
    define('DB_USER', $dsn_parts['user'] ?? '');
    define('DB_PASS', $dsn_parts['pass'] ?? '');
    define('DB_NAME', trim($dsn_parts['path'] ?? '', '/') ?: 'defaultdb');
    
    // Parse query parameters
    parse_str($dsn_parts['query'] ?? '', $query_params);
    define('DB_SSL_MODE', $query_params['sslmode'] ?? 'require');
    define('DB_CLUSTER', $query_params['options'] ?? '');
} else {
    // Fallback ke environment variables
    define('DB_HOST', getenv('DB_HOST') ?: 'free-tier.gcp-us-central1.cockroachlabs.cloud');
    define('DB_PORT', getenv('DB_PORT') ?: 26257);
    define('DB_USER', getenv('DB_USER') ?: '');
    define('DB_PASS', getenv('DB_PASS') ?: '');
    define('DB_NAME', getenv('DB_NAME') ?: 'traffic_monitoring');
    define('DB_SSL_MODE', getenv('DB_SSL_MODE') ?: 'require');
    define('DB_CLUSTER', getenv('DB_CLUSTER') ?: '');
}

// ============================================
// EMAIL CONFIGURATION
// ============================================
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: 'ferdiansyh152@gmail.com');

// ============================================
// APPLICATION SETTINGS
// ============================================
define('APP_NAME', getenv('APP_NAME') ?: 'SMK Bina Putra Mandiri');
define('APP_URL', getenv('APP_URL') ?: (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']);

// ============================================
// HTB THRESHOLD SETTINGS
// ============================================
define('UPLOAD_THRESHOLD', getenv('UPLOAD_THRESHOLD') ?: 1024);
define('DOWNLOAD_THRESHOLD', getenv('DOWNLOAD_THRESHOLD') ?: 2048);
define('CHECK_INTERVAL', getenv('CHECK_INTERVAL') ?: 300);

// ============================================
// SECURITY
// ============================================
define('API_KEY', getenv('API_KEY') ?: 'SMKBP2024SECRETKEY');
define('SESSION_TIMEOUT', getenv('SESSION_TIMEOUT') ?: 3600);

// ============================================
// COCKROACHDB SPECIFIC
// ============================================
define('DB_USE_PDO', true);
define('DB_DRIVER', 'pgsql'); // CockroachDB compatible dengan PostgreSQL

// Auto-load composer
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>