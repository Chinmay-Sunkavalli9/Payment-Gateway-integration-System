<?php
// payment-failed.php  [NEW]
// Called via form POST from Razorpay's payment.failed JS handler.
// Marks the order as failed in DB and shows a clear error page.
require_once 'config/db.php';
require_once 'includes/payment-helper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbOrderId  = (int)($_POST['db_order_id'] ?? 0);
    $errorDesc  = htmlspecialchars(substr($_POST['error_desc'] ?? 'Payment declined', 0, 200));
    $errorCode  = htmlspecialchars(substr($_POST['error_code'] ?? '', 0, 50));
    $reason     = $errorCode ? "$errorCode: $errorDesc" : $errorDesc;

    if ($dbOrderId > 0) {
        markOrderFailed($dbOrderId, $reason);
    }

    $_SESSION['payment_failed'] = [
        'order_id' => $dbOrderId,
        'reason'   => $reason,
    ];
}

$failed = $_SESSION['payment_failed'] ?? null;
unset($_SESSION['payment_failed']);

$pageTitle = 'Payment Failed – CakeCraft';
include 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div style="max-width:560px;margin:3rem auto;text-align:center">
            <div style="background:#fff;border-radius:24px;padding:3rem 2rem;
                        box-shadow:var(--shadow-lg);border-top:5px solid #c0392b">

                <div style="font-size:4rem;margin-bottom:1rem;animation:shake .5s ease">❌</div>

                <h2 style="color:#c0392b;font-size:1.8rem;margin-bottom:.75rem">
                    Payment Failed
                </h2>

                <p style="color:var(--text-lt);margin-bottom:1rem">
                    Your payment could not be processed. No money has been deducted.
                </p>

                <?php if ($failed && !empty($failed['reason'])): ?>
                <div style="background:#fde8e8;border:1px solid #f5c6c6;border-radius:10px;
                            padding:.85rem 1rem;margin:1rem 0;font-size:.88rem;color:#c0392b;text-align:left">
                    <strong>Reason:</strong> <?= htmlspecialchars($failed['reason']) ?>
                </div>
                <?php endif; ?>

                <?php if ($failed && !empty($failed['order_id'])): ?>
                <div style="background:#fafafa;border-radius:10px;padding:.75rem;
                            margin-bottom:1.5rem;font-size:.85rem;color:var(--text-lt)">
                    Order Reference: <strong>#<?= $failed['order_id'] ?></strong>
                    (status: failed — you will not be charged)
                </div>
                <?php endif; ?>

                <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
                    <a href="cart.php" class="btn btn-primary">🔄 Retry Payment</a>
                    <a href="my-orders.php" class="btn btn-outline">📋 My Orders</a>
                    <a href="index.php" class="btn btn-dark">🏠 Home</a>
                </div>

                <p style="margin-top:1.5rem;font-size:.8rem;color:var(--text-lt)">
                    If money was deducted, contact us at
                    <a href="mailto:hello@cakecraft.in" style="color:var(--pink)">hello@cakecraft.in</a>
                    with your Order ID.
                </p>
            </div>
        </div>
    </div>
</section>

<style>
@keyframes shake {
    0%,100% { transform:translateX(0); }
    25%      { transform:translateX(-8px); }
    75%      { transform:translateX(8px); }
}
</style>

<?php include 'includes/footer.php'; ?>
