<?php
// includes/guards.php  [NEW]
// Centralised role-check helpers.
// Include this ONE file at the top of any protected page.
//
// Usage examples:
//   require_once 'includes/guards.php';
//   requireLogin();       ← redirect to login if not logged in
//   requireUser();        ← user only  (admin blocked)
//   requireAdmin();       ← admin only (user blocked)

if (session_status() === PHP_SESSION_NONE) session_start();

// ── Redirect to login if not logged in ───────────────────────
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// ── User-only pages (admin cannot enter) ─────────────────────
// Admin trying to open cart/checkout/products gets sent to admin.php
function requireUser(): void {
    requireLogin();
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin.php');
        exit;
    }
}

// ── Admin-only pages (users cannot enter) ────────────────────
function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: products.php');
        exit;
    }
}

// ── Helper: is current user admin? ───────────────────────────
function isAdmin(): bool {
    return !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// ── Helper: is current user logged in? ───────────────────────
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}
