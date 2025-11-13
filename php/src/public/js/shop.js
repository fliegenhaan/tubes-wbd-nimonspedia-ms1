document.addEventListener('DOMContentLoaded', () => {
    const productsGrid = document.getElementById('productsGrid');
    const messageContainer = document.getElementById('messageContainer');
    const paginationControls = document.getElementById('paginationControls');
    const searchInput = document.getElementById('searchInput');
    const searchBtn = document.getElementById('searchBtn');

    const PAGE_SIZE = 12;
    const PLACEHOLDER_IMAGE = '/public/assets/images/gambar.jpg';

    let currentPage = 1;
    let currentSearch = '';

    function readStateFromUrl() {
        const params = new URLSearchParams(window.location.search);
        const pageParam = parseInt(params.get('page') || '1', 10);
        currentPage = Number.isNaN(pageParam) || pageParam < 1 ? 1 : pageParam;

        currentSearch = params.get('search') ? params.get('search').trim() : '';
        searchInput.value = currentSearch;
    }

    function writeStateToUrl() {
        const params = new URLSearchParams();
        if (currentPage > 1) {
            params.set('page', String(currentPage));
        }
        if (currentSearch) {
            params.set('search', currentSearch);
        }

        const queryString = params.toString();
        const newUrl = queryString ? `?${queryString}` : window.location.pathname;
        window.history.replaceState({}, '', newUrl);
    }

    async function loadProducts() {
        productsGrid.innerHTML = '<div class="loading">Loading products...</div>';
        messageContainer.textContent = '';
        paginationControls.innerHTML = '';

        try {
            const response = await API.products.getAll({
                page: currentPage,
                per_page: PAGE_SIZE,
                search: currentSearch || undefined
            });

            const products = Array.isArray(response.data) ? response.data : [];
            renderProducts(products);
            renderPagination(response.pagination);

            if (products.length === 0) {
                messageContainer.innerHTML = '<div class="info">Produk tidak ditemukan.</div>';
            }
        } catch (error) {
            productsGrid.innerHTML = '';
            messageContainer.innerHTML = `<div class="error">Gagal memuat produk: ${error.message}</div>`;
        }
    }

    function renderProducts(products) {
        if (!products || products.length === 0) {
            productsGrid.innerHTML = '';
            return;
        }

        productsGrid.innerHTML = '';
        products.forEach((product) => {
            const productCard = document.createElement('article');
            productCard.className = 'product-card';

            const imageSrc = product.main_image_path || PLACEHOLDER_IMAGE;
            const isOutOfStock = Number(product.stock) === 0;

            productCard.innerHTML = `
                <a href="/products/${product.product_id}">
                    <div class="product-image">
                        <img src="${imageSrc}" alt="${product.product_name}">
                        ${isOutOfStock ? '<div class="stock-overlay">Stok Habis</div>' : ''}
                    </div>
                    <div class="product-info">
                        <h3 class="product-name">${product.product_name}</h3>
                        <p class="product-price">Rp ${Number(product.price).toLocaleString('id-ID')}</p>
                        <div class="product-store">
                            <i class="fas fa-store"></i>
                            <span>${product.store_name || 'Tanpa Toko'}</span>
                        </div>
                    </div>
                </a>
            `;

            productsGrid.appendChild(productCard);
        });
    }

    function renderPagination(pagination) {
        paginationControls.innerHTML = '';
        if (!pagination || pagination.total_pages <= 1) {
            paginationControls.classList.add('is-hidden');
            return;
        }
        paginationControls.classList.remove('is-hidden');

        const { page, total_pages: totalPages } = pagination;

        const prevButton = document.createElement('button');
        prevButton.type = 'button';
        prevButton.className = 'pagination-btn';
        prevButton.textContent = 'Sebelumnya';
        prevButton.disabled = page <= 1;
        prevButton.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage -= 1;
                writeStateToUrl();
                loadProducts();
            }
        });

        const nextButton = document.createElement('button');
        nextButton.type = 'button';
        nextButton.className = 'pagination-btn';
        nextButton.textContent = 'Berikutnya';
        nextButton.disabled = page >= totalPages;
        nextButton.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage += 1;
                writeStateToUrl();
                loadProducts();
            }
        });

        const pageIndicator = document.createElement('span');
        pageIndicator.className = 'pagination-indicator';
        pageIndicator.textContent = `Halaman ${page} dari ${totalPages}`;

        paginationControls.appendChild(prevButton);
        paginationControls.appendChild(pageIndicator);
        paginationControls.appendChild(nextButton);
    }

    function triggerSearch() {
        currentPage = 1;
        currentSearch = searchInput.value.trim();
        writeStateToUrl();
        loadProducts();
    }

    searchBtn.addEventListener('click', triggerSearch);
    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            triggerSearch();
        }
    });

    readStateFromUrl();
    writeStateToUrl();
    loadProducts();
});
