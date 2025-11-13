// Navigation and Auth UI utilities

const NavAuth = {
    init() {
        this.updateNavigation();
        this.attachEventListeners();
    },

    updateNavigation() {
        const navElement = document.getElementById('authNav');
        if (!navElement) return;

        if (AuthAPI.isAuthenticated()) {
            const user = AuthAPI.getUser();
            const role = user.role;
            
            let navLinks = '';
            if (role === 'SELLER') {
                // Seller navigation - no storeId needed, fetched via API
                navLinks = `
                    <a href="/seller/dashboard" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="/seller/products" class="nav-link">
                        <i class="fas fa-box"></i> Products
                    </a>
                    <a href="/seller/orders" class="nav-link">
                        <i class="fas fa-shopping-bag"></i> Orders
                    </a>
                `;
            } else if (role === 'BUYER') {
                navLinks = `
                    <a href="/shop" class="nav-link">
                        <i class="fas fa-shopping-cart"></i> Shop
                    </a>
                    <a href="/cart" class="nav-link cart-link">
                        <i class="fas fa-shopping-basket"></i> Cart
                        <span class="cart-badge" id="cartBadge">0</span>
                    </a>
                    <a href="/order-history" class="nav-link">
                        <i class="fas fa-receipt"></i> Orders
                    </a>
                `;
            }
            
            navElement.innerHTML = `
                ${navLinks}
                <div class="user-menu">
                    <button class="user-menu-btn" id="userMenuBtn">
                        <i class="fas fa-user-circle"></i>
                        <span class="username">${user.name || user.username}</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-content" id="userDropdown">
                        <div class="dropdown-header">
                            <strong>${user.name || user.username}</strong>
                            <span class="user-role-badge ${role.toLowerCase()}">${role === 'BUYER' ? 'PEMBELI' : 'PENJUAL'}</span>
                        </div>
                        <a href="/profile"><i class="fas fa-user"></i> Profil Saya</a>
                        <a href="#" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            `;
            
            // Attach dropdown toggle
            const userMenuBtn = document.getElementById('userMenuBtn');
            const userDropdown = document.getElementById('userDropdown');
            if (userMenuBtn && userDropdown) {
                userMenuBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    userDropdown.classList.toggle('show');
                });

                // Close dropdown when clicking outside
                document.addEventListener('click', () => {
                    userDropdown.classList.remove('show');
                });
            }
            
            // Attach logout handler
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', this.handleLogout.bind(this));
            }

            // Update cart badge if user is buyer
            if (role === 'BUYER') {
                this.updateCartBadge();
            }
        } else {
            navElement.innerHTML = `
                <a href="/shop" class="nav-link">
                    <i class="fas fa-store"></i> Browse
                </a>
                <a href="/login" class="btn btn-outline">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
                <a href="/register" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Register
                </a>
            `;
        }
    },

    async handleLogout(e) {
        e.preventDefault();
        
        if (confirm('Apakah Anda yakin ingin logout?')) {
            try {
                await AuthAPI.logout();
                window.location.href = '/login';
            } catch (error) {
                console.error('Logout error:', error);
                // Clear auth anyway
                AuthAPI.clearAuth();
                window.location.href = '/login';
            }
        }
    },

    attachEventListeners() {
        // Global search functionality
        const globalSearchBtn = document.getElementById('globalSearchBtn');
        const globalSearchInput = document.getElementById('globalSearchInput');
        
        if (globalSearchBtn && globalSearchInput) {
            const handleSearch = () => {
                const searchTerm = globalSearchInput.value.trim();
                if (searchTerm) {
                    window.location.href = `/shop?search=${encodeURIComponent(searchTerm)}`;
                } else {
                    window.location.href = '/shop';
                }
            };

            globalSearchBtn.addEventListener('click', handleSearch);
            globalSearchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    handleSearch();
                }
            });
        }
    },

    // Check if user has required role
    requireRole(role) {
        if (!AuthAPI.isAuthenticated()) {
            window.location.href = '/login';
            return false;
        }

        const userRole = AuthAPI.getUserRole();
        if (userRole !== role) {
            const roleText = role === 'BUYER' ? 'Pembeli' : 'Penjual';
            alert(`Halaman ini memerlukan role ${roleText}`);
            window.location.href = '/';
            return false;
        }

        return true;
    },

    // Require authentication
    requireAuth() {
        if (!AuthAPI.isAuthenticated()) {
            window.location.href = '/login';
            return false;
        }
        return true;
    },

    // Update cart badge with total items count
    async updateCartBadge() {
        const badge = document.getElementById('cartBadge');
        if (!badge) {
            return;
        }

        // Default state before fetching
        badge.textContent = '0';
        badge.style.display = 'none';

        if (!AuthAPI.isAuthenticated() || !AuthAPI.isBuyer()) {
            return;
        }

        try {
            const response = await API.cart.get();

            const cartItems = Array.isArray(response?.data) ? response.data : [];
            let totalItems = cartItems.reduce((sum, item) => {
                const quantity = parseInt(item.quantity, 10);
                return sum + (Number.isNaN(quantity) ? 0 : quantity);
            }, 0);

            if (totalItems === 0 && Array.isArray(response?.cartData)) {
                totalItems = response.cartData.reduce((outerSum, store) => {
                    if (!Array.isArray(store.items)) {
                        return outerSum;
                    }
                    const storeTotal = store.items.reduce((innerSum, item) => {
                        const quantity = parseInt(item.quantity, 10);
                        return innerSum + (Number.isNaN(quantity) ? 0 : quantity);
                    }, 0);
                    return outerSum + storeTotal;
                }, 0);
            }

            if (totalItems > 0) {
                badge.textContent = totalItems;
                badge.style.display = 'inline-flex';
            }
        } catch (error) {
            console.error('Failed to update cart badge:', error);
            badge.style.display = 'none';
        }
    }
};

// Initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => NavAuth.init());
} else {
    NavAuth.init();
}
