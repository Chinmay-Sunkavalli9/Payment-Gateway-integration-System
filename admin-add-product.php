<?php
// admin-add-product.php  [NEW] – Add new cake products (admin only)
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

require_once 'includes/guards.php';
requireAdmin(); // admin only — users redirected to products.php

$success = '';
$error   = '';

// Cake emoji options for the form
$emojiOptions = ['🎂','🍫','🍓','🍯','❤️','🥭','🫐','🍒','🍍','🍋','🥕','🍪','🤍','☕','🌹','🍌','🌸','🌰','🟢','🇮🇹','🥥','🎁','🌈','⭐'];

// Color presets
$colorOptions = [
    '#3E1C00','#FF6B8A','#D4880C','#8B0000','#E67E00',
    '#4A1580','#1A0A00','#C8A400','#B34700','#1A1A1A',
    '#C8A878','#3E2000','#8B1A1A','#A06000','#C0607A',
    '#2C1000','#1E6B3A','#4A3000','#B8A090','#7B2D8B',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ── Collect & validate ─────────────────────────────────
    $name        = trim($_POST['name']        ?? '');
    $description = trim($_POST['description'] ?? '');
    $category    = trim($_POST['category']    ?? 'Cake');
    $emoji       = trim($_POST['emoji']       ?? '🎂');
    $color       = trim($_POST['color']       ?? '#FF6B9D');
    $stock       = (int)($_POST['stock']      ?? 20);
    $basePrice   = (float)($_POST['base_price'] ?? 0);

    // Weight options (3 rows: label + price each)
    $weightLabels = $_POST['weight_label'] ?? [];
    $weightPrices = $_POST['weight_price'] ?? [];

    if (empty($name))             $error = 'Product name is required.';
    elseif (empty($description))  $error = 'Description is required.';
    elseif ($basePrice <= 0)      $error = 'Base price must be greater than 0.';
    elseif ($stock < 0)           $error = 'Stock cannot be negative.';
    else {
        // Build weights string and price_per_weight JSON
        $weightsArr  = [];
        $priceMapArr = [];
        foreach ($weightLabels as $i => $label) {
            $label = trim($label);
            $price = (float)($weightPrices[$i] ?? 0);
            if ($label && $price > 0) {
                $weightsArr[]         = $label;
                $priceMapArr[$label]  = $price;
            }
        }

        // Default weights if none provided
        if (empty($weightsArr)) {
            $weightsArr  = ['500g', '1kg'];
            $priceMapArr = ['500g' => $basePrice, '1kg' => round($basePrice * 1.8)];
        }

        $weightsStr      = implode(',', $weightsArr);
        $pricePerWeightJ = json_encode($priceMapArr);

        try {
            $pdo  = getDB();
            $stmt = $pdo->prepare("
                INSERT INTO products
                    (name, description, price, category, emoji, color,
                     weights, price_per_weight, stock)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $name, $description, $basePrice, $category,
                $emoji, $color, $weightsStr, $pricePerWeightJ, $stock
            ]);
            $success = "✅ \"$name\" added successfully! It will now appear on the products page.";
            // Clear form on success
            $name = $description = '';
            $basePrice = 0;
            $stock = 20;
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Add Product – Admin | CakeCraft';
include 'includes/header.php';
?>

<div class="page-banner">
    <h1>➕ Add New Cake</h1>
    <p>Fill in the details below — the cake will appear on the products page instantly.</p>
</div>

<section class="section">
    <div class="container" style="max-width:800px">

        <?php if ($success): ?>
        <div class="alert alert-success" style="font-size:1rem"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="form-card">
            <h3 style="display:flex;align-items:center;gap:.5rem">
                🎂 New Cake Details
            </h3>

            <form method="POST" action="admin-add-product.php" autocomplete="off">

                <!-- ── Basic Info ── -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Cake Name *</label>
                        <input type="text" name="name"
                               value="<?= htmlspecialchars($name ?? '') ?>"
                               placeholder="e.g. Chocolate Truffle Cake"
                               autocomplete="new-password" required>
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category" style="width:100%;padding:.75rem 1rem;border:2px solid #f0e0ea;border-radius:10px;font-family:'Nunito',sans-serif;font-size:.95rem;background:var(--off-white);outline:none">
                            <option value="Cake">Cake</option>
                            <option value="Cheesecake">Cheesecake</option>
                            <option value="Pastry">Pastry</option>
                            <option value="Special">Special</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" rows="3"
                              placeholder="Describe the cake — ingredients, taste, texture..."
                              autocomplete="new-password"
                              required><?= htmlspecialchars($description ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Base Price (₹) *</label>
                        <input type="number" name="base_price"
                               value="<?= $basePrice ?? '' ?>"
                               placeholder="e.g. 450"
                               min="1" step="1" required>
                        <small style="color:var(--text-lt);font-size:.78rem">Used when no weight is selected</small>
                    </div>
                    <div class="form-group">
                        <label>Stock Quantity *</label>
                        <input type="number" name="stock"
                               value="<?= $stock ?? 20 ?>"
                               placeholder="e.g. 20"
                               min="0" step="1" required>
                        <small style="color:var(--text-lt);font-size:.78rem">Set to 0 to mark Out of Stock</small>
                    </div>
                </div>

                <!-- ── Weight Options ── -->
                <div class="form-group">
                    <label>⚖ Weight Options & Prices</label>
                    <small style="color:var(--text-lt);font-size:.78rem;display:block;margin-bottom:.6rem">
                        Add up to 4 weight variants with individual prices. Leave blank to use base price only.
                    </small>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem" id="weightRows">
                        <?php foreach (['250g','500g','1kg','2kg'] as $i => $defaultW): ?>
                        <div style="display:flex;gap:.5rem;align-items:center;background:var(--pink-pale);padding:.6rem .75rem;border-radius:10px">
                            <input type="text"
                                   name="weight_label[]"
                                   value="<?= $defaultW ?>"
                                   placeholder="Weight (e.g. 500g)"
                                   style="flex:1;padding:.5rem .75rem;border:2px solid #f0e0ea;border-radius:8px;font-family:'Nunito',sans-serif;font-size:.88rem;outline:none"
                                   onfocus="this.style.borderColor='var(--pink)'"
                                   onblur="this.style.borderColor='#f0e0ea'">
                            <span style="color:var(--text-lt);font-size:.9rem;font-weight:700">₹</span>
                            <input type="number"
                                   name="weight_price[]"
                                   placeholder="Price"
                                   min="0" step="1"
                                   style="width:80px;padding:.5rem .6rem;border:2px solid #f0e0ea;border-radius:8px;font-family:'Nunito',sans-serif;font-size:.88rem;outline:none"
                                   onfocus="this.style.borderColor='var(--pink)'"
                                   onblur="this.style.borderColor='#f0e0ea'">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ── Visual Customization ── -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Emoji Icon</label>
                        <select name="emoji" style="width:100%;padding:.75rem 1rem;border:2px solid #f0e0ea;border-radius:10px;font-family:'Nunito',sans-serif;font-size:1.2rem;background:var(--off-white);outline:none">
                            <?php foreach ($emojiOptions as $e): ?>
                            <option value="<?= $e ?>"><?= $e ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Card Background Color</label>
                        <div style="display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.4rem">
                            <?php foreach ($colorOptions as $i => $col): ?>
                            <label style="cursor:pointer;position:relative">
                                <input type="radio" name="color" value="<?= $col ?>"
                                       <?= $i === 0 ? 'checked' : '' ?>
                                       style="position:absolute;opacity:0;width:0;height:0">
                                <div class="color-swatch" style="width:32px;height:32px;border-radius:8px;background:<?= $col ?>;border:2px solid transparent;transition:.2s"
                                     onclick="selectColor(this, '<?= $col ?>')"></div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- ── Preview ── -->
                <div style="margin-bottom:1.5rem">
                    <label style="display:block;font-weight:700;font-size:.88rem;color:var(--choc);margin-bottom:.75rem">
                        👁 Live Preview
                    </label>
                    <div style="display:inline-block;width:200px;border-radius:16px;overflow:hidden;box-shadow:var(--shadow-card);border:1px solid var(--pink-lt)">
                        <div id="previewVisual"
                             style="height:130px;background:linear-gradient(145deg,#3E1C00,#7B3F00);display:flex;align-items:center;justify-content:center;font-size:3.5rem;position:relative">
                            <span id="previewEmoji">🎂</span>
                        </div>
                        <div style="padding:.75rem">
                            <div id="previewName" style="font-family:'Playfair Display',serif;font-size:.9rem;font-weight:600;color:var(--choc)">Cake Name</div>
                            <div id="previewPrice" style="color:var(--pink);font-weight:700;font-size:.85rem;margin-top:.2rem">₹0</div>
                        </div>
                    </div>
                </div>

                <div style="display:flex;gap:1rem;flex-wrap:wrap">
                    <button type="submit" class="btn btn-primary" style="font-size:1.05rem">
                        ➕ Add Cake to Menu
                    </button>
                    <a href="admin.php" class="btn btn-outline">← Back to Dashboard</a>
                </div>

            </form>
        </div>
    </div>
</section>

<style>
.color-swatch:hover { transform: scale(1.15); border-color: #fff !important; box-shadow: 0 0 0 2px var(--pink); }
</style>

<script>
// ── Live preview update ────────────────────────────────────────
function updatePreview() {
    const name  = document.querySelector('[name="name"]').value  || 'Cake Name';
    const price = document.querySelector('[name="base_price"]').value || '0';
    const emoji = document.querySelector('[name="emoji"]').value || '🎂';
    document.getElementById('previewName').textContent  = name;
    document.getElementById('previewPrice').textContent = '₹' + parseInt(price).toLocaleString('en-IN');
    document.getElementById('previewEmoji').textContent = emoji;
}

document.querySelector('[name="name"]').addEventListener('input', updatePreview);
document.querySelector('[name="base_price"]').addEventListener('input', updatePreview);
document.querySelector('[name="emoji"]').addEventListener('change', function() {
    document.getElementById('previewEmoji').textContent = this.value;
});

// ── Color swatch selection ─────────────────────────────────────
function selectColor(el, color) {
    document.querySelectorAll('.color-swatch').forEach(s => s.style.border = '2px solid transparent');
    el.style.border = '2px solid #fff';
    el.style.boxShadow = '0 0 0 3px ' + color;
    document.getElementById('previewVisual').style.background =
        'linear-gradient(145deg,' + color + ',' + color + 'AA)';
}

// Highlight default color
document.querySelectorAll('.color-swatch')[0].style.border = '2px solid #fff';
</script>

<?php include 'includes/footer.php'; ?>
