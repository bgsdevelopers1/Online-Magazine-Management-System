<?php
require_once dirname(__DIR__) . '/config.php';

class Master extends DBConnection
{
    /** @var SystemSettings */
    private $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_category()
    {
        require_post_method();
        require_admin_json();
        require_csrf_json();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
        $description = isset($_POST['description']) ? trim((string) $_POST['description']) : '';
        $status = isset($_POST['status']) && (string) $_POST['status'] === '0' ? 0 : 1;

        if ($name === '' || $description === '') {
            json_response(array('status' => 'failed', 'msg' => 'Category name and description are required.'), 400);
        }

        if ($id > 0) {
            $check = $this->conn->query(
                'SELECT id FROM category_list WHERE lower(name) = lower(?) AND id != ? LIMIT 1',
                array($name, $id)
            );
        } else {
            $check = $this->conn->query(
                'SELECT id FROM category_list WHERE lower(name) = lower(?) LIMIT 1',
                array($name)
            );
        }

        if ($check === false) {
            json_response(array('status' => 'failed', 'msg' => 'Database error while checking category.'), 500);
        }
        if ($check->num_rows > 0) {
            json_response(array('status' => 'failed', 'msg' => 'Category name already exists.'), 409);
        }

        if ($id > 0) {
            $save = $this->conn->query(
                'UPDATE category_list SET name = ?, description = ?, status = ? WHERE id = ?',
                array($name, $description, $status, $id)
            );
            $msg = 'Category details were successfully updated.';
            $rid = $id;
        } else {
            $save = $this->conn->query(
                "INSERT INTO category_list (name, description, status, date_created) VALUES (?, ?, ?, datetime('now'))",
                array($name, $description, $status)
            );
            $msg = 'Category details were successfully added.';
            $rid = (int) $this->conn->insert_id;
        }

        if ($save === false) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to save category.'), 500);
        }

