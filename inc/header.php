<head>
  <style>
    :root {
      --base_url: <?php echo json_encode(base_url); ?>;
      --bg-img: url('<?php echo e(validate_image($_settings->info('cover'))); ?>');
    }
    #preloader {
      position: fixed;
      inset: 0;
      z-index: 99999;
      background: rgba(255, 255, 255, 0.85);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    #preloader .loader-holder {
      display: inline-block;
      width: 48px;
      height: 48px;
      border: 4px solid #e0e0e0;
      border-top-color: #6f00b5;
      border-radius: 50%;
      animation: omms-spin 0.8s linear infinite;
    }
    @keyframes omms-spin {
      to { transform: rotate(360deg); }
    }
  </style>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
  <title><?php echo $_settings->info('title') !== false ? e($_settings->info('title')) . ' | ' : ''; ?><?php echo e($_settings->info('name')); ?></title>
  <link rel="icon" href="<?php echo e(validate_image($_settings->info('logo'))); ?>" />
  <!-- Font Awesome -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/fontawesome-free/css/all.min.css">
  <!-- Tempusdominus Bootstrap 4 -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <!-- DataTables -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/datatables-buttons/css/buttons.bootstrap4.min.css">
  <!-- Select2 -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <!-- iCheck -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>dist/css/adminlte.css">
  <link rel="stylesheet" href="<?php echo e(base_url); ?>dist/css/custom.css">
  <!-- overlayScrollbars -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <!-- Daterange picker -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/daterangepicker/daterangepicker.css">
  <!-- summernote -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/summernote/summernote-bs4.min.css">
  <!-- SweetAlert2 -->
  <link rel="stylesheet" href="<?php echo e(base_url); ?>plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">

  <!-- jQuery -->
  <script src="<?php echo e(base_url); ?>plugins/jquery/jquery.min.js"></script>
  <!-- jQuery UI 1.11.4 -->
  <script src="<?php echo e(base_url); ?>plugins/jquery-ui/jquery-ui.min.js"></script>
  <!-- SweetAlert2 -->
  <script src="<?php echo e(base_url); ?>plugins/sweetalert2/sweetalert2.min.js"></script>
  <!-- Toastr -->
  <script src="<?php echo e(base_url); ?>plugins/toastr/toastr.min.js"></script>
  <script>
    var _base_url_ = <?php echo json_encode(base_url); ?>;
    var _csrf_token_ = <?php echo json_encode(csrf_token()); ?>;
  </script>
  <script src="<?php echo e(base_url); ?>dist/js/script.js"></script>
  <script>
    (function() {
      function hidePreloader() {
        var el = document.getElementById('preloader');
        if (el && el.parentNode) {
          el.parentNode.removeChild(el);
        }
      }
      document.addEventListener('DOMContentLoaded', function() {
        setTimeout(hidePreloader, 1200);
      });
      window.addEventListener('load', hidePreloader);
      setTimeout(hidePreloader, 5000);
    })();
  </script>
</head>
