<?php 
$pageTitle = 'Shop - Nimonspedia';
$pageStyles = ['/public/css/shop.css'];
require __DIR__ . '/templates/header.php'; 
?>

<div class="shop-page">
    <div class="container">
        <div class="shop-header">
            <h1>Browse Products</h1>
            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Search products...">
                <button id="searchBtn">Search</button>
            </div>
        </div>

        <div id="messageContainer"></div>

        <div class="products-grid" id="productsGrid">
            <div class="loading">Loading products...</div>
        </div>

        <div class="pagination-controls" id="paginationControls"></div>
    </div>
</div>

<?php 
$pageScripts = ['/public/js/shop.js'];
require __DIR__ . '/templates/footer.php'; 
?>
