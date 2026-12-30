<?php
// reviews.php — Handles review submission (POST) and display (GET)
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// ── POST: Submit review ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['user_id'])) {
    header('Content-Type: application/json');

    $productId  = (int)($_POST['product_id'] ?? 0);
    $rating     = (int)($_POST['rating']     ?? 0);
    $reviewText = htmlspecialchars(trim($_POST['review_text'] ?? ''), ENT_QUOTES);
    $userId     = (int)$_SESSION['user_id'];
    $userName   = htmlspecialchars($_SESSION['user_name'] ?? 'Customer');

    if (!$productId || $rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid rating or product.']); exit;
    }

    try {
        $pdo = getDB();

        // Check user ordered this product (optional security check)
        // Upsert: update if already reviewed, insert if not
        $stmt = $pdo->prepare("
            INSERT INTO reviews (product_id, user_id, user_name, rating, review_text)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                rating      = VALUES(rating),
                review_text = VALUES(review_text),
                created_at  = NOW()
        ");
        $stmt->execute([$productId, $userId, $userName, $rating, $reviewText]);

        echo json_encode(['success' => true, 'message' => 'Review submitted! Thank you.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── GET: Fetch reviews for a product ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['product_id'])) {
    header('Content-Type: application/json');
    $productId = (int)$_GET['product_id'];
    $pdo = getDB();
    $reviews = $pdo->prepare("
        SELECT user_name, rating, review_text, created_at
        FROM reviews
        WHERE product_id = ?
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $reviews->execute([$productId]);
    $data = $reviews->fetchAll(PDO::FETCH_ASSOC);
    $avg  = $pdo->prepare("SELECT ROUND(AVG(rating),1), COUNT(*) FROM reviews WHERE product_id = ?");
    $avg->execute([$productId]);
    [$avgRating, $count] = $avg->fetch(PDO::FETCH_NUM);
    echo json_encode(['success' => true, 'reviews' => $data, 'avg' => $avgRating, 'count' => $count]);
    exit;
}