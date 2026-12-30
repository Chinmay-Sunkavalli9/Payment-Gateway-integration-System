<?php
// payment-verify.php  [UPDATED]
// Verifies Razorpay HMAC-SHA256 signature, logs event, marks order paid/failed
require_once 'config/db.php';
require_once 'includes/payment-helper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Guard: only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php'); exit;
}

// Sanitise inputs
$paymentId = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['razorpay_payment_id']  ?? '');
$orderId   = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['razorpay_order_id']    ?? '');
$signature = preg_replace('/[^a-fA-F0-9]/',  '', $_POST['razorpay_signature']   ?? '');
$dbOrderId = (int)($_POST['db_order_id'] ?? 0);

// Security: verify required fields present
if (!$paymentId || !$orderId || !$signature || !$dbOrderId) {
    log_payment_event($dbOrderId ?: 0, 'failed', 'razorpay', 0, '', 'Missing POST fields');
    $_SESSION['payment_error'] = 'Invalid payment response received.';
    header('Location: checkout.php'); exit;
}

// HMAC-SHA256 signature verification (Razorpay docs)
$generated = hash_hmac('sha256', $orderId . '|' . $paymentId, 'AD3XDc7lNIoM7zm5QYlbgTl7');

if (hash_equals($generated, $signature)) {

    // ── Payment Genuine ───────────────────────────────────────
    markOrderPaid($dbOrderId, $paymentId);

    $_SESSION['cart']             = [];
    $_SESSION['order_confirmed']  = [
        'order_id'   => $dbOrderId,
        'payment_id' => $paymentId,
        'rp_order'   => $orderId,
    ];
    header('Location: success.php'); exit;

} else {

    // ── Signature mismatch — possible tampering ───────────────
    markOrderFailed($dbOrderId, 'Razorpay signature verification failed');

    $_SESSION['payment_error'] = 'Payment verification failed. '
        . 'If money was deducted, contact us with your Payment ID: '
        . htmlspecialchars($paymentId);
    header('Location: checkout.php'); exit;
}
