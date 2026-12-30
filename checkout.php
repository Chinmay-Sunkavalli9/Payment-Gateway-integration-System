<?php
// checkout.php — Clean version: Razorpay + COD only
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// ── Guards ────────────────────────────────────────────────────
if (empty($_SESSION['user_id']))  { header('Location: login.php'); exit; }
if (empty($_SESSION['cart']))     { header('Location: cart.php');  exit; }

// ── Totals ────────────────────────────────────────────────────
$subtotal    = 0;
$deliveryFee = 50;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += (float)($item['price'] ?? 0) * (int)($item['quantity'] ?? 1);
}
$total = $subtotal + $deliveryFee;

// ── Pre-fill from session ─────────────────────────────────────
$defaultPhone = $_SESSION['user_phone'] ?? '';
$defaultName  = $_SESSION['user_name']  ?? '';
if (str_starts_with($defaultName, 'Customer_')) $defaultName = '';

// ── Variables ─────────────────────────────────────────────────
$errors          = [];
$razorpayOrderId = null;
$dbOrderId       = null;

// ── Address validator ─────────────────────────────────────────
function validateAddress(string $address): string {
    if (empty($address))        return 'Delivery address is required.';
    if (strlen($address) < 15)  return 'Address is too short — please enter your full address.';
    preg_match_all('/[a-zA-Z]{2,}/', $address, $m);
    $words = $m[0];
    $long  = array_filter($words, fn($w) => strlen($w) >= 3);
    if (count($words) < 3) return 'Please include street, area and city in your address.';
    if (count($long)  < 2) return 'Please enter a complete delivery address (e.g. "12 MG Road, Sindhanur, Raichur").';
    return '';
}

// ── Save order + line items ───────────────────────────────────
function saveOrder(array $d, string $status, string $method, ?string $rpOrderId = null): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO orders
            (user_id, user_name, user_email, user_phone, user_address,
             custom_message, total_amount, payment_status, payment_method,
             razorpay_order_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $d['user_id'], $d['name'], $d['email'],
        $d['phone'],   $d['address'],
        $d['custom_message'] ?? '',
        $d['total'], $status, $method, $rpOrderId
    ]);
    $orderId  = (int)$pdo->lastInsertId();

    $stmtItem = $pdo->prepare(
        "INSERT INTO order_items (order_id, product_id, name, weight, quantity, price)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($_SESSION['cart'] as $cartKey => $item) {
        $pid    = $item['product_id'] ?? (int)explode('_', $cartKey)[0];
        $stmtItem->execute([
            $orderId, $pid,
            $item['name']     ?? '',
            $item['weight']   ?? '500g',
            $item['quantity'] ?? 1,
            $item['price']    ?? 0,
        ]);
    }
    return $orderId;
}

// ── POST handler ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name          = trim($_POST['name']           ?? '');
    $email         = trim($_POST['email']          ?? '');
    $phone         = trim($_POST['phone']          ?? '');
    $address       = trim($_POST['address']        ?? '');
    $customMessage = htmlspecialchars(substr(trim($_POST['custom_message'] ?? ''), 0, 200));
    $paymentMethod = $_POST['payment_method'] === 'cod' ? 'cod' : 'razorpay';

    // Validate
    if (empty($name))    $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) $errors[] = 'Valid 10-digit mobile number is required.';
    $addrErr = validateAddress($address);
    if ($addrErr) $errors[] = $addrErr;

    if (empty($errors)) {
        $orderData = [
            'user_id'        => (int)$_SESSION['user_id'],
            'name'           => $name,
            'email'          => $email,
            'phone'          => $phone,
            'address'        => $address,
            'custom_message' => $customMessage,
            'total'          => $total,
        ];

        // ── COD: save and redirect immediately ───────────────
        if ($paymentMethod === 'cod') {
            $orderId = saveOrder($orderData, 'COD', 'cod');
            $_SESSION['cart']         = [];
            $_SESSION['order_placed'] = ['order_id' => $orderId];
            header('Location: success.php'); exit;
        }

        // ── Razorpay: create order via API ────────────────────
        $payload = json_encode([
            'amount'   => (int)($total * 100),
            'currency' => 'INR',
            'receipt'  => 'rcpt_' . time(),
            'notes'    => ['customer' => $name],
        ]);

        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $response  = curl_exec($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            $errors[] = 'Could not connect to payment gateway. (' . $curlError . ')';
        } else {
            $rpData = json_decode($response, true);
            if (!empty($rpData['id'])) {
                $razorpayOrderId = $rpData['id'];
                $dbOrderId = saveOrder($orderData, 'pending', 'razorpay', $razorpayOrderId);
            } else {
                $errors[] = 'Payment gateway error: ' . ($rpData['error']['description'] ?? 'Unknown error.');
            }
        }
    }
}

$pageTitle = 'Checkout – CakeCraft';
include 'includes/header.php';
?>

<div class="page-banner">
    <h1>🛍 Secure Checkout</h1>
    <p>Fill in your details and choose a payment method.</p>
</div>

<section class="section">
<div class="container">

    <?php if (!empty($_SESSION['payment_error'])): ?>
    <div class="alert alert-danger" style="margin-bottom:1.25rem">
        ⚠ <?= htmlspecialchars($_SESSION['payment_error']) ?>
        <a href="checkout.php" style="font-weight:700;margin-left:.5rem;color:inherit">Try Again →</a>
    </div>
    <?php unset($_SESSION['payment_error']); endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?>
        <div>⚠ <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="checkout-layout">

        <!-- ════════════════════════════════════════
             LEFT: Delivery Form
             ════════════════════════════════════════ -->
        <div>
        <div class="form-card">
            <h3>📦 Delivery Information</h3>

            <form method="POST" action="checkout.php" id="checkoutForm" autocomplete="off">
                <input type="hidden" name="payment_method" id="paymentMethodInput" value="razorpay">

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" autocomplete="new-password"
                           placeholder="e.g. Priya Sharma"
                           value="<?= htmlspecialchars($_POST['name'] ?? $defaultName) ?>"
                           required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" autocomplete="new-password"
                               placeholder="you@email.com"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               required>
                    </div>
                    <div class="form-group">
                        <label>Mobile Number *</label>
                        <input type="tel" name="phone" autocomplete="new-password"
                               inputmode="numeric" placeholder="9876543210"
                               value="<?= htmlspecialchars($_POST['phone'] ?? $defaultPhone) ?>"
                               maxlength="10" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Delivery Address *</label>
                    <textarea name="address" rows="3" autocomplete="new-password"
                              id="addressInput"
                              placeholder="House No., Street, Area, City – PIN Code"
                              oninput="liveValidateAddr(this)"
                              required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                    <div id="addrMsg" style="font-size:.8rem;margin-top:.3rem;font-weight:600;display:none"></div>
                </div>

                <div class="form-group">
                    <label>🎂 Custom Cake Message <span style="font-weight:400;color:var(--text-lt)">(optional)</span></label>
                    <input type="text" name="custom_message" autocomplete="new-password"
                           placeholder='e.g. "Happy Birthday Rahul!" or "Happy Anniversary"'
                           maxlength="200"
                           value="<?= htmlspecialchars($_POST['custom_message'] ?? '') ?>">
                    <div style="font-size:.75rem;color:var(--text-lt);margin-top:.25rem">
                        This message will be written on your cake.
                    </div>
                </div>

                <div class="divider"></div>

                <!-- ── Payment Method Selector ── -->
                <div style="margin-bottom:1.5rem">
                    <label style="display:block;font-weight:700;font-size:.92rem;
                                  color:var(--choc);margin-bottom:.9rem">
                        💳 Payment Method
                    </label>

                    <div style="display:flex;flex-direction:column;gap:.75rem">

                        <!-- Razorpay -->
                        <label class="pay-option selected" id="opt-razorpay"
                               onclick="selectPayment('razorpay')">
                            <div style="display:flex;align-items:center;gap:1rem">
                                <div class="pay-icon"
                                     style="background:linear-gradient(135deg,#2D81F7,#1a5cbf)">
                                    💳
                                </div>
                                <div>
                                    <div style="font-weight:700;color:var(--choc)">
                                        Secure Online Payment
                                    </div>
                                    <div style="font-size:.82rem;color:var(--text-lt)">
                                        UPI · Debit/Credit Cards · Net Banking — via Razorpay
                                    </div>
                                </div>
                            </div>
                            <div class="pay-check" id="check-razorpay">✓</div>
                        </label>

                        <!-- Razorpay test hint -->
                        <div id="rzp-hint" style="
                            background:#fffbeb;border:1px solid #fde68a;
                            border-radius:10px;padding:.75rem 1rem;font-size:.82rem;
                            color:#92400e;display:block;">
                            🧪 <strong>Test Mode:</strong>
                            Card: <strong>4111 1111 1111 1111</strong> · Any expiry · Any CVV &nbsp;|&nbsp;
                            UPI: <strong>success@razorpay</strong>
                        </div>

                        <!-- COD -->
                        <label class="pay-option" id="opt-cod"
                               onclick="selectPayment('cod')">
                            <div style="display:flex;align-items:center;gap:1rem">
                                <div class="pay-icon"
                                     style="background:linear-gradient(135deg,#F39C12,#D68910)">
                                    💵
                                </div>
                                <div>
                                    <div style="font-weight:700;color:var(--choc)">
                                        Cash on Delivery
                                    </div>
                                    <div style="font-size:.82rem;color:var(--text-lt)">
                                        Pay in cash when your order arrives at your door
                                    </div>
                                </div>
                            </div>
                            <div class="pay-check" id="check-cod" style="display:none">✓</div>
                        </label>

                    </div>
                </div>

                <!-- Submit button -->
                <button type="submit" id="submitBtn"
                        class="btn btn-primary w-full"
                        style="font-size:1.05rem;justify-content:center">
                    💳 Pay ₹<?= number_format($total, 0) ?> via Razorpay
                </button>

                <div id="payBadge" class="payment-badge" style="margin-top:.85rem">
                    🔒 Payment secured by <strong>Razorpay</strong>. We never store card details.
                </div>

            </form>
        </div>
        </div>

        <!-- ════════════════════════════════════════
             RIGHT: Order Summary
             ════════════════════════════════════════ -->
        <div class="order-review">
            <h3>Your Order</h3>

            <?php foreach ($_SESSION['cart'] as $item):
                $imgPath = trim($item['image'] ?? '');
                $hasImg  = !empty($imgPath);
                $emoji   = htmlspecialchars($item['emoji'] ?? '🎂');
                $color1  = htmlspecialchars($item['color'] ?? '#FF6B9D');
                $iname   = htmlspecialchars($item['name']   ?? '');
                $iweight = htmlspecialchars($item['weight'] ?? '500g');
                $iqty    = (int)($item['quantity'] ?? 1);
                $iprice  = (float)($item['price'] ?? 0);
            ?>
            <div style="display:flex;align-items:center;gap:.65rem;
                        padding:.55rem 0;border-bottom:1px dashed #fce4ec">
                <!-- Thumbnail -->
                <div style="width:42px;height:42px;border-radius:8px;overflow:hidden;
                            flex-shrink:0;position:relative;
                            background:linear-gradient(135deg,<?= $color1 ?>22,<?= $color1 ?>55);
                            display:flex;align-items:center;justify-content:center">
                    <?php if ($hasImg): ?>
                        <img src="<?= htmlspecialchars($imgPath) ?>"
                             alt="<?= $iname ?>"
                             style="width:100%;height:100%;object-fit:cover;display:block"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div style="display:none;position:absolute;inset:0;
                                    align-items:center;justify-content:center;font-size:1.2rem">
                            <?= $emoji ?>
                        </div>
                    <?php else: ?>
                        <span style="font-size:1.2rem"><?= $emoji ?></span>
                    <?php endif; ?>
                </div>
                <div style="flex:1;min-width:0">
                    <div style="font-weight:700;font-size:.85rem;overflow:hidden;
                                text-overflow:ellipsis;white-space:nowrap"><?= $iname ?></div>
                    <div style="font-size:.72rem;color:var(--text-lt)"><?= $iweight ?> × <?= $iqty ?></div>
                </div>
                <div style="font-weight:700;font-size:.9rem;color:var(--choc);white-space:nowrap">
                    ₹<?= number_format($iprice * $iqty, 0) ?>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (!empty($_POST['custom_message'])): ?>
            <div style="background:#fff8e1;border:1px solid #ffe082;border-radius:8px;
                        padding:.5rem .75rem;margin:.5rem 0;font-size:.82rem;color:#856404">
                🎂 "<?= htmlspecialchars($_POST['custom_message']) ?>"
            </div>
            <?php endif; ?>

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
        </div>

    </div><!-- /checkout-layout -->

