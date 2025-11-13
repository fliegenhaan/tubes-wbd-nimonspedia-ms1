// Register Store Page Script
const form = document.getElementById('storeRegistrationForm');
const errorMessage = document.getElementById('errorMessage');
const successMessage = document.getElementById('successMessage');
const submitBtn = document.getElementById('submitBtn');

// Check authentication
if (!AuthAPI.isAuthenticated()) {
    window.location.href = '/login';
}

// Check if user is seller
if (!AuthAPI.isSeller()) {
    alert('Hanya akun seller yang dapat mengakses halaman ini.');
    window.location.href = '/';
}

// Check if seller already has a store
async function checkExistingStore() {
    try {
        const response = await API.stores.getMine();
        if (response && response.data && response.data.store_id) {
            // Already has a store, redirect to dashboard
            AuthAPI.setStoreContext(response.data);
            alert('Anda sudah mempunyai toko. Mengalihkan ke dashboard...');
            window.location.href = '/seller/dashboard';
        }
    } catch (error) {
        if (error && error.status === 404) {
            // No store found, continue with registration
            console.log('Tidak ada toko ditemukan, melanjutkan registrasi.');
        } else {
            console.warn('Unexpected error checking store:', error);
        }
    }
}

checkExistingStore();

// Inisialisasi Quill
const quillToolbarOptions = [
    ['bold', 'italic', 'underline'],        
    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
    ['link']
];
const quill = new Quill('#storeDescriptionEditor', {
    modules: {
        toolbar: quillToolbarOptions
    },
    placeholder: 'Describe what your store sells...',
    theme: 'snow'
});

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const storeName = document.getElementById('storeName').value.trim();
    
    // Ambil HTML dari Quill
    let storeDescription = quill.root.innerHTML;
    if (storeDescription === '<p><br></p>') {
        storeDescription = ''; // Anggap editor kosong sebagai string kosong
    }
    
    if (!storeName) {
        errorMessage.textContent = 'Nama toko wajib diisi.';
        errorMessage.classList.add('show');
        return;
    }
    
    // Clear messages
    errorMessage.classList.remove('show');
    successMessage.classList.remove('show');
    
    // Disable button
    submitBtn.disabled = true;
    submitBtn.textContent = 'Membuat toko...';
    
    try {
        // Kirim 'storeDescription' (HTML) ke API
        const storeData = {
            store_name: storeName,
            store_description: storeDescription || null,
            balance: 0
        };

        console.log('[register_store] Creating store with data:', storeData);
        const response = await API.stores.create(storeData);
        console.log('[register_store] Store creation response:', response);
        
        if (response && response.data && response.data.store_id) {
            console.log('[register_store] Store created successfully! ID:', response.data.store_id);
            
            // Set store context
            AuthAPI.setStoreContext(response.data);
            console.log('[register_store] Store context set');
            console.log('[register_store] localStorage store_id:', localStorage.getItem('store_id'));
            console.log('[register_store] document.cookie:', document.cookie);
            
            successMessage.textContent = 'Toko berhasil dibuat! Mengarahkan ke dashboard...';
            successMessage.classList.add('show');
            
            // Increased delay to ensure cookie is fully persisted
            setTimeout(() => {
                console.log('[register_store] Redirecting to dashboard...');
                // Add timestamp to prevent caching issues
                window.location.href = '/seller/dashboard?t=' + Date.now();
            }, 1000);
        } else {
            throw new Error('Failed to create store - no store_id returned');
        }
        
    } catch (error) {
        if (error && error.status === 409) {
            errorMessage.textContent = error.data?.error || 'Anda sudah mempunyai toko.';
        } else if (error && error.status === 422) {
            errorMessage.textContent = error.data?.details?.store_name || error.data?.error || 'Validation failed';
        } else if (error && error.status === 401) {
            errorMessage.textContent = 'Sesi Anda telah kadaluwarsa. Harap login kembali.';
            setTimeout(() => window.location.href = '/login', 1200);
        } else {
            errorMessage.textContent = error.message || 'Gagal membuat toko. Silakan coba lagi.';
        }
        errorMessage.classList.add('show');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Buat Toko';
    }
});
