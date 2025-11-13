document.addEventListener('DOMContentLoaded', () => {

    // === KONFIGURASI ===
    let STORE_ID = Number((typeof AuthAPI !== 'undefined' && AuthAPI.getStoreId) ? AuthAPI.getStoreId() : 0) || 0;
    const API_BASE_URL = '/api';

    // === ELEMEN DOM ===
    const form = document.getElementById('add-product-form');
    const saveButton = document.getElementById('save-button');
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

    // === STATE ===
    const MAX_FILE_SIZE = 2 * 1024 * 1024; // 2MB
    const ALLOWED_FILE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    let toastTimer;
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
    // (Fungsi showError dan clearError dimodifikasi untuk Quill)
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
        if (value === '') {
            showError(nameInput, nameError, 'Nama produk wajib diisi.');
            return false;
        }
        return true;
    }
    
    function validateCategory() {
        clearError(categorySelect, categoryError);
        if (categorySelect.value === '') {
            showError(categorySelect, categoryError, 'Kategori wajib dipilih.');
            return false;
        }
        return true;
    }

    function validatePrice() {
        clearError(priceInput, priceError);
        const value = priceInput.value;
        if (value === '') {
            showError(priceInput, priceError, 'Harga wajib diisi.');
            return false;
        }
        if (parseFloat(value) < 0) {
            showError(priceInput, priceError, 'Harga minimal adalah Rp 0.');
            return false;
        }
        return true;
    }

    function validateStock() {
        clearError(stockInput, stockError);
        const value = stockInput.value;
        if (value === '') {
            showError(stockInput, stockError, 'Stok wajib diisi.');
            return false;
        }
        if (parseInt(value, 10) < 0) {
            showError(stockInput, stockError, 'Stok minimal adalah 0.');
            return false;
        }
        return true;
    }

    function validateImage() {
        clearError(imageInput, imageError); 
        const file = imageInput.files[0];
        if (!file) {
            showError(uploadBox, imageError, 'Foto produk wajib diunggah.'); 
            return false;
        }
        if (file.size > MAX_FILE_SIZE) {
            showError(uploadBox, imageError, `Ukuran file maksimal 2MB. (Ukuran Anda: ${(file.size / 1024 / 1024).toFixed(2)}MB)`);
            return false;
        }
        if (!ALLOWED_FILE_TYPES.includes(file.type)) {
            showError(uploadBox, imageError, 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.');
            return false;
        }
        uploadBox.classList.remove('invalid'); 
        return true;
    }
    
    function validateForm() {
        const isNameValid = validateName();
        const isCategoryValid = validateCategory();
        const isPriceValid = validatePrice();
        const isStockValid = validateStock();
        const isImageValid = validateImage();
        
        const isFormValid = isNameValid && isCategoryValid && isPriceValid && isStockValid && isImageValid;
        
        saveButton.disabled = !isFormValid;
        return isFormValid;
    }


    // === FUNGSI UTAMA ===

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

    /**
     * [PAKAI API]
     * Mengambil data kategori untuk dropdown filter.
     */
    async function fetchCategories() {
        try {
            const response = await fetch(`${API_BASE_URL}/categories`);
            if (!response.ok) {
                throw new Error(`HTTP Error: ${response.status}`);
            }
            const result = await response.json();

            // Populate dropdown
            categorySelect.innerHTML = '<option value="" disabled selected>Pilih Kategori</option>';
            result.data.forEach(category => {
                const option = document.createElement('option');
                option.value = category.category_id;            // Sesuai data API
                option.textContent = category.category_name;    // Sesuai data API
                categorySelect.appendChild(option);
            });

        } catch (error) {
            console.error("Gagal mengambil kategori:", error);
            categorySelect.innerHTML = '<option value="" disabled selected>Gagal memuat kategori</option>';
            showError(categorySelect, categoryError, 'Gagal memuat kategori. Coba refresh halaman.');
        } finally {
            saveButton.disabled = true; 
        }
    }

    /**
     * Menangani submit form (Validasi + Pengiriman).
     * @param {Event} e
     */
    async function handleFormSubmit(e) {
        e.preventDefault();
        
        if (!validateForm()) {
            showToast('Form tidak valid. Periksa kembali data yang Anda masukkan.', 'error');
            return;
        }

        setLoading(true);

        // Siapkan data untuk API (FormData)
        const formData = new FormData();
        
        // Ambil HTML dari Quill
        let descriptionHtml = quillProductDescription.root.innerHTML;
        if (descriptionHtml === '<p><br></p>') descriptionHtml = '';

        // Sesuaikan key dengan yang diharapkan $_POST di controller
        formData.append('store_id', STORE_ID);
        formData.append('product_name', nameInput.value);
        formData.append('product_description', descriptionHtml); // DIUBAH
        formData.append('category_id', categorySelect.value); // Kirim ID kategori tunggal
        formData.append('price', priceInput.value);
        formData.append('stock', stockInput.value);
        formData.append('productImage', imageInput.files[0]);

        try {
            // [PAKAI API] Kirim data ke API
            const response = await fetch(`${API_BASE_URL}/products`, {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Accept': 'application/json'
                },
                body: formData
            });

            if (!response.ok) {
                 const errorData = await response.json();
                 // Tampilkan error validasi dari server
                 if (response.status === 422) { 
                     handleServerErrors(errorData.details);
                 }
                 throw new Error(errorData.error || 'Gagal menyimpan data');
            }
            // **AKHIR PANGGILAN API**

            // ---- JIKA SUKSES ----
            showToast('Produk berhasil ditambahkan', 'success');
            
            // Redirect ke rute web yang benar
            setTimeout(() => {
                window.location.href = `/seller/products`;
            }, 2000);

        } catch (error) {
            console.error("Gagal submit form:", error);
            if (error.message.includes('Gagal menyimpan data')) {
                showToast('Gagal menambahkan produk. Coba lagi.', 'error');
            }
            
            setLoading(false); // Kembalikan tombol ke state normal jika error
        }
    }
    
    /**
     * Menampilkan error validasi dari server ke form
     * @param {Object} errors - Objek error dari API (key: field, value: message)
     */
    function handleServerErrors(errors) {
        if (!errors) return;

        // Reset semua error dulu
        clearError(nameInput, nameError);
        clearError(descEditorDiv, descError); // DIUBAH
        clearError(categorySelect, categoryError);
        clearError(priceInput, priceError);
        clearError(stockInput, stockError);
        clearError(uploadBox, imageError);
        
        let firstErrorMessage = 'Data tidak valid:';
        
        if (errors.product_name) {
            showError(nameInput, nameError, errors.product_name);
            firstErrorMessage = errors.product_name;
        }
        if (errors.product_description) { // DITAMBAHKAN
            showError(descEditorDiv, descError, errors.product_description);
            firstErrorMessage = errors.product_description;
        }
        if (errors.category_id) {
            showError(categorySelect, categoryError, errors.category_id);
            firstErrorMessage = errors.category_id;
        }
        if (errors.price) {
            showError(priceInput, priceError, errors.price);
            firstErrorMessage = errors.price;
        }
         if (errors.stock) {
            showError(stockInput, stockError, errors.stock);
            firstErrorMessage = errors.stock;
        }
        if (errors.productImage) {
            showError(uploadBox, imageError, errors.productImage);
            firstErrorMessage = errors.productImage;
        }
        
        showToast(firstErrorMessage, 'error');
    }

    /**
     * Menangani pemilihan file, validasi, dan preview.
     */
    function handleFileSelect() {
        clearError(uploadBox, imageError); 
        const file = imageInput.files[0];
        
        if (!file) {
            showUploadBox(true);
            return;
        }

        // Validasi awal (dijalankan juga di validateImage)
        if (file.size > MAX_FILE_SIZE) {
            showError(uploadBox, imageError, `Ukuran file maksimal 2MB. (Ukuran Anda: ${(file.size / 1024 / 1024).toFixed(2)}MB)`);
            imageInput.value = null; 
            showUploadBox(true);
            validateForm(); 
            return;
        }
        if (!ALLOWED_FILE_TYPES.includes(file.type)) {
            showError(uploadBox, imageError, 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.');
            imageInput.value = null; 
            showUploadBox(true);
            validateForm(); 
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreview.src = e.target.result;
            showUploadBox(false);
        };
        reader.readAsDataURL(file);

        validateForm();
    }

    // === FUNGSI HELPER LAINNYA ===
    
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
        toast.className = 'toast'; 
        toast.classList.add(type);
        toast.classList.add('show');
        
        toastTimer = setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }

    function setLoading(isLoading) {
        const span = saveButton.querySelector('span');
        const spinner = saveButton.querySelector('.spinner-small');
        
        if (isLoading) {
            saveButton.disabled = true;
            span.style.display = 'none';
            spinner.style.display = 'inline-block';
        } else {
            // Pengecekan validateForm() sebelum meng-enable tombol lagi
            validateForm(); 
            span.style.display = 'inline';
            spinner.style.display = 'none';
        }
    }
    
    // === INIT & EVENT LISTENERS ===

    // Form submission
    form.addEventListener('submit', handleFormSubmit);

    // Validasi real-time saat user mengetik/mengubah
    nameInput.addEventListener('input', () => {
        updateCharCounter(nameInput, nameCounter, 200);
        validateName();
        validateForm();
    });
    // descInput.addEventListener('input', () => updateCharCounter(descInput, descCounter, 1000)); // DIHAPUS
    categorySelect.addEventListener('change', () => {
        validateCategory();
        validateForm();
    });
    priceInput.addEventListener('input', () => {
        validatePrice();
        validateForm();
    });
    stockInput.addEventListener('input', () => {
        validateStock();
        validateForm();
    });

    // File input listeners
    imageInput.addEventListener('change', handleFileSelect);
    uploadBox.addEventListener('click', () => imageInput.click());
    changeImageBtn.addEventListener('click', () => imageInput.click());
    
    // Inisialisasi
    (async () => {
        await ensureStoreContext();
        if (STORE_ID > 0) {
            fetchCategories();
        }
        initQuillProduct(); // Inisialisasi Quill
    })();
});