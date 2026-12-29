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

$canViewUnpublished = $mag !== null && (is_admin() || (is_logged_in() && (int) $mag['user_id'] === current_user_id()));
if ($mag === null || ((int) $mag['status'] !== 1 && !$canViewUnpublished)):
?>
  <div class="alert alert-warning mt-3">
    <i class="fas fa-exclamation-triangle mr-2"></i>Magazine not found or not currently published.
    <a href="<?php echo e(base_url); ?>" class="alert-link ml-2">Back to Home</a>
  </div>
<?php
    return;
endif;

$pdfUrl = !empty($mag['pdf_path']) ? validate_pdf($mag['pdf_path']) : '';
$cwhere = is_admin() ? '' : ' AND c.status = 1';
$comments = $conn->query(
    'SELECT c.*, u.avatar AS user_avatar '
    . 'FROM comment_list c '
    . 'LEFT JOIN users u ON u.id = c.user_id '
    . 'WHERE c.magazine_id = ?' . $cwhere . ' '
    . 'ORDER BY c.date_created ASC, c.id ASC',
    array((int) $mag['id'])
);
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
  .comment-avatar {
    object-fit: cover;
    object-position: center center;
    width: 3em;
    height: 3em;
    border-radius: 50%;
  }
  .comment-item .col-auto.flex-grow-1 {
    max-width: calc(100% - 4em);
  }
</style>
<div class="py-3">
  <div class="card card-outline card-primary">
    <div class="card-header">
      <h5 class="card-title">Magazine Details</h5>
      <div class="card-tools">
        <a class="btn btn-sm btn-primary" href="<?php echo e(base_url); ?>"><i class="fa fa-angle-left"></i> Back</a>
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
            <?php if ((int) $mag['status'] !== 1): ?>
              <span class="badge badge-secondary mb-2">Draft (Not Published)</span>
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
              <div class="mt-2 text-right">
                <a href="<?php echo e($pdfUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                  <i class="fa fa-external-link-alt mr-1"></i> Open PDF in New Tab
                </a>
              </div>
            <?php else: ?>
              <div class="alert alert-light border text-muted">No PDF file attached to this magazine yet.</div>
            <?php endif; ?>
          </div>
        </div>
        <hr class="border-primary">
        <h3 class="text-muted">Comment/s:</h3>
        <?php if ($comments !== false && $comments->num_rows > 0): ?>
          <?php while ($row = $comments->fetch_assoc()): ?>
            <div class="callout border-primary comment-item">
              <div class="row">
                <div class="col-auto">
                  <img src="<?php echo e(validate_image($row['user_avatar'])); ?>" alt="Comment Avatar" class="comment-avatar img-thumbnail">
                </div>
                <div class="col-auto flex-grow-1">
                  <b><?php echo e(ucwords($row['name'])); ?></b><br>
                  <small><span class="text-muted"><?php echo e(date('Y-m-d H:i', strtotime($row['date_created']))); ?></span></small>
                </div>
              </div>
              <hr>
              <p class="pl-5 mb-1"><?php echo nl2br(e($row['comment'])); ?></p>
              <div class="my-1 text-right">
                <?php if ((int) $row['status'] === 1): ?>
                  <span class="badge badge-success bg-primary badge-pill">Verified</span>
                <?php else: ?>
                  <span class="badge badge-secondary badge-pill">Not Verified</span>
                <?php endif; ?>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="text-center text-muted py-3">No comment to display</div>
        <?php endif; ?>
        <div class="bg-gradient-light shadow px-3 py-3 mt-3 rounded">
          <h3 class="text-purple">Post a Comment</h3>
          <form action="" id="comment-form">
            <input type="hidden" name="id" value="">
            <input type="hidden" name="magazine_id" value="<?php echo (int) $mag['id']; ?>">
            <input type="hidden" name="user_id" id="user_id" value="<?php echo is_logged_in() ? current_user_id() : 0; ?>">
            <?php if (!is_logged_in()): ?>
              <div class="form-group">
                <label for="name" class="control-label">Name</label>
                <input type="text" class="form-control col-md-6" id="name" name="name" maxlength="100" required>
              </div>
            <?php endif; ?>
            <div class="form-group">
              <label for="comment" class="control-label">Comment</label>
              <textarea name="comment" id="comment" class="form-control" rows="3" maxlength="2000" required></textarea>
            </div>
            <div class="form-group text-right mb-0">
              <button type="submit" class="btn btn-primary">Submit Comment</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  $(function() {
    $('#comment-form').submit(function(e) {
      e.preventDefault();
      var _this = $(this);
      $('.pop-msg').remove();
      var el = $('<div>').addClass('pop-msg alert').hide();
      start_loader();
      $.ajax({
        url: _base_url_ + 'classes/Master.php?f=save_comment',
        data: new FormData(this),
        cache: false,
        contentType: false,
        processData: false,
        method: 'POST',
        dataType: 'json',
        error: function(xhr) {
          var msg = 'An error occurred.';
          if (xhr.responseJSON && xhr.responseJSON.msg) {
            msg = xhr.responseJSON.msg;
          }
          el.addClass('alert-danger').text(msg);
          _this.prepend(el);
          el.show('slow');
          end_loader();
        },
        success: function(resp) {
          if (resp.status === 'success') {
            if (parseInt($('#user_id').val(), 10) > 0) {
              location.reload();
            } else {
              alert(resp.msg || 'Your comment was successfully submitted and will be visible after verification.');
              location.reload();
            }
          } else {
            el.addClass('alert-danger').text(resp.msg || 'An error occurred due to unknown reason.');
            _this.prepend(el);
            el.show('slow');
            end_loader();
          }
        }
      });
    });
  });
</script>
