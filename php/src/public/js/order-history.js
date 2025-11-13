document.addEventListener("DOMContentLoaded", () => {
    if (!AuthAPI.isAuthenticated()) {
        window.location.href = '/login';
        return;
    }

    if (!AuthAPI.isBuyer()) {
        alert('Order history is only available for buyers');
        window.location.href = '/';
        return;
    }

    const listContainer = document.getElementById('order-list-container');
    const filtersContainer = document.getElementById('order-filters');

    const params = new URLSearchParams(window.location.search);
    const currentStatus = params.get('status') || 'all';

    const formatCurrency = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
    const formatDate = (value) => value
        ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
        : '-';
    const formatDateTime = (value) => value
        ? new Date(value).toLocaleString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        })
        : null;
    const escapeHtml = (str = '') => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    
    if (filtersContainer) {
        const activeFilter = filtersContainer.querySelector(`[data-status="${currentStatus}"]`);
        if (activeFilter) {
            activeFilter.classList.add('active');
        }
    }

    async function loadOrders() {
        listContainer.innerHTML = "<p>Loading riwayat pesanan...</p>";
        
        try {
            const response = await API.orders.getAll();
            let orders = Array.isArray(response.data) ? response.data : [];

            // Filter orders berdasarkan status
            if (currentStatus !== 'all') {
                orders = orders.filter(order => order.order_status === currentStatus);
            }

            if (orders.length === 0) {
                listContainer.innerHTML = "<p>Anda belum memiliki transaksi.</p>";
                return;
            }
            
            renderOrders(orders);

        } catch (error) {
            const errorMessage = error?.message || 'Terjadi kesalahan saat memuat pesanan';
            listContainer.innerHTML = `<p>Gagal memuat pesanan: ${escapeHtml(errorMessage)}</p>`;
        }
    }

    function renderOrders(orders) {
        listContainer.innerHTML = "";
        orders.forEach(order => {
            const orderCard = document.createElement('div');
            orderCard.className = 'order-card';
            
            const items = Array.isArray(order.items) ? order.items : [];
            const itemsSummary = items.length === 0
                ? '<p>Pesanan ini tidak memiliki item.</p>'
                : items.map(item => {
                    const imageSrc = item.main_image_path || '/public/assets/images/gambar.jpg';
                    const productName = escapeHtml(item.product_name || 'Produk');
                    const quantity = escapeHtml(item.quantity);
                    return `
                        <div class="order-item-summary">
                            <img src="${imageSrc}" alt="${productName}"> 
                            <div>
                                <div class="order-item-name">${productName}</div>
                                <div class="order-item-qty">${quantity} barang</div>
                            </div>
                        </div>
                    `;
                }).join('');

            const statusLabel = escapeHtml((order.order_status || 'unknown').replace('_', ' ').toUpperCase());
            const rejectReasonHtml = order.order_status === 'rejected' && order.reject_reason
                ? `
                    <div class="order-reject-reason">
                        <strong>Alasan Penolakan:</strong> ${escapeHtml(order.reject_reason)}
                    </div>
                `
                : '';

            const refundInfoHtml = buildRefundSection(order);
            const actionableStatuses = ['waiting_approval', 'approved', 'refund_rejected'];
            const actionButtons = [];

            if (order.order_status === 'on_delivery') {
                actionButtons.push(`
                    <button class="btn btn-primary confirm-reception-btn" data-order-id="${order.order_id}">
                        Konfirmasi Pesanan Diterima
                    </button>
                `);
            }

            if (actionableStatuses.includes(order.order_status)) {
                actionButtons.push(`
                    <button class="btn btn-outline refund-request-btn" data-order-id="${order.order_id}">
                        Ajukan Refund
                    </button>
                `);
            }

            const actionsHtml = actionButtons.length ? `<div class="order-actions">${actionButtons.join('')}</div>` : '';

            orderCard.innerHTML = `
                <div class="order-card-header">
                    <div>
                        <strong>Order #${order.order_id}</strong><br>
                        <span class="order-date">${formatDate(order.created_at)}</span>
                    </div>
                    <span class="order-status ${order.order_status || ''}">
                        ${statusLabel}
                    </span>
                </div>
                <div class="order-card-body">
                    ${itemsSummary}
                    ${rejectReasonHtml}
                    ${refundInfoHtml}
                </div>
                <div class="order-card-footer">
                    <div class="order-total-info">
                        <span class="order-total-label">Total Belanja:</span>
                        <div class="order-total-price">${formatCurrency(order.total_price)}</div>
                    </div>
                    ${actionsHtml}
                </div>
            `;
            listContainer.appendChild(orderCard);
        });
    }

    listContainer.addEventListener('click', (e) => {
        const target = e.target;
        if (target.classList.contains('confirm-reception-btn')) {
            const orderId = target.dataset.orderId;
            handleConfirmReception(orderId, target);
            return;
        }

        if (target.classList.contains('refund-request-btn')) {
            const orderId = target.dataset.orderId;
            handleRefundRequest(orderId, target);
        }
    });

    async function handleConfirmReception(orderId, button) {
        if (!confirm('Anda yakin sudah menerima pesanan ini?')) return;
        
        button.disabled = true;
        button.textContent = 'Mengkonfirmasi...';
        
        try {
            await API.orders.updateStatus(orderId, 'received');
            alert('Pesanan berhasil dikonfirmasi!');
            loadOrders();
        } catch (error) {
            console.error('Failed to confirm reception:', error);
            let errorMsg = 'Gagal mengkonfirmasi pesanan';
            
            if (error.data && error.data.error) {
                errorMsg = error.data.error;
            } else if (error.message) {
                errorMsg = error.message;
            }
            
            alert(errorMsg);
            button.disabled = false;
            button.textContent = 'Konfirmasi Pesanan Diterima';
        }
    }

    async function handleRefundRequest(orderId, button) {
        if (!orderId) return;

        const reason = prompt('Tuliskan alasan pengajuan refund (opsional):');
        if (reason === null) {
            return;
        }

        const originalText = button.textContent;
        button.disabled = true;
        button.textContent = 'Mengajukan...';

        try {
            const result = await API.orders.requestRefund(orderId, reason);
            if (result && typeof result.balance === 'number') {
                const currentUser = AuthAPI.getUser() || {};
                AuthAPI.setUser({ ...currentUser, balance: result.balance });
                if (window.NavAuth && typeof window.NavAuth.updateNavigation === 'function') {
                    window.NavAuth.updateNavigation();
                }
            }

            const message = result?.message || 'Pengajuan refund telah dikirim.';
            alert(message);
            loadOrders();
        } catch (error) {
            console.error('Failed to request refund:', error);
            let errorMsg = 'Gagal mengajukan refund.';
            if (error.data && error.data.error) {
                errorMsg = error.data.error;
            } else if (error.message) {
                errorMsg = error.message;
            }
            alert(errorMsg);
            button.disabled = false;
            button.textContent = originalText;
        }
    }

    function buildRefundSection(order) {
        const status = order.order_status;
        if (!status) {
            return '';
        }

        const reason = order.refund_reason ? escapeHtml(order.refund_reason) : null;
        const response = order.refund_response ? escapeHtml(order.refund_response) : null;
        const requestedAt = formatDateTime(order.refund_requested_at);
        const decisionAt = formatDateTime(order.refund_decision_at);
        const releasedAt = formatDateTime(order.balance_released_at);

        if (status === 'refund_requested') {
            return `
                <div class="order-refund-pending">
                    <strong>Refund diajukan</strong>${requestedAt ? ` pada ${requestedAt}` : ''}.
                    ${reason ? `<br><span>Alasan Anda: ${reason}</span>` : ''}
                    <br><span>Menunggu persetujuan seller.</span>
                </div>
            `;
        }

        if (status === 'refunded') {
            return `
                <div class="order-refund-complete">
                    <strong>Refund disetujui</strong>${decisionAt ? ` pada ${decisionAt}` : ''}.
                    ${reason ? `<br><span>Alasan Anda: ${reason}</span>` : ''}
                    ${response ? `<br><span>Catatan seller: ${response}</span>` : ''}
                    ${releasedAt ? `<br><span>Dana dikembalikan: ${releasedAt}</span>` : ''}
                </div>
            `;
        }

        if (status === 'refund_rejected') {
            return `
                <div class="order-refund-info">
                    <strong>Refund ditolak</strong>${decisionAt ? ` pada ${decisionAt}` : ''}.
                    ${reason ? `<br><span>Alasan Anda: ${reason}</span>` : ''}
                    ${response ? `<br><span>Catatan seller: ${response}</span>` : ''}
                </div>
            `;
        }

        return '';
    }

    loadOrders();
});