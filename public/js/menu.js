/* Menú lateral: colapso en escritorio y panel deslizante en móvil. */
(() => {
    const menu = document.getElementById('sidebarMenu');
    if (!menu) return;

    const toggle = document.getElementById('menuToggle');
    const openBtn = document.getElementById('menuOpen');
    const closeBtn = document.getElementById('menuClose');
    const backdrop = document.getElementById('menuBackdrop');
    const mobileQuery = window.matchMedia('(max-width: 900px)');
    const storageKey = 'appusers_menu_collapsed';

    const isMobile = () => mobileQuery.matches;

    const readCollapsed = () => {
        try {
            return localStorage.getItem(storageKey) === 'true';
        } catch (error) {
            return false;
        }
    };

    const saveCollapsed = (collapsed) => {
        try {
            localStorage.setItem(storageKey, collapsed ? 'true' : 'false');
        } catch (error) {
            /* Sin almacenamiento disponible: el estado solo dura la sesión. */
        }
    };

    const syncAria = () => {
        if (isMobile()) {
            const open = document.body.classList.contains('menu-open');
            openBtn?.setAttribute('aria-expanded', String(open));
            menu.setAttribute('aria-hidden', String(!open));
            menu.inert = !open;
            toggle?.setAttribute('aria-expanded', 'false');
            return;
        }

        document.body.classList.remove('menu-open');
        menu.removeAttribute('aria-hidden');
        menu.inert = false;
        openBtn?.setAttribute('aria-expanded', 'false');
        toggle?.setAttribute('aria-expanded', String(!menu.classList.contains('collapsed')));
    };

    const openDrawer = () => {
        if (!isMobile()) return;
        document.body.classList.add('menu-open');
        syncAria();
        closeBtn?.focus();
    };

    const closeDrawer = (restoreFocus = false) => {
        document.body.classList.remove('menu-open');
        syncAria();
        if (restoreFocus && isMobile()) {
            openBtn?.focus();
        }
    };

    if (readCollapsed()) {
        menu.classList.add('collapsed');
        document.body.classList.add('menu-collapsed');
    }

    toggle?.addEventListener('click', (event) => {
        event.preventDefault();
        if (isMobile()) {
            closeDrawer(true);
            return;
        }
        const collapsed = menu.classList.toggle('collapsed');
        document.body.classList.toggle('menu-collapsed', collapsed);
        toggle.setAttribute('aria-expanded', String(!collapsed));
        saveCollapsed(collapsed);
    });

    openBtn?.addEventListener('click', (event) => {
        event.preventDefault();
        openDrawer();
    });

    closeBtn?.addEventListener('click', (event) => {
        event.preventDefault();
        closeDrawer(true);
    });

    backdrop?.addEventListener('click', () => closeDrawer(true));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('menu-open')) {
            closeDrawer(true);
        }
    });

    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) closeDrawer(false);
        });
    });

    const handleViewportChange = () => {
        if (!isMobile()) {
            document.body.classList.remove('menu-open');
        }
        syncAria();
    };

    if (typeof mobileQuery.addEventListener === 'function') {
        mobileQuery.addEventListener('change', handleViewportChange);
    } else {
        mobileQuery.addListener(handleViewportChange);
    }

    syncAria();
})();
