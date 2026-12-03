<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/navigation.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);
require_once __DIR__ . '/../layout/pager.php';
$usuario = $trazabilidad['usuario'];
$asignaciones = $trazabilidad['asignaciones_actuales'];
$eventos = $trazabilidad['eventos'];
$puedeGestionarAsignaciones = (string) ($usuario['nombre_rol'] ?? '') !== 'Admin';
$nombreCompleto = trim((string) $usuario['nombres'] . ' ' . (string) $usuario['apellidos']);
$nombreJs = json_encode(
    $nombreCompleto,
    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP
);
$returnRoute = app_navigation_return_route('adminUsuarios', 'adminUsuarios/detalleUsuario');
$returnParentSolicitado = trim((string) ($_GET['return_parent'] ?? ''), '/');
$rutasPermitidas = app_navigation_allowed_return_routes()['adminUsuarios'] ?? [];
$returnParent = in_array($returnParentSolicitado, $rutasPermitidas, true)
    ? $returnParentSolicitado
    : 'adminUsuarios/crudUsuarios';
$urlRegreso = app_navigation_url($returnRoute);
if ($returnRoute === 'adminUsuarios/detalleUsuario') {
    $urlRegreso .= '&id=' . (int) $usuario['id_usuario'];
    if ($returnParent !== '') {
        $urlRegreso .= '&return_parent=' . rawurlencode($returnParent);
    }
}
$urlPagina = static function (int $numero) use ($returnRoute, $returnParent, $usuario): string {
    $url = app_navigation_url('adminUsuarios/trazabilidadUsuario', $returnRoute)
        . '&id=' . (int) $usuario['id_usuario']
        . '&pagina=' . $numero
        . '&return_parent=' . rawurlencode($returnParent);
    return $url;
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trazabilidad de <?= htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos'], ENT_QUOTES, 'UTF-8') ?> - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/footer.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
</head>
<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="panel-page">
            <header class="panel-head">
                <div>
                    <p class="panel-eyebrow">Trazabilidad del personal</p>
                    <h1 class="panel-title">
                        <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <p class="panel-subtitle">
                        <?= htmlspecialchars(str_replace('_', ' ', $usuario['nombre_rol']), ENT_QUOTES, 'UTF-8') ?>
                        · <?= htmlspecialchars($usuario['estado'], ENT_QUOTES, 'UTF-8') ?>
                        · Alta en sistema: <?= htmlspecialchars((string) ($usuario['fecha_registro'] ?? 'No registrada'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
                <div class="panel-actions">
                    <a class="panel-btn panel-btn--ghost" href="<?= htmlspecialchars($urlRegreso, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver
                    </a>
                </div>
            </header>

            <section class="panel-card">
                <div class="panel-card__head">
                    <div>
                        <h2>Asignaciones actuales</h2>
                        <p>Reasigna o libera las asociaciones vigentes de esta persona.</p>
                    </div>
                </div>
                <div class="panel-card__body user-assignment-grid">
                    <article class="user-assignment-card">
                        <h3><i class="bi bi-grid-1x2" aria-hidden="true"></i> Áreas</h3>
                        <?php if ($asignaciones['areas']): ?>
                            <ul>
                                <?php foreach ($asignaciones['areas'] as $area): ?>
                                    <li><?= htmlspecialchars($area['nombre_area'], ENT_QUOTES, 'UTF-8') ?><?= (int) $area['es_principal'] === 1 ? ' · Principal' : '' ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>Sin áreas asignadas.</p>
                        <?php endif; ?>
                        <?php if ($puedeGestionarAsignaciones): ?>
                            <div class="assignment-action-group">
                                <button class="panel-btn panel-btn--ghost" type="button" onclick="abrirAsignacion('area', <?= (int) $usuario['id_usuario'] ?>, <?= htmlspecialchars($nombreJs, ENT_QUOTES, 'UTF-8') ?>)">Reasignar</button>
                                <button class="panel-btn panel-btn--danger" type="button" <?= $asignaciones['areas'] ? '' : 'disabled' ?> onclick="liberarAsignacion('area', <?= (int) $usuario['id_usuario'] ?>)">Liberar</button>
                            </div>
                        <?php endif; ?>
                    </article>
                    <article class="user-assignment-card">
                        <h3><i class="bi bi-briefcase" aria-hidden="true"></i> Cargos</h3>
                        <?php if ($asignaciones['cargos']): ?>
                            <ul>
                                <?php foreach ($asignaciones['cargos'] as $cargo): ?>
                                    <li><?= htmlspecialchars($cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($cargo['estado_cargo'], ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>Sin cargos activos.</p>
                        <?php endif; ?>
                        <?php if ($puedeGestionarAsignaciones): ?>
                            <div class="assignment-action-group">
                                <button class="panel-btn panel-btn--ghost" type="button" onclick="abrirAsignacion('cargo', <?= (int) $usuario['id_usuario'] ?>, <?= htmlspecialchars($nombreJs, ENT_QUOTES, 'UTF-8') ?>)">Reasignar</button>
                                <button class="panel-btn panel-btn--danger" type="button" <?= $asignaciones['cargos'] ? '' : 'disabled' ?> onclick="liberarAsignacion('cargo', <?= (int) $usuario['id_usuario'] ?>)">Liberar</button>
                            </div>
                        <?php endif; ?>
                    </article>
                    <article class="user-assignment-card">
                        <h3><i class="bi bi-diagram-3" aria-hidden="true"></i> Proyectos</h3>
                        <?php if ($asignaciones['proyectos']): ?>
                            <ul>
                                <?php foreach ($asignaciones['proyectos'] as $proyecto): ?>
                                    <li><?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?> · desde <?= htmlspecialchars((string) ($proyecto['fecha_asignacion'] ?? 'fecha no registrada'), ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>Sin proyectos asignados.</p>
                        <?php endif; ?>
                        <?php if ($puedeGestionarAsignaciones): ?>
                            <div class="assignment-action-group">
                                <button class="panel-btn panel-btn--ghost" type="button" onclick="abrirAsignacion('proyecto', <?= (int) $usuario['id_usuario'] ?>, <?= htmlspecialchars($nombreJs, ENT_QUOTES, 'UTF-8') ?>)">Reasignar</button>
                                <button class="panel-btn panel-btn--danger" type="button" <?= $asignaciones['proyectos'] ? '' : 'disabled' ?> onclick="liberarAsignacion('proyecto', <?= (int) $usuario['id_usuario'] ?>)">Liberar</button>
                            </div>
                        <?php endif; ?>
                    </article>
                </div>
            </section>

            <div class="panel-card panel-card__body" role="note">
                La fecha de alta corresponde al registro de la cuenta. Solo se muestran los movimientos disponibles en el historial.
            </div>

            <section class="panel-card">
                <div class="panel-card__head">
                    <div>
                        <h2>Movimientos de asignación</h2>
                        <p>Incluye tipo de cambio, valor anterior y nuevo, fecha y responsable. Se muestran 20 por página.</p>
                    </div>
                </div>
                <div class="panel-table-wrap movement-table-wrap">
                    <table class="panel-table movement-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Movimiento</th>
                                <th>Anterior</th>
                                <th>Nuevo</th>
                                <th>Registrado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$eventos): ?>
                                <tr><td colspan="6"><div class="panel-empty"><strong>Sin movimientos</strong><span>No hay asignaciones anteriores registradas para este usuario.</span></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($eventos as $evento): ?>
                                    <?php
                                    $tipo = [
                                        'Area' => 'Área',
                                        'Cargo' => 'Cargo',
                                        'Proyecto' => 'Proyecto',
                                        'Rol' => 'Rol',
                                    ][$evento['tipo_asignacion']] ?? $evento['tipo_asignacion'];
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) $evento['fecha_evento'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) $evento['accion'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) ($evento['referencia_anterior_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) ($evento['referencia_nueva_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) $evento['actor_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <footer class="panel-footer">
                    <?= panelCount($desde, $hasta, $total, 'movimientos') ?>
                    <?= panelPager($pagina, $totalPaginas, $urlPagina) ?>
                </footer>
            </section>
            </div>
        </main>
    </div>
    <div class="user-assignment-modal" id="assignmentModal" hidden role="dialog" aria-modal="true" aria-labelledby="assignmentTitle">
        <div class="user-assignment-modal__box">
            <div class="user-assignment-modal__head">
                <div>
                    <h2 id="assignmentTitle">Reasignar</h2>
                    <p id="assignmentSubtitle"></p>
                </div>
                <button class="panel-icon-btn" type="button" onclick="cerrarAsignacion()" aria-label="Cerrar ventana">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form id="assignmentForm">
                <input type="hidden" name="accion" id="assignmentAction">
                <input type="hidden" name="id_usuario" id="assignmentUser">
                <div class="form-group" data-assignment-type="area" hidden>
                    <label for="assignmentArea">Área</label>
                    <select class="panel-select" name="id_area" id="assignmentArea">
                        <option value="">Selecciona un área…</option>
                        <?php foreach ($areas as $area): ?>
                            <option value="<?= (int) $area['id_area'] ?>"><?= htmlspecialchars((string) $area['nombre_area'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="aia-check" style="margin-top:8px;"><input type="checkbox" name="es_principal" value="1" checked> Marcar como área principal</label>
                </div>
                <div class="form-group" data-assignment-type="cargo" hidden>
                    <label for="assignmentCargo">Cargo</label>
                    <select class="panel-select" name="id_cargo" id="assignmentCargo">
                        <option value="">Selecciona un cargo…</option>
                        <?php foreach ($cargos as $cargo): ?>
                            <option value="<?= (int) $cargo['id_cargo'] ?>"><?= htmlspecialchars((string) $cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" data-assignment-type="proyecto" hidden>
                    <label for="assignmentProject">Proyecto</label>
                    <select class="panel-select" name="id_proyecto" id="assignmentProject">
                        <option value="">Selecciona un proyecto…</option>
                        <?php foreach ($proyectosActivos as $proyecto): ?>
                            <option value="<?= (int) $proyecto['id_proyecto'] ?>"><?= htmlspecialchars((string) $proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="user-assignment-modal__actions">
                    <button class="panel-btn panel-btn--ghost" type="button" onclick="cerrarAsignacion()">Cancelar</button>
                    <button class="panel-btn panel-btn--primary" type="submit" id="assignmentSubmit">Guardar cambio</button>
                </div>
            </form>
        </div>
    </div>
    <div class="panel-toast" id="assignmentToast" role="status" aria-live="polite"></div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
    <script>
        const ASSIGNMENT_URL = '<?= BASE_PATH ?>index.php?uri=adminUsuarios/procesar';
        const assignmentModal = document.getElementById('assignmentModal');
        const assignmentForm = document.getElementById('assignmentForm');

        function showAssignmentToast(message, isError = false) {
            const toast = document.getElementById('assignmentToast');
            toast.textContent = message;
            toast.className = 'panel-toast is-visible ' + (isError ? 'panel-toast--error' : 'panel-toast--success');
            clearTimeout(window.__assignmentToastTimer);
            window.__assignmentToastTimer = setTimeout(() => toast.classList.remove('is-visible'), 3200);
        }

        function abrirAsignacion(tipo, id, nombre) {
            assignmentForm.reset();
            document.getElementById('assignmentAction').value = 'asignar_' + tipo;
            document.getElementById('assignmentUser').value = id;
            document.getElementById('assignmentTitle').textContent = 'Reasignar ' + ({ area: 'área', cargo: 'cargo', proyecto: 'proyecto' }[tipo]);
            document.getElementById('assignmentSubtitle').textContent = nombre;
            assignmentForm.querySelectorAll('[data-assignment-type]').forEach((field) => {
                field.hidden = field.dataset.assignmentType !== tipo;
            });
            assignmentModal.hidden = false;
        }

        function cerrarAsignacion() {
            assignmentModal.hidden = true;
            assignmentForm.reset();
        }

        function enviarAsignacion(formData) {
            const boton = document.getElementById('assignmentSubmit');
            boton.disabled = true;
            fetch(ASSIGNMENT_URL, { method: 'POST', body: formData })
                .then((response) => response.json().then((data) => ({ response, data })))
                .then(({ response, data }) => {
                    if (!response.ok || !data.success) {
                        showAssignmentToast(data.mensaje || 'No se pudo actualizar la asignación.', true);
                        return;
                    }
                    showAssignmentToast(data.mensaje || 'Asignación actualizada.');
                    cerrarAsignacion();
                    setTimeout(() => window.location.reload(), 650);
                })
                .catch(() => showAssignmentToast('No se pudo conectar con el servidor.', true))
                .finally(() => { boton.disabled = false; });
        }

        assignmentForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const data = new FormData(assignmentForm);
            const tipo = data.get('accion').replace('asignar_', '');
            const campo = { area: 'id_area', cargo: 'id_cargo', proyecto: 'id_proyecto' }[tipo];
            if (!data.get(campo)) {
                showAssignmentToast('Selecciona el nuevo valor antes de guardar.', true);
                return;
            }
            enviarAsignacion(data);
        });

        function liberarAsignacion(tipo, id) {
            if (!window.confirm('¿Liberar la asignación de ' + tipo + ' de este usuario?')) {
                return;
            }
            const data = new FormData();
            data.append('accion', 'asignar_' + tipo);
            data.append('id_usuario', id);
            data.append('id_' + tipo, '__liberar__');
            enviarAsignacion(data);
        }

        assignmentModal.addEventListener('click', (event) => {
            if (event.target === assignmentModal) {
                cerrarAsignacion();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !assignmentModal.hidden) {
                cerrarAsignacion();
            }
        });
    </script>
</body>
</html>
