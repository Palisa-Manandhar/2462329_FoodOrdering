<?php
$basePath = '../';
$pageTitle = 'Admin Dashboard';
require_once '../connection/db.php';

//Checking role to be admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../authentication/login.php');
}

//Get statistics
$stats = [];

//Total categories
$stmt = $pdo->query("SELECT COUNT(*) as count FROM categories");
$stats['categories'] = $stmt->fetch()['count'];

//Total items
$stmt = $pdo->query("SELECT COUNT(*) as count FROM items");
$stats['items'] = $stmt->fetch()['count'];

//Total orders
$stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
$stats['orders'] = $stmt->fetch()['count'];

//Pending orders
$stmt = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
$stats['pending'] = $stmt->fetch()['count'];

//Total revenue
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status != 'cancelled'");
$stats['revenue'] = $stmt->fetch()['total'];

//Recent orders
$stmt = $pdo->query("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recentOrders = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h1>Admin Dashboard</h1>

<div class="stats-grid">
    <div class="stat-card">
        <h3><?php echo $stats['categories']; ?></h3>
        <p>Categories</p>
    </div>
    <div class="stat-card">
        <h3><?php echo $stats['items']; ?></h3>
        <p>Menu Items</p>
    </div>
    <div class="stat-card">
        <h3><?php echo $stats['orders']; ?></h3>
        <p>Total Orders</p>
    </div>
    <div class="stat-card">
        <h3><?php echo $stats['pending']; ?></h3>
        <p>Pending Orders</p>
    </div>
    <div class="stat-card">
        <h3>$<?php echo number_format($stats['revenue'], 2); ?></h3>
        <p>Total Revenue</p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Recent Orders</h2>
    </div>
    
    <?php if (count($recentOrders) > 0): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><?php echo $order['id']; ?></td>
                            <td><?php echo sanitize($order['username']); ?></td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                            <td>
                                <a href="orders.php?view=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No orders yet.</p>
        </div>
    <?php endif; ?>
    
    <div>
        <a href="orders.php" class="btn btn-primary">View All Orders</a>
    </div>
</div>

<div>
    <div class="card">
        <div class="card-header">
            <h2>Quick Actions</h2>
        </div>
        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
            <a href="categories.php" class="btn btn-primary">Manage Categories</a>
            <a href="items.php" class="btn btn-success">Manage Menu Items</a>
            <a href="orders.php" class="btn btn-warning">Manage Orders</a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
