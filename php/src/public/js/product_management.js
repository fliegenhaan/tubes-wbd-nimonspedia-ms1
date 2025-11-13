document.addEventListener('DOMContentLoaded', () => {

    // === KONFIGURASI ===
    let STORE_ID = Number((typeof AuthAPI !== 'undefined' && AuthAPI.getStoreId) ? AuthAPI.getStoreId() : 0) || 0;
    const API_BASE_URL = '/api';

    // === STATE GLOBAL ===
    let allProducts = []; // Master list produk dari API
    let allCategories = []; // Master list kategori dari API
    let currentProductIdToDelete = null;
    let debounceTimer;

    // === ELEMEN DOM ===
    const tableBody = document.getElementById('product-table-body');
    const searchInput = document.getElementById('search-product');
    const categoryFilter = document.getElementById('filter-category');
    const sortSelect = document.getElementById('sort-product');
    
    const loadingState = document.getElementById('loading-state');
    const emptyState = document.getElementById('empty-state');
    const productTable = document.getElementById('product-table');

    // Modal Elements
    const modalOverlay = document.getElementById('delete-modal');
    const cancelDeleteBtn = document.getElementById('cancel-delete-btn');
    const confirmDeleteBtn = document.getElementById('confirm-delete-btn');
    const deleteButtonSpinner = confirmDeleteBtn.querySelector('.spinner-small');
    const deleteButtonText = confirmDeleteBtn.querySelector('span');

    // === FUNGSI UTAMA ===

    /**
     * Pastikan konteks toko tersedia.
     * Jika belum ada di local storage, ambil via API.stores.getMine()
     * dan simpan ke AuthAPI context. Redirect ke register-store jika 404.
     */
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
     * Mengambil data produk dari server.
     */
    async function fetchProducts() {
        showLoading(true);
        try {
            // Panggil API untuk produk berdasarkan store_id
            const response = await fetch(`${API_BASE_URL}/stores/${STORE_ID}/products`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const result = await response.json();

            // Mapping data API (cth: product_id) ke data JS (cth: id)
            // Sesuaikan dengan data dari ProductController@indexByStore
            allProducts = result.data.map(p => ({
                id: p.product_id,
                name: p.product_name,
                // Ambil data kategori (hasil penyesuaian controller)
                categories: p.categories || [], 
                price: parseInt(p.price, 10),
                stock: parseInt(p.stock, 10),
                // Asumsi: jika deleted_at ada, statusnya diarsip
                status: p.deleted_at ? 'archived' : 'active', 
                img: p.main_image_path || 'https://via.placeholder.com/50?text=N/A'
            }));

            // Filter produk yang 'active' (belum di-soft-delete)
            allProducts = allProducts.filter(p => p.status === 'active');
            
            applyFiltersAndSort(); // Render tabel setelah data didapat

        } catch (error) {
            console.error("Gagal mengambil produk:", error);
            // Tampilkan error di UI (buat sekarang engga dulu)
        } finally {
            showLoading(false);
        }
    }

    /**
     * [PAKAI API]
     * Mengambil data kategori untuk dropdown filter.
     */
    async function fetchCategories() {
        try {
            // Panggil API kategori
            const response = await fetch(`${API_BASE_URL}/categories`);
             if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const result = await response.json();
            
            // Mapping data API (cth: category_id) ke data JS (cth: id)
            allCategories = result.data.map(c => ({
                id: c.category_id,
                name: c.category_name
            }));
            
            populateCategoryFilter(allCategories);

        } catch (error) {
            console.error("Gagal mengambil kategori:", error);
        }
    }
    
    /**
     * Mengisi dropdown filter kategori berdasarkan data dari API.
     */
    function populateCategoryFilter(categories) {
        categoryFilter.innerHTML = '<option value="all">Semua Kategori</option>'; // Reset
        categories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            categoryFilter.appendChild(option);
        });
    }

    /**
     * Merender baris tabel produk ke dalam <tbody>.
     * @param {Array} products - Array produk yang akan dirender.
     */
    function renderTable(products) {
        tableBody.innerHTML = ''; // Kosongkan tabel
        
        if (products.length === 0 && !isLoading()) {
            showEmptyState(true);
            productTable.style.display = 'none';
            return;
        }

        showEmptyState(false);
        productTable.style.display = 'table';

        // Buat map kategori untuk pencarian nama yang cepat
        const categoryMap = allCategories.reduce((map, cat) => {
            map[cat.id] = cat.name;
            return map;
        }, {});

        // Buat baris tabel
        products.forEach(product => {
            // Ambil kategori PERTAMA (jika ada) untuk ditampilkan
            const primaryCategory = product.categories.length > 0 ? product.categories[0] : null;
            const categoryName = primaryCategory ? (categoryMap[primaryCategory.category_id] || 'N/A') : 'N/A';
            
            const isLowStock = product.stock > 0 && product.stock < 10;
            const isOutOfStock = product.stock === 0;

            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="product-thumbnail" data-label="Thumbnail">
                    <img src="${product.img}" alt="${product.name}">
                </td>
                <td class="product-name" data-label="Nama Produk">${product.name}</td>
                <td data-label="Kategori">${categoryName}</td>
                <td class="product-price" data-label="Harga">Rp ${product.price.toLocaleString('id-ID')}</td>
                <td class="product-stock ${isLowStock ? 'low-stock' : ''} ${isOutOfStock ? 'out-of-stock' : ''}" data-label="Stok">
                    ${isOutOfStock ? 'Habis' : product.stock}
                </td>
                <td class="product-status" data-label="Status">
                    <span class="status-pill ${product.status === 'active' ? 'status-active' : 'status-archived'}">
                        ${product.status === 'active' ? 'Aktif' : 'Diarsip'}
                    </span>
                </td>
                <td class="product-actions" data-label="Aksi">
                    <a href="/seller/products/edit/${product.id}" class="btn btn-edit">Edit</a>
                    <button class="btn btn-danger btn-delete" data-id="${product.id}">Delete</button>
                </td>
            `;
            tableBody.appendChild(row);
        });
    }

    /**
     * Fungsi utama yang menerapkan filter dan sort (CLIENT-SIDE).
     */
    function applyFiltersAndSort() {
        let filteredProducts = [...allProducts];
        
        const searchTerm = searchInput.value.toLowerCase();
        const categoryId = categoryFilter.value;
        const sortValue = sortSelect.value;

        // 1. Filter Search
        if (searchTerm) {
            filteredProducts = filteredProducts.filter(p => 
                p.name.toLowerCase().includes(searchTerm)
            );
        }

        // 2. Filter Kategori (Disesuaikan untuk array categories)
        if (categoryId !== 'all') {
            filteredProducts = filteredProducts.filter(p => 
                // Cek jika ID kategori ada di dalam array p.categories
                p.categories.some(cat => cat.category_id.toString() === categoryId)
            );
        }

        // 3. Sort
        switch (sortValue) {
            case 'name-asc':
                filteredProducts.sort((a, b) => a.name.localeCompare(b.name));
                break;
            case 'name-desc':
                filteredProducts.sort((a, b) => b.name.localeCompare(a.name));
                break;
            case 'price-asc':
                filteredProducts.sort((a, b) => a.price - b.price);
                break;
            case 'price-desc':
                filteredProducts.sort((a, b) => b.price - a.price);
                break;
            case 'stock-asc':
                filteredProducts.sort((a, b) => a.stock - b.stock);
                break;
            case 'stock-desc':
                filteredProducts.sort((a, b) => b.stock - a.stock); // <-- Perbaikan logika (desc)
                break;
        }

        renderTable(filteredProducts);
    }
    
    /**
     * [PAKAI API]
     * Menghapus produk di server (Soft Delete).
     */
    async function confirmDelete() {
        if (!currentProductIdToDelete) return;

        showDeleteLoading(true);

        try {
            // Panggil API DELETE
            const response = await fetch(`${API_BASE_URL}/products/${currentProductIdToDelete}`, {
                method: 'DELETE',
                credentials: 'include',
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.error || 'Gagal menghapus produk');
            }

            // Jika sukses, update state client-side
            allProducts = allProducts.filter(p => p.id !== currentProductIdToDelete);
            
            // Re-render tabel dengan data baru
            applyFiltersAndSort();
            
            hideModal();
            
        } catch (error) {
            console.error("Gagal menghapus produk:", error);
            alert(`Terjadi kesalahan: ${error.message}`);
        } finally {
            showDeleteLoading(false);
            currentProductIdToDelete = null;
        }
    }


    // === FUNGSI HELPERS ===

    function isLoading() {
        return loadingState.style.display === 'block';
    }
    
    function showLoading(isLoading) {
        loadingState.style.display = isLoading ? 'block' : 'none';
        if (isLoading) {
            showEmptyState(false);
            productTable.style.display = 'none';
        }
    }

    function showEmptyState(isEmpty) {
        if (isLoading()) return; 
        emptyState.style.display = isEmpty ? 'block' : 'none';
    }

    function showModal() {
        modalOverlay.classList.add('visible');
    }

    function hideModal() {
        modalOverlay.classList.remove('visible');
    }

    function showDeleteLoading(isLoading) {
        if (isLoading) {
            deleteButtonSpinner.style.display = 'inline-block';
            deleteButtonText.style.display = 'none';
            confirmDeleteBtn.disabled = true;
            cancelDeleteBtn.disabled = true;
        } else {
            deleteButtonSpinner.style.display = 'none';
            deleteButtonText.style.display = 'inline';
            confirmDeleteBtn.disabled = false;
            cancelDeleteBtn.disabled = false;
        }
    }

    function handleSearchInput() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            applyFiltersAndSort();
        }, 300);
    }
    
    // === EVENT LISTENERS ===
    
    searchInput.addEventListener('input', handleSearchInput);
    categoryFilter.addEventListener('change', applyFiltersAndSort);
    sortSelect.addEventListener('change', applyFiltersAndSort);

    tableBody.addEventListener('click', (e) => {
        // Cari target tombol, bahkan jika user mengklik ikon di dalamnya
        const deleteButton = e.target.closest('.btn-delete');
        if (deleteButton) {
            currentProductIdToDelete = parseInt(deleteButton.dataset.id, 10);
            showModal();
        }
    });

    cancelDeleteBtn.addEventListener('click', hideModal);
    confirmDeleteBtn.addEventListener('click', confirmDelete);

    // Inisialisasi
    async function init() {
        await ensureStoreContext();
        if (!STORE_ID || STORE_ID <= 0) return; // ensureStoreContext will redirect if missing
        await Promise.all([
            fetchCategories(), // Muat kategori dulu untuk mapping
            fetchProducts()
        ]);
    }

    // Mulai
    init();
});