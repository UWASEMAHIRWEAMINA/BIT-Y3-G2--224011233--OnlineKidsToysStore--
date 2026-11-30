<?php
require_once __DIR__ . '/../../includes/functions.php';

class Toy {
    private $pdo;
    public function __construct() { $this->pdo = getDBConnection(); }

    public function all() {
        $stmt = $this->pdo->query("SELECT * FROM toys ORDER BY toy_id DESC");
        return $stmt->fetchAll();
    }
    public function find($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM toys WHERE toy_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function search($q) {
        $stmt = $this->pdo->prepare("SELECT * FROM toys WHERE name LIKE ? OR category LIKE ? OR age_group LIKE ?");
        $like = "%$q%";
        $stmt->execute([$like, $like, $like]);
        return $stmt->fetchAll();
    }
    public function filter($category = '', $age = '') {
        $sql = "SELECT * FROM toys WHERE 1=1";
        $params = [];
        if ($category) { $sql .= " AND category = ?"; $params[] = $category; }
        if ($age) { $sql .= " AND age_group = ?"; $params[] = $age; }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    public function create($data) {
        $stmt = $this->pdo->prepare("INSERT INTO toys (name, age_group, price, stock, category) VALUES (?,?,?,?,?)");
        return $stmt->execute([$data['name'],$data['age_group'],$data['price'],$data['stock'],$data['category']]);
    }
    public function update($id, $data) {
        $stmt = $this->pdo->prepare("UPDATE toys SET name=?, age_group=?, price=?, stock=?, category=? WHERE toy_id=?");
        return $stmt->execute([$data['name'],$data['age_group'],$data['price'],$data['stock'],$data['category'],$id]);
    }
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM toys WHERE toy_id = ?");
        return $stmt->execute([$id]);
    }
    public function categories() {
        return $this->pdo->query("SELECT DISTINCT category FROM toys ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
    }
    public function ageGroups() {
        return $this->pdo->query("SELECT DISTINCT age_group FROM toys ORDER BY age_group")->fetchAll(PDO::FETCH_COLUMN);
    }
}
