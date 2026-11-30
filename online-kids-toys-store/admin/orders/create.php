<?php
require_once __DIR__ . '/../includes/admin_auth.php';
$pdo = getDBConnection();
$allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
$customersQuery = $pdo->prepare("SELECT user_id, username, email FROM users WHERE role = 'customer' ORDER BY username");
$customersQuery->execute();
$customers = $customersQuery->fetchAll();
$errors = [];
$customerId = '';
$status = 'pending';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = $_POST['status'] ?? '';
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) $errors[] = 'Your session token is invalid. Refresh the page and try again.';
    if (!$customerId) $errors[] = 'Choose a customer for this order.';
    if (!in_array($status, $allowedStatuses, true)) $errors[] = 'Choose a valid order status.';
    if (!$errors) {
        $customerQuery = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND role = 'customer'");
        $customerQuery->execute([$customerId]);
        if (!$customerQuery->fetch()) $errors[] = 'The selected customer does not exist.';
    }
    if (!$errors) {
        try {
            $createQuery = $pdo->prepare('INSERT INTO orders (customer_id, status, total) VALUES (?, ?, 0.00)');
            $createQuery->execute([$customerId, $status]);
            $orderId = (int)$pdo->lastInsertId();
            adminFlash('Order created. Add its items to calculate the order total.');
            header('Location: ' . ADMIN_BASE . '/orders/detail.php?id=' . $orderId);
            exit;
        } catch (PDOException $exception) {
            $errors[] = 'The order could not be created. Please check the customer and try again.';
        }
    }
}
$pageTitle = 'Create order';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><h2>Create order</h2><p>Create an order for a customer, then add its items.</p></div></div>
<?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if (!$customers): ?>
  <div class="notice notice-error">There are no customer accounts available. Create a customer before adding an order.</div>
<?php else: ?>
  <section class="form-card">
    <form class="admin-form" method="post">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
      <div class="form-row full"><label for="customer_id">Customer</label><select class="field" id="customer_id" name="customer_id" required><option value="">Select a customer</option><?php foreach ($customers as $customer): ?><option value="<?php echo (int)$customer['user_id']; ?>" <?php echo (string)$customerId === (string)$customer['user_id'] ? 'selected' : ''; ?>><?php echo e($customer['username']); ?> &middot; <?php echo e($customer['email']); ?></option><?php endforeach; ?></select></div>
      <div class="form-row"><label for="status">Initial status</label><select class="field" id="status" name="status"><?php foreach ($allowedStatuses as $option): ?><option value="<?php echo e($option); ?>" <?php echo $status === $option ? 'selected' : ''; ?>><?php echo e(ucfirst($option)); ?></option><?php endforeach; ?></select></div>
      <div class="form-row full form-actions"><button class="btn" type="submit">Create order</button><a class="btn btn-secondary" href="<?php echo ADMIN_BASE; ?>/orders/index.php">Cancel</a></div>
    </form>
  </section>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
