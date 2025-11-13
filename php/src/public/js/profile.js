document.addEventListener("DOMContentLoaded", () => {
    if (!AuthAPI.isAuthenticated()) {
        window.location.href = '/login';
        return;
    }

    const profileForm = document.getElementById('profileForm');
    const passwordForm = document.getElementById('passwordForm');
    
    const nameInput = document.getElementById('name');
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const addressInput = document.getElementById('address');
    const balanceAmount = document.getElementById('balanceAmount');
    const refreshBalanceBtn = document.getElementById('refreshBalanceBtn');
    
    const profileSuccessMsg = document.getElementById('profileSuccessMessage');
    const profileErrorMsg = document.getElementById('profileErrorMessage');

    const formatCurrency = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

    async function loadProfile() {
        try {
            const response = await AuthAPI.getProfile();
            const user = response.data || response.user;
            
            if (!user) {
                throw new Error('Could not load user data');
            }
            
            nameInput.value = user.name || '';
            usernameInput.value = user.username || '';
            emailInput.value = user.email || '';
            addressInput.value = user.user_address || user.address || '';

            if (balanceAmount) {
                balanceAmount.textContent = formatCurrency(user.balance);
            }

        } catch (error) {
            profileErrorMsg.textContent = error.message;
            profileErrorMsg.classList.add('show');
        }
    }

    profileForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        profileSuccessMsg.classList.remove('show');
        profileErrorMsg.classList.remove('show');
        
        const btn = document.getElementById('profileSubmitBtn');
        const btnText = btn.querySelector('.btn-text');
        btn.disabled = true;
        btnText.textContent = 'Menyimpan...';

        const dataToUpdate = {
            name: nameInput.value,
            username: usernameInput.value,
            user_address: addressInput.value
        };

        try {
            const result = await AuthAPI.updateProfile(dataToUpdate);
            
            const updatedUser = result.data || result.user;
            if (updatedUser) {
                AuthAPI.setUser(updatedUser);
            }
            
            if (window.NavAuth) {
                NavAuth.updateNavigation();
            }
            
            profileSuccessMsg.textContent = 'Profil berhasil diperbarui!';
            profileSuccessMsg.classList.add('show');

            // Hide success message after 5 seconds
            setTimeout(() => {
                profileSuccessMsg.classList.remove('show');
            }, 5000);

        } catch (error) {
            profileErrorMsg.textContent = error.message;
            profileErrorMsg.classList.add('show');
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Simpan Perubahan';
        }
    });

    if (refreshBalanceBtn) {
        refreshBalanceBtn.addEventListener('click', async () => {
            refreshBalanceBtn.disabled = true;
            refreshBalanceBtn.textContent = 'Memuat...';
            try {
                await loadProfile();
            } finally {
                refreshBalanceBtn.disabled = false;
                refreshBalanceBtn.textContent = 'Perbarui Saldo';
            }
        });
    }
    
    passwordForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        const errorMsg = document.getElementById('passwordErrorMessage');
        const successMsg = document.getElementById('passwordSuccessMessage');
        const btn = document.getElementById('passwordSubmitBtn');
        const btnText = btn.querySelector('.btn-text');

        // Clear previous messages
        errorMsg.textContent = '';
        errorMsg.classList.remove('show');
        successMsg.textContent = '';
        successMsg.classList.remove('show');

        // Client-side validation
        if (!currentPassword || !newPassword || !confirmPassword) {
            errorMsg.textContent = 'Semua field password harus diisi';
            errorMsg.classList.add('show');
            return;
        }

        if (newPassword.length < 6) {
            errorMsg.textContent = 'Password baru minimal 6 karakter';
            errorMsg.classList.add('show');
            return;
        }

        if (newPassword !== confirmPassword) {
            errorMsg.textContent = 'Password baru dan konfirmasi tidak cocok';
            errorMsg.classList.add('show');
            return;
        }

        if (currentPassword === newPassword) {
            errorMsg.textContent = 'Password baru harus berbeda dari password saat ini';
            errorMsg.classList.add('show');
            return;
        }

        // Disable button while processing
        btn.disabled = true;
        btnText.textContent = 'Mengubah Password...';

        try {
            const result = await AuthAPI.changePassword(currentPassword, newPassword, confirmPassword);
            
            // Show success message and inform user about logout
            successMsg.textContent = result.message || 'Password berhasil diubah. Anda akan diminta login kembali.';
            successMsg.classList.add('show');

            // Clear form
            passwordForm.reset();

            // Force logout after short delay to ensure session cleared
            setTimeout(() => {
                try {
                    AuthAPI.clearAuth();
                } catch (clearError) {
                    console.error('Failed to clear auth data:', clearError);
                } finally {
                    window.location.href = '/login';
                }
            }, 2000);

        } catch (error) {
            errorMsg.textContent = error.message || 'Gagal mengubah password';
            errorMsg.classList.add('show');
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Ubah Password';
        }
    });

    loadProfile();
});