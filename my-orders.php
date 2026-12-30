<?php
// my-orders.php  [NEW] – User Payment & Order History
// Replaces the basic orders.php with a full payment-tracking view
require_once 'config/db.php';
require_once 'includes/guards.php';
require_once 'includes/payment-helper.php';
requireLogin();

$pdo    = getDB();
// Replace your orders query with this — fetches by user_id AND phone fallback
$userId = (int)($_SESSION['user_id'] ?? 0);
$phone  = $_SESSION['user_phone'] ?? '';

$stmt = $pdo->prepare("
    SELECT o.*,
           COUNT(oi.id) AS item_count
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.user_id = ?
       OR o.user_phone = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute([$userId, $phone]);
$rawOrders = $stmt->fetchAll();

// De-duplicate (same order matched both conditions)
$seen = []; $orders = [];
foreach ($rawOrders as $o) {
    if (!isset($seen[$o['id']])) {
        $seen[$o['id']] = true;
        $orders[]       = $o;
    }
}

// Stats — count correctly
$totalOrders  = count($orders);
$totalSpent   = array_sum(array_column(
    array_filter($orders, fn($o) => in_array($o['payment_status'], ['paid','COD','cod'])),
    'total_amount'
));
$failedCount  = count(array_filter($orders, fn($o) => $o['payment_status'] === 'failed'));
$pendingCount = count(array_filter($orders, fn($o) =>
    in_array($o['payment_status'], ['pending','pending_verification'])
));
$pageTitle = 'My Orders – CakeCraft';
include 'includes/header.php';
?>

<style>
/* ── Payment History styles ── */
.orders-page { max-width: 1100px; margin: 0 auto; padding: 2rem 1.5rem; }

/* Stats strip */
.stats-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}
.stat-box {
    background: var(--white);
    border-radius: 14px;
    padding: 1.25rem;
    text-align: center;
    box-shadow: var(--shadow-card);
    border-top: 3px solid var(--pink);
    transition: var(--transition);
}
.stat-box:hover { transform: translateY(-3px); box-shadow: var(--shadow); }
.stat-num { font-family: 'Playfair Display', serif; font-size: 1.9rem; font-weight: 700; color: var(--choc); }
.stat-lbl { font-size: .8rem; color: var(--text-lt); font-weight: 600; margin-top: .2rem; }

/* Order cards */
.order-card {
    background: var(--white);
    border-radius: 16px;
    border: 1px solid #fce4ec;
    margin-bottom: 1.1rem;
    overflow: hidden;
    box-shadow: var(--shadow-card);
    transition: var(--transition);
}
.order-card:hover { box-shadow: var(--shadow); border-color: var(--pink-lt); }

.order-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.35rem;
    background: var(--pink-pale);
    border-bottom: 1px solid #fce4ec;
    flex-wrap: wrap;
    gap: .5rem;
}
.order-id { font-family: 'Playfair Display', serif; font-weight: 700; font-size: 1rem; color: var(--choc); }
.order-date { font-size: .8rem; color: var(--text-lt); }

.order-card-body {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto;
    gap: 1rem;
    align-items: center;
    padding: 1rem 1.35rem;
}
@media (max-width: 640px) { .order-card-body { grid-template-columns: 1fr 1fr; } }

.order-detail-lbl { font-size: .75rem; color: var(--text-lt); font-weight: 700; text-transform: uppercase; letter-spacing: .5px; margin-bottom: .2rem; }
.order-detail-val { font-size: .95rem; font-weight: 600; color: var(--choc); }

