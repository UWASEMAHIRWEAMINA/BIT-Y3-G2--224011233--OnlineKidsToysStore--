<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
$pdo = getDBConnection();
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
$orderFilter = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(CAST(oi.item_id AS CHAR) = ? OR CAST(o.order_id AS CHAR) = ? OR t.name LIKE ? OR u.username LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $q, $q, $like, $like);
}
if ($orderFilter) {
    $conditions[] = 'oi.order_id = ?';
    $params[] = $orderFilter;
}

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare("SELECT oi.item_id, oi.order_id, oi.toy_id, oi.quantity, oi.unit_price, o.status, o.order_date, t.name AS toy_name, u.username FROM order_items oi JOIN orders o ON o.order_id = oi.order_id JOIN toys t ON t.toy_id = oi.toy_id JOIN users u ON u.user_id = o.customer_id{$where} ORDER BY oi.item_id DESC LIMIT 50");
$stmt->execute($params);
$items = $stmt->fetchAll();

echo json_encode(['success' => true, 'data' => $items]);
