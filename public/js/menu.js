const sidebarMenu = document.getElementById('sidebarMenu');
const menuToggle = document.getElementById('menuToggle');

if (sidebarMenu && menuToggle) {
    const storageKey = 'appusers_menu_collapsed';

    const loadState = () => {
        const stored = localStorage.getItem(storageKey);
        if (stored === 'true') {
            sidebarMenu.classList.add('collapsed');
            menuToggle.setAttribute('aria-expanded', 'false');
        }
    };

    const toggle = () => {
        const collapsed = sidebarMenu.classList.toggle('collapsed');
        menuToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        localStorage.setItem(storageKey, collapsed ? 'true' : 'false');
    };

    menuToggle.addEventListener('click', (event) => {
        event.preventDefault();
        toggle();
    });

    loadState();
}
