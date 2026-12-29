<?php
$userQry = $conn->query('SELECT id, firstname, middlename, lastname, username, avatar FROM users WHERE id = ? LIMIT 1', array(current_user_id()));
$meta = ($userQry !== false && $userQry->num_rows > 0) ? $userQry->fetch_assoc() : array();
?>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title">My Account</h3>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <div id="msg"></div>
      <form action="" id="manage-user">
        <input type="hidden" name="id" value="<?php echo current_user_id(); ?>">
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
          <input type="password" name="password" id="password" class="form-control" value="" autocomplete="new-password" minlength="6">
          <small><i>Leave this blank if you don't want to change the password.</i></small>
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
    <button class="btn btn-sm btn-primary" form="manage-user">Update</button>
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
        end_loader();
      },
      success: function(resp) {
        var text = String(resp).trim();
        if (text === '1') {
          location.reload();
        } else if (text === '3') {
          $('#msg').html('<div class="alert alert-danger">Username already exists.</div>');
          end_loader();
        } else {
          $('#msg').html('<div class="alert alert-danger">Unable to update account details.</div>');
          end_loader();
        }
      }
    });
  });
</script>
