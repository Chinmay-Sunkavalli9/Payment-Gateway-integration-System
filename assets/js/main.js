/* =============================================================
   CakeCraft – main.js  [FINAL FIXED]
   Fixes: Network error, JSON parse errors, weight handling
   ============================================================= */

/* ── Toast Notification ────────────────────────────────────── */
function showToast(message, type = 'success') {
    const old = document.getElementById('cake-toast');
    if (old) old.remove();

    const toast = document.createElement('div');
    toast.id = 'cake-toast';
    toast.textContent = message;
    Object.assign(toast.style, {
        position:     'fixed',
        bottom:       '2rem',
        right:        '2rem',
        background:   type === 'success' ? '#4A1942' : '#c0392b',
        color:        '#fff',
        padding:      '.85rem 1.5rem',
        borderRadius: '50px',
        fontFamily:   'Nunito, sans-serif',
        fontWeight:   '700',
        fontSize:     '.95rem',
        boxShadow:    '0 8px 32px rgba(0,0,0,.25)',
        zIndex:       '9999',
        transform:    'translateY(20px)',
        opacity:      '0',
        transition:   'all .35s cubic-bezier(.4,0,.2,1)',
        maxWidth:     '320px',
    });
    document.body.appendChild(toast);
    requestAnimationFrame(() => {
        toast.style.transform = 'translateY(0)';
        toast.style.opacity   = '1';
    });
    setTimeout(() => {
        toast.style.transform = 'translateY(20px)';
        toast.style.opacity   = '0';
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

/* ── Update Cart Badge ─────────────────────────────────────── */
function updateCartBadge(count) {
    let badge = document.querySelector('.cart-badge');
    const cartLink = document.querySelector('.cart-link');
    if (!cartLink) return;

    if (count > 0) {
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'cart-badge';
            cartLink.appendChild(badge);
        }
        badge.textContent = count;
    } else {
        if (badge) badge.remove();
    }
}

/* ── FIXED: Always correct cart URL ───────────────────────── */
function getAjaxUrl() {
    // Always resolve to cart-ajax.php in the same folder as current page
    var path = window.location.pathname;
    var dir  = path.substring(0, path.lastIndexOf('/') + 1);
    return dir + 'cart-ajax.php';
}

/* ── Add to Cart (FINAL FIXED) ────────────────────────────── */
/* ── Get AJAX URL ──────────────────────────────────────────── */
function getAjaxUrl() {
    var path = window.location.pathname;
    var dir  = path.substring(0, path.lastIndexOf('/') + 1);
    return dir + 'cart-ajax.php';
}

/* ── Add to Cart — fixed: btnEl, formData, fetch ──────────── */
function addToCart(productId, qty, weight, btnEl) {
    qty    = qty    || 1;
    weight = weight || '500g';

    // Read weight from dropdown if present on page
    if (!weight || weight === '500g') {
        var sel = document.getElementById('weight-' + productId);
        if (sel && sel.value) weight = sel.value;
    }

    // Find button if not passed
    if (!btnEl) {
        btnEl = document.getElementById('addbtn-' + productId);
    }

    // Save original button state
    var originalHtml = btnEl ? (btnEl.innerHTML || 'ADD') : 'ADD';

    // Show loading state
    if (btnEl) {
        btnEl.disabled  = true;
        btnEl.innerHTML = '⏳ Adding…';
    }

    // Build POST data
    var formData = new FormData();
    formData.append('action',     'add');
    formData.append('product_id', productId);
    formData.append('quantity',   qty);
    formData.append('weight',     weight);
    formData.append('size',       weight); // alias

    fetch(getAjaxUrl(), {
        method: 'POST',
        body:   formData
    })
    .then(function(response) {
        // Read as text first so we can show PHP errors in console
        return response.text();
    })
    .then(function(text) {
        var data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error('[CakeCraft] cart-ajax.php returned non-JSON:', text.substring(0, 500));
            if (btnEl) {
                btnEl.disabled  = false;
                btnEl.innerHTML = originalHtml;
                btnEl.style.background = '';
            }
            showToast('Server error — check F12 console', 'error');
            return;
        }

        if (data.success) {
            // ✅ Success feedback on button
            if (btnEl) {
                btnEl.innerHTML = '✓ Added!';
                btnEl.style.background = 'linear-gradient(135deg,#27AE60,#1E8449)';
                setTimeout(function() {
                    btnEl.disabled  = false;
                    btnEl.innerHTML = originalHtml;
                    btnEl.style.background = '';
                }, 1800);
            }
            showToast('🎂 ' + (data.message || 'Added to cart!'), 'success');
            updateCartBadge(data.cartCount);
        } else {
            if (btnEl) {
                btnEl.disabled  = false;
                btnEl.innerHTML = originalHtml;
                btnEl.style.background = '';
            }
            showToast(data.message || 'Could not add to cart.', 'error');
        }
    })
    .catch(function(err) {
        console.error('[CakeCraft] Fetch failed:', err);
        if (btnEl) {
            btnEl.disabled  = false;
            btnEl.innerHTML = originalHtml;
            btnEl.style.background = '';
        }
        showToast('Connection error: ' + err.message, 'error');
    });
}

/* ── updateSizeLabel (called from weight dropdown) ─────────── */
function updateSizeLabel(productId, selectedSize) {
    var nameEl = document.getElementById('cake-name-' + productId);
    if (!nameEl) return;
    if (!nameEl.dataset.basename) {
        nameEl.dataset.basename = (nameEl.textContent || '').replace(/\s*\(.*\)\s*$/, '').trim();
    }
    var span = nameEl.querySelector('.size-label');
    if (span) span.textContent = '(' + selectedSize + ')';
}
/* ── Smooth scroll ─────────────────────────────────────────── */
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) {
            e.preventDefault();
        
            target.scrollIntoView({ behavior: 'smooth' });
        }
    });
});