<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
$pdo = getDBConnection();
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(username LIKE ? OR email LIKE ? OR CAST(user_id AS CHAR) = ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = $q;
}
if (in_array($role, ['admin', 'customer'], true)) {
    $conditions[] = 'role = ?';
    $params[] = $role;
}

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare("SELECT user_id, username, email, role, created_at FROM users{$where} ORDER BY user_id DESC LIMIT 50");
$stmt->execute($params);
$users = $stmt->fetchAll();

echo json_encode(['success' => true, 'data' => $users]);
