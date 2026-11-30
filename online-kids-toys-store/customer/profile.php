<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
require_once __DIR__ . '/../app/models/User.php';
$u = (new User())->findById($_SESSION['user_id']);
include __DIR__ . '/../includes/header.php';
?>
<h2>My Profile</h2>
<p>Username: <?php echo e($u['username']); ?></p>
<p>Email: <?php echo e($u['email']); ?></p>
<p>Role: <?php echo e($u['role']); ?></p>
<p>Member since: <?php echo e($u['created_at']); ?></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
