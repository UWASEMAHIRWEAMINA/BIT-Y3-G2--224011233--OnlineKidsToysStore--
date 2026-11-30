<?php
require_once __DIR__ . '/includes/admin_auth.php';
$pdo = getDBConnection();
$statsQuery = $pdo->prepare(
    "SELECT
        (SELECT COUNT(*) FROM users) AS users_count,
        (SELECT COUNT(*) FROM toys) AS toys_count,
        (SELECT COUNT(*) FROM orders) AS orders_count,
        (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled') AS sales_total"
);
$statsQuery->execute();
$stats = $statsQuery->fetch();
$recentQuery = $pdo->prepare(
    'SELECT o.order_id, o.order_date, o.total, o.status, u.username, u.email
     FROM orders o JOIN users u ON u.user_id = o.customer_id
     ORDER BY o.order_date DESC, o.order_id DESC LIMIT 5'
);
$recentQuery->execute();
$recentOrders = $recentQuery->fetchAll();
$lowStockQuery = $pdo->prepare('SELECT toy_id, name, stock FROM toys WHERE stock < 10 ORDER BY stock ASC, name ASC LIMIT 8');
$lowStockQuery->execute();
$lowStockToys = $lowStockQuery->fetchAll();
$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
  <div><h2>Store overview</h2><p>Here is what is happening in your store today.</p></div>
</div>
<div class="stat-grid">
  <article class="stat-card"><span class="stat-icon teal"><svg class="icon"><use href="#icon-users"></use></svg></span><div><p class="stat-label">Total users</p><p class="stat-value"><?php echo number_format((int)$stats['users_count']); ?></p></div></article>
  <article class="stat-card"><span class="stat-icon blue"><svg class="icon"><use href="#icon-toy"></use></svg></span><div><p class="stat-label">Total toys</p><p class="stat-value"><?php echo number_format((int)$stats['toys_count']); ?></p></div></article>
  <article class="stat-card"><span class="stat-icon amber"><svg class="icon"><use href="#icon-orders"></use></svg></span><div><p class="stat-label">Total orders</p><p class="stat-value"><?php echo number_format((int)$stats['orders_count']); ?></p></div></article>
  <article class="stat-card"><span class="stat-icon purple"><svg class="icon"><use href="#icon-sales"></use></svg></span><div><p class="stat-label">Total sales</p><p class="stat-value">$<?php echo number_format((float)$stats['sales_total'], 2); ?></p></div></article>
</div>
<?php if ($lowStockToys): ?>
  <div class="alert-banner"><svg class="icon"><use href="#icon-alert"></use></svg><span><strong>Low-stock alert:</strong> <?php echo count($lowStockToys); ?> toy<?php echo count($lowStockToys) === 1 ? '' : 's'; ?> <?php echo count($lowStockToys) === 1 ? 'has' : 'have'; ?> fewer than 10 items in stock.</span><a href="<?php echo ADMIN_BASE; ?>/toys/index.php?stock=low">Review stock</a></div>
<?php endif; ?>
<div class="dashboard-grid">
  <section class="panel">
    <div class="panel-heading"><h2>Recent orders</h2><a href="<?php echo ADMIN_BASE; ?>/orders/index.php">View all orders &rarr;</a></div>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (!$recentOrders): ?>
          <tr><td colspan="5" class="empty-results">No orders to show yet.</td></tr>
        <?php else: foreach ($recentOrders as $order): ?>
          <tr>
            <td class="table-primary"><a href="<?php echo ADMIN_BASE; ?>/orders/detail.php?id=<?php echo (int)$order['order_id']; ?>">#<?php echo (int)$order['order_id']; ?></a></td>
            <td><span class="table-primary"><?php echo e($order['username']); ?></span><span class="table-secondary"><?php echo e($order['email']); ?></span></td>
            <td><?php echo e(date('M j, Y', strtotime($order['order_date']))); ?></td>
            <td>$<?php echo number_format((float)$order['total'], 2); ?></td>
            <td><span class="status-pill status-<?php echo e($order['status']); ?>"><?php echo e($order['status']); ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
  <section class="panel">
    <div class="panel-heading"><h2>Low stock</h2><a href="<?php echo ADMIN_BASE; ?>/toys/index.php?stock=low">Manage toys &rarr;</a></div>
    <div class="low-stock-list">
      <?php if (!$lowStockToys): ?>
        <p class="empty-state">Everything is stocked up. No low-stock toys.</p>
      <?php else: foreach ($lowStockToys as $toy): ?>
        <div class="low-stock-item"><span class="low-stock-name"><?php echo e($toy['name']); ?></span><span class="stock-badge"><?php echo (int)$toy['stock']; ?> left</span></div>
      <?php endforeach; endif; ?>
    </div>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
