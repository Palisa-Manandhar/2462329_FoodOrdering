<?php
$basePath = '';
$pageTitle = 'Welcome - Menu Ordering System';
require_once 'connection/db.php';

//Checking role
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('user/menu.php');
    }
}

require_once 'includes/header.php';
?>

<div style="text-align: center; padding: 3rem 1rem;">
    <h1 style="font-size: 3rem; color: #667eea; margin-bottom: 1rem;">Welcome!!</h1>
    <p style="font-size: 1.25rem; color: #666; margin-bottom: 2rem;">
        Delicious food delivered to your doorstep
    </p>
    
    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
        <a href="authentication/login.php" class="btn btn-primary" style="font-size: 1.1rem; padding: 1rem 2rem;">
            Login
        </a>
        <a href="authentication/signup.php" class="btn btn-success" style="font-size: 1.1rem; padding: 1rem 2rem;">
            Sign Up
        </a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
