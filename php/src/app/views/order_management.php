<?php 
$pageTitle = 'Manajemen Order - Nimonspedia';
$pageStyles = [ '/public/css/order_management.css',
                '/public/css/seller_dashboard.css',
                '/public/css/product_management.css'
            ];
require __DIR__ . '/templates/header.php'; 
?>

<div class="order-management">
    <div class="order-management__body">
        <header class="order-management__header">
            <h1>Manajemen Order</h1>
        </header>

        <section class="controls-bar order-management__controls">
            <div class="control-group search-group">
                <label for="search-order">Cari (Order ID / Nama Buyer)</label>
                <input type="text" id="search-order" placeholder="Masukkan Order ID atau Nama Buyer...">
            </div>
        </section>

        <nav class="order-tabs order-management__tabs" id="order-tabs">
            <button class="tab-item active" data-status="all">Semua Order</button>
            <button class="tab-item" data-status="waiting_approval">Menunggu Persetujuan</button>
            <button class="tab-item" data-status="approved">Disetujui</button>
            <button class="tab-item" data-status="on_delivery">Dalam Pengiriman</button>
            <button class="tab-item" data-status="received">Diterima</button>
            <button class="tab-item" data-status="rejected">Ditolak</button>
            <button class="tab-item" data-status="refund_requested">Menunggu Refund</button>
        </nav>

        <section class="order-list-container order-management__list">
            
            <div class="loading-state" id="loading-state">
                <div class="spinner"></div>
                <p>Memuat data order...</p>
            </div>

            <div class="empty-state" id="empty-state">
                    <h2>Tidak Ada Order</h2>
                    <p>Belum ada order dengan status ini.</p>
                </div>

                <div class="table-responsive-wrapper order-management__table-wrapper">
                    <table class="product-table order-management__table" id="order-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Tanggal</th>
                                <th>Buyer</th>
                                <th>Produk (Ringkasan)</th>
                                <th>Total Harga</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="order-table-body">
                            </tbody>
                    </table>
                </div>

                <div class="pagination-controls order-management__pagination" id="pagination-controls">
                    <button class="btn btn-secondary" id="prev-page" disabled>Sebelumnya</button>
                    <span id="page-info">Halaman 1 dari 1</span>
                    <button class="btn btn-secondary" id="next-page" disabled>Berikutnya</button>
                </div>
            </section>
        </div>
    </div>

    <div class="modal-overlay order-management__modal" id="detail-modal">
        <div class="modal-content large order-management__modal-content">
            <h2 id="detail-modal-title">Detail Order #...</h2>
            <div class="order-detail-content">
                <div class="order-detail-group">
                    <h4>Info Buyer</h4>
                    <p><strong>Nama:</strong> <span id="detail-buyer-name"></span></p>
                    <p><strong>Alamat:</strong> <span id="detail-buyer-address"></span></p>
                </div>
                <div class="order-detail-group">
                    <h4>Daftar Produk</h4>
                    <ul class="order-detail-products" id="detail-product-list">
                        </ul>
                </div>
                <div class="order-detail-group">
                    <h4>Riwayat Status</h4>
                    <ul class="status-history-list" id="detail-status-history">
                        </ul>
                </div>
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" data-modal-close="detail-modal">Tutup</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay order-management__modal" id="reject-modal">
        <div class="modal-content order-management__modal-content">
            <h2>Tolak Order</h2>
            <p>Masukkan alasan penolakan. Saldo akan dikembalikan ke buyer.</p>
            <form id="reject-form">
                <div class="form-group">
                    <label for="reject-reason">Alasan Penolakan (Wajib)</label>
                    <textarea id="reject-reason" rows="4" required></textarea>
                    <div class="error-message" id="reject-error"></div>
                </div>
            </form>
            <div class="modal-actions">
                <button class="btn btn-secondary" data-modal-close="reject-modal">Batal</button>
                <button class="btn btn-danger" id="confirm-reject-btn">
                    <span>Tolak Order</span>
                    <div class="spinner-small" style="display: none;"></div>
                </button>
            </div>
        </div>
    </div>

    <div class="modal-overlay order-management__modal" id="delivery-modal">
        <div class="modal-content order-management__modal-content">
            <h2>Konfirmasi Pengiriman</h2>
            <p>Apakah Anda yakin ingin mengubah status order menjadi "Dalam Pengiriman"?</p>
            <div class="modal-actions">
                <button class="btn btn-secondary" data-modal-close="delivery-modal">Batal</button>
                <button class="btn btn-primary" id="confirm-delivery-btn">
                    <span>Kirim Barang</span>
                    <div class="spinner-small" style="display: none;"></div>
                </button>
            </div>
        </div>
    </div>

    <div class="modal-overlay order-management__modal" id="refund-modal">
        <div class="modal-content order-management__modal-content">
            <h2 id="refund-modal-title">Respon Refund</h2>
            <p id="refund-modal-description">Berikan catatan untuk pembeli terkait keputusan refund.</p>
            <form id="refund-form">
                <div class="form-group">
                    <label for="refund-note">Catatan untuk Buyer (Opsional)</label>
                    <textarea id="refund-note" rows="4" placeholder="Tulis catatan yang akan terlihat oleh buyer..."></textarea>
                    <div class="error-message" id="refund-error"></div>
                </div>
            </form>
            <div class="modal-actions">
                <button class="btn btn-secondary" data-modal-close="refund-modal">Batal</button>
                <button class="btn btn-primary" id="confirm-refund-btn">
                    <span>Konfirmasi</span>
                    <div class="spinner-small" style="display: none;"></div>
                </button>
            </div>
        </div>
    </div>

    <div id="toast-notification" class="toast order-management__toast"></div>

    <?php 
    $pageScripts = ['/public/js/order_management.js'];
    require __DIR__ . '/templates/footer.php'; 
    ?>
