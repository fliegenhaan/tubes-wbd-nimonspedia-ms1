    </main>
    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><i class="fas fa-store"></i> Nimonspedia</h3>
                    <p>Your trusted online marketplace</p>
                </div>
                <div class="footer-section">
                    <h4>For Buyers</h4>
                    <ul>
                        <li><a href="/shop">Browse Products</a></li>
                        <li><a href="/cart">Shopping Cart</a></li>
                        <li><a href="/order-history">Order History</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>For Sellers</h4>
                    <ul>
                        <li><a href="/seller/dashboard">Dashboard</a></li>
                        <li><a href="/register-store">Register Store</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Help & Info</h4>
                    <ul>
                        <li><a href="/profile">My Profile</a></li>
                        <li><a href="/login">Login</a></li>
                        <li><a href="/register">Register</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Nimonspedia. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="/public/js/auth.js"></script>
    <script src="/public/js/api.js"></script>
    <script src="/public/js/utils.js"></script>
    <?php if (isset($pageScripts) && is_array($pageScripts)): ?>
        <?php foreach ($pageScripts as $src): ?>
            <script src="<?php echo htmlspecialchars($src); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>