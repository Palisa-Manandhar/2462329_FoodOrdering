<?php
require_once __DIR__ . '/../connection/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? sanitize($pageTitle) : 'Menu Ordering System'; ?></title>
    <link rel="stylesheet" href="<?php echo isset($basePath) ? $basePath : ''; ?>frontend/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <a href="<?php echo isset($basePath) ? $basePath : ''; ?>index.php">Menu Ordering System</a>
        </div>
        <ul class="nav-links">
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>admin/dashboard.php">Dashboard</a></li>
                    <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>admin/categories.php">Categories</a></li>
                    <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>admin/items.php">Items</a></li>
                    <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>admin/orders.php">Orders</a></li>
                <?php else: ?>
                    <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>user/menu.php">Menu</a></li>
                    <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>user/cart.php">Cart <span id="cart-count">(0)</span></a></li>
                    <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>user/orders.php">My Orders</a></li>
                <?php endif; ?>
                <li><span class="user-info">Welcome, <?php echo sanitize($_SESSION['username']); ?></span></li>
                <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>authentication/logout.php" class="btn-logout">Logout</a></li>
            <?php else: ?>
                <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>authentication/login.php">Login</a></li>
                <li><a href="<?php echo isset($basePath) ? $basePath : ''; ?>authentication/signup.php">Sign Up</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <main class="container">
