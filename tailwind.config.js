import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class', // Enable class-based dark mode
    content: [
        // Core Laravel paths
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",

        // --- Modular Monolith Paths ---
        // Crucial for Livewire components and views within our modules
        "./app/Modules/**/Resources/views/**/*.blade.php",
        "./app/Modules/**/*.php", // Catches Livewire classes for dynamic class detection
        "./Modules/**/Resources/views/**/*.blade.php", // Ecommerce and other modules
        "./Modules/**/*.php", // Module PHP files for dynamic class detection
    ],
    theme: {
        extend: {
            colors: {
                // Pharmacy Dashboard Colors (matching image)
                'pharmacy-yellow': '#F8B803', // Primary yellow accent
                'pharmacy-yellow-dark': '#FF750F', // Darker yellow
                'pharmacy-green': '#10B981', // Green for available/positive
                'pharmacy-red': '#EF4444', // Red for expired/negative
                'pharmacy-red-dark': '#DC2626', // Darker red
                'pharmacy-bg': '#f5f4f7', // Light purple-grey background
                // Legacy Brand Colors
                'primary-brand': '#0E9D58', // Deep Green for Health/Trust
                'secondary-brand': '#1A535C', // Dark Teal for Professionalism
                'accent-error': '#E74C3C', // Red for Expiry/Damage Alerts
                'accent-warning': '#F39C12', // Orange for Low Stock
                'pos-bg': '#ECF0F1', // Light gray background for POS screen
            },
            fontFamily: {
                sans: ['Inter', 'sans-serif'],
            }
        },
    },
    plugins: [
        forms,
    ],
}