// Logout Page Script
(async () => {
    try {
        if (typeof AuthAPI !== 'undefined') {
            await AuthAPI.logout();
        }
    } catch (e) {
        console.warn('Logout error (ignored):', e);
        if (typeof AuthAPI !== 'undefined') {
            AuthAPI.clearAuth();
        }
    } finally {
        window.location.href = '/login';
    }
})();
