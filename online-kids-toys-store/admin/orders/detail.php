<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../../app/models/Order.php';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$model = new Order();
$order = $id ? $model->find($id) : false;
if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}
$items = $model->items($id);
$pageTitle = 'Order #' . (int)$order['order_id'];
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
  <div><h2>Order #<?php echo (int)$order['order_id']; ?></h2><p>Order details and purchased items.</p></div>
  <a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/orders/index.php">&larr; Back to orders</a>
</div>
<div class="detail-grid">
  <div class="detail-card"><small>Customer</small><strong><?php echo e($order['username']); ?></strong><span class="table-secondary"><?php echo e($order['email']); ?></span></div>
  <div class="detail-card"><small>Order date</small><strong><?php echo e(date('M j, Y H:i', strtotime($order['order_date']))); ?></strong></div>
  <div class="detail-card"><small>Status</small><strong><span class="status-pill status-<?php echo e($order['status']); ?>"><?php echo e(ucfirst($order['status'])); ?></span></strong></div>
</div>
<section class="panel">
  <div class="panel-heading"><h2>Items in this order</h2><a href="<?php echo ADMIN_BASE; ?>/order-items/index.php?order_id=<?php echo (int)$order['order_id']; ?>">Manage order items &rarr;</a></div>
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>Toy</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th></tr></thead>
      <tbody>
      <?php if (!$items): ?>
        <tr><td class="empty-results" colspan="4">This order has no items.</td></tr>
      <?php else: foreach ($items as $item): ?>
        <tr><td class="table-primary"><?php echo e($item['name']); ?></td><td><?php echo (int)$item['quantity']; ?></td><td>$<?php echo number_format((float)$item['unit_price'], 2); ?></td><td>$<?php echo number_format((float)$item['unit_price'] * (int)$item['quantity'], 2); ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
      <tfoot><tr><td class="table-primary" colspan="3">Order total</td><td class="table-primary">$<?php echo number_format((float)$order['total'], 2); ?></td></tr></tfoot>
    </table>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
