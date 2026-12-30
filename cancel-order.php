<?php
// cancel-order.php — Handles order cancellation POST
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']); exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
$reason  = htmlspecialchars(substr(trim($_POST['reason'] ?? ''), 0, 200));
$userId  = (int)$_SESSION['user_id'];
$phone   = $_SESSION['user_phone'] ?? '';

if (!$orderId) {
    echo json_encode(['success' => false, 'message' => 'Invalid order.']); exit;
}

$pdo = getDB();

// Verify this order belongs to the logged-in user
$stmt = $pdo->prepare("
    SELECT id, order_status, payment_status, created_at
    FROM orders
    WHERE id = ? AND (user_id = ? OR user_phone = ?)
    LIMIT 1
");
$stmt->execute([$orderId, $userId, $phone]);
$order = $stmt->fetch();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found.']); exit;
}

// Only allow cancellation if not already cancelled/delivered/paid COD
$cancelable = ['processing', 'pending', 'confirmed'];
if (!in_array($order['order_status'] ?? 'processing', $cancelable)) {
    echo json_encode(['success' => false, 'message' => 'This order cannot be cancelled (status: ' . ($order['order_status'] ?? '') . ').']); exit;
}

// Update order
$pdo->prepare("
    UPDATE orders
    SET order_status  = 'cancelled',
        cancelled_at  = NOW(),
        cancel_reason = ?
    WHERE id = ?
")->execute([$reason ?: 'Cancelled by customer', $orderId]);

echo json_encode(['success' => true, 'message' => "Order #$orderId has been cancelled."]);
exit;