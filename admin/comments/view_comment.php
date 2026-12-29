<?php
require_once dirname(__DIR__, 2) . '/config.php';
if (!is_logged_in()) {
    http_response_code(401);
    echo '<div class="alert alert-danger">Authentication required.</div>';
    exit;
}

$row = null;
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    $qry = $conn->query(
        'SELECT c.*, m.title, m.user_id AS mag_owner_id FROM comment_list c '
        . 'INNER JOIN magazine_list m ON m.id = c.magazine_id '
        . 'WHERE c.id = ? LIMIT 1',
        array($id)
    );
    if ($qry !== false && $qry->num_rows > 0) {
        $candidate = $qry->fetch_assoc();
        if (is_admin() || (int) $candidate['mag_owner_id'] === current_user_id()) {
            $row = $candidate;
        }
    }
}
?>
<style>
  #uni_modal .modal-footer {
    display: none !important;
  }
</style>
<div class="container-fluid">
  <?php if ($row === null): ?>
    <div class="alert alert-warning">Comment not found or access denied.</div>
  <?php else: ?>
    <dl>
      <dt class="text-muted">Magazine</dt>
      <dd class="pl-4 fs-4 font-weight-bold text-gray">
        <b><?php echo e($row['title']); ?></b>
        <a href="<?php echo e(base_url . '?page=view_magazine&id=' . (int) $row['magazine_id']); ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-gray px-2">
          <i class="fa fa-external-link-alt"></i>
        </a>
      </dd>
      <dt class="text-muted">Name</dt>
      <dd class="pl-4 text-purple fs-4 font-weight-bold"><?php echo e($row['name']); ?></dd>
      <dt class="text-muted">Comment</dt>
      <dd class="pl-4 text-dark"><p><small><?php echo nl2br(e($row['comment'])); ?></small></p></dd>
      <dt class="text-muted">Status</dt>
      <dd class="pl-4">
        <?php if ((int) $row['status'] === 1): ?>
          <span class="badge badge-success bg-primary badge-pill">Verified</span>
        <?php else: ?>
          <span class="badge badge-secondary badge-pill">Not Verified</span>
        <?php endif; ?>
      </dd>
    </dl>
  <?php endif; ?>
  <div class="col-12 text-right">
    <button class="btn btn-flat btn-sm btn-dark" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
  </div>
</div>
