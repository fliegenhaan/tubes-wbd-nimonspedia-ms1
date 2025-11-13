<?php 
$pageTitle = 'Tambah Produk Baru - Nimonspedia';
$pageStyles = [ 
    '/public/css/add_product.css',
    '/public/css/seller_dashboard.css',
    '/public/css/product_management.css',
    'https://cdn.quilljs.com/1.3.6/quill.snow.css'
];
require __DIR__ . '/templates/header.php'; 
?>

<div class="dashboard-container">
    <div class="main-content">
        <div class="page-header">
            <h1>Tambah Produk Baru</h1>
            <a href="/seller/products" class="btn btn-secondary">
                Batal
            </a>
        </div>

        <form class="form-card" id="add-product-form" novalidate>
            <div class="form-grid">
                
                <div class="form-column">
                    <div class="form-group">
                        <label for="product-name">Nama Produk</label>
                        <input type="text" id="product-name" maxlength="200" required>
                        <div class="char-counter" id="name-counter">0/200</div>
                        <div class="error-message" id="name-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="product-description-editor">Deskripsi</label>
                        <div id="product-description-editor"></div>
                        <div class="error-message" id="desc-error"></div>
                    </div>
                </div>

                <div class="form-column">
                    <div class="form-group">
                        <label for="product-category">Kategori</label>
                        <select id="product-category" required>
                            <option value="" disabled selected>Memuat kategori...</option>
                        </select>
                        <div class="error-message" id="category-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="product-price">Harga (Rp)</label>
                        <input type="number" id="product-price" min="1000" step="100" placeholder="Minimal 1000" required>
                        <div class="error-message" id="price-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="product-stock">Stok</label>
                        <input type="number" id="product-stock" min="0" step="1" placeholder="Minimal 0" required>
                        <div class="error-message" id="stock-error"></div>
                    </div>

                    <div class="form-group">
                        <label>Foto Produk (Max 2MB)</label>
                        <input type="file" id="product-image" accept="image/jpeg, image/png, image/webp, image/jpg" hidden>
                        
                        <div class="file-upload-box" id="file-upload-box" role="button" tabindex="0">
                            <span>Klik untuk mengunggah foto</span>
                            <small>JPG, PNG, atau WEBP (Maks. 2MB)</small>
                        </div>

                        <div class="file-preview-box" id="file-preview-box">
                            <img id="image-preview" src="#" alt="Preview Foto">
                            <button type="button" id="change-image-btn" class="btn btn-secondary">Upload Foto</button>
                        </div>
                        <div class="error-message" id="image-error"></div>
                    </div>
                </div>

            </div>

            <div class="form-actions">
                <a href="/seller/products" class="btn btn-secondary">Batal</a>
                <button type="submit" id="save-button" class="btn btn-primary" disabled>
                    <span>Simpan Produk</span>
                    <div class="spinner-small" style="display: none;"></div>
                </button>
            </div>
        </form>
    </div>
</div>

<div id="toast-notification" class="toast"></div>

<?php 
$pageScripts = [
    'https://cdn.quilljs.com/1.3.6/quill.js',
    '/public/js/add_product.js'
];
require __DIR__ . '/templates/footer.php'; 
?>