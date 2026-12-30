<?php
// products.php  [REDESIGNED – Swiggy/Zomato style cards]
// ALL JS logic unchanged. Only card HTML + CSS updated.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once 'config/db.php';
require_once 'includes/guards.php';
requireUser();

$pageTitle = 'Our Cakes – CakeCraft';
$products  = getDB()->query("SELECT * FROM products ORDER BY category, id")->fetchAll();

$byCategory = [];
foreach ($products as $p) {
    $byCategory[$p['category']][] = $p;
}

// Bestseller product IDs (first 4 by default — adjust as needed)
// You can also add a 'bestseller' column to DB and use that
$bestsellerIds = [1, 3, 4, 6]; // adjust these IDs to match your top sellers

// Fallback gradient per cake (used if image file missing)
$fallbackGradients = [
    'Classic Chocolate Fudge' => ['#3E1C00','#7B3F00'],
    'Strawberry Dream'        => ['#FF6B8A','#FF9BB0'],
    'Butter Scotch Delight'   => ['#D4880C','#F5A623'],
    'Red Velvet Royale'       => ['#8B0000','#C0392B'],
    'Mango Bliss'             => ['#E67E00','#F39C12'],
    'Blueberry Cheesecake'    => ['#4A1580','#7D3C98'],
    'Black Forest Gateau'     => ['#1A0A00','#3D1200'],
    'Pineapple Pastry'        => ['#C8A400','#E8C000'],
    'Lemon Drizzle'           => ['#B8A000','#D4BE00'],
    'Carrot Walnut Cake'      => ['#B34700','#D4630C'],
    'Oreo Cream Cake'         => ['#1A1A1A','#2D2D2D'],
    'Vanilla Bean Pound'      => ['#C8A878','#E8C898'],
    'Coffee Walnut Cake'      => ['#3E2000','#6F4E37'],
    'Gulab Jamun Cake'        => ['#8B1A1A','#C0392B'],
    'Toffee Banana Cake'      => ['#A06000','#C87800'],
    'Rose Cardamom Cake'      => ['#C0607A','#E0809A'],
    'Choco Hazelnut Drip'     => ['#2C1000','#5C2D00'],
    'Pistachio Cake'          => ['#1E6B3A','#27AE60'],
    'Tiramisu Cake'           => ['#4A3000','#8D6E63'],
    'Coconut Raffaello'       => ['#B8A090','#D4C0B0'],
];




include 'includes/header.php';
?>

<!-- ── Search / Sort bar ─────────────────────────────────────── -->
<div class="page-banner">
    <h1>🎂 Our Cake Menu</h1>
    <p>Fresh to order &middot; <?= count($products) ?> varieties</p>
</div>

<div class="search-bar-wrap">
    <input type="text" id="searchBox" placeholder="🔍 Search cakes…"
           oninput="filterCakes()" autocomplete="off" class="search-input"
           onfocus="this.style.borderColor='var(--pink)'"
           onblur="this.style.borderColor='#e8e8e8'">
    <select id="sortBox" onchange="sortCakes()" class="sort-select">
        <option value="">Sort by…</option>
        <option value="low">Price: Low → High</option>
        <option value="high">Price: High → Low</option>
        <option value="name">Name A–Z</option>
    </select>
</div>

<!-- Pre-declare JS objects so inline product scripts can populate them -->
<script>
var priceMap   = {};   // { productId: { "500g": 450, "1kg": 810 } }
var basePrices = {};   // { productId: 450 }
</script>

<!-- ── Styles: vertical grid card design ─────────────────────── -->
<style>
/* ─── Search bar ─── */
.search-bar-wrap {
    background: #fff;
    padding: 1rem 2rem;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    gap: .85rem;
    align-items: center;
    flex-wrap: wrap;
    position: sticky;
    top: 64px;
    z-index: 90;
}
.search-input {
    flex: 1;
    min-width: 200px;
    padding: .65rem 1.1rem;
    border: 1.5px solid #e8e8e8;
    border-radius: 8px;
    font-family: 'Nunito', sans-serif;
    font-size: .95rem;
    outline: none;
    background: #fafafa;
    transition: border-color .2s;
}
.sort-select {
    padding: .65rem 1rem;
    border: 1.5px solid #e8e8e8;
    border-radius: 8px;
    font-family: 'Nunito', sans-serif;
    font-size: .9rem;
    color: #333;
    background: #fafafa;
    outline: none;
    cursor: pointer;
}

/* ─── Section header (category divider like Swiggy) ─── */
.menu-category-header {
    display: flex;
    align-items: center;
    gap: .85rem;
    margin: 2.5rem 0 1.25rem;
    cursor: pointer;
    user-select: none;
}
.menu-category-header h2 {
    font-size: 1.25rem;
    color: #282c3f;
    font-family: 'Nunito', sans-serif;
    font-weight: 800;
    letter-spacing: -.2px;
}
.menu-category-count {
    font-size: .85rem;
    color: #93959f;
    font-weight: 600;
}
.menu-divider {
    flex: 1;
    height: 1px;
    background: #e9e9eb;
}
.category-toggle {
    font-size: .8rem;
    color: #93959f;
    transition: transform .25s;
}
.category-section.collapsed .category-toggle { transform: rotate(-90deg); }
.category-section.collapsed .menu-item-list  { display: none; }

/* ─── Grid layout: 3 columns desktop, 2 tablet, 1 mobile ─── */
.menu-item-list {
    display: grid;
    grid-template-columns: repeat(3, 1fr);   /* exactly 3 per row */
    gap: 1.5rem;
    margin-bottom: 1rem;
}

/* ─── THE CARD: vertical, image on top ─── */
/* Exactly 3 per row */
.menu-item-list {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin-bottom: 1rem;
}
@media (max-width: 900px) {
    .menu-item-list { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 560px) {
    .menu-item-list { grid-template-columns: 1fr; }
}

/* Image wrapper inside card */
.menu-item-img-wrap {
    width: 100%;
    height: 200px;
    overflow: hidden;
    border-radius: 16px 16px 0 0;
    background: #f5f5f5;
    position: relative;
    flex-shrink: 0;
}
.menu-item-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.4s ease;
}
.product-card:hover .menu-item-img { transform: scale(1.05); }

.menu-item-img-fallback {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
}

/* Veg/non-veg dot */
.menu-veg-dot {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px; height: 18px;
    border: 1.5px solid #0f8a65;
    border-radius: 3px;
    flex-shrink: 0;
    margin-bottom: .2rem;
}
.menu-veg-dot::after {
    content: '';
    width: 8px; height: 8px;
    border-radius: 50%;
    background: #0f8a65;
}

/* Bestseller badge */
.menu-bestseller {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    background: #fff7ed;
    border: 1px solid #f59e0b;
    color: #b45309;
    font-size: .72rem;
    font-weight: 700;
    padding: .15rem .55rem;
    border-radius: 4px;
    text-transform: uppercase;
    letter-spacing: .4px;
    width: fit-content;
    margin-bottom: .1rem;
}

/* Cake name */
.menu-item-name {
    font-family: 'Nunito', sans-serif;
    font-size: 1rem;
    font-weight: 800;
    color: #282c3f;
    line-height: 1.3;
}

/* Price */
.menu-item-price {
    font-family: 'Nunito', sans-serif;
    font-size: .97rem;
    font-weight: 700;
    color: #282c3f;
}

