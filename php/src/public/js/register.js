// Register Page Script
const registerForm = document.getElementById('registerForm');
const errorMessage = document.getElementById('errorMessage');
const successMessage = document.getElementById('successMessage');
const submitBtn = document.getElementById('submitBtn');
const passwordInput = document.getElementById('password');
const passwordStrengthDiv = document.getElementById('passwordStrength');

// Password strength validation
function validatePasswordStrength(password) {
    const errors = [];
    const checks = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password),
        symbol: /[!@#$%^&*()_+\-=\[\]{};:'\"\\|,.<>\/?]/.test(password)
    };

    if (!checks.length) errors.push('Minimal 8 karakter');
    if (!checks.uppercase) errors.push('Minimal 1 huruf besar');
    if (!checks.lowercase) errors.push('Minimal 1 huruf kecil');
    if (!checks.number) errors.push('Minimal 1 angka');
    if (!checks.symbol) errors.push('Minimal 1 simbol');

    return { isValid: errors.length === 0, errors, checks };
}

// Update password strength indicator
passwordInput.addEventListener('input', function() {
    const password = this.value;
    const validation = validatePasswordStrength(password);
    
    if (!password) {
        passwordStrengthDiv.textContent = '';
        passwordStrengthDiv.style.color = '';
        return;
    }

    const passedChecks = Object.values(validation.checks).filter(v => v).length;
    const totalChecks = Object.keys(validation.checks).length;
    
    if (validation.isValid) {
        passwordStrengthDiv.textContent = '✓ Password kuat';
        passwordStrengthDiv.style.color = '#42b549';
    } else if (passedChecks >= 3) {
        passwordStrengthDiv.textContent = '⚠ Password cukup (kurang: ' + validation.errors.join(', ') + ')';
        passwordStrengthDiv.style.color = '#ff9800';
    } else {
        passwordStrengthDiv.textContent = '✗ Password lemah (kurang: ' + validation.errors.join(', ') + ')';
        passwordStrengthDiv.style.color = '#f44336';
    }
});

// Redirect if already logged in
if (AuthAPI.isAuthenticated()) {
    const role = AuthAPI.getUserRole();
    window.location.href = role === 'SELLER' ? '/register-store' : '/';
}

registerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const name = document.getElementById('name').value;
    const username = document.getElementById('username').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const role = document.getElementById('role').value;
    const address = document.getElementById('address').value;
    
    // Clear messages
    errorMessage.classList.remove('show');
    successMessage.classList.remove('show');
    
    // Validate password strength
    const passwordValidation = validatePasswordStrength(password);
    if (!passwordValidation.isValid) {
        errorMessage.innerHTML = '<strong>Password tidak memenuhi syarat:</strong><ul class="error-list">' + 
            passwordValidation.errors.map(err => '<li>' + err + '</li>').join('') + '</ul>';
        errorMessage.classList.add('show');
        return;
    }
    
    // Validate password match
    if (password !== confirmPassword) {
        errorMessage.textContent = 'Kata sandi tidak cocok';
        errorMessage.classList.add('show');
        return;
    }
    
    // Disable button
    submitBtn.disabled = true;
    submitBtn.textContent = 'Mendaftarkan...';
    
    try {
        const userData = {
            name,
            username,
            email,
            password,
            role
        };
        
        if (address) {
            userData.address = address;
        }
        
        const response = await AuthAPI.register(userData);
        
        successMessage.textContent = 'Registrasi berhasil! Mengalihkan...';
        successMessage.classList.add('show');
        
        // Redirect based on role
        setTimeout(() => {
            const user = AuthAPI.getUser();
            if (user.role === 'SELLER') {
                window.location.href = '/register-store';
            } else {
                window.location.href = '/';
            }
        }, 1000);
        
    } catch (error) {
        // Handle validation errors
        if (error.message.includes('Validation failed')) {
            errorMessage.innerHTML = '<strong>Kesalahan validasi:</strong><ul class="error-list"></ul>';
            const errorList = errorMessage.querySelector('.error-list');
            // Parse error details if available
            errorList.innerHTML = `<li>${error.message}</li>`;
        } else {
            errorMessage.textContent = error.message;
        }
        errorMessage.classList.add('show');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Daftar';
    }
});
