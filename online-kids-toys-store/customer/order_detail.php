<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/Order.php';
requireLogin();
$id = (int)($_GET['id'] ?? 0);
$order = (new Order())->find($id);
if (!$order || $order['customer_id'] != $_SESSION['user_id']) { die('Not found'); }
$items = (new Order())->items($id);
include __DIR__ . '/../includes/header.php';
?>
<h2>Order #<?php echo $order['order_id']; ?></h2>
<p>Status: <?php echo e($order['status']); ?> | Date: <?php echo e($order['order_date']); ?></p>
<table class="table">
<tr><th>Toy</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr>
<?php foreach ($items as $it): ?>
<tr><td><?php echo e($it['name']); ?></td><td><?php echo $it['quantity']; ?></td><td>$<?php echo number_format($it['unit_price'],2); ?></td><td>$<?php echo number_format($it['unit_price']*$it['quantity'],2); ?></td></tr>
<?php endforeach; ?>
</table>
<p><strong>Total: $<?php echo number_format($order['total'],2); ?></strong></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
