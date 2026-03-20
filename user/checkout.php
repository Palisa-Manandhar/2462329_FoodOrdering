<?php
$basePath = '../';
$pageTitle = 'Checkout';
require_once '../connection/db.php';

//Checking role to be user
if (!isLoggedIn()) {
    redirect('../authentication/login.php');
}

if (isAdmin()) {
    redirect('../admin/dashboard.php');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

//Order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_address = trim($_POST['delivery_address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    if (empty($delivery_address) || empty($phone)) {
        $error = 'Please provide delivery address and phone number.';
    } else {
        //Getting cart items 
        $stmt = $pdo->prepare("
            SELECT c.*, i.price, i.name, i.availability 
            FROM cart c 
            JOIN items i ON c.item_id = i.id 
            WHERE c.user_id = ? AND i.availability = 'available'
        ");
        $stmt->execute([$user_id]);
        $cartItems = $stmt->fetchAll();
        
        if (count($cartItems) === 0) {
            $error = 'Your cart is empty or all items are unavailable.';
        } else {
            // Calculate total
            $total = 0;
            foreach ($cartItems as $item) {
                $total += $item['price'] * $item['quantity'];
            }
            
            try {
                $pdo->beginTransaction();
                
                //Creating order
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, delivery_address, phone) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $total, $delivery_address, $phone]);
                $order_id = $pdo->lastInsertId();
                
                //Creating order items
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, item_id, quantity, price) VALUES (?, ?, ?, ?)");
                foreach ($cartItems as $item) {
                    $stmt->execute([$order_id, $item['item_id'], $item['quantity'], $item['price']]);
                }
                
                //Clear cart items
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                $pdo->commit();
                
                redirect('orders.php?success=' . $order_id);
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to place order. Please try again.';
            }
        }
    }
}

//Getting cart items to display
$stmt = $pdo->prepare("
    SELECT c.*, i.name, i.price, i.availability 
    FROM cart c 
    JOIN items i ON c.item_id = i.id 
    WHERE c.user_id = ? AND i.availability = 'available'
");
$stmt->execute([$user_id]);
$cartItems = $stmt->fetchAll();

//Calculating total
$total = 0;
foreach ($cartItems as $item) {
    $total += $item['price'] * $item['quantity'];
}

//If empty redirect to cart
if (count($cartItems) === 0) {
    redirect('cart.php');
}

require_once '../includes/header.php';
?>

<h1>Checkout</h1>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
    <div class="card">
        <div class="card-header">
            <h2>Order Summary</h2>
        </div>
        
        <?php foreach ($cartItems as $item): ?>
            <div style="display: flex; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid #eee;">
                <div>
                    <strong><?php echo sanitize($item['name']); ?></strong>
                    <br>
                    <small>Qty: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['price'], 2); ?></small>
                </div>
                <div>
                    <strong>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div style="padding-top: 1rem; font-size: 1.25rem;">
            <strong>Total: $<?php echo number_format($total, 2); ?></strong>
        </div>
    </div>
    
    <!--Delivery Details-->
    <div class="card">
        <div class="card-header">
            <h2>Delivery Details</h2>
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="tel" id="phone" name="phone" required 
                       placeholder="Enter your phone number"
                       value="<?php echo isset($_POST['phone']) ? sanitize($_POST['phone']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="delivery_address">Delivery Address *</label>
                <textarea id="delivery_address" name="delivery_address" rows="4" required 
                          placeholder="Enter your full delivery address"><?php echo isset($_POST['delivery_address']) ? sanitize($_POST['delivery_address']) : ''; ?></textarea>
            </div>
            
            <div style="display: flex; gap: 1rem;">
                <a href="cart.php" class="btn btn-warning">Back to Cart</a>
                <button type="submit" class="btn btn-success">Place Order</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
