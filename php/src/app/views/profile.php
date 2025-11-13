<?php require __DIR__ . '/templates/header.php'; ?>

<div class="container profile-page">
    <div class="profile-header">
        <h1>Profil Saya</h1>
        <p class="subtitle">Kelola informasi profil dan keamanan akun Anda</p>
    </div>

    <div class="profile-content">
        <div class="profile-section balance-section">
            <div class="section-header">
                <h2>Informasi Saldo</h2>
                <p class="section-desc">Saldo saat ini akan terpakai otomatis saat checkout</p>
            </div>
            <div class="balance-card">
                <div>
                    <span class="balance-label">Saldo Anda</span>
                    <h3 id="balanceAmount" class="balance-amount">Rp 0</h3>
                </div>
                <button type="button" class="btn btn-secondary" id="refreshBalanceBtn">Perbarui Saldo</button>
            </div>
        </div>

        <!-- Profile Information Section -->
        <div class="profile-section">
            <div class="section-header">
                <h2>Informasi Profil</h2>
                <p class="section-desc">Update informasi pribadi Anda</p>
            </div>

            <div id="profileSuccessMessage" class="success-message"></div>
            <div id="profileErrorMessage" class="error-message"></div>

            <form id="profileForm" class="profile-form">
                <div class="form-group">
                    <label for="name">Nama Lengkap</label>
                    <input type="text" id="name" name="name" placeholder="Masukkan nama lengkap" required>
                </div>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Username Anda" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" readonly disabled>
                    <small class="form-hint">Email tidak dapat diubah</small>
                </div>
                
                <div class="form-group">
                    <label for="address">Alamat</label>
                    <textarea id="address" name="address" rows="3" placeholder="Masukkan alamat lengkap"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" id="profileSubmitBtn">
                    <span class="btn-text">Simpan Perubahan</span>
                </button>
            </form>
        </div>

        <!-- Password Change Section -->
        <div class="profile-section">
            <div class="section-header">
                <h2>Keamanan Akun</h2>
                <p class="section-desc">Ubah password Anda untuk menjaga keamanan akun</p>
            </div>

            <div id="passwordSuccessMessage" class="success-message"></div>
            <div id="passwordErrorMessage" class="error-message"></div>

            <form id="passwordForm" class="profile-form">
                <div class="form-group">
                    <label for="currentPassword">Password Lama</label>
                    <input type="password" id="currentPassword" name="currentPassword" placeholder="Masukkan password lama" required>
                </div>
                
                <div class="form-group">
                    <label for="newPassword">Password Baru</label>
                    <input type="password" id="newPassword" name="newPassword" placeholder="Minimal 6 karakter" required>
                    <small class="form-hint">Gunakan kombinasi huruf, angka, dan simbol untuk keamanan lebih baik</small>
                </div>
                
                <div class="form-group">
                    <label for="confirmPassword">Konfirmasi Password Baru</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Ketik ulang password baru" required>
                </div>
                
                <button type="submit" class="btn btn-primary" id="passwordSubmitBtn">
                    <span class="btn-text">Ubah Password</span>
                </button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/templates/footer.php'; ?>

<script src="/public/js/profile.js"></script>