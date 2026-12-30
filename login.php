<?php
// login.php – Phone-based OTP Login (Step 1)
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Already logged in → go to products
if (!empty($_SESSION['user_id'])) {
    header('Location: products.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = preg_replace('/\D/', '', trim($_POST['phone'] ?? ''));

    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $error = 'Please enter a valid 10-digit Indian mobile number.';
    } else {
        $pdo = getDB();

        // Check if user exists; auto-register if not
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if (!$user) {
            $pdo->prepare("INSERT INTO users (name, phone, role) VALUES (?, ?, 'user')")
                ->execute(['Customer_' . substr($phone, -4), $phone]);
            $stmt->execute([$phone]);
            $user = $stmt->fetch();
        }

        // Generate 6-digit OTP — expires in 40 seconds
        $otp     = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', strtotime('+40 seconds'));

        // Save OTP in DB
        $pdo->prepare("UPDATE users SET otp = ?, otp_expires = ? WHERE id = ?")
            ->execute([$otp, $expires, $user['id']]);

        // Store in session for OTP page
        $_SESSION['otp_phone']  = $phone;
        $_SESSION['otp_value']  = $otp;
        $_SESSION['otp_expiry'] = $expires;

        header('Location: otp-verify.php');
        exit;
    }
}

$pageTitle = 'Login – CakeCraft';
include 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <span class="auth-icon">🎂</span>
        <h2>Welcome Back!</h2>
        <p>Enter your mobile number to receive a one-time password.</p>

        <?php if ($error): ?>
        <div class="alert alert-danger">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="off">
            <div class="form-group" style="text-align:left">
                <label>📱 Mobile Number</label>
                <!-- readonly trick: prevents Chrome from scanning field on load -->
                <!-- onfocus removes readonly so user can type normally -->
                <input type="tel"
                       name="phone"
                       id="phoneInput"
                       readonly
                       onfocus="this.removeAttribute('readonly')"
                       autocomplete="off"
                       inputmode="numeric"
                       placeholder="e.g. 9876543210"
                       maxlength="10"
                       style="font-size:1.1rem;letter-spacing:.05rem"
                       required>
            </div>
            <button type="submit" class="btn btn-primary w-full"
                    style="margin-top:.5rem;font-size:1.05rem;">
                Send OTP →
            </button>
        </form>

        <p style="margin-top:1.5rem;font-size:.85rem;color:var(--text-lt);">
            New customer? Just enter your number — we'll create your account automatically.
        </p>
    </div>
</div>

<script>
// Extra JS layer to fully kill Chrome autofill suggestions
window.addEventListener('load', function () {
    var inp = document.getElementById('phoneInput');

    // Clone and replace the input — removes any autofill Chrome attached
    var clone = inp.cloneNode(true);
    inp.parentNode.replaceChild(clone, inp);

    // Re-attach readonly removal on the cloned input
    clone.addEventListener('focus', function () {
        this.removeAttribute('readonly');
    });

    // Only allow digit keypresses
    clone.addEventListener('keypress', function (e) {
        if (!/[0-9]/.test(e.key)) e.preventDefault();
    });

    clone.focus();
});
</script>

<?php include 'includes/footer.php'; ?>