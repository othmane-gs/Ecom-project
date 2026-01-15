<?php
// public/index.php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Product.php';
require_once __DIR__ . '/../src/User.php'; // For navbar logic if needed

$productModel = new Product($pdo);
$products = $productModel->getAll();

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>DuoShop - Catalog</title>
    <!-- Simple Bootstrap for styling -->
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
                    <li class="nav-item"><a class="nav-link" href="cart.php">Cart (<span id="cart-count" class="cart-count"><?= isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?></span>)</a></li>
                    <?php if (isset($_SESSION['user'])): ?>
                        <li class="nav-item"><a class="nav-link" href="orders.php">My Orders</a></li>

                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout (
                                <?= htmlspecialchars($_SESSION['user']['name']) ?>)
                            </a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h1>Explore our Collection</h1>
        <div class="row">
            <?php foreach ($products as $product): ?>
                <div class="col-md-4 mb-5">
                    <div class="card h-100">
                        <?php if ($product['image']): ?>
                            <div class="overflow-hidden">
                                <img src="http://127.0.0.1:8000/products/<?= htmlspecialchars($product['image']) ?>" class="card-img-top"
                                    alt="<?= htmlspecialchars($product['name']) ?>" style="height: 250px; object-fit: cover;">
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title mb-3">
                                <?= htmlspecialchars($product['name']) ?>
                            </h5>
                            <p class="card-text flex-grow-1">
                                <?= htmlspecialchars($product['description']) ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="price-tag">
                                    <?= number_format($product['price'], 2) ?> €
                                </span>
                                <span class="badge rounded-pill <?= $product['stock'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $product['stock'] > 0 ? 'In Stock' : 'Out of Stock' ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-footer border-0">
                            <?php if ($product['stock'] > 0): ?>
                                <button type="button" class="btn btn-primary w-100 add-to-cart-btn" data-product-id="<?= $product['id'] ?>" data-product-name="<?= htmlspecialchars($product['name']) ?>">Add to Cart</button>
                            <?php else: ?>
                                <button class="btn btn-secondary w-100" disabled>Out of Stock</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toast-container" class="toast-container"></div>

    <script>
        // Toast notification function
        function showToast(message) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = `<span class="toast-icon">✓</span><span>${message}</span>`;
            container.appendChild(toast);

            // Auto remove after 3 seconds
            setTimeout(() => {
                toast.classList.add('toast-out');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Update cart count with animation
        function updateCartCount(count) {
            const cartCount = document.getElementById('cart-count');
            cartCount.textContent = count;
            cartCount.classList.add('bump');
            setTimeout(() => cartCount.classList.remove('bump'), 300);
        }

        // Add to cart AJAX handler
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.productId;
                const productName = this.dataset.productName;
                const btn = this;

                // Disable button temporarily
                btn.disabled = true;
                btn.textContent = 'Adding...';

                fetch('api_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=add&product_id=${productId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateCartCount(data.cartCount);
                        showToast(`${productName} added to cart!`);
                    } else {
                        showToast('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    showToast('Error adding to cart');
                    console.error('Error:', error);
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.textContent = 'Add to Cart';
                });
            });
        });
    </script>
</body>

</html>