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
  @media (max-width: 576px) {
    .magazine-item > .d-flex {
      flex-direction: column !important;
    }
    .magazine-item .col-auto {
      max-width: 100% !important;
    }
    .magazine-cover {
      width: 100%;
      height: 14em;
    }
  }
</style>
<?php
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
if ($q === '') {
    $sql = "SELECT m.*, c.name AS category_name, u.username AS author_name "
        . "FROM magazine_list m "
        . "LEFT JOIN category_list c ON c.id = m.category_id "
        . "LEFT JOIN users u ON u.id = m.user_id "
        . "WHERE m.status = 1 "
        . "ORDER BY m.date_created DESC, m.id DESC";
    $params = array();
} else {
    $like = '%' . $q . '%';
    $sql = "SELECT m.*, c.name AS category_name, u.username AS author_name "
        . "FROM magazine_list m "
        . "LEFT JOIN category_list c ON c.id = m.category_id "
        . "LEFT JOIN users u ON u.id = m.user_id "
        . "WHERE m.status = 1 AND ("
        . "  m.title LIKE ? OR m.description LIKE ? OR "
        . "  (c.status = 1 AND (c.name LIKE ? OR c.description LIKE ?)) OR "
        . "  (u.status = 1 AND ((COALESCE(u.firstname,'') || ' ' || COALESCE(u.middlename,'') || ' ' || COALESCE(u.lastname,'')) LIKE ? OR u.username LIKE ?))"
        . ") "
        . "ORDER BY m.date_created DESC, m.id DESC";
    $params = array($like, $like, $like, $like, $like, $like);
}
$magazines = $conn->query($sql, $params);
?>
<?php if ($q === ''): ?>
  <h1>Welcome to <?php echo e($_settings->info('name')); ?></h1>
<?php else: ?>
  <h1>Search Result for <b>"<?php echo e($q); ?>"</b></h1>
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
                      <span class="text-muted">Category: <?php echo e(ucwords((string) $row['category_name'])); ?></span>
                      <div>
                        <span class="text-muted mr-2">Created by: <?php echo e(!empty($row['author_name']) ? $row['author_name'] : 'N/A'); ?></span>
                        <span class="text-muted"><i class="fa fa-calendar-day"></i> <?php echo e(date('Y-m-d H:i', strtotime($row['date_created']))); ?></span>
                      </div>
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
