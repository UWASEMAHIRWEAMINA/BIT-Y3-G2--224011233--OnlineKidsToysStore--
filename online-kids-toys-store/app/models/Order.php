<?php
require_once __DIR__ . '/../../includes/functions.php';

class Order {
    private $pdo;
    public function __construct() { $this->pdo = getDBConnection(); }

    public function all() {
        $sql = "SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.customer_id=u.user_id ORDER BY o.order_id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }
    public function byCustomer($cid) {
        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE customer_id=? ORDER BY order_id DESC");
        $stmt->execute([$cid]);
        return $stmt->fetchAll();
    }
    public function find($id) {
        $stmt = $this->pdo->prepare("SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.customer_id=u.user_id WHERE o.order_id=?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function items($orderId) {
        $stmt = $this->pdo->prepare("SELECT oi.*, t.name FROM order_items oi JOIN toys t ON oi.toy_id=t.toy_id WHERE oi.order_id=?");
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
    public function updateStatus($id, $status) {
        $stmt = $this->pdo->prepare("UPDATE orders SET status=? WHERE order_id=?");
        return $stmt->execute([$status,$id]);
    }
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM orders WHERE order_id=?");
        return $stmt->execute([$id]);
    }
    public function create($customerId, $cart, $total) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("INSERT INTO orders (customer_id, total, status) VALUES (?,?, 'pending')");
            $stmt->execute([$customerId, $total]);
            $orderId = $this->pdo->lastInsertId();
            foreach ($cart as $item) {
                $stmt = $this->pdo->prepare("INSERT INTO order_items (order_id, toy_id, quantity, unit_price) VALUES (?,?,?,?)");
                $stmt->execute([$orderId, $item['toy_id'], $item['qty'], $item['price']]);
                $stmt = $this->pdo->prepare("UPDATE toys SET stock = stock - ? WHERE toy_id = ? AND stock >= ?");
                $stmt->execute([$item['qty'], $item['toy_id'], $item['qty']]);
                if ($stmt->rowCount() === 0) throw new Exception("Insufficient stock");
            }
            $this->pdo->commit();
            return $orderId;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }
    public function totalSales() { return $this->pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status!='cancelled'")->fetchColumn(); }
    public function count() { return $this->pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(); }
    public function countToys() { return $this->pdo->query("SELECT COUNT(*) FROM toys")->fetchColumn(); }
    public function lowStock() { return $this->pdo->query("SELECT * FROM toys WHERE stock < 10 ORDER BY stock")->fetchAll(); }
    public function recent() { return $this->pdo->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.customer_id=u.user_id ORDER BY o.order_id DESC LIMIT 5")->fetchAll(); }
}
