<?php
$basePath = '../';
$pageTitle = 'Manage Menu Items';
require_once '../connection/db.php';

//Checking role to be admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../authentication/login.php');
}

$message = '';
$error = '';

//Adding items
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    $category_id = (int)$_POST['category_id'];
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)$_POST['price'];
    $cuisine = trim($_POST['cuisine'] ?? '');
    $availability = $_POST['availability'] ?? 'available';

    if (empty($name) || empty($category_id) || $price <= 0) {
        $error = 'Name, category, and valid price are required.';
    } else {

        //Image uploading
        $imagePath = null;

        if (!empty($_FILES['image']['name'])) {
            $uploadDir = "../frontend/images/menu/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileName = time() . "_" . basename($_FILES['image']['name']);
            $targetFile = $uploadDir . $fileName;

            move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);

            $imagePath = "frontend/images/menu/" . $fileName;
        }

        if ($_POST['action'] === 'create') {
            $stmt = $pdo->prepare("
                INSERT INTO items 
                (category_id, name, description, price, cuisine, availability, image)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            if ($stmt->execute([
                $category_id, $name, $description, $price, $cuisine, $availability, $imagePath
            ])) {
                $message = 'Item created successfully.';
            } else {
                $error = 'Failed to create item.';
            }
        }

        if ($_POST['action'] === 'update') {
            $id = (int)$_POST['id'];

            $imageSQL = '';
            $params = [$category_id, $name, $description, $price, $cuisine, $availability];

            if ($imagePath) {
                $imageSQL = ', image = ?';
                $params[] = $imagePath;
            }

            $params[] = $id;

            $stmt = $pdo->prepare("
                UPDATE items 
                SET category_id = ?, name = ?, description = ?, price = ?, cuisine = ?, availability = ?
                $imageSQL
                WHERE id = ?
            ");

            if ($stmt->execute($params)) {
                $message = 'Item updated successfully.';
            } else {
                $error = 'Failed to update item.';
            }
        }
    }
}

//Deleting
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'Item deleted successfully.';
    } else {
        $error = 'Failed to delete item.';
    }
}

//Editing
$editItem = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$id]);
    $editItem = $stmt->fetch();
}

//Displaying
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$items = $pdo->query("
    SELECT i.*, c.name AS category_name
    FROM items i
    JOIN categories c ON i.category_id = c.id
    ORDER BY c.name, i.name
")->fetchAll();

require_once '../includes/header.php';
?>

<h1>Manage Menu Items</h1>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo sanitize($message); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
<?php endif; ?>

<div class="card">
<div class="card-header">
<h2><?php echo $editItem ? 'Edit Item' : 'Add New Item'; ?></h2>
</div>

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="action" value="<?php echo $editItem ? 'update' : 'create'; ?>">
<?php if ($editItem): ?>
<input type="hidden" name="id" value="<?php echo $editItem['id']; ?>">
<?php endif; ?>

<label>Category *</label>
<select name="category_id" required>
<option value="">Select</option>
<?php foreach ($categories as $cat): ?>
<option value="<?php echo $cat['id']; ?>" <?php echo ($editItem && $editItem['category_id']==$cat['id'])?'selected':''; ?>>
<?php echo sanitize($cat['name']); ?>
</option>
<?php endforeach; ?>
</select>

<label>Item Name *</label>
<input type="text" name="name" required value="<?php echo $editItem?sanitize($editItem['name']):''; ?>">

<label>Description</label>
<textarea name="description"><?php echo $editItem?sanitize($editItem['description']):''; ?></textarea>

<label>Price *</label>
<input type="number" name="price" step="0.01" required value="<?php echo $editItem?$editItem['price']:''; ?>">

<label>Cuisine</label>
<input type="text" name="cuisine" value="<?php echo $editItem?sanitize($editItem['cuisine']):''; ?>">

<label>Availability</label>
<select name="availability">
<option value="available" <?php echo ($editItem && $editItem['availability']=='available')?'selected':''; ?>>Available</option>
<option value="unavailable" <?php echo ($editItem && $editItem['availability']=='unavailable')?'selected':''; ?>>Unavailable</option>
</select>

<label>Image</label>
<input type="file" name="image" accept="image/*">
<?php if ($editItem && $editItem['image']): ?>
<img src="../<?php echo sanitize($editItem['image']); ?>" width="80">
<?php endif; ?>

<button type="submit"><?php echo $editItem?'Update':'Add'; ?></button>
</form>
</div>

<div class="card">
<table>
<thead>
<tr>
<th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Status</th><th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($items as $item): ?>
<tr>
<td><?php echo $item['id']; ?></td>
<td>
<?php if ($item['image']): ?>
<img src="../<?php echo sanitize($item['image']); ?>" width="50">
<?php else: ?>-<?php endif; ?>
</td>
<td><?php echo sanitize($item['name']); ?></td>
<td><?php echo sanitize($item['category_name']); ?></td>
<td>$<?php echo number_format($item['price'],2); ?></td>
<td><?php echo ucfirst($item['availability']); ?></td>
<td>
<a href="?edit=<?php echo $item['id']; ?>">Edit</a>
<a href="?delete=<?php echo $item['id']; ?>" onclick="return confirm('Delete this item?')" class="i1">Delete</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</div>

<?php require_once '../includes/footer.php'; ?>
