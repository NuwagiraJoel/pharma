/**
 * Global Search-as-you-type Select Enhancement
 * Adds search functionality to select elements
 */

(function() {
    'use strict';

    function enhanceSelect(selectElement) {
        // Skip if already enhanced
        if (selectElement.dataset.enhanced === 'true') {
            return;
        }

        // Mark as enhanced
        selectElement.dataset.enhanced = 'true';

        // Add search input functionality
        const originalSelect = selectElement;
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-700 dark:text-gray-200';
        searchInput.placeholder = 'Type to search...';
        searchInput.style.display = 'none';

        // Wrap select
        const wrapper = document.createElement('div');
        wrapper.className = 'relative';
        originalSelect.parentNode.insertBefore(wrapper, originalSelect);
        wrapper.appendChild(searchInput);
        wrapper.appendChild(originalSelect);

        // Show search on focus
        originalSelect.addEventListener('focus', function() {
            searchInput.style.display = 'block';
            searchInput.focus();
            filterOptions();
        });

        originalSelect.addEventListener('blur', function() {
            setTimeout(() => {
                searchInput.style.display = 'none';
            }, 200);
        });

        // Filter options as user types
        searchInput.addEventListener('input', function() {
            filterOptions();
        });

        function filterOptions() {
            const searchTerm = searchInput.value.toLowerCase();
            const options = originalSelect.options;

            for (let i = 0; i < options.length; i++) {
                const option = options[i];
                const text = option.text.toLowerCase();
                
                if (searchTerm === '' || text.includes(searchTerm)) {
                    option.style.display = '';
                } else {
                    option.style.display = 'none';
                }
            }
        }

        // Update search input when select changes
        originalSelect.addEventListener('change', function() {
            const selectedOption = originalSelect.options[originalSelect.selectedIndex];
            if (selectedOption) {
                searchInput.value = selectedOption.text;
            }
        });
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-enhance selects with searchable-select class
        document.querySelectorAll('select.searchable-select').forEach(enhanceSelect);

        // Auto-enhance product selects
        document.querySelectorAll('select.product-select, select[name*="product"], select[id*="product"]').forEach(function(select) {
            if (!select.classList.contains('searchable-select')) {
                select.classList.add('searchable-select');
                enhanceSelect(select);
            }
        });

        // Auto-enhance customer selects
        document.querySelectorAll('select[name*="customer"], select[id*="customer"]').forEach(function(select) {
            if (!select.classList.contains('searchable-select')) {
                select.classList.add('searchable-select');
                enhanceSelect(select);
            }
        });

        // Auto-enhance vendor selects
        document.querySelectorAll('select[name*="vendor"], select[id*="vendor"]').forEach(function(select) {
            if (!select.classList.contains('searchable-select')) {
                select.classList.add('searchable-select');
                enhanceSelect(select);
            }
        });
    });

    // Re-initialize after dynamic content is added (only if DOM is ready)
    if (document.body) {
        const observer = new MutationObserver(function(mutations) {
            // Debounce to prevent excessive processing
            let timeout;
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) { // Element node
                            if (node.tagName === 'SELECT' && node.classList.contains('searchable-select')) {
                                enhanceSelect(node);
                            }
                            // Check child selects (only if node has querySelectorAll)
                            if (node.querySelectorAll) {
                                const selects = node.querySelectorAll('select.searchable-select');
                                if (selects.length > 0) {
                                    selects.forEach(enhanceSelect);
                                }
                            }
                        }
                    });
                });
            }, 100); // Debounce by 100ms
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
})();

