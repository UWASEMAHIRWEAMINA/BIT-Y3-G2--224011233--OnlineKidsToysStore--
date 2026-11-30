<?php
require_once __DIR__ . '/../includes/admin_auth.php';
$pdo = getDBConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        adminFlash('Your request could not be verified. Please try again.', 'error');
    } elseif (in_array($action, ['create', 'update'], true)) {
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $toyId = filter_var($_POST['toy_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        $unitPriceRaw = trim($_POST['unit_price'] ?? '');
        if ($action === 'update' && !$itemId) $errors[] = 'Choose a valid order item to update.';
        if (!$orderId || !$toyId) $errors[] = 'Choose a valid order and toy.';
        if ($quantity === false) $errors[] = 'Quantity must be a positive whole number.';
        if (!is_numeric($unitPriceRaw) || (float)$unitPriceRaw < 0 || (float)$unitPriceRaw > 99999999.99) $errors[] = 'Enter a valid unit price.';
        if (!$errors) {
            $orderQuery = $pdo->prepare('SELECT order_id FROM orders WHERE order_id = ?');
            $orderQuery->execute([$orderId]);
            $toyQuery = $pdo->prepare('SELECT toy_id FROM toys WHERE toy_id = ?');
            $toyQuery->execute([$toyId]);
            if (!$orderQuery->fetch()) $errors[] = 'The selected order does not exist.';
            if (!$toyQuery->fetch()) $errors[] = 'The selected toy does not exist.';
            if ($action === 'update') {
                $currentItemQuery = $pdo->prepare('SELECT item_id, order_id FROM order_items WHERE item_id = ?');
                $currentItemQuery->execute([$itemId]);
                $currentItem = $currentItemQuery->fetch();
                if (!$currentItem) $errors[] = 'The order item no longer exists.';
            }
        }
        if (!$errors) {
            try {
                $pdo->beginTransaction();
                if ($action === 'create') {
                    $saveQuery = $pdo->prepare('INSERT INTO order_items (order_id, toy_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
                    $saveQuery->execute([$orderId, $toyId, $quantity, round((float)$unitPriceRaw, 2)]);
                    $affectedOrders = [$orderId];
                } else {
                    $saveQuery = $pdo->prepare('UPDATE order_items SET order_id = ?, toy_id = ?, quantity = ?, unit_price = ? WHERE item_id = ?');
                    $saveQuery->execute([$orderId, $toyId, $quantity, round((float)$unitPriceRaw, 2), $itemId]);
                    $affectedOrders = [$orderId, (int)$currentItem['order_id']];
                }
                foreach (array_unique($affectedOrders) as $affectedOrderId) {
                    $totalQuery = $pdo->prepare('SELECT COALESCE(SUM(quantity * unit_price), 0) FROM order_items WHERE order_id = ?');
                    $totalQuery->execute([$affectedOrderId]);
                    $updateTotalQuery = $pdo->prepare('UPDATE orders SET total = ? WHERE order_id = ?');
                    $updateTotalQuery->execute([$totalQuery->fetchColumn(), $affectedOrderId]);
                }
                $pdo->commit();
                adminFlash($action === 'create' ? 'Order item created and order total recalculated.' : 'Order item updated and order total recalculated.');
                header('Location: ' . ADMIN_BASE . '/order-items/index.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'The order item could not be saved. Check the selected order, toy, quantity, and price.';
            }
        }
    } elseif ($action === 'delete') {
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$itemId) {
            adminFlash('Choose a valid order item to delete.', 'error');
        } else {
            try {
                $pdo->beginTransaction();
                $oldOrderQuery = $pdo->prepare('SELECT order_id FROM order_items WHERE item_id = ? FOR UPDATE');
                $oldOrderQuery->execute([$itemId]);
                $oldOrderId = $oldOrderQuery->fetchColumn();
                if ($oldOrderId === false) {
                    $pdo->rollBack();
                    adminFlash('That order item no longer exists.', 'error');
                } else {
                    $deleteQuery = $pdo->prepare('DELETE FROM order_items WHERE item_id = ?');
                    $deleteQuery->execute([$itemId]);
                    $totalQuery = $pdo->prepare('SELECT COALESCE(SUM(quantity * unit_price), 0) FROM order_items WHERE order_id = ?');
                    $totalQuery->execute([$oldOrderId]);
                    $updateTotalQuery = $pdo->prepare('UPDATE orders SET total = ? WHERE order_id = ?');
                    $updateTotalQuery->execute([$totalQuery->fetchColumn(), $oldOrderId]);
                    $pdo->commit();
                    adminFlash('Order item deleted and order total recalculated.');
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                adminFlash('The order item could not be deleted. Please try again.', 'error');
            }
        }
        header('Location: ' . ADMIN_BASE . '/order-items/index.php');
        exit;
    } else {
        $errors[] = 'Unknown order-item action.';
    }
}

$editingItem = null;
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($editId) {
    $editQuery = $pdo->prepare('SELECT item_id, order_id, toy_id, quantity, unit_price FROM order_items WHERE item_id = ?');
    $editQuery->execute([$editId]);
    $editingItem = $editQuery->fetch();
}
$ordersQuery = $pdo->prepare('SELECT o.order_id, o.order_date, u.username FROM orders o JOIN users u ON u.user_id = o.customer_id ORDER BY o.order_id DESC');
$ordersQuery->execute();
$availableOrders = $ordersQuery->fetchAll();
$toysQuery = $pdo->prepare('SELECT toy_id, name FROM toys ORDER BY name');
$toysQuery->execute();
$availableToys = $toysQuery->fetchAll();

$q = trim($_GET['q'] ?? '');
$orderFilter = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(CAST(oi.item_id AS CHAR) = ? OR CAST(o.order_id AS CHAR) = ? OR t.name LIKE ? OR u.username LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $q, $q, $like, $like);
}
if ($orderFilter) {
    $conditions[] = 'oi.order_id = ?';
    $params[] = $orderFilter;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$countQuery = $pdo->prepare('SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.order_id = oi.order_id JOIN toys t ON t.toy_id = oi.toy_id JOIN users u ON u.user_id = o.customer_id' . $where);
$countQuery->execute($params);
$totalItems = (int)$countQuery->fetchColumn();
$pagination = adminPagination($_GET['page'] ?? 1, $totalItems);
$listQuery = $pdo->prepare(
    'SELECT oi.item_id, oi.order_id, oi.toy_id, oi.quantity, oi.unit_price, o.status, o.order_date, t.name AS toy_name, u.username
     FROM order_items oi JOIN orders o ON o.order_id = oi.order_id JOIN toys t ON t.toy_id = oi.toy_id JOIN users u ON u.user_id = o.customer_id' . $where .
    ' ORDER BY oi.item_id DESC LIMIT ' . (int)$pagination['per_page'] . ' OFFSET ' . (int)$pagination['offset']
);
$listQuery->execute($params);
$items = $listQuery->fetchAll();
$formItem = $editingItem ?: ['item_id' => '', 'order_id' => $orderFilter ?: '', 'toy_id' => '', 'quantity' => 1, 'unit_price' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['create', 'update'], true)) {
    $formItem = [
        'item_id' => $_POST['item_id'] ?? '',
        'order_id' => $_POST['order_id'] ?? '',
        'toy_id' => $_POST['toy_id'] ?? '',
        'quantity' => $_POST['quantity'] ?? '',
        'unit_price' => $_POST['unit_price'] ?? '',
    ];
}
$pageTitle = 'Order items';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h2>Order items management</h2><p>Add or correct line items. The parent order total is recalculated when items change.</p></div></div>
<?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="form-card item-form-card">
  <h2><?php echo $editingItem ? 'Edit item #' . (int)$editingItem['item_id'] : 'Add an order item'; ?></h2>
  <form class="admin-form" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
    <input type="hidden" name="action" value="<?php echo $editingItem ? 'update' : 'create'; ?>">
    <?php if ($editingItem): ?><input type="hidden" name="item_id" value="<?php echo (int)$editingItem['item_id']; ?>"><?php endif; ?>
    <div class="form-row"><label for="order_id">Order</label><select class="field" id="order_id" name="order_id" required><option value="">Select an order</option><?php foreach ($availableOrders as $option): ?><option value="<?php echo (int)$option['order_id']; ?>" <?php echo (string)$formItem['order_id'] === (string)$option['order_id'] ? 'selected' : ''; ?>>#<?php echo (int)$option['order_id']; ?> &middot; <?php echo e($option['username']); ?> &middot; <?php echo e(date('M j, Y', strtotime($option['order_date']))); ?></option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="toy_id">Toy</label><select class="field" id="toy_id" name="toy_id" required><option value="">Select a toy</option><?php foreach ($availableToys as $option): ?><option value="<?php echo (int)$option['toy_id']; ?>" <?php echo (string)$formItem['toy_id'] === (string)$option['toy_id'] ? 'selected' : ''; ?>><?php echo e($option['name']); ?> (#<?php echo (int)$option['toy_id']; ?>)</option><?php endforeach; ?></select></div>
    <div class="form-row"><label for="quantity">Quantity</label><input class="field" id="quantity" name="quantity" type="number" min="1" step="1" value="<?php echo e($formItem['quantity']); ?>" required></div>
    <div class="form-row"><label for="unit_price">Unit price (USD)</label><input class="field" id="unit_price" name="unit_price" type="number" min="0" max="99999999.99" step="0.01" value="<?php echo e($formItem['unit_price']); ?>" required></div>
    <div class="form-row full form-actions"><button class="btn" type="submit"><?php echo $editingItem ? 'Save item' : 'Add item'; ?></button><?php if ($editingItem): ?><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/order-items/index.php">Cancel edit</a><?php endif; ?></div>
  </form>
</section>
<div class="toolbar item-toolbar">
  <form class="filter-form" method="get">
    <input type="search" name="q" id="itemSearch" value="<?php echo e($q); ?>" placeholder="Search item, order, toy or customer" aria-label="Search order items">
    <?php if ($orderFilter): ?><input type="hidden" name="order_id" value="<?php echo (int)$orderFilter; ?>"><?php endif; ?>
    <button class="btn btn-secondary" type="submit">Search</button>
    <?php if ($q !== '' || $orderFilter): ?><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/order-items/index.php">Clear</a><?php endif; ?>
  </form>
</div>
<section class="panel">
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>Item</th><th>Order</th><th>Toy</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th><th>Actions</th></tr></thead>
      <tbody id="itemResults">
        <tr id="itemNoResults" style="<?php echo empty($items) ? '' : 'display:none'; ?>"><td class="empty-results" colspan="7">No order items match your search.</td></tr>
      <?php foreach ($items as $item): ?>
        <tr>
          <td class="table-primary">#<?php echo (int)$item['item_id']; ?></td>
          <td><a href="<?php echo ADMIN_BASE; ?>/orders/detail.php?id=<?php echo (int)$item['order_id']; ?>">#<?php echo (int)$item['order_id']; ?></a><span class="table-secondary"><?php echo e($item['username']); ?> &middot; <?php echo e($item['status']); ?></span></td>
          <td><?php echo e($item['toy_name']); ?></td>
          <td><?php echo (int)$item['quantity']; ?></td>
          <td>$<?php echo number_format((float)$item['unit_price'], 2); ?></td>
          <td>$<?php echo number_format((float)$item['unit_price'] * (int)$item['quantity'], 2); ?></td>
          <td><div class="actions"><a href="<?php echo ADMIN_BASE; ?>/order-items/index.php?edit=<?php echo (int)$item['item_id']; ?>">Edit</a>
            <form method="post" data-confirm="Delete this order item? The order total will be recalculated.">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="item_id" value="<?php echo (int)$item['item_id']; ?>">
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
