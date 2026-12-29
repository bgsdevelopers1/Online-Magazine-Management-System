<?php
require_once dirname(__DIR__) . '/config.php';

class Login extends DBConnection
{
    /** @var SystemSettings */
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function index()
    {
        http_response_code(403);
        echo '<h1>Access Denied</h1> <a href="' . e(base_url) . '">Go Back.</a>';
    }

    public function login()
    {
        require_post_method();
        require_csrf_json();

        $username = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if ($username === '' || $password === '') {
            json_response(array('status' => 'incorrect', 'msg' => 'Please enter username and password.'), 400);
        }

        $qry = $this->conn->query(
            'SELECT id, firstname, middlename, lastname, username, password, avatar, type, status '
            . 'FROM users WHERE username = ? LIMIT 1',
            array($username)
        );
        if ($qry === false) {
            json_response(array('status' => 'failed', 'msg' => 'Unable to verify credentials right now.'), 500);
        }

        if ($qry->num_rows < 1) {
            json_response(array('status' => 'incorrect'));
        }

        $res = $qry->fetch_assoc();
        $storedHash = isset($res['password']) ? (string) $res['password'] : '';
        $valid = password_verify($password, $storedHash);

        if (!$valid) {
            json_response(array('status' => 'incorrect'));
        }

        if ((int) $res['status'] !== 1) {
            json_response(array('status' => 'notverified'));
        }

        // Prevent session fixation
        session_regenerate_id(true);

        // Rotate CSRF token on authentication
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

        foreach ($res as $k => $v) {
            if ($k !== 'password') {
                $this->settings->set_userdata($k, $v);
            }
        }
        $this->settings->set_userdata('login_type', 1);

        // Update last_login timestamp
        $this->conn->query(
            "UPDATE users SET last_login = datetime('now') WHERE id = ?",
            array((int) $res['id'])
        );

        json_response(array(
            'status' => 'success',
            'redirect' => base_url . 'admin/',
            'csrf_token' => $_SESSION['_csrf_token'],
        ));
    }

    public function logout()
    {
        $this->settings->sess_des();
        redirect('admin/login.php');
    }
}

$action = isset($_GET['f']) ? strtolower(trim((string) $_GET['f'])) : 'none';
$auth = new Login();

switch ($action) {
    case 'login':
        $auth->login();
        break;
    case 'logout':
        $auth->logout();
        break;
    default:
        $auth->index();
        break;
}
