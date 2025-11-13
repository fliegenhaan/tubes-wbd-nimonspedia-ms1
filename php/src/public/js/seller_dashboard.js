document.addEventListener('DOMContentLoaded', () => {

    if (!AuthAPI.isAuthenticated()) {
        window.location.href = '/login';
        return;
    }

    if (!AuthAPI.isSeller()) {
        alert('Seller dashboard is only available for sellers');
        window.location.href = '/';
        return;
    }

    // --- KONFIGURASI ---
    const API_BASE_URL = '/api';
    let STORE_ID = null; // Will be fetched from API

    // --- Ambil Elemen DOM ---
    const editButton = document.getElementById('edit-store-info');
    const saveButton = document.getElementById('save-store-info');
    const cancelButton = document.getElementById('cancel-edit-store');
    const deleteButton = document.getElementById('delete-store');
    const storeNameSpan = document.getElementById('store-name');
    
    // Elemen deskripsi baru
    const storeDescriptionSpan = document.getElementById('store-description-display');
    const storeDescriptionEditorDiv = document.getElementById('store-description-editor');
    
    const storeLogoImg = document.getElementById('store-logo');
    const storeJoinedSpan = document.getElementById('store-joined-date');
    const storeUpdatedSpan = document.getElementById('store-last-updated');
    // const storeBalanceSpan = document.getElementById('store-balance'); // (DIHAPUS)
    const logoHint = document.getElementById('logo-hint');

    // (BARU) Elemen Stat Card
    const statTotalProducts = document.getElementById('stat-total-products');
    const statPendingOrders = document.getElementById('stat-pending-orders');
    const statLowStock = document.getElementById('stat-low-stock');
    const statBalance = document.getElementById('stat-balance');

    // Input file
    const storeLogoInput = document.getElementById('store-logo-input');

    // State untuk file dan original data
    let newLogoFile = null;
    let isEditing = false;
    let originalData = {};
    let quillStoreDescription = null; // State untuk instance Quill
    
    // Opsi Toolbar Quill (Sederhana)
    const quillToolbarOptions = [
        ['bold', 'italic', 'underline'],        
        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
        ['link']
    ];

    /**
     * Fungsi untuk inisialisasi Quill (jika belum ada)
     */
    function initQuillStore() {
        if (!quillStoreDescription) {
            quillStoreDescription = new Quill('#store-description-editor', {
                modules: {
                    toolbar: quillToolbarOptions
                },
                theme: 'snow'
            });
        }
    }
    
    /**
     * Fungsi untuk memformat tanggal
     */
    function formatTanggal(dateString) {
        if (!dateString) return 'N/A';
        const options = { day: 'numeric', month: 'long', year: 'numeric' };
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', options);
    }

    /**
     * Fungsi untuk mengisi data ke elemen-elemen di Halaman
     */
    function populateStoreData(storeData) {
        storeNameSpan.textContent = storeData.store_name || 'Nama Toko Belum Diatur';
        // Tampilkan deskripsi sebagai HTML di dalam span
        storeDescriptionSpan.innerHTML = storeData.store_description || 'Deskripsi toko...';
        storeLogoImg.src = storeData.store_logo_path || 'https://via.placeholder.com/100?text=Logo'; 
        storeJoinedSpan.textContent = formatTanggal(storeData.created_at);
        storeUpdatedSpan.textContent = formatTanggal(storeData.updated_at);
        
        // (DIHAPUS) Pengisian saldo di info atas
        // if (storeBalanceSpan) { ... }

        // (BARU) Populate stats grid
        statTotalProducts.textContent = storeData.total_products || '0';
        statPendingOrders.textContent = storeData.pending_orders || '0';
        statLowStock.textContent = storeData.low_stock_products || '0';
        
        const balanceValue = Number(storeData.balance || 0);
        statBalance.textContent = `Rp ${balanceValue.toLocaleString('id-ID')}`;
        
        // Store the store_id globally
        STORE_ID = storeData.store_id;
        
        // Save original data for cancel functionality
        originalData = {
            store_name: storeData.store_name,
            store_description: storeData.store_description, // Simpan sebagai HTML
            store_logo_path: storeData.store_logo_path
        };
        
        // Save to auth context
        if (STORE_ID) {
            AuthAPI.setStoreContext({ store_id: STORE_ID });
        }
        
        // Pastikan mode content-editable mati
        setEditMode(false);
    }

    /**
     * Fungsi untuk mengambil data toko dari API (using API.stores.getMine())
     */
    async function loadStoreInfo() {
        console.log('[seller_dashboard] loadStoreInfo() called');
        console.log('[seller_dashboard] Current localStorage store_id:', localStorage.getItem('store_id'));
        console.log('[seller_dashboard] Current cookie:', document.cookie);
        console.log('[seller_dashboard] Auth user present:', !!AuthAPI.getUser());
        
        try {
            console.log('[seller_dashboard] Calling API.stores.getMine()...');
            const result = await API.stores.getMine();
            console.log('[seller_dashboard] API.stores.getMine() response:', result);
            
            if (result && result.data && result.data.store_id) {
                console.log('[seller_dashboard] Store found, setting context...');
                // Persist context for other pages
                AuthAPI.setStoreContext(result.data);
                populateStoreData(result.data);
            } else {
                throw new Error('Store data not found in API response');
            }
        } catch (error) {
            console.error('[seller_dashboard] Failed to load store:', error);
            console.error('[seller_dashboard] Error details:', {
                status: error?.status,
                data: error?.data,
                message: error?.message
            });
            
            // If store not found (404), redirect to register-store
            if (error && error.status === 404) {
                alert('You need to register a store first.');
                window.location.href = '/register-store';
            } else if (error && error.status === 401) {
                alert('Session expired. Please login again.');
                AuthAPI.clearAuth();
                window.location.href = '/login';
            } else {
                console.error('Unexpected error loading store:', error);
                alert(`Error loading store: ${error.message || 'Unknown error'}\n\nRedirecting to store registration.`);
                setTimeout(() => {
                    window.location.href = '/register-store';
                }, 2000);
            }
        }
    }

    /**
     * Fungsi untuk toggle edit mode
     */
    function setEditMode(editing) {
        isEditing = editing;
        storeNameSpan.contentEditable = editing ? 'true' : 'false';
        // Hapus contentEditable dari span deskripsi
        // storeDescriptionSpan.contentEditable = editing ? 'true' : 'false';
        
        if (editing) {
            // Inisialisasi Quill
            initQuillStore();
            
            // Set konten editor dari data asli (HTML)
            quillStoreDescription.root.innerHTML = originalData.store_description || '';

            // Sembunyikan span display, tampilkan editor
            storeDescriptionSpan.style.display = 'none';
            storeDescriptionEditorDiv.style.display = 'block';

            storeLogoImg.classList.add('editable-logo');
            logoHint.style.display = 'block';
            editButton.style.display = 'none';
            saveButton.style.display = 'inline-block';
            cancelButton.style.display = 'inline-block';
            deleteButton.style.display = 'none';
            storeNameSpan.focus();
        } else {
            // Sembunyikan editor, tampilkan span display
            storeDescriptionSpan.style.display = 'block';
            storeDescriptionEditorDiv.style.display = 'none';

            storeLogoImg.classList.remove('editable-logo');
            logoHint.style.display = 'none';
            editButton.style.display = 'inline-block';
            saveButton.style.display = 'none';
            cancelButton.style.display = 'none';
            deleteButton.style.display = 'inline-block';
        }
    }

    /**
     * Fungsi untuk mengirim data update ke API menggunakan FormData
     */
    async function saveStoreInfo() {
        // Check if STORE_ID is available
        if (!STORE_ID) {
            alert('Store ID not available. Please refresh the page.');
            return;
        }

        // Disable buttons during save
        saveButton.textContent = 'Menyimpan...';
        saveButton.disabled = true;
        cancelButton.disabled = true;

        // Buat FormData untuk file upload
        const formData = new FormData();
        formData.append('store_name', storeNameSpan.textContent.trim());
        
        // Ambil HTML dari Quill
        let descriptionHtml = quillStoreDescription.root.innerHTML;
        // Quill menambah <p><br></p> untuk input kosong, anggap itu sbg string kosong
        if (descriptionHtml === '<p><br></p>') {
            descriptionHtml = '';
        }
        formData.append('store_description', descriptionHtml);

        // Tambahkan file logo jika ada
        if (newLogoFile) {
            formData.append('store_logo', newLogoFile);
        }

        try {
            const response = await fetch(`/api/stores/${STORE_ID}`, {
                method: 'POST', // Gunakan POST untuk file upload
                credentials: 'include',
                body: formData
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.error || 'Failed to update store');
            }

            const result = await response.json();

            // Reload store data to get fresh data from server
            await loadStoreInfo();
            alert('Data toko berhasil disimpan!');
            
            // Exit edit mode (ini akan memanggil setEditMode(false))

        } catch (error) {
            console.error('Error saat menyimpan data:', error);
            alert(`Gagal menyimpan: ${error.message}`);
        } finally {
            // Kembalikan tombol ke state normal
            saveButton.textContent = 'Simpan';
            saveButton.disabled = false;
            cancelButton.disabled = false;
            newLogoFile = null;             // Reset state file
            storeLogoInput.value = '';      // Reset input file
        }
    }

    /**
     * Fungsi untuk membatalkan edit
     */
    function cancelEdit() {
        // Restore original data
        storeNameSpan.textContent = originalData.store_name || 'Nama Toko Belum Diatur';
        // Set ulang HTML di span display
        storeDescriptionSpan.innerHTML = originalData.store_description || 'Deskripsi toko...';
        storeLogoImg.src = originalData.store_logo_path || 'https://via.placeholder.com/100?text=Logo';
        
        // Reset file input
        newLogoFile = null;
        storeLogoInput.value = '';
        
        // Exit edit mode
        setEditMode(false);
    }
    
    /**
     * Fungsi untuk menangani pemilihan file logo
     */
    function handleFileSelect(event) {
        const file = event.target.files[0];
        if (!file) return;

        // Validasi tipe file
        const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
        if (!ALLOWED_TYPES.includes(file.type)) {
            alert('Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.');
            storeLogoInput.value = '';
            return;
        }

        // Validasi ukuran file (max 2MB)
        const MAX_SIZE = 2 * 1024 * 1024; // 2MB
        if (file.size > MAX_SIZE) {
            alert(`Ukuran file terlalu besar. Maksimal 2MB. (Ukuran Anda: ${(file.size / 1024 / 1024).toFixed(2)}MB)`);
            storeLogoInput.value = '';
            return;
        }

        // Tampilkan preview
        const reader = new FileReader();
        reader.onload = (e) => {
            storeLogoImg.src = e.target.result;
        };
        reader.readAsDataURL(file);

        // Simpan file untuk diupload
        newLogoFile = file;
    }


    // --- Event Listener untuk Tombol Edit ---
    editButton.addEventListener('click', () => {
        setEditMode(true);
    });

    // --- Event Listener untuk Tombol Simpan ---
    saveButton.addEventListener('click', () => {
        saveStoreInfo();
    });

    // --- Event Listener untuk Tombol Batal ---
    cancelButton.addEventListener('click', () => {
        cancelEdit();
    });

    // Event listener untuk logo
    // Klik logo untuk membuka input file HANYA jika sedang edit
    storeLogoImg.addEventListener('click', () => {
        if (isEditing) {
            storeLogoInput.click();
        }
    });

    // Event listener untuk input file
    storeLogoInput.addEventListener('change', handleFileSelect);

    // --- Event Listener untuk Tombol Delete Store ---
    deleteButton.addEventListener('click', async () => {
        if (!STORE_ID) {
            alert('Store ID not available');
            return;
        }

        const confirmDelete = confirm('Are you sure you want to delete your store? This action cannot be undone. All your products will be removed.');
        
        if (!confirmDelete) {
            return;
        }

        // Double confirmation
        const doubleConfirm = confirm('This is your final warning! Are you absolutely sure?');
        
        if (!doubleConfirm) {
            return;
        }

        try {
            deleteButton.disabled = true;
            deleteButton.textContent = 'Deleting...';

            await API.stores.delete(STORE_ID);
            
            // Clear store context
            AuthAPI.clearStoreContext();
            
            alert('Store deleted successfully. You will be redirected to the store registration page.');
            window.location.href = '/register-store';
            
        } catch (error) {
            console.error('Error deleting store:', error);
            alert(`Failed to delete store: ${error.message}`);
            deleteButton.disabled = false;
            deleteButton.textContent = 'Delete Store';
        }
    });

    // --- Load store info immediately (STORE_ID will be set after fetch) ---
    loadStoreInfo();
});