<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos']);
$esJefeProyecto = strtolower((string) ($_SESSION['user_role'] ?? '')) === 'jefe_proyectos';
$returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
$urlVolverProyectos = $esJefeProyecto
    ? BASE_PATH . 'index.php?uri=dashboard/empleado#mis-proyectos'
    : app_navigation_url('adminEmpresa/crudProyectos', $returnRoute);
$equipoAgrupado = [];
foreach ($equipo as $persona) {
    $idUsuario = (int) $persona['id_usuario'];
    if (!isset($equipoAgrupado[$idUsuario])) {
        $equipoAgrupado[$idUsuario] = $persona;
        $equipoAgrupado[$idUsuario]['proyectos'] = [];
    }
    if (!empty($persona['nombre_proyecto'])) {
        $equipoAgrupado[$idUsuario]['proyectos'][$persona['id_proyecto']] = $persona['nombre_proyecto'];
    }
}
uasort($equipoAgrupado, static function (array $a, array $b): int {
    $prioridad = static function (array $persona): int {
        if (($persona['nombre_rol'] ?? '') === 'Jefe_Proyectos') {
            return 0;
        }
        if (in_array($persona['nombre_rol'] ?? '', ['Residente_Obra', 'Supervisor_Campo'], true)) {
            return 1;
        }
        return 2;
    };
    return ($prioridad($a) <=> $prioridad($b))
        ?: strcasecmp((string) ($a['nombre_rol'] ?? ''), (string) ($b['nombre_rol'] ?? ''))
        ?: strcasecmp(
            (string) ($a['apellidos'] ?? '') . ' ' . (string) ($a['nombres'] ?? ''),
            (string) ($b['apellidos'] ?? '') . ' ' . (string) ($b['nombres'] ?? '')
        );
});
$estadoClass = strtolower(str_replace(' ', '-', trim($proyecto['estado_proyecto'] ?? '')));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($proyecto['nombre_proyecto']) ?> - AiaReportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/empresa-admin.css?v=20261202">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/footer.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
</head>
<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="project-detail-back">
                <a href="<?= htmlspecialchars($urlVolverProyectos, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <?= $esJefeProyecto ? 'Volver a mis proyectos' : 'Volver a proyectos' ?>
                </a>
            </div>
            <header class="project-detail-header">
                <div>
                    <span class="project-admin-status project-admin-status--<?= htmlspecialchars($estadoClass, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($proyecto['estado_proyecto']) ?>
                    </span>
                    <h2><?= htmlspecialchars($proyecto['nombre_proyecto']) ?></h2>
                    <p><i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <?= htmlspecialchars($proyecto['ubicacion_nombre'] ?: 'Ubicación no especificada') ?>
                        · <?= htmlspecialchars($proyecto['tipo_lugar'] ?? '') ?>
                    </p>
                </div>
                <?php if ($esEditable): ?>
                    <a class="panel-btn panel-btn--primary" href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/detalleProyecto') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>&amp;return_parent=<?= urlencode($returnRoute) ?>">
                        <i class="bi bi-pencil" aria-hidden="true"></i> Editar proyecto
                    </a>
                <?php endif; ?>
            </header>

            <?php if ($message): ?>
                <div class="alert alert-<?= htmlspecialchars($messageType ?? 'info', ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <section class="project-detail-metrics" aria-label="Indicadores del proyecto">
                <?php if ($puedeAdministrar): ?>
                    <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/personalAsignado&amp;tipo=proyecto&amp;id=<?= (int) $proyecto['id_proyecto'] ?>">
                        <strong><?= (int) ($proyecto['personas_asignadas'] ?? 0) ?></strong>
                        <span>personas activas</span>
                    </a>
                <?php else: ?>
                    <div>
                        <strong><?= (int) ($proyecto['personas_asignadas'] ?? 0) ?></strong>
                        <span>personas activas</span>
                    </div>
                <?php endif; ?>
                <a href="<?= BASE_PATH ?>index.php?uri=asistencia/historialAsistenciaEmpleado&amp;modo=global&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>&amp;from=<?= date('Y-m-d') ?>&amp;to=<?= date('Y-m-d') ?>">
                    <strong><?= (int) ($proyecto['asistencias_hoy'] ?? 0) ?></strong>
                    <span>asistencias hoy</span>
                </a>
                <a href="<?= BASE_PATH ?>index.php?uri=informes/informesPorProyecto&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                    <strong><?= (int) ($proyecto['informes_total'] ?? 0) ?></strong>
                    <span>informes semanales · <?= (int) ($proyecto['informes_pendientes'] ?? 0) ?> pendientes</span>
                </a>
            </section>

            <div class="project-detail-columns">
                <section class="project-detail-panel">
                    <div class="project-detail-panel__heading">
                        <div>
                            <h3>Responsable del proyecto</h3>
                            <p>El Jefe de Proyecto revisa informes y justificaciones de este proyecto.</p>
                        </div>
                        <?php if (!empty($proyecto['jefe_proyecto'])): ?>
                            <span class="project-role-badge project-role-badge--lead">Jefatura asignada</span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($proyecto['jefe_proyecto'])): ?>
                        <p class="project-detail-lead">
                            <i class="bi bi-person-badge" aria-hidden="true"></i>
                            <?= htmlspecialchars($proyecto['jefe_proyecto']) ?>
                        </p>
                    <?php else: ?>
                        <p class="project-detail-warning">
                            Aún no tiene Jefe de Proyecto. No se pueden agregar miembros hasta asignarlo.
                        </p>
                    <?php endif; ?>

                    <?php if ($esEditable): ?>
                        <?php if (!empty($jefesDisponibles)): ?>
                            <form class="project-assignment-form" method="POST"
                                action="<?= BASE_PATH ?>index.php?uri=adminEmpresa/proyectos/asignarJefe">
                                <input type="hidden" name="id_proyecto" value="<?= (int) $proyecto['id_proyecto'] ?>">
                                <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                                <label for="project-lead">Jefe de Proyecto (máximo tres proyectos activos o pausados)</label>
                                <div class="project-assignment-form__controls">
                                    <select id="project-lead" name="id_usuario" required>
                                        <option value="">Seleccione un jefe</option>
                                        <?php foreach ($jefesDisponibles as $jefe): ?>
                                            <option value="<?= (int) $jefe['id_usuario'] ?>"
                                                <?= (int) ($proyecto['id_jefe_proyecto'] ?? 0) === (int) $jefe['id_usuario'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($jefe['apellidos'] . ', ' . $jefe['nombres']) ?>
                                                (<?= (int) $jefe['proyectos_activos'] ?>/3 proyectos)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn-primary">
                                        <?= !empty($proyecto['jefe_proyecto']) ? 'Reasignar jefe' : 'Asignar jefe' ?>
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="project-detail-empty">
                                No hay Jefes de Proyecto activos con cupo disponible.
                            </p>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>

                <section class="project-detail-panel">
                    <div class="project-detail-panel__heading">
                        <div>
                            <h3>Responsables de apoyo</h3>
                            <p>Hasta dos Residentes de Obra o Supervisores de Campo.</p>
                        </div>
                        <span class="project-role-badge"><?= (int) ($proyecto['apoyos_asignados'] ?? 0) ?>/2</span>
                    </div>
                    <?php if (empty($proyecto['jefe_proyecto'])): ?>
                        <p class="project-detail-empty">Asigne primero un Jefe de Proyecto.</p>
                    <?php elseif ($esEditable && !empty($apoyosDisponibles)): ?>
                        <form class="project-assignment-form" method="POST"
                            action="<?= BASE_PATH ?>index.php?uri=adminEmpresa/proyectos/asignarApoyo">
                            <input type="hidden" name="id_proyecto" value="<?= (int) $proyecto['id_proyecto'] ?>">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                            <label for="project-support">Agregar o promover un responsable de apoyo</label>
                            <div class="project-assignment-form__controls">
                                <select id="project-support" name="id_usuario" required>
                                    <option value="">Seleccione Residente o Supervisor</option>
                                    <?php foreach ($apoyosDisponibles as $apoyo): ?>
                                        <option value="<?= (int) $apoyo['id_usuario'] ?>">
                                            <?= htmlspecialchars($apoyo['apellidos'] . ', ' . $apoyo['nombres']) ?>
                                            · <?= htmlspecialchars(str_replace('_', ' ', $apoyo['nombre_rol'])) ?>
                                            <?= !empty($apoyo['es_apoyo_actual']) ? ' (ya asignado)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn-primary">Asignar apoyo</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="project-detail-empty">No hay cupos ni candidatos de apoyo disponibles.</p>
                    <?php endif; ?>
                </section>
            </div>

            <section class="project-detail-panel project-detail-team">
                <span id="project-team" class="project-detail-anchor" aria-hidden="true"></span>
                <div class="project-detail-panel__heading">
                    <div>
                        <h3>Personal asignado</h3>
                        <p>La asignación de personal se habilita después de registrar al jefe del proyecto.</p>
                    </div>
                    <div class="project-detail-team__links">
                        <a class="project-detail-secondary-link" href="<?= app_navigation_url('adminEmpresa/trazabilidadProyecto', 'adminEmpresa/detalleProyecto') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>&amp;return_parent=<?= urlencode($returnRoute) ?>">
                            Trazabilidad del personal <i class="bi bi-clock-history" aria-hidden="true"></i>
                        </a>
                        <?php if ($puedeAdministrar): ?>
                            <a class="project-detail-secondary-link" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/gestionUsuarios">
                                Administrar usuarios <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (empty($equipoAgrupado)): ?>
                    <p class="project-detail-empty">No hay personal operativo asignado.</p>
                <?php else: ?>
                    <ul class="project-detail-member-list">
                        <?php foreach ($equipoAgrupado as $persona): ?>
                            <?php
                            $esJefe = ($persona['nombre_rol'] ?? '') === 'Jefe_Proyectos';
                            $esApoyo = !$esJefe
                                && in_array($persona['nombre_rol'] ?? '', ['Residente_Obra', 'Supervisor_Campo'], true)
                                && (int) ($persona['es_responsable'] ?? 0) === 1;
                            ?>
                            <li class="<?= $esJefe ? 'project-detail-member--lead' : '' ?>">
                                <div>
                                    <strong><?= htmlspecialchars($persona['apellidos'] . ', ' . $persona['nombres']) ?></strong>
                                    <span>
                                        <?= htmlspecialchars(str_replace('_', ' ', $persona['nombre_rol'] ?? '')) ?>
                                        <?php if (!empty($persona['nombre_cargo'])): ?>
                                            · <?= htmlspecialchars($persona['nombre_cargo']) ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="project-detail-member-list__actions">
                                    <?php if ($esJefe): ?>
                                        <span class="project-role-badge project-role-badge--lead">Jefe</span>
                                    <?php elseif ($esApoyo): ?>
                                        <span class="project-role-badge">Apoyo</span>
                                    <?php endif; ?>
                                    <?php if ($esEditable): ?>
                                        <button
                                            type="button"
                                            class="panel-btn panel-btn--ghost panel-btn--sm"
                                            data-reassign-user="<?= (int) $persona['id_usuario'] ?>"
                                            data-reassign-name="<?= htmlspecialchars($persona['apellidos'] . ', ' . $persona['nombres'], ENT_QUOTES, 'UTF-8') ?>"
                                            aria-haspopup="dialog">
                                            Reasignar
                                        </button>
                                        <form method="POST" action="<?= BASE_PATH ?>index.php?uri=adminEmpresa/proyectos/retirarUsuario">
                                            <input type="hidden" name="id_proyecto" value="<?= (int) $proyecto['id_proyecto'] ?>">
                                            <input type="hidden" name="id_usuario" value="<?= (int) $persona['id_usuario'] ?>">
                                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="panel-btn panel-btn--danger panel-btn--sm">Liberar usuario</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <?php if ($esEditable): ?>
                <dialog class="project-reassign-dialog" id="project-reassign-dialog"
                    aria-labelledby="project-reassign-title" aria-describedby="project-reassign-hint">
                    <form method="POST" action="<?= BASE_PATH ?>index.php?uri=adminEmpresa/proyectos/reasignarUsuario">
                        <header class="project-reassign-dialog__head">
                            <div>
                                <p class="panel-eyebrow">Gestión de proyecto</p>
                                <h2 id="project-reassign-title">Reasignar usuario</h2>
                                <p id="project-reassign-user"></p>
                            </div>
                            <button class="panel-icon-btn panel-icon-btn--danger" type="button" data-close-reassign aria-label="Cerrar ventana">
                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                            </button>
                        </header>
                        <div class="project-reassign-dialog__body">
                            <input type="hidden" name="id_proyecto_origen" value="<?= (int) $proyecto['id_proyecto'] ?>">
                            <input type="hidden" name="id_usuario" id="project-reassign-user-id">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                            <label for="project-reassign-destination">Proyecto destino</label>
                            <select id="project-reassign-destination" name="id_proyecto_destino" required>
                                <option value="">Selecciona un proyecto destino</option>
                                <?php foreach ($proyectosDisponibles as $proyectoDestino): ?>
                                    <option value="<?= (int) $proyectoDestino['id_proyecto'] ?>">
                                        <?= htmlspecialchars((string) $proyectoDestino['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$proyectosDisponibles): ?>
                                <p class="project-reassign-dialog__hint" id="project-reassign-hint">No hay otros proyectos activos disponibles.</p>
                            <?php else: ?>
                                <p class="project-reassign-dialog__hint" id="project-reassign-hint">Se validarán las responsabilidades y los cupos del proyecto destino.</p>
                            <?php endif; ?>
                        </div>
                        <footer class="project-reassign-dialog__actions">
                            <button class="panel-btn panel-btn--ghost" type="button" data-close-reassign>Cancelar</button>
                            <button class="panel-btn panel-btn--primary" type="submit" <?= !$proyectosDisponibles ? 'disabled' : '' ?>>Reasignar usuario</button>
                        </footer>
                    </form>
                </dialog>
            <?php endif; ?>

            <?php if ($puedeAdministrar): ?>
                <section class="project-detail-panel project-detail-global">
                    <div class="project-detail-panel__heading">
                        <div>
                            <h3>Supervisión global</h3>
                            <p>Gerencia y Administración tienen acceso a todos los proyectos; no ocupan cupos del equipo.</p>
                        </div>
                    </div>
                    <div class="project-global-list">
                        <?php foreach ($supervisionGlobal as $responsable): ?>
                            <span>
                                <i class="bi bi-shield-check" aria-hidden="true"></i>
                                <?= htmlspecialchars($responsable['nombres'] . ' ' . $responsable['apellidos']) ?>
                                <small><?= htmlspecialchars(str_replace('_', ' ', $responsable['nombre_rol'])) ?></small>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <nav class="project-detail-quick-links" aria-label="Accesos rápidos del proyecto">
                <a href="<?= BASE_PATH ?>index.php?uri=informes/informesPorProyecto&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                    <i class="bi bi-file-earmark-text" aria-hidden="true"></i> Revisar informes
                </a>
                <a href="<?= BASE_PATH ?>index.php?uri=asistencia/historialAsistenciaEmpleado&amp;modo=global&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                    <i class="bi bi-clock-history" aria-hidden="true"></i> Ver asistencias
                </a>
                <a href="<?= app_navigation_url('adminEmpresa/trazabilidadProyecto', 'adminEmpresa/detalleProyecto') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>&amp;return_parent=<?= urlencode($returnRoute) ?>">
                    <i class="bi bi-person-lines-fill" aria-hidden="true"></i> Trazabilidad del personal
                </a>
                <?php if ($puedeAdministrar): ?>
                    <a href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/detalleProyecto') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>&amp;return_parent=<?= urlencode($returnRoute) ?>">
                        <i class="bi bi-gear" aria-hidden="true"></i> Configuración del proyecto
                    </a>
                <?php endif; ?>
            </nav>

            <?php if (
                $puedeAdministrar
                && $proyecto['estado_proyecto'] !== 'Finalizado'
                && (int) $proyecto['id_proyecto'] !== \App\Models\ProyectoModel::CENTRAL_OFFICE_PROJECT_ID
            ): ?>
                <section class="project-detail-panel project-close-panel" aria-labelledby="project-close-title">
                    <div class="project-detail-panel__heading">
                        <div>
                            <h3 id="project-close-title">Cierre del proyecto</h3>
                            <p>Consulta los requisitos antes de confirmar el cierre.</p>
                        </div>
                        <button
                            type="button"
                            class="panel-btn panel-btn--danger project-close-trigger"
                            aria-expanded="false"
                            aria-controls="project-close-details"
                            data-close-pending="<?= htmlspecialchars(json_encode($cierre['pendientes'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-folder-check" aria-hidden="true"></i> Cerrar proyecto
                        </button>
                    </div>
                    <div class="project-close-details" id="project-close-details" hidden>
                        <div class="project-close-message" id="project-close-feedback" aria-live="polite"></div>
                        <ul class="project-close-checklist">
                            <li class="<?= (int) ($cierre['informes_pendientes'] ?? 0) === 0 ? 'is-complete' : 'is-pending' ?>">
                                <span>
                                    Informes semanales aprobados o archivados
                                    <strong><?= (int) ($cierre['informes_pendientes'] ?? 0) ?> pendientes</strong>
                                </span>
                                <?php if ((int) ($cierre['informes_pendientes'] ?? 0) > 0): ?>
                                    <a href="<?= BASE_PATH ?>index.php?uri=informes/informesPorProyecto&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                                        Revisar informes
                                    </a>
                                <?php else: ?>
                                    <span class="project-close-state">Completo</span>
                                <?php endif; ?>
                            </li>
                            <li class="<?= (int) ($cierre['personas_asignadas'] ?? 0) === 0 ? 'is-complete' : 'is-pending' ?>">
                                <span>
                                    Personal liberado o reasignado
                                    <strong><?= (int) ($cierre['personas_asignadas'] ?? 0) ?> asignados</strong>
                                </span>
                                <?php if ((int) ($cierre['personas_asignadas'] ?? 0) > 0): ?>
                                    <a href="#project-team">Ir al personal asignado</a>
                                <?php else: ?>
                                    <span class="project-close-state">Completo</span>
                                <?php endif; ?>
                            </li>
                            <li class="<?= !empty($cierre['fecha_cumplida']) ? 'is-complete' : 'is-pending' ?>">
                                <span>
                                    Fecha de culminación alcanzada
                                    <strong>
                                        <?= !empty($cierre['fecha_definida'])
                                            ? htmlspecialchars((string) $cierre['fecha_fin_estimada'], ENT_QUOTES, 'UTF-8')
                                            : 'Sin fecha definida' ?>
                                    </strong>
                                </span>
                                <?php if (empty($cierre['fecha_cumplida'])): ?>
                                    <a href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/detalleProyecto') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>&amp;return_parent=<?= urlencode($returnRoute) ?>">
                                        Corregir fecha
                                    </a>
                                <?php else: ?>
                                    <span class="project-close-state">Completo</span>
                                <?php endif; ?>
                            </li>
                        </ul>
                        <?php if (!empty($cierre['puede_cerrar'])): ?>
                            <form method="POST" action="<?= BASE_PATH ?>index.php?uri=adminEmpresa/proyectos/cerrar">
                                <input type="hidden" name="id_proyecto" value="<?= (int) $proyecto['id_proyecto'] ?>">
                                <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="panel-btn panel-btn--danger">
                                    <i class="bi bi-check2-circle" aria-hidden="true"></i> Confirmar cierre
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
    <script>
        (() => {
            const dialog = document.getElementById('project-reassign-dialog');
            const userId = document.getElementById('project-reassign-user-id');
            const userLabel = document.getElementById('project-reassign-user');
            const destination = document.getElementById('project-reassign-destination');

            if (dialog && userId && userLabel && destination) {
                document.querySelectorAll('[data-reassign-user]').forEach((trigger) => {
                    trigger.addEventListener('click', () => {
                        userId.value = trigger.dataset.reassignUser || '';
                        userLabel.textContent = trigger.dataset.reassignName || '';
                        destination.value = '';
                        dialog.showModal();
                        destination.focus();
                    });
                });
                dialog.querySelectorAll('[data-close-reassign]').forEach((button) => {
                    button.addEventListener('click', () => dialog.close());
                });
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            }

            const closeTrigger = document.querySelector('.project-close-trigger');
            const closeDetails = document.getElementById('project-close-details');
            const closeFeedback = document.getElementById('project-close-feedback');
            if (closeTrigger && closeDetails && closeFeedback) {
                closeTrigger.addEventListener('click', () => {
                    const isExpanded = closeTrigger.getAttribute('aria-expanded') === 'true';
                    closeTrigger.setAttribute('aria-expanded', String(!isExpanded));
                    closeDetails.hidden = isExpanded;
                    if (isExpanded) {
                        return;
                    }

                    try {
                        const pendientes = JSON.parse(closeTrigger.dataset.closePending || '[]');
                        if (!Array.isArray(pendientes)) {
                            throw new Error('Invalid project close requirements.');
                        }
                        if (pendientes.length > 0) {
                            closeFeedback.textContent = 'Para cerrar el proyecto, complete: ' + pendientes.join(' ');
                            closeFeedback.className = 'project-close-message project-close-message--pending';
                            closeFeedback.setAttribute('role', 'alert');
                        } else {
                            closeFeedback.textContent = 'Todos los requisitos están completos. Confirma el cierre para finalizar el proyecto.';
                            closeFeedback.className = 'project-close-message project-close-message--ready';
                            closeFeedback.setAttribute('role', 'status');
                        }
                    } catch (error) {
                        closeFeedback.textContent = 'No se pudieron cargar los requisitos pendientes. Actualiza la página e inténtalo de nuevo.';
                        closeFeedback.className = 'project-close-message project-close-message--pending';
                        closeFeedback.setAttribute('role', 'alert');
                    }
                });
            }
        })();
    </script>
</body>
</html>
