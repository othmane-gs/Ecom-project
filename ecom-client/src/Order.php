<?php
// src/Order.php

class Order
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function create($userId, $cartItems)
    {
        // Calculate total
        $total = 0;
        foreach ($cartItems as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        try {
            $this->pdo->beginTransaction();

            // 1. Create Order
            $stmt = $this->pdo->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')");
            $stmt->execute([$userId, $total]);
            $orderId = $this->pdo->lastInsertId();

            // 2. Create Order Items
            $itemStmt = $this->pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");

            foreach ($cartItems as $product_id => $item) {
                // $item contains 'quantity', 'price' (snapshot), 'product_obj' (optional) or we re-fetch logic handled in Checkout
                // Assuming $item structure from cart: ['id' => ..., 'quantity' => ..., 'price' => ...]
                $itemStmt->execute([$orderId, $product_id, $item['quantity'], $item['price']]);
            }

            $this->pdo->commit();
            return $orderId;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getByUserId($userId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function getItems($orderId)
    {
        $stmt = $this->pdo->prepare("
            SELECT oi.*, p.name as product_name 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