        $this->settings->set_flashdata('success', $msg);
        json_response(array('status' => 'success', 'id' => $rid, 'msg' => $msg));
    }

    public function delete_category()
    {
        require_post_method();
        require_admin_json();
        require_csrf_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            json_response(array('status' => 'failed', 'msg' => 'Invalid category ID.'), 400);
        }

        // Remove uploaded media for magazines under this category before cascade delete
        $mags = $this->conn->query('SELECT banner_path, pdf_path FROM magazine_list WHERE category_id = ?', array($id));
        if ($mags !== false) {
            while ($m = $mags->fetch_assoc()) {
                if (!empty($m['banner_path'])) {
                    safe_relative_upload_delete($m['banner_path'], base_app);
                }
                if (!empty($m['pdf_path'])) {
                    safe_relative_upload_delete($m['pdf_path'], base_app);
                }
            }
        }

        $del = $this->conn->query('DELETE FROM category_list WHERE id = ?', array($id));
        if ($del === false) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to delete category.'), 500);
        }

        $this->settings->set_flashdata('success', 'Category has been successfully deleted.');
        json_response(array('status' => 'success'));
    }

    public function save_magazine()
    {
        require_post_method();
        require_auth_json();
        require_csrf_json();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $title = isset($_POST['title']) ? trim((string) $_POST['title']) : '';
        $categoryId = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
        $rawDescription = isset($_POST['description']) ? (string) $_POST['description'] : '';
        $description = sanitize_rich_html($rawDescription);
        $userId = current_user_id();

        if ($title === '' || $categoryId <= 0 || trim(strip_tags($description)) === '') {
            json_response(array('status' => 'failed', 'msg' => 'Title, category, and description are required.'), 400);
        }

        // Ensure category exists
        $catChk = $this->conn->query('SELECT id FROM category_list WHERE id = ? LIMIT 1', array($categoryId));
        if ($catChk === false || $catChk->num_rows < 1) {
            json_response(array('status' => 'failed', 'msg' => 'Selected category does not exist.'), 400);
        }

        $existing = null;
        if ($id > 0) {
            $eq = $this->conn->query('SELECT * FROM magazine_list WHERE id = ? LIMIT 1', array($id));
            if ($eq === false || $eq->num_rows < 1) {
                json_response(array('status' => 'failed', 'msg' => 'Magazine not found.'), 404);
            }
            $existing = $eq->fetch_assoc();
            if (!is_admin() && (int) $existing['user_id'] !== $userId) {
                json_response(array('status' => 'failed', 'msg' => 'You are not allowed to edit this magazine.'), 403);
            }
        }

        // Only admins can publish/unpublish; authors keep draft status on create and existing status on edit
        if (is_admin()) {
            $status = (isset($_POST['status']) && ($_POST['status'] === 'on' || (string) $_POST['status'] === '1')) ? 1 : 0;
        } else {
            $status = $existing !== null ? (int) $existing['status'] : 0;
        }

        if ($id > 0) {
            $save = $this->conn->query(
                "UPDATE magazine_list SET title = ?, category_id = ?, description = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                array($title, $categoryId, $description, $status, $id)
            );
            $mid = $id;
            $msg = 'Magazine details were successfully updated.';
        } else {
            $save = $this->conn->query(
                "INSERT INTO magazine_list (title, category_id, description, banner_path, pdf_path, status, user_id, date_created, date_updated) "
                . "VALUES (?, ?, ?, '', '', ?, ?, datetime('now'), datetime('now'))",
                array($title, $categoryId, $description, $status, $userId)
            );
            $mid = (int) $this->conn->insert_id;
            $msg = 'Magazine details were successfully added.';
        }

        if ($save === false || $mid <= 0) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to save magazine.'), 500);
        }

        $warnings = array();

        if (isset($_FILES['banner']) && !empty($_FILES['banner']['tmp_name'])) {
            $imgCheck = validate_uploaded_image($_FILES['banner']);
            if (!$imgCheck['ok']) {
                $warnings[] = 'Cover image: ' . $imgCheck['error'];
            } else {
                $fname = 'uploads/banners/magazine-' . $mid . '.png';
                $dest = base_app . $fname;
                if (save_resized_png($_FILES['banner']['tmp_name'], $dest, $imgCheck['mime'], 300, 450, true)) {
                    $versioned = $fname . '?v=' . time();
                    $this->conn->query('UPDATE magazine_list SET banner_path = ? WHERE id = ?', array($versioned, $mid));
                } else {
                    $warnings[] = 'Cover image failed to save.';
                }
            }
        }

        if (isset($_FILES['pdf']) && !empty($_FILES['pdf']['tmp_name'])) {
            $pdfCheck = validate_uploaded_pdf($_FILES['pdf']);
            if (!$pdfCheck['ok']) {
                $warnings[] = 'PDF file: ' . $pdfCheck['error'];
            } else {
                $pdfDir = base_app . 'uploads/pdf/';
                if (!is_dir($pdfDir)) {
                    @mkdir($pdfDir, 0775, true);
                }
                $fname = 'uploads/pdf/magazine-' . $mid . '.pdf';
                $dest = base_app . $fname;
                if (move_uploaded_file($_FILES['pdf']['tmp_name'], $dest)) {
                    $versioned = $fname . '?v=' . time();
                    $this->conn->query('UPDATE magazine_list SET pdf_path = ? WHERE id = ?', array($versioned, $mid));
                } else {
                    $warnings[] = 'PDF file failed to save.';
                }
            }
        }

        if (!empty($warnings)) {
            $msg .= ' Note: ' . implode(' ', $warnings);
        }

        $this->settings->set_flashdata('success', $msg);
        json_response(array('status' => 'success', 'id' => $mid, 'msg' => $msg));
    }

    public function delete_magazine()
    {
        require_post_method();
        require_auth_json();
        require_csrf_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            json_response(array('status' => 'failed', 'msg' => 'Invalid magazine ID.'), 400);
        }

        $eq = $this->conn->query('SELECT user_id, banner_path, pdf_path FROM magazine_list WHERE id = ? LIMIT 1', array($id));
        if ($eq === false || $eq->num_rows < 1) {
            json_response(array('status' => 'failed', 'msg' => 'Magazine not found.'), 404);
        }
        $existing = $eq->fetch_assoc();
        if (!is_admin() && (int) $existing['user_id'] !== current_user_id()) {
            json_response(array('status' => 'failed', 'msg' => 'You are not allowed to delete this magazine.'), 403);
        }

        $del = $this->conn->query('DELETE FROM magazine_list WHERE id = ?', array($id));
        if ($del === false) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to delete magazine.'), 500);
        }

        // Only delete generated per-magazine files that are not referenced by another row
        if (!empty($existing['banner_path'])) {
            $bannerBase = explode('?', $existing['banner_path'])[0];
            $ref = $this->conn->query('SELECT id FROM magazine_list WHERE banner_path LIKE ? LIMIT 1', array($bannerBase . '%'));
            if ($ref !== false && $ref->num_rows === 0) {
                safe_relative_upload_delete($bannerBase, base_app);
            }
        }
        if (!empty($existing['pdf_path'])) {
            $pdfBase = explode('?', $existing['pdf_path'])[0];
            $ref = $this->conn->query('SELECT id FROM magazine_list WHERE pdf_path LIKE ? LIMIT 1', array($pdfBase . '%'));
            if ($ref !== false && $ref->num_rows === 0) {
                safe_relative_upload_delete($pdfBase, base_app);
            }
        }

        $this->settings->set_flashdata('success', 'Magazine has been successfully deleted.');
        json_response(array('status' => 'success'));
    }

    public function save_comment()
    {
        require_post_method();
        require_csrf_json();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $magazineId = isset($_POST['magazine_id']) ? (int) $_POST['magazine_id'] : 0;
        $comment = isset($_POST['comment']) ? trim((string) $_POST['comment']) : '';

        if ($id > 0) {
            require_admin_json();
        }

        if ($magazineId <= 0 || $comment === '') {
            json_response(array('status' => 'failed', 'msg' => 'Magazine and comment text are required.'), 400);
        }
        if (strlen($comment) > 2000) {
            json_response(array('status' => 'failed', 'msg' => 'Comment must be 2000 characters or fewer.'), 400);
        }

        $magCheck = $this->conn->query('SELECT id, status, user_id FROM magazine_list WHERE id = ? LIMIT 1', array($magazineId));
        if ($magCheck === false || $magCheck->num_rows < 1) {
            json_response(array('status' => 'failed', 'msg' => 'Magazine not found.'), 404);
        }
        $magRow = $magCheck->fetch_assoc();
        if ((int) $magRow['status'] !== 1 && !is_admin() && (int) $magRow['user_id'] !== current_user_id()) {
            json_response(array('status' => 'failed', 'msg' => 'Comments are disabled for unpublished magazines.'), 403);
        }

        if (is_logged_in()) {
            $userId = current_user_id();
            $name = (string) $this->settings->userdata('username');
            $status = 1;
        } else {
            $userId = null;
            $name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
            $status = 0;
            if ($name === '') {
                json_response(array('status' => 'failed', 'msg' => 'Please enter your name.'), 400);
            }
            if (strlen($name) > 100) {
                json_response(array('status' => 'failed', 'msg' => 'Name must be 100 characters or fewer.'), 400);
            }
        }

        if ($id > 0) {
            $save = $this->conn->query(
                'UPDATE comment_list SET comment = ? WHERE id = ?',
                array($comment, $id)
            );
            $msg = 'Comment details were successfully updated.';
            $rid = $id;
        } else {
            $save = $this->conn->query(
                "INSERT INTO comment_list (magazine_id, comment, name, user_id, status, date_created) VALUES (?, ?, ?, ?, ?, datetime('now'))",
                array($magazineId, $comment, $name, $userId, $status)
            );
            $msg = $status === 1
                ? 'Comment was successfully posted.'
                : 'Your comment was submitted and will be visible after verification.';
            $rid = (int) $this->conn->insert_id;
        }

        if ($save === false) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to save comment.'), 500);
        }

        $this->settings->set_flashdata('success', $msg);
        json_response(array('status' => 'success', 'id' => $rid, 'verified' => $status, 'msg' => $msg));
    }

    public function delete_comment()
    {
        require_post_method();
        require_auth_json();
        require_csrf_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            json_response(array('status' => 'failed', 'msg' => 'Invalid comment ID.'), 400);
        }

        if (!is_admin()) {
            $chk = $this->conn->query(
                'SELECT c.id FROM comment_list c INNER JOIN magazine_list m ON m.id = c.magazine_id WHERE c.id = ? AND m.user_id = ? LIMIT 1',
                array($id, current_user_id())
            );
            if ($chk === false || $chk->num_rows < 1) {
                json_response(array('status' => 'failed', 'msg' => 'You are not allowed to delete this comment.'), 403);
            }
        }

        $del = $this->conn->query('DELETE FROM comment_list WHERE id = ?', array($id));
        if ($del === false) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to delete comment.'), 500);
        }

        $this->settings->set_flashdata('success', 'Comment has been successfully deleted.');
        json_response(array('status' => 'success'));
    }

    public function verify_comment()
    {
        require_post_method();
        require_admin_json();
        require_csrf_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            json_response(array('status' => 'failed', 'msg' => 'Invalid comment ID.'), 400);
        }

        $update = $this->conn->query('UPDATE comment_list SET status = 1 WHERE id = ?', array($id));
        if ($update === false) {
            json_response(array('status' => 'failed', 'msg' => 'Failed to verify comment.'), 500);
        }

        $this->settings->set_flashdata('success', 'Comment has been successfully verified.');
        json_response(array('status' => 'success'));
    }
}

$Master = new Master();
$action = isset($_GET['f']) ? strtolower(trim((string) $_GET['f'])) : 'none';

switch ($action) {
    case 'save_category':
        $Master->save_category();
        break;
    case 'delete_category':
        $Master->delete_category();
        break;
    case 'save_magazine':
        $Master->save_magazine();
        break;
    case 'delete_magazine':
        $Master->delete_magazine();
        break;
    case 'save_comment':
        $Master->save_comment();
        break;
    case 'delete_comment':
        $Master->delete_comment();
        break;
    case 'verify_comment':
        $Master->verify_comment();
        break;
    default:
        json_response(array('status' => 'failed', 'msg' => 'Unknown action.'), 404);
        break;
}
