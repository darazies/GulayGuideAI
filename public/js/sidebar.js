/**
 * Shared sidebar drawer behavior for every page that includes components.sidebar.
 */
(function () {
    function getSidebarParts() {
        const sidebar = document.getElementById('sidebar');
        const overlayParent = sidebar?.parentElement || document.body;
        let overlay = document.getElementById('sidebarOverlay');

        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'sidebarOverlay';
            overlay.className = 'sidebar-overlay';
            overlay.hidden = true;
            overlayParent.appendChild(overlay);
        } else if (overlay.parentElement !== overlayParent) {
            overlayParent.appendChild(overlay);
        }

        return {
            sidebar,
            overlay,
            toggles: Array.from(document.querySelectorAll('#sidebarToggle, #scheduleDetailSidebarToggle')),
            wrappers: Array.from(document.querySelectorAll('.wrapper')),
        };
    }

    function setSidebarState(open) {
        const { sidebar, overlay, toggles, wrappers } = getSidebarParts();

        if (!sidebar) {
            return false;
        }

        sidebar.classList.toggle('visible', open);
        sidebar.setAttribute('aria-hidden', open ? 'false' : 'true');
        document.body.classList.toggle('sidebar-open', open);

        wrappers.forEach((wrapper) => {
            wrapper.classList.toggle('sidebar-open', open);
        });

        if (overlay) {
            overlay.classList.toggle('visible', open);
            overlay.hidden = !open;
        }

        toggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        if (open) {
            sidebar.focus({ preventScroll: true });
        }

        return false;
    }

    window.openSidebar = function (event) {
        event?.preventDefault();
        event?.stopPropagation();
        return setSidebarState(true);
    };

    window.closeSidebar = function (event) {
        event?.preventDefault?.();
        return setSidebarState(false);
    };

    window.toggleSidebar = function (event) {
        event?.preventDefault();
        event?.stopPropagation();

        const sidebar = document.getElementById('sidebar');
        return setSidebarState(!sidebar?.classList.contains('visible'));
    };

    window.handleSidebarClick = window.toggleSidebar;

    function initSidebarToggle() {
        const { sidebar, overlay, toggles } = getSidebarParts();

        if (!sidebar || toggles.length === 0) {
            return;
        }

        if (sidebar.dataset.sidebarInitialized === 'true') {
            return;
        }

        sidebar.dataset.sidebarInitialized = 'true';
        sidebar.setAttribute('tabindex', '-1');
        sidebar.setAttribute('aria-hidden', sidebar.classList.contains('visible') ? 'false' : 'true');

        toggles.forEach((toggle) => {
            toggle.dataset.sidebarInitialized = 'true';
            toggle.onclick = window.toggleSidebar;
            toggle.setAttribute('aria-controls', 'sidebar');
            toggle.setAttribute('aria-expanded', sidebar.classList.contains('visible') ? 'true' : 'false');
        });

        sidebar.addEventListener('click', (event) => {
            event.stopPropagation();
        });

        overlay?.addEventListener('click', window.closeSidebar);

        document.addEventListener('click', (event) => {
            if (!sidebar.classList.contains('visible')) {
                return;
            }

            if (sidebar.contains(event.target)) {
                return;
            }

            if (toggles.some((toggle) => toggle.contains(event.target))) {
                return;
            }

            window.closeSidebar();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar.classList.contains('visible')) {
                window.closeSidebar();
            }
        });

        sidebar.querySelectorAll('a, button[type="button"], button[type="submit"]').forEach((item) => {
            item.addEventListener('click', () => {
                window.setTimeout(() => {
                    if (sidebar.classList.contains('visible')) {
                        window.closeSidebar();
                    }
                }, 0);
            });
        });
    }

    function centerActiveMobileNav() {
        const nav = document.querySelector('.mobile-bottom-nav');
        const activeItem = nav?.querySelector('.mobile-bottom-nav-link.active');

        if (!nav || !activeItem) {
            return;
        }

        const targetLeft = activeItem.offsetLeft - (nav.clientWidth / 2) + (activeItem.clientWidth / 2);
        const maxLeft = nav.scrollWidth - nav.clientWidth;
        const nextLeft = Math.max(0, Math.min(targetLeft, maxLeft));

        nav.scrollTo({
            left: nextLeft,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    }

    function initMobileBottomNav() {
        centerActiveMobileNav();
        window.setTimeout(centerActiveMobileNav, 120);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initSidebarToggle();
            initMobileBottomNav();
        });
    } else {
        initSidebarToggle();
        initMobileBottomNav();
    }

    window.addEventListener('load', () => {
        initSidebarToggle();
        initMobileBottomNav();
    });
    window.addEventListener('resize', centerActiveMobileNav);
})();
