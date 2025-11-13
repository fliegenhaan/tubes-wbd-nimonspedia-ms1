// API utility functions for making authenticated requests

const API = {
    baseUrl: '/api',

    buildQuery(params = {}) {
        const entries = Object.entries(params).filter(([, value]) => value !== undefined && value !== null && value !== '');
        if (entries.length === 0) {
            return '';
        }

        const searchParams = new URLSearchParams();
        for (const [key, value] of entries) {
            searchParams.append(key, value);
        }

        const query = searchParams.toString();
        return query ? `?${query}` : '';
    },

    // Helper to get auth headers (cookies are sent automatically, no need for Authorization header)
    getHeaders(includeAuth = true, contentType = 'application/json') {
        const headers = {};
        if (contentType) headers['Content-Type'] = contentType;
        // Note: Authentication is now via HttpOnly cookies, no Authorization header needed
        return headers;
    },

    // Generic request method
    async request(endpoint, options = {}) {
        const url = `${this.baseUrl}${endpoint}`;
        const config = {
            ...options,
            credentials: 'include', // Always include cookies for authentication
            headers: {
                ...this.getHeaders(options.auth !== false),
                ...options.headers
            }
        };

        console.log('[API] Request:', {
            url,
            method: config.method || 'GET',
            headers: config.headers,
            hasBody: !!config.body
        });

        try {
            const response = await fetch(url, config);
            const data = await response.json();

            console.log('[API] Response:', {
                url,
                status: response.status,
                ok: response.ok,
                data
            });

            if (!response.ok) {
                // Handle 401 unauthorized
                if (response.status === 401 && AuthAPI) {
                    AuthAPI.clearAuth();
                    window.location.href = '/login';
                }
                const err = new Error(data.error || `HTTP error! status: ${response.status}`);
                err.status = response.status;
                err.data = data;
                throw err;
            }

            return data;
        } catch (error) {
            console.error('[API] Request failed:', error);
            throw error;
        }
    },

    // GET request
    async get(endpoint, auth = true) {
        return this.request(endpoint, {
            method: 'GET',
            auth
        });
    },

    // POST request
    async post(endpoint, data, auth = true) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data),
            auth
        });
    },

    // PUT request
    async put(endpoint, data, auth = true) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data),
            auth
        });
    },

    // DELETE request
    async delete(endpoint, auth = true) {
        return this.request(endpoint, {
            method: 'DELETE',
            auth
        });
    },

    // Store API endpoints
    stores: {
        getAll: () => API.get('/stores', false),
        getById: (id) => API.get(`/stores/${id}`, false),
        getMine: () => API.get('/stores/me'),
        create: (data) => API.post('/stores', data),
        update: (id, data) => API.put(`/stores/${id}`, data),
        delete: (id) => API.delete(`/stores/${id}`)
    },

    products: {
        getAll: (params = {}) => API.get(`/products${API.buildQuery(params)}`, false),
        getById: (id) => API.get(`/products/${id}`, false),
        getByStore: (storeId, params = {}) => API.get(`/stores/${storeId}/products${API.buildQuery(params)}`, false)
    },

    cart: {
        get: () => API.get('/cart'),
        add: (productId, quantity) => API.post('/cart', {
            product_id: Number(productId),
            quantity: Number(quantity)
        }),
        update: (itemId, quantity) => API.put(`/cart/${itemId}`, {
            quantity: Number(quantity)
        }),
        remove: (itemId) => API.delete(`/cart/${itemId}`),
        clear: () => API.delete('/cart')
    },

    orders: {
        getAll: () => API.get('/orders'),
        getById: (id) => API.get(`/orders/${id}`),
        create: (shippingAddress) => API.post('/orders', {
            shipping_address: shippingAddress
        }),
        updateStatus: (orderId, status, options = {}) => {
            const payload = { status };
            if (status === 'rejected' && options.rejectReason) {
                payload.reject_reason = options.rejectReason;
            }
            return API.put(`/orders/${orderId}/status`, payload);
        },
        requestRefund: (orderId, reason) => API.post(`/orders/${orderId}/refund`, { reason }),
        respondRefund: (orderId, decision, note) => API.put(`/orders/${orderId}/refund`, { decision, note })
    }
};

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
}
