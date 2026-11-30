<?php
require_once __DIR__ . '/../includes/admin_auth.php';
$pdo = getDBConnection();
$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$lowOnly = ($_GET['stock'] ?? '') === 'low';
$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(name LIKE ? OR category LIKE ? OR age_group LIKE ? OR CAST(toy_id AS CHAR) = ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $q);
}
if ($category !== '') {
    $conditions[] = 'category = ?';
    $params[] = $category;
}
if ($lowOnly) $conditions[] = 'stock < 10';
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$categoriesQuery = $pdo->prepare('SELECT DISTINCT category FROM toys ORDER BY category');
$categoriesQuery->execute();
$categories = $categoriesQuery->fetchAll(PDO::FETCH_COLUMN);
$countQuery = $pdo->prepare('SELECT COUNT(*) FROM toys' . $where);
$countQuery->execute($params);
$totalToys = (int)$countQuery->fetchColumn();
$pagination = adminPagination($_GET['page'] ?? 1, $totalToys);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        adminFlash('Your request could not be verified. Please try again.', 'error');
    } else {
        $id = filter_var($_POST['toy_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            adminFlash('Choose a valid toy to delete.', 'error');
        } else {
            try {
                $deleteQuery = $pdo->prepare('DELETE FROM toys WHERE toy_id = ?');
                $deleteQuery->execute([$id]);
                adminFlash($deleteQuery->rowCount() ? 'Toy deleted successfully.' : 'That toy no longer exists.', $deleteQuery->rowCount() ? 'success' : 'error');
            } catch (PDOException $exception) {
                adminFlash('This toy cannot be deleted because it is included in an order.', 'error');
            }
        }
    }
    header('Location: ' . ADMIN_BASE . '/toys/index.php');
    exit;
}

$listQuery = $pdo->prepare(
    'SELECT toy_id, name, category, age_group, price, stock FROM toys' . $where .
    ' ORDER BY toy_id DESC LIMIT ' . (int)$pagination['per_page'] . ' OFFSET ' . (int)$pagination['offset']
);
$listQuery->execute($params);
$toys = $listQuery->fetchAll();
$pageTitle = 'Toys';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
  <div><h2>Toys management</h2><p>Manage your catalog, pricing, and inventory.</p></div>
  <a class="btn" href="<?php echo ADMIN_BASE; ?>/toys/create.php">+ Add toy</a>
</div>
<div class="toolbar">
  <form class="filter-form" method="get">
    <input type="search" name="q" id="toySearch" value="<?php echo e($q); ?>" placeholder="Search name, category or ID" aria-label="Search toys">
    <select name="category" aria-label="Filter by category"><option value="">All categories</option><?php foreach ($categories as $option): ?><option value="<?php echo e($option); ?>" <?php echo $category === $option ? 'selected' : ''; ?>><?php echo e($option); ?></option><?php endforeach; ?></select>
    <label class="filter-check"><input type="checkbox" name="stock" value="low" <?php echo $lowOnly ? 'checked' : ''; ?>> Low stock (&lt; 10)</label>
    <button class="btn btn-secondary" type="submit">Filter</button>
    <?php if ($q !== '' || $category !== '' || $lowOnly): ?><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/toys/index.php">Clear</a><?php endif; ?>
  </form>
</div>
<section class="panel">
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>Toy</th><th>Category</th><th>Age group</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
      <tbody id="toyResults">
        <tr id="toyNoResults" style="<?php echo empty($toys) ? '' : 'display:none'; ?>"><td class="empty-results" colspan="6">No toys match your filters.</td></tr>
      <?php foreach ($toys as $toy): ?>
        <tr>
          <td class="table-primary">#<?php echo (int)$toy['toy_id']; ?> &middot; <?php echo e($toy['name']); ?></td>
          <td><?php echo e($toy['category']); ?></td>
          <td><?php echo e($toy['age_group']); ?></td>
          <td>$<?php echo number_format((float)$toy['price'], 2); ?></td>
          <td><?php if ((int)$toy['stock'] < 10): ?><span class="stock-badge"><?php echo (int)$toy['stock']; ?> left</span><?php else: ?><?php echo (int)$toy['stock']; ?><?php endif; ?></td>
          <td><div class="actions">
            <a href="<?php echo ADMIN_BASE; ?>/toys/edit.php?id=<?php echo (int)$toy['toy_id']; ?>">Edit</a>
            <form method="post" data-confirm="Delete this toy? Toys used in existing orders cannot be deleted.">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="toy_id" value="<?php echo (int)$toy['toy_id']; ?>">
              <button class="btn btn-danger btn-small" type="submit">Delete</button>
            </form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="pagination"><div class="pagination-links"><?php if ($pagination['page'] > 1): ?><a href="<?php echo e(adminPageUrl($pagination['page'] - 1)); ?>">Previous</a><?php endif; ?></div></div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
