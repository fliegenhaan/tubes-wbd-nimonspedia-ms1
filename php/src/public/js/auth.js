// Authentication API wrapper
const AuthAPI = {
    baseUrl: '/api',

    // Register new user
    async register(userData) {
        const response = await fetch(`${this.baseUrl}/auth/register`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            credentials: 'include', // Send cookies with request
            body: JSON.stringify(userData)
        });

        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.error || 'Registration failed');
        }

        // Store user data (token is in HttpOnly cookie)
        if (data.user) {
            this.setUser(data.user);
        }

        return data;
    },

    // Login user
    async login(identifier, password) {
        const payload = { identifier, password };

        // Include email fallback for backward compatibility with older APIs
        if (identifier && identifier.includes('@')) {
            payload.email = identifier;
        }

        const response = await fetch(`${this.baseUrl}/auth/login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            credentials: 'include', // Send cookies with request
            body: JSON.stringify(payload)
        });

        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.error || 'Login failed');
        }

        // Store user data (token is in HttpOnly cookie)
        if (data.user) {
            this.setUser(data.user);
        }

        return data;
    },

    // Logout user
    async logout() {
        try {
            await fetch(`${this.baseUrl}/auth/logout`, {
                method: 'POST',
                credentials: 'include' // Send cookies with request
            });
        } finally {
            this.clearAuth();
        }
    },

    // Get current user profile
    async getProfile() {
        const response = await fetch(`${this.baseUrl}/auth/me`, {
            method: 'GET',
            credentials: 'include' // Send cookies with request
        });

        const data = await response.json();
        
        if (!response.ok) {
            if (response.status === 401) {
                this.clearAuth();
            }
            throw new Error(data.error || 'Failed to get profile');
        }

        if (data && data.data) {
            const currentUser = this.getUser() || {};
            const normalized = {
                user_id: data.data.user_id,
                email: data.data.email,
                username: data.data.username,
                name: data.data.name,
                role: data.data.role || currentUser.role,
                user_role: data.data.role || currentUser.user_role,
                balance: data.data.balance,
                user_address: data.data.user_address
            };
            this.setUser({ ...currentUser, ...normalized });
        }

        return data;
    },

    // Update user profile
    async updateProfile(updates) {
        const response = await fetch(`${this.baseUrl}/auth/profile`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            credentials: 'include', // Send cookies with request
            body: JSON.stringify(updates)
        });

        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.error || 'Failed to update profile');
        }

        this.setUser(data.user);
        return data;
    },

    // Change user password
    async changePassword(currentPassword, newPassword, confirmPassword) {
        const response = await fetch(`${this.baseUrl}/auth/password`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            credentials: 'include', // Send cookies with request
            body: JSON.stringify({ 
                currentPassword, 
                newPassword, 
                confirmPassword 
            })
        });

        const data = await response.json();
        
        if (!response.ok) {
            // Return more detailed error if available
            if (data.details) {
                const errors = Object.values(data.details).join(', ');
                throw new Error(errors);
            }
            throw new Error(data.error || 'Failed to change password');
        }

        return data;
    },

    // User data management (token is in HttpOnly cookie, not accessible via JS)
    setUser(user) {
        localStorage.setItem('user_data', JSON.stringify(user));
    },

    getUser() {
        const userData = localStorage.getItem('user_data');
        return userData ? JSON.parse(userData) : null;
    },

    removeUser() {
        localStorage.removeItem('user_data');
    },

    // Clear all auth data
    clearAuth() {
        this.removeUser();
        this.clearStoreContext();
    },

    // Check if user is authenticated
    isAuthenticated() {
        // Check if user data exists (token is in HttpOnly cookie)
        return !!this.getUser();
    },

    // Get user role
    getUserRole() {
        const user = this.getUser();
        return user ? user.role : null;
    },

    // Check if user is seller
    isSeller() {
        return this.getUserRole() === 'SELLER';
    },

    // Check if user is buyer
    isBuyer() {
        return this.getUserRole() === 'BUYER';
    },

    // Store context helpers
    setStoreContext(storeData) {
        if (!storeData || !storeData.store_id) {
            return;
        }

        const storeId = storeData.store_id;
        localStorage.setItem('store_id', String(storeId));
        this.writeStoreCookie(storeId);
    },

    getStoreId() {
        const localStoreId = localStorage.getItem('store_id');
        if (localStoreId && !Number.isNaN(Number(localStoreId))) {
            return Number(localStoreId);
        }

        const match = document.cookie.match(/(?:^|; )store_id=([^;]+)/);
        if (match) {
            const cookieValue = decodeURIComponent(match[1]);
            if (!Number.isNaN(Number(cookieValue))) {
                return Number(cookieValue);
            }
        }

        return null;
    },

    clearStoreContext() {
        localStorage.removeItem('store_id');
        this.writeStoreCookie('', true);
    },

    writeStoreCookie(value, clear = false) {
        const expires = clear
            ? 'Thu, 01 Jan 1970 00:00:00 GMT'
            : new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toUTCString();

        document.cookie = `store_id=${encodeURIComponent(value)}; expires=${expires}; path=/; SameSite=Lax`;
    }
};

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AuthAPI;
}
