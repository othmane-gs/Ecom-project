<?php
// public/orders.php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Order.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['user'];
$orderModel = new Order($pdo);
$orders = $orderModel->getByUserId($user['id']);

// Get items for expanded order
$expandedOrderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : null;
$orderItems = [];
if ($expandedOrderId) {
    $orderItems = $orderModel->getItems($expandedOrderId);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>My Orders - DuoShop</title>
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
                    <li class="nav-item"><a class="nav-link" href="cart.php">Cart (<span id="cart-count"><?= isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?></span>)</a></li>
                    <li class="nav-item"><a class="nav-link active" href="orders.php">My Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout (<?= htmlspecialchars($user['name']) ?>)</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h1>My Orders</h1>
        
        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['flash_success']) ?>
            </div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <div class="card p-5 text-center">
                <p class="mb-4" style="color: var(--text-muted);">You haven't placed any orders yet.</p>
                <a href="index.php" class="btn btn-primary">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="card-title mb-1">Order #<?= $order['id'] ?></h5>
                                    <small style="color: var(--text-muted);">
                                        <?= date('F j, Y \a\t g:i A', strtotime($order['created_at'])) ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <?php
                                    $statusColors = [
                                        'pending' => 'warning',
                                        'confirmed' => 'info',
                                        'shipped' => 'primary',
                                        'delivered' => 'success',
                                        'cancelled' => 'danger'
                                    ];
                                    $statusColor = $statusColors[$order['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $statusColor ?> mb-2">
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                    <div class="price-tag"><?= number_format($order['total'], 2) ?> €</div>
                                </div>
                            </div>
                            
                            <?php if ($expandedOrderId === (int)$order['id']): ?>
                                <!-- Order Items Table -->
                                <div class="order-items mt-4">
                                    <table class="table table-dark table-hover">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th class="text-center">Quantity</th>
                                                <th class="text-end">Unit Price</th>
                                                <th class="text-end">Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($orderItems as $item): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                                                    <td class="text-center"><?= $item['quantity'] ?></td>
                                                    <td class="text-end"><?= number_format($item['price'], 2) ?> €</td>
                                                    <td class="text-end"><?= number_format($item['price'] * $item['quantity'], 2) ?> €</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <a href="orders.php" class="btn btn-secondary btn-sm">Hide Details</a>
                            <?php else: ?>
                                <a href="orders.php?order_id=<?= $order['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>
