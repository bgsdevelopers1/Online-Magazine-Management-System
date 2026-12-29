<style>
  .magazine-cover {
    width: 10em;
    height: 13em;
    object-fit: cover;
    border-radius: 4px;
  }
  .magazine-item .col-auto {
    max-width: calc(100% - 12em) !important;
  }
  .magazine-item {
    transition: transform 0.15s ease, background 0.15s ease;
  }
  .magazine-item:hover {
    transform: translate(0, -3px);
    background: #a5a5a521;
  }
</style>
<?php
$categoryId = isset($_GET['c']) ? (int) $_GET['c'] : 0;
$catRow = null;
if ($categoryId > 0) {
    $qry = $conn->query('SELECT id, name, description FROM category_list WHERE id = ? AND status = 1 LIMIT 1', array($categoryId));
    if ($qry !== false && $qry->num_rows > 0) {
        $catRow = $qry->fetch_assoc();
    }
}

if ($catRow === null):
?>
  <div class="alert alert-warning mt-3">
    <i class="fas fa-exclamation-triangle mr-2"></i>Unknown or inactive category.
    <a href="<?php echo e(base_url); ?>" class="alert-link ml-2">Back to Home</a>
  </div>
<?php
    return;
endif;

$magazines = $conn->query(
    'SELECT m.*, u.username AS author_name '
    . 'FROM magazine_list m '
    . 'LEFT JOIN users u ON u.id = m.user_id '
    . 'WHERE m.status = 1 AND m.category_id = ? '
    . 'ORDER BY m.date_created DESC, m.id DESC',
    array((int) $catRow['id'])
);
?>
<h1><?php echo e(ucwords($catRow['name'])); ?></h1>
<?php if (!empty($catRow['description'])): ?>
  <p class="text-muted"><?php echo e($catRow['description']); ?></p>
<?php endif; ?>
<div class="card card-outline card-primary shadow">
  <div class="card-body">
    <div class="container-fluid">
      <div class="list-group">
        <?php if ($magazines !== false && $magazines->num_rows > 0): ?>
          <?php while ($row = $magazines->fetch_assoc()): ?>
            <?php
            $plainDesc = trim(strip_tags(html_entity_decode((string) $row['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $excerpt = strlen($plainDesc) > 500 ? substr($plainDesc, 0, 500) . '...' : $plainDesc;
            ?>
            <a href="<?php echo e(base_url . '?page=view_magazine&id=' . (int) $row['id']); ?>" class="list-group-item text-decoration-none text-dark magazine-item">
              <div class="w-100 d-flex flex-nowrap mx-0">
                <div class="col-auto">
                  <img src="<?php echo e(validate_image($row['banner_path'])); ?>" alt="<?php echo e($row['title']); ?>" class="float-left m-1 magazine-cover">
                </div>
                <div class="col-auto flex-grow-1">
                  <div class="col-12">
                    <h3 class="text-purple"><?php echo e($row['title']); ?></h3>
                    <hr class="border-primary mb-0">
                    <div class="w-100 d-flex flex-wrap justify-content-between align-items-top my-1">
                      <span class="text-muted">Created by: <?php echo e(!empty($row['author_name']) ? $row['author_name'] : 'N/A'); ?></span>
                      <span class="text-muted"><i class="fa fa-calendar-day"></i> <?php echo e(date('Y-m-d H:i', strtotime($row['date_created']))); ?></span>
                    </div>
                    <p class="mb-0"><?php echo e($excerpt); ?></p>
                  </div>
                </div>
              </div>
            </a>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="text-center py-4"><span class="text-muted">No Magazine Listed Yet.</span></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
