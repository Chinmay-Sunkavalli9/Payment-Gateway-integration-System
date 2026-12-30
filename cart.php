<?php
// cart.php  [FIXED] – Output buffering prevents PHP warnings breaking JSON
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/guards.php';
requireUser(); // blocks guests AND admin
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];


// ── Totals ────────────────────────────────────────────────────
$subtotal    = 0;
$deliveryFee = 50;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$total = $subtotal + ($subtotal > 0 ? $deliveryFee : 0);

$pageTitle = 'Your Cart – CakeCraft';
include 'includes/header.php';
?>

<div class="page-banner">
    <h1>🛒 Your Cart</h1>
    <p>Review your order before proceeding to checkout.</p>
</div>

<section class="section">
    <div class="container">
        <?php if (empty($_SESSION['cart'])): ?>
        <div class="empty-state">
            <span class="empty-icon">🛒</span>
            <h3>Your cart is empty</h3>
            <p>Looks like you haven't added any cakes yet. Go ahead — treat yourself!</p>
            <a href="products.php" class="btn btn-primary">Browse Cakes</a>
        </div>

        <?php else: ?>
<div style="
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 2rem;
    align-items: start;
">

    <!-- ── LEFT: Cart Items ── -->
    <div class="cart-items">
        <h3 style="font-size:1.3rem;margin-bottom:1.25rem;padding-bottom:.75rem;
                   border-bottom:2px solid var(--pink-lt)">
            Cart Items (<?= count($_SESSION['cart']) ?>)
        </h3>

        <?php foreach ($_SESSION['cart'] as $cartKey => $item):
            // Image fix — correct field name and path
            $imgPath = !empty($item['image'])
                       ? trim($item['image'])
                       : '';
            $hasImg  = !empty($imgPath);
            $emoji   = htmlspecialchars($item['emoji'] ?? '🎂');
            $color1  = htmlspecialchars($item['color'] ?? '#FF6B9D');
            $name    = htmlspecialchars($item['name']  ?? 'Cake');
            $weight  = htmlspecialchars($item['weight'] ?? '500g');
            $price   = (float)($item['price']    ?? 0);
            $qty     = (int)($item['quantity']   ?? 1);
            $encKey  = htmlspecialchars($cartKey);
        ?>
        <div class="cart-item" id="cart-row-<?= $encKey ?>">

            <!-- Image -->
            <div style="
                width:70px; height:70px; border-radius:12px;
                overflow:hidden; flex-shrink:0; position:relative;
                background:linear-gradient(135deg,<?= $color1 ?>22,<?= $color1 ?>55);
                display:flex; align-items:center; justify-content:center;">

                <?php if ($hasImg): ?>
                    <img src="<?= htmlspecialchars($imgPath) ?>"
                         alt="<?= $name ?>"
                         style="width:100%;height:100%;object-fit:cover;display:block"
                         onerror="this.style.display='none';
                                  this.nextElementSibling.style.display='flex'">
                    <div style="display:none;position:absolute;inset:0;
                                align-items:center;justify-content:center;font-size:1.8rem">
                        <?= $emoji ?>
                    </div>
                <?php else: ?>
                    <span style="font-size:1.8rem"><?= $emoji ?></span>
                <?php endif; ?>
            </div>

            <!-- Info -->
            <div class="cart-item-info" style="flex:1">
                <div class="cart-item-name"><?= $name ?></div>
                <div style="display:inline-block;background:var(--pink-pale);
                            color:var(--pink-d);border-radius:50px;
                            padding:.15rem .6rem;font-size:.75rem;font-weight:700">
                    ⚖ <?= $weight ?>
                </div>
                <div class="cart-item-price">₹<?= number_format($price, 0) ?> each</div>
            </div>

            <!-- Qty -->
            <div class="qty-control">
                <button class="qty-btn" onclick="updateQty('<?= $encKey ?>', -1)">−</button>
                <span class="qty-display" id="qty-<?= $encKey ?>"><?= $qty ?></span>
                <button class="qty-btn" onclick="updateQty('<?= $encKey ?>',  1)">+</button>
            </div>

            <div class="cart-item-total">₹<?= number_format($price * $qty, 0) ?></div>

            <button class="remove-btn" onclick="removeItem('<?= $encKey ?>')" title="Remove">✕</button>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ── RIGHT: Order Summary ── -->
    <div class="cart-summary" style="position:sticky;top:90px">
        <h3>Order Summary</h3>

        <?php foreach ($_SESSION['cart'] as $cartKey => $item): ?>
        <div style="display:flex;justify-content:space-between;
                    font-size:.85rem;padding:.3rem 0;
                    border-bottom:1px dashed #fce4ec;color:var(--text-lt)">
            <span><?= htmlspecialchars($item['name'] ?? '') ?>
                  (<?= htmlspecialchars($item['weight'] ?? '') ?>)
                  ×<?= (int)($item['quantity'] ?? 1) ?>
            </span>
            <span style="font-weight:700">
                ₹<?= number_format((float)($item['price'] ?? 0) * (int)($item['quantity'] ?? 1), 0) ?>
            </span>
        </div>
        <?php endforeach; ?>

        <div class="summary-row mt-2">
            <span>Subtotal</span>
            <span>₹<?= number_format($subtotal, 0) ?></span>
        </div>
        <div class="summary-row">
            <span>Delivery</span>
            <span>₹<?= number_format($deliveryFee, 0) ?></span>
        </div>
        <div class="summary-row total">
            <span>Total</span>
            <span>₹<?= number_format($total, 0) ?></span>
        </div>

        <a href="checkout.php" class="btn btn-primary w-full mt-3"
           style="justify-content:center">
            Proceed to Checkout →
        </a>
        <a href="products.php" class="btn btn-outline w-full mt-2"
           style="justify-content:center">
            ← Continue Shopping
        </a>
    </div>

</div><!-- /grid -->

<!-- Responsive: stack on mobile -->
<style>
@media (max-width: 800px) {
    .cart-items + div { position: static !important; }
    div[style*="grid-template-columns: 1fr 340px"] {
        display: flex !important;
        flex-direction: column !important;
    }
}
</style>

<?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
