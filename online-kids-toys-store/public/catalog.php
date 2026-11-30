<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/models/Toy.php';
$toyModel = new Toy();
requireLogin();
$category = $_GET['category'] ?? '';
$age = $_GET['age'] ?? '';
$q = $_GET['q'] ?? '';
if ($q) $toys = $toyModel->search($q);
else $toys = $toyModel->filter($category, $age);
$cats = $toyModel->categories();
$ages = $toyModel->ageGroups();
include __DIR__ . '/../includes/header.php';
?>
<h2>Toys Catalog</h2>
<form method="get" class="filters">
  <input type="text" name="q" id="liveSearch" placeholder="Search toys..." value="<?php echo e($q); ?>">
  <select name="category"><option value="">All Categories</option>
    <?php foreach ($cats as $c): ?><option value="<?php echo e($c); ?>" <?php if($c===$category) echo 'selected'; ?>><?php echo e($c); ?></option><?php endforeach; ?>
  </select>
  <select name="age"><option value="">All Ages</option>
    <?php foreach ($ages as $a): ?><option value="<?php echo e($a); ?>" <?php if($a===$age) echo 'selected'; ?>><?php echo e($a); ?></option><?php endforeach; ?>
  </select>
  <button type="submit">Filter</button>
</form>
<p id="noResultsMsg" style="display:none; text-align:center; color:#e74c3c; font-weight:600; margin:1.5rem 0;">No toys found.</p>
<div class="grid" id="productGrid">
<?php foreach ($toys as $t): ?>
  <div class="card">
    <h3><?php echo e($t['name']); ?></h3>
    <p><?php echo e($t['category']); ?> | Age <?php echo e($t['age_group']); ?></p>
    <p class="price">$<?php echo number_format($t['price'],2); ?></p>
    <p>Stock: <?php echo (int)$t['stock']; ?></p>
    <a class="btn" href="/online-kids-toys-store/public/toy.php?id=<?php echo $t['toy_id']; ?>">View</a>
  </div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
