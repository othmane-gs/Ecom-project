<?php
// public/api_cart.php - AJAX endpoint for cart operations
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$action = $_POST['action'] ?? '';
$productId = (int) ($_POST['product_id'] ?? 0);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$response = ['success' => false, 'message' => 'Invalid action'];

if ($action === 'add' && $productId) {
    if (!isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] = 0;
    }
    $_SESSION['cart'][$productId]++;
    
    $cartCount = array_sum($_SESSION['cart']);
    $response = [
        'success' => true,
        'message' => 'Product added to cart',
        'cartCount' => $cartCount
    ];
}

echo json_encode($response);
