<?php
/**
 * Security, session, authorization, escaping, CSRF, and upload validation helpers.
 * Compatible with PHP 7.4+ and PHP 8.2+.
 */

if (!function_exists('is_https_request')) {
    function is_https_request()
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        if (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos((string) $_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"') !== false) {
            return true;
        }
        return false;
    }
}

if (!function_exists('start_secure_session')) {
    function start_secure_session()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = is_https_request();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params(array(
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ));

        session_start();
    }
}

if (!function_exists('detect_base_url')) {
    function detect_base_url()
    {
        $configured = getenv('APP_BASE_URL');
        if ($configured !== false && trim($configured) !== '') {
            return rtrim(trim($configured), '/') . '/';
        }

        $scheme = is_https_request() ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : 'localhost';
        // Basic host validation to avoid header injection
        if (!preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $host)) {
            $host = 'localhost';
        }

        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = realpath(dirname(__DIR__));
        $subPath = '';
        if ($docRoot !== false && $appRoot !== false) {
            $docRootNorm = str_replace('\\', '/', rtrim($docRoot, '/\\'));
            $appRootNorm = str_replace('\\', '/', rtrim($appRoot, '/\\'));
            if (strpos($appRootNorm, $docRootNorm) === 0) {
                $subPath = trim(substr($appRootNorm, strlen($docRootNorm)), '/');
            }
        }

        return $scheme . '://' . $host . '/' . ($subPath !== '' ? $subPath . '/' : '');
    }
}

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('sanitize_rich_html')) {
    function sanitize_rich_html($html)
    {
        $decoded = html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $allowedTags = '<p><br><b><strong><i><em><u><s><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><table><thead><tbody><tr><th><td><hr><span><div><a>';
        $clean = strip_tags($decoded, $allowedTags);

        // Remove inline event handlers (on*="...")
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        // Remove javascript:/vbscript:/data: URIs in href/src
        $clean = preg_replace('/\s+(href|src)\s*=\s*(["\']?)\s*(?:javascript|vbscript|data):[^\s"\'>]*\2/i', '', $clean);
        // Neutralize expression() in style attributes
        $clean = preg_replace('/style\s*=\s*"[^"]*expression\s*\([^"]*"/i', '', $clean);
        $clean = preg_replace("/style\s*=\s*'[^']*expression\s*\([^']*'/i", '', $clean);
        return $clean;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token()
    {
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token = null)
    {
        if ($token === null) {
            if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
            } elseif (isset($_POST['_csrf_token'])) {
                $token = (string) $_POST['_csrf_token'];
            } else {
                $token = '';
            }
        }
        $sessionToken = isset($_SESSION['_csrf_token']) ? (string) $_SESSION['_csrf_token'] : '';
        if ($sessionToken === '' || $token === '') {
            return false;
        }
        return hash_equals($sessionToken, (string) $token);
    }
}

if (!function_exists('json_response')) {
    function json_response(array $data, $statusCode = 200)
    {
        http_response_code((int) $statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data);
        exit;
    }
}

if (!function_exists('current_user_id')) {
    function current_user_id()
    {
        return isset($_SESSION['userdata']['id']) ? (int) $_SESSION['userdata']['id'] : 0;
    }
}

if (!function_exists('current_user_type')) {
    function current_user_type()
    {
        return isset($_SESSION['userdata']['type']) ? (int) $_SESSION['userdata']['type'] : 0;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in()
    {
        return current_user_id() > 0 && isset($_SESSION['userdata']['login_type']) && (int) $_SESSION['userdata']['login_type'] === 1;
    }
}

if (!function_exists('is_admin')) {
    function is_admin()
    {
        return is_logged_in() && current_user_type() === 1;
    }
}

if (!function_exists('require_post_method')) {
    function require_post_method()
    {
        if (strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET') !== 'POST') {
            json_response(array('status' => 'failed', 'msg' => 'Method not allowed.'), 405);
        }
    }
}

if (!function_exists('require_auth_json')) {
    function require_auth_json()
    {
        if (!is_logged_in()) {
            json_response(array('status' => 'failed', 'msg' => 'Authentication required.'), 401);
        }
    }
}

if (!function_exists('require_admin_json')) {
    function require_admin_json()
    {
        if (!is_logged_in()) {
            json_response(array('status' => 'failed', 'msg' => 'Authentication required.'), 401);
        }
        if (!is_admin()) {
            json_response(array('status' => 'failed', 'msg' => 'Administrator privileges required.'), 403);
        }
    }
}

if (!function_exists('require_admin_page')) {
    function require_admin_page()
    {
        if (!is_admin()) {
            http_response_code(403);
            echo '<div class="alert alert-danger m-3"><i class="fas fa-ban mr-2"></i>Access Denied. Administrator privileges required.</div>';
            exit;
        }
    }
}

if (!function_exists('require_csrf_json')) {
    function require_csrf_json()
    {
        if (!verify_csrf_token()) {
            json_response(array('status' => 'failed', 'msg' => 'Invalid or expired security token. Please refresh and try again.'), 403);
        }
    }
}

if (!function_exists('resolve_allowed_page')) {
    function resolve_allowed_page($requested, array $allowlist, $default = 'home')
    {
        $page = trim((string) $requested);
        if ($page === '') {
            return $default;
        }
        // Reject traversal or unexpected characters
        if (strpos($page, '..') !== false || strpos($page, '\\') !== false || strpos($page, "\0") !== false) {
            return null;
        }
        $page = trim($page, '/');
        if (in_array($page, $allowlist, true)) {
            return $page;
        }
        return null;
    }
}

if (!function_exists('detect_file_mime')) {
    function detect_file_mime($tmpPath)
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return $mime;
                }
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($tmpPath);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
        return '';
    }
}

