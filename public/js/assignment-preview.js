(() => {
    const dialog = document.getElementById('company-assignment-dialog');
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const title = dialog.querySelector('#company-assignment-title');
    const description = dialog.querySelector('[data-assignment-description]');
    const results = dialog.querySelector('[data-assignment-results]');
    const editUrl = dialog.dataset.userEditUrl;
    const endpoint = dialog.dataset.endpoint;

    const showMessage = (message) => {
        results.replaceChildren();
        const paragraph = document.createElement('p');
        paragraph.className = 'company-assignment-state';
        paragraph.textContent = message;
        results.append(paragraph);
    };

    const renderUsers = (users) => {
        results.replaceChildren();
        if (users.length === 0) {
            showMessage('No hay usuarios asignados a este registro.');
            return;
        }

        const groupedUsers = new Map();
        users.forEach((user) => {
            if (!groupedUsers.has(user.id_usuario)) {
                groupedUsers.set(user.id_usuario, {
                    ...user,
                    projects: new Map(),
                });
            }
            if (user.id_proyecto) {
                groupedUsers.get(user.id_usuario).projects.set(user.id_proyecto, user.nombre_proyecto);
            }
        });

        const list = document.createElement('ul');
        list.className = 'company-assignment-list';
        groupedUsers.forEach((user) => {
            const item = document.createElement('li');
            item.className = 'company-assignment-person';

            const details = document.createElement('div');
            const name = document.createElement('span');
            name.className = 'company-assignment-person__name';
            name.textContent = `${user.apellidos ?? ''}, ${user.nombres ?? ''}`.trim().replace(/^,|,$/g, '');
            details.append(name);

            const meta = document.createElement('span');
            meta.className = 'company-assignment-person__meta';
            const profile = [
                user.nombre_rol,
                user.cargos_asignados ? `Cargo(s): ${user.cargos_asignados}` : '',
                user.areas_asignadas ? `Área(s): ${user.areas_asignadas}` : '',
            ].filter(Boolean).join(' · ');
            meta.textContent = `DNI: ${user.dni ?? '—'}${profile ? ` · ${profile}` : ''}`;
            details.append(meta);

            const sharedAssignments = [];
            if (Number(user.cantidad_cargos) > 1) {
                sharedAssignments.push(`Compartido con otros cargos: ${user.cargos_asignados}`);
            }
            if (Number(user.cantidad_areas) > 1) {
                sharedAssignments.push(`Compartido con otras áreas: ${user.areas_asignadas}`);
            }
            if (sharedAssignments.length > 0) {
                const shared = document.createElement('span');
                shared.className = 'company-assignment-person__shared';
                shared.textContent = sharedAssignments.join(' · ');
                details.append(shared);
            }

            if (user.nombre_rol === 'Jefe_Proyectos') {
                const responsibility = document.createElement('span');
                responsibility.className = 'company-assignment-person__responsibility';
                responsibility.textContent = 'Jefe de Proyecto';
                details.append(responsibility);
            } else if (
                ['Residente_Obra', 'Supervisor_Campo'].includes(user.nombre_rol)
                && (user.es_responsable === 1 || user.es_responsable === '1')
            ) {
                const responsibility = document.createElement('span');
                responsibility.className = 'company-assignment-person__responsibility';
                responsibility.textContent = 'Responsable de apoyo';
                details.append(responsibility);
            }

            const projects = document.createElement('span');
            projects.className = 'company-assignment-person__projects';
            projects.textContent = user.projects.size > 0
                ? `Proyectos: ${Array.from(user.projects.values()).join(', ')}`
                : 'Sin proyecto asignado';
            details.append(projects);

            const status = document.createElement('span');
            status.className = `company-assignment-person__status${user.estado === 'Activo' ? ' company-assignment-person__status--active' : ''}`;
            status.textContent = user.estado || 'Estado no disponible';
            details.append(status);

            const edit = document.createElement('a');
            edit.className = 'company-assignment-edit';
            edit.href = `${editUrl}&id=${encodeURIComponent(user.id_usuario)}`;
            edit.textContent = 'Editar asignación';
            edit.setAttribute('aria-label', `Editar asignaciones de ${name.textContent}`);

            item.append(details, edit);
            list.append(item);
        });
        results.append(list);
    };

    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-company-assignment-trigger]');
        if (!trigger) {
            return;
        }

        const url = new URL(endpoint, window.location.href);
        url.searchParams.set('tipo', trigger.dataset.type);
        url.searchParams.set('id', trigger.dataset.id);
        title.textContent = trigger.dataset.title || 'Personal asignado';
        description.textContent = 'Consultando personal y proyectos asignados…';
        showMessage('Cargando asignaciones…');
        dialog.showModal();

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.error || 'No se pudieron consultar las asignaciones.');
            }
            if (!Array.isArray(payload.usuarios)) {
                throw new Error('La respuesta de asignaciones no tiene el formato esperado.');
            }
            description.textContent = `${payload.usuarios.length} asignaciones encontradas.`;
            renderUsers(payload.usuarios);
        } catch (error) {
            description.textContent = 'No fue posible cargar el personal asignado.';
            showMessage(error.message || 'Ocurrió un error al consultar las asignaciones.');
        }
    });

    dialog.querySelector('[data-assignment-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
})();
