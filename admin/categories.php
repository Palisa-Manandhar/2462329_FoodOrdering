<?php
$basePath = '../';
$pageTitle = 'Manage Categories';
require_once '../connection/db.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../authentication/login.php');
}

$message = '';
$error = '';

//Creating 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            if ($stmt->execute([$name, $description])) {
                $message = 'Category created successfully.';
            } else {
                $error = 'Failed to create category.';
            }
        }
    }
    
    //Updating
    if ($_POST['action'] === 'update') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            if ($stmt->execute([$name, $description, $id])) {
                $message = 'Category updated successfully.';
            } else {
                $error = 'Failed to update category.';
            }
        }
    }
}

//Deleting
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'Category deleted successfully.';
    } else {
        $error = 'Failed to delete category.';
    }
}

//Get category for editing
$editCategory = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $editCategory = $stmt->fetch();
}

//Displaying
$stmt = $pdo->query("SELECT c.*, COUNT(i.id) as item_count FROM categories c LEFT JOIN items i ON c.id = i.category_id GROUP BY c.id ORDER BY c.name");
$categories = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h1>Manage Categories</h1>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo sanitize($message); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
<?php endif; ?>

<div>
    <div class="card">
        <div class="card-header">
            <h2><?php echo $editCategory ? 'Edit Category' : 'Add New Category'; ?></h2>
        </div>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="<?php echo $editCategory ? 'update' : 'create'; ?>">
            <?php if ($editCategory): ?>
                <input type="hidden" name="id" value="<?php echo $editCategory['id']; ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="name">Category Name *</label>
                <input type="text" id="name" name="name" required
                       value="<?php echo $editCategory ? sanitize($editCategory['name']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3"><?php echo $editCategory ? sanitize($editCategory['description']) : ''; ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <?php echo $editCategory ? 'Update Category' : 'Add Category'; ?>
            </button>
            
            <?php if ($editCategory): ?>
                <a href="categories.php" class="btn btn-danger">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2>All Categories</h2>
        </div>
        
        <?php if (count($categories) > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Items</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?php echo $category['id']; ?></td>
                                <td><?php echo sanitize($category['name']); ?></td>
                                <td><?php echo sanitize($category['description'] ?: '-'); ?></td>
                                <td><?php echo $category['item_count']; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $category['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <a href="?delete=<?php echo $category['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirmDelete('Delete this category? ')">
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No categories found. Add your first category!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
