// Login Page Script
const loginForm = document.getElementById('loginForm');
const errorMessage = document.getElementById('errorMessage');
const successMessage = document.getElementById('successMessage');
const submitBtn = document.getElementById('submitBtn');

async function checkSellerStore() {
    try {
        const storeResponse = await API.stores.getMine();
        if (storeResponse && storeResponse.data && storeResponse.data.store_id) {
            // Store exists, save context and return store_id
            AuthAPI.setStoreContext(storeResponse.data);
            return storeResponse.data.store_id;
        }
        return null;
    } catch (error) {
        console.log('No store found for seller:', error);
        return null;
    }
}

// Redirect if already logged in
if (AuthAPI.isAuthenticated()) {
    const role = AuthAPI.getUserRole();
    if (role === 'SELLER') {
        checkSellerStore().then(storeId => {
            if (storeId) {
                window.location.href = '/seller/dashboard';
            } else {
                window.location.href = '/register-store';
            }
        });
    } else {
        window.location.href = '/';
    }
}

loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const identifier = document.getElementById('identifier').value;
    const password = document.getElementById('password').value;
    
    // Clear messages
    errorMessage.classList.remove('show');
    successMessage.classList.remove('show');
    
    // Disable button
    submitBtn.disabled = true;
    submitBtn.textContent = 'Masuk...';
    
    try {
        const response = await AuthAPI.login(identifier, password);
        
        successMessage.textContent = 'Login berhasil! Mengalihkan...';
        successMessage.classList.add('show');
        
        // Redirect based on role
        setTimeout(async () => {
            const user = AuthAPI.getUser();
            if (user.role === 'SELLER') {
                const storeId = await checkSellerStore();
                if (storeId) {
                    window.location.href = '/seller/dashboard';
                } else {
                    window.location.href = '/register-store';
                }
            } else {
                window.location.href = '/';
            }
        }, 1000);
        
    } catch (error) {
        errorMessage.textContent = error.message;
        errorMessage.classList.add('show');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Login';
    }
});
