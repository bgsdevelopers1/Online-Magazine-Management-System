<?php require_once dirname(__DIR__) . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en" style="height: auto;">
<?php require_once __DIR__ . '/inc/header.php'; ?>
<body class="hold-transition">
  <style>
    html, body {
      height: 100% !important;
      width: 100% !important;
    }
    body {
      background-image: url("<?php echo e(validate_image($_settings->info('cover'))); ?>");
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
    }
    .login-title {
      text-shadow: 2px 2px black;
    }
    #login {
      direction: rtl;
    }
    #login * {
      direction: ltr;
    }
    @media (max-width: 768px) {
      #login {
        flex-direction: column !important;
        overflow-y: auto;
      }
      #login .col-7, #login .col-5 {
        width: 100% !important;
        max-width: unset !important;
        height: auto !important;
        padding: 1.5rem 1rem;
      }
    }
  </style>
  <div class="h-100 d-flex align-items-center w-100" id="login">
    <div class="col-7 h-100 d-flex align-items-center justify-content-center">
      <div class="w-100 text-center">
        <h1 class="text-center py-4 login-title"><b><?php echo e($_settings->info('name')); ?> - Author Signup</b></h1>
        <img src="<?php echo e(validate_image($_settings->info('logo'))); ?>" alt="Site Logo" style="max-height:160px;">
      </div>
    </div>
    <div class="col-5 h-100 bg-gradient">
      <div class="d-flex w-100 h-100 justify-content-center align-items-center">
        <div class="card col-md-10 col-lg-8 card-outline card-primary">
          <div class="card-header">
            <h4 class="text-purple text-center mb-0"><b>Create Account</b></h4>
          </div>
          <div class="card-body">
            <form id="register-frm" action="" method="post">
              <div class="mb-3">
                <input type="text" class="form-control" autofocus name="firstname" placeholder="First Name" required>
              </div>
              <div class="mb-3">
                <input type="text" class="form-control" name="middlename" placeholder="Middle Name (optional)">
              </div>
              <div class="mb-3">
                <input type="text" class="form-control" name="lastname" placeholder="Last Name" required>
              </div>
              <div class="input-group mb-3">
                <input type="text" class="form-control" name="username" placeholder="Username" required autocomplete="username">
                <div class="input-group-append">
                  <div class="input-group-text">
                    <span class="fas fa-user"></span>
                  </div>
                </div>
              </div>
              <div class="input-group mb-3">
                <input type="password" class="form-control" id="password" name="password" placeholder="Password (min 6 characters)" minlength="6" required autocomplete="new-password">
                <div class="input-group-append">
                  <div class="input-group-text">
                    <span class="fas fa-lock"></span>
                  </div>
                </div>
              </div>
              <div class="input-group mb-3">
                <input type="password" class="form-control" id="cpassword" placeholder="Confirm Password" minlength="6" required autocomplete="new-password">
                <div class="input-group-append">
                  <div class="input-group-text">
                    <span class="fas fa-lock"></span>
                  </div>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-7">
                  <a href="<?php echo e(base_url); ?>">Go to Website</a>
                </div>
                <div class="col-5">
                  <button type="submit" class="btn btn-primary btn-block">Sign Up</button>
                </div>
              </div>
              <div class="row mt-3">
                <div class="col-md-12 text-center">
                  <a href="<?php echo e(base_url); ?>admin/login.php">Already have an Account</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap 4 -->
  <script src="<?php echo e(base_url); ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
  <!-- AdminLTE App -->
  <script src="<?php echo e(base_url); ?>dist/js/adminlte.min.js"></script>

  <script>
    $(document).ready(function() {
      $('#register-frm').submit(function(e) {
        e.preventDefault();
        var _this = $(this);
        $('.pop-msg').remove();
        $('#password,#cpassword').removeClass('is-invalid');
        var el = $('<div>').addClass('pop-msg alert').hide();
        if ($('#password').val() !== $('#cpassword').val()) {
          $('#cpassword').addClass('is-invalid');
          el.addClass('my-1 alert-danger').text('Passwords do not match.');
          _this.prepend(el);
          el.show('slow');
          return false;
        }
        start_loader();
        $.ajax({
          url: _base_url_ + 'classes/Users.php?f=save',
          data: new FormData(this),
          cache: false,
          contentType: false,
          processData: false,
          method: 'POST',
          error: function(xhr) {
            var msg = 'An error occurred while creating your account.';
            if (xhr.responseJSON && xhr.responseJSON.msg) {
              msg = xhr.responseJSON.msg;
            }
            el.addClass('alert-danger').text(msg);
            _this.prepend(el);
            el.show('slow');
            end_loader();
          },
          success: function(resp) {
            var text = String(resp).trim();
            if (text === '1') {
              alert('Your account was successfully created. Please wait until an administrator verifies your account.');
              location.href = _base_url_ + 'admin/login.php';
            } else if (text === '3') {
              el.addClass('alert-danger').text('Username already exists.');
              _this.prepend(el);
              el.show('slow');
            } else {
              el.addClass('alert-danger').text('Unable to create account. Please check your details.');
              _this.prepend(el);
              el.show('slow');
            }
            end_loader();
          }
        });
      });
    });
  </script>
</body>
</html>
