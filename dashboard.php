<?php
// dashboard.php  [NEW] – User Account Dashboard
require_once 'config/db.php';
require_once 'includes/guards.php';
requireUser(); // user only

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$phone  = $_SESSION['user_phone'] ?? '';

// Fetch user profile
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

// Fetch this user's orders (by user_id OR phone fallback)
$orderStmt = $pdo->prepare("
    SELECT * FROM orders
    WHERE user_id = ? OR user_phone = ?
    ORDER BY created_at DESC
");
$orderStmt->execute([$userId, $phone]);
$orders = $orderStmt->fetchAll();

// De-duplicate
$seen = []; $uniqueOrders = [];
foreach ($orders as $o) {
    if (!isset($seen[$o['id']])) { $seen[$o['id']] = true; $uniqueOrders[] = $o; }
}
$orders = $uniqueOrders;

// Stats
$totalOrders   = count($orders);
$totalSpent    = array_sum(array_column(
    array_filter($orders, fn($o) => in_array($o['payment_status'], ['paid','COD'])),
    'total_amount'
));
$pendingOrders = count(array_filter($orders, fn($o) => $o['payment_status'] === 'pending'));

$pageTitle = 'My Account – CakeCraft';
include 'includes/header.php';
?>

<style>
/* ── Dashboard-specific styles ─────────────────────────────── */
.dash-hero {
    background: linear-gradient(135deg, #4A1942 0%, #7B2D8B 60%, #FF6B9D 100%);
    padding: 3rem 2.5rem;
    color: #fff;
    position: relative;
    overflow: hidden;
}
.dash-hero::before {
    content: '';
    position: absolute; inset: 0;
    background-image: radial-gradient(circle, rgba(255,255,255,.05) 1px, transparent 1px);
    background-size: 28px 28px;
}
.dash-hero-inner {
    position: relative;
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    gap: 2rem;
    flex-wrap: wrap;
}
.dash-avatar {
    width: 80px; height: 80px;
    border-radius: 50%;
    background: rgba(255,255,255,.2);
    border: 3px solid rgba(255,255,255,.4);
    display: flex; align-items: center; justify-content: center;
    font-size: 2.2rem;
    flex-shrink: 0;
}
.dash-hero h1 { color: #fff; font-size: 1.8rem; margin-bottom: .2rem; }
.dash-hero p  { color: rgba(255,255,255,.75); font-size: .95rem; }

/* Stat cards */
.dash-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 1.25rem;
    margin-bottom: 2rem;
}
.dash-stat {
    background: var(--white);
    border-radius: 16px;
    padding: 1.5rem;
    text-align: center;
    box-shadow: var(--shadow-card);
    border-top: 3px solid var(--pink);
    transition: var(--transition);
}
.dash-stat:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
.dash-stat-num {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    font-weight: 700;
    color: var(--choc);
    display: block;
}
.dash-stat-lbl { font-size: .82rem; color: var(--text-lt); font-weight: 600; margin-top: .25rem; }

/* Profile card */
.profile-card {
    background: var(--white);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: var(--shadow-card);
    border: 1px solid var(--pink-lt);
    margin-bottom: 2rem;
}
.profile-card h3 { font-size: 1.2rem; margin-bottom: 1.25rem; padding-bottom: .75rem; border-bottom: 2px solid var(--pink-lt); }
.profile-row {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: .75rem 0;
    border-bottom: 1px dashed #fce4ec;
    font-size: .95rem;
}
.profile-row:last-child { border-bottom: none; }
.profile-icon {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: var(--pink-pale);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}
.profile-label { font-weight: 700; color: var(--choc); font-size: .82rem; margin-bottom: .1rem; }
.profile-value { color: var(--text); font-size: .93rem; }

/* Orders table */
.orders-card {
    background: var(--white);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: var(--shadow-card);
    border: 1px solid var(--pink-lt);
}
.orders-card h3 { font-size: 1.2rem; margin-bottom: 1.25rem; padding-bottom: .75rem; border-bottom: 2px solid var(--pink-lt); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; }

/* Order rows (mobile-friendly card style) */
.order-item {
    display: grid;
    grid-template-columns: auto 1fr auto auto;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    border-radius: 14px;
    border: 1px solid #fce4ec;
    margin-bottom: .85rem;
    transition: var(--transition);
    background: var(--off-white);
}
.order-item:hover { background: var(--pink-pale); border-color: var(--pink-lt); }
.order-num {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 1.05rem;
    color: var(--choc);
}
.order-date { font-size: .8rem; color: var(--text-lt); margin-top: .15rem; }
.order-amount {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--choc);
    text-align: right;
}
.order-method { font-size: .75rem; color: var(--text-lt); margin-top: .15rem; text-align: right; }

@media (max-width: 560px) {
    .order-item { grid-template-columns: 1fr 1fr; }
    .dash-hero { padding: 2rem 1.25rem; }
}
</style>

<!-- ── Hero Banner ──────────────────────────────────────────── -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div class="dash-avatar">👤</div>
        <div>
            <h1>Hello, <?= htmlspecialchars(explode(' ', $user['name'] ?? $userName)[0]) ?>! 👋</h1>
            <p>Welcome to your CakeCraft account &middot; Member since <?= date('M Y', strtotime($user['created_at'] ?? 'now')) ?></p>
        </div>
        <div style="margin-left:auto">
            <a href="products.php" class="btn btn-primary">🎂 Order Cakes</a>
        </div>
    </div>
</div>

<section class="section">
    <div class="container">

        <!-- ── Stat Cards ── -->
        <div class="dash-stats">
            <div class="dash-stat">
                <span class="dash-stat-num"><?= $totalOrders ?></span>
                <div class="dash-stat-lbl">📦 Total Orders</div>
            </div>
            <div class="dash-stat" style="border-color:#27AE60">
                <span class="dash-stat-num">₹<?= number_format($totalSpent, 0) ?></span>
                <div class="dash-stat-lbl">💰 Total Spent</div>
            </div>
            <div class="dash-stat" style="border-color:#F39C12">
                <span class="dash-stat-num"><?= $pendingOrders ?></span>
                <div class="dash-stat-lbl">⏳ Pending</div>
            </div>
            <div class="dash-stat" style="border-color:#7B2D8B">
                <span class="dash-stat-num">
                    <?php
                    $cartItems = !empty($_SESSION['cart'])
                        ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
                    echo $cartItems;
                    ?>
                </span>
                <div class="dash-stat-lbl">🛒 In Cart</div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:320px 1fr;gap:2rem;align-items:start">

            <!-- ── Profile Card ── -->
            <div>
                <div class="profile-card">
                    <h3>👤 My Profile</h3>

                    <div class="profile-row">
                        <div class="profile-icon">🙍</div>
                        <div>
                            <div class="profile-label">Full Name</div>
                            <div class="profile-value"><?= htmlspecialchars($user['name'] ?? '—') ?></div>
                        </div>
                    </div>

                    <div class="profile-row">
                        <div class="profile-icon">📱</div>
                        <div>
                            <div class="profile-label">Mobile Number</div>
                            <div class="profile-value"><?= htmlspecialchars($user['phone'] ?? '—') ?></div>
                        </div>
                    </div>

                    <div class="profile-row">
                        <div class="profile-icon">🎭</div>
                        <div>
                            <div class="profile-label">Account Type</div>
                            <div class="profile-value">
                                <span style="background:var(--pink-pale);color:var(--pink-d);border-radius:50px;padding:.2rem .7rem;font-size:.82rem;font-weight:700">
                                    Customer
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="profile-row">
                        <div class="profile-icon">📅</div>
                        <div>
                            <div class="profile-label">Member Since</div>
                            <div class="profile-value">
                                <?= date('d M Y', strtotime($user['created_at'] ?? 'now')) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick actions -->
                <div class="profile-card">
                    <h3>⚡ Quick Actions</h3>
                    <div style="display:flex;flex-direction:column;gap:.65rem">
                        <a href="products.php" class="btn btn-primary w-full" style="justify-content:center">
                            🎂 Browse Cakes
                        </a>
                        <a href="cart.php" class="btn btn-outline w-full" style="justify-content:center">
                            🛒 View Cart
                            <?php if ($cartItems > 0): ?>
                                <span class="cart-badge" style="position:static;margin-left:.25rem"><?= $cartItems ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="orders.php" class="btn btn-dark w-full" style="justify-content:center">
                            📋 All My Orders
                        </a>
                    </div>
                </div>
            </div>

            <!-- ── Orders Section ── -->
            <div class="orders-card">
                <h3>
                    <span>📦 Recent Orders</span>
                    <?php if ($totalOrders > 5): ?>
                    <a href="orders.php" style="font-family:'Nunito',sans-serif;font-size:.85rem;font-weight:600;color:var(--pink)">View All →</a>
                    <?php endif; ?>
                </h3>

                <?php if (empty($orders)): ?>
                <div style="text-align:center;padding:3rem 1rem">
                    <div style="font-size:3.5rem;margin-bottom:1rem">🛍</div>
                    <h4 style="color:var(--choc);margin-bottom:.5rem">No orders yet</h4>
                    <p style="color:var(--text-lt);font-size:.9rem;margin-bottom:1.5rem">
                        You haven't placed any orders. Browse our freshly baked cakes!
                    </p>
                    <a href="products.php" class="btn btn-primary">🎂 Browse Cakes</a>
                </div>

                <?php else:
                    // Show latest 8 orders on dashboard
                    $displayOrders = array_slice($orders, 0, 8);
                    foreach ($displayOrders as $o):

                        // Status badge
                        $badgeStyle = match($o['payment_status']) {
                            'paid'                 => 'background:#d4f8e8;color:#1e7e34',
                            'COD','cod'            => 'background:#fff3cd;color:#856404',
                            'failed'               => 'background:#fde8e8;color:#c0392b',
                            'pending_verification' => 'background:#e3f2fd;color:#1565C0',
                            default                => 'background:#f3e5f5;color:#7B2D8B',
                        };
                        $statusLabel = match($o['payment_status']) {
                            'paid'                 => '✅ Paid',
                            'COD','cod'            => '💵 COD',
                            'failed'               => '❌ Failed',
                            'pending_verification' => '🔍 UPI Verify',
                            'pending'              => '🔐 Pay Later',
                            default                => ucfirst($o['payment_status']),
                        };

                        // Detect payment method
                        $methodIcon = '💳';
                        if ($o['payment_status'] === 'COD' || $o['payment_status'] === 'cod') $methodIcon = '💵';
                        elseif (str_contains($o['razorpay_payment_id'] ?? '', 'UPI_TXN:'))     $methodIcon = '📱';
                ?>
                <div class="order-item">
                    <!-- Order ID + Date -->
                    <div>
                        <div class="order-num">#<?= $o['id'] ?></div>
                        <div class="order-date">
                            <?= date('d M Y', strtotime($o['created_at'])) ?><br>
                            <?= date('h:i A', strtotime($o['created_at'])) ?>
                        </div>
                    </div>

                    <!-- Address snippet -->
                    <div style="font-size:.84rem;color:var(--text-lt);overflow:hidden">
                        <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:220px">
                            📍 <?= htmlspecialchars($o['user_address']) ?>
                        </div>
                        <div style="margin-top:.2rem"><?= $methodIcon ?> <?= $o['user_name'] ?></div>
                    </div>

                    <!-- Amount -->
                    <div>
                        <div class="order-amount">₹<?= number_format($o['total_amount'], 0) ?></div>
                        <div class="order-method"><?= $methodIcon ?> <?= strtoupper($o['payment_status']) === 'COD' ? 'Cash' : 'Online' ?></div>
                    </div>

                    <!-- Status + View -->
                    <div style="text-align:right">
                        <div style="<?= $badgeStyle ?>;border-radius:50px;padding:.25rem .75rem;font-size:.75rem;font-weight:700;margin-bottom:.4rem;white-space:nowrap">
                            <?= $statusLabel ?>
                        </div>
                        <a href="success.php?order_id=<?= $o['id'] ?>"
                           style="font-size:.78rem;color:var(--pink);font-weight:600">
                            View →
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if ($totalOrders > 8): ?>
                <div style="text-align:center;padding-top:.5rem">
                    <a href="orders.php" class="btn btn-outline btn-sm">
                        View All <?= $totalOrders ?> Orders →
                    </a>
                </div>
                <?php endif; ?>

                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
