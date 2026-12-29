<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title">List of Comments</h3>
  </div>
  <div class="card-body">
    <div class="container-fluid">
      <table class="table table-hover table-striped">
        <colgroup>
          <col width="5%">
          <col width="15%">
          <col width="18%">
          <col width="32%">
          <col width="15%">
          <col width="15%">
        </colgroup>
        <thead>
          <tr>
            <th>#</th>
            <th>Date Created</th>
            <th>From</th>
            <th>Comment</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $i = 1;
          if (is_admin()) {
              $qry = $conn->query('SELECT * FROM comment_list ORDER BY status ASC, date_created DESC, id DESC');
          } else {
              $qry = $conn->query(
                  'SELECT c.* FROM comment_list c '
                  . 'INNER JOIN magazine_list m ON m.id = c.magazine_id '
                  . 'WHERE m.user_id = ? '
                  . 'ORDER BY c.status ASC, c.date_created DESC, c.id DESC',
                  array(current_user_id())
              );
          }
          if ($qry !== false):
              while ($row = $qry->fetch_assoc()):
          ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e(date('Y-m-d H:i', strtotime($row['date_created']))); ?></td>
              <td><?php echo e(ucwords($row['name'])); ?></td>
              <td class="truncate-1"><?php echo e($row['comment']); ?></td>
              <td class="text-center">
                <?php if ((int) $row['status'] === 1): ?>
                  <span class="badge badge-success bg-primary badge-pill">Verified</span>
                <?php else: ?>
                  <span class="badge badge-secondary badge-pill">Not Verified</span>
                <?php endif; ?>
              </td>
              <td align="center">
                <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                  Action
                  <span class="sr-only">Toggle Dropdown</span>
                </button>
                <div class="dropdown-menu dropdown-menu-right" role="menu">
                  <a class="dropdown-item view_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>"><span class="fa fa-eye text-dark"></span> View</a>
                  <?php if (is_admin() && (int) $row['status'] !== 1): ?>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item verify_comment" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>"><span class="fa fa-check text-primary"></span> Verify</a>
                  <?php endif; ?>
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
    $('.verify_comment').click(function() {
      _conf('Are you sure you want to verify this comment?', 'verify_comment', [parseInt($(this).attr('data-id'), 10)]);
    });
    $('.delete_data').click(function() {
      _conf('Are you sure you want to delete this comment permanently?', 'delete_comment', [parseInt($(this).attr('data-id'), 10)]);
    });
    $('.view_data').click(function() {
      uni_modal('Comment Details', _base_url_ + 'admin/comments/view_comment.php?id=' + encodeURIComponent($(this).attr('data-id')));
    });
    $('.table td,.table th').addClass('py-1 px-2 align-middle');
    $('.table').dataTable({
      columnDefs: [
        { orderable: false, targets: 5 }
      ]
    });
  });
  function delete_comment($id) {
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Master.php?f=delete_comment',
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
  function verify_comment($id) {
    start_loader();
    $.ajax({
      url: _base_url_ + 'classes/Master.php?f=verify_comment',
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
