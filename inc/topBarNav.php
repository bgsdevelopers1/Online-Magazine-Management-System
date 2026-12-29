<style>
  .user-img {
    position: absolute;
    height: 27px;
    width: 27px;
    object-fit: cover;
    left: -7%;
    top: -12%;
  }
  .btn-rounded {
    border-radius: 50px;
  }
</style>
<!-- Navbar -->
<?php if (is_logged_in()): ?>
  <style>
    #login-nav {
      position: fixed !important;
      top: 0 !important;
      z-index: 1037;
    }
    #top-Nav {
      top: 30px;
    }
    .text-sm .layout-navbar-fixed .wrapper .main-header ~ .content-wrapper,
    .layout-navbar-fixed .wrapper .main-header.text-sm ~ .content-wrapper {
      margin-top: calc(4.93725rem + 1px);
    }
  </style>
  <nav class="bg-dark w-100 px-2 py-1 position-fixed top-0 text-light" id="login-nav">
    <div class="text-right">
      <a href="<?php echo e(base_url); ?>admin/" class="mx-2 text-light">Admin Panel</a>
      <span class="mx-2">Howdy, <?php echo e($_settings->userdata('username')); ?></span>
      <span class="mx-1"><a href="<?php echo e(base_url); ?>classes/Login.php?f=logout" class="text-light" title="Logout"><i class="fa fa-power-off"></i></a></span>
    </div>
  </nav>
<?php endif; ?>
<nav class="main-header navbar navbar-expand navbar-light border border-light border-top-0 border-left-0 border-right-0 text-sm bg-primary text-light" id="top-Nav">
  <div class="container">
    <a href="<?php echo e(base_url); ?>" class="navbar-brand">
      <img src="<?php echo e(validate_image($_settings->info('logo'))); ?>" alt="Site Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="brand-text font-weight-light text-light"><?php echo e($_settings->info('short_name')); ?></span>
    </a>

    <button class="navbar-toggler order-1" type="button" data-toggle="collapse" data-target="#navbarCollapse" aria-controls="navbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse order-3" id="navbarCollapse">
      <!-- Left navbar links -->
      <ul class="navbar-nav">
        <li class="nav-item">
          <a href="<?php echo e(base_url); ?>" class="nav-link <?php echo isset($page) && $page === 'home' ? 'active' : ''; ?>">Home</a>
        </li>
        <li class="nav-item dropdown">
          <a id="dropdownSubMenu1" href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" class="nav-link dropdown-toggle <?php echo isset($page) && $page === 'categories' ? 'active' : ''; ?>">Categories</a>
          <ul aria-labelledby="dropdownSubMenu1" class="dropdown-menu border-0 shadow">
            <?php
            $category = $conn->query('SELECT id, name FROM category_list WHERE status = 1 ORDER BY name ASC');
            if ($category !== false && $category->num_rows > 0):
                $count = $category->num_rows;
                $i = 1;
                while ($row = $category->fetch_assoc()):
            ?>
              <li><a href="<?php echo e(base_url . '?page=categories&c=' . (int) $row['id']); ?>" class="dropdown-item"><?php echo e(ucwords($row['name'])); ?></a></li>
              <?php if ($i < $count): ?>
                <li class="dropdown-divider"></li>
              <?php endif; $i++; ?>
            <?php
                endwhile;
            else:
            ?>
              <li><span class="dropdown-item text-muted">No categories</span></li>
            <?php endif; ?>
          </ul>
        </li>
      </ul>
    </div>

    <!-- Right navbar links -->
    <div class="order-1 order-md-3 navbar-nav navbar-no-expand ml-auto">
      <form class="form-inline ml-0 ml-md-3" id="search-form">
        <div class="input-group input-group-sm">
          <input class="form-control form-control-navbar" type="search" placeholder="Search" name="q" value="<?php echo isset($_GET['q']) ? e($_GET['q']) : ''; ?>" aria-label="Search">
          <div class="input-group-append">
            <button class="btn btn-navbar" type="submit">
              <i class="fas fa-search"></i>
            </button>
          </div>
        </div>
      </form>
      <?php if (!is_logged_in()): ?>
        <a href="<?php echo e(base_url); ?>admin/login.php" class="nav-link">Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<!-- /.navbar -->
<script>
  $(function() {
    $('#search-form').submit(function(e) {
      e.preventDefault();
      var q = $.trim($('[name="q"]').val());
      if (q.length === 0) {
        location.href = _base_url_;
      } else {
        location.href = _base_url_ + '?q=' + encodeURIComponent(q);
      }
    });
  });
</script>
