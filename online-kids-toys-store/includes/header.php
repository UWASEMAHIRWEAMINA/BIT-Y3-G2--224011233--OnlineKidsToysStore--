<?php require_once __DIR__ . '/functions.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Online Kids Toys Store</title>
<link rel="stylesheet" href="/online-kids-toys-store/public/css/style.css">
</head>
<body>
<header class="navbar">
  <div class="nav-container">
    <a href="/online-kids-toys-store/public/index.php" class="logo">Online <span>Kids Toys</span> Store</a>
    <nav>
      <a href="/online-kids-toys-store/public/index.php">Home</a>
      <a href="/online-kids-toys-store/public/catalog.php">Shop</a>
      <a href="/online-kids-toys-store/customer/cart.php">Cart (<?php echo isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0; ?>)</a>
      <?php if (isLoggedIn()): ?>
        <?php if (isAdmin()): ?>
          <a href="/online-kids-toys-store/admin/dashboard.php">Admin</a>
        <?php endif; ?>
        <a href="/online-kids-toys-store/customer/orders.php">My Orders</a>
        <a href="/online-kids-toys-store/auth/logout.php">Logout</a>
      <?php else: ?>
        <a href="/online-kids-toys-store/auth/login.php">Login</a>
        <a href="/online-kids-toys-store/auth/register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
