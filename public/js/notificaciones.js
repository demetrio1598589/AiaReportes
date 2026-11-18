/* Desplegable de notificaciones del header. */
(() => {
    const area = document.getElementById('notifArea');
    const toggle = document.getElementById('notifToggle');
    const dropdown = document.getElementById('notifDropdown');
    const list = document.getElementById('notifList');
    const empty = document.getElementById('notifEmpty');
    const more = document.getElementById('notifMore');
    const badge = document.getElementById('notifBadge');
    const markAll = document.getElementById('notifMarkAll');

    if (!area || !toggle || !dropdown || !list) return;

    const endpoint = area.dataset.endpoint || '';
    const markEndpoint = endpoint.replace(/cargarMas$/, 'marcarLeidas');
    let offset = parseInt(area.dataset.offset || '0', 10) || 0;

    const setBadge = (count) => {
        if (!badge) return;
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.classList.remove('is-hidden');
        } else {
            badge.textContent = '0';
            badge.classList.add('is-hidden');
        }
    };

    const setOpen = (open) => {
        dropdown.classList.toggle('visible', open);
        dropdown.setAttribute('aria-hidden', open ? 'false' : 'true');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    const isOpen = () => dropdown.classList.contains('visible');

    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        setOpen(!isOpen());
    });

    document.addEventListener('click', (event) => {
        if (!area.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    const crearItem = (item) => {
        const link = document.createElement('a');
        link.className = 'notif-item' + (item.leida ? '' : ' unread');
        link.href = item.url;
        if (item.nueva_pestana) {
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
        }

        const icon = document.createElement('span');
        icon.className = 'notif-item-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = item.icono || '🔔';

        const body = document.createElement('span');
        body.className = 'notif-item-body';

        const title = document.createElement('span');
        title.className = 'notif-item-title';
        title.textContent = item.origen || 'Sistema';

        const text = document.createElement('span');
        text.className = 'notif-item-text';
        text.textContent = item.mensaje || '';

        const meta = document.createElement('span');
        meta.className = 'notif-item-meta';
        meta.textContent = [item.etiqueta, item.fecha].filter(Boolean).join(' · ');

        body.append(title, text, meta);
        link.append(icon, body);

        return link;
    };

    if (more) {
        more.addEventListener('click', async () => {
            if (!endpoint) return;
            more.disabled = true;
            more.textContent = 'Cargando…';

            try {
                const separator = endpoint.includes('?') ? '&' : '?';
                const response = await fetch(`${endpoint}${separator}offset=${offset}&limit=10`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                const data = await response.json();

                if (!data.ok) throw new Error(data.error || 'No se pudo cargar.');

                (data.items || []).forEach((item) => list.insertBefore(crearItem(item), empty));
                offset += (data.items || []).length;
                area.dataset.offset = String(offset);

                if (empty) empty.hidden = offset > 0;
                more.hidden = !data.has_more;
                more.textContent = 'Ver más';
                setBadge(Number(data.no_leidas) || 0);
            } catch (error) {
                more.textContent = 'Reintentar';
            } finally {
                more.disabled = false;
            }
        });
    }

    if (markAll) {
        markAll.addEventListener('click', async (event) => {
            event.stopPropagation();
            if (!markEndpoint) return;

            try {
                const response = await fetch(markEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                    body: 'todas=1',
                });
                const data = await response.json();
                if (!data.ok) return;

                list.querySelectorAll('.notif-item.unread').forEach((item) => {
                    item.classList.remove('unread');
                });
                setBadge(0);
            } catch (error) {
                /* Sin conexión: se reintenta al abrir una notificación. */
            }
        });
    }
})();
