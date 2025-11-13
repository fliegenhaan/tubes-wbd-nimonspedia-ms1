<?php 
$pageTitle = 'Login - Nimonspedia';
$pageStyles = ['/public/css/auth.css'];
require __DIR__ . '/templates/header.php'; 
?>

<div class="auth-container">
        <h1>Login</h1>
        
        <div id="errorMessage" class="error-message"></div>
        <div id="successMessage" class="success-message"></div>
        
        <form id="loginForm">
            <div class="form-group">
                <label for="identifier">Email atau Username</label>
                <input type="text" id="identifier" name="identifier" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn-primary" id="submitBtn">Login</button>
        </form>
        
        <div class="auth-footer">
            Belum punya akun? <a href="/register">Daftar di sini</a>
        </div>
    </div>

<?php 
$pageScripts = ['/public/js/login.js'];
require __DIR__ . '/templates/footer.php'; 
?>
