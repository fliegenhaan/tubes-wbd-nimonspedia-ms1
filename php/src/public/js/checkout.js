// Checkout Page Script
document.addEventListener('DOMContentLoaded', async function() {
    if (!AuthAPI.isAuthenticated()) {
        window.location.href = '/login';
        return;
    }

    if (!AuthAPI.isBuyer()) {
        alert('Checkout is only available for buyers');
        window.location.href = '/';
        return;
    }

    const messageContainer = document.getElementById('messageContainer');
    const summaryContainer = document.getElementById('checkoutSummary');
    const shippingAddressField = document.getElementById('shippingAddress');
    const submitButton = document.querySelector('#checkoutForm button[type="submit"]');
    const formatCurrency = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

    let buyerBalance = 0;
    let grandTotal = 0;
    let balanceSufficient = true;

    // Load user profile to prefill shipping address
    try {
        const profile = await AuthAPI.getProfile();
        if (profile && profile.data) {
            if (profile.data.user_address) {
                shippingAddressField.value = profile.data.user_address;
            }
            if (typeof profile.data.balance === 'number') {
                buyerBalance = profile.data.balance;
            }
        }
    } catch (error) {
        console.log('Could not load profile:', error);
        const cached = AuthAPI.getUser();
        if (cached && typeof cached.balance === 'number') {
            buyerBalance = cached.balance;
        }
    }

    // Load cart data
    try {
        const cartResponse = await API.cart.get();
        const cartData = Array.isArray(cartResponse.cartData) ? cartResponse.cartData : [];
        
        if (cartData.length === 0) {
            showError('Keranjang Anda kosong');
            setTimeout(() => window.location.href = '/cart', 2000);
            return;
        }

        // Tampilkan ringkasan per toko
        let summaryHTML = '';
        const storeCount = cartData.length;

        // Info jika ada multiple stores
        if (storeCount > 1) {
            summaryHTML += `
                <div class="multi-store-notice">
                    <strong>Perhatian:</strong> Anda membeli dari ${storeCount} toko berbeda. 
                    Pesanan akan otomatis dibuat terpisah untuk setiap toko.
                </div>
            `;
        }

        cartData.forEach((store, index) => {
            let storeTotal = 0;
            summaryHTML += `
                <div class="store-section">
                    <h3>Toko ${index + 1}: ${store.store_name}</h3>
            `;
            
            store.items.forEach(item => {
                const itemTotal = item.price * item.quantity;
                storeTotal += itemTotal;
                summaryHTML += `
                    <div class="summary-item">
                        <span>${item.product_name} x${item.quantity}</span>
                        <span>Rp ${itemTotal.toLocaleString('id-ID')}</span>
                    </div>
                `;
            });

            summaryHTML += `
                    <div class="store-subtotal">
                        <span>Subtotal Toko:</span>
                        <span>Rp ${storeTotal.toLocaleString('id-ID')}</span>
                    </div>
                </div>
            `;

            grandTotal += storeTotal;
        });

        const remainingBalance = buyerBalance - grandTotal;
        balanceSufficient = remainingBalance >= 0;

        summaryHTML += `
            <div class="summary-item summary-total">
                <span><strong>Total Keseluruhan:</strong></span>
                <span><strong>${formatCurrency(grandTotal)}</strong></span>
            </div>
            <div class="summary-item">
                <span>Saldo Anda:</span>
                <span>${formatCurrency(buyerBalance)}</span>
            </div>
            <div class="summary-item ${balanceSufficient ? 'summary-balance-ok' : 'summary-balance-warning'}">
                <span>Sisa Saldo Setelah Transaksi:</span>
                <span>${formatCurrency(Math.max(remainingBalance, 0))}</span>
            </div>
            ${storeCount > 1 ? `<p class="order-info">Akan dibuat ${storeCount} pesanan terpisah</p>` : ''}
        `;

        summaryContainer.innerHTML = summaryHTML;

        if (!balanceSufficient) {
            showError('Saldo Anda tidak mencukupi untuk menyelesaikan transaksi ini. Mohon isi saldo terlebih dahulu.');
            if (submitButton) {
                submitButton.disabled = true;
            }
        } else if (submitButton) {
            submitButton.disabled = false;
        }

    } catch (error) {
        showError('Gagal memuat keranjang: ' + error.message);
        return;
    }

    document.getElementById('checkoutForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const shippingAddress = shippingAddressField.value.trim();
        
        if (!shippingAddress) {
            showError('Mohon masukkan alamat pengiriman');
            return;
        }

        try {
            // Buat order - backend akan otomatis pisahkan per toko
            if (submitButton && submitButton.disabled) {
                showError('Saldo Anda belum mencukupi.');
                return;
            }

            const result = await API.orders.create(shippingAddress);
            const ordersCreated = result.data ? result.data.length : 1;
            showSuccess(`Berhasil! ${ordersCreated} pesanan telah dibuat.`);

            if (result.balance !== undefined) {
                const currentUser = AuthAPI.getUser() || {};
                AuthAPI.setUser({ ...currentUser, balance: result.balance });
                buyerBalance = result.balance;
            }

            setTimeout(() => window.location.href = '/order-history', 2000);
        } catch (error) {
            let message = 'Gagal membuat pesanan.';
            if (error && typeof error === 'object') {
                if (error.status === 409 && error.data && error.data.details) {
                    const required = error.data.details.required ?? grandTotal;
                    const currentBalance = error.data.details.balance ?? buyerBalance;
                    message = `Saldo tidak mencukupi. Dibutuhkan ${formatCurrency(required)}, saldo Anda ${formatCurrency(currentBalance)}.`;
                } else if (error.data && error.data.error) {
                    message = error.data.error;
                } else if (error.message) {
                    message = error.message;
                }
            }

            showError(message);
            if (submitButton) {
                submitButton.disabled = !balanceSufficient;
            }
        }
    });

    function showError(message) {
        messageContainer.innerHTML = 
            `<div class="error-message">${message}</div>`;
        messageContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function showSuccess(message) {
        messageContainer.innerHTML = 
            `<div class="success-message">${message}</div>`;
    }
});
