<?php 
$pageTitle = 'Product Details - Nimonspedia';
$pageStyles = [];
require __DIR__ . '/templates/header.php'; 
?>

<div class="container">
    <div class="product-detail-layout" id="product-detail-container">
        <p>Loading detail produk...</p>
    </div>
</div>

<?php 
$pageScripts = ['/public/js/product-detail.js'];
require __DIR__ . '/templates/footer.php'; 
?>