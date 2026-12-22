<?php
declare(strict_types=1);

define('APP_NAME', '2SB Wears');
define('APP_ENV', getenv('APP_ENV') ?: 'production');

$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = in_array($host, ['localhost', '127.0.0.1'], true) || strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false;
if ($isLocal) {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
    define('DB_NAME', getenv('DB_NAME') ?: '2sb_wears');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') ?: '');
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
} else {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_NAME', getenv('DB_NAME') ?: 'sbwears_web');
    define('DB_USER', getenv('DB_USER') ?: 'sbwears_web');
    // Set the production database password through the DB_PASS environment variable.
    define('DB_PASS', getenv('DB_PASS') ?: '');
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
}

$defaultBase = $isLocal ? 'http://localhost/2sb-homepage' : 'https://www.2sbwears.com';
if (!empty($_SERVER['HTTP_HOST'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $script = str_replace('\\','/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = '';
    if (preg_match('#^(.*?)/admin(/|$)#', $script, $m)) $basePath = $m[1];
    elseif (preg_match('#^(.*?)/(?:index\\.php|category\\.php|product\\.php|blog\\.php|blog-post\\.php|page\\.php|contact\\.php|contact-submit\\.php|sitemap\\.php|robots\\.php|shop\\.php|about\\.php|our-process\\.php|manufacturing\\.php|oem-private-label\\.php|bulk-orders\\.php|buyers-guide\\.php|partnerships\\.php|request-a-quote\\.php|privacy-policy\\.php|terms-and-conditions\\.php|html-sitemap\\.php|404\\.php)$#', $script, $m)) $basePath = $m[1];
    else $basePath = rtrim(dirname($script), '/');
    if ($basePath === '/' || $basePath === '.') $basePath = '';
    $defaultBase = $scheme . '://' . $_SERVER['HTTP_HOST'] . $basePath;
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
