<?php
// otp-verify.php  [FIXED]
// Fix 1: Shows 40-second countdown timer
// Fix 2: Auto-submits form when all 6 digits are entered
// Fix 3: autocomplete="off" on all OTP inputs
// Fix 4: Proper expired OTP error with redirect to login
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Must come from login page
if (empty($_SESSION['otp_phone'])) {
    header('Location: login.php');
    exit;
}

$error  = '';
$phone  = $_SESSION['otp_phone'];
$devOtp = $_SESSION['otp_value'] ?? '------';

// Calculate seconds remaining for countdown display
$secondsLeft = max(0, strtotime($_SESSION['otp_expiry']) - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect digits from the 6 individual boxes
    $entered = '';
    for ($i = 1; $i <= 6; $i++) {
        $entered .= preg_replace('/\D/', '', $_POST["otp$i"] ?? '');
    }

    if (strlen($entered) !== 6) {
        $error = 'Please enter the complete 6-digit OTP.';
    } elseif (!isset($_SESSION['otp_expiry']) || strtotime($_SESSION['otp_expiry']) < time()) {
        // OTP expired — clear session keys and send back to login
        unset($_SESSION['otp_phone'], $_SESSION['otp_value'], $_SESSION['otp_expiry']);
        $error = 'OTP has expired. Please request a new one.';
        // Redirect to login after 2 seconds via JS (set flag for template)
        $otpExpired = true;
    } elseif (!hash_equals($_SESSION['otp_value'], $entered)) {
        $error = 'Incorrect OTP. Please try again.';
    } else {
        // ── OTP correct → log in ──────────────────────────────
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if ($user) {
            // Invalidate OTP in DB (single-use)
            $pdo->prepare("UPDATE users SET otp = NULL, otp_expires = NULL WHERE id = ?")
                ->execute([$user['id']]);

            // Set login session
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_role']  = $user['role'];
            $_SESSION['user_phone'] = $user['phone'];

            // Clear OTP session keys
            unset($_SESSION['otp_phone'], $_SESSION['otp_value'], $_SESSION['otp_expiry']);

            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'index.php'));
            exit;
        } else {
            $error = 'User not found. Please try logging in again.';
        }
    }
}

$pageTitle = 'Verify OTP – CakeCraft';
include 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <span class="auth-icon">🔐</span>
        <h2>Enter OTP</h2>
        <p>6-digit code for <strong><?= htmlspecialchars(substr($phone,0,4) . '******') ?></strong></p>

        <?php if ($error): ?>
        <div class="alert alert-danger">⚠ <?= htmlspecialchars($error) ?></div>
        <?php if (!empty($otpExpired)): ?>
        <!-- Auto-redirect to login after expired OTP -->
        <script>setTimeout(function(){ window.location='login.php'; }, 2000);</script>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Demo OTP display (remove in production) -->
        <div class="otp-banner">
            📱 Demo OTP (no SMS sent):
            <strong id="devOtpDisplay"><?= htmlspecialchars($devOtp) ?></strong>
        </div>

        <!-- Countdown timer -->
        <div id="timerBox" style="
            margin-bottom:1rem;
            font-size:.9rem;
            font-weight:700;
            color:var(--pink-d)">
            ⏱ OTP expires in: <span id="countdown"><?= $secondsLeft ?></span>s
        </div>

        <form method="POST" action="otp-verify.php" id="otpForm" autocomplete="off">
            <div class="otp-inputs">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                <input class="otp-box"
                       type="text"
                       name="otp<?= $i ?>"
                       id="otp<?= $i ?>"
                       maxlength="1"
                       inputmode="numeric"
                       autocomplete="off"
                       autocorrect="off"
                       autocapitalize="off"
                       spellcheck="false"
                       required>
                <?php endfor; ?>
            </div>

            <button type="submit" id="verifyBtn" class="btn btn-primary w-full" style="font-size:1.05rem;">
                ✅ Verify & Login
            </button>
        </form>

        <p style="margin-top:1.25rem;font-size:.85rem;color:var(--text-lt)">
            Wrong number? <a href="login.php" style="color:var(--pink);font-weight:700">Go back</a>
        </p>
    </div>
</div>

<script>
const boxes   = document.querySelectorAll('.otp-box');
const form    = document.getElementById('otpForm');
const btn     = document.getElementById('verifyBtn');
const display = document.getElementById('countdown');
const timerBox= document.getElementById('timerBox');

// ── Auto-focus next box as user types ────────────────────────
boxes.forEach((box, i) => {
    box.addEventListener('input', function () {
        // Only allow single digit
        this.value = this.value.replace(/\D/g, '').slice(0, 1);

        if (this.value && i < boxes.length - 1) {
            boxes[i + 1].focus();
        }

        // ── AUTO-SUBMIT when all 6 boxes are filled ───────────
        const allFilled = [...boxes].every(b => b.value.length === 1);
        if (allFilled) {
            // Small delay so user sees all boxes filled before submit
            setTimeout(() => form.submit(), 300);
        }
    });

    box.addEventListener('keydown', function (e) {
        // Backspace: clear current and go back
        if (e.key === 'Backspace') {
            if (this.value) {
                this.value = '';
            } else if (i > 0) {
                boxes[i - 1].value = '';
                boxes[i - 1].focus();
            }
            e.preventDefault();
        }
        // Arrow keys
        if (e.key === 'ArrowLeft'  && i > 0)              { boxes[i-1].focus(); e.preventDefault(); }
        if (e.key === 'ArrowRight' && i < boxes.length-1) { boxes[i+1].focus(); e.preventDefault(); }
    });

    // Prevent typing non-digits
    box.addEventListener('keypress', function (e) {
        if (!/[0-9]/.test(e.key)) e.preventDefault();
    });
});

// ── Paste: distribute digits across boxes ────────────────────
boxes[0].addEventListener('paste', function (e) {
    e.preventDefault();
    const text = (e.clipboardData || window.clipboardData)
                    .getData('text').replace(/\D/g, '');
    if (text.length >= 6) {
        boxes.forEach((b, i) => { b.value = text[i] || ''; });
        boxes[5].focus();
        setTimeout(() => form.submit(), 300);
    }
});

boxes[0].focus();

// ── 40-second Countdown Timer ────────────────────────────────
let seconds = <?= $secondsLeft ?>;

function tick() {
    if (seconds <= 0) {
        // Expired client-side — show warning and redirect
        timerBox.innerHTML = '⛔ OTP expired. Redirecting to login…';
        timerBox.style.color = '#c0392b';
        btn.disabled = true;
        btn.style.opacity = '0.5';
        btn.textContent = 'OTP Expired';
        setTimeout(function() { window.location = 'login.php'; }, 2000);
        return;
    }

    // Change color when under 10 seconds
    if (seconds <= 10) {
        display.style.color = '#c0392b';
        timerBox.style.animation = 'pulse .5s ease infinite';
    }

    display.textContent = seconds;
    seconds--;
    setTimeout(tick, 1000);
}

tick();
</script>

<?php include 'includes/footer.php'; ?>
