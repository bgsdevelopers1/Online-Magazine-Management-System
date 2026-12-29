<?php
$mag = null;
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    $qry = $conn->query('SELECT * FROM magazine_list WHERE id = ? LIMIT 1', array($id));
    if ($qry === false || $qry->num_rows < 1) {
        echo '<div class="alert alert-warning mt-3">Magazine not found.</div>';
        return;
    }
    $mag = $qry->fetch_assoc();
    if (!is_admin() && (int) $mag['user_id'] !== current_user_id()) {
        http_response_code(403);
        echo '<div class="alert alert-danger mt-3"><i class="fas fa-ban mr-2"></i>You are not allowed to edit this magazine.</div>';
        return;
    }
}
$selectedCat = $mag !== null ? (int) $mag['category_id'] : 0;
$cats = $selectedCat > 0
    ? $conn->query('SELECT id, name, status FROM category_list WHERE status = 1 OR id = ? ORDER BY name ASC', array($selectedCat))
    : $conn->query('SELECT id, name, status FROM category_list WHERE status = 1 ORDER BY name ASC');
?>
<style>
  #magazine-cover {
    object-fit: scale-down;
    object-position: center center;
    height: 30vh;
    max-width: 100%;
  }
</style>
<div class="card card-outline card-primary rounded-0 shadow-sm my-3">
  <div class="card-header rounded-0">
    <h5 class="card-title"><?php echo $mag !== null ? 'Update Magazine Details' : 'Add New Magazine'; ?></h5>
  </div>
  <div class="card-body rounded-0">
    <div class="container-fluid">
      <form action="" id="magazine-form">
        <input type="hidden" name="id" value="<?php echo $mag !== null ? (int) $mag['id'] : ''; ?>">
        <div class="form-group">
          <label for="title" class="control-label text-purple">Magazine Title/Name</label>
          <input type="text" name="title" id="title" class="form-control form-control-border" placeholder="Magazine title" value="<?php echo $mag !== null ? e($mag['title']) : ''; ?>" required>
        </div>
        <div class="form-group">
          <label for="category_id" class="control-label text-purple">Category</label>
          <select name="category_id" id="category_id" class="form-control form-control-border select2" data-placeholder="Select Category Here" required>
            <option value="" disabled <?php echo $selectedCat === 0 ? 'selected' : ''; ?>>Select Category</option>
            <?php if ($cats !== false): ?>
              <?php while ($row = $cats->fetch_assoc()): ?>
                <option value="<?php echo (int) $row['id']; ?>" <?php echo ((int) $row['status'] === 0 && (int) $row['id'] !== $selectedCat) ? 'disabled' : ''; ?> <?php echo $selectedCat === (int) $row['id'] ? 'selected' : ''; ?>>
                  <?php echo e(ucwords($row['name'])); ?><?php echo (int) $row['status'] === 0 ? ' (Inactive)' : ''; ?>
                </option>
              <?php endwhile; ?>
            <?php endif; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="description" class="control-label text-purple">Description/Content</label>
          <textarea rows="3" name="description" id="description" class="form-control form-control-border summernote" data-height="40vh" data-placeholder="Write the magazine description here." required><?php echo $mag !== null ? e(html_entity_decode((string) $mag['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : ''; ?></textarea>
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="bannerFile" class="control-label text-purple">Magazine Cover</label>
          <div class="custom-file">
            <input type="file" class="custom-file-input" id="bannerFile" name="banner" onchange="displayMag(this,$(this))" accept="image/png,image/jpeg" <?php echo $mag === null ? 'required' : ''; ?>>
            <label class="custom-file-label" for="bannerFile">Choose file</label>
          </div>
        </div>
        <div class="form-group col-md-6 d-flex justify-content-center px-0">
          <img src="<?php echo e(validate_image($mag !== null ? $mag['banner_path'] : '')); ?>" alt="Cover Preview" id="magazine-cover" class="img-fluid img-thumbnail bg-dark">
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="pdfFile" class="control-label text-purple">Magazine PDF</label>
          <div class="custom-file">
            <input type="file" class="custom-file-input" id="pdfFile" name="pdf" onchange="showName($(this))" accept="application/pdf" <?php echo $mag === null ? 'required' : ''; ?>>
            <label class="custom-file-label" for="pdfFile">Choose file</label>
          </div>
          <?php if ($mag !== null && !empty($mag['pdf_path']) && validate_pdf($mag['pdf_path']) !== ''): ?>
            <div class="mt-2">
              <label class="mb-0">Current PDF:</label>
              <a href="<?php echo e(validate_pdf($mag['pdf_path'])); ?>" target="_blank" rel="noopener noreferrer">Magazine-<?php echo (int) $mag['id']; ?>.pdf</a>
            </div>
          <?php endif; ?>
        </div>
        <?php if (is_admin()): ?>
          <div class="form-group">
            <div class="custom-control custom-checkbox">
              <input class="custom-control-input" type="checkbox" name="status" id="status" <?php echo ($mag !== null && (int) $mag['status'] === 1) ? 'checked' : ''; ?>>
              <label for="status" class="custom-control-label">Publish</label>
            </div>
          </div>
        <?php endif; ?>
      </form>
    </div>
  </div>
  <div class="card-footer rounded-0">
    <button class="btn btn-primary" type="submit" form="magazine-form">Save Magazine</button>
    <a class="btn btn-secondary" href="<?php echo e(base_url); ?>admin/?page=magazines">Cancel</a>
  </div>
</div>
<script>
  function displayMag(input, _this) {
    if (input.files && input.files[0]) {
      var reader = new FileReader();
      reader.onload = function(e) {
        $('#magazine-cover').attr('src', e.target.result);
        _this.siblings('label').text(input.files[0].name);
      };
      reader.readAsDataURL(input.files[0]);
    } else {
      _this.siblings('label').text('Choose file');
      $('#magazine-cover').attr('src', <?php echo json_encode(validate_image($mag !== null ? $mag['banner_path'] : '')); ?>);
    }
  }
  function showName(_this) {
    if (_this[0].files && _this[0].files[0]) {
      _this.siblings('label').text(_this[0].files[0].name);
    } else {
      _this.siblings('label').text('Choose file');
    }
  }
  $(function() {
    $('.select2').select2();
    $('.summernote').summernote({
      height: '35vh',
      placeholder: $(this).attr('data-placeholder') || 'Write here',
      toolbar: [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
        ['fontname', ['fontname']],
        ['fontsize', ['fontsize']],
        ['color', ['color']],
        ['para', ['ol', 'ul', 'paragraph', 'height']],
        ['table', ['table']],
        ['view', ['undo', 'redo', 'fullscreen', 'codeview', 'help']]
      ]
    });
    $('#magazine-form').submit(function(e) {
      e.preventDefault();
      var _this = $(this);
      $('.pop-msg').remove();
      var el = $('<div>').addClass('pop-msg alert').hide();
      start_loader();
      $.ajax({
        url: _base_url_ + 'classes/Master.php?f=save_magazine',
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
          $('html, body').animate({ scrollTop: 0 }, 'fast');
        },
        success: function(resp) {
          if (resp && resp.status === 'success') {
            location.replace(_base_url_ + 'admin/?page=magazines/view_magazine&id=' + resp.id);
          } else {
            el.addClass('alert-danger').text((resp && resp.msg) ? resp.msg : 'An error occurred due to unknown reason.');
            _this.prepend(el);
            el.show('slow');
            end_loader();
            $('html, body').animate({ scrollTop: 0 }, 'fast');
          }
        }
      });
    });
  });
</script>
