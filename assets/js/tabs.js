/**
 * Tab navigation on the plugin page.
 */
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.bf-nav-link');
    const panels = document.querySelectorAll('.bf-tab-panel');

    // Function to activate a specific tab
    function activateTab(tabName) {
        // Remove active class from all tabs
        tabs.forEach(t => t.classList.remove('active'));

        // Hide all panels
        panels.forEach(p => p.classList.remove('active'));

        // Find and activate the target tab
        const targetTab = document.querySelector('.bf-nav-link[data-tab="' + tabName + '"]');
        if (targetTab) {
            targetTab.classList.add('active');
        }

        // Show the corresponding panel
        const targetPanel = document.getElementById('tab-' + tabName);
        if (targetPanel) {
            targetPanel.classList.add('active');
        }

        // Update URL hash without scrolling
        if (history.pushState) {
            history.pushState(null, null, '#' + tabName);
        } else {
            location.hash = tabName;
        }
    }

    // Tab click handler
    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            const target = this.getAttribute('data-tab');
            activateTab(target);
        });
    });

    // On page load, check URL hash and activate corresponding tab
    function loadTabFromHash() {
        let hash = window.location.hash.substring(1); // Remove the '#'
        
        // If no hash or invalid hash, default to 'maintenance'
        if (!hash) {
            hash = 'maintenance';
        }

        // Check if tab exists
        const targetTab = document.querySelector('.bf-nav-link[data-tab="' + hash + '"]');
        if (targetTab) {
            activateTab(hash);
        } else {
            // If hash doesn't match any tab, activate maintenance
            activateTab('maintenance');
        }
    }

    // Load tab from hash on initial page load
    loadTabFromHash();

    // Listen for hash changes (browser back/forward buttons)
    window.addEventListener('hashchange', function() {
        loadTabFromHash();
    });
});
