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

    let activePreviewTrigger = null;
    let previewHideTimer = null;
    let previousDescription = null;
    let previewCard = null;

    const getPreviewTrigger = (target) => (
        target instanceof Element ? target.closest('[data-notif-preview]') : null
    );

    const closePreview = () => {
        if (previewHideTimer) {
            window.clearTimeout(previewHideTimer);
            previewHideTimer = null;
        }
        if (!previewCard || !activePreviewTrigger) return;

        if (previousDescription === null) {
            activePreviewTrigger.removeAttribute('aria-describedby');
        } else {
            activePreviewTrigger.setAttribute('aria-describedby', previousDescription);
        }
        previewCard.remove();
        previewCard = null;
        activePreviewTrigger = null;
        previousDescription = null;
    };

    const positionPreview = () => {
        if (!previewCard || !activePreviewTrigger) return;

        const anchor = activePreviewTrigger.getBoundingClientRect();
        previewCard.style.visibility = 'hidden';
        const width = previewCard.getBoundingClientRect().width;
        const height = previewCard.getBoundingClientRect().height;
        const left = Math.max(12, Math.min(anchor.left, window.innerWidth - width - 12));
        const below = anchor.bottom + height + 10 <= window.innerHeight;
        const top = below
            ? anchor.bottom + 10
            : Math.max(12, anchor.top - height - 10);

        previewCard.style.left = `${left}px`;
        previewCard.style.top = `${top}px`;
        previewCard.style.visibility = 'visible';
    };

    const showPreview = (trigger) => {
        if (previewHideTimer) {
            window.clearTimeout(previewHideTimer);
            previewHideTimer = null;
        }
        if (activePreviewTrigger === trigger) return;
        closePreview();

        const message = trigger.dataset.notifPreview || '';
        if (!message) return;

        previewCard = document.createElement('div');
        previewCard.className = 'notif-hover-card';
        previewCard.id = `notif-preview-${Date.now()}-${Math.random().toString(36).slice(2)}`;
        previewCard.setAttribute('role', 'tooltip');
        Object.assign(previewCard.style, {
            position: 'fixed',
            zIndex: '2147483647',
            boxSizing: 'border-box',
            width: 'min(380px, calc(100vw - 24px))',
            maxHeight: 'min(260px, calc(100vh - 24px))',
            overflow: 'auto',
            padding: '14px 16px',
            border: '1px solid #cbd5e1',
            borderRadius: '12px',
            background: '#fff',
            boxShadow: '0 12px 32px rgba(15, 23, 42, .2)',
            color: '#1f2937',
            fontSize: '.84rem',
            lineHeight: '1.5',
            whiteSpace: 'pre-line',
            pointerEvents: 'auto',
        });

        const title = trigger.dataset.notifTitle || '';
        if (title) {
            const heading = document.createElement('strong');
            heading.className = 'notif-hover-card-title';
            heading.style.display = 'block';
            heading.style.marginBottom = '6px';
            heading.style.color = '#17233d';
            heading.textContent = title;
            previewCard.appendChild(heading);
        }

        const text = document.createElement('span');
        text.className = 'notif-hover-card-text';
        text.style.display = 'block';
        text.textContent = message;
        previewCard.appendChild(text);

        activePreviewTrigger = trigger;
        previousDescription = trigger.getAttribute('aria-describedby');
        trigger.setAttribute('aria-describedby', previewCard.id);
        document.body.appendChild(previewCard);
        positionPreview();
    };

    const schedulePreviewClose = () => {
        if (previewHideTimer) window.clearTimeout(previewHideTimer);
        previewHideTimer = window.setTimeout(() => {
            const triggerHovered = activePreviewTrigger
                && activePreviewTrigger.matches(':hover');
            const triggerFocused = activePreviewTrigger
                && document.activeElement === activePreviewTrigger;
            const cardHovered = previewCard && previewCard.matches(':hover');
            if (!triggerHovered && !triggerFocused && !cardHovered) closePreview();
        }, 140);
    };

    document.addEventListener('pointerover', (event) => {
        const trigger = getPreviewTrigger(event.target);
        if (!trigger || (event.relatedTarget instanceof Node && trigger.contains(event.relatedTarget))) return;
        showPreview(trigger);
    });

    document.addEventListener('pointerout', (event) => {
        const trigger = getPreviewTrigger(event.target);
        if (!trigger || (event.relatedTarget instanceof Node && trigger.contains(event.relatedTarget))) return;
        if (event.relatedTarget === previewCard) return;
        schedulePreviewClose();
    });

    document.addEventListener('pointerover', (event) => {
        if (previewCard && previewCard.contains(event.target) && previewHideTimer) {
            window.clearTimeout(previewHideTimer);
            previewHideTimer = null;
        }
    });

    document.addEventListener('pointerout', (event) => {
        if (!previewCard || !previewCard.contains(event.target)) return;
        if (event.relatedTarget instanceof Node && previewCard.contains(event.relatedTarget)) return;
        schedulePreviewClose();
    });

    document.addEventListener('focusin', (event) => {
        const trigger = getPreviewTrigger(event.target);
        if (trigger) showPreview(trigger);
    });

    document.addEventListener('focusout', (event) => {
        const trigger = getPreviewTrigger(event.target);
        if (!trigger || (event.relatedTarget instanceof Node && trigger.contains(event.relatedTarget))) return;
        schedulePreviewClose();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closePreview();
    });

    window.addEventListener('resize', positionPreview);
    window.addEventListener('scroll', positionPreview, true);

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
        text.textContent = item.mensaje_resumen || item.mensaje || '';
        if (item.mensaje_truncado) {
            link.classList.add('notif-preview-trigger');
            link.dataset.notifPreview = item.mensaje || '';
            link.dataset.notifTitle = item.asunto || item.etiqueta || '';
        }

        const meta = document.createElement('span');
        meta.className = 'notif-item-meta';
        meta.textContent = [item.etiqueta, item.fecha].filter(Boolean).join(' · ');

        body.append(title, text, meta);
        link.append(icon, body);

        return link;
    };

    const crearGrupoDia = (item) => {
        const group = document.createElement('section');
        group.className = 'notif-day-group';
        group.dataset.day = item.fecha_dia || 'sin-fecha';
        group.dataset.count = '0';

        const heading = document.createElement('div');
        heading.className = 'notif-day-heading';

        const label = document.createElement('span');
        label.textContent = item.fecha_dia_etiqueta || 'Sin fecha';

        const count = document.createElement('span');
        count.className = 'notif-day-count';
        count.textContent = '0 avisos';

        const items = document.createElement('div');
        items.className = 'notif-day-items';

        heading.append(label, count);
        group.append(heading, items);
        list.insertBefore(group, empty);

        return group;
    };

    const agregarItem = (item) => {
        const dia = item.fecha_dia || 'sin-fecha';
        const grupo = Array.from(list.querySelectorAll('.notif-day-group'))
            .find((element) => element.dataset.day === dia) || crearGrupoDia(item);
        const destino = grupo.querySelector('.notif-day-items');
        if (!destino) return;

        destino.appendChild(crearItem(item));
        const cantidad = (parseInt(grupo.dataset.count || '0', 10) || 0) + 1;
        grupo.dataset.count = String(cantidad);
        const contador = grupo.querySelector('.notif-day-count');
        if (contador) contador.textContent = `${cantidad} avisos`;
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

                (data.items || []).forEach(agregarItem);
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
