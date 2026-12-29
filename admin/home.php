<?php
$userId = current_user_id();
if (is_admin()) {
    $allMag = $conn->query('SELECT COUNT(*) AS cnt FROM magazine_list');
    $pubMag = $conn->query('SELECT COUNT(*) AS cnt FROM magazine_list WHERE status = 1');
    $unpubMag = $conn->query('SELECT COUNT(*) AS cnt FROM magazine_list WHERE status = 0');
    $verUsers = $conn->query('SELECT COUNT(*) AS cnt FROM users WHERE status = 1');
    $unverUsers = $conn->query('SELECT COUNT(*) AS cnt FROM users WHERE status = 0');
    $pendingComments = $conn->query('SELECT COUNT(*) AS cnt FROM comment_list WHERE status = 0');
} else {
    $allMag = $conn->query('SELECT COUNT(*) AS cnt FROM magazine_list WHERE user_id = ?', array($userId));
    $pubMag = $conn->query('SELECT COUNT(*) AS cnt FROM magazine_list WHERE status = 1 AND user_id = ?', array($userId));
    $unpubMag = $conn->query('SELECT COUNT(*) AS cnt FROM magazine_list WHERE status = 0 AND user_id = ?', array($userId));
    $verUsers = false;
    $unverUsers = false;
    $pendingComments = false;
}

$countOf = function ($res) {
    if ($res === false) {
        return 0;
    }
    $row = $res->fetch_assoc();
    return isset($row['cnt']) ? (int) $row['cnt'] : 0;
};
?>
<h1>Welcome to <?php echo e($_settings->info('name')); ?></h1>
<hr class="border-info">
<div class="row">
  <div class="col-12 col-sm-12 col-md-6 col-lg-3">
    <div class="info-box bg-light shadow">
      <span class="info-box-icon bg-info elevation-1"><i class="fas fa-book-open"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">All Magazines</span>
        <span class="info-box-number text-right"><?php echo $countOf($allMag); ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-12 col-md-6 col-lg-3">
    <div class="info-box bg-light shadow">
      <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-check-circle"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Published</span>
        <span class="info-box-number text-right"><?php echo $countOf($pubMag); ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-12 col-md-6 col-lg-3">
    <div class="info-box bg-light shadow">
      <span class="info-box-icon bg-secondary elevation-1"><i class="fas fa-edit"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Not Published</span>
        <span class="info-box-number text-right"><?php echo $countOf($unpubMag); ?></span>
      </div>
    </div>
  </div>
  <?php if (is_admin()): ?>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
      <div class="info-box bg-light shadow">
        <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-comments"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Pending Comments</span>
          <span class="info-box-number text-right"><?php echo $countOf($pendingComments); ?></span>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
      <div class="info-box bg-light shadow">
        <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-users"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Verified Users</span>
          <span class="info-box-number text-right"><?php echo $countOf($verUsers); ?></span>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
      <div class="info-box bg-light shadow">
        <span class="info-box-icon bg-secondary elevation-1"><i class="fas fa-user-clock"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Not Verified Users</span>
          <span class="info-box-number text-right"><?php echo $countOf($unverUsers); ?></span>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
