<?php
$basePath = '../';
$pageTitle = 'Menu';
require_once '../connection/db.php';

//Checking role to be user
if (!isLoggedIn()) {
    redirect('../authentication/login.php');
}

if (isAdmin()) {
    redirect('../admin/dashboard.php');
}

//Categories filter dropdown
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

//Cuisines for filter
$stmt = $pdo->query("SELECT DISTINCT cuisine FROM items WHERE cuisine IS NOT NULL AND cuisine != '' ORDER BY cuisine");
$cuisines = $stmt->fetchAll(PDO::FETCH_COLUMN);

//Display all available items
$stmt = $pdo->query("SELECT i.*, c.name as category_name FROM items i JOIN categories c ON i.category_id = c.id ORDER BY c.name, i.name");
$items = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h1>Menu</h1>
<!--Search filter-->
<div class="search-filters">
    <form id="searchForm">
        <div class="filter-row">
            <div class="form-group">
                <label for="keyword">Search</label>
                <input type="text" id="keyword" name="keyword" placeholder="Search by name...">
            </div>
            
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo sanitize($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="cuisine">Cuisine</label>
                <select id="cuisine" name="cuisine">
                    <option value="">All Cuisines</option>
                    <?php foreach ($cuisines as $cui): ?>
                        <option value="<?php echo sanitize($cui); ?>"><?php echo sanitize($cui); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="availability">Availability</label>
                <select id="availability" name="availability">
                    <option value="">All</option>
                    <option value="available">Available Only</option>
                    <option value="unavailable">Unavailable Only</option>
                </select>
            </div>
        </div>
        
        <div class="filter-row" style="margin-top: 1rem;">
            <div class="form-group">
                <label for="min_price">Min Price ($)</label>
                <input type="number" id="min_price" name="min_price" min="0" step="0.01" placeholder="0.00">
            </div>
            
            <div class="form-group">
                <label for="max_price">Max Price ($)</label>
                <input type="number" id="max_price" name="max_price" min="0" step="0.01" placeholder="100.00">
            </div>
            
            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-primary">Search</button>
                <button type="reset" class="btn btn-danger" style="margin-left: 0.5rem;" onclick="setTimeout(performSearch, 100)">Clear</button>
            </div>
        </div>
    </form>
</div>

<!--Menu-->
<div id="menuContainer" class="menu-grid">
    <?php if (count($items) > 0): ?>
        <?php foreach ($items as $item): ?>
            <div class="menu-item">
                <div class="menu-item-image">
                    <?php if (!empty($item['image'])): ?>
                        <img 
                            src="../<?php echo sanitize($item['image']); ?>" 
                            alt="<?php echo sanitize($item['name']); ?>"
                        >
                    <?php else: ?>
                        <img src="../frontend/images/no-image.png" alt="No image">
                    <?php endif; ?>
                </div>
                <div class="menu-item-content">
                    <h3><?php echo sanitize($item['name']); ?></h3>
                    <p><?php echo sanitize($item['description'] ?: ''); ?></p>
                    <p class="menu-item-price">$<?php echo number_format($item['price'], 2); ?></p>
                    <div class="menu-item-meta">
                        <span class="cuisine-tag"><?php echo sanitize($item['cuisine'] ?: 'General'); ?></span>
                        <span class="availability-tag <?php echo $item['availability']; ?>">
                            <?php echo ucfirst($item['availability']); ?>
                        </span>
                    </div>
                    <?php if ($item['availability'] === 'available'): ?>
                        <button class="btn btn-primary btn-sm" style="width: 100%; margin-top: 1rem;" onclick="addToCart(<?php echo $item['id']; ?>)">
                            Add to Cart
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <p>No menu items available.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
