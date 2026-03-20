<?php
$basePath = '../';
$pageTitle = 'My Orders';
require_once '../connection/db.php';

//Checking role to be user
if (!isLoggedIn()) {
    redirect('../authentication/login.php');
}

if (isAdmin()) {
    redirect('../admin/dashboard.php');
}

$user_id = $_SESSION['user_id'];

//Checking for success message
$success_order_id = $_GET['success'] ?? null;

//Viewing single order
$viewOrder = null;
$orderItems = [];
if (isset($_GET['view'])) {
    $id = (int)$_GET['view'];
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $viewOrder = $stmt->fetch();
    
    if ($viewOrder) {
        $stmt = $pdo->prepare("SELECT oi.*, i.name FROM order_items oi JOIN items i ON oi.item_id = i.id WHERE oi.order_id = ?");
        $stmt->execute([$id]);
        $orderItems = $stmt->fetchAll();
    }
}

//Display user orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h1>My Orders</h1>

<?php if ($success_order_id): ?>
    <div class="alert alert-success">
        Order #<?php echo (int)$success_order_id; ?> placed successfully!
    </div>
<?php endif; ?>

<?php if ($viewOrder): ?>
    <!--Viewing single order-->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Order #<?php echo $viewOrder['id']; ?></h2>
            <a href="orders.php" class="btn btn-sm btn-primary">Back to Orders</a>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
            <div>
                <p><strong>Date:</strong> <?php echo date('F d, Y H:i', strtotime($viewOrder['created_at'])); ?></p>
                <p><strong>Status:</strong> 
                    <span class="status-badge status-<?php echo $viewOrder['status']; ?>">
                        <?php echo ucfirst($viewOrder['status']); ?>
                    </span>
                </p>
            </div>
            <div>
                <p><strong>Phone:</strong> <?php echo sanitize($viewOrder['phone']); ?></p>
                <p><strong>Address:</strong> <?php echo sanitize($viewOrder['delivery_address']); ?></p>
            </div>
        </div>
        
        <h3>Order Items</h3>
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orderItems as $item): ?>
                    <tr>
                        <td><?php echo sanitize($item['name']); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                        <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                    <td><strong>$<?php echo number_format($viewOrder['total_amount'], 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>

<?php else: ?>
    <!--Orders-->
    <div class="card">
        <?php if (count($orders) > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?view=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No orders placed yet.</p>
                <a href="menu.php" class="btn btn-primary" style="margin-top: 1rem;">Browse Menu</a>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
