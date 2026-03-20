<?php
require_once '../connection/db.php';

header('Content-Type: application/json');

//Check if user logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to add items to cart.']);
    exit;
}

//Checking role to be admin
if (isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Admins cannot add items to cart.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$item_id = (int)($_POST['item_id'] ?? 0);
$quantity = (int)($_POST['quantity'] ?? 1);
$user_id = $_SESSION['user_id'];

if ($item_id <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid item or quantity.']);
    exit;
}

//Checking item exists
$stmt = $pdo->prepare("SELECT id, availability FROM items WHERE id = ?");
$stmt->execute([$item_id]);
$item = $stmt->fetch();

if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Item not found.']);
    exit;
}

if ($item['availability'] !== 'available') {
    echo json_encode(['success' => false, 'message' => 'This item is currently unavailable.']);
    exit;
}

//Checking it item is already in cart
$stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND item_id = ?");
$stmt->execute([$user_id, $item_id]);
$cartItem = $stmt->fetch();

if ($cartItem) {
    $newQuantity = $cartItem['quantity'] + $quantity;
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    $result = $stmt->execute([$newQuantity, $cartItem['id']]);
} else {
    $stmt = $pdo->prepare("INSERT INTO cart (user_id, item_id, quantity) VALUES (?, ?, ?)");
    $result = $stmt->execute([$user_id, $item_id, $quantity]);
}

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Item added to cart.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to add item to cart.']);
}
?>
