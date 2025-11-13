<?php 
$pageTitle = 'Checkout - Nimonspedia';
$pageStyles = ['/public/css/checkout.css'];
require __DIR__ . '/templates/header.php'; 
?>

<div class="checkout-page">
    <div class="container checkout-container">
        <h1>Checkout</h1>

        <div class="info-box">
            <p><strong>Catatan:</strong> Jika Anda membeli dari beberapa toko, pesanan akan otomatis dipisah per toko.</p>
        </div>

        <div id="messageContainer"></div>

        <div class="checkout-layout">
            <div class="checkout-form">
                <h2>Informasi Pengiriman</h2>
                
                <form id="checkoutForm">
                    <div class="form-group">
                        <label for="shippingAddress">Alamat Pengiriman *</label>
                        <textarea id="shippingAddress" rows="4" required
                                  placeholder="Masukkan alamat lengkap untuk pengiriman"></textarea>
                        <small>Pastikan alamat sudah benar dan lengkap</small>
                    </div>

                    <button type="submit" class="btn btn-primary">Buat Pesanan</button>
                </form>
            </div>

            <div class="checkout-summary">
                <h2>Ringkasan Pesanan</h2>
                <div id="checkoutSummary">
                    <div class="loading">Loading...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
$pageScripts = ['/public/js/checkout.js'];
require __DIR__ . '/templates/footer.php'; 
?>
