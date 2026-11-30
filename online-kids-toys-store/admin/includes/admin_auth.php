<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();

if (!defined('ADMIN_BASE')) {
    define('ADMIN_BASE', '/online-kids-toys-store/admin');
}

function adminFlash($message, $type = 'success') {
    $_SESSION['admin_flash'] = ['message' => $message, 'type' => $type];
}

function adminConsumeFlash() {
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $flash;
}

function adminPagination($page, $total, $perPage = 10) {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min((int)$page, $pages));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per_page' => $perPage];
}

function adminPageUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}
