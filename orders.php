<?php
// orders.php  [NEW] – Customer order history
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

require_once 'includes/guards.php';
requireLogin(); // both user and admin can view orders

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$phone  = $_SESSION['user_phone'] ?? '';

// PRIMARY fix: fetch by user_id (set in session at login, saved in checkout)
// FALLBACK: also include orders matching the phone number (for orders placed
//           before the user_id column was added, or from old checkout flow)
$stmt = $pdo->prepare("
    SELECT * FROM orders
    WHERE user_id = ?
       OR user_phone = ?
    ORDER BY created_at DESC
");
$stmt->execute([$userId, $phone]);
$orders = $stmt->fetchAll();

// De-duplicate in case both conditions match the same row
$seen   = [];
$unique = [];
foreach ($orders as $o) {
    if (!isset($seen[$o['id']])) {
        $seen[$o['id']] = true;
        $unique[]       = $o;
    }
}
$orders = $unique;

$pageTitle = 'My Orders – CakeCraft';
include 'includes/header.php';
?>

<div class="page-banner">
    <h1>📋 My Orders</h1>
    <p>Track all your cake orders here.</p>
</div>

<section class="section">
    <div class="container">
        <?php if (empty($orders)): ?>
        <div class="empty-state">
            <span class="empty-icon">📦</span>
            <h3>No orders yet</h3>
            <p>You haven't placed any orders. Go pick some cakes!</p>
            <a href="products.php" class="btn btn-primary">Browse Cakes</a>
        </div>
        <?php else: ?>

        <div style="overflow-x:auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order):
                // Get items for this order
                $stmtI = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $stmtI->execute([$order['id']]);
                $items = $stmtI->fetchAll();
                $itemNames = implode(', ', array_map(fn($i) => $i['name'] . ' ×' . $i['quantity'], $items));

                $badgeClass = match($order['payment_status']) {
                    'paid'                 => 'badge-success',
                    'COD'                  => 'badge-warning',
                    'cod'                  => 'badge-warning',
                    'failed'               => 'badge-danger',
                    'pending_verification' => 'badge-info',
                    'pending'              => 'badge-info',
                    default                => 'badge-warning',
                };
                $statusLabel = match($order['payment_status']) {
                    'paid'                 => '✅ Paid',
                    'COD'                  => '💵 COD',
                    'cod'                  => '💵 COD',
                    'failed'               => '❌ Failed',
                    'pending_verification' => '🔍 UPI Verify',
                    'pending'              => '🔐 Pay Later',
                    default                => ucfirst($order['payment_status']),
                };
            ?>
            <tr>
                <td><strong>#<?= $order['id'] ?></strong></td>
                <td style="max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"
                    title="<?= htmlspecialchars($itemNames) ?>">
                    <?= htmlspecialchars($itemNames) ?>
                </td>
                <td><strong>₹<?= number_format($order['total_amount'], 0) ?></strong></td>
                <td>
                    <span class="badge <?= $badgeClass ?>">
                        <?= $statusLabel ?>
                    </span>
                </td>
                <td><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                <td>
                    <a href="success.php?order_id=<?= $order['id'] ?>"
                       class="btn btn-outline btn-sm">View</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <div style="text-align:center;margin-top:2.5rem">
            <a href="products.php" class="btn btn-primary">🎂 Order More Cakes</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<style>
.badge-info { background:#e3f2fd; color:#1565C0; }
</style>
<?php include 'includes/footer.php'; ?>
