<style>
  .img-avatar {
    width: 45px;
    height: 45px;
    object-fit: cover;
    object-position: center center;
    border-radius: 100%;
  }
</style>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title">List of Magazines</h3>
    <div class="card-tools">
      <a href="<?php echo e(base_url); ?>admin/?page=magazines/manage_magazine" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span> Add New Magazine</a>
    </div>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <table class="table table-hover table-striped">
        <colgroup>
          <col width="5%">
          <col width="15%">
          <col width="30%">
          <col width="20%">
          <col width="15%">
          <col width="15%">
        </colgroup>
        <thead>
          <tr>
            <th>#</th>
            <th>Date Created</th>
            <th>Magazine</th>
            <th>Author</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $i = 1;
          if (is_admin()) {
              $qry = $conn->query(
                  'SELECT m.*, u.username AS author_name FROM magazine_list m '
                  . 'LEFT JOIN users u ON u.id = m.user_id '
                  . 'ORDER BY m.date_created DESC, m.id DESC'
              );
          } else {
              $qry = $conn->query(
                  'SELECT m.*, u.username AS author_name FROM magazine_list m '
                  . 'LEFT JOIN users u ON u.id = m.user_id '
                  . 'WHERE m.user_id = ? '
                  . 'ORDER BY m.date_created DESC, m.id DESC',
                  array(current_user_id())
              );
          }
          if ($qry !== false):
              while ($row = $qry->fetch_assoc()):
          ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e(date('Y-m-d H:i', strtotime($row['date_created']))); ?></td>
              <td class="truncate-1"><?php echo e(ucwords($row['title'])); ?></td>
              <td><?php echo e(!empty($row['author_name']) ? $row['author_name'] : 'N/A'); ?></td>
              <td class="text-center">
                <?php if ((int) $row['status'] === 1): ?>
                  <span class="badge badge-success bg-primary badge-pill">Published</span>
                <?php else: ?>
                  <span class="badge badge-secondary badge-pill">Not Published</span>
                <?php endif; ?>
              </td>
              <td align="center">
                <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                  Action
                  <span class="sr-only">Toggle Dropdown</span>
                </button>
                <div class="dropdown-menu dropdown-menu-right" role="menu">
                  <a class="dropdown-item" href="<?php echo e(base_url . 'admin/?page=magazines/view_magazine&id=' . (int) $row['id']); ?>"><span class="fa fa-eye text-dark"></span> View</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item" href="<?php echo e(base_url . 'admin/?page=magazines/manage_magazine&id=' . (int) $row['id']); ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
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
    $('.delete_data').click(function() {
      _conf('Are you sure you want to delete this magazine permanently?', 'delete_magazine', [parseInt($(this).attr('data-id'), 10)]);
    });
    $('.table td,.table th').addClass('py-1 px-2 align-middle');
    $('.table').dataTable({
      columnDefs: [
        { orderable: false, targets: 5 }
      ]
    });
  });
  function delete_magazine($id) {
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Master.php?f=delete_magazine',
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
