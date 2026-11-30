<?php
$currentAdminPage = $_SERVER['PHP_SELF'] ?? '';
$navItems = [
    ['dashboard.php', 'Dashboard', 'grid'],
    ['users/index.php', 'Users', 'users'],
    ['toys/index.php', 'Toys', 'toy'],
    ['orders/index.php', 'Orders', 'orders'],
    ['order-items/index.php', 'Order items', 'items'],
];
?>
<div class="sidebar-backdrop" data-sidebar-close></div>
<aside class="admin-sidebar" id="adminSidebar">
  <a class="sidebar-brand" href="<?php echo ADMIN_BASE; ?>/dashboard.php">
    <span class="brand-mark">T</span>
    <span><strong>Online Kids Toys Store</strong><small>Store administration</small></span>
  </a>
  <div class="sidebar-caption">Workspace</div>
  <nav class="sidebar-nav" aria-label="Admin navigation">
    <?php foreach ($navItems as $item): ?>
      <?php $href = ADMIN_BASE . '/' . $item[0]; ?>
      <?php
        $section = strtok($item[0], '/');
        $isActive = $section === 'dashboard.php'
            ? basename($currentAdminPage) === 'dashboard.php'
            : strpos($currentAdminPage, '/admin/' . $section . '/') !== false;
      ?>
      <a href="<?php echo e($href); ?>" class="<?php echo $isActive ? 'active' : ''; ?>">
        <svg class="icon"><use href="#icon-<?php echo e($item[2]); ?>"></use></svg>
        <span><?php echo e($item[1]); ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-bottom">
    <div class="sidebar-user"><span class="user-avatar"><?php echo e(strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1))); ?></span><span><strong><?php echo e($_SESSION['username'] ?? 'Administrator'); ?></strong><small>Administrator</small></span></div>
    <a class="sidebar-logout" href="/online-kids-toys-store/auth/logout.php"><svg class="icon"><use href="#icon-exit"></use></svg> Sign out</a>
  </div>
</aside>
