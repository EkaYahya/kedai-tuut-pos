<?php

require_once __DIR__ . '/../config/config.php';

if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
    require_once ROOT_PATH . '/vendor/autoload.php';
}

spl_autoload_register(function ($class) {
    $classPath = str_replace('\\', DIRECTORY_SEPARATOR, $class);
    $file = ROOT_PATH . '/' . $classPath . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once APP_PATH . '/Helpers/functions.php';

$businessName = business_name();

header('Content-Type: application/manifest+json; charset=utf-8');
echo json_encode([
    'name' => $businessName . ' POS & Menu',
    'short_name' => mb_substr($businessName, 0, 24),
    'description' => 'Aplikasi kasir dan pemesanan digital untuk ' . $businessName . '.',
    'start_url' => './',
    'display' => 'standalone',
    'background_color' => '#f7f8f7',
    'theme_color' => '#ffffff',
    'orientation' => 'portrait-primary',
    'icons' => [[
        'src' => 'assets/img/logo.png',
        'sizes' => '1254x1254',
        'type' => 'image/png',
        'purpose' => 'any maskable',
    ]],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
