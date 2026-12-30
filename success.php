<?php
// success.php  [NEW] – Order success page
// This page is shown after any successful payment/order placement.
// Works with both: Razorpay verified flow AND simulated payment flow.
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Support two session keys for compatibility:
// 1. order_confirmed  → set by payment-verify.php (Razorpay)
// 2. order_placed     → set by simulated/demo checkout flow
$confirmed = $_SESSION['order_confirmed'] ?? $_SESSION['order_placed'] ?? null;

// If arriving with an order_id GET param (fallback)
$orderId = null;
if ($confirmed) {
    $orderId = $confirmed['order_id'] ?? null;
    unset($_SESSION['order_confirmed'], $_SESSION['order_placed']);
} elseif (!empty($_GET['order_id'])) {
    $orderId = (int)$_GET['order_id'];
}

// Nothing to show → go home
if (!$orderId) {
    header('Location: index.php');
    exit;
}

// Fetch order and items from DB
$pdo   = getDB();
$stmtO = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmtO->execute([$orderId]);
$order = $stmtO->fetch();

$items = [];
if ($order) {
    $stmtI = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmtI->execute([$orderId]);
    $items = $stmtI->fetchAll();
}

$pageTitle = 'Order Confirmed! – CakeCraft';
include 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="confirmation-box">

            <span class="confirmation-icon">🎉</span>

            <h2>Order Placed Successfully!</h2>

            <p>
                <?php if ($order): ?>
                    Thank you, <strong><?= htmlspecialchars($order['user_name']) ?></strong>!
                    Your cakes are being baked fresh and will be delivered to you soon.
                <?php else: ?>
                    Your order has been placed successfully!
                <?php endif; ?>
            </p>

            <?php if ($order): ?>
            <!-- Order Meta -->
            <div class="order-meta">
                <p>📋 <strong>Order ID:</strong> #<?= $order['id'] ?></p>
                <?php if (!empty($confirmed['payment_id'])): ?>
                <p>💳 <strong>Payment ID:</strong> <?= htmlspecialchars($confirmed['payment_id']) ?></p>
                <?php endif; ?>
                <p>💰 <strong>Amount Paid:</strong> ₹<?= number_format($order['total_amount'], 0) ?></p>
                <p>📞 <strong>Phone:</strong> <?= htmlspecialchars($order['user_phone']) ?></p>
                <p>📍 <strong>Deliver To:</strong> <?= nl2br(htmlspecialchars($order['user_address'])) ?></p>
                <p>✅ <strong>Status:</strong>
                    <?php
                    $statusColor = match($order['payment_status']) {
                        'paid'                 => '#27AE60',
                        'COD'                  => '#D68910',
                        'pending_verification' => '#1565C0',
                        'pending'              => '#7B2D8B',
                        default                => '#FF6B9D'
                    };
                    $statusText = match($order['payment_status']) {
                        'paid'                 => '✅ Payment Confirmed',
                        'COD'                  => '💵 Cash on Delivery — Pay when order arrives',
                        'pending_verification' => '🔍 UPI Payment Under Verification',
                        'pending'              => '🔐 Pay Later — OTP Verified, Payment Pending',
                        default                => '📦 Order Placed'
                    };
                    ?>
                    <span style="font-weight:700;color:<?= $statusColor ?>">
                        <?= $statusText ?>
                    </span>
                </p>
                <p>🕐 <strong>Placed At:</strong> <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></p>
            </div>

            <!-- Order Items Summary -->
            <?php if (!empty($items)): ?>
            <div style="text-align:left;margin-bottom:1.75rem">
                <h4 style="margin-bottom:.85rem;font-size:1rem;color:var(--choc)">🛒 Items Ordered</h4>
                <?php
                $subtotal = 0;
                foreach ($items as $item):
                    $lineTotal = $item['price'] * $item['quantity'];
                    $subtotal += $lineTotal;
                ?>
                <div style="display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px dashed #fce4ec;font-size:.92rem">
                    <span><?= htmlspecialchars($item['name']) ?>
                        <?php if (!empty($item['weight'])): ?>
                        <span style="font-size:.72rem;background:var(--pink-pale);color:var(--pink-d);border-radius:50px;padding:.1rem .45rem;font-weight:700;margin-left:.2rem"><?= htmlspecialchars($item['weight']) ?></span>
                        <?php endif; ?>
                        × <?= $item['quantity'] ?></span>
                    <span style="font-weight:700">₹<?= number_format($lineTotal, 0) ?></span>
                </div>
                <?php endforeach; ?>
                <div style="display:flex;justify-content:space-between;padding:.6rem 0;font-weight:700;font-size:1.05rem;color:var(--pink-d)">
                    <span>Total Paid</span>
                    <span>₹<?= number_format($order['total_amount'], 0) ?></span>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;margin-top:.5rem">
                <a href="products.php" class="btn btn-primary">🎂 Order More Cakes</a>
                <a href="orders.php"   class="btn btn-outline">📋 My Orders</a>
                <a href="index.php"    class="btn btn-dark">🏠 Home</a>
            </div>

            <p style="margin-top:1.75rem;font-size:.83rem;color:var(--text-lt)">
                📧 A confirmation has been sent to <strong><?= htmlspecialchars($order['user_email'] ?? '') ?></strong>
            </p>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
