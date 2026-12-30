/**
 * CakeCraft – Onboarding Guide
 * File: assets/js/onboarding.js
 *
 * What it does:
 *  1. Shows welcome popup to first-time users (localStorage flag)
 *  2. Walks through 3 tooltip steps on the products page
 *  3. Shows a progress bar during the tour
 *
 * Rules:
 *  - Zero dependencies (no jQuery, no libraries)
 *  - Does NOT touch any PHP/session logic
 *  - Does NOT modify existing JS
 *  - Entire guide can be skipped at any point
 */

(function () {
    'use strict';

    // ── Config ──────────────────────────────────────────────────
    var STORAGE_KEY    = 'cc_onboarding_done';   // localStorage flag
    var TOUR_KEY       = 'cc_tour_done';         // tour shown flag
    var currentPage    = window.location.pathname.split('/').pop() || 'index.php';
    var isProductsPage = currentPage === 'products.php';

    // ── Helpers ─────────────────────────────────────────────────
    function el(id)    { return document.getElementById(id); }
    function qs(sel)   { return document.querySelector(sel); }

    // ── 1. WELCOME POPUP ────────────────────────────────────────
    // Shows only once, on first visit after login (products page)
    function initWelcome() {
        if (!isProductsPage)                          return;
        if (localStorage.getItem(STORAGE_KEY) === '1') return;

        // Build popup HTML
        var overlay = document.createElement('div');
        overlay.className = 'cc-overlay';
        overlay.id        = 'ccOverlay';
        overlay.innerHTML = [
            '<div class="cc-welcome" role="dialog" aria-modal="true" aria-labelledby="ccWelcomeTitle">',
            '  <span class="cc-welcome-icon">👋</span>',
            '  <h2 id="ccWelcomeTitle">Welcome to CakeCraft!</h2>',
            '  <p class="cc-welcome-sub">Order fresh homemade cakes in 4 simple steps:</p>',
            '  <ul class="cc-steps-list">',
            '    <li><span class="cc-step-num">1</span><span class="cc-step-icon">🎂</span> Browse and choose your cake</li>',
            '    <li><span class="cc-step-num">2</span><span class="cc-step-icon">⚖️</span> Select weight (250g / 500g / 1kg)</li>',
            '    <li><span class="cc-step-num">3</span><span class="cc-step-icon">🛒</span> Add to cart</li>',
            '    <li><span class="cc-step-num">4</span><span class="cc-step-icon">💳</span> Checkout &amp; pay securely</li>',
            '  </ul>',
            '  <button class="cc-btn-gotit" id="ccGotIt">Got it! Let\'s go 🎉</button>',
            '</div>',
        ].join('');

        document.body.appendChild(overlay);

        // Animate in after paint
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                overlay.classList.add('cc-visible');
            });
        });

        // Close on "Got it"
        el('ccGotIt').addEventListener('click', function () {
            closeWelcome(true);  // true = start tour after
        });

        // Close on overlay click (outside card)
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) closeWelcome(false);
        });

        // Close on Escape
        document.addEventListener('keydown', function onKey(e) {
            if (e.key === 'Escape') { closeWelcome(false); document.removeEventListener('keydown', onKey); }
        });
    }

    function closeWelcome(startTour) {
        var overlay = el('ccOverlay');
        if (!overlay) return;
        overlay.style.opacity    = '0';
        overlay.style.transition = 'opacity .3s ease';
        setTimeout(function () {
            overlay.remove();
            localStorage.setItem(STORAGE_KEY, '1');
            if (startTour) setTimeout(initTour, 400);
        }, 320);
    }

    // ── 2. PROGRESS BAR ─────────────────────────────────────────
    var progressBar = null;
    var pbSteps = [
        { label: 'Choose Cake', icon: '🎂' },
        { label: 'Select Weight', icon: '⚖️' },
        { label: 'Add to Cart', icon: '🛒' },
        { label: 'Checkout', icon: '💳' },
    ];

    function buildProgressBar(activeIndex) {
        if (!progressBar) {
            progressBar = document.createElement('div');
            progressBar.className  = 'cc-progress-bar';
            progressBar.id         = 'ccProgressBar';
            document.body.appendChild(progressBar);
        }

        var html = '';
        pbSteps.forEach(function (step, i) {
            var cls = i < activeIndex ? 'done' : (i === activeIndex ? 'active' : '');
            var dot = i < activeIndex ? '✓' : (i + 1);
            html += '<div class="cc-pb-step ' + cls + '">';
            html += '  <div class="cc-pb-dot">' + dot + '</div>';
            html += '  <span>' + step.icon + ' ' + step.label + '</span>';
            html += '</div>';
            if (i < pbSteps.length - 1) {
                html += '<div class="cc-pb-arrow">›</div>';
            }
        });
        html += '<button class="cc-pb-close" id="ccPbClose" title="Close guide">✕</button>';

        progressBar.innerHTML = html;

        // Show
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                progressBar.classList.add('cc-pb-visible');
            });
        });

        el('ccPbClose').addEventListener('click', endTour);
    }

    function hideProgressBar() {
        if (!progressBar) return;
        progressBar.classList.remove('cc-pb-visible');
        setTimeout(function () {
            if (progressBar) { progressBar.remove(); progressBar = null; }
        }, 350);
    }

    // ── 3. TOOLTIP SYSTEM ───────────────────────────────────────
    var tooltip      = null;
    var currentStep  = 0;
    var highlightedEl = null;

    // Tour steps: each targets a CSS selector and shows a message
    // Steps 0,1,2 map to progress bar steps 1,2,3 (step 0 = "choose cake" is the popup)
    var tourSteps = [
        {
            selector: '.weight-select',           // first weight dropdown on page
            progressStep: 1,
            icon: '⚖️',
            title: 'Select Weight',
            text: 'Choose your cake size here — 250g, 500g or 1kg. Price updates automatically!',
            position: 'below',
        },
        {
            selector: '#addbtn-' + getFirstProductId(), // first Add to Cart button
            progressStep: 2,
            icon: '🛒',
            title: 'Add to Cart',
            text: 'Click here to add this cake to your cart. You can add multiple cakes!',
            position: 'below',
        },
        {
            selector: '.cart-link',               // cart link in navbar
            progressStep: 3,
            icon: '💳',
            title: 'Proceed to Checkout',
            text: 'Your cart is here. Click it to review your order and checkout when ready.',
            position: 'below',
        },
    ];

    function getFirstProductId() {
        // Find the first "addbtn-X" element on the page
        var btn = qs('[id^="addbtn-"]');
        if (btn) return btn.id.replace('addbtn-', '');
        return '1';
    }

    function initTour() {
        if (!isProductsPage)                         return;
        if (localStorage.getItem(TOUR_KEY) === '1')  return;

        currentStep = 0;
        showTourStep(currentStep);
    }

    function showTourStep(index) {
        if (index >= tourSteps.length) {
            endTour();
            return;
        }

        var step = tourSteps[index];

        // Update progress bar
        buildProgressBar(step.progressStep);

        // Find target element (re-query each time — page may have rendered more items)
        var target = qs(step.selector);
        if (!target) {
            // Element not found (e.g. no products loaded yet), skip this step
            showTourStep(index + 1);
            return;
        }

        // Highlight target
        removeHighlight();
        highlightedEl = target;
        target.classList.add('cc-highlight');

        // Scroll target into view (smooth, with offset for navbar + progress bar)
        var rect = target.getBoundingClientRect();
        var scrollTop = window.pageYOffset + rect.top - 140;
        window.scrollTo({ top: Math.max(0, scrollTop), behavior: 'smooth' });

        // Show tooltip after scroll settles
        setTimeout(function () {
            positionTooltip(target, step);
        }, 380);
    }

    function positionTooltip(target, step) {
        // Remove old tooltip
        removeTooltip();

        // Build tooltip
        tooltip = document.createElement('div');
        tooltip.className = 'cc-tooltip tt-below';
        tooltip.id        = 'ccTooltip';

        tooltip.innerHTML = [
            '<div class="cc-tt-header">' + step.icon + ' Step ' + (currentStep + 2) + ' of 4</div>',
            '<div style="font-weight:700;margin-bottom:.2rem">' + step.title + '</div>',
            '<div class="cc-tt-text">' + step.text + '</div>',
            '<div class="cc-tt-actions">',
            '  <button class="cc-tt-skip" id="ccSkipTour">Skip tour</button>',
            '  <button class="cc-tt-next" id="ccNextStep">',
                 currentStep < tourSteps.length - 1 ? 'Next →' : 'Finish ✓',
            '  </button>',
            '</div>',
        ].join('');

        document.body.appendChild(tooltip);

        // Wire buttons (pointer-events: all on actions div)
        el('ccSkipTour').addEventListener('click', endTour);
        el('ccNextStep').addEventListener('click', function () {
            currentStep++;
            removeTooltip();
            removeHighlight();
            showTourStep(currentStep);
        });

        // Position tooltip relative to target
        placeTooltip(target, step.position);

        // Animate in
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                tooltip.classList.add('cc-tt-visible');
            });
        });

        // Reposition on scroll/resize
        window._ccRepositionHandler = function () { placeTooltip(target, step.position); };
        window.addEventListener('scroll', window._ccRepositionHandler, { passive: true });
        window.addEventListener('resize', window._ccRepositionHandler, { passive: true });
    }

    function placeTooltip(target, preferredPos) {
        if (!tooltip) return;

        var rect = target.getBoundingClientRect();
        var tw   = tooltip.offsetWidth  || 220;
        var th   = tooltip.offsetHeight || 110;
        var vw   = window.innerWidth;
        var vh   = window.innerHeight;
        var gap  = 14;  // px gap between element and tooltip

        var top, left;

        // Try below first
        if (rect.bottom + th + gap < vh) {
            top = rect.bottom + gap;
            tooltip.classList.remove('tt-above', 'tt-left');
            tooltip.classList.add('tt-below');
        } else if (rect.top - th - gap > 0) {
            // above
            top = rect.top - th - gap;
            tooltip.classList.remove('tt-below', 'tt-left');
            tooltip.classList.add('tt-above');
        } else {
            // left of element (last resort)
            top  = rect.top + (rect.height / 2) - (th / 2);
            left = rect.left - tw - gap;
            tooltip.classList.remove('tt-below', 'tt-above');
            tooltip.classList.add('tt-left');
            top  = Math.max(8, Math.min(top, vh - th - 8));
            left = Math.max(8, left);
            tooltip.style.top  = top  + 'px';
            tooltip.style.left = left + 'px';
            return;
        }

        // Horizontal centering under/above target
        left = rect.left + (rect.width / 2) - (tw / 2);
        left = Math.max(8, Math.min(left, vw - tw - 8));
        top  = Math.max(8, top);

        tooltip.style.top  = top  + 'px';
        tooltip.style.left = left + 'px';
    }

    function removeTooltip() {
        if (tooltip) {
            tooltip.remove();
            tooltip = null;
        }
        if (window._ccRepositionHandler) {
            window.removeEventListener('scroll', window._ccRepositionHandler);
            window.removeEventListener('resize', window._ccRepositionHandler);
            delete window._ccRepositionHandler;
        }
    }

    function removeHighlight() {
        if (highlightedEl) {
            highlightedEl.classList.remove('cc-highlight');
            highlightedEl = null;
        }
    }

    function endTour() {
        removeTooltip();
        removeHighlight();
        hideProgressBar();
        localStorage.setItem(TOUR_KEY, '1');
    }

    // ── 4. "Restart Tour" helper (optional, callable from console) ──
    // Lets the user restart the tour by typing: CakeCraftTour.restart()
    window.CakeCraftTour = {
        restart: function () {
            localStorage.removeItem(STORAGE_KEY);
            localStorage.removeItem(TOUR_KEY);
            endTour();
            setTimeout(initWelcome, 200);
        },
        skipToTour: function () {
            endTour();
            localStorage.setItem(STORAGE_KEY, '1');
            localStorage.removeItem(TOUR_KEY);
            setTimeout(initTour, 200);
        },
    };

    // ── Boot ────────────────────────────────────────────────────
    // Wait for DOM + fonts to fully render before measuring positions
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        // Small delay so product cards have rendered
        setTimeout(boot, 150);
    }

    function boot() {
        initWelcome();
        // If welcome was already shown but tour wasn't, go straight to tour
        if (localStorage.getItem(STORAGE_KEY) === '1' &&
            localStorage.getItem(TOUR_KEY)     !== '1' &&
            isProductsPage) {
            setTimeout(initTour, 600);
        }
    }

})();
