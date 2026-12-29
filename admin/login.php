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
        <h1 class="text-center py-4 login-title"><b><?php echo e($_settings->info('name')); ?> - Admin</b></h1>
        <img src="<?php echo e(validate_image($_settings->info('logo'))); ?>" alt="Site Logo" style="max-height:160px;">
      </div>
    </div>
    <div class="col-5 h-100 bg-gradient">
      <div class="d-flex w-100 h-100 justify-content-center align-items-center">
        <div class="card col-md-10 col-lg-8 card-outline card-primary">
          <div class="card-header">
            <h4 class="text-purple text-center mb-0"><b>Login</b></h4>
          </div>
          <div class="card-body">
            <form id="login-frm" action="" method="post">
              <div class="input-group mb-3">
                <input type="text" class="form-control" autofocus name="username" placeholder="Username" required autocomplete="username">
                <div class="input-group-append">
                  <div class="input-group-text">
                    <span class="fas fa-user"></span>
                  </div>
                </div>
              </div>
              <div class="input-group mb-3">
                <input type="password" class="form-control" name="password" placeholder="Password" required autocomplete="current-password">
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
                  <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                </div>
              </div>
              <div class="row mt-3">
                <div class="col-md-12 text-center">
                  <a href="<?php echo e(base_url); ?>admin/register.php">Create an Author Account Here</a>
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
</body>
</html>