/* Failed card accent */
.order-card.failed { border-color: #f5c6c6; }
.order-card.failed .order-card-header { background: #fde8e8; }

/* Retry button */
.btn-retry {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .5rem 1.1rem;
    border-radius: 50px;
    background: linear-gradient(135deg, #c0392b, #e74c3c);
    color: #fff;
    font-family: 'Nunito', sans-serif;
    font-weight: 700; font-size: .85rem;
    border: none; cursor: pointer;
    text-decoration: none;
    transition: var(--transition);
}
.btn-retry:hover { transform: translateY(-2px); box-shadow: 0 4px 14px rgba(192,57,43,.35); }

/* Items list inside card */
.order-items-list { padding: 0 1.35rem 1rem; }
.order-item-row {
    display: flex; justify-content: space-between;
    font-size: .87rem; padding: .3rem 0;
    border-bottom: 1px dashed #fce4ec; color: var(--text-lt);
}
.order-item-row:last-child { border-bottom: none; }

/* Filter bar */
.filter-bar {
    display: flex; gap: .75rem; align-items: center;
    flex-wrap: wrap; margin-bottom: 1.5rem;
}
.filter-btn {
    padding: .4rem 1rem; border-radius: 50px;
    font-family: 'Nunito', sans-serif; font-weight: 600; font-size: .85rem;
    border: 2px solid var(--pink-lt); background: var(--white);
    color: var(--text-lt); cursor: pointer; transition: var(--transition);
}
.filter-btn:hover, .filter-btn.active { background: var(--pink); color: var(--white); border-color: var(--pink); }
</style>

<div class="page-banner">
    <h1>📋 My Orders & Payments</h1>
    <p>Track all your orders and payment status here.</p>
</div>

<div class="orders-page">

    <!-- Stats -->
    <div class="stats-strip">
        <div class="stat-box">
            <div class="stat-num"><?= $totalOrders ?></div>
            <div class="stat-lbl">📦 Total Orders</div>
        </div>
        <div class="stat-box" style="border-color:#166534">
            <div class="stat-num">₹<?= number_format($totalSpent, 0) ?></div>
            <div class="stat-lbl">💰 Total Spent</div>
        </div>
        <div class="stat-box" style="border-color:#c0392b">
            <div class="stat-num"><?= $failedCount ?></div>
            <div class="stat-lbl">❌ Failed</div>
        </div>
        <div class="stat-box" style="border-color:#7B2D8B">
            <div class="stat-num"><?= $pendingCount ?></div>
            <div class="stat-lbl">⏳ Pending</div>
        </div>
    </div>

    <!-- Filter buttons (JS-powered, no reload) -->
    <div class="filter-bar">
        <span style="font-weight:700;font-size:.9rem;color:var(--choc)">Filter:</span>
        <button class="filter-btn active" onclick="filterOrders('all', this)">All</button>
        <button class="filter-btn" onclick="filterOrders('paid', this)">✅ Paid</button>
        <button class="filter-btn" onclick="filterOrders('COD', this)">💵 COD</button>
        <button class="filter-btn" onclick="filterOrders('failed', this)">❌ Failed</button>
        <button class="filter-btn" onclick="filterOrders('pending', this)">⏳ Pending</button>
    </div>

    <?php if (empty($orders)): ?>
    <div style="text-align:center;padding:4rem 2rem">
        <div style="font-size:4rem;margin-bottom:1rem">📭</div>
        <h3>No orders yet</h3>
        <p style="color:var(--text-lt);margin:.5rem 0 1.5rem">Place your first order and it will show up here.</p>
        <a href="products.php" class="btn btn-primary">🎂 Browse Cakes</a>
    </div>

    <?php else: ?>
    <?php foreach ($orders as $o):
        // Determine payment method display
        $method  = $o['payment_method'] ?? '';
        if (!$method) {
            if ($o['payment_status'] === 'COD') $method = 'cod';
            elseif (str_contains($o['razorpay_payment_id'] ?? '', 'UPI_TXN:')) $method = 'upi';
            elseif (!empty($o['razorpay_order_id'])) $method = 'razorpay';
            else $method = 'paylater';
        }

        $isFailed  = $o['payment_status'] === 'failed';
        $isPending = in_array($o['payment_status'], ['pending','pending_verification']);

        // Fetch line items
        $stmtI = $pdo->prepare("SELECT name, weight, quantity, price FROM order_items WHERE order_id = ? LIMIT 5");
        $stmtI->execute([$o['id']]);
        $items = $stmtI->fetchAll();
    ?>
    <div class="order-card <?= $isFailed ? 'failed' : '' ?>"
         data-status="<?= htmlspecialchars($o['payment_status']) ?>">

        <!-- Header row -->
        <div class="order-card-header">
            <div>
                <span class="order-id">Order #<?= $o['id'] ?></span>
                <div class="order-date">
                    <?= date('d M Y, h:i A', strtotime($o['created_at'])) ?>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
                <?= payment_status_badge($o['payment_status']) ?>
                <!-- Retry button for failed payments -->
                <?php if ($isFailed): ?>
                <a href="cart.php" class="btn-retry">🔄 Retry Payment</a>
                <?php endif; ?>
                <?php
// Inside the foreach orders loop
// Find the status badge row and add this block:

$status = strtolower(trim($o['order_status'] ?? ''));

$cancelable = in_array($status, ['processing', 'pending', 'confirmed']);
?>

<!-- Cancel button (only for cancellable orders) -->
<?php if ($cancelable): ?>
<button onclick="cancelOrder(<?= $o['id'] ?>, this)"
        style="background:none;border:1.5px solid #c0392b;color:#c0392b;
               border-radius:50px;padding:.3rem .9rem;font-family:'Nunito',sans-serif;
               font-size:.8rem;font-weight:700;cursor:pointer;transition:all .2s"
        onmouseover="this.style.background='#c0392b';this.style.color='#fff'"
        onmouseout="this.style.background='none';this.style.color='#c0392b'">
    🚫 Cancel Order
</button>
<?php endif; ?>
                <!-- View details link -->
                <a href="success.php?order_id=<?= $o['id'] ?>"
                   style="font-size:.82rem;color:var(--pink);font-weight:700;text-decoration:none">
                    View Details →
                </a>
            </div>
        </div>

        <!-- Info grid -->
        <div class="order-card-body">
            <div>
                <div class="order-detail-lbl">Amount</div>
                <div class="order-detail-val" style="font-family:'Playfair Display',serif;font-size:1.15rem">
                    ₹<?= number_format($o['total_amount'], 0) ?>
                </div>
            </div>
            <div>
                <div class="order-detail-lbl">Payment Method</div>
                <div class="order-detail-val" style="font-size:.88rem">
                    <?= payment_method_label($method) ?>
                </div>
            </div>
            <div>
                <div class="order-detail-lbl">Transaction Ref</div>
                <div class="order-detail-val" style="font-size:.78rem;font-family:monospace;color:var(--text-lt)">
                    <?php
                    $ref = $o['transaction_id'] ?? $o['razorpay_payment_id'] ?? '';
                    $ref = str_replace('UPI_TXN:', '', $ref);
                    echo $ref ? htmlspecialchars(substr($ref, 0, 22)) . (strlen($ref) > 22 ? '…' : '') : '—';
                    ?>
                </div>
            </div>
            <div>
                <div class="order-detail-lbl">Items</div>
                <div class="order-detail-val"><?= (int)$o['item_count'] ?> cake<?= $o['item_count'] != 1 ? 's' : '' ?></div>
            </div>
        </div>

        <!-- Item list -->
        <?php if (!empty($items)): ?>
        <div class="order-items-list">
            <?php foreach ($items as $item): ?>
            <div class="order-item-row">
                <span>
                    <?= htmlspecialchars($item['name']) ?>
                    <?php if (!empty($item['weight'])): ?>
                    <span style="font-size:.72rem;background:var(--pink-pale);color:var(--pink-d);
                                 border-radius:50px;padding:.1rem .4rem;font-weight:700;margin-left:.2rem">
                        <?= htmlspecialchars($item['weight']) ?>
                    </span>
                    <?php endif; ?>
                    × <?= $item['quantity'] ?>
                </span>
                <span style="font-weight:700;color:var(--choc)">
                    ₹<?= number_format($item['price'] * $item['quantity'], 0) ?>
                </span>
            </div>
            <?php endforeach; ?>
            <?php if ($o['item_count'] > 5): ?>
            <div style="font-size:.78rem;color:var(--text-lt);padding-top:.3rem">
                + <?= $o['item_count'] - 5 ?> more item(s) —
                <a href="success.php?order_id=<?= $o['id'] ?>" style="color:var(--pink)">view all</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <!-- Add inside each order card body -->
<?php if (!empty($o['custom_message'])): ?>
<div style="font-size:.82rem;color:#856404;background:#fff8e1;
            border-radius:8px;padding:.4rem .7rem;margin-top:.4rem;
            border:1px solid #ffe082">
    🎂 Cake message: "<?= htmlspecialchars($o['custom_message']) ?>"
</div>
<?php endif; ?>

        <!-- Failed reason (if any) -->
        <?php if ($isFailed && !empty($o['failed_reason'])): ?>
        <div style="padding:.6rem 1.35rem;background:#fff5f5;border-top:1px solid #f5c6c6;
                    font-size:.82rem;color:#c0392b;font-weight:600">
            ⚠ Failure reason: <?= htmlspecialchars($o['failed_reason']) ?>
        </div>
        <?php endif; ?>

    </div>
    <?php endforeach; ?>
    <?php endif; ?>

</div>

<script>
// Client-side filter — no page reload needed
function filterOrders(status, btn) {
    // Update active button
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    // Show/hide order cards
    document.querySelectorAll('.order-card').forEach(card => {
        if (status === 'all') {
            card.style.display = '';
            return;
        }
        const cardStatus = card.dataset.status || '';
        // 'pending' filter matches both 'pending' and 'pending_verification'
        const match = status === 'pending'
            ? cardStatus.startsWith('pending')
            : cardStatus === status;
        card.style.display = match ? '' : 'none';
    });
}
function cancelOrder(orderId, btn) {
    var reason = prompt('Reason for cancellation (optional):') ?? '';

    if (!confirm('Cancel Order #' + orderId + '? This cannot be undone.')) return;

    btn.disabled    = true;
    btn.textContent = 'Cancelling…';

    var fd = new FormData();
    fd.append('order_id', orderId);
    fd.append('reason',   reason);

    fetch('cancel-order.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            // Visual update without page reload
            var card = btn.closest('.order-card');
            if (card) {
                card.style.opacity   = '.6';
                card.style.pointerEvents = 'none';
            }
            btn.textContent = '🚫 Cancelled';
            showCancelMsg(data.message);
            setTimeout(() => location.reload(), 1800);
        } else {
            btn.disabled    = false;
            btn.textContent = '🚫 Cancel Order';
            alert(data.message || 'Could not cancel order.');
        }
    })
    .catch(err => {
        btn.disabled    = false;
        btn.textContent = '🚫 Cancel Order';
        alert('Error: ' + err.message);
    });
}

function showCancelMsg(msg) {
    var d = document.createElement('div');
    d.textContent = '✅ ' + msg;
    Object.assign(d.style, {
        position:'fixed', bottom:'2rem', left:'50%',
        transform:'translateX(-50%)',
        background:'#166534', color:'#fff',
        padding:'.75rem 1.5rem', borderRadius:'50px',
        fontFamily:'Nunito,sans-serif', fontWeight:'700',
        zIndex:'9999', boxShadow:'0 4px 20px rgba(0,0,0,.2)'
    });
    document.body.appendChild(d);
    setTimeout(() => d.remove(), 3000);
}
</script>

<?php include 'includes/footer.php'; ?>
