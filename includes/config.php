<?php
declare(strict_types=1);

define('APP_NAME', '2SB Wears');
define('APP_ENV', getenv('APP_ENV') ?: 'local');

// Local (XAMPP) defaults
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: '2sb_wears');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_PORT', getenv('DB_PORT') ?: '3306');

// Base URL (no trailing slash). Adjust for local/production.
$defaultBase = 'http://127.0.0.1:8080';
if (!empty($_SERVER['HTTP_HOST'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = str_replace('\\','/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    // Detect project base path (works for /2sb-homepage/ and /admin/ subdir)
    $basePath = '';
    if (preg_match('#^(.*?)/admin(/|$)#', $script, $m)) $basePath = $m[1];
    elseif (preg_match('#^(.*?)/(?:index\.php|category\.php|product\.php|blog\.php|blog-post\.php|page\.php|contact\.php|contact-submit\.php|sitemap\.php|robots\.php)$#', $script, $m)) $basePath = $m[1];
    else $basePath = rtrim(dirname($script), '/');
    if ($basePath === '/' || $basePath === '.') $basePath = '';
    $defaultBase = $scheme . '://' . $host . $basePath;
}
define('BASE_URL', rtrim(getenv('BASE_URL') ?: $defaultBase, '/'));
define('ADMIN_URL', BASE_URL . '/admin');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');

define('SESSION_NAME', 'sb2_admin');

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
