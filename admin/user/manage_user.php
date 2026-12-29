<?php
require_admin_page();

$meta = array();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    $user = $conn->query('SELECT id, firstname, middlename, lastname, username, avatar, type, status FROM users WHERE id = ? LIMIT 1', array($id));
    if ($user !== false && $user->num_rows > 0) {
        $meta = $user->fetch_assoc();
    } else {
        echo '<div class="alert alert-warning mt-3">User not found.</div>';
        return;
    }
}
?>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title"><?php echo !empty($meta['id']) ? 'Edit User' : 'Create New User'; ?></h3>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <div id="msg"></div>
      <form action="" id="manage-user">
        <input type="hidden" name="id" value="<?php echo isset($meta['id']) ? (int) $meta['id'] : ''; ?>">
        <div class="form-group col-md-6 px-0">
          <label for="firstname">First Name</label>
          <input type="text" name="firstname" id="firstname" class="form-control" value="<?php echo isset($meta['firstname']) ? e($meta['firstname']) : ''; ?>" required>
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="middlename">Middle Name</label>
          <input type="text" name="middlename" id="middlename" class="form-control" value="<?php echo isset($meta['middlename']) ? e($meta['middlename']) : ''; ?>">
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="lastname">Last Name</label>
          <input type="text" name="lastname" id="lastname" class="form-control" value="<?php echo isset($meta['lastname']) ? e($meta['lastname']) : ''; ?>" required>
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="username">Username</label>
          <input type="text" name="username" id="username" class="form-control" value="<?php echo isset($meta['username']) ? e($meta['username']) : ''; ?>" required autocomplete="off">
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="password">Password</label>
          <input type="password" name="password" id="password" class="form-control" value="" autocomplete="new-password" minlength="6" <?php echo empty($meta['id']) ? 'required' : ''; ?>>
          <?php if (!empty($meta['id'])): ?>
            <small class="text-info"><i>Leave this blank if you don't want to change the password.</i></small>
          <?php endif; ?>
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="type">User Type</label>
          <select name="type" id="type" class="custom-select" required>
            <option value="2" <?php echo (!isset($meta['type']) || (int) $meta['type'] === 2) ? 'selected' : ''; ?>>Author</option>
            <option value="1" <?php echo (isset($meta['type']) && (int) $meta['type'] === 1) ? 'selected' : ''; ?>>Administrator</option>
          </select>
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="status">Status</label>
          <select name="status" id="status" class="custom-select" required>
            <option value="1" <?php echo (!isset($meta['status']) || (int) $meta['status'] === 1) ? 'selected' : ''; ?>>Verified</option>
            <option value="0" <?php echo (isset($meta['status']) && (int) $meta['status'] === 0) ? 'selected' : ''; ?>>Not Verified</option>
          </select>
        </div>
        <div class="form-group col-md-6 px-0">
          <label for="avatarFile" class="control-label">Avatar</label>
          <div class="custom-file">
            <input type="file" class="custom-file-input" id="avatarFile" name="img" onchange="displayImg(this,$(this))" accept="image/png,image/jpeg">
            <label class="custom-file-label" for="avatarFile">Choose file</label>
          </div>
        </div>
        <div class="form-group col-md-6 d-flex justify-content-center px-0">
          <img src="<?php echo e(validate_image(isset($meta['avatar']) ? $meta['avatar'] : '')); ?>" alt="Avatar Preview" id="cimg" class="img-fluid img-thumbnail">
        </div>
      </form>
    </div>
  </div>
  <div class="card-footer">
    <button class="btn btn-sm btn-primary mr-2" form="manage-user">Save</button>
    <a class="btn btn-sm btn-secondary" href="<?php echo e(base_url); ?>admin/?page=user/list">Cancel</a>
  </div>
</div>
<style>
  img#cimg {
    height: 15vh;
    width: 15vh;
    object-fit: cover;
    border-radius: 50%;
  }
</style>
<script>
  function displayImg(input, _this) {
    if (input.files && input.files[0]) {
      var reader = new FileReader();
      reader.onload = function(e) {
        $('#cimg').attr('src', e.target.result);
        _this.siblings('label').text(input.files[0].name);
      };
      reader.readAsDataURL(input.files[0]);
    }
  }
  $('#manage-user').submit(function(e) {
    e.preventDefault();
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Users.php?f=save',
      data: new FormData(this),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function(xhr) {
        var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'An error occurred.';
        $('#msg').html($('<div class="alert alert-danger"></div>').text(msg));
        $('html, body').animate({ scrollTop: 0 }, 'fast');
        end_loader();
      },
      success: function(resp) {
        var text = String(resp).trim();
        if (text === '1') {
          location.href = _base_url_ + 'admin/?page=user/list';
        } else if (text === '3') {
          $('#msg').html('<div class="alert alert-danger">Username already exists.</div>');
          $('html, body').animate({ scrollTop: 0 }, 'fast');
        } else {
          $('#msg').html('<div class="alert alert-danger">Unable to save user details.</div>');
          $('html, body').animate({ scrollTop: 0 }, 'fast');
        }
        end_loader();
      }
    });
  });
</script>
