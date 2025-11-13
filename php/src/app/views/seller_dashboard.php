<?php 
$pageTitle = 'Seller Dashboard - Nimonspedia';
$pageStyles = [ 
    '/public/css/seller_dashboard.css',
    'https://cdn.quilljs.com/1.3.6/quill.snow.css'
];
require __DIR__ . '/templates/header.php'; 
?>

<div class="dashboard-container">
    <div class="main-content">
        <section class="store-header-card">
            <div class="store-header-content">
                <h1>Informasi Toko</h1>

                <div class="store-main-info">
                    
                    <div class="store-logo-container">
                        <img src="" alt="Logo Toko" class="store-logo" id="store-logo" role="button" tabindex="0">
                        <input type="file" id="store-logo-input" hidden accept="image/jpeg, image/png, image/webp, image/jpg">
                        <div class="logo-hint" id="logo-hint" style="display: none;">
                            <small>Klik untuk mengganti logo</small>
                        </div>
                    </div>

                    <div class="store-info-grid">
                        <p class="info-label"><strong>Nama Toko:</strong></p>
                        <p class="info-value"><span id="store-name"></span></p>

                        <p class="info-label store-meta-data"><strong>Bergabung Sejak:</strong></p>
                        <p class="info-value store-meta-data"><span id="store-joined-date"></span></p>

                        <p class="info-label store-meta-data"><strong>Update Terakhir:</strong></p>
                        <p class="info-value store-meta-data"><span id="store-last-updated"></span></p>
                    </div>
                
                </div> <div class="store-description-section">
                    <strong>Deskripsi:</strong>
                    <div id="store-description-display" class="description-frame"></div>
                    <div id="store-description-editor" style="display: none;"></div>
                </div>

            </div>
            <div class="store-actions">
                <button id="edit-store-info" class="btn btn-edit">Edit Info</button>
                <button id="save-store-info" class="btn btn-save" style="display: none;">Simpan</button>
                <button id="cancel-edit-store" class="btn btn-secondary" style="display: none;">Batal</button>
                <button id="delete-store" class="btn btn-delete" style="background-color: #dc3545; margin-top: 8px;">Delete Store</button>
            </div>
        </section>
        
        <section class="stats-grid">
            
            <div class="stat-card">
                <h3>Total Produk Unik</h3>
                <p class="stat-value" id="stat-total-products">0</p>
                <span class="stat-desc">Item berbeda</span>
            </div>

            <div class="stat-card">
                <h3>Pending Orders</h3>
                <p class="stat-value" id="stat-pending-orders">0</p>
                <span class="stat-desc">Pesanan perlu diproses</span>
            </div>

            <div class="stat-card low-stock">
                <h3>Produk Stok Menipis</h3>
                <p class="stat-value" id="stat-low-stock">0</p>
                <span class="stat-desc">Stok &lt; 10 unit</span>
            </div>

            <div class="stat-card balance"> 
                <h3>Saldo Toko</h3> 
                <p class="stat-value" id="stat-balance">Rp 0</p> 
                <span class="stat-desc">Saldo Anda saat ini</span> 
            </div>
        </section>
        <section class="quick-actions-card">
            <h2>Aksi Cepat</h2>
            <div class="action-buttons">
                <a href="/seller/products" class="btn btn-action">
                    Kelola Produk
                </a>
                <a href="/seller/orders" class="btn btn-action"> 
                    Lihat Orders
                </a>
                <a href="/seller/products/add" class="btn btn-action btn-primary">
                    Tambah Produk Baru
                </a>
            </div>
        </section>
    </div>
</div>

<?php 
$pageScripts = [
    'https://cdn.quilljs.com/1.3.6/quill.js',
    '/public/js/seller_dashboard.js'
];
require __DIR__ . '/templates/footer.php'; 
?>