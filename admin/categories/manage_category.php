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
<div class="container-fluid">
  <form action="" id="category-form">
    <input type="hidden" name="id" value="<?php echo $cat !== null ? (int) $cat['id'] : ''; ?>">
    <div class="form-group">
      <label for="cat-name" class="control-label">Category Name</label>
      <input type="text" name="name" id="cat-name" class="form-control form-control-border" placeholder="Category Name" value="<?php echo $cat !== null ? e($cat['name']) : ''; ?>" required>
    </div>
    <div class="form-group">
      <label for="cat-description" class="control-label">Description</label>
      <textarea rows="3" name="description" id="cat-description" class="form-control form-control-border" placeholder="Write the category description here." required><?php echo $cat !== null ? e($cat['description']) : ''; ?></textarea>
    </div>
    <div class="form-group">
      <label for="cat-status" class="control-label">Status</label>
      <select name="status" id="cat-status" class="form-control form-control-border" required>
        <option value="1" <?php echo ($cat === null || (int) $cat['status'] === 1) ? 'selected' : ''; ?>>Active</option>
        <option value="0" <?php echo ($cat !== null && (int) $cat['status'] === 0) ? 'selected' : ''; ?>>Inactive</option>
      </select>
    </div>
  </form>
</div>
<script>
  $(function() {
    $('#uni_modal #category-form').submit(function(e) {
      e.preventDefault();
      var _this = $(this);
      $('.pop-msg').remove();
      var el = $('<div>').addClass('pop-msg alert').hide();
      start_loader();
      $.ajax({
        url: _base_url_ + 'classes/Master.php?f=save_category',
        data: new FormData(this),
        cache: false,
        contentType: false,
        processData: false,
        method: 'POST',
        dataType: 'json',
        error: function(xhr) {
          var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'An error occurred.';
          el.addClass('alert-danger').text(msg);
          _this.prepend(el);
          el.show('slow');
          end_loader();
        },
        success: function(resp) {
          if (resp && resp.status === 'success') {
            location.reload();
          } else {
            el.addClass('alert-danger').text((resp && resp.msg) ? resp.msg : 'An error occurred due to unknown reason.');
            _this.prepend(el);
            el.show('slow');
            end_loader();
          }
        }
      });
    });
  });
</script>
