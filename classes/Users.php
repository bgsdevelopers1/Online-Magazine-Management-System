<?php
require_once dirname(__DIR__) . '/config.php';

class Users extends DBConnection
{
    /** @var SystemSettings */
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_users()
    {
        require_post_method();
        require_csrf_json();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $loggedIn = is_logged_in();
        $isAdmin = is_admin();
        $currentId = current_user_id();

        // Authorization rules:
        // 1. Self-registration ($id === 0 and not logged in): forces type=2, status=0.
        // 2. Logged-in author editing self ($id === $currentId): cannot change type or status.
        // 3. Any other create/update: requires admin privileges.
        if ($id > 0) {
            if (!$loggedIn) {
                json_response(array('status' => 0, 'msg' => 'Authentication required.'), 401);
            }
            if (!$isAdmin && $id !== $currentId) {
                json_response(array('status' => 0, 'msg' => 'Forbidden.'), 403);
            }
        } elseif ($loggedIn && !$isAdmin) {
            json_response(array('status' => 0, 'msg' => 'Administrator privileges required.'), 403);
        }

        $firstname = isset($_POST['firstname']) ? trim((string) $_POST['firstname']) : '';
        $middlename = isset($_POST['middlename']) ? trim((string) $_POST['middlename']) : '';
        $lastname = isset($_POST['lastname']) ? trim((string) $_POST['lastname']) : '';
        $username = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if ($firstname === '' || $lastname === '' || $username === '') {
            echo '2';
            exit;
        }
        if ($id === 0 && strlen($password) < 6) {
            json_response(array('status' => 2, 'msg' => 'Password must be at least 6 characters.'), 400);
        }
        if ($id > 0 && $password !== '' && strlen($password) < 6) {
            json_response(array('status' => 2, 'msg' => 'Password must be at least 6 characters.'), 400);
        }

        if ($id > 0) {
            $chk = $this->conn->query(
                'SELECT id FROM users WHERE lower(username) = lower(?) AND id != ? LIMIT 1',
                array($username, $id)
            );
        } else {
            $chk = $this->conn->query(
                'SELECT id FROM users WHERE lower(username) = lower(?) LIMIT 1',
                array($username)
            );
        }
        if ($chk === false) {
            echo '2';
            exit;
        }
        if ($chk->num_rows > 0) {
            echo '3';
            exit;
        }

        if ($id > 0) {
            $eq = $this->conn->query('SELECT * FROM users WHERE id = ? LIMIT 1', array($id));
            if ($eq === false || $eq->num_rows < 1) {
                echo '2';
                exit;
            }
            $existing = $eq->fetch_assoc();

            $type = $isAdmin && isset($_POST['type']) && in_array((int) $_POST['type'], array(1, 2), true)
                ? (int) $_POST['type']
                : (int) $existing['type'];
            $status = $isAdmin && isset($_POST['status']) && in_array((int) $_POST['status'], array(0, 1), true)
                ? (int) $_POST['status']
                : (int) $existing['status'];

            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT, array('cost' => 10));
                $qry = $this->conn->query(
                    "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, password = ?, type = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                    array($firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $hash, $type, $status, $id)
                );
            } else {
                $qry = $this->conn->query(
                    "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, type = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                    array($firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $type, $status, $id)
                );
            }

            if ($qry === false) {
                echo '2';
                exit;
            }

            $this->settings->set_flashdata('success', 'User details successfully updated.');
            if ($id === $currentId) {
                $this->settings->set_userdata('firstname', $firstname);
                $this->settings->set_userdata('middlename', $middlename !== '' ? $middlename : null);
                $this->settings->set_userdata('lastname', $lastname);
                $this->settings->set_userdata('username', $username);
                $this->settings->set_userdata('type', $type);
            }
        } else {
            // Admin-created users default to verified; self-registration ALWAYS starts unverified Author (type=2, status=0)
            if ($isAdmin) {
                $type = isset($_POST['type']) && in_array((int) $_POST['type'], array(1, 2), true) ? (int) $_POST['type'] : 2;
                $status = isset($_POST['status']) && in_array((int) $_POST['status'], array(0, 1), true) ? (int) $_POST['status'] : 1;
            } else {
                $type = 2;
                $status = 0;
            }

            $hash = password_hash($password, PASSWORD_BCRYPT, array('cost' => 10));
            $qry = $this->conn->query(
                "INSERT INTO users (firstname, middlename, lastname, username, password, type, status, date_added, date_updated) "
                . "VALUES (?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
                array($firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $hash, $type, $status)
            );
            if ($qry === false) {
                echo '2';
                exit;
            }
            $id = (int) $this->conn->insert_id;
            $this->settings->set_flashdata(
                'success',
                $isAdmin
                    ? 'User details successfully saved.'
                    : 'Your account was created and is awaiting administrator verification.'
            );
        }

        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $imgCheck = validate_uploaded_image($_FILES['img']);
            if ($imgCheck['ok']) {
                $fname = 'uploads/avatar-' . $id . '.png';
                $dest = base_app . $fname;
                if (save_resized_png($_FILES['img']['tmp_name'], $dest, $imgCheck['mime'], 200, 200, true)) {
                    $versioned = $fname . '?v=' . time();
                    $this->conn->query('UPDATE users SET avatar = ? WHERE id = ?', array($versioned, $id));
                    if ($id === $currentId) {
                        $this->settings->set_userdata('avatar', $versioned);
                    }
                }
            }
        }

        echo '1';
        exit;
    }

    public function delete_users()
    {
        require_post_method();
        require_admin_json();
        require_csrf_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            json_response(array('status' => 'failed', 'msg' => 'Invalid user ID.'), 400);
        }
        if ($id === 1 || $id === current_user_id()) {
            json_response(array('status' => 'failed', 'msg' => 'You cannot delete the primary administrator or your own account.'), 400);
        }

        $uq = $this->conn->query('SELECT avatar FROM users WHERE id = ? LIMIT 1', array($id));
        $avatar = ($uq !== false && $uq->num_rows > 0) ? $uq->fetch_assoc()['avatar'] : '';

        $qry = $this->conn->query('DELETE FROM users WHERE id = ?', array($id));
        if ($qry === false) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to delete user.'), 500);
        }

        if (!empty($avatar)) {
            safe_relative_upload_delete($avatar, base_app);
        }

        $this->settings->set_flashdata('success', 'User details successfully deleted.');
        json_response(array('status' => 'success'));
    }

    public function verify_user()
    {
        require_post_method();
        require_admin_json();
        require_csrf_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            json_response(array('status' => 'failed', 'msg' => 'Invalid user ID.'), 400);
        }

        $update = $this->conn->query("UPDATE users SET status = 1, date_updated = datetime('now') WHERE id = ?", array($id));
        if ($update === false) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to verify user.'), 500);
        }

        $this->settings->set_flashdata('success', 'User has been successfully verified.');
        json_response(array('status' => 'success'));
    }
}

$users = new Users();
$action = isset($_GET['f']) ? strtolower(trim((string) $_GET['f'])) : 'none';

switch ($action) {
    case 'save':
        $users->save_users();
        break;
    case 'delete':
        $users->delete_users();
        break;
    case 'verify_user':
        $users->verify_user();
        break;
    default:
        json_response(array('status' => 'failed', 'msg' => 'Unknown action.'), 404);
        break;
}
