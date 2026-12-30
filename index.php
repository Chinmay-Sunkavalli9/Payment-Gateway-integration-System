<?php
// index.php – Home Page
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Guard: not logged in → login page
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
// Guard: admin gets their own dashboard
if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: admin.php');
    exit;
}

$pageTitle = 'CakeCraft – Homemade Cakes Delivered';
include 'includes/header.php';

// Fetch 3 featured products for the homepage preview
$featured = getDB()
    ->query("SELECT * FROM products WHERE stock > 0 ORDER BY id LIMIT 6")
    ->fetchAll();
    ?>

<section class="section" id="featured">
    <div class="container">
        <div class="section-header">
            <h2>⭐ Featured Cakes</h2>
            <p>Our top picks — freshly baked daily.</p>
        </div>

        <!-- Same grid as products.php -->
        <div style="
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:1.5rem;
            margin-bottom:1rem;">

        <?php foreach ($featured as $p):
            $imgFile  = trim($p['image'] ?? '');
            $imgPath  = $imgFile !== '' ? 'assets/images/cakes/' . $imgFile : '';
            $hasImage = !empty($imgPath);
            $emoji    = htmlspecialchars($p['emoji'] ?? '🎂');
            $color1   = htmlspecialchars($p['color'] ?? '#FF6B9D');
            $isOOS    = isset($p['stock']) && (int)$p['stock'] === 0;
        ?>
        <div class="product-card"
             style="background:#fff;border-radius:20px;overflow:hidden;
                    box-shadow:0 2px 16px rgba(0,0,0,.06);
                    border:1px solid transparent;display:flex;
                    flex-direction:column;transition:all .3s ease">

            <!-- Image — identical logic to products.php -->
            <div style="height:200px;overflow:hidden;position:relative;
                        background:linear-gradient(145deg,<?= $color1 ?>33,<?= $color1 ?>88);
                        display:flex;align-items:center;justify-content:center">

                <?php if ($hasImage): ?>
                    <img src="<?= htmlspecialchars($imgPath) ?>"
                         alt="<?= htmlspecialchars($p['name'] ?? '') ?>"
                         loading="lazy"
                         style="width:100%;height:100%;object-fit:cover;display:block"
                         onerror="this.style.display='none';
                                  this.nextElementSibling.style.display='flex'">
                    <div style="display:none;width:100%;height:100%;position:absolute;
                                inset:0;align-items:center;justify-content:center;
                                font-size:4rem"><?= $emoji ?></div>
                <?php else: ?>
                    <span style="font-size:4rem"><?= $emoji ?></span>
                <?php endif; ?>

                <?php if ($isOOS): ?>
                <div style="position:absolute;inset:0;background:rgba(0,0,0,.5);
                            display:flex;align-items:center;justify-content:center">
                    <span style="background:#c0392b;color:#fff;border-radius:50px;
                                 padding:.3rem .9rem;font-size:.8rem;font-weight:700">
                        Out of Stock
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Card body -->
            <div style="padding:1.1rem 1.25rem 1.25rem;flex:1;display:flex;flex-direction:column">
                <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;
                            letter-spacing:1px;color:var(--pink);margin-bottom:.3rem">
                    <?= htmlspecialchars($p['category'] ?? '') ?>
                </div>
                <div style="font-family:'Playfair Display',serif;font-size:1.05rem;
                            font-weight:600;color:var(--choc);margin-bottom:.4rem">
                    <?= htmlspecialchars($p['name'] ?? '') ?>
                    <?php if (strtolower($p['category'] ?? '') === 'cake'): ?>
                    <span style="font-size:.75rem;color:#60b246;font-weight:700">(500g)</span>
                    <?php endif; ?>
                </div>
                <div style="font-size:.83rem;color:#757575;line-height:1.5;
                            flex:1;margin-bottom:.85rem;
                            display:-webkit-box;-webkit-line-clamp:2;
                            -webkit-box-orient:vertical;overflow:hidden">
                    <?= htmlspecialchars($p['description'] ?? '') ?>
                </div>

            </div>
        </div>
        <?php endforeach; ?>
        </div><!-- /grid -->

        <!-- Responsive -->
        <style>
        @media (max-width:900px) {
            div[style*="repeat(3,1fr)"] { grid-template-columns:repeat(2,1fr) !important; }
        }
        @media (max-width:560px) {
            div[style*="repeat(3,1fr)"] { grid-template-columns:1fr !important; }
        }
        </style>

        <div class="text-center mt-3">
            <a href="products.php" class="btn btn-outline">View All Cakes →</a>
        </div>
    </div>
</section>
<!-- ── Testimonials ─────────────────────────────────────────── -->
<section class="testimonials">
    <div class="section-header">
        <h2>What our customers say</h2>
        <p>Real reviews from real cake lovers.</p>
    </div>
    <div class="testimonials-grid">
        <div class="testimonial-card">
            <div class="stars">⭐⭐⭐⭐⭐</div>
            <p>"The Red Velvet Royale was absolutely stunning — moist, perfectly frosted, and arrived on time. Best cake I've had in years!"</p>
            <div class="reviewer">— Priya M., Mumbai</div>
        </div>
        <div class="testimonial-card">
            <div class="stars">⭐⭐⭐⭐⭐</div>
            <p>"Ordered the Mango Bliss for my daughter's birthday. She was thrilled! The flavour was authentic and fresh. Will order again."</p>
            <div class="reviewer">— Rahul S., Pune</div>
        </div>
        <div class="testimonial-card">
            <div class="stars">⭐⭐⭐⭐⭐</div>
            <p>"Love the Blueberry Cheesecake — creamy, perfectly chilled, and the blueberry topping was a dream. Payment was super smooth too!"</p>
            <div class="reviewer">— Anjali K., Thane</div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>