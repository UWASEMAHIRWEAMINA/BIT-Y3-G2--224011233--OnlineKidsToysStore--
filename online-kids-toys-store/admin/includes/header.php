<?php
require_once __DIR__ . '/admin_auth.php';
$pageTitle = $pageTitle ?? 'Dashboard';
$adminFlash = adminConsumeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?php echo e(csrfToken()); ?>">
  <title><?php echo e($pageTitle); ?> | Online Kids Toys Store Admin</title>
  <link rel="stylesheet" href="/online-kids-toys-store/public/css/admin.css">
</head>
<body class="admin-body">
<svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <symbol id="icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
  <symbol id="icon-home" viewBox="0 0 24 24"><path d="M3 11 12 3l9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/></symbol>
  <symbol id="icon-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
  <symbol id="icon-toy" viewBox="0 0 24 24"><path d="m12 3 2.2 4.5 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5L4.8 8.2l5-.7L12 3Z"/><path d="M5 19h14"/></symbol>
  <symbol id="icon-orders" viewBox="0 0 24 24"><path d="M6 3h12l3 5v13H3V8l3-5Z"/><path d="M3 8h18M8 12h8M8 16h5"/></symbol>
  <symbol id="icon-sales" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 14 4-4 4 3 6-7"/></symbol>
  <symbol id="icon-items" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></symbol>
  <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></symbol>
  <symbol id="icon-alert" viewBox="0 0 24 24"><path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/></symbol>
  <symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-7-7 7 7-7 7"/></symbol>
  <symbol id="icon-exit" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></symbol>
</svg>
<div class="admin-shell">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-topbar">
      <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="adminSidebar">
        <svg class="icon"><use href="#icon-menu"></use></svg>
      </button>
      <div>
        <p class="topbar-eyebrow">Online Kids Toys Store administration</p>
        <h1><?php echo e($pageTitle); ?></h1>
      </div>
      <nav class="topbar-nav" aria-label="Top bar navigation">
        <a class="topbar-nav-link" href="/online-kids-toys-store/public/index.php">
          <svg class="icon"><use href="#icon-home"></use></svg><span>Home</span>
        </a>
        <a class="topbar-nav-link<?php echo basename($_SERVER['PHP_SELF'] ?? '') === 'dashboard.php' ? ' active' : ''; ?>" href="<?php echo ADMIN_BASE; ?>/dashboard.php">
          <svg class="icon"><use href="#icon-grid"></use></svg><span>My Dashboard</span>
        </a>
        <a class="topbar-nav-link topbar-nav-logout" href="/online-kids-toys-store/auth/logout.php">
          <svg class="icon"><use href="#icon-exit"></use></svg><span>Logout</span>
        </a>
      </nav>
    </header>
    <section class="admin-content">
      <?php if ($adminFlash): ?>
        <div class="notice notice-<?php echo e($adminFlash['type']); ?>" role="status"><?php echo e($adminFlash['message']); ?></div>
      <?php endif; ?>
