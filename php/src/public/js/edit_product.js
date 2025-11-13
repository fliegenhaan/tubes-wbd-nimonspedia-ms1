document.addEventListener('DOMContentLoaded', () => {

    // === KONFIGURASI ===
    let STORE_ID = Number((typeof AuthAPI !== 'undefined' && AuthAPI.getStoreId) ? AuthAPI.getStoreId() : 0) || 0;
    const PRODUCT_ID = window.APP_PRODUCT_ID || 0;
    const API_BASE_URL = '/api';

    // === ELEMEN DOM ===
    const form = document.getElementById('edit-product-form');
    const saveButton = document.getElementById('save-button');
    const pageLoader = document.getElementById('page-loader');
    const formContent = document.getElementById('form-content');
    const toast = document.getElementById('toast-notification');

    // Input Fields
    const nameInput = document.getElementById('product-name');
    // const descInput = document.getElementById('product-description'); // DIGANTI
    const descEditorDiv = document.getElementById('product-description-editor'); // DITAMBAHKAN
    const categorySelect = document.getElementById('product-category');
    const priceInput = document.getElementById('product-price');
    const stockInput = document.getElementById('product-stock');
    const imageInput = document.getElementById('product-image');

    // Char Counters
    const nameCounter = document.getElementById('name-counter');
    // const descCounter = document.getElementById('desc-counter'); // DIHAPUS

    // Error Divs
    const nameError = document.getElementById('name-error');
    const descError = document.getElementById('desc-error');
    const categoryError = document.getElementById('category-error');
    const priceError = document.getElementById('price-error');
    const stockError = document.getElementById('stock-error');
    const imageError = document.getElementById('image-error');

    // File Upload
    const uploadBox = document.getElementById('file-upload-box');
    const previewBox = document.getElementById('file-preview-box');
    const imagePreview = document.getElementById('image-preview');
    const changeImageBtn = document.getElementById('change-image-btn');
    
    // Modal Elements
    const modalOverlay = document.getElementById('confirm-modal');
    const cancelUpdateBtn = document.getElementById('cancel-update-btn');
    const confirmUpdateBtn = document.getElementById('confirm-update-btn');

    // === STATE ===
    const MAX_FILE_SIZE = 2 * 1024 * 1024; // 2MB
    const ALLOWED_FILE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    let toastTimer;
    let originalProductData = {};   // Untuk perbandingan
    let newImageFile = null;        // Menyimpan file baru jika ada
    let quillProductDescription = null; // DITAMBAHKAN

    // Opsi Toolbar Quill (Sertakan gambar)
    const quillToolbarOptions = [
        ['bold', 'italic', 'underline'],        
        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
        ['link', 'image']
    ];
    
    /**
     * Inisialisasi Quill Editor
     */
    function initQuillProduct() {
        if (!quillProductDescription) {
            quillProductDescription = new Quill('#product-description-editor', {
                modules: {
                    toolbar: quillToolbarOptions
                },
                placeholder: 'Masukkan deskripsi produk...',
                theme: 'snow'
            });
        }
    }


    // === FUNGSI VALIDASI (HELPER) ===
    function showError(inputEl, errorEl, message) {
        // Cek jika ini adalah editor Quill
        if (inputEl.id === 'product-description-editor') {
            const toolbar = inputEl.querySelector('.ql-toolbar');
            const container = inputEl.querySelector('.ql-container');
            if (toolbar) toolbar.classList.add('invalid');
            if (container) container.classList.add('invalid');
        } else {
             inputEl.classList.add('invalid');
        }
        errorEl.textContent = message;
        errorEl.classList.add('visible');
    }
    function clearError(inputEl, errorEl) {
        if (inputEl.id === 'product-description-editor') {
            const toolbar = inputEl.querySelector('.ql-toolbar');
            const container = inputEl.querySelector('.ql-container');
            if (toolbar) toolbar.classList.remove('invalid');
            if (container) container.classList.remove('invalid');
        } else {
            inputEl.classList.remove('invalid');
        }
        errorEl.classList.remove('visible');
        errorEl.textContent = '';
    }

    // === FUNGSI VALIDASI PER FIELD ===
    function validateName() {
        clearError(nameInput, nameError);
        const value = nameInput.value.trim();
        if (value === '') { showError(nameInput, nameError, 'Nama produk wajib diisi.'); return false; }
        return true;
    }
    function validateCategory() {
        clearError(categorySelect, categoryError);
        if (categorySelect.value === '') { showError(categorySelect, categoryError, 'Kategori wajib dipilih.'); return false; }
        return true;
    }
    function validatePrice() {
        clearError(priceInput, priceError);
        const value = priceInput.value;
        if (value === '') { showError(priceInput, priceError, 'Harga wajib diisi.'); return false; }
        if (parseFloat(value) < 0) { showError(priceInput, priceError, 'Harga minimal adalah Rp 0.'); return false; }
        return true;
    }
    function validateStock() {
        clearError(stockInput, stockError);
        const value = stockInput.value;
        if (value === '') { showError(stockInput, stockError, 'Stok wajib diisi.'); return false; }
        if (parseInt(value, 10) < 0) { showError(stockInput, stockError, 'Stok minimal adalah 0.'); return false; }
        return true;
    }
    
    /**
     * Validasi gambar HANYA JIKA file baru dipilih.
     */
    function validateImage() {
        clearError(uploadBox, imageError); // Clear error pada box
        
        // Jika tidak ada file baru yang dipilih (newImageFile), lewati (valid)
        if (!newImageFile) {
            return true;
        }

        // Jika ada, validasi file baru tsb
        const file = newImageFile;
        
        if (file.size > MAX_FILE_SIZE) {
            showError(uploadBox, imageError, `Ukuran file maksimal 2MB. (Ukuran: ${(file.size / 1024 / 1024).toFixed(2)}MB)`);
            return false;
        }

        if (!ALLOWED_FILE_TYPES.includes(file.type)) {
            showError(uploadBox, imageError, 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.');
            return false;
        }
        
        return true;
    }
    
    function validateForm() {
        const isNameValid = validateName();
        const isCategoryValid = validateCategory();
        const isPriceValid = validatePrice();
        const isStockValid = validateStock();
        const isImageValid = validateImage(); // Validasi gambar (jika ada)
        
        return isNameValid && isCategoryValid && isPriceValid && isStockValid && isImageValid;
    }

    // === FUNGSI UTAMA ===

    /**
     * [PAKAI API]
     * Mengambil data produk spesifik berdasarkan ID.
     */
    async function fetchProductDetails(id) {
        try {
            const response = await fetch(`${API_BASE_URL}/products/${id}`);
            if (!response.ok) {
                const err = await response.json();
                throw new Error(err.error || `HTTP Error: ${response.status}`);
            }
            const result = await response.json();

            // Mapping data API (snake_case) ke data JS
            const productData = {
                id: result.data.product_id,
                name: result.data.product_name,
                description: result.data.product_description, // Ini adalah HTML
                // Ambil kategori pertama dari array
                categoryId: (result.data.categories && result.data.categories.length > 0) 
                              ? result.data.categories[0].category_id 
                              : '',
                price: parseInt(result.data.price, 10),
                stock: parseInt(result.data.stock, 10),
                img: result.data.main_image_path || 'https://via.placeholder.com/300?text=N/A'
            };

            originalProductData = productData; // Simpan data asli
            populateForm(productData);

        } catch (error) {
            console.error("Gagal mengambil detail produk:", error);
            pageLoader.innerHTML = `<p style="color: red;">Gagal memuat data. ${error.message}. Coba refresh halaman.</p>`;
        }
    }

    /**
     * [PAKAI API]
     * Mengambil data kategori untuk dropdown.
     */
    async function fetchCategories() {
        try {
            const response = await fetch(`${API_BASE_URL}/categories`);
            if (!response.ok) { throw new Error(`HTTP Error: ${response.status}`); }
            const result = await response.json();
            
            // Populate dropdown
            categorySelect.innerHTML = '<option value="" disabled>Pilih Kategori</option>';
            result.data.forEach(category => {
                const option = document.createElement('option');
                option.value = category.category_id;
                option.textContent = category.category_name;
                categorySelect.appendChild(option);
            });

        } catch (error) {
            console.error("Gagal mengambil kategori:", error);
            categorySelect.innerHTML = '<option value="" disabled>Gagal memuat kategori</option>';
        }
    }
    
    /**
     * Mengisi form dengan data dari API.
     */
    function populateForm(product) {
        nameInput.value = product.name;
        
        // Set konten Quill (HTML)
        if (quillProductDescription) {
             quillProductDescription.root.innerHTML = product.description || '';
        }
        
        categorySelect.value = product.categoryId; // Otomatis pilih kategori yang sesuai
        priceInput.value = product.price;
        stockInput.value = product.stock;
        
        imagePreview.src = product.img;
        showUploadBox(false);

        updateCharCounter(nameInput, nameCounter, 200);
        // updateCharCounter(descInput, descCounter, 1000); // DIHAPUS
    }
    
    function handleFormSubmit(e) {
        e.preventDefault();
        if (!validateForm()) {
            showToast('Form tidak valid. Periksa kembali data yang Anda masukkan.', 'error');
            return;
        }
        showModal();
    }
    
    /**
     * [PAKAI API]
     * Mengirim data update ke server (dieksekusi setelah modal dikonfirmasi).
     */
    async function handleConfirmUpdate() {
        setModalLoading(true);
        
        // Siapkan FormData
        const formData = new FormData();
        
        // Ambil HTML dari Quill
        let descriptionHtml = quillProductDescription.root.innerHTML;
        if (descriptionHtml === '<p><br></p>') descriptionHtml = '';

        // Sesuaikan key dengan yang diharapkan $_POST
        formData.append('product_name', nameInput.value);
        formData.append('product_description', descriptionHtml); // DIUBAH
        formData.append('category_id', categorySelect.value);
        formData.append('price', priceInput.value);
        formData.append('stock', stockInput.value);
        
        if (newImageFile) {
            formData.append('productImage', newImageFile);
        }
        
        try {
            //  Panggil API POST
            const response = await fetch(`${API_BASE_URL}/products/${PRODUCT_ID}`, {
                method: 'POST', // Gunakan POST untuk FormData
                credentials: 'include',
                headers: {
                    'Accept': 'application/json'
                },
                body: formData,
            });

            if (!response.ok) {
                 const errorData = await response.json();
                 // Tampilkan error validasi dari server
                 if (response.status === 422) { 
                     handleServerErrors(errorData.details);
                 }
                 throw new Error(errorData.error || 'Gagal menyimpan data');
            }
            
            // ---- JIKA SUKSES ----
            hideModal();
            showToast('Produk berhasil diupdate', 'success');
            
            // Redirect ke rute web yang benar
            setTimeout(() => {
                window.location.href = `/seller/products`;
            }, 2000);

        } catch (error) {
            console.error("Gagal update form:", error);
            showToast(`Gagal mengupdate produk. ${error.message}`, 'error');
            setModalLoading(false); // Kembalikan tombol ke state normal jika error
        }
    }
    
    /**
     * Menampilkan error validasi dari server ke form
     */
    function handleServerErrors(errors) {
        if (!errors) return;
        
        // Reset dulu
        clearError(nameInput, nameError);
        clearError(descEditorDiv, descError); // DIUBAH
        clearError(categorySelect, categoryError);
        clearError(priceInput, priceError);
        clearError(stockInput, stockError);
        clearError(uploadBox, imageError);
        
        if (errors.product_name) { showError(nameInput, nameError, errors.product_name); }
        if (errors.product_description) { showError(descEditorDiv, descError, errors.product_description); } // DITAMBAHKAN
        if (errors.category_id) { showError(categorySelect, categoryError, errors.category_id); }
        if (errors.price) { showError(priceInput, priceError, errors.price); }
        if (errors.stock) { showError(stockInput, stockError, errors.stock); }
        if (errors.productImage) { showError(uploadBox, imageError, errors.productImage); }
    }


    /**
     * Menangani pemilihan file baru, validasi, dan preview.
     */
    function handleFileSelect() {
        clearError(uploadBox, imageError);
        const file = imageInput.files[0];
        
        if (!file) {
            newImageFile = null;
            imagePreview.src = originalProductData.img; // Kembalikan ke gbr asli
            showUploadBox(false);
            validateForm(); 
            return;
        }

        newImageFile = file;
        
        if (!validateImage()) { // Validasi file baru
            newImageFile = null; 
            imageInput.value = null; 
            showUploadBox(false); // Tetap tampilkan preview (gambar lama)
            return;
        }

        // Tampilkan preview file BARU
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreview.src = e.target.result;
            showUploadBox(false);
        };
        reader.readAsDataURL(file);
        validateForm();
    }
    

    // === FUNGSI HELPER LAINNYA ===
    
    function getProductIdFromURL() {
        const params = new URLSearchParams(window.location.search);
        return params.get('id');
    }

    function showUploadBox(show) {
        uploadBox.style.display = show ? 'block' : 'none';
        previewBox.style.display = show ? 'none' : 'block';
    }

    function updateCharCounter(inputEl, counterEl, maxLength) {
        counterEl.textContent = `${inputEl.value.length}/${maxLength}`;
    }

    function showToast(message, type = 'success') {
        clearTimeout(toastTimer);
        toast.textContent = message;
        toast.className = 'toast'; // Reset
        toast.classList.add(type, 'show');
        toastTimer = setTimeout(() => { toast.classList.remove('show'); }, 3000);
    }
    
    function setFormLoading(isLoading) {
        const span = saveButton.querySelector('span');
        const spinner = saveButton.querySelector('.spinner-small');
        saveButton.disabled = isLoading;
        span.style.display = isLoading ? 'none' : 'inline';
        spinner.style.display = isLoading ? 'inline-block' : 'none';
    }
    
    function setModalLoading(isLoading) {
        const span = confirmUpdateBtn.querySelector('span');
        const spinner = confirmUpdateBtn.querySelector('.spinner-small');
        
        confirmUpdateBtn.disabled = isLoading;
        cancelUpdateBtn.disabled = isLoading;
        
        span.style.display = isLoading ? 'none' : 'inline';
        spinner.style.display = isLoading ? 'inline-block' : 'none';
    }

    function showModal() {
        modalOverlay.classList.add('visible');
    }

    function hideModal() {
        modalOverlay.classList.remove('visible');
    }

    // === INIT & EVENT LISTENERS ===
    
    async function ensureStoreContext() {
        if (STORE_ID && STORE_ID > 0) return;
        try {
            const res = await API.stores.getMine();
            if (res && res.data && res.data.store_id) {
                STORE_ID = res.data.store_id;
                if (typeof AuthAPI !== 'undefined' && AuthAPI.setStoreContext) {
                    AuthAPI.setStoreContext(res.data);
                }
            } else {
                throw new Error('Store not found in response');
            }
        } catch (err) {
            if (err && err.status === 404) {
                alert('Anda belum memiliki toko. Silakan daftar toko terlebih dahulu.');
                window.location.href = '/register-store';
                return;
            }
            console.error('Gagal memastikan konteks toko:', err);
            alert('Terjadi kesalahan saat memuat toko. Mengarahkan ke pendaftaran toko.');
            window.location.href = '/register-store';
        }
    }

    async function init() {
        await ensureStoreContext();
        // Gunakan ID dari window
        if (!STORE_ID) return; // ensureStoreContext will redirect if missing

        if (!PRODUCT_ID) {
            pageLoader.innerHTML = '<p style="color: red;">ID Produk tidak ditemukan. Kembali ke <a href="/seller/products">Manajemen Produk</a>.</p>';
            return;
        }

        pageLoader.style.display = 'flex';
        formContent.style.display = 'none';
        
        // Inisialisasi Quill DULU agar siap diisi
        initQuillProduct();

        await Promise.all([
            fetchCategories(),
            fetchProductDetails(PRODUCT_ID) // Panggil dengan ID yang benar
        ]);
        
        pageLoader.style.display = 'none';
        formContent.style.display = 'block';

        // Tambahkan listener HANYA setelah data dimuat
        // Tombol 'Simpan' di-enable saat ada perubahan
        form.addEventListener('input', () => {
            saveButton.disabled = false;
        });
        
        // Listener validasi real-time (setelah data dimuat)
        nameInput.addEventListener('input', () => { updateCharCounter(nameInput, nameCounter, 200); validateName(); });
        // descInput.addEventListener('input', () => updateCharCounter(descInput, descCounter, 1000)); // DIHAPUS
        categorySelect.addEventListener('change', validateCategory);
        priceInput.addEventListener('input', validatePrice);
        stockInput.addEventListener('input', validateStock);
        
        // Listener Form Submit
        form.addEventListener('submit', handleFormSubmit);

        // File input listeners
        imageInput.addEventListener('change', handleFileSelect);
        changeImageBtn.addEventListener('click', () => imageInput.click()); // Tombol 'Ganti Foto'
        uploadBox.addEventListener('click', () => imageInput.click()); // Box (jika muncul)

        // Modal listeners
        cancelUpdateBtn.addEventListener('click', hideModal);
        confirmUpdateBtn.addEventListener('click', handleConfirmUpdate);
    }

    init();
});