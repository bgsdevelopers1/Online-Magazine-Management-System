<?php
require_once dirname(__DIR__) . '/config.php';

$allowedAdminPages = array(
    'home',
    'magazines',
    'magazines/manage_magazine',
    'magazines/view_magazine',
    'comments',
    'categories',
    'user',
    'user/list',
    'user/manage_user',
    'system_info',
);
$adminOnlyPages = array('categories', 'user/list', 'user/manage_user', 'system_info');

$requestedPage = isset($_GET['page']) ? (string) $_GET['page'] : 'home';
$page = resolve_allowed_page($requestedPage, $allowedAdminPages, 'home');
$adminForbidden = ($page !== null && in_array($page, $adminOnlyPages, true) && !is_admin());
$adminNotFound = ($page === null);
if ($adminNotFound) {
    http_response_code(404);
} elseif ($adminForbidden && is_logged_in()) {
    http_response_code(403);
}
?>
<!DOCTYPE html>
<html lang="en" style="height: auto;">
<?php require_once __DIR__ . '/inc/header.php'; ?>
<body class="sidebar-mini layout-fixed control-sidebar-slide-open layout-navbar-fixed sidebar-mini-md sidebar-mini-xs" style="height: auto;">
  <div class="wrapper">
    <?php require_once __DIR__ . '/inc/topBarNav.php'; ?>
    <?php require_once __DIR__ . '/inc/navigation.php'; ?>
    <?php if ($_settings->chk_flashdata('success')): ?>
      <script>
        alert_toast(<?php echo json_encode($_settings->flashdata('success')); ?>, 'success');
      </script>
    <?php endif; ?>
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper pt-3" style="min-height: 567.854px;">
      <!-- Main content -->
      <section class="content">
        <div class="container-fluid">
          <?php
          if ($adminNotFound) {
              include __DIR__ . '/404.html';
          } elseif ($adminForbidden) {
              echo '<div class="alert alert-danger mt-3"><i class="fas fa-ban mr-2"></i>Access Denied. Administrator privileges required.</div>';
          } else {
              $targetFile = is_dir(__DIR__ . '/' . $page)
                  ? __DIR__ . '/' . $page . '/index.php'
                  : __DIR__ . '/' . $page . '.php';
              if (!is_file($targetFile)) {
                  include __DIR__ . '/404.html';
              } else {
                  include $targetFile;
              }
          }
          ?>
        </div>
      </section>
      <!-- /.content -->
      <div class="modal fade" id="confirm_modal" role="dialog">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Confirmation</h5>
            </div>
            <div class="modal-body">
              <div id="delete_content"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary" id="confirm" onclick="">Continue</button>
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
          </div>
        </div>
      </div>
      <div class="modal fade" id="uni_modal" role="dialog">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title"></h5>
            </div>
            <div class="modal-body"></div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            </div>
          </div>
        </div>
      </div>
      <div class="modal fade" id="uni_modal_right" role="dialog">
        <div class="modal-dialog modal-full-height modal-md" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title"></h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span class="fa fa-arrow-right"></span>
              </button>
            </div>
            <div class="modal-body"></div>
          </div>
        </div>
      </div>
      <div class="modal fade" id="viewer_modal" role="dialog">
        <div class="modal-dialog modal-md" role="document">
          <div class="modal-content">
            <button type="button" class="btn-close" data-dismiss="modal"><span class="fa fa-times"></span></button>
            <img src="" alt="">
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-wrapper -->
    <?php require_once __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