/* Description — 2 lines max */
.menu-item-desc {
    font-family: 'Nunito', sans-serif;
    font-size: .83rem;
    color: #93959f;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Weight dropdown (compact) */
.menu-weight-select {
    width: auto;
    max-width: 160px;
    padding: .35rem .65rem;
    border: 1.5px solid #d4d5d9;
    border-radius: 6px;
    font-family: 'Nunito', sans-serif;
    font-size: .82rem;
    font-weight: 600;
    color: #282c3f;
    background: #fafafa;
    outline: none;
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath fill='%2393959f' d='M5 6L0 0h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 8px center;
    padding-right: 1.75rem;
    transition: border-color .2s;
    margin-top: .25rem;
}
.menu-weight-select:focus { border-color: #282c3f; }

/* Image + button container — sits at TOP of vertical card */
.menu-item-right {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: .6rem;
    width: 100%;
    padding: 0 0 .75rem;
}

/* Cake image — full card width, top rounded corners only */
.menu-item-img-wrap {
    width: 100%;
    height: 200px;
    border-radius: 0;   /* card already has border-radius+overflow:hidden */
    overflow: hidden;
    position: relative;
    background: #f5f5f5;
    flex-shrink: 0;
}
.menu-item-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .4s ease;
}
.menu-item:hover .menu-item-img { transform: scale(1.04); }

/* Emoji fallback inside image wrap */
.menu-item-img-fallback {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3.2rem;
}

/* Out of stock overlay on image */
.menu-oos-overlay {
    position: absolute;
    inset: 0;
    background: rgba(255,255,255,.65);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
}
.menu-oos-text {
    font-size: .72rem;
    font-weight: 800;
    color: #c0392b;
    text-transform: uppercase;
    letter-spacing: .5px;
}

/* ADD button — Swiggy style */
.menu-add-btn {
    margin-top: 0;
    background: #fff;
    color: #60b246;
    border: 1.5px solid #60b246;
    border-radius: 8px;
    font-family: 'Nunito', sans-serif;
    font-weight: 800;
    font-size: .9rem;
    letter-spacing: .8px;
    padding: .42rem 1.25rem;
    cursor: pointer;
    box-shadow: 0 2px 10px rgba(0,0,0,.1);
    transition: background .2s, color .2s, transform .15s;
    width: 100px;
    text-align: center;
}
.menu-add-btn:hover {
    background: #60b246;
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(96,178,70,.3);
}
.menu-add-btn:active { transform: translateY(0); }
.menu-add-btn:disabled {
    color: #ccc;
    border-color: #ddd;
    background: #f8f8f8;
    cursor: not-allowed;
    box-shadow: none;
    transform: none;
}
/* Customisable sits directly under ADD — no overlap */
.menu-customisable { margin-top: 0; }

/* "Customisable" text */
.menu-customisable {
    font-family: 'Nunito', sans-serif;
    font-size: .72rem;
    color: #93959f;
    font-weight: 600;
    margin-top: .3rem;
    text-align: center;
    letter-spacing: .2px;
}

/* Qty control */
.menu-qty-control {
    display: flex;
    align-items: center;
    gap: 0;
    background: #60b246;
    border-radius: 8px;
    overflow: hidden;
    margin-top: 0;
    box-shadow: 0 2px 10px rgba(96,178,70,.3);
    width: 100px;
}
.menu-qty-btn {
    background: none;
    border: none;
    color: #fff;
    font-size: 1.1rem;
    font-weight: 700;
    width: 30px; height: 34px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
}
.menu-qty-btn:hover { background: rgba(0,0,0,.1); }
.menu-qty-num {
    flex: 1;
    color: #fff;
    font-family: 'Nunito', sans-serif;
    font-weight: 800;
    font-size: .9rem;
    text-align: center;
    letter-spacing: .5px;
}

/* ─── Container tweaks ─── */
.menu-section-wrap { padding: 0 2rem 2rem; max-width: 1200px; margin: 0 auto; }

/* ─── Mobile responsive ─── */
@media (max-width: 900px) {
    .menu-item-list { grid-template-columns: repeat(2, 1fr); gap: 1rem; }
}
@media (max-width: 560px) {
    .menu-item-list { grid-template-columns: 1fr; }
    .menu-item-img-wrap { height: 180px; }
    .menu-section-wrap { padding: 0 .85rem 1.5rem; }
    .search-bar-wrap { padding: .75rem 1rem; }
}
</style>

<!-- ── Product Menu ───────────────────────────────────────────── -->
<div class="menu-section-wrap">

    <?php foreach ($byCategory as $cat => $items): ?>
    <div class="category-section" id="cat-<?= htmlspecialchars($cat) ?>">

        <!-- Category header (clickable to collapse) -->
        <div class="menu-category-header"
             onclick="toggleCategory('<?= htmlspecialchars($cat) ?>')">
            <h2><?= htmlspecialchars($cat) ?>s</h2>
            <span class="menu-category-count">(<?= count($items) ?>)</span>
            <div class="menu-divider"></div>
            <span class="category-toggle">▼</span>
        </div>

        <div class="menu-item-list" id="grid-<?= htmlspecialchars($cat) ?>">

            <?php foreach ($items as $p):
                $isOOS      = isset($p['stock']) && (int)$p['stock'] === 0;
                $isBest     = in_array((int)$p['id'], $bestsellerIds);

                // Parse weights
                $weights    = !empty($p['weights'])
                              ? array_map('trim', explode(',', $p['weights']))
                              : ['500g', '1kg'];

                // Parse price_per_weight JSON
                $priceMap2  = [];
                if (!empty($p['price_per_weight'])) {
                    $priceMap2 = json_decode($p['price_per_weight'], true) ?? [];
                }
                $basePrice  = (float)$p['price'];

                // Image — use DB field if exists, else show emoji fallback
                $hasImage   = !empty($p['image']);
                $fb         = $fallbackGradients[$p['name']] ?? ['#FF6B9D','#E8457A'];
                $emoji      = $emojiMap[$p['name']] ?? '🎂';
            ?>
            <div class="menu-item product-card fade-in"
                 data-name="<?= strtolower(htmlspecialchars($p['name'])) ?>"
                 data-price="<?= $basePrice ?>">

                <!-- TOP: Image (rendered first for vertical layout) -->
                <!-- info follows below -->
                <div class="menu-item-info" style="order:2">

                    <!-- Veg dot -->
                    <div class="menu-veg-dot" title="Vegetarian"></div>

                    <!-- Bestseller badge -->
                    <?php if ($isBest): ?>
                    <div class="menu-bestseller">⭐ Bestseller</div>
                    <?php endif; ?>

                    <div class="menu-item-name">
    <?= htmlspecialchars($p['name']) ?>

    <?php
    $category = strtolower(trim($p['category'] ?? ''));

    if ($category === 'cake') {
        echo '<span style="font-size:.78rem;color:#60b246;font-weight:700;white-space:nowrap;margin-left:.2rem">(500g)</span>';
    } elseif ($category === 'cheesecake' || $category === 'pastry') {
        echo '<span style="font-size:.78rem;color:#60b246;font-weight:700;white-space:nowrap;margin-left:.2rem">(1pc)</span>';
    }
    ?>
</div>
                    <!-- Price (updates with weight) -->
                    <div class="menu-item-price"
     id="card-price-<?= $p['id'] ?>"
     data-baseprice="<?= $basePrice ?>">
    ₹<?= number_format($basePrice, 0) ?>
</div>

                    <!-- Description (2 lines) -->
                    <div class="menu-item-desc"><?= htmlspecialchars($p['description']) ?></div>

                    <!-- Weight dropdown removed — base price used -->

                </div>

                <!-- IMAGE + ADD (order:1 = renders on top in vertical card) -->
                <div class="menu-item-right" style="order:1">

                    <!-- Image -->
                    <div class="menu-item-img-wrap">
                        <?php if ($hasImage): ?>
                        <img class="menu-item-img"
                             src="assets/images/cakes/<?= htmlspecialchars($p['image']) ?>"
                             alt="<?= htmlspecialchars($p['name']) ?>"
                             loading="lazy"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div class="menu-item-img-fallback"
                             style="display:none;background:linear-gradient(145deg,<?= $fb[0] ?>,<?= $fb[1] ?>)">
                            <?= $emoji ?>
                        </div>
                        <?php else: ?>
                        <!-- No image in DB — show emoji gradient -->
                        <div class="menu-item-img-fallback"
                             style="background:linear-gradient(145deg,<?= $fb[0] ?>,<?= $fb[1] ?>)">
                            <?= $emoji ?>
                        </div>
                        <?php endif; ?>

                        <?php if ($isOOS): ?>
                        <div class="menu-oos-overlay">
                            <span class="menu-oos-text">Out of Stock</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- ADD button (Swiggy style) or Out of Stock -->
                    <?php if (!$isOOS): ?>

<div class="menu-qty-control" style="margin-bottom:.5rem;">
    <button type="button"
            class="menu-qty-btn"
            onclick="changeQty(<?= $p['id'] ?>,-1)">
        −
    </button>

    <span class="menu-qty-num"
          id="pdqty-<?= $p['id'] ?>">1</span>

    <button type="button"
            class="menu-qty-btn"
            onclick="changeQty(<?= $p['id'] ?>,1)">
        +
    </button>
</div>

<button class="menu-add-btn"
        id="addbtn-<?= $p['id'] ?>"
        onclick="addToCartWithQty(<?= $p['id'] ?>, this)">
    ADD TO CART
</button>

<?php else: ?>

<button class="menu-add-btn" disabled>
    OUT OF STOCK
</button>

<?php endif; ?>
                </div>
                <!-- ── Reviews section per card (shown on click) ── -->
<div id="review-panel-<?= (int)$p['id'] ?>" style="display:none;padding:.75rem;border-top:1px solid #fce4ec">

    <!-- Star rating input -->
    <?php if (!empty($_SESSION['user_id'])): ?>
    <div style="margin-bottom:.75rem">
        <div style="font-size:.82rem;font-weight:700;color:var(--choc);margin-bottom:.4rem">
            Rate this cake:
        </div>
        <div class="star-input" id="stars-<?= (int)$p['id'] ?>" data-pid="<?= (int)$p['id'] ?>">
            <?php for ($s = 1; $s <= 5; $s++): ?>
            <span onclick="setStar(<?= (int)$p['id'] ?>, <?= $s ?>)"
                  style="font-size:1.4rem;cursor:pointer;color:#ddd;transition:color .15s"
                  data-val="<?= $s ?>">★</span>
            <?php endfor; ?>
        </div>
        <textarea id="rtext-<?= (int)$p['id'] ?>" rows="2" placeholder="Write a review (optional)…"
                  style="width:100%;margin-top:.4rem;padding:.5rem .7rem;border:1.5px solid #f0e0ea;
                         border-radius:8px;font-family:'Nunito',sans-serif;font-size:.85rem;outline:none;resize:none"></textarea>
        <button onclick="submitReview(<?= (int)$p['id'] ?>)"
                style="margin-top:.4rem;padding:.38rem 1rem;background:var(--pink);color:#fff;
                       border:none;border-radius:50px;font-family:'Nunito',sans-serif;
                       font-weight:700;font-size:.82rem;cursor:pointer">
            Submit Review
        </button>
        <span id="rmsg-<?= (int)$p['id'] ?>" style="font-size:.78rem;margin-left:.5rem;font-weight:600"></span>
    </div>
    <?php endif; ?>

    <!-- Display reviews -->
    <div id="rlist-<?= (int)$p['id'] ?>" style="font-size:.82rem;color:#555">
        <em>Loading reviews…</em>
    </div>
</div>

<button onclick="toggleReviews(<?= (int)$p['id'] ?>)"
        style="width:100%;padding:.4rem;background:none;border:none;border-top:1px solid #fce4ec;
               font-family:'Nunito',sans-serif;font-size:.8rem;color:var(--pink);
               font-weight:700;cursor:pointer">
    💬 Reviews &amp; Ratings
</button>

            </div>


            <!-- Pass price map to JS (unchanged from before) -->
            <script>
            priceMap[<?= $p['id'] ?>]   = <?= json_encode($priceMap2) ?>;
            basePrices[<?= $p['id'] ?>] = <?= $basePrice ?>;
            </script>

            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- No results -->
    <div id="noResults" style="display:none;text-align:center;padding:4rem 2rem">
        <div style="font-size:3rem;margin-bottom:1rem">🔍</div>
        <h3>No cakes found</h3>
        <p style="color:var(--text-lt);margin-top:.5rem">Try a different search term.</p>
    </div>

</div>

<!-- ── JS: ALL EXISTING FUNCTIONS UNCHANGED ─────────────────── -->
<script>
// qtyMap only — priceMap and basePrices declared above before product loop
const qtyMap = {};

/* Weight change: update price display */
function onWeightChange(id, weight) {
    const map       = priceMap[id] || {};
    const price     = map[weight]  || basePrices[id] || 0;
    const cardPrice = document.getElementById('card-price-' + id);
    const pill      = document.getElementById('price-pill-' + id);
    if (cardPrice) cardPrice.innerHTML = '₹' + Math.round(price).toLocaleString('en-IN');
    if (pill)      pill.textContent    = '₹' + Math.round(price).toLocaleString('en-IN');
}

/* Qty control (hidden internally, value read in addToCartWithQty) */
function changeQty(id, delta) {

    if (!qtyMap[id]) qtyMap[id] = 1;

    qtyMap[id] = Math.max(1, qtyMap[id] + delta);

    const qtyEl = document.getElementById('pdqty-' + id);

    if (qtyEl) {
        qtyEl.textContent = qtyMap[id];
    }

    const priceEl = document.getElementById('card-price-' + id);

    if (priceEl) {

        const basePrice = parseFloat(priceEl.dataset.baseprice);

        const totalPrice = basePrice * qtyMap[id];

        priceEl.innerHTML =
            '₹' + totalPrice.toLocaleString('en-IN');
    }
}

/* Add to cart — weight removed, always uses base price */
function addToCartWithQty(id, btnEl) {

    const qty = qtyMap[id] || 1;

    addToCart(id, qty, '500g', btnEl);

    qtyMap[id] = 1;

    const qtyEl = document.getElementById('pdqty-' + id);

    if (qtyEl) qtyEl.textContent = 1;

    const priceEl = document.getElementById('card-price-' + id);

    if (priceEl) {

        const basePrice =
            parseFloat(priceEl.dataset.baseprice);

        priceEl.innerHTML =
            '₹' + basePrice.toLocaleString('en-IN');
    }
}

/* Search filter */
function filterCakes() {
    const q = document.getElementById('searchBox').value.toLowerCase();
    const cards = document.querySelectorAll('.product-card');
    let visible = 0;
    cards.forEach(c => {
        const show = (c.dataset.name || '').includes(q);
        c.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('noResults').style.display = visible === 0 ? 'block' : 'none';
}

/* Sort */
function sortCakes() {
    const val = document.getElementById('sortBox').value;
    document.querySelectorAll('.menu-item-list').forEach(grid => {
        const cards = [...grid.querySelectorAll('.product-card')];
        cards.sort((a, b) => {
            if (val === 'low')  return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
            if (val === 'high') return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
            if (val === 'name') return a.dataset.name.localeCompare(b.dataset.name);
            return 0;
        });
        cards.forEach(c => grid.appendChild(c));
    });
}

/* Category collapse/expand */
function toggleCategory(cat) {
    const sec = document.getElementById('cat-' + cat);
    if (sec) sec.classList.toggle('collapsed');
}
</script>
<script>
var selectedStars = {};

function setStar(pid, val) {
    selectedStars[pid] = val;
    document.querySelectorAll('#stars-' + pid + ' span').forEach(function(s) {
        s.style.color = parseInt(s.dataset.val) <= val ? '#F59E0B' : '#ddd';
    });
}

function submitReview(pid) {
    var rating = selectedStars[pid] || 0;
    var text   = (document.getElementById('rtext-' + pid) || {}).value || '';
    var msg    = document.getElementById('rmsg-' + pid);

    if (!rating) { if(msg) { msg.style.color='#c0392b'; msg.textContent='Please select a star rating.'; } return; }

    var fd = new FormData();
    fd.append('product_id',  pid);
    fd.append('rating',      rating);
    fd.append('review_text', text);

    fetch('reviews.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(data => {
        if (msg) { msg.style.color = data.success ? '#166534' : '#c0392b'; msg.textContent = data.message; }
        if (data.success) loadReviews(pid);
    })
    .catch(err => { if(msg) { msg.style.color='#c0392b'; msg.textContent='Error: '+err.message; } });
}

function loadReviews(pid) {
    fetch('reviews.php?product_id=' + pid)
    .then(r => r.json())
    .then(data => {
        var el = document.getElementById('rlist-' + pid);
        if (!el) return;
        if (!data.reviews || !data.reviews.length) {
            el.innerHTML = '<em style="color:#9E9E9E">No reviews yet. Be the first!</em>'; return;
        }
        var stars = function(n) { return '★'.repeat(n) + '☆'.repeat(5-n); };
        var html  = '<div style="margin-bottom:.4rem;font-weight:700;color:#F59E0B">'
                  + stars(Math.round(data.avg)) + ' ' + data.avg + ' (' + data.count + ' reviews)</div>';
        data.reviews.forEach(function(r) {
            html += '<div style="padding:.4rem 0;border-bottom:1px dashed #fce4ec">'
                  + '<span style="color:#F59E0B">' + stars(r.rating) + '</span> '
                  + '<strong>' + r.user_name + '</strong> '
                  + '<span style="color:#9E9E9E;font-size:.75rem">'
                  + new Date(r.created_at).toLocaleDateString('en-IN') + '</span><br>'
                  + (r.review_text ? '<span>' + r.review_text + '</span>' : '')
                  + '</div>';
        });
        el.innerHTML = html;
    });
}

function toggleReviews(pid) {
    var panel = document.getElementById('review-panel-' + pid);
    if (!panel) return;
    var open = panel.style.display === 'block';
    panel.style.display = open ? 'none' : 'block';
    if (!open) loadReviews(pid);
}
</script>

<?php include 'includes/footer.php'; ?>
