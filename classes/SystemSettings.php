<?php
if (!class_exists('DBConnection')) {
    require_once dirname(__DIR__) . '/config.php';
}

class SystemSettings extends DBConnection
{
    public function __construct()
    {
        parent::__construct();
    }

    public function check_connection()
    {
        return $this->conn;
    }

    public function load_system_info($force = false)
    {
        $ttl = 60;
        if (
            !$force
            && isset($_SESSION['system_info'], $_SESSION['_system_info_loaded_at'])
            && is_array($_SESSION['system_info'])
            && (time() - (int) $_SESSION['_system_info_loaded_at']) < $ttl
        ) {
            return;
        }
        $sql = 'SELECT meta_field, meta_value FROM system_info';
        $qry = $this->conn->query($sql);
        if ($qry !== false) {
            $_SESSION['system_info'] = array();
            while ($row = $qry->fetch_assoc()) {
                $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
            }
            $_SESSION['_system_info_loaded_at'] = time();
        }
        if (!isset($_SESSION['system_info']) || !is_array($_SESSION['system_info'])) {
            $_SESSION['system_info'] = array(
                'name' => 'Online Magazine Management System',
                'short_name' => 'OMMS',
                'logo' => 'uploads/logo-1637977267.png',
                'cover' => 'uploads/cover-1637977267.png',
                'user_avatar' => 'dist/img/no-image-available.png',
            );
        }
    }

    public function update_system_info()
    {
        $this->load_system_info(true);
        return true;
    }

    public function update_settings_info()
    {
        require_post_method();
        require_admin_json();
        require_csrf_json();

        $allowedFields = array('name', 'short_name', 'title');
        $warnings = array();

        foreach ($allowedFields as $field) {
            if (isset($_POST[$field])) {
                $val = trim((string) $_POST[$field]);
                if ($field === 'name' && $val === '') {
                    json_response(array('status' => 'failed', 'msg' => 'System name cannot be empty.'), 400);
                }
                if ($field === 'short_name' && $val === '') {
                    json_response(array('status' => 'failed', 'msg' => 'Short name cannot be empty.'), 400);
                }
                $ok = $this->conn->query(
                    'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) '
                    . 'ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                    array($field, $val)
                );
                if ($ok === false) {
                    json_response(array('status' => 'failed', 'msg' => 'Failed to save system settings.'), 500);
                }
            }
        }

        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $check = validate_uploaded_image($_FILES['img']);
            if (!$check['ok']) {
                $warnings[] = 'Logo: ' . $check['error'];
            } else {
                $fname = 'uploads/logo-' . time() . '.png';
                $dest = base_app . $fname;
                if (save_resized_png($_FILES['img']['tmp_name'], $dest, $check['mime'], 200, 200, true)) {
                    $oldLogo = $this->info('logo');
                    $this->conn->query(
                        'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) '
                        . 'ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                        array('logo', $fname)
                    );
                    if ($oldLogo && $oldLogo !== $fname) {
                        safe_relative_upload_delete($oldLogo, base_app);
                    }
                } else {
                    $warnings[] = 'Logo failed to process.';
                }
            }
        }

        if (isset($_FILES['cover']) && !empty($_FILES['cover']['tmp_name'])) {
            $check = validate_uploaded_image($_FILES['cover'], 8388608);
            if (!$check['ok']) {
                $warnings[] = 'Cover: ' . $check['error'];
            } else {
                $fname = 'uploads/cover-' . time() . '.png';
                $dest = base_app . $fname;
                if (save_resized_png($_FILES['cover']['tmp_name'], $dest, $check['mime'], 1280, 720, false)) {
                    $oldCover = $this->info('cover');
                    $this->conn->query(
                        'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) '
                        . 'ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                        array('cover', $fname)
                    );
                    if ($oldCover && $oldCover !== $fname) {
                        safe_relative_upload_delete($oldCover, base_app);
                    }
                } else {
                    $warnings[] = 'Cover failed to process.';
                }
            }
        }

        $this->update_system_info();
        $msg = 'System info successfully updated.';
        if (!empty($warnings)) {
            $msg .= ' (' . implode(' ', $warnings) . ')';
        }
        $this->set_flashdata('success', $msg);
        return json_encode(array('status' => 'success', 'msg' => $msg));
    }

    public function set_userdata($field = '', $value = '')
    {
        if (!empty($field)) {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    public function userdata($field = '')
    {
        if (!empty($field)) {
            return isset($_SESSION['userdata'][$field]) ? $_SESSION['userdata'][$field] : null;
        }
        return false;
    }

    public function set_flashdata($flash = '', $value = '')
    {
        if (!empty($flash) && $value !== '') {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
        return false;
    }

    public function chk_flashdata($flash = '')
    {
        return isset($_SESSION['flashdata'][$flash]);
    }

    public function flashdata($flash = '')
    {
        if (!empty($flash) && isset($_SESSION['flashdata'][$flash])) {
            $tmp = $_SESSION['flashdata'][$flash];
            unset($_SESSION['flashdata'][$flash]);
            return $tmp;
        }
        return false;
    }

    public function sess_des()
    {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        return true;
    }

    public function info($field = '')
    {
        if (!empty($field) && isset($_SESSION['system_info'][$field])) {
            return $_SESSION['system_info'][$field];
        }
        return false;
    }

    public function set_info($field = '', $value = '')
    {
        if (!empty($field)) {
            $_SESSION['system_info'][$field] = $value;
        }
    }
}

global $_settings;
$_settings = new SystemSettings();
$_settings->load_system_info();

// Only dispatch actions when this file is requested directly.
$isDirectRequest = isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__);
if ($isDirectRequest) {
    $action = isset($_GET['f']) ? strtolower(trim((string) $_GET['f'])) : 'none';
    switch ($action) {
        case 'update_settings':
            header('Content-Type: application/json; charset=utf-8');
            echo $_settings->update_settings_info();
            break;
        default:
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('status' => 'failed', 'msg' => 'Unknown action.'));
            break;
    }
}
