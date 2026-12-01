<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);
$returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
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
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/empresa-admin.css?v=20261201">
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
                <a href="<?= app_navigation_url('adminEmpresa/crudProyectos', $returnRoute) ?>">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a proyectos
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
                <?php if ($proyecto['estado_proyecto'] !== 'Finalizado'): ?>
                    <a class="btn-primary" href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/detalleProyecto') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>">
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
                <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/personalAsignado&amp;tipo=proyecto&amp;id=<?= (int) $proyecto['id_proyecto'] ?>">
                    <strong><?= (int) ($proyecto['personas_asignadas'] ?? 0) ?></strong>
                    <span>personas activas</span>
                </a>
                <a href="<?= BASE_PATH ?>index.php?uri=asistencia/historialAsistenciaEmpleado&amp;modo=global&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>&amp;from=<?= date('Y-m-d') ?>&amp;to=<?= date('Y-m-d') ?>">
                    <strong><?= (int) ($proyecto['asistencias_hoy'] ?? 0) ?></strong>
                    <span>asistencias hoy</span>
                </a>
                <a href="<?= BASE_PATH ?>index.php?uri=informes/informesPorProyecto&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                    <strong><?= (int) ($proyecto['informes_total'] ?? 0) ?></strong>
                    <span>informes · <?= (int) ($proyecto['informes_pendientes'] ?? 0) ?> pendientes</span>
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
                    <div style="display:flex;gap:12px;flex-wrap:wrap;">
                        <a class="project-detail-secondary-link" href="<?= app_navigation_url('adminEmpresa/trazabilidadProyecto', 'adminEmpresa/detalleProyecto') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>">
                            Trazabilidad del personal <i class="bi bi-clock-history" aria-hidden="true"></i>
                        </a>
                        <a class="project-detail-secondary-link" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/gestionUsuarios">
                            Administrar usuarios <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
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
                                    <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/altaUsuario&amp;id=<?= (int) $persona['id_usuario'] ?>">
                                        Editar asignación
                                    </a>
                                    <?php if ($esEditable): ?>
                                        <form method="POST" action="<?= BASE_PATH ?>index.php?uri=adminEmpresa/proyectos/retirarUsuario">
                                            <input type="hidden" name="id_proyecto" value="<?= (int) $proyecto['id_proyecto'] ?>">
                                            <input type="hidden" name="id_usuario" value="<?= (int) $persona['id_usuario'] ?>">
                                            <button type="submit" class="project-detail-release-link">Liberar proyecto</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <?php if (
                $proyecto['estado_proyecto'] !== 'Finalizado'
                && (int) $proyecto['id_proyecto'] !== \App\Models\ProyectoModel::CENTRAL_OFFICE_PROJECT_ID
            ): ?>
                <section class="project-detail-panel project-close-panel" aria-labelledby="project-close-title">
                    <div class="project-detail-panel__heading">
                        <div>
                            <h3 id="project-close-title">Requisitos para cerrar el proyecto</h3>
                            <p>El cierre solo se habilita cuando se cumplen todas las condiciones.</p>
                        </div>
                    </div>
                    <?php if (!empty($cierre['pendientes'])): ?>
                        <div class="project-detail-warning" role="alert">
                            El proyecto aún no se puede cerrar. Atienda los requisitos resaltados.
                        </div>
                    <?php endif; ?>
                    <ul class="project-close-checklist">
                        <li class="<?= (int) $cierre['informes_pendientes'] === 0 ? 'is-complete' : 'is-pending' ?>">
                            <span>
                                Informes semanales aprobados o archivados
                                <strong><?= (int) $cierre['informes_pendientes'] ?> pendientes</strong>
                            </span>
                            <?php if ((int) $cierre['informes_pendientes'] > 0): ?>
                                <a href="<?= BASE_PATH ?>index.php?uri=informes/informesPorProyecto&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                                    Revisar informes
                                </a>
                            <?php else: ?>
                                <span class="project-close-state">Completo</span>
                            <?php endif; ?>
                        </li>
                        <li class="<?= (int) $cierre['personas_asignadas'] === 0 ? 'is-complete' : 'is-pending' ?>">
                            <span>
                                Empleados liberados o reasignados
                                <strong><?= (int) $cierre['personas_asignadas'] ?> asignados</strong>
                            </span>
                            <?php if ((int) $cierre['personas_asignadas'] > 0): ?>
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
                                <a href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/detalleProyecto') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>">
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
                            <button type="submit" class="btn-primary">Cerrar proyecto</button>
                        </form>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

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

            <nav class="project-detail-quick-links" aria-label="Accesos rápidos del proyecto">
                <a href="<?= BASE_PATH ?>index.php?uri=informes/informesPorProyecto&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                    <i class="bi bi-file-earmark-text" aria-hidden="true"></i> Revisar informes
                </a>
                <a href="<?= BASE_PATH ?>index.php?uri=asistencia/historialAsistenciaEmpleado&amp;modo=global&amp;proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                    <i class="bi bi-clock-history" aria-hidden="true"></i> Ver asistencias
                </a>
                <a href="<?= app_navigation_url('adminUsuarios/historialAsignaciones', 'adminEmpresa/detalleProyecto') ?>&amp;tipo=Proyecto&amp;busqueda=<?= rawurlencode((string) $proyecto['nombre_proyecto']) ?>">
                    <i class="bi bi-person-lines-fill" aria-hidden="true"></i> Trazabilidad del personal
                </a>
                <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/agregarProyecto&amp;id=<?= (int) $proyecto['id_proyecto'] ?>">
                    <i class="bi bi-gear" aria-hidden="true"></i> Configuración del proyecto
                </a>
            </nav>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
