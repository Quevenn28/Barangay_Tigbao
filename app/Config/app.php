<?php

declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

define('APP_NAME', 'Barangay Tigbao');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', dirname(__DIR__, 2));
// PHP's development server serves this project at its root, including its port.
// XAMPP serves it from the barangayconnect subdirectory instead.
$defaultBaseUrl = PHP_SAPI === 'cli-server'
    ? 'http://localhost:' . (int) ($_SERVER['SERVER_PORT'] ?? 8000)
    : 'http://localhost/barangayconnect';
define('BASE_URL', rtrim((string) (getenv('BARANGAYCONNECT_BASE_URL') ?: $defaultBaseUrl), '/'));
unset($defaultBaseUrl);

define('DB_HOST', (string) (getenv('BARANGAYCONNECT_DB_HOST') ?: 'localhost'));
define('DB_PORT', (int) (getenv('BARANGAYCONNECT_DB_PORT') ?: 3306));
define('DB_NAME', (string) (getenv('BARANGAYCONNECT_DB_NAME') ?: 'barangayconnect'));
define('DB_USER', (string) (getenv('BARANGAYCONNECT_DB_USER') ?: 'root'));
define('DB_PASS', (string) (getenv('BARANGAYCONNECT_DB_PASS') ?: 'root'));
define('DB_CHARSET', 'utf8mb4');

define('CSRF_TOKEN_NAME', 'bc_csrf_token');
define('SESSION_LIFETIME', 3600);

define('UPLOAD_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_DOC_TYPES', ['application/pdf', 'image/jpeg', 'image/png']);

define('ITEMS_PER_PAGE', 15);
define('APP_ENV', (string) (getenv('BARANGAYCONNECT_ENV') ?: 'production'));
define(
    'DEBUG_MODE',
    filter_var(getenv('BARANGAYCONNECT_DEBUG') ?: false, FILTER_VALIDATE_BOOL) || APP_ENV === 'development'
);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > SESSION_LIFETIME) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();

error_reporting(DEBUG_MODE ? E_ALL : 0);
ini_set('display_errors', DEBUG_MODE ? '1' : '0');
