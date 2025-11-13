<?php
require __DIR__ . '/templates/header.php';
?>

<div class="home-hero">
    <div class="container">
        <div class="hero-content">
            <h1>Welcome to Nimonspedia</h1>
            <p>Your trusted online marketplace for everything you need</p>
            <div class="hero-actions">
                <a href="/shop" class="btn btn-primary btn-large">
                    <i class="fas fa-shopping-bag"></i> Start Shopping
                </a>
                <a href="/register-store" class="btn btn-outline btn-large">
                    <i class="fas fa-store"></i> Become a Seller
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="home-section">
        <div class="section-header">
            <h2><i class="fas fa-fire"></i> Featured Products</h2>
            <a href="/shop" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="product-grid" id="product-grid-container">
            <p class="loading-text">Loading products...</p>
        </div>
    </div>
</div>

<?php
require __DIR__ . '/templates/footer.php';
?>
<script src="/public/js/home.js"></script>