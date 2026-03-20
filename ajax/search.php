<?php
require_once '../connection/db.php';

header('Content-Type: application/json');

// Get search parameters
$keyword = trim($_GET['keyword'] ?? '');
$category_id = (int)($_GET['category_id'] ?? 0);
$cuisine = trim($_GET['cuisine'] ?? '');
$availability = trim($_GET['availability'] ?? '');
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';

$query = "SELECT i.*, c.name as category_name FROM items i JOIN categories c ON i.category_id = c.id WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (i.name LIKE ? OR i.description LIKE ?)";
    $searchTerm = "%{$keyword}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

//Filtering Category
if ($category_id > 0) {
    $query .= " AND i.category_id = ?";
    $params[] = $category_id;
}

//Filtering Cuisine
if (!empty($cuisine)) {
    $query .= " AND i.cuisine LIKE ?";
    $params[] = "%{$cuisine}%";
}

//Filtering Availability
if (!empty($availability) && in_array($availability, ['available', 'unavailable'])) {
    $query .= " AND i.availability = ?";
    $params[] = $availability;
}

//Filtering price range
if (is_numeric($min_price) && $min_price >= 0) {
    $query .= " AND i.price >= ?";
    $params[] = (float)$min_price;
}

if (is_numeric($max_price) && $max_price > 0) {
    $query .= " AND i.price <= ?";
    $params[] = (float)$max_price;
}

$query .= " ORDER BY c.name, i.name";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'items' => $items,
        'count' => count($items)
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Search failed.',
        'items' => []
    ]);
}
?>
