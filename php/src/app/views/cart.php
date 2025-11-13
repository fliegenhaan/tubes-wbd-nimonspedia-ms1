<?php 
$pageTitle = 'Shopping Cart - Nimonspedia';
$pageStyles = ['/public/css/cart.css'];
require __DIR__ . '/templates/header.php'; 
?>

<div class="container">
    <h1 style="margin: 32px 0 24px 0; font-size: 28px;">Keranjang Belanja</h1>
    <div class="cart-layout">
        <div class="cart-items-list" id="cart-items-container">
            <p>Loading keranjang Anda...</p>
        </div>
        
        <aside class="cart-summary" id="cart-summary-container">
            <h3>Ringkasan Belanja</h3>
            <div class="summary-line">
                <span>Total Item</span>
                <span id="summary-total-items">0</span>
            </div>
            <div class="summary-line total">
                <span>Grand Total</span>
                <span id="summary-grand-total">Rp 0</span>
            </div>
            <button class="btn btn-primary btn-full" id="checkout-button" disabled>
                Checkout
            </button>
        </aside>
    </div>
</div>

<?php 
$pageScripts = ['/public/js/cart.js'];
require __DIR__ . '/templates/footer.php'; 
?>