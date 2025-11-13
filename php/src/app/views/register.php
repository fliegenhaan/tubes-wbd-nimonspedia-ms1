<?php 
$pageTitle = 'Register - Nimonspedia';
$pageStyles = ['/public/css/auth.css'];
require __DIR__ . '/templates/header.php'; 
?>

<div class="auth-container">
        <h1>Daftar</h1>
        
        <div id="errorMessage" class="error-message"></div>
        <div id="successMessage" class="success-message"></div>
        
        <form id="registerForm">
            <div class="form-group">
                <label for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" placeholder="Masukkan nama lengkap Anda" required>
            </div>
            
            <div class="form-group">
                <label for="username">Nama Pengguna</label>
                <input type="text" id="username" name="username" placeholder="Username untuk login" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" required minlength="8">
                <small style="color: #666; display: block; margin-top: 5px;">
                    Password harus minimal 8 karakter dan mengandung:
                    <ul style="margin: 5px 0; padding-left: 20px; font-size: 12px;">
                        <li>Minimal 1 huruf besar (A-Z)</li>
                        <li>Minimal 1 huruf kecil (a-z)</li>
                        <li>Minimal 1 angka (0-9)</li>
                        <li>Minimal 1 simbol (!@#$%^&*...)</li>
                    </ul>
                </small>
                <div id="passwordStrength" style="margin-top: 5px; font-size: 12px; font-weight: 600;"></div>
            </div>
            
            <div class="form-group">
                <label for="confirmPassword">Konfirmasi Kata Sandi</label>
                <input type="password" id="confirmPassword" name="confirmPassword" required>
            </div>
            
            <div class="form-group">
                <label for="role">Tipe Akun</label>
                <select id="role" name="role" required>
                    <option value="BUYER">Pembeli</option>
                    <option value="SELLER">Penjual</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="address">Alamat (Opsional)</label>
                <input type="text" id="address" name="address">
            </div>
            
            <button type="submit" class="btn-primary" id="submitBtn">Daftar</button>
        </form>
        
        <div class="auth-footer">
            Sudah punya akun? <a href="/login">Login di sini</a>
        </div>
    </div>

<?php 
$pageScripts = ['/public/js/register.js'];
require __DIR__ . '/templates/footer.php'; 
?>
