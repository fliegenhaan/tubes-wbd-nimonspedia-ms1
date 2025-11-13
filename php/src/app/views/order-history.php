<?php 
$pageTitle = 'Order History - Nimonspedia';
$pageStyles = ['/public/css/order-history.css'];
require __DIR__ . '/templates/header.php'; 
?>

<div class="container">
<div class="order-history-page">
    <h2>Riwayat Pembelian</h2>

    <div class="order-filters" id="order-filters">
        <a href="/order-history?status=all" data-status="all">Semua</a>
        <a href="/order-history?status=waiting_approval" data-status="waiting_approval">Menunggu Konfirmasi</a>
        <a href="/order-history?status=on_delivery" data-status="on_delivery">Dikirim</a>
        <a href="/order-history?status=received" data-status="received">Selesai</a>
        <a href="/order-history?status=rejected" data-status="rejected">Dibatalkan</a>
    </div>

    <div id="order-list-container">
        <p>Loading riwayat pesanan...</p>
    </div>

</div>
</div>

<?php 
$pageScripts = ['/public/js/order-history.js'];
require __DIR__ . '/templates/footer.php'; 
?>