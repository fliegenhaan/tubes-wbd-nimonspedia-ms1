<?php 
$pageTitle = 'Register Store - Nimonspedia';
$pageStyles = [
    '/public/css/register_store.css',
    'https://cdn.quilljs.com/1.3.6/quill.snow.css'
];
require __DIR__ . '/templates/header.php'; 
?>

<div class="auth-container">
        <h1>Register Your Store</h1>
        <p class="subtitle">Selesaikan registrasi Anda sebagai Seller</p>
        
        <div class="info-box">
            <h3>Informasi Penting</h3>
            <ul>
                <li>Setiap akun seller (penjual) hanya dapat memiliki 1 toko</li>
                <li>Nama toko harus unik</li>
                <li>Anda dapat memperbarui informasi toko setelah registrasi</li>
            </ul>
        </div>

        <div id="errorMessage" class="error-message"></div>
        <div id="successMessage" class="success-message"></div>
        
        <form id="storeRegistrationForm">
            <div class="form-group">
                <label for="storeName">Nama Toko *</label>
                <input type="text" id="storeName" name="store_name" required maxlength="100">
                <small>Pilihlah nama toko yang unik dan menarik</small>
            </div>
            
            <div class="form-group">
                <label for="storeDescriptionEditor">Deskripsi Toko</label>
                <div id="storeDescriptionEditor"></div>
                <small>Penjelasan tentang toko Anda (opsional)</small>
            </div>
            
            <button type="submit" class="btn-primary" id="submitBtn">Create Store</button>
        </form>
    </div>


<?php 
$pageScripts = [
    'https://cdn.quilljs.com/1.3.6/quill.js',
    '/public/js/register_store.js'
];
require __DIR__ . '/templates/footer.php'; 
?>
