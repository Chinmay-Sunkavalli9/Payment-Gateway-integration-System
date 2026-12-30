<?php
// cart-ajax.php — FINAL FIXED VERSION

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

ob_start();

require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();

    header('Content-Type: application/json');

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request.'
    ]);

    exit;
}

$action = trim($_POST['action'] ?? '');

// ─────────────────────────────────────────
// ADD TO CART
// ─────────────────────────────────────────
if ($action === 'add') {

    try {

        $pdo = getDB();

        $productId = (int)($_POST['product_id'] ?? 0);
        $quantity  = max(1, (int)($_POST['quantity'] ?? 1));

        $weight = preg_replace(
            '/[^a-zA-Z0-9]/',
            '',
            $_POST['weight'] ?? $_POST['size'] ?? '500g'
        ) ?: '500g';

        $cartKey = $productId . '_' . $weight;

        // Check columns
        $colStmt = $pdo->query("SHOW COLUMNS FROM products");
        $columns = array_column(
            $colStmt->fetchAll(PDO::FETCH_ASSOC),
            'Field'
        );

        // Dynamic SELECT
        $select = ['id', 'name', 'price'];

        if (in_array('image', $columns)) {
            $select[] = 'image';
        }

        if (in_array('color', $columns)) {
            $select[] = 'color';
        }

        if (in_array('emoji', $columns)) {
            $select[] = 'emoji';
        }

        if (in_array('price_per_weight', $columns)) {
            $select[] = 'price_per_weight';
        }

        $sql = "SELECT " . implode(', ', $select) . " 
                FROM products 
                WHERE id = ? 
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$productId]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {

            ob_end_clean();

            header('Content-Type: application/json');

            echo json_encode([
                'success' => false,
                'message' => 'Product not found.'
            ]);

            exit;
        }

        // Price handling
        $price = (float)($product['price'] ?? 0);

        if (!empty($product['price_per_weight'])) {

            $map = json_decode($product['price_per_weight'], true);

            if (is_array($map) && isset($map[$weight])) {
                $price = (float)$map[$weight];
            }
        }

        // Image path
        $imageFile = trim($product['image'] ?? '');

        $imagePath = $imageFile !== ''
            ? 'assets/images/cakes/' . $imageFile
            : '';

        // Save to session
        $_SESSION['cart'][$cartKey] = [
            'product_id' => $productId,
            'name'       => $product['name'] ?? '',
            'price'      => $price,
            'quantity'   => $quantity,
            'weight'     => $weight,
            'emoji'      => $product['emoji'] ?? '🎂',
            'color'      => $product['color'] ?? '#FF6B9D',
            'image'      => $imagePath
        ];

        $cartCount = array_sum(
            array_column($_SESSION['cart'], 'quantity')
        );

        ob_end_clean();

        header('Content-Type: application/json');

        echo json_encode([
            'success'   => true,
            'cartCount' => $cartCount,
            'message'   => ($product['name'] ?? 'Cake') . ' added to cart!'
        ]);

        exit;

    } catch (Exception $e) {

        ob_end_clean();

        header('Content-Type: application/json');

        echo json_encode([
            'success' => false,
            'message' => 'DB error: ' . $e->getMessage()
        ]);

        exit;
    }
}

// ─────────────────────────────────────────
// UPDATE CART
// ─────────────────────────────────────────
if ($action === 'update') {

    $ck  = $_POST['cart_key'] ?? '';
    $qty = (int)($_POST['quantity'] ?? 0);

    if ($qty <= 0) {

        unset($_SESSION['cart'][$ck]);

    } elseif (isset($_SESSION['cart'][$ck])) {

        $_SESSION['cart'][$ck]['quantity'] = $qty;
    }

    $cartCount = array_sum(
        array_column($_SESSION['cart'], 'quantity')
    );

    ob_end_clean();

    header('Content-Type: application/json');

    echo json_encode([
        'success'   => true,
        'cartCount' => $cartCount
    ]);

    exit;
}

// ─────────────────────────────────────────
// REMOVE FROM CART
// ─────────────────────────────────────────
if ($action === 'remove') {

    $cartKey = $_POST['cart_key'] ?? '';

    unset($_SESSION['cart'][$cartKey]);

    $cartCount = array_sum(
        array_column($_SESSION['cart'], 'quantity')
    );

    ob_end_clean();

    header('Content-Type: application/json');

    echo json_encode([
        'success'   => true,
        'cartCount' => $cartCount
    ]);

    exit;
}

// ─────────────────────────────────────────
// UNKNOWN ACTION
// ─────────────────────────────────────────
ob_end_clean();

header('Content-Type: application/json');

echo json_encode([
    'success' => false,
    'message' => 'Unknown action.'
]);

exit;
?>