<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$mag = null;
if ($id > 0) {
    $qry = $conn->query(
        'SELECT m.*, c.name AS category_name, u.username AS author_username, u.avatar AS author_avatar '
        . 'FROM magazine_list m '
        . 'LEFT JOIN category_list c ON c.id = m.category_id '
        . 'LEFT JOIN users u ON u.id = m.user_id '
        . 'WHERE m.id = ? LIMIT 1',
        array($id)
    );
    if ($qry !== false && $qry->num_rows > 0) {
        $mag = $qry->fetch_assoc();
    }
}
if ($mag === null) {
    echo '<div class="alert alert-warning mt-3">Magazine not found.</div>';
    return;
}
if (!is_admin() && (int) $mag['user_id'] !== current_user_id()) {
    http_response_code(403);
    echo '<div class="alert alert-danger mt-3"><i class="fas fa-ban mr-2"></i>Access Denied.</div>';
    return;
}
$pdfUrl = !empty($mag['pdf_path']) ? validate_pdf($mag['pdf_path']) : '';
?>
<style>
  #magazine-cover-view {
    object-fit: scale-down;
    object-position: center center;
    height: 30vh;
    max-width: 100%;
  }
  #author-avatar {
    height: 35px;
    width: 35px;
    object-fit: cover;
    object-position: center center;
    border-radius: 50%;
  }
  #PDF-holder {
    height: 75vh;
  }
</style>
<div class="py-3">
  <div class="card card-outline card-primary">
    <div class="card-header">
      <h5 class="card-title">Magazine Details</h5>
      <div class="card-tools">
        <?php if ((int) $mag['status'] === 1): ?>
          <span class="bg-primary badge badge-pill badge-primary">Published</span>
        <?php else: ?>
          <span class="badge badge-pill badge-secondary">Not Published</span>
        <?php endif; ?>
      </div>
    </div>
    <div class="card-body">
      <div class="container-fluid">
        <div class="row justify-content-center align-items-end">
          <div class="col-md-4 text-center mb-3 mb-md-0">
            <img src="<?php echo e(validate_image($mag['banner_path'])); ?>" alt="<?php echo e($mag['title']); ?>" id="magazine-cover-view" class="img-thumbnail bg-dark">
          </div>
          <div class="col-md-8">
            <h2 class="text-purple"><b><?php echo e($mag['title']); ?></b></h2>
            <?php if (!empty($mag['category_name'])): ?>
              <span class="badge badge-info mb-2"><?php echo e(ucwords($mag['category_name'])); ?></span>
            <?php endif; ?>
            <hr>
            <div class="row justify-content-between align-items-top">
              <div class="col-auto">
                <div class="d-flex align-items-center">
                  <span>
                    <img src="<?php echo e(validate_image($mag['author_avatar'])); ?>" alt="Author Image" id="author-avatar" class="img-thumbnail border">
                  </span>
                  <span class="mx-2 text-muted"><?php echo e(!empty($mag['author_username']) ? $mag['author_username'] : 'N/A'); ?></span>
                </div>
              </div>
              <div class="col-auto">
                <span class="text-muted">
                  <i class="fa fa-calendar-day"></i> <?php echo e(date('M d, Y h:i A', strtotime($mag['date_created']))); ?>
                </span>
              </div>
            </div>
          </div>
        </div>
        <div class="row py-3">
          <div class="col-md-12">
            <div class="text-muted font-weight-bold mb-1">Description</div>
            <div><?php echo sanitize_rich_html($mag['description']); ?></div>
          </div>
        </div>
        <div class="row">
          <div class="col-12">
            <h4 class="text-purple"><b>PDF File</b></h4>
            <hr>
            <?php if ($pdfUrl !== ''): ?>
              <div class="w-100" id="PDF-holder">
                <iframe src="<?php echo e($pdfUrl); ?>" title="<?php echo e($mag['title']); ?> PDF" frameborder="1" class="w-100 h-100 bg-dark"></iframe>
              </div>
            <?php else: ?>
              <div class="alert alert-light border text-muted">No PDF file attached.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <div class="card-footer text-center">
      <a href="<?php echo e(base_url . 'admin/?page=magazines/manage_magazine&id=' . (int) $mag['id']); ?>" class="btn btn-primary"><i class="fa fa-edit"></i> Edit</a>
      <a href="<?php echo e(base_url); ?>admin/?page=magazines" class="btn btn-secondary"><i class="fa fa-angle-left"></i> Back to List</a>
    </div>
  </div>
</div>
