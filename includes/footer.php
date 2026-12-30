    <footer class="footer">
        <div class="footer-inner" style="grid-template-columns:2fr 1fr">
            <div class="footer-brand">
                <span class="brand-icon">🎂</span>
                <span class="brand-name">CakeCraft</span>
                <p>Handcrafted with love, delivered to your door.</p>
            </div>
            <div class="footer-contact">
                <h4>Contact</h4>
                <p>📞 +91 98765 43210</p>
                <p>✉️ hello@cakecraft.in</p>
                <p>📍 karnatakaa</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> CakeCraft. All rights reserved.</p>
            <button
                onclick="
                    /* Clear ALL known onboarding localStorage keys */
                    localStorage.removeItem('cc_onboarding_done');
                    localStorage.removeItem('cc_tour_done');
                    localStorage.removeItem('cakecraft_tour_seen');
                    /* Always redirect to products page where tour runs */
                    window.location.href = 'products.php';
                "
                style="
                    margin-top:.65rem;
                    background:none;
                    border:1px solid rgba(255,255,255,.25);
                    color:rgba(255,255,255,.6);
                    border-radius:50px;
                    padding:.35rem 1rem;
                    font-family:'Nunito',sans-serif;
                    font-size:.78rem;
                    font-weight:600;
                    cursor:pointer;
                    transition:all .2s;
                    letter-spacing:.3px;
                "
                onmouseover="this.style.color='#fff';this.style.borderColor='rgba(255,255,255,.6)'"
                onmouseout="this.style.color='rgba(255,255,255,.6)';this.style.borderColor='rgba(255,255,255,.25)'">
                🎓 Show Guide Again
            </button>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
    <!-- Onboarding guide (first-time users only — uses localStorage, zero backend impact) -->
    <link rel="stylesheet" href="assets/css/onboarding.css">
    <script src="assets/js/onboarding.js" defer></script>
</body>
</html>
