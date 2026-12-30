<?php
// includes/payment-helper.php  [NEW]
// Shared payment utility functions used across checkout, verify, admin pages
// Include this file where needed: require_once 'includes/payment-helper.php';

// ── CSRF Token ────────────────────────────────────────────────
// Generates a one-time token stored in session.
// Use generate_csrf() in form, validate_csrf() on POST.
function generate_csrf(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf(): bool {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generate_csrf()) . '">';
}

// ── Payment Method Label ─────────────────────────────────────
function payment_method_label(string $method): string {
    return match(strtolower($method)) {
        'razorpay' => '💳 Razorpay (Online)',
        'upi'      => '📱 UPI Scan & Pay',
        'cod'      => '💵 Cash on Delivery',
        'paylater' => '🔐 Pay Later (OTP)',
        default    => ucfirst($method),
    };
}

// ── Payment Status Badge HTML ────────────────────────────────
function payment_status_badge(string $status): string {
    $cfg = match(strtolower($status)) {
        'paid'                 => ['✅ Payment Successful', '#d4f8e8', '#166534', '#a8dfc1'],
        'cod'                  => ['💵 Cash on Delivery',  '#fff3cd', '#856404', '#ffc107'],
        'failed'               => ['❌ Payment Failed',    '#fde8e8', '#c0392b', '#f5c6c6'],
        'pending_verification' => ['🔍 UPI Under Review',  '#e3f2fd', '#1565C0', '#90CAF9'],
        'pending'              => ['⏳ Awaiting Payment',  '#f3e5f5', '#7B2D8B', '#CE93D8'],
        default                => ['📦 ' . ucfirst($status), '#f0f0f0', '#555', '#ccc'],
    };
    [$label, $bg, $color, $border] = $cfg;
    return "<span style=\"background:{$bg};color:{$color};border:1px solid {$border};
                          border-radius:50px;padding:.25rem .85rem;font-size:.78rem;
                          font-weight:700;white-space:nowrap\">{$label}</span>";
}

// ── Log Payment Event ────────────────────────────────────────
function log_payment_event(
    int    $orderId,
    string $event,
    string $method  = '',
    float  $amount  = 0,
    string $ref     = '',
    string $details = ''
): void {
    try {
        $pdo  = getDB();
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = $pdo->prepare("
            INSERT INTO payment_logs (order_id, event, method, amount, gateway_ref, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$orderId, $event, $method, $amount, $ref, $details, $ip]);
    } catch (Exception $e) {
        // Log silently — never crash the payment flow
        error_log('[CakeCraft] payment_log error: ' . $e->getMessage());
    }
}

// ── Save Order with Payment Method ──────────────────────────
// Drop-in replacement for the saveOrder() function in checkout.php
function saveOrderWithMethod(array $data, string $status, string $method, ?string $rpOrderId = null): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO orders
            (user_id, user_name, user_email, user_phone, user_address,
             total_amount, payment_status, payment_method, razorpay_order_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['user_id'], $data['name'],  $data['email'],
        $data['phone'],   $data['address'], $data['total'],
        $status, $method, $rpOrderId
    ]);
    $orderId = (int)$pdo->lastInsertId();

    // Save order items
    $stmtItem = $pdo->prepare(
        "INSERT INTO order_items (order_id, product_id, name, weight, quantity, price)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($_SESSION['cart'] as $cartKey => $item) {
        $pid    = $item['product_id'] ?? (int)explode('_', $cartKey)[0];
        $weight = $item['weight'] ?? '500g';
        $stmtItem->execute([$orderId, $pid, $item['name'], $weight, $item['quantity'], $item['price']]);
    }

    // Log initiation
    log_payment_event($orderId, 'initiated', $method, $data['total'], $rpOrderId ?? '');

    return $orderId;
}

// ── Mark Order Paid ──────────────────────────────────────────
function markOrderPaid(int $orderId, string $paymentId, string $txnId = ''): void {
    $pdo = getDB();
    $pdo->prepare("
        UPDATE orders
        SET payment_status      = 'paid',
            razorpay_payment_id = ?,
            transaction_id      = ?
        WHERE id = ?
    ")->execute([$paymentId, $txnId ?: $paymentId, $orderId]);

    $order = $pdo->prepare("SELECT payment_method, total_amount FROM orders WHERE id = ?")->execute([$orderId])
           ? (function() use ($pdo, $orderId) { $s = $pdo->prepare("SELECT payment_method, total_amount FROM orders WHERE id = ?"); $s->execute([$orderId]); return $s->fetch(); })()
           : [];

    log_payment_event($orderId, 'success', $order['payment_method'] ?? '', (float)($order['total_amount'] ?? 0), $paymentId);
}

// ── Mark Order Failed ────────────────────────────────────────
function markOrderFailed(int $orderId, string $reason = ''): void {
    $pdo = getDB();
    $pdo->prepare("
        UPDATE orders
        SET payment_status   = 'failed',
            failed_reason    = ?,
            payment_attempts = payment_attempts + 1
        WHERE id = ?
    ")->execute([$reason, $orderId]);
    log_payment_event($orderId, 'failed', '', 0, '', $reason);
}
