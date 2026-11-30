<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/Order.php';
requireLogin();
$orders = (new Order())->byCustomer($_SESSION['user_id']);
include __DIR__ . '/../includes/header.php';
?>
<h2>My Orders</h2>
<table class="table">
<tr><th>Order ID</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr>
<?php foreach ($orders as $o): ?>
<tr>
<td><?php echo $o['order_id']; ?></td>
<td><?php echo e($o['order_date']); ?></td>
<td>$<?php echo number_format($o['total'],2); ?></td>
<td><?php echo e($o['status']); ?></td>
<td><a href="/online-kids-toys-store/customer/order_detail.php?id=<?php echo $o['order_id']; ?>">View</a></td>
</tr>
<?php endforeach; ?>
</table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