if (!function_exists('validate_uploaded_image')) {
    function validate_uploaded_image(array $file, $maxBytes = 5242880)
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return array('ok' => false, 'error' => 'Image upload failed.');
        }
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return array('ok' => false, 'error' => 'Invalid uploaded image file.');
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            return array('ok' => false, 'error' => 'Image must be smaller than ' . round($maxBytes / 1048576) . ' MB.');
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('png', 'jpg', 'jpeg'), true)) {
            return array('ok' => false, 'error' => 'Only PNG and JPG images are allowed.');
        }

        $mime = detect_file_mime($file['tmp_name']);
        if (!in_array($mime, array('image/png', 'image/jpeg'), true)) {
            return array('ok' => false, 'error' => 'Invalid image MIME type.');
        }

        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            return array('ok' => false, 'error' => 'Uploaded file is not a valid image.');
        }

        return array('ok' => true, 'mime' => $mime, 'ext' => ($mime === 'image/png' ? 'png' : 'jpg'), 'width' => $imgInfo[0], 'height' => $imgInfo[1]);
    }
}

if (!function_exists('save_resized_png')) {
    function save_resized_png($tmpPath, $destPath, $mime, $targetW, $targetH, $preserveAlpha = true)
    {
        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
            return move_uploaded_file($tmpPath, $destPath);
        }

        $size = @getimagesize($tmpPath);
        if ($size === false) {
            return false;
        }
        list($srcW, $srcH) = $size;

        $gdImg = ($mime === 'image/png') ? @imagecreatefrompng($tmpPath) : @imagecreatefromjpeg($tmpPath);
        if (!$gdImg) {
            return false;
        }

        $canvas = imagecreatetruecolor((int) $targetW, (int) $targetH);
        if ($preserveAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, (int) $targetW, (int) $targetH, $transparent);
        }

        imagecopyresampled($canvas, $gdImg, 0, 0, 0, 0, (int) $targetW, (int) $targetH, $srcW, $srcH);
        if (is_file($destPath)) {
            @unlink($destPath);
        }
        $saved = imagepng($canvas, $destPath);
        imagedestroy($gdImg);
        imagedestroy($canvas);
        return $saved;
    }
}

if (!function_exists('validate_uploaded_pdf')) {
    function validate_uploaded_pdf(array $file, $maxBytes = 20971520)
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return array('ok' => false, 'error' => 'PDF upload failed.');
        }
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return array('ok' => false, 'error' => 'Invalid uploaded PDF file.');
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            return array('ok' => false, 'error' => 'PDF must be smaller than ' . round($maxBytes / 1048576) . ' MB.');
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            return array('ok' => false, 'error' => 'Only PDF files are allowed.');
        }

        $mime = detect_file_mime($file['tmp_name']);
        if ($mime !== 'application/pdf') {
            return array('ok' => false, 'error' => 'Invalid PDF MIME type.');
        }

        // Verify %PDF magic header
        $fh = @fopen($file['tmp_name'], 'rb');
        $header = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($header !== '%PDF-') {
            return array('ok' => false, 'error' => 'Uploaded file does not have a valid PDF signature.');
        }

        return array('ok' => true);
    }
}

if (!function_exists('safe_relative_upload_delete')) {
    function safe_relative_upload_delete($relativePath, $baseApp)
    {
        $clean = explode('?', (string) $relativePath)[0];
        $clean = ltrim(str_replace('\\', '/', $clean), '/');
        if (strpos($clean, 'uploads/') !== 0 || strpos($clean, '..') !== false) {
            return;
        }
        $fullPath = $baseApp . $clean;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
