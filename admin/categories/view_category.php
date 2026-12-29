<?php
require_once dirname(__DIR__, 2) . '/config.php';
require_admin_page();

$cat = null;
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    $qry = $conn->query('SELECT * FROM category_list WHERE id = ? LIMIT 1', array($id));
    if ($qry !== false && $qry->num_rows > 0) {
        $cat = $qry->fetch_assoc();
    }
}
?>
<style>
  #uni_modal .modal-footer {
    display: none !important;
  }
</style>
<div class="container-fluid">
  <?php if ($cat === null): ?>
    <div class="alert alert-warning">Category not found.</div>
  <?php else: ?>
    <dl>
      <dt class="text-muted">Name</dt>
      <dd class="pl-4 text-purple fs-4 font-weight-bold"><?php echo e($cat['name']); ?></dd>
      <dt class="text-muted">Description</dt>
      <dd class="pl-4 text-dark"><p><small><?php echo nl2br(e($cat['description'])); ?></small></p></dd>
      <dt class="text-muted">Status</dt>
      <dd class="pl-4">
        <?php if ((int) $cat['status'] === 1): ?>
          <span class="badge badge-success bg-primary badge-pill">Active</span>
        <?php else: ?>
          <span class="badge badge-secondary badge-pill">Inactive</span>
        <?php endif; ?>
      </dd>
    </dl>
  <?php endif; ?>
  <div class="col-12 text-right">
    <button class="btn btn-flat btn-sm btn-dark" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
  </div>
</div>
