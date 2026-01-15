<?php
// public/auth.php - Unified Login/Register Page
session_start();

try {
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../src/User.php';
} catch (\Exception $e) {
    die("Error loading dependencies: " . $e->getMessage());
}

$error = null;
$success = null;
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'login'; // 'login' or 'register'

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Email and password are required";
    } else {
        try {
            $userModel = new User($pdo);
            $user = $userModel->login($email, $password);

            if ($user) {
                $_SESSION['user'] = $user;
                header('Location: index.php');
                exit;
            } else {
                $error = "Invalid email or password";
            }
        } catch (\Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $name = trim($_POST['name'] ?? '');

    if (empty($email) || empty($password) || empty($name)) {
        $error = "All fields are required";
    } elseif ($password !== $password_confirm) {
        $error = "Passwords do not match";
    } else {
        try {
            $userModel = new User($pdo);
            $result = $userModel->register($email, $password, $name);
            
            if ($result['success']) {
                $success = $result['message'];
                $tab = 'login'; // Switch to login tab after successful registration
            } else {
                $error = $result['message'];
                $tab = 'register';
            }
        } catch (\Exception $e) {
            $error = "Registration error: " . $e->getMessage();
            $tab = 'register';
        }
    }
}

// If already logged in, redirect to index
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DuoShop - Authentication</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">DUOSHOP</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Back to Catalog</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container auth-container">
        <div class="card p-4 p-md-5">
            <h1 class="text-start mb-4">Welcome back</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <div class="tabs">
                <button class="tab-btn <?= $tab === 'login' ? 'active' : '' ?>" onclick="showTab('login', event)">
                    Login
                </button>
                <button class="tab-btn <?= $tab === 'register' ? 'active' : '' ?>" onclick="showTab('register', event)">
                    Register
                </button>
            </div>

            <!-- Login Tab -->
            <div id="login" class="tab-content <?= $tab === 'login' ? 'active' : '' ?>">
                <form method="POST" action="auth.php">
                    <input type="hidden" name="action" value="login">

                    <div class="form-group">
                        <label for="login-email">Email Address</label>
                        <input type="email" id="login-email" name="email" required placeholder="your@email.com">
                    </div>

                    <div class="form-group">
                        <label for="login-password">Password</label>
                        <input type="password" id="login-password" name="password" required placeholder="••••••••">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
            </div>

            <!-- Register Tab -->
            <div id="register" class="tab-content <?= $tab === 'register' ? 'active' : '' ?>">
                <form method="POST" action="auth.php">
                    <input type="hidden" name="action" value="register">

                    <div class="form-group">
                        <label for="register-name">Full Name</label>
                        <input type="text" id="register-name" name="name" required placeholder="John Doe">
                    </div>

                    <div class="form-group">
                        <label for="register-email">Email Address</label>
                        <input type="email" id="register-email" name="email" required placeholder="your@email.com">
                    </div>

                    <div class="form-group">
                        <label for="register-password">Password</label>
                        <input type="password" id="register-password" name="password" required placeholder="••••••••">
                        <div class="text-muted small mt-1">Minimum 6 characters</div>
                    </div>

                    <div class="form-group">
                        <label for="register-password-confirm">Confirm Password</label>
                        <input type="password" id="register-password-confirm" name="password_confirm" required placeholder="••••••••">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Create Account</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName, event) {
            // Hide all tabs
            document.getElementById('login').classList.remove('active');
            document.getElementById('register').classList.remove('active');
            
            // Handle if element exists before class removal
            const loginTab = document.getElementById('login');
            const registerTab = document.getElementById('register');
            
            if (tabName === 'login') {
                loginTab.style.display = 'block';
                registerTab.style.display = 'none';
            } else {
                loginTab.style.display = 'none';
                registerTab.style.display = 'block';
            }

            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Add active class to clicked button
            event.target.classList.add('active');
        }
        
        // Initial setup for displays based on active tab
        window.onload = function() {
            const activeTab = '<?= $tab ?>';
            if (activeTab === 'login') {
                document.getElementById('register').style.display = 'none';
            } else {
                document.getElementById('login').style.display = 'none';
            }
        };
    </script>
</body>
</html>
