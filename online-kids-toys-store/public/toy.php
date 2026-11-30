<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/Toy.php';
$id = (int)($_GET['id'] ?? 0);
$toy = (new Toy())->find($id);
requireLogin();
if (!$toy) { http_response_code(404); die('Toy not found'); }
include __DIR__ . '/../includes/header.php';
?>
<div class="detail">
  <div>
    <h2><?php echo e($toy['name']); ?></h2>
    <p>Category: <?php echo e($toy['category']); ?></p>
    <p>Age Group: <?php echo e($toy['age_group']); ?></p>
    <p class="price">$<?php echo number_format($toy['price'],2); ?></p>
    <p>Stock: <?php echo (int)$toy['stock']; ?></p>
    <form action="/online-kids-toys-store/customer/cart.php" method="post">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="toy_id" value="<?php echo $toy['toy_id']; ?>">
      <input type="number" name="qty" value="1" min="1" max="<?php echo (int)$toy['stock']; ?>">
      <button type="submit">Add to Cart</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
