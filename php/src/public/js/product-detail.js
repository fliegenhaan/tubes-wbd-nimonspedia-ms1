document.addEventListener("DOMContentLoaded", () => {
    const container = document.getElementById('product-detail-container');
    
    const pathParts = window.location.pathname.split('/');
    const productId = pathParts[pathParts.length - 1];

    if (!productId) {
        container.innerHTML = "<p>Produk tidak valid.</p>";
        return;
    }

    async function loadProduct() {
        try {
            const response = await API.products.getById(productId);
            
            if (response && response.data) {
                renderProduct(response.data);
            } else {
                throw new Error('Produk tidak ditemukan');
            }

        } catch (error) {
            container.innerHTML = `<p>Gagal memuat produk: ${error.message}</p>`;
        }
    }

    function renderProduct(product) {
        const isGuest = !AuthAPI.isAuthenticated();
        const isBuyer = AuthAPI.isBuyer();
        const isOutOfStock = Number(product.stock) === 0;
        const imageSrc = product.main_image_path || '/public/assets/images/gambar.jpg';

        const categories = Array.isArray(product.categories) && product.categories.length > 0
            ? product.categories.map(cat => cat.category_name || 'Unknown').join(', ')
            : 'Tidak ada kategori';

        container.innerHTML = `
            <div class="product-detail-image">
                <img src="${imageSrc}" alt="${product.product_name}">
            </div>
            <div class="product-detail-info">
                <h1>${product.product_name}</h1>
                <p class="product-detail-price">Rp ${Number(product.price).toLocaleString('id-ID')}</p>
                <p class="product-detail-categories">Kategori: ${categories}</p>
                <div class="product-detail-desc">
                    <h4>Deskripsi</h4>
                    <div>${product.product_description || 'Tidak ada deskripsi'}</div>
                </div>
                
                <div class="add-to-cart-form">
                    ${isGuest ? `
                        <div class="guest-login-prompt">
                            <a href="/login" class="btn btn-primary">Login</a> untuk menambahkan ke keranjang
                        </div>
                    ` : isBuyer ? `
                        <h4>Atur jumlah</h4>
                        <div class="quantity-selector">
                            <input type="number" id="quantity-input" value="1" min="1" max="${product.stock}">
                            <span class="stock-info">Stok tersisa: ${product.stock}</span>
                        </div>
                        <button id="add-to-cart-btn" class="btn btn-primary btn-full" ${isOutOfStock ? 'disabled' : ''}>
                            ${isOutOfStock ? 'Stok Habis' : 'Tambah ke Keranjang'}
                        </button>
                    ` : `
                        <div class="seller-notice">
                            <p>Penjual tidak dapat menambahkan item ke keranjang</p>
                        </div>
                    `}
                </div>
            </div>
        `;

        if (isBuyer && !isOutOfStock) {
            document.getElementById('add-to-cart-btn').addEventListener('click', () => {
                const quantity = document.getElementById('quantity-input').value;
                handleAddToCart(product.product_id, parseInt(quantity));
            });
        }
    }

    async function handleAddToCart(productId, quantity) {
        const btn = document.getElementById('add-to-cart-btn');
        btn.disabled = true;
        btn.textContent = 'Menambahkan...';

        try {
            const result = await API.cart.add(productId, quantity);
            alert(result.message || 'Produk berhasil ditambahkan ke keranjang');
            
            // Update cart badge di navbar
            if (window.NavAuth && typeof window.NavAuth.updateCartBadge === 'function') {
                await window.NavAuth.updateCartBadge();
            }

        } catch (error) {
            alert(`Gagal: ${error.message}`);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Tambah ke Keranjang';
        }
    }

    loadProduct();
});