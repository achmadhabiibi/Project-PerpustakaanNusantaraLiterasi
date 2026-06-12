document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const mainContent = document.getElementById('mainContent');
    const footer = document.querySelector('.footer-with-sidebar');
    const sideNavbars = document.querySelectorAll('.navbar-with-sidebar');
    const submenuToggles = document.querySelectorAll('.submenu-toggle');

    // Toggle sidebar
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            if (mainContent) {
                mainContent.classList.toggle('expanded');
            }
            if (footer) {
                footer.classList.toggle('sidebar-collapsed');
            }
            sideNavbars.forEach(nav => nav.classList.toggle('collapsed'));
        });
    }

    // Toggle submenu
    submenuToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const submenu = this.nextElementSibling;
            const icon = this.querySelector('.submenu-icon');
            
            if (submenu) {
                submenu.classList.toggle('show');
                if (icon) {
                    icon.style.transform = submenu.classList.contains('show') ? 'rotate(90deg)' : 'rotate(0deg)';
                }
            }
        });
    });

    // Mobile sidebar toggle
    const mobileToggleBtn = document.getElementById('mobileSidebarToggle');
    if (mobileToggleBtn) {
        mobileToggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !mobileToggleBtn?.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        }
    });

    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
            }
        }, 250);
    });

    // Set active menu item based on current page
    const currentPath = window.location.pathname;
    const menuLinks = document.querySelectorAll('.sidebar-link');
    
    menuLinks.forEach(link => {
        if (link.getAttribute('href') === currentPath) {
            link.classList.add('active');
            
            // If it's in a submenu, open the submenu
            const parentSubmenu = link.closest('.sidebar-submenu');
            if (parentSubmenu) {
                parentSubmenu.classList.add('show');
                const parentToggle = parentSubmenu.previousElementSibling;
                if (parentToggle) {
                    const icon = parentToggle.querySelector('.submenu-icon');
                    if (icon) {
                        icon.style.transform = 'rotate(90deg)';
                    }
                }
            }
        }
    });
});
