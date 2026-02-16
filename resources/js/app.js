import Alpine from 'alpinejs';
import './bootstrap';
import './search-select';

// Initialize Alpine.js - Wait for DOM to be ready
window.Alpine = Alpine;

// Defer Alpine initialization to prevent blocking
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        try {
            Alpine.start();
        } catch (error) {
            console.error('Alpine.js initialization error:', error);
        }
    });
} else {
    // DOM already loaded
    try {
        Alpine.start();
    } catch (error) {
        console.error('Alpine.js initialization error:', error);
    }
}
