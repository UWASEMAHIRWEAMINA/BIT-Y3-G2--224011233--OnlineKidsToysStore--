<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
$pdo = getDBConnection();
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$lowOnly = ($_GET['stock'] ?? '') === 'low';

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(name LIKE ? OR category LIKE ? OR age_group LIKE ? OR CAST(toy_id AS CHAR) = ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $q);
}
if ($category !== '') {
    $conditions[] = 'category = ?';
    $params[] = $category;
}
if ($lowOnly) $conditions[] = 'stock < 10';

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare("SELECT toy_id, name, category, age_group, price, stock FROM toys{$where} ORDER BY toy_id DESC LIMIT 50");
$stmt->execute($params);
$toys = $stmt->fetchAll();

echo json_encode(['success' => true, 'data' => $toys]);
