<?php
require_once 'config/db.php';
require_once 'includes/guards.php';
if (function_exists('requireAdmin')) requireAdmin();
else {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
        header('Location: login.php'); exit;
    }
}

$pdo = getDB();
$msg = '';

// ── POST Actions ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action']   ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($action === 'verify_upi' && $orderId) {
        $pdo->prepare("UPDATE orders SET payment_status='paid' WHERE id=?")
            ->execute([$orderId]);
        $msg = "✅ Order #$orderId verified.";
    }
    if ($action === 'reject_upi' && $orderId) {
        $pdo->prepare("UPDATE orders SET payment_status='failed' WHERE id=?")
            ->execute([$orderId]);
        $msg = "❌ Order #$orderId rejected.";
    }
    if ($action === 'update_stock') {
        $pid   = (int)($_POST['product_id'] ?? 0);
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $pdo->prepare("UPDATE products SET stock=? WHERE id=?")->execute([$stock, $pid]);
        $msg = "📦 Stock updated.";
    }
}

// ── Dashboard Counters (case-insensitive, handles COD/cod) ────
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$paidCount   = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(payment_status)='paid'")->fetchColumn();
$codCount    = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(payment_status)='cod'")->fetchColumn();
$failedCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(payment_status)='failed'")->fetchColumn();
$pendingCount= (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status IN ('pending','pending_verification')")->fetchColumn();
$cancelCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status='cancelled'")->fetchColumn();

$paidRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE LOWER(payment_status)='paid'")->fetchColumn();
$codRevenue  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE LOWER(payment_status)='cod'")->fetchColumn();
$totalUsers  = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalProds  = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

// ── UPI Pending ───────────────────────────────────────────────
$upiPending = $pdo->query("SELECT * FROM orders WHERE payment_status='pending_verification' ORDER BY created_at DESC")->fetchAll();

// ── Filter ────────────────────────────────────────────────────
$fStatus = $_GET['status'] ?? 'all';
$fMethod = $_GET['method'] ?? 'all';
$where   = ['1=1']; $params = [];
if ($fStatus !== 'all') { $where[] = 'payment_status = ?'; $params[] = $fStatus; }
if ($fMethod !== 'all') { $where[] = 'COALESCE(payment_method,"razorpay") = ?'; $params[] = $fMethod; }
$stmt = $pdo->prepare("SELECT * FROM orders WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC LIMIT 60");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// ── Products for stock ────────────────────────────────────────
$products = $pdo->query("SELECT id,name,stock,price FROM products ORDER BY name")->fetchAll();

$pageTitle = 'Admin Dashboard – CakeCraft';
include 'includes/header.php';

// ── Status badge helper ───────────────────────────────────────
function statusBadge(string $ps, string $os = ''): string {
    if ($os === 'cancelled') return '<span style="background:#fde8e8;color:#c0392b;border-radius:50px;padding:.2rem .7rem;font-size:.75rem;font-weight:700">🚫 Cancelled</span>';
    return match(strtolower($ps)) {
        'paid'   => '<span style="background:#d4f8e8;color:#166534;border-radius:50px;padding:.2rem .7rem;font-size:.75rem;font-weight:700">✅ Paid</span>',
        'cod'    => '<span style="background:#fff3cd;color:#856404;border-radius:50px;padding:.2rem .7rem;font-size:.75rem;font-weight:700">💵 COD</span>',
        'failed' => '<span style="background:#fde8e8;color:#c0392b;border-radius:50px;padding:.2rem .7rem;font-size:.75rem;font-weight:700">❌ Failed</span>',
        'pending_verification' => '<span style="background:#e3f2fd;color:#1565C0;border-radius:50px;padding:.2rem .7rem;font-size:.75rem;font-weight:700">🔍 UPI Review</span>',
        default  => '<span style="background:#f3e5f5;color:#7B2D8B;border-radius:50px;padding:.2rem .7rem;font-size:.75rem;font-weight:700">⏳ Pending</span>',
    };
}
?>

<div class="page-banner">
    <h1>⚙ Admin Dashboard</h1>
    <p>Welcome, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></p>
</div>

<section class="section">
<div class="container">

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<!-- ── Counters ── -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:2rem">
    <?php
    $stats = [
        ['📦 Total Orders',  $totalOrders,  '#FF6B9D'],
        ['✅ Paid',          $paidCount,    '#166534'],
        ['💵 COD',           $codCount,     '#D97706'],
        ['⏳ Pending',       $pendingCount, '#7B2D8B'],
        ['❌ Failed',        $failedCount,  '#c0392b'],
        ['🚫 Cancelled',     $cancelCount,  '#6B7280'],
        ['👤 Users',         $totalUsers,   '#1565C0'],
        ['🎂 Products',      $totalProds,   '#0E9F6E'],
    ];
    foreach ($stats as [$lbl, $val, $col]):
    ?>
    <div style="background:#fff;border-radius:14px;padding:1.1rem;text-align:center;
                box-shadow:0 2px 12px rgba(0,0,0,.06);border-top:3px solid <?= $col ?>">
        <div style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:700;color:#2D2D2D"><?= $val ?></div>
        <div style="font-size:.78rem;color:#9E9E9E;font-weight:600;margin-top:.2rem"><?= $lbl ?></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ── Revenue strip ── -->
<div style="background:linear-gradient(135deg,#4A1942,#7B2D8B);border-radius:14px;
            padding:1.1rem 1.5rem;display:flex;gap:2rem;flex-wrap:wrap;margin-bottom:2rem">
    <div style="color:#fff">💰 Online Revenue: <strong>₹<?= number_format($paidRevenue,0) ?></strong></div>
    <div style="color:#fff">💵 COD Revenue: <strong>₹<?= number_format($codRevenue,0) ?></strong></div>
    <div style="color:#fff">🏦 Total: <strong>₹<?= number_format($paidRevenue+$codRevenue,0) ?></strong></div>
</div>

<!-- ── Quick actions ── -->
<div style="display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:2rem">
    <a href="admin-add-product.php" class="btn btn-primary">➕ Add New Cake</a>
    
</div>

<!-- ── UPI Pending ── -->
<?php if (!empty($upiPending)): ?>
<h3 style="font-size:1.25rem;margin-bottom:.9rem;color:#1565C0">
    🔍 UPI Payments Awaiting Verification (<?= count($upiPending) ?>)
</h3>
<div style="overflow-x:auto;margin-bottom:2rem">
<table class="data-table">
    <thead><tr><th>#</th><th>Customer</th><th>Amount</th><th>Transaction ID</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($upiPending as $o):
        $txn = str_replace('UPI_TXN:', '', $o['razorpay_payment_id'] ?? ($o['transaction_id'] ?? '—'));
    ?>
    <tr>
        <td><strong>#<?= $o['id'] ?></strong></td>
        <td><?= htmlspecialchars($o['user_name'] ?? '') ?><br>
            <small style="color:#9E9E9E"><?= htmlspecialchars($o['user_phone'] ?? '') ?></small></td>
        <td><strong>₹<?= number_format($o['total_amount'],0) ?></strong></td>
        <td><code><?= htmlspecialchars($txn) ?></code></td>
        <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
        <td style="display:flex;gap:.4rem;flex-wrap:wrap">
            <form method="POST" style="display:inline">
                <input type="hidden" name="action"   value="verify_upi">
                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                <button class="btn btn-success btn-sm" onclick="return confirm('Verify?')">✅ Verify</button>
            </form>
            <form method="POST" style="display:inline">
                <input type="hidden" name="action"   value="reject_upi">
                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                <button class="btn btn-sm" style="background:#fde8e8;color:#c0392b;border:1px solid #f5c6c6"
                        onclick="return confirm('Reject?')">❌ Reject</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<!-- ── Orders Table with Filter ── -->
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:.9rem">
    <h3 style="font-size:1.25rem;margin:0">🧾 </h3>
    <form method="GET" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
        <select name="status" style="padding:.4rem .7rem;border:1.5px solid var(--pink-lt);border-radius:8px;font-family:'Nunito',sans-serif;font-size:.85rem;outline:none">
            <option value="all" <?= $fStatus==='all'?'selected':'' ?>>All Statuses</option>
            <option value="paid"     <?= $fStatus==='paid'?'selected':'' ?>>✅ Paid</option>
            <option value="COD"      <?= $fStatus==='COD'?'selected':'' ?>>💵 COD</option>
            <option value="failed"   <?= $fStatus==='failed'?'selected':'' ?>>❌ Failed</option>
            <option value="pending"  <?= $fStatus==='pending'?'selected':'' ?>>⏳ Pending</option>
            <option value="pending_verification" <?= $fStatus==='pending_verification'?'selected':'' ?>>🔍 UPI</option>
        </select>
        <select name="method" style="padding:.4rem .7rem;border:1.5px solid var(--pink-lt);border-radius:8px;font-family:'Nunito',sans-serif;font-size:.85rem;outline:none">
            <option value="all">All Methods</option>
            <option value="razorpay" <?= $fMethod==='razorpay'?'selected':'' ?>>💳 Razorpay</option>
            <option value="upi"      <?= $fMethod==='upi'?'selected':'' ?>>📱 UPI</option>
            <option value="cod"      <?= $fMethod==='cod'?'selected':'' ?>>💵 COD</option>
            <option value="paylater" <?= $fMethod==='paylater'?'selected':'' ?>>🔐 Pay Later</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="admin.php" class="btn btn-outline btn-sm">Reset</a>
    </form>
</div>

<div style="overflow-x:auto;margin-bottom:2.5rem">
<table class="data-table">
    <thead><tr>
        <th>#ID</th><th>Customer</th><th>Amount</th><th>Method</th>
        <th>Payment</th><th>Order Status</th><th>Custom Msg</th><th>Date</th>
    </tr></thead>
    <tbody>
    <?php if (empty($orders)): ?>
    <tr><td colspan="8" style="text-align:center;padding:2rem;color:#9E9E9E">No orders found.</td></tr>
    <?php endif; ?>
    <?php foreach ($orders as $o): ?>
    <tr>
        <td><strong>#<?= $o['id'] ?></strong></td>
        <td>
            <?= htmlspecialchars($o['user_name'] ?? '') ?><br>
            <small style="color:#9E9E9E"><?= htmlspecialchars($o['user_phone'] ?? '') ?></small>
        </td>
        <td><strong>₹<?= number_format($o['total_amount'],0) ?></strong></td>
        <td style="font-size:.82rem"><?= htmlspecialchars(ucfirst($o['payment_method'] ?? 'razorpay')) ?></td>
        <td><?= statusBadge($o['payment_status'] ?? '', $o['order_status'] ?? '') ?></td>
        <td>
            <?php $os = $o['order_status'] ?? 'processing'; ?>
            <span style="font-size:.78rem;font-weight:600;color:<?= $os==='cancelled'?'#c0392b':($os==='delivered'?'#166534':'#D97706') ?>">
                <?= ucfirst($os) ?>
            </span>
        </td>
        <td style="font-size:.78rem;color:#9E9E9E;max-width:120px;overflow:hidden;text-overflow:ellipsis">
            <?= htmlspecialchars($o['custom_message'] ?? '—') ?>
        </td>
        <td style="font-size:.78rem"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<!-- ── Stock Management ── -->
<h3 style="font-size:1.25rem;margin-bottom:.9rem">📦 Stock Management</h3>
<div style="overflow-x:auto">
<table class="data-table">
    <thead><tr><th>#</th><th>Name</th><th>Price</th><th>Stock</th><th>Status</th><th>Update</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p):
        $s = (int)($p['stock'] ?? 0);
        $badge = $s===0?'badge-danger':($s<=5?'badge-warning':'badge-success');
        $lbl   = $s===0?'🚫 OOS':($s<=5?"⚠ Low ($s)":'✅ OK');
    ?>
    <tr>
        <td>#<?= $p['id'] ?></td>
        <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
        <td>₹<?= number_format($p['price'],0) ?></td>
        <td style="font-weight:700"><?= $s ?></td>
        <td><span class="badge <?= $badge ?>"><?= $lbl ?></span></td>
        <td>
            <form method="POST" style="display:flex;gap:.4rem;align-items:center">
                <input type="hidden" name="action"     value="update_stock">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="number" name="stock" value="<?= $s ?>" min="0" max="999"
                       style="width:60px;padding:.35rem .5rem;border:2px solid var(--pink-lt);
                              border-radius:8px;font-size:.88rem;outline:none;text-align:center">
                <button type="submit" class="btn btn-sm btn-primary">Save</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

</div></section>
<?php include 'includes/footer.php'; ?>