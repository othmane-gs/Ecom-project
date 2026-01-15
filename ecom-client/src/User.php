<?php
// src/User.php

class User {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function login($email, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Remove password from session data
            unset($user['password']);
            return $user;
        }
        return false;
    }

    public function register($email, $password, $name) {
        // Check if email already exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email already registered'];
        }

        // Validate inputs
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }

        if (strlen($name) < 2) {
            return ['success' => false, 'message' => 'Name must be at least 2 characters'];
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user with default ROLE_USER
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO users (email, password, roles, name) VALUES (?, ?, ?, ?)"
            );
            $roles = json_encode(['ROLE_USER']);
            $stmt->execute([$email, $hashed_password, $roles, $name]);
            return ['success' => true, 'message' => 'Account created successfully. Please login.'];
        } catch (\PDOException $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

}
