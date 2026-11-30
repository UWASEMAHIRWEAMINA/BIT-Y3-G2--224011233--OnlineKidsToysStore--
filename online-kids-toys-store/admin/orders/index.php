<?php
require_once __DIR__ . '/../includes/admin_auth.php';
$pdo = getDBConnection();
$allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(CAST(o.order_id AS CHAR) = ? OR u.username LIKE ? OR u.email LIKE ?)';
    $params[] = $q;
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($status, $allowedStatuses, true)) {
    $conditions[] = 'o.status = ?';
    $params[] = $status;
} else {
    $status = '';
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$countQuery = $pdo->prepare('SELECT COUNT(*) FROM orders o JOIN users u ON u.user_id = o.customer_id' . $where);
$countQuery->execute($params);
$totalOrders = (int)$countQuery->fetchColumn();
$pagination = adminPagination($_GET['page'] ?? 1, $totalOrders);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        adminFlash('Your request could not be verified. Please try again.', 'error');
    } elseif ($action === 'update_status') {
        $id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $newStatus = $_POST['status'] ?? '';
        if (!$id || !in_array($newStatus, $allowedStatuses, true)) {
            adminFlash('Choose a valid order and status.', 'error');
        } else {
            $existsQuery = $pdo->prepare('SELECT order_id FROM orders WHERE order_id = ?');
            $existsQuery->execute([$id]);
            if (!$existsQuery->fetch()) {
                adminFlash('That order no longer exists.', 'error');
            } else {
                $updateQuery = $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?');
                $updateQuery->execute([$newStatus, $id]);
                adminFlash('Order status updated to ' . ucfirst($newStatus) . '.');
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            adminFlash('Choose a valid order to delete.', 'error');
        } else {
            $deleteQuery = $pdo->prepare('DELETE FROM orders WHERE order_id = ?');
            $deleteQuery->execute([$id]);
            adminFlash($deleteQuery->rowCount() ? 'Order and its items deleted.' : 'That order no longer exists.', $deleteQuery->rowCount() ? 'success' : 'error');
        }
    } else {
        adminFlash('Unknown order action.', 'error');
    }
    header('Location: ' . ADMIN_BASE . '/orders/index.php');
    exit;
}

$listQuery = $pdo->prepare(
    'SELECT o.order_id, o.order_date, o.total, o.status, u.username, u.email
     FROM orders o JOIN users u ON u.user_id = o.customer_id' . $where .
    ' ORDER BY o.order_date DESC, o.order_id DESC LIMIT ' . (int)$pagination['per_page'] . ' OFFSET ' . (int)$pagination['offset']
);
$listQuery->execute($params);
$orders = $listQuery->fetchAll();
$pageTitle = 'Orders';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h2>Orders management</h2><p>Review purchases and keep customers up to date.</p></div><a class="btn" href="<?php echo ADMIN_BASE; ?>/orders/create.php">+ Create order</a></div>
<div class="toolbar">
  <form class="filter-form" method="get">
    <input type="search" name="q" id="orderSearch" value="<?php echo e($q); ?>" placeholder="Search order ID, customer or email" aria-label="Search orders">
    <select name="status" aria-label="Filter by status"><option value="">All statuses</option><?php foreach ($allowedStatuses as $option): ?><option value="<?php echo e($option); ?>" <?php echo $status === $option ? 'selected' : ''; ?>><?php echo e(ucfirst($option)); ?></option><?php endforeach; ?></select>
    <button class="btn btn-secondary" type="submit">Filter</button>
    <?php if ($q !== '' || $status !== ''): ?><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/orders/index.php">Clear</a><?php endif; ?>
  </form>
</div>
<section class="panel">
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="orderResults">
        <tr id="orderNoResults" style="<?php echo empty($orders) ? '' : 'display:none'; ?>"><td class="empty-results" colspan="6">No orders match your filters.</td></tr>
      <?php foreach ($orders as $order): ?>
        <tr>
          <td class="table-primary">#<?php echo (int)$order['order_id']; ?></td>
          <td><span class="table-primary"><?php echo e($order['username']); ?></span><span class="table-secondary"><?php echo e($order['email']); ?></span></td>
          <td><?php echo e(date('M j, Y H:i', strtotime($order['order_date']))); ?></td>
          <td>$<?php echo number_format((float)$order['total'], 2); ?></td>
          <td><form class="inline-form" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>">
            <select name="status" aria-label="Status for order <?php echo (int)$order['order_id']; ?>"><?php foreach ($allowedStatuses as $option): ?><option value="<?php echo e($option); ?>" <?php echo $order['status'] === $option ? 'selected' : ''; ?>><?php echo e(ucfirst($option)); ?></option><?php endforeach; ?></select>
            <button class="btn btn-secondary btn-small" type="submit">Save</button>
          </form></td>
          <td><div class="actions"><a href="<?php echo ADMIN_BASE; ?>/orders/detail.php?id=<?php echo (int)$order['order_id']; ?>">View</a>
            <form method="post" data-confirm="Delete this order and all of its items?">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>">
              <button class="btn btn-danger btn-small" type="submit">Delete</button>
            </form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="pagination"><div class="pagination-links"><?php if ($pagination['page'] > 1): ?><a href="<?php echo e(adminPageUrl($pagination['page'] - 1)); ?>">Previous</a><?php endif; ?><?php if ($pagination['page'] < $pagination['pages']): ?><a href="<?php echo e(adminPageUrl($pagination['page'] + 1)); ?>">Next</a><?php endif; ?></div></div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