</div>
</section>

<!-- ════════════════════════════════════════════════════════════
     Razorpay sticky banner (appears after order is created)
     ════════════════════════════════════════════════════════════ -->
<?php if ($razorpayOrderId && $dbOrderId): ?>
<div id="rzp-banner" style="
    position:fixed;bottom:0;left:0;right:0;
    background:linear-gradient(135deg,#1a3a6b,#2D81F7);
    padding:1.1rem 2rem;display:flex;align-items:center;
    justify-content:space-between;box-shadow:0 -4px 24px rgba(0,0,0,.25);
    z-index:9999;flex-wrap:wrap;gap:1rem">
    <div style="color:#fff">
        <div style="font-family:'Playfair Display',serif;font-size:1.05rem;font-weight:600">
            ✅ Order #<?= $dbOrderId ?> created — complete your payment
        </div>
        <div style="color:rgba(255,255,255,.75);font-size:.85rem">
            Total: ₹<?= number_format($total, 0) ?>
        </div>
    </div>
    <button id="rzp-pay-btn" onclick="openRazorpay()" style="
        background:#fff;color:#2D81F7;border:none;border-radius:50px;
        padding:.8rem 2rem;font-family:'Nunito',sans-serif;font-weight:800;
        font-size:1rem;cursor:pointer;box-shadow:0 4px 16px rgba(0,0,0,.2)">
        💳 Complete Payment →
    </button>
</div>

<script>
// Load Razorpay checkout.js dynamically
(function() {
    var btn = document.getElementById('rzp-pay-btn');
    btn.textContent = '⏳ Loading…';
    btn.disabled    = true;
    btn.style.opacity = '0.7';

    var s    = document.createElement('script');
    s.src    = 'https://checkout.razorpay.com/v1/checkout.js';
    s.onload = function() {
        btn.textContent   = '💳 Complete Payment →';
        btn.disabled      = false;
        btn.style.opacity = '1';
    };
    s.onerror = function() {
        btn.textContent       = '⚠ No internet — cannot load payment';
        btn.style.background  = '#fee2e2';
        btn.style.color       = '#c0392b';
        btn.disabled          = false;
    };
    document.head.appendChild(s);
})();

function openRazorpay() {
    if (typeof Razorpay === 'undefined') {
        alert('Razorpay could not load. Please check your internet connection.');
        return;
    }

    var rzp = new Razorpay({
        key:         '<?= RAZORPAY_KEY_ID ?>',
        amount:      '<?= (int)($total * 100) ?>',
        currency:    'INR',
        name:        'CakeCraft',
        description: 'Homemade Cake Order',
        order_id:    '<?= $razorpayOrderId ?>',
        prefill: {
            name:    '<?= htmlspecialchars(addslashes($_POST['name']  ?? '')) ?>',
            email:   '<?= htmlspecialchars(addslashes($_POST['email'] ?? '')) ?>',
            contact: '<?= htmlspecialchars(addslashes($_POST['phone'] ?? $defaultPhone)) ?>'
        },
        theme: { color: '#2D81F7' },

        handler: function(response) {
            // POST payment IDs to payment-verify.php
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = 'payment-verify.php';
            var fields  = {
                razorpay_payment_id: response.razorpay_payment_id,
                razorpay_order_id:   response.razorpay_order_id,
                razorpay_signature:  response.razorpay_signature,
                db_order_id:         '<?= $dbOrderId ?>'
            };
            for (var k in fields) {
                var inp     = document.createElement('input');
                inp.type    = 'hidden';
                inp.name    = k;
                inp.value   = fields[k];
                form.appendChild(inp);
            }
            document.body.appendChild(form);
            form.submit();
        },

        modal: {
            ondismiss: function() {
                document.getElementById('rzp-banner').style.display = 'flex';
            }
        }
    });

    rzp.on('payment.failed', function(r) {
        var f = document.createElement('form');
        f.method = 'POST'; f.action = 'payment-failed.php';
        var flds = { db_order_id: '<?= $dbOrderId ?>', error_desc: r.error.description, error_code: r.error.code };
        for (var k in flds) {
            var i = document.createElement('input');
            i.type='hidden'; i.name=k; i.value=flds[k]; f.appendChild(i);
        }
        document.body.appendChild(f); f.submit();
    });

    document.getElementById('rzp-banner').style.display = 'none';
    rzp.open();
}
</script>
<?php endif; ?>

<!-- ════════════════════════════════════════════════════════════
     Page JavaScript
     ════════════════════════════════════════════════════════════ -->
<style>
.pay-option {
    display:flex; align-items:center; justify-content:space-between;
    padding:1rem 1.25rem; border:2px solid #f0e0ea; border-radius:14px;
    cursor:pointer; transition:all .25s ease; background:var(--white);
    user-select:none;
}
.pay-option:hover  { border-color:var(--pink-lt); background:var(--pink-pale); }
.pay-option.selected { border-color:#2D81F7; background:#EFF6FF;
                       box-shadow:0 0 0 3px rgba(45,129,247,.12); }
.pay-icon { width:44px; height:44px; border-radius:12px; display:flex;
            align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
.pay-check { width:28px; height:28px; background:#2D81F7; color:#fff;
             border-radius:50%; display:flex; align-items:center;
             justify-content:center; font-size:.85rem; font-weight:700; flex-shrink:0; }
</style>

<script>
// ── Payment method switcher ───────────────────────────────────
var btnLabels = {
    razorpay: '💳 Pay ₹<?= number_format($total, 0) ?> via Razorpay',
    cod:      '🚚 Place Order — Cash on Delivery'
};
var btnStyles = {
    razorpay: 'background:linear-gradient(135deg,var(--pink),var(--pink-d));color:#fff',
    cod:      'background:linear-gradient(135deg,#F39C12,#D68910);color:#fff'
};
var badgeText = {
    razorpay: '🔒 Payment secured by <strong>Razorpay</strong>. We never store card details.',
    cod:      '💵 Pay in cash when your order is delivered to your door.'
};

function selectPayment(method) {
    document.getElementById('paymentMethodInput').value = method;

    ['razorpay', 'cod'].forEach(function(m) {
        var opt   = document.getElementById('opt-'   + m);
        var check = document.getElementById('check-' + m);
        if (m === method) {
            opt.classList.add('selected');
            opt.style.borderColor = m === 'cod' ? '#F39C12' : '#2D81F7';
            opt.style.background  = m === 'cod' ? '#FFFBEB' : '#EFF6FF';
            check.style.display   = 'flex';
            if (check) check.style.background = m === 'cod' ? '#F39C12' : '#2D81F7';
        } else {
            opt.classList.remove('selected');
            opt.style.borderColor = '';
            opt.style.background  = '';
            check.style.display   = 'none';
        }
    });

    // Update button
    var btn = document.getElementById('submitBtn');
    btn.textContent  = btnLabels[method];
    btn.style.cssText = btnStyles[method]
        + ';font-size:1.05rem;width:100%;justify-content:center;'
        + 'padding:.75rem 1.75rem;border-radius:50px;font-family:Nunito,sans-serif;'
        + 'font-weight:700;border:none;cursor:pointer;display:flex;align-items:center';

    // Show/hide Razorpay hint
    var hint = document.getElementById('rzp-hint');
    if (hint) hint.style.display = method === 'razorpay' ? 'block' : 'none';

    // Update badge
    var badge = document.getElementById('payBadge');
    if (badge) badge.innerHTML = badgeText[method];
}

// ── Address live validation ───────────────────────────────────
function liveValidateAddr(el) {
    var val   = el.value.trim();
    var msgEl = document.getElementById('addrMsg');
    if (!val) { msgEl.style.display = 'none'; el.style.borderColor = '#f0e0ea'; return; }

    var words = (val.match(/[a-zA-Z]{2,}/g) || []);
    var long  = words.filter(function(w) { return w.length >= 3; });
    var ok    = val.length >= 15 && words.length >= 3 && long.length >= 2;

    msgEl.style.display = 'block';
    if (ok) {
        msgEl.style.color    = '#166534';
        msgEl.textContent    = '✅ Address looks good!';
        el.style.borderColor = '#166534';
    } else {
        msgEl.style.color    = '#c0392b';
        msgEl.textContent    = val.length < 15
            ? '⚠ Address too short — enter full delivery address.'
            : '⚠ Please include street, area and city.';
        el.style.borderColor = '#c0392b';
    }
}

// ── Block submit if address invalid ──────────────────────────
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    var addr = document.getElementById('addressInput');
    if (!addr) return;
    var val   = addr.value.trim();
    var words = (val.match(/[a-zA-Z]{2,}/g) || []);
    var long  = words.filter(function(w) { return w.length >= 3; });
    if (val.length < 15 || words.length < 3 || long.length < 2) {
        e.preventDefault();
        liveValidateAddr(addr);
        addr.focus();
        addr.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>

<?php include 'includes/footer.php'; ?>