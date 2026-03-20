<?php
$basePath = '../';
$pageTitle = 'Manage Orders';
require_once '../connection/db.php';

//Checking role to be admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../authentication/login.php');
}

$message = '';
$error = '';

//Status updating
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    
    $validStatuses = ['pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled'];
    if (in_array($status, $validStatuses)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $order_id])) {
            $message = 'Order status updated successfully.';
        } else {
            $error = 'Failed to update order status.';
        }
    }
}

//Single order view
$viewOrder = null;
$orderItems = [];
if (isset($_GET['view'])) {
    $id = (int)$_GET['view'];
    $stmt = $pdo->prepare("SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $stmt->execute([$id]);
    $viewOrder = $stmt->fetch();
    
    if ($viewOrder) {
        $stmt = $pdo->prepare("SELECT oi.*, i.name FROM order_items oi JOIN items i ON oi.item_id = i.id WHERE oi.order_id = ?");
        $stmt->execute([$id]);
        $orderItems = $stmt->fetchAll();
    }
}

//Filter by status
$statusFilter = $_GET['status'] ?? '';

//Display all
$query = "SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id";
$params = [];

if (!empty($statusFilter)) {
    $query .= " WHERE o.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h1>Manage Orders</h1>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo sanitize($message); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
<?php endif; ?>

<?php if ($viewOrder): ?>
    <!--Single order viewing-->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Order #<?php echo $viewOrder['id']; ?></h2>
            <a href="orders.php" class="btn btn-sm btn-primary">Back to Orders</a>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
            <div>
                <h3>Customer Details</h3>
                <p><strong>Name:</strong> <?php echo sanitize($viewOrder['username']); ?></p>
                <p><strong>Email:</strong> <?php echo sanitize($viewOrder['email']); ?></p>
                <p><strong>Phone:</strong> <?php echo sanitize($viewOrder['phone'] ?: 'N/A'); ?></p>
                <p><strong>Address:</strong> <?php echo sanitize($viewOrder['delivery_address'] ?: 'N/A'); ?></p>
            </div>
            <div>
                <h3>Order Details</h3>
                <p><strong>Date:</strong> <?php echo date('F d, Y H:i', strtotime($viewOrder['created_at'])); ?></p>
                <p><strong>Status:</strong> 
                    <span class="status-badge status-<?php echo $viewOrder['status']; ?>">
                        <?php echo ucfirst($viewOrder['status']); ?>
                    </span>
                </p>
                <p><strong>Total:</strong> $<?php echo number_format($viewOrder['total_amount'], 2); ?></p>
            </div>
        </div>
        
        <h3>Ordered Items</h3>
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
        </table>
        
        <div style="margin-top: 1.5rem; padding: 1rem; background: #f8f9fa; border-radius: 5px;">
            <h3>Update Status</h3>
            <form method="POST" action="" style="display: flex; gap: 1rem; align-items: center;">
                <input type="hidden" name="order_id" value="<?php echo $viewOrder['id']; ?>">
                <select name="status" class="form-control" style="max-width: 200px;">
                    <option value="pending" <?php echo $viewOrder['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="confirmed" <?php echo $viewOrder['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="preparing" <?php echo $viewOrder['status'] == 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                    <option value="ready" <?php echo $viewOrder['status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                    <option value="delivered" <?php echo $viewOrder['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo $viewOrder['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="card">
        <div class="card-header">
            <h2>All Orders</h2>
        </div>
        
        <!--Filter by status-->
        <div style="margin-bottom: 1rem;">
            <form method="GET" action="" style="display: flex; gap: 1rem; align-items: center;">
                <label for="status">Filter by Status:</label>
                <select name="status" id="status" onchange="this.form.submit()">
                    <option value="">All Orders</option>
                    <option value="pending" <?php echo $statusFilter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="confirmed" <?php echo $statusFilter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="preparing" <?php echo $statusFilter == 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                    <option value="ready" <?php echo $statusFilter == 'ready' ? 'selected' : ''; ?>>Ready</option>
                    <option value="delivered" <?php echo $statusFilter == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo $statusFilter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <?php if ($statusFilter): ?>
                    <a href="orders.php" class="btn btn-sm btn-danger">Clear Filter</a>
                <?php endif; ?>
            </form>
        </div>
        
        <?php if (count($orders) > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo sanitize($order['username']); ?></td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <a href="?view=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No orders found.</p>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
