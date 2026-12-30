<?php
// includes/header.php  [UPDATED – full role-based navbar]
if (session_status() === PHP_SESSION_NONE) session_start();

$cartCount   = 0;
$loggedIn    = !empty($_SESSION['user_id']);
$isAdmin     = !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
$isUser      = $loggedIn && !$isAdmin;
$userName    = $_SESSION['user_name'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF']);

if ($isUser && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) $cartCount += $item['quantity'];
}

function navClass(string $page, string $current): string {
    return $page === $current ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'CakeCraft – Homemade Cakes' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="base-url" content="<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') ?>">
</head>
<body>
<nav class="navbar">
    <a href="<?= $isAdmin ? 'admin.php' : 'index.php' ?>" class="nav-brand">
        <span class="brand-icon">🎂</span>
        <span class="brand-name">CakeCraft</span>
    </a>

    <ul class="nav-links">

        <?php if (!$loggedIn): ?>
        <!-- ── Guest nav ── -->
        <li><a href="index.php"    class="<?= navClass('index.php',    $currentPage) ?>">Home</a></li>
        <li><a href="products.php" class="<?= navClass('products.php', $currentPage) ?>">Cakes</a></li>
        <li><a href="login.php"    class="btn btn-primary btn-sm">🔑 Login</a></li>

        <?php elseif ($isAdmin): ?>
        <!-- ── Admin nav (no cart / no shopping) ── -->
        <li>
            <a href="admin.php" class="<?= navClass('admin.php', $currentPage) ?>">
                📊 Dashboard
            </a>
        </li>
        <li>
            <a href="admin-add-product.php" class="<?= navClass('admin-add-product.php', $currentPage) ?>">
                ➕ Add Cake
            </a>
        </li>
        <li>
            <a href="orders.php" class="<?= navClass('orders.php', $currentPage) ?>">
                📋 All Orders
            </a>
        </li>
        <!-- Admin role pill -->
        <li>
            <span class="nav-user" style="background:linear-gradient(135deg,#4A1942,#7B2D8B);color:#fff">
                ⚙ <?= htmlspecialchars($userName) ?> <span style="font-size:.7rem;opacity:.8;margin-left:.25rem">ADMIN</span>
            </span>
        </li>
        <li><a href="logout.php" class="nav-logout">Logout</a></li>

        <?php else: ?>
        <!-- ── User nav (no admin panel) ── -->
        <li><a href="index.php"     class="<?= navClass('index.php',     $currentPage) ?>">Home</a></li>
        <li><a href="products.php"  class="<?= navClass('products.php',  $currentPage) ?>">Cakes</a></li>
        <li><a href="dashboard.php" class="<?= navClass('dashboard.php', $currentPage) ?>">My Account</a></li>
        <li>
            <a href="cart.php" class="cart-link <?= navClass('cart.php', $currentPage) ?>">
                🛒 Cart
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <span class="nav-user">👤 <?= htmlspecialchars($userName) ?></span>
        </li>
        <li><a href="logout.php" class="nav-logout">Logout</a></li>
        <?php endif; ?>

    </ul>
</nav>
