document.addEventListener('DOMContentLoaded', () => {

    // === KONFIGURASI ===
    let STORE_ID = Number((typeof AuthAPI !== 'undefined' && AuthAPI.getStoreId) ? AuthAPI.getStoreId() : 0) || 0;
    const API_BASE_URL = '/api';

    // === STATE GLOBAL ===
    let allOrders = [];
    let currentFilterStatus = 'all';
    let currentSearchTerm = '';
    let currentPage = 1;
    const ITEMS_PER_PAGE = 5;
    let currentOrderId = null;
    let debounceTimer;
    let currentRefundAction = null;

    // === ELEMEN DOM ===
    const listContainer = document.querySelector('.order-management__list') || document.querySelector('.order-list-container');
    const tableBody = document.getElementById('order-table-body');
    const searchInput = document.getElementById('search-order');
    const tabsContainer = document.getElementById('order-tabs');
    const loadingState = document.getElementById('loading-state');
    const emptyState = document.getElementById('empty-state');
    const paginationControls = document.getElementById('pagination-controls');
    const prevPageBtn = document.getElementById('prev-page');
    const nextPageBtn = document.getElementById('next-page');
    const pageInfo = document.getElementById('page-info');
    
    // Modals
    const detailModal = document.getElementById('detail-modal');
    const rejectModal = document.getElementById('reject-modal');
    const deliveryModal = document.getElementById('delivery-modal');
    const refundForm = document.getElementById('refund-form');
    const refundNoteInput = document.getElementById('refund-note');
    const refundError = document.getElementById('refund-error');
    const refundModalTitle = document.getElementById('refund-modal-title');
    const refundModalDescription = document.getElementById('refund-modal-description');
    const confirmRefundBtn = document.getElementById('confirm-refund-btn');
    const confirmRefundBtnText = confirmRefundBtn ? confirmRefundBtn.querySelector('span') : null;
    const refundNoteLabel = document.querySelector('label[for="refund-note"]');
    
    // Modal Specific
    const rejectReasonInput = document.getElementById('reject-reason');
    const rejectError = document.getElementById('reject-error');
    const confirmRejectBtn = document.getElementById('confirm-reject-btn');
    const confirmDeliveryBtn = document.getElementById('confirm-delivery-btn');
    const detailModalTitle = document.getElementById('detail-modal-title');
    const detailBuyerName = document.getElementById('detail-buyer-name');
    const detailBuyerAddress = document.getElementById('detail-buyer-address');
    const detailProductList = document.getElementById('detail-product-list');
    const detailStatusHistory = document.getElementById('detail-status-history');

    const toast = document.getElementById('toast-notification');
    let toastTimer;

    // === FUNGSI UTAMA ===

    /**
     * [PAKAI API]
     * Mengambil data order dari server.
     */
    async function fetchOrders() {
        showLoading(true);
        try {
            // API ini (OrderController@index) sudah otomatis memfilter by seller dan me-return 'buyer_name'
            const result = await API.orders.getAll();
            
            // Simpan data master (sesuai data dari controller)
            allOrders = result.data.map(order => ({
                id: order.order_id,
                date: new Date(order.created_at).toLocaleDateString('id-ID'),
                buyerName: order.buyer_name,
                // Cek jika model menyertakan 'items_summary'
                products: (order.items_summary || []).map(item => ({
                    name: item.product_name,
                    qty: item.quantity
                })),
                total: parseInt(order.total_price, 10),
                status: order.order_status,
                address: order.shipping_address,
                // Siapkan status history (untuk modal)
                statusHistory: [
                    { status: 'waiting_approval', date: order.created_at, info: '' },
                    order.confirmed_at ? { status: 'approved', date: order.confirmed_at, info: '' } : null,
                    order.delivery_time ? { status: 'on_delivery', date: order.delivery_time, info: '' } : null,
                    order.received_at ? { status: 'received', date: order.received_at, info: '' } : null,
                    order.reject_reason ? { status: 'rejected', date: order.updated_at, info: `(Alasan: ${order.reject_reason})` } : null,
                    order.refund_requested_at ? { status: 'refund_requested', date: order.refund_requested_at, info: order.refund_reason ? `(Alasan buyer: ${order.refund_reason})` : '' } : null,
                    order.refund_decision_at && order.order_status === 'refunded'
                        ? {
                            status: 'refunded',
                            date: order.refund_decision_at,
                            info: [
                                order.refund_response ? `Catatan seller: ${order.refund_response}` : null,
                                order.balance_released_at ? `Dana dikembalikan: ${new Date(order.balance_released_at).toLocaleString('id-ID')}` : null
                            ].filter(Boolean).join(' | ')
                        }
                        : null,
                    order.refund_decision_at && order.order_status === 'refund_rejected'
                        ? { status: 'refund_rejected', date: order.refund_decision_at, info: order.refund_response ? `(Catatan seller: ${order.refund_response})` : '' }
                        : null,
                ].filter(Boolean) // Hapus entri null
            }));

            currentPage = 1;
            renderMainView();

        } catch (error) {
            console.error("Gagal mengambil order:", error);
            showEmptyState(true);
        } finally {
            showLoading(false);
        }
    }
    
    /**
     * Fungsi sentral untuk me-render ulang tampilan.
     */
    function renderMainView() {
        let ordersToDisplay = [...allOrders];

        // 1. Filter by Status
        if (currentFilterStatus !== 'all') {
            ordersToDisplay = ordersToDisplay.filter(o => o.status === currentFilterStatus);
        }

        // 2. Filter by Search
        const searchTerm = currentSearchTerm.toLowerCase();
        if (searchTerm) {
            ordersToDisplay = ordersToDisplay.filter(o => 
                o.id.toString().includes(searchTerm) ||
                (o.buyerName && o.buyerName.toLowerCase().includes(searchTerm))
            );
        }
        
        // 3. Cek Empty State
        if (ordersToDisplay.length === 0) {
            showEmptyState(true);
            showPagination(false);
            tableBody.innerHTML = '';
            return;
        }

        showEmptyState(false);
        showPagination(true);

        // 4. Pagination
        const totalPages = Math.ceil(ordersToDisplay.length / ITEMS_PER_PAGE);
        const startIndex = (currentPage - 1) * ITEMS_PER_PAGE;
        const paginatedOrders = ordersToDisplay.slice(startIndex, startIndex + ITEMS_PER_PAGE);

        // 5. Render
        renderTable(paginatedOrders);
        renderPaginationControls(totalPages);
    }

    /**
     * Merender baris tabel order.
     */
    function renderTable(orders) {
        tableBody.innerHTML = '';
        orders.forEach(order => {
            const row = document.createElement('tr');
            
            // Ringkasan produk
            let productsSummary = order.products.map(p => `${p.name} (x${p.qty})`).join('<br>');
            if (productsSummary.length === 0) {
                // Jika model 'Orders' tidak menyertakan 'items_summary'
                productsSummary = '(Lihat detail)';
            }
            
            row.innerHTML = `
                <td data-label="Order ID">#${order.id}</td>
                <td data-label="Tanggal">${order.date}</td>
                <td data-label="Buyer">${order.buyerName}</td>
                <td data-label="Produk" class="order-products-summary">${productsSummary}</td>
                <td data-label="Total Harga">Rp ${order.total.toLocaleString('id-ID')}</td>
                <td data-label="Status">${renderStatusBadge(order.status)}</td>
                <td data-label="Aksi" class="order-actions">
                    ${renderActionButtons(order)}
                </td>
            `;
            tableBody.appendChild(row);
        });
    }

    // (renderStatusBadge dan renderActionButtons tetap sama)
    function renderStatusBadge(status) {
        const statusLabels = {
            waiting_approval: 'Menunggu persetujuan',
            approved: 'Disetujui',
            on_delivery: 'Dalam pengiriman',
            received: 'Diterima',
            rejected: 'Ditolak',
            refund_requested: 'Menunggu refund',
            refunded: 'Refund disetujui',
            refund_rejected: 'Refund ditolak'
        };
        const statusText = statusLabels[status] || status.replace('_', ' ');
        return `<span class="status-badge status-${status}">${statusText}</span>`;
    }
    function renderActionButtons(order) {
        let buttons = `<button class="btn btn-detail" data-id="${order.id}">Lihat Detail</button>`;
        if (order.status === 'waiting_approval') {
            buttons += `<button class="btn btn-approve" data-id="${order.id}">Approve</button>`;
            buttons += `<button class="btn btn-reject" data-id="${order.id}">Reject</button>`;
        }
        if (order.status === 'approved') {
            buttons += `<button class="btn btn-send" data-id="${order.id}">Kirim Barang</button>`;
        }
        if (order.status === 'refund_requested') {
            buttons += `<button class="btn btn-primary btn-refund-approve" data-id="${order.id}">Setujui Refund</button>`;
            buttons += `<button class="btn btn-danger btn-refund-reject" data-id="${order.id}">Tolak Refund</button>`;
        }
        return buttons;
    }
    
    // (renderPaginationControls tetap sama)
    function renderPaginationControls(totalPages) {
        pageInfo.textContent = `Halaman ${currentPage} dari ${totalPages}`;
        prevPageBtn.disabled = (currentPage === 1);
        nextPageBtn.disabled = (currentPage === totalPages || totalPages === 0);
    }
    
    // === FUNGSI AKSI ===
    
    /**
     * [PAKAI API]
     * Menampilkan detail order.
     */
    async function handleShowDetail(id) {
        showModal('detail-modal');
        detailModalTitle.textContent = `Detail Order #${id}`;
        detailBuyerName.textContent = 'Memuat...';
        detailBuyerAddress.textContent = 'Memuat...';
        detailProductList.innerHTML = '<li>Memuat...</li>';
        detailStatusHistory.innerHTML = '<li>Memuat...</li>';

        try {
            // API ini (OrderController@show) sudah me-return 'buyer_name' dan 'items' dengan 'product_name'
            const result = await API.orders.getById(id);
            const order = result.data;

            detailBuyerName.textContent = order.buyer_name; // Dari Controller
            detailBuyerAddress.textContent = order.shipping_address;
            
            detailProductList.innerHTML = order.items // Dari Controller
                .map(p => `<li>
                            <span>${p.product_name} (x${p.quantity})</span>
                            <span>Rp ${parseInt(p.subtotal).toLocaleString('id-ID')}</span>
                         </li>`)
                .join('');
            
            // Buat riwayat status
            const history = [
                { status: 'waiting_approval', date: order.created_at, info: '' },
                order.confirmed_at ? { status: 'approved', date: order.confirmed_at, info: '' } : null,
                order.delivery_time ? { status: 'on_delivery', date: order.delivery_time, info: '' } : null,
                order.received_at ? { status: 'received', date: order.received_at, info: '' } : null,
                order.reject_reason ? { status: 'rejected', date: order.updated_at, info: `(Alasan: ${order.reject_reason})` } : null,
                order.refund_requested_at ? { status: 'refund_requested', date: order.refund_requested_at, info: order.refund_reason ? `(Alasan buyer: ${order.refund_reason})` : '' } : null,
                order.refund_decision_at && order.order_status === 'refunded'
                    ? {
                        status: 'refunded',
                        date: order.refund_decision_at,
                        info: [
                            order.refund_response ? `Catatan seller: ${order.refund_response}` : null,
                            order.balance_released_at ? `Dana dikembalikan: ${new Date(order.balance_released_at).toLocaleString('id-ID')}` : null
                        ].filter(Boolean).join(' | ')
                    }
                    : null,
                order.refund_decision_at && order.order_status === 'refund_rejected'
                    ? { status: 'refund_rejected', date: order.refund_decision_at, info: order.refund_response ? `(Catatan seller: ${order.refund_response})` : '' }
                    : null,
            ].filter(Boolean).sort((a, b) => new Date(a.date) - new Date(b.date));
            
            detailStatusHistory.innerHTML = history
                .map(h => `<li>
                            <strong>${h.status.replace('_', ' ')}:</strong> 
                            ${new Date(h.date).toLocaleString('id-ID')} ${h.info}
                         </li>`)
                .join('');

       } catch (error) {
           detailProductList.innerHTML = `<li>Gagal memuat: ${error.message}</li>`;
        }
    }

    /**
     * [PAKAI API]
     * Fungsi helper untuk memanggil API update status.
     */
    async function handleUpdateStatus(id, status, payload = {}) {
        showToast('Memproses order...', 'info');
        
        try {
            const result = await API.orders.updateStatus(id, status, { rejectReason: payload.reject_reason });
            
            // Update state lokal
            const orderIndex = allOrders.findIndex(o => o.id === id);
            if (orderIndex > -1) {
                // Perbarui data order di 'allOrders' dengan data baru dari server
                const updatedOrderData = result.data;
                allOrders[orderIndex].status = updatedOrderData.order_status;
                allOrders[orderIndex].statusHistory = [
                    { status: 'waiting_approval', date: updatedOrderData.created_at, info: '' },
                    updatedOrderData.confirmed_at ? { status: 'approved', date: updatedOrderData.confirmed_at, info: '' } : null,
                    updatedOrderData.delivery_time ? { status: 'on_delivery', date: updatedOrderData.delivery_time, info: '' } : null,
                    updatedOrderData.received_at ? { status: 'received', date: updatedOrderData.received_at, info: '' } : null,
                    updatedOrderData.reject_reason ? { status: 'rejected', date: updatedOrderData.updated_at, info: `(Alasan: ${updatedOrderData.reject_reason})` } : null,
                ].filter(Boolean);
            }
            
            renderMainView(); // Re-render tampilan
            showToast('Order berhasil diupdate', 'success');
            return true; // Sukses

        } catch (error) {
            showToast(`Gagal update: ${error.message}`, 'error');
            return false; // Gagal
        }
    }

    function openRefundModal(id, decision) {
        currentRefundAction = { id, decision };

        if (refundForm) {
            refundForm.reset();
        }

        if (refundError) {
            refundError.textContent = '';
            refundError.classList.remove('visible');
        }

        if (refundNoteInput) {
            refundNoteInput.classList.remove('invalid');
        }

        if (refundModalTitle) {
            refundModalTitle.textContent = decision === 'approve' ? 'Setujui Refund' : 'Tolak Refund';
        }

        if (refundModalDescription) {
            refundModalDescription.textContent = decision === 'approve'
                ? 'Saldo buyer akan dikembalikan otomatis setelah Anda menyetujui refund.'
                : 'Tolak refund apabila alasan tidak valid. Sertakan catatan yang akan dibaca buyer.';
        }

        if (refundNoteLabel) {
            refundNoteLabel.textContent = decision === 'approve'
                ? 'Catatan untuk Buyer (Opsional)'
                : 'Catatan untuk Buyer (Wajib)';
        }

        if (refundNoteInput) {
            refundNoteInput.placeholder = decision === 'approve'
                ? 'Opsional: tulis catatan untuk buyer...'
                : 'Wajib diisi: tulis alasan penolakan untuk buyer...';
        }

        if (confirmRefundBtn) {
            confirmRefundBtn.classList.remove('btn-primary', 'btn-danger');
            confirmRefundBtn.classList.add(decision === 'approve' ? 'btn-primary' : 'btn-danger');
        }

        if (confirmRefundBtnText) {
            confirmRefundBtnText.textContent = decision === 'approve' ? 'Setujui Refund' : 'Tolak Refund';
        }

        showModal('refund-modal');

        if (decision === 'reject' && refundNoteInput) {
            refundNoteInput.focus();
        }
    }

    async function handleConfirmRefundAction() {
        if (!currentRefundAction) {
            return;
        }

        const noteValue = refundNoteInput ? refundNoteInput.value.trim() : '';

        if (currentRefundAction.decision === 'reject' && noteValue === '') {
            if (refundError) {
                refundError.textContent = 'Catatan wajib diisi saat menolak refund.';
                refundError.classList.add('visible');
            }
            if (refundNoteInput) {
                refundNoteInput.classList.add('invalid');
                refundNoteInput.focus();
            }
            return;
        }

        if (refundError) {
            refundError.textContent = '';
            refundError.classList.remove('visible');
        }
        if (refundNoteInput) {
            refundNoteInput.classList.remove('invalid');
        }

        setModalLoading('refund-modal', true);

        try {
            const response = await API.orders.respondRefund(
                currentRefundAction.id,
                currentRefundAction.decision,
                noteValue === '' ? null : noteValue
            );

            const successMessage = response?.message || (currentRefundAction.decision === 'approve'
                ? 'Refund berhasil disetujui.'
                : 'Refund berhasil ditolak.');
            showToast(successMessage, 'success');
            hideModal('refund-modal');
            currentRefundAction = null;
            await fetchOrders();
        } catch (error) {
            console.error('Gagal memproses refund:', error);
            let errorMsg = 'Gagal memproses refund.';
            if (error?.data?.error) {
                errorMsg = error.data.error;
            } else if (error?.message) {
                errorMsg = error.message;
            }
            showToast(errorMsg, 'error');
        } finally {
            setModalLoading('refund-modal', false);
        }
    }
    
    /**
     * [PAKAI API]
     * Menolak order (dari modal).
     */
    async function handleConfirmReject() {
        const reason = rejectReasonInput.value.trim();
        if (reason === '') {
            rejectError.textContent = 'Alasan penolakan wajib diisi.';
            rejectError.classList.add('visible');
            return;
        }
        clearError(rejectReasonInput, rejectError);
        setModalLoading('reject-modal', true);
        
        const success = await handleUpdateStatus(currentOrderId, 'rejected', { 
            reject_reason: reason 
        });
        
        if (success) {
            hideModal('reject-modal');
        }
        setModalLoading('reject-modal', false);
    }
    
    /**
     * [PAKAI API]
     * Mengirim order (dari modal).
     */
    async function handleConfirmDelivery() {
        // Hapus validasi input
        setModalLoading('delivery-modal', true);

        // Panggil API tanpa payload tambahan
        const success = await handleUpdateStatus(currentOrderId, 'on_delivery');

        if (success) {
            hideModal('delivery-modal');
        }
        setModalLoading('delivery-modal', false);
    }

    // === FUNGSI HELPERS ===
    
    function showLoading(isLoading) {
        if (listContainer) {
            listContainer.classList.toggle('loading', isLoading);
            if (isLoading) {
                listContainer.classList.remove('empty');
            }
        }
        loadingState.style.display = isLoading ? 'block' : 'none';
        emptyState.style.display = 'none';
        tableBody.style.display = isLoading ? 'none' : '';
        paginationControls.style.display = isLoading ? 'none' : 'flex';
    }
    function showEmptyState(isEmpty) {
        if (loadingState.style.display === 'block') return;
        if (listContainer) {
            listContainer.classList.toggle('empty', isEmpty);
        }
        emptyState.style.display = isEmpty ? 'block' : 'none';
        tableBody.style.display = isEmpty ? 'none' : '';
        paginationControls.style.display = isEmpty ? 'none' : 'flex';
    }
    function showPagination(isVisible) {
        if (loadingState.style.display === 'block') {
            paginationControls.style.display = 'none';
            return;
        }
        paginationControls.style.display = isVisible ? 'flex' : 'none';
    }
    function showModal(modalId) {
        document.getElementById(modalId).classList.add('visible');
    }
    function hideModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('visible');
        const form = modal.querySelector('form');
        if (form) form.reset();
        modal.querySelectorAll('.error-message').forEach(err => {
            err.classList.remove('visible');
            err.textContent = '';
        });
    }
    function setModalLoading(modalId, isLoading) {
        const modal = document.getElementById(modalId);
        const confirmBtn = modal.querySelector('.btn-primary, .btn-danger');
        if (!confirmBtn) return;
        const span = confirmBtn.querySelector('span');
        const spinner = confirmBtn.querySelector('.spinner-small');
        confirmBtn.disabled = isLoading;
        modal.querySelectorAll('[data-modal-close], .btn-secondary').forEach(btn => {
            btn.disabled = isLoading;
        });
        span.style.display = isLoading ? 'none' : 'inline';
        spinner.style.display = isLoading ? 'inline-block' : 'none';
    }
    function clearError(inputEl, errorEl) {
        inputEl.classList.remove('invalid');
        errorEl.classList.remove('visible');
        errorEl.textContent = '';
    }
    function showToast(message, type = 'success') {
        clearTimeout(toastTimer);
        toast.textContent = message;
        toast.className = 'toast order-management__toast';
        toast.classList.add(type, 'show');
        toastTimer = setTimeout(() => { toast.classList.remove('show'); }, 3000);
    }
    const debounce = (func, delay) => {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), delay);
        };
    };

    
    // === EVENT LISTENERS ===
    
    tabsContainer.addEventListener('click', (e) => {
        if (e.target.tagName === 'BUTTON') {
            tabsContainer.querySelector('.active').classList.remove('active');
            e.target.classList.add('active');
            currentFilterStatus = e.target.dataset.status;
            currentPage = 1;
            renderMainView();
        }
    });
    
    searchInput.addEventListener('input', debounce((e) => {
        currentSearchTerm = e.target.value;
        currentPage = 1;
        renderMainView();
    }, 300));

    prevPageBtn.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            renderMainView();
        }
    });
    nextPageBtn.addEventListener('click', () => {
        let ordersToDisplay = allOrders.filter(o => (currentFilterStatus === 'all' || o.status === currentFilterStatus));
        if (currentSearchTerm) {
            const searchTerm = currentSearchTerm.toLowerCase();
            ordersToDisplay = ordersToDisplay.filter(o => o.id.toString().includes(searchTerm) || (o.buyerName && o.buyerName.toLowerCase().includes(searchTerm)));
        }
        const totalPages = Math.ceil(ordersToDisplay.length / ITEMS_PER_PAGE);
        
        if (currentPage < totalPages) {
            currentPage++;
            renderMainView();
        }
    });
    
    tableBody.addEventListener('click', (e) => {
        const target = e.target.closest('button');
        if (!target) return;
        
        const id = parseInt(target.dataset.id, 10);
        currentOrderId = id; 

        if (target.classList.contains('btn-detail')) {
            handleShowDetail(id);
        } else if (target.classList.contains('btn-approve')) {
            handleUpdateStatus(id, 'approved');
        } else if (target.classList.contains('btn-reject')) {
            showModal('reject-modal');
        } else if (target.classList.contains('btn-send')) {
            showModal('delivery-modal');
        } else if (target.classList.contains('btn-refund-approve')) {
            openRefundModal(id, 'approve');
        } else if (target.classList.contains('btn-refund-reject')) {
            openRefundModal(id, 'reject');
        }
    });

    confirmRejectBtn.addEventListener('click', handleConfirmReject);
    confirmDeliveryBtn.addEventListener('click', handleConfirmDelivery);
    if (confirmRefundBtn) {
        confirmRefundBtn.addEventListener('click', handleConfirmRefundAction);
    }

    document.querySelectorAll('[data-modal-close]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modalId = btn.dataset.modalClose;
            hideModal(modalId);
            if (modalId === 'refund-modal') {
                currentRefundAction = null;
            }
        });
    });
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                hideModal(overlay.id);
                if (overlay.id === 'refund-modal') {
                    currentRefundAction = null;
                }
            }
        });
    });

    if (refundNoteInput && refundError) {
        refundNoteInput.addEventListener('input', () => clearError(refundNoteInput, refundError));
    }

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

    // Inisialisasi
    (async () => {
        await ensureStoreContext();
        if (STORE_ID > 0) {
            fetchOrders();
        }
    })();
});