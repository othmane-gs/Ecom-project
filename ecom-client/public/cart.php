<?php
// public/cart.php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Product.php';

// Handle Actions (Add, Remove, Clear)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if ($action === 'add' && $productId) {
        if (!isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] = 0;
        }
        $_SESSION['cart'][$productId]++;
        // Check stock limit could be done here or at checkout
    } elseif ($action === 'remove' && $productId) {
        unset($_SESSION['cart'][$productId]);
    }

    // Redirect to avoid form resubmission
    header('Location: cart.php');
    exit;
}

// Display Cart
$productModel = new Product($pdo);
$cartItems = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $id => $qty) {
        $product = $productModel->getById($id);
        if ($product) {
            $subtotal = $product['price'] * $qty;
            $cartItems[$id] = [
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $qty,
                'subtotal' => $subtotal,
                'product' => $product
            ];
            $total += $subtotal;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Shopping Cart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">DUOSHOP</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Catalog</a></li>
                    <li class="nav-item"><a class="nav-link active" href="cart.php">Cart (<span id="cart-count"><?= isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?></span>)</a></li>
                    <?php if (isset($_SESSION['user'])): ?>
                        <li class="nav-item"><a class="nav-link" href="orders.php">My Orders</a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout (<?= htmlspecialchars($_SESSION['user']['name']) ?>)</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h1>Your Cart</h1>
        <?php if (empty($cartItems)): ?>
            <div class="card p-5 text-center">
                <p class="mb-4" style="color: var(--text-muted);">Your cart is empty.</p>
                <a href="index.php" class="btn btn-primary">Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <table class="table table-dark table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-end">Price</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-end">Total</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $id => $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td class="text-end"><?= number_format($item['price'], 2) ?> €</td>
                                    <td class="text-center"><?= $item['quantity'] ?></td>
                                    <td class="text-end"><?= number_format($item['subtotal'], 2) ?> €</td>
                                    <td class="text-center">
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?= $id ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end price-tag"><?= number_format($total, 2) ?> €</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="mt-4 d-flex gap-3">
                <?php if (isset($_SESSION['user'])): ?>
                    <form action="checkout.php" method="POST">
                        <button type="submit" class="btn btn-success btn-lg">Proceed to Checkout</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">Please <a href="login.php">login</a> to checkout.</div>
                <?php endif; ?>
                <a href="index.php" class="btn btn-secondary btn-lg">Continue Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>