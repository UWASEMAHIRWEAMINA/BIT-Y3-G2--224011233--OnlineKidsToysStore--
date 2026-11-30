<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/Toy.php';
if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $tid = (int)$_POST['toy_id'];
        $qty = max(1,(int)$_POST['qty']);
        $toy = (new Toy())->find($tid);
        if ($toy) {
            $found = false;
            foreach ($_SESSION['cart'] as &$c) {
                if ($c['toy_id'] == $tid) { $c['qty'] += $qty; $found = true; break; }
            }
            if (!$found) $_SESSION['cart'][] = ['toy_id'=>$tid,'name'=>$toy['name'],'price'=>(float)$toy['price'],'qty'=>$qty];
        }
    } elseif ($action === 'update') {
        foreach ($_POST['qty'] as $i => $q) {
            if (isset($_SESSION['cart'][$i])) $_SESSION['cart'][$i]['qty'] = max(1,(int)$q);
        }
    } elseif ($action === 'remove') {
        $i = (int)$_POST['index'];
        unset($_SESSION['cart'][$i]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    redirect('/online-kids-toys-store/customer/cart.php');
}

include __DIR__ . '/../includes/header.php';
$total = 0;
?>
<h2>Shopping Cart</h2>
<?php if (empty($_SESSION['cart'])): ?>
<p>Your cart is empty.</p>
<?php else: ?>
<form method="post">
<input type="hidden" name="action" value="update">
<table class="table">
<tr><th>Toy</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th></tr>
<?php foreach ($_SESSION['cart'] as $i => $c): $sub = $c['price']*$c['qty']; $total += $sub; ?>
<tr>
  <td><?php echo e($c['name']); ?></td>
  <td>$<?php echo number_format($c['price'],2); ?></td>
  <td><input type="number" name="qty[<?php echo $i; ?>]" value="<?php echo $c['qty']; ?>" min="1"></td>
  <td>$<?php echo number_format($sub,2); ?></td>
  <td>
    <form method="post" style="display:inline"><input type="hidden" name="action" value="remove"><input type="hidden" name="index" value="<?php echo $i; ?>"><button type="submit">Remove</button></form>
  </td>
</tr>
<?php endforeach; ?>
</table>
<p><strong>Total: $<?php echo number_format($total,2); ?></strong></p>
<button type="submit">Update Quantities</button>
</form>
<a class="btn" href="/online-kids-toys-store/customer/checkout.php">Checkout</a>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
