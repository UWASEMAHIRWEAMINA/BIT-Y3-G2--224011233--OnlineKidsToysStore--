<?php
require_once __DIR__ . '/../../includes/functions.php';

class User {
    private $pdo;
    public function __construct() { $this->pdo = getDBConnection(); }

    public function findByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
    public function findById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function all() {
        return $this->pdo->query("SELECT user_id, username, email, role, created_at FROM users ORDER BY user_id DESC")->fetchAll();
    }
    public function create($data) {
        $stmt = $this->pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?,?,?,?)");
        return $stmt->execute([$data['username'],$data['email'],$data['password_hash'],$data['role']]);
    }
    public function update($id, $data) {
        $stmt = $this->pdo->prepare("UPDATE users SET username=?, email=?, role=? WHERE user_id=?");
        return $stmt->execute([$data['username'],$data['email'],$data['role'],$id]);
    }
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE user_id = ?");
        return $stmt->execute([$id]);
    }
    public function count() { return $this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(); }
}
