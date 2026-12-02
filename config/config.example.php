<?php

// Copy this file to config.php and fill in credentials for your own database.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'kedai_tuut_pos');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$protocol = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/public/index.php');
$scriptDir = str_replace('\\', '/', $scriptDir);
$scriptDir = preg_replace('#/public$#', '', $scriptDir);
define('BASE_URL', rtrim($protocol . '://' . $host . $scriptDir, '/'));

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Kedai Tuut POS');
define('APP_VERSION', '1.0.0');
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('PUBLIC_PATH', ROOT_PATH . '/public');

