<?php
ob_start();
require_once __DIR__ . '/initialize.php';

$tz = env_get(array('APP_TIMEZONE'), 'Asia/Kolkata');
if (!@date_default_timezone_set($tz)) {
    date_default_timezone_set('UTC');
}
ini_set('date.timezone', date_default_timezone_get());

start_secure_session();

require_once __DIR__ . '/classes/DBConnection.php';
require_once __DIR__ . '/classes/SystemSettings.php';

$db = new DBConnection();
$conn = $db->conn;

if (!function_exists('redirect')) {
    function redirect($url = '')
    {
        if (!empty($url)) {
            $target = (preg_match('#^https?://#i', $url)) ? $url : base_url . ltrim($url, '/');
            if (!headers_sent()) {
                header('Location: ' . $target);
                exit;
            }
            echo '<script>location.href=' . json_encode($target) . ';</script>';
            exit;
        }
    }
}

if (!function_exists('validate_image')) {
    function validate_image($file)
    {
        if (!empty($file)) {
            $ex = explode('?', (string) $file);
            $cleanPath = ltrim(str_replace('\\', '/', $ex[0]), '/');
            $param = isset($ex[1]) && $ex[1] !== '' ? '?' . $ex[1] : '';
            if (strpos($cleanPath, '..') === false && is_file(base_app . $cleanPath)) {
                return base_url . $cleanPath . $param;
            }
        }
        return base_url . 'dist/img/no-image-available.png';
    }
}

if (!function_exists('validate_pdf')) {
    function validate_pdf($file)
    {
        if (!empty($file)) {
            $ex = explode('?', (string) $file);
            $cleanPath = ltrim(str_replace('\\', '/', $ex[0]), '/');
            $param = isset($ex[1]) && $ex[1] !== '' ? '?' . $ex[1] : '';
            if (strpos($cleanPath, '..') === false && is_file(base_app . $cleanPath)) {
                return base_url . $cleanPath . $param;
            }
        }
        return '';
    }
}

if (!function_exists('isMobileDevice')) {
    function isMobileDevice()
    {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
        if ($ua === '') {
            return false;
        }
        $patterns = array(
            '/iphone/i',
            '/ipod/i',
            '/ipad/i',
            '/android/i',
            '/blackberry/i',
            '/webos/i',
        );
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $ua)) {
                return true;
            }
        }
        return false;
    }
}

ob_end_flush();
