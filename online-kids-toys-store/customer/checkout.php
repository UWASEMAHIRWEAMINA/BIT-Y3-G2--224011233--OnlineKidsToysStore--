<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/Order.php';
require_once __DIR__ . '/../app/models/Toy.php';
requireLogin();
if (session_status()===PHP_SESSION_NONE) session_start();
$cart = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $c) $total += $c['price']*$c['qty'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { die('CSRF'); }
    // validate stock
    $toyModel = new Toy();
    foreach ($cart as $c) {
        $t = $toyModel->find($c['toy_id']);
        if (!$t || $t['stock'] < $c['qty']) { die('Insufficient stock for ' . e($c['name'])); }
    }
    $orderId = (new Order())->create($_SESSION['user_id'], $cart, $total);
    if ($orderId) {
        unset($_SESSION['cart']);
        redirect('/online-kids-toys-store/customer/order_confirmation.php?id=' . $orderId);
    } else {
        die('Order failed.');
    }
}
include __DIR__ . '/../includes/header.php';
?>
<h2>Checkout</h2>
<p>Total: $<?php echo number_format($total,2); ?></p>
<form method="post">
  <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
  <button type="submit">Place Order</button>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
