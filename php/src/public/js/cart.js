document.addEventListener("DOMContentLoaded", () => {
    if (!AuthAPI.isAuthenticated()) {
        window.location.href = '/login';
        return;
    }

    if (!AuthAPI.isBuyer()) {
        alert('Keranjang hanya tersedia untuk pembeli');
        window.location.href = '/';
        return;
    }

    const itemsContainer = document.getElementById('cart-items-container');
    const summaryContainer = document.getElementById('cart-summary-container');
    const checkoutBtn = document.getElementById('checkout-button');
    
    async function loadCart() {
        itemsContainer.innerHTML = "<p>Loading keranjang...</p>";

        try {
            const result = await API.cart.get();
            
            renderCartItems(result.cartData || []);
            renderSummary(result.grandTotal || 0, (result.cartData || []).length > 0);

        } catch (error) {
            itemsContainer.innerHTML = `<p>Gagal memuat keranjang: ${error.message}</p>`;
        }
    }

    function renderCartItems(cartData) {
        if (cartData.length === 0) {
            itemsContainer.innerHTML = `
                <div class="cart-store-group">
                    <div class="cart-store-header">Keranjang Anda Kosong</div>
                    <div style="padding: 16px;">
                        <a href="/shop" class="btn btn-primary">Mulai Belanja</a>
                    </div>
                </div>`;
            return;
        }

        itemsContainer.innerHTML = "";
        cartData.forEach(store => {
            const storeGroup = document.createElement('div');
            storeGroup.className = 'cart-store-group';
            
            let itemsHTML = `<div class="cart-store-header">${store.store_name}</div>`;
            
            store.items.forEach(item => {
                const imageSrc = item.main_image_path || '/public/assets/images/gambar.jpg';
                itemsHTML += `
                    <div class="cart-item">
                        <div class="cart-item-img">
                            <img src="${imageSrc}" alt="${item.product_name}">
                        </div>
                        <div class="cart-item-details">
                            <div class="cart-item-name">${item.product_name}</div>
                            <div class="cart-item-price">Rp ${Number(item.price).toLocaleString('id-ID')}</div>
                            <div class="cart-item-actions">
                                <input class="quantity-input" type="number" 
                                       value="${item.quantity}" min="1" max="${item.stock}"
                                       data-item-id="${item.cart_item_id}">
                                <button class="delete-item-btn" data-item-id="${item.cart_item_id}">Hapus</button>
                            </div>
                        </div>
                    </div>
                `;
            });
            storeGroup.innerHTML = itemsHTML;
            itemsContainer.appendChild(storeGroup);
        });
    }

    function renderSummary(grandTotal, hasItems) {
        document.getElementById('summary-grand-total').textContent = `Rp ${Number(grandTotal).toLocaleString('id-ID')}`;
        
        checkoutBtn.disabled = !hasItems;
    }

    itemsContainer.addEventListener('click', (e) => {
        if (e.target.classList.contains('delete-item-btn')) {
            const itemId = e.target.dataset.itemId;
            handleDeleteItem(itemId);
        }
    });

    itemsContainer.addEventListener('change', (e) => {
        if (e.target.classList.contains('quantity-input')) {
            const itemId = e.target.dataset.itemId;
            const quantity = e.target.value;
            handleUpdateQuantity(itemId, quantity);
        }
    });
    
    async function handleDeleteItem(itemId) {
        if (!confirm('Hapus item ini dari keranjang?')) return;
        try {
            await API.cart.remove(itemId);
            loadCart();
            
            // Update cart badge di navbar
            if (window.NavAuth && typeof window.NavAuth.updateCartBadge === 'function') {
                await window.NavAuth.updateCartBadge();
            }
        } catch (error) {
            alert(`Gagal menghapus: ${error.message}`);
        }
    }

    async function handleUpdateQuantity(itemId, quantity) {
        try {
            await API.cart.update(itemId, parseInt(quantity));
            loadCart();
            
            // Update cart badge di navbar
            if (window.NavAuth && typeof window.NavAuth.updateCartBadge === 'function') {
                await window.NavAuth.updateCartBadge();
            }
        } catch (error) {
            alert(`Gagal update: ${error.message}`);
            loadCart();
        }
    }

    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', () => {
            window.location.href = '/checkout';
        });
    }

    loadCart();
});