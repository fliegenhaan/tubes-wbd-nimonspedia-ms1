// File: php/src/public/js/home.js

document.addEventListener("DOMContentLoaded", () => {
    const productContainer = document.getElementById('product-grid-container');

    async function loadProducts() {
        productContainer.innerHTML = "<p>Loading produk...</p>";
        
        try {
            const result = await API.products.getAll({ per_page: 8 });
            const products = Array.isArray(result.data) ? result.data : [];
            
            if (products.length === 0) {
                productContainer.innerHTML = "<p>Belum ada produk untuk ditampilkan.</p>";
                return;
            }

            productContainer.innerHTML = "";
            products.forEach(product => {
                const isOutOfStock = Number(product.stock) === 0;
                const productCard = document.createElement('article');
                productCard.className = `product-card ${isOutOfStock ? 'is-out-of-stock' : ''}`;
                
                const imageSrc = product.main_image_path || '/public/assets/images/gambar.jpg';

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
                productContainer.appendChild(productCard);
            });

        } catch (error) {
            productContainer.innerHTML = `<p>Gagal memuat produk: ${error.message}</p>`;
        }
    }

    loadProducts();
});