<?php
require_once '../connection/db.php';

header('Content-Type: application/json');

//Check if user logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$user_id = $_SESSION['user_id'];

//Cart count
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'count') {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) as count FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    echo json_encode(['count' => (int)$result['count']]);
    exit;
}

//Post requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action = $_POST['action'] ?? '';
$cart_id = (int)($_POST['cart_id'] ?? 0);

if ($cart_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid cart item.']);
    exit;
}

//Verifying cart item belongs to the user
$stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE id = ? AND user_id = ?");
$stmt->execute([$cart_id, $user_id]);
$cartItem = $stmt->fetch();

if (!$cartItem) {
    echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
    exit;
}

switch ($action) {
    case 'update':
        $change = (int)($_POST['change'] ?? 0);
        $newQuantity = $cartItem['quantity'] + $change;
        
        if ($newQuantity <= 0) {
            // Remove item if quantity becomes 0 or less
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
            $result = $stmt->execute([$cart_id]);
        } else {
            // Update quantity
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $result = $stmt->execute([$newQuantity, $cart_id]);
        }
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Cart updated.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update cart.']);
        }
        break;
        
    case 'remove':
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
        $result = $stmt->execute([$cart_id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Item removed from cart.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove item.']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
