<?php

if (!function_exists('base_url')) {
    function base_url($path = '') {
        return rtrim(BASE_URL . '/' . ltrim($path, '/'), '/');
    }
}

if (!function_exists('asset')) {
    function asset($path) {
        return base_url('public/assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('redirect')) {
    function redirect($path) {
        header("Location: " . base_url($path));
        exit;
    }
}

if (!function_exists('view')) {
    function view($view, $data = []) {
        extract($data);
        $viewFile = APP_PATH . '/Views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            die("View {$view} not found!");
        }
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('format_rupiah')) {
    function format_rupiah($angka) {
        return "Rp " . number_format($angka, 0, ',', '.');
    }
}

if (!function_exists('esc')) {
    function esc($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('json_for_js')) {
    function json_for_js($value) {
        return json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );
    }
}

if (!function_exists('business_settings')) {
    function business_settings(): array {
        static $settings = null;
        if (is_array($settings)) {
            return $settings;
        }

        $settings = [];
        $db = new \app\Core\Database();
        $db->query('SELECT setting_key, setting_value FROM settings');
        foreach ($db->resultSet() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }
}

if (!function_exists('business_setting')) {
    function business_setting(string $key, string $default = ''): string {
        $settings = business_settings();
        $value = trim((string)($settings[$key] ?? ''));
        return $value !== '' ? $value : $default;
    }
}

if (!function_exists('business_name')) {
    function business_name(): string {
        $configuredName = business_setting('business_name');
        if ($configuredName !== '') {
            return $configuredName;
        }

        $legacyName = business_setting('app_name', defined('APP_NAME') ? APP_NAME : 'Nama Bisnis');
        $cleanName = preg_replace('/\s+POS$/i', '', $legacyName);
        return trim((string)$cleanName) ?: 'Nama Bisnis';
    }
}

if (!function_exists('business_app_name')) {
    function business_app_name(): string {
        return business_name() . ' POS';
    }
}
