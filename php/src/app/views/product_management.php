<?php 
$pageTitle = 'Manajemen Produk - Nimonspedia';
$pageStyles = [ '/public/css/product_management.css'];
require __DIR__ . '/templates/header.php'; 
?>

<div class="dashboard-container">
    <div class="main-content">
        <div class="page-header">
            <h1>Manajemen Produk</h1>
            <a href="/seller/products/add" class="btn btn-primary">
                Tambah Produk Baru
            </a>
        </div>

        <section class="controls-bar">
            <div class="control-group search-group">
                <label for="search-product">Cari Produk</label>
                <input type="text" id="search-product" placeholder="Cari nama produk...">
            </div>
            <div class="control-group">
                <label for="filter-category">Filter Kategori</label>
                <select id="filter-category">
                    <option value="all">Semua Kategori</option>
                    </select>
            </div>
            <div class="control-group">
                <label for="sort-product">Urutkan</label>
                <select id="sort-product">
                    <option value="name-asc">Nama (A-Z)</option>
                    <option value="name-desc">Nama (Z-A)</option>
                    <option value="price-asc">Harga (Termurah)</option>
                    <option value="price-desc">Harga (Termahal)</option>
                    <option value="stock-asc">Stok (Tersedikit)</option>
                    <option value="stock-desc">Stok (Terbanyak)</option>
                </select>
            </div>
        </section>

        <section class="product-list-container">
            
            <div class="loading-state" id="loading-state">
                <div class="spinner"></div>
                <p>Memuat data produk...</p>
            </div>

                <div class="empty-state" id="empty-state">
                    <h2>Belum Ada Produk</h2>
                    <p>Anda belum memiliki produk untuk dijual. Mulai tambahkan produk Anda sekarang.</p>
                    <a href="/seller/products/add" class="btn btn-primary">Tambah Produk Pertama</a>
                </div>
                <div class="table-responsive-wrapper">
                    <table class="product-table" id="product-table">
                        <thead>
                            <tr>
                                <th>Thumbnail</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="product-table-body"> 
                            </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <div class="modal-overlay" id="delete-modal">
        <div class="modal-content">
            <h2>Konfirmasi Hapus</h2>
            <p>Apakah Anda yakin ingin menghapus produk ini? Tindakan ini tidak dapat dibatalkan.</p>
            <div class="modal-actions">
                <button class="btn btn-secondary" id="cancel-delete-btn">Batal</button>
                <button class="btn btn-danger" id="confirm-delete-btn">
                    <span>Hapus</span>
                    <div class="spinner-small" style="display: none;"></div>
                </button>
            </div>
        </div>
    </div>
    
<?php 
$pageScripts = ['/public/js/product_management.js'];
require __DIR__ . '/templates/footer.php'; 
?>