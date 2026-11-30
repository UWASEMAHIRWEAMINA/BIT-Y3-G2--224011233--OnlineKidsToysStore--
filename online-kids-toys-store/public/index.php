<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/Toy.php';
$toyModel = new Toy();
$toys = $toyModel->all();
include __DIR__ . '/../includes/header.php';
?>
<section class="hero">
  <h1>Welcome to Online Kids Toys Store!</h1>
  <p>Discover amazing toys for kids of all ages.</p>
  <a class="btn" href="/online-kids-toys-store/public/catalog.php">Shop Now</a>
</section>
<h2>Featured Toys</h2>
<div class="grid">
<?php foreach (array_slice($toys,0,6) as $t): ?>
  <div class="card">
    <h3><?php echo e($t['name']); ?></h3>
    <p><?php echo e($t['category']); ?> | Age <?php echo e($t['age_group']); ?></p>
    <p class="price">$<?php echo number_format($t['price'],2); ?></p>
    <a class="btn" href="/online-kids-toys-store/public/toy.php?id=<?php echo $t['toy_id']; ?>">View</a>
  </div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
