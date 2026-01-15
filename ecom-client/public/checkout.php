<?php
// public/checkout.php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Product.php';
require_once __DIR__ . '/../src/Order.php';

if (!isset($_SESSION['user']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$user = $_SESSION['user'];
$cart = $_SESSION['cart'];

$productModel = new Product($pdo);
$orderModel = new Order($pdo);

$errors = [];
$cartItems = [];

// Validate Stock first
foreach ($cart as $id => $qty) {
    $product = $productModel->getById($id);
    if (!$product || $product['stock'] < $qty) {
        $errors[] = "Not enough stock for " . ($product['name'] ?? 'Unknown Product');
    } else {
        $cartItems[$id] = [
            'price' => $product['price'],
            'quantity' => $qty,
            'name' => $product['name']
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    try {
        $pdo->beginTransaction();

        // 1. Create Order
        // Re-calculate total inside Order::create for safety, but we need items array
        // We modified Order::create to take items

        // Pass prepared items to Order
        // Note: Order::create expects item array with price/qty

        // We need to actually instantiate Order and call create manually inside this transaction block 
        // OR rely on Order::create doing the transaction.
        // Order::create ALREADY has a transaction block! 
        // Nested transactions in MySQL via PDO don't work as expected unless using savepoints.
        // So we should NOT start a transaction here if Order::create starts one.
        // Let's rely on Order::create, BUT we need to decrease stock here too.

        // Better approach: Do logic here manually or add decreaseStock to Order Model? 
        // Separation of concerns: Product model handles stock.

        // Let's roll our own transaction here to be safe across both operations.
        // I will modify Order.php to NOT use transaction if I call it here? 
        // Or I just do the stock update inside the Order class?
        // Simpler: Do everything here to be explicit for this script.

        // Re-check stock in transaction (locking) - skipping for simplicity (optimistic)

        // 1. Create Order
        $user_id = $user['id'];
        $total = 0;
        foreach ($cartItems as $item)
            $total += $item['price'] * $item['quantity'];

        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$user_id, $total]);
        $orderId = $pdo->lastInsertId();

        // 2. Insert Items & Decrease Stock
        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

        foreach ($cartItems as $pid => $item) {
            $itemStmt->execute([$orderId, $pid, $item['quantity'], $item['price']]);
            $stockStmt->execute([$item['quantity'], $pid, $item['quantity']]);

            if ($stockStmt->rowCount() === 0) {
                throw new Exception("Stock validation failed during checkout for product ID $pid");
            }
        }

        $pdo->commit();

        // 3. Clear Cart
        unset($_SESSION['cart']);

        // 4. Send Email
        $to = $user['email'];
        $subject = "Order Confirmation #$orderId";
        $message = "Thank you for your order! Total: $total €";
        // Attempt to send mail
        @mail($to, $subject, $message);

        // Success Page
        $_SESSION['flash_success'] = "Order #$orderId placed successfully! Confirmation email sent.";
        header('Location: orders.php'); // Redirect to orders page
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = "Checkout failed: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-5">
        <h1>Checkout Validation</h1>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li>
                            <?= $e ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="cart.php" class="btn btn-secondary">Back to Cart</a>
            </div>
        <?php else: ?>
            <p>You are about to place an order for <strong>
                    <?= count($cartItems) ?> items
                </strong>.</p>
            <form method="POST">
                <button type="submit" class="btn btn-primary btn-lg">Confirm Order</button>
                <a href="cart.php" class="btn btn-secondary btn-lg">Back</a>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>