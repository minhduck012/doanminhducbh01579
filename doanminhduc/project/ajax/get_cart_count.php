<?php
require_once '../config.php';

// Initialize session ID for cart
if (!isset($_SESSION['cart_session'])) {
    $_SESSION['cart_session'] = session_id();
}

$pdo = getDBConnection();

// Get cart item count
$stmt = $pdo->prepare("SELECT SUM(quantity) as total_count FROM cart_items WHERE session_id = ?");
$stmt->execute([$_SESSION['cart_session']]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

$count = (int)($result['total_count'] ?? 0);

header('Content-Type: application/json');
echo json_encode(['count' => $count]);
?>