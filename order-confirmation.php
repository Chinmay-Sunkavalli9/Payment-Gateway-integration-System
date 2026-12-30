<?php
// order-confirmation.php – Success Page
// Displayed after Razorpay verifies a successful payment.
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Guard: must arrive here via successful payment flow
if (empty($_SESSION['order_confirmed'])) {
    header('Location: index.php');
    exit;
}

$confirmed = $_SESSION['order_confirmed'];
unset($_SESSION['order_confirmed']); // consume so it can't be replayed

// Fetch order from DB for display
$order = null;
$items = [];
if ($confirmed['order_id']) {
    $pdo   = getDB();
    $order = $pdo->prepare("SELECT * FROM orders WHERE id = ?")->execute([$confirmed['order_id']]) ?
             $pdo->prepare("SELECT * FROM orders WHERE id = ?") : null;

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$confirmed['order_id']]);
    $order = $stmt->fetch();

    $stmt2 = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt2->execute([$confirmed['order_id']]);
    $items = $stmt2->fetchAll();
}

$pageTitle = 'Order Confirmed! – CakeCraft';
include 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="confirmation-box">
            <div class="confirmation-icon">🎉</div>
            <h2>Order Placed Successfully!</h2>
            <p>Thank you<?= $order ? ', <strong>' . htmlspecialchars($order['user_name']) . '</strong>' : '' ?>!
               Your cakes are being baked fresh and will be delivered soon.</p>
            <p>A confirmation email has been sent to
               <strong><?= $order ? htmlspecialchars($order['user_email']) : 'your inbox' ?></strong>.</p>

            <?php if ($order): ?>
            <div class="order-meta">
                <p>📋 <strong>Order ID:</strong> #<?= $order['id'] ?></p>
                <p>💳 <strong>Payment ID:</strong> <?= htmlspecialchars($confirmed['payment_id']) ?></p>
                <p>💰 <strong>Amount Paid:</strong> ₹<?= number_format($order['total_amount'], 0) ?></p>
                <p>📞 <strong>Phone:</strong> <?= htmlspecialchars($order['user_phone']) ?></p>
                <p>📍 <strong>Delivery To:</strong> <?= nl2br(htmlspecialchars($order['user_address'])) ?></p>
                <p>✅ <strong>Status:</strong> <span style="color:green;font-weight:700;">Payment Confirmed</span></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($items)): ?>
            <div style="text-align:left;margin-bottom:1.5rem;">
                <h4 style="margin-bottom:.75rem;font-size:1rem;">Order Summary</h4>
                <?php foreach ($items as $item): ?>
                <div style="display:flex;justify-content:space-between;padding:.4rem 0;border-bottom:1px dashed var(--cream-2);font-size:.9rem;">
                    <span><?= htmlspecialchars($item['name']) ?> × <?= $item['quantity'] ?></span>
                    <span>₹<?= number_format($item['price'] * $item['quantity'], 0) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
                <a href="products.php" class="btn btn-primary">🎂 Order More Cakes</a>
                <a href="index.php"    class="btn btn-outline">🏠 Back to Home</a>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
