document.addEventListener('DOMContentLoaded', () => {
    // --- Theme Toggle Logic ---
    const themeToggleBtn = document.querySelector('.theme-toggle');
    if (themeToggleBtn) {
        // Load preference
        const currentTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', currentTheme);
        updateThemeIcon(currentTheme);

        themeToggleBtn.addEventListener('click', () => {
            let theme = document.documentElement.getAttribute('data-theme');
            let newTheme = theme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });

        function updateThemeIcon(theme) {
            if (theme === 'dark') {
                themeToggleBtn.classList.remove('fa-moon');
                themeToggleBtn.classList.add('fa-sun');
            } else {
                themeToggleBtn.classList.remove('fa-sun');
                themeToggleBtn.classList.add('fa-moon');
            }
        }
    }

    // --- Sidebar Toggle Logic ---
    const topbar = document.querySelector('.topbar');
    if (topbar) {
        // Create toggle button
        const toggleBtnContainer = document.createElement('div');
        toggleBtnContainer.style.cssText = 'display: flex; align-items: center; gap: 15px;';
        
        const toggleBtn = document.createElement('i');
        toggleBtn.className = 'fas fa-bars sidebar-toggle-btn';
        toggleBtn.style.cssText = 'cursor: pointer; font-size: 1.2rem; color: var(--text-secondary);';
        
        const searchBar = document.querySelector('.search-bar');
        if (searchBar) {
            // Wrap search bar and toggle in a container so they sit together nicely on the left
            searchBar.parentElement.insertBefore(toggleBtnContainer, searchBar);
            toggleBtnContainer.appendChild(toggleBtn);
            toggleBtnContainer.appendChild(searchBar);
        } else {
            topbar.prepend(toggleBtn);
        }

        // Initialize state
        const isCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
        if (isCollapsed) {
            document.body.classList.add('sidebar-collapsed');
        }

        // Click handler
        toggleBtn.addEventListener('click', () => {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebar-collapsed', document.body.classList.contains('sidebar-collapsed'));
        });
    }

    // Wrap menu item texts in spans so we can hide them in CSS
    document.querySelectorAll('.menu-item').forEach(item => {
        Array.from(item.childNodes).forEach(node => {
            if (node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '') {
                const span = document.createElement('span');
                span.className = 'menu-text';
                span.textContent = node.textContent;
                item.replaceChild(span, node);
            }
        });
    });

});
