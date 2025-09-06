document.addEventListener('DOMContentLoaded', function () {
    const menuToggle = document.getElementById('menu-toggle');
    const body = document.body;
    const sidebar = document.getElementById('sidebar');

    // Check if we're on mobile
    let isMobile = window.innerWidth <= 768;

    // Restore saved state (only on desktop)
    if (!isMobile && localStorage.getItem('sidebarState') === 'collapsed') {
        body.classList.add('sidebar-collapsed');
    }

    // Toggle logic
    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            if (isMobile) {
                // Mobile behavior - slide in/out
                body.classList.toggle('sidebar-mobile-open');
            } else {
                // Desktop behavior - collapse/expand
                body.classList.toggle('sidebar-collapsed');
                const isCollapsed = body.classList.contains('sidebar-collapsed');
                localStorage.setItem('sidebarState', isCollapsed ? 'collapsed' : 'expanded');
            }
        });
    }

    // Close mobile sidebar when clicking outside
    document.addEventListener('click', (e) => {
        if (isMobile && body.classList.contains('sidebar-mobile-open')) {
            if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                body.classList.remove('sidebar-mobile-open');
            }
        }
    });

    // Sidebar dropdown toggle (only for desktop expanded state)
    document.querySelectorAll('.sidebar .dropdown-toggle').forEach(item => {
        item.addEventListener('click', event => {
            event.preventDefault();
            
            // Don't allow dropdowns on mobile
            if (isMobile) return;
            
            // Don't allow dropdowns when sidebar is collapsed
            if (body.classList.contains('sidebar-collapsed')) return;

            const dropdown = item.nextElementSibling;
            
            // Close other dropdowns
            document.querySelectorAll('.dropdown-content').forEach(dc => {
                if (dc !== dropdown) {
                    dc.classList.remove('show');
                    dc.style.maxHeight = '0';
                }
            });
            
            // Close other toggle buttons
            document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
                if (toggle !== item) {
                    toggle.classList.remove('show');
                }
            });
            
            // Toggle current dropdown
            dropdown.classList.toggle('show');
            item.classList.toggle('show');
            
            if (dropdown.classList.contains('show')) {
                dropdown.style.maxHeight = dropdown.scrollHeight + 'px';
            } else {
                dropdown.style.maxHeight = '0';
            }
        });
    });

    // Header dropdowns
    const notifDropdown = document.getElementById('notifDropdown');
    const userDropdownMenu = document.getElementById('userDropdownMenu');

    window.toggleNotifDropdown = (e) => {
        e.stopPropagation();
        if (userDropdownMenu) userDropdownMenu.style.display = 'none';
        if (notifDropdown) {
            const isVisible = notifDropdown.style.display === 'block';
            notifDropdown.style.display = isVisible ? 'none' : 'block';
            
            // Add animation class
            if (!isVisible) {
                notifDropdown.style.animation = 'slideDown 0.3s ease';
            }
        }
    };

    window.toggleUserDropdown = (e) => {
        e.stopPropagation();
        if (notifDropdown) notifDropdown.style.display = 'none';
        if (userDropdownMenu) {
            const isVisible = userDropdownMenu.style.display === 'block';
            userDropdownMenu.style.display = isVisible ? 'none' : 'block';
            
            // Add animation class
            if (!isVisible) {
                userDropdownMenu.style.animation = 'slideDown 0.3s ease';
            }
        }
    };

    // Close dropdowns when clicking outside
    window.addEventListener('click', () => {
        if (notifDropdown) notifDropdown.style.display = 'none';
        if (userDropdownMenu) userDropdownMenu.style.display = 'none';
    });

    // Handle window resize
    window.addEventListener('resize', () => {
        const newIsMobile = window.innerWidth <= 768;
        
        // If switching between mobile and desktop
        if (newIsMobile !== isMobile) {
            // Remove mobile classes when switching to desktop
            if (!newIsMobile) {
                body.classList.remove('sidebar-mobile-open');
            }
            
            // Update mobile state
            isMobile = newIsMobile;
        }
    });

    // Add smooth scrolling for sidebar
    if (sidebar) {
        sidebar.addEventListener('scroll', (e) => {
            // Add smooth scrolling behavior
            e.target.style.scrollBehavior = 'smooth';
        });
    }

    // Add keyboard support for accessibility
    document.addEventListener('keydown', (e) => {
        // ESC key closes mobile sidebar
        if (e.key === 'Escape' && isMobile && body.classList.contains('sidebar-mobile-open')) {
            body.classList.remove('sidebar-mobile-open');
        }
        
        // Ctrl/Cmd + B toggles sidebar (desktop only)
        if ((e.ctrlKey || e.metaKey) && e.key === 'b' && !isMobile) {
            e.preventDefault();
            body.classList.toggle('sidebar-collapsed');
            const isCollapsed = body.classList.contains('sidebar-collapsed');
            localStorage.setItem('sidebarState', isCollapsed ? 'collapsed' : 'expanded');
        }
    });

    // Add loading animation
    document.body.style.opacity = '0';
    setTimeout(() => {
        document.body.style.transition = 'opacity 0.3s ease';
        document.body.style.opacity = '1';
    }, 100);
});
