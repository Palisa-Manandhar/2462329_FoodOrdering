<?php
$basePath = '../';
$pageTitle = 'Shopping Cart';
require_once '../connection/db.php';

//Checking role to be user
if (!isLoggedIn()) {
    redirect('../authentication/login.php');
}

if (isAdmin()) {
    redirect('../admin/dashboard.php');
}

$user_id = $_SESSION['user_id'];

//Displaying cart items
$stmt = $pdo->prepare("
    SELECT c.*, i.name, i.price, i.availability 
    FROM cart c 
    JOIN items i ON c.item_id = i.id 
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$user_id]);
$cartItems = $stmt->fetchAll();

//Calculating total
$total = 0;
foreach ($cartItems as $item) {
    if ($item['availability'] === 'available') {
        $total += $item['price'] * $item['quantity'];
    }
}

require_once '../includes/header.php';
?>

<h1>Shopping Cart</h1>

<div class="card">
    <?php if (count($cartItems) > 0): ?>
        <div class="cart-items">
            <?php foreach ($cartItems as $item): ?>
                <div class="cart-item <?php echo $item['availability'] !== 'available' ? 'unavailable-item' : ''; ?>">
                    <div class="cart-item-info">
                        <h4><?php echo sanitize($item['name']); ?></h4>
                        <p>$<?php echo number_format($item['price'], 2); ?> each</p>
                        <?php if ($item['availability'] !== 'available'): ?>
                            <p style="color: #dc3545; font-size: 0.85rem;">⚠️ Item currently unavailable</p>
                        <?php endif; ?>
                    </div>
                    <div class="cart-item-actions">
                        <div class="quantity-controls">
                            <button onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                            <span><?php echo $item['quantity']; ?></span>
                            <button onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                        </div>
                        <p style="min-width: 80px; text-align: right; font-weight: bold;">
                            $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                        </p>
                        <button class="btn btn-sm btn-danger" onclick="removeFromCart(<?php echo $item['id']; ?>)">
                            Remove
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="cart-total">
            <strong>Total: $<?php echo number_format($total, 2); ?></strong>
        </div>
        
        <?php if ($total > 0): ?>
            <div style="padding: 1.5rem; text-align: right;">
                <a href="menu.php" class="btn btn-warning">Continue Shopping</a>
                <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
            </div>
        <?php else: ?>
            <div style="padding: 1.5rem;">
                <p class="alert alert-info">Please remove unavailable items or add available items to proceed.</p>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="empty-state">
            <p>Your cart is empty.</p>
            <a href="menu.php" class="btn btn-primary" style="margin-top: 1rem;">Browse Menu</a>
        </div>
    <?php endif; ?>
</div>

<style>
.unavailable-item {
    opacity: 0.6;
    background: #f8f9fa;
}
</style>

<?php require_once '../includes/footer.php'; ?>
