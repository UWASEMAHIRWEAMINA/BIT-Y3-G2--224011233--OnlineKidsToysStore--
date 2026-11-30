<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
$pdo = getDBConnection();
header('Content-Type: application/json');

$allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(CAST(o.order_id AS CHAR) = ? OR u.username LIKE ? OR u.email LIKE ?)';
    $params[] = $q;
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($status, $allowedStatuses, true)) {
    $conditions[] = 'o.status = ?';
    $params[] = $status;
}

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare("SELECT o.order_id, o.order_date, o.total, o.status, u.username, u.email FROM orders o JOIN users u ON u.user_id = o.customer_id{$where} ORDER BY o.order_date DESC, o.order_id DESC LIMIT 50");
$stmt->execute($params);
$orders = $stmt->fetchAll();

echo json_encode(['success' => true, 'data' => $orders]);
