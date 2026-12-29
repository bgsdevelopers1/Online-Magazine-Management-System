<?php require_admin_page(); ?>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title">List of Categories</h3>
    <div class="card-tools">
      <a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span> Add New Category</a>
    </div>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <table class="table table-hover table-striped">
        <colgroup>
          <col width="5%">
          <col width="15%">
          <col width="20%">
          <col width="35%">
          <col width="10%">
          <col width="15%">
        </colgroup>
        <thead>
          <tr>
            <th>#</th>
            <th>Date Created</th>
            <th>Category</th>
            <th>Description</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $i = 1;
          $qry = $conn->query('SELECT * FROM category_list ORDER BY name ASC');
          if ($qry !== false):
              while ($row = $qry->fetch_assoc()):
          ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e(date('Y-m-d H:i', strtotime($row['date_created']))); ?></td>
              <td><?php echo e(ucwords($row['name'])); ?></td>
              <td class="truncate-1"><?php echo e($row['description']); ?></td>
              <td class="text-center">
                <?php if ((int) $row['status'] === 1): ?>
                  <span class="badge badge-success bg-primary badge-pill">Active</span>
                <?php else: ?>
                  <span class="badge badge-secondary badge-pill">Inactive</span>
                <?php endif; ?>
              </td>
              <td align="center">
                <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                  Action
                  <span class="sr-only">Toggle Dropdown</span>
                </button>
                <div class="dropdown-menu dropdown-menu-right" role="menu">
                  <a class="dropdown-item view_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>"><span class="fa fa-eye text-dark"></span> View</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item edit_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
                </div>
              </td>
            </tr>
          <?php
              endwhile;
          endif;
          ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script>
  $(document).ready(function() {
    $('#create_new').click(function() {
      uni_modal('Category Details', _base_url_ + 'admin/categories/manage_category.php');
    });
    $('.edit_data').click(function() {
      uni_modal('Category Details', _base_url_ + 'admin/categories/manage_category.php?id=' + encodeURIComponent($(this).attr('data-id')));
    });
    $('.delete_data').click(function() {
      _conf('Are you sure you want to delete this category permanently?', 'delete_category', [parseInt($(this).attr('data-id'), 10)]);
    });
    $('.view_data').click(function() {
      uni_modal('Category Details', _base_url_ + 'admin/categories/view_category.php?id=' + encodeURIComponent($(this).attr('data-id')));
    });
    $('.table td,.table th').addClass('py-1 px-2 align-middle');
    $('.table').dataTable({
      columnDefs: [
        { orderable: false, targets: 5 }
      ]
    });
  });
  function delete_category($id) {
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Master.php?f=delete_category',
      method: 'POST',
      data: { id: $id },
      dataType: 'json',
      error: function(err) {
        console.error(err);
        alert_toast('An error occurred.', 'error');
        end_loader();
      },
      success: function(resp) {
        if (resp && resp.status === 'success') {
          location.reload();
        } else {
          alert_toast((resp && resp.msg) ? resp.msg : 'An error occurred.', 'error');
          end_loader();
        }
      }
    });
  }
</script>
