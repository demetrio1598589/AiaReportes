<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$idSedeCentral = (int) $sedeCentral['id_proyecto'];
$urlInformes = BASE_PATH . 'index.php?' . http_build_query([
    'uri' => 'informes/informesPorProyecto',
    'proyecto' => $idSedeCentral,
]);
$urlAsistencias = BASE_PATH . 'index.php?' . http_build_query([
    'uri' => 'asistencia/historialAsistenciaEmpleado',
    'modo' => 'global',
    'proyecto' => $idSedeCentral,
    'from' => date('Y-m-d'),
    'to' => date('Y-m-d'),
]);
$urlGestionEquipo = app_navigation_url('adminEmpresa/detalleProyecto', 'adminEmpresa/sedeCentral')
    . '&id=' . $idSedeCentral;
$urlTrazabilidad = app_navigation_url('adminEmpresa/trazabilidadProyecto', 'adminEmpresa/sedeCentral')
    . '&id=' . $idSedeCentral
    . '&return_parent=' . urlencode('adminEmpresa/sedeCentral');
$urlConfiguracion = app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/sedeCentral')
    . '&id=' . $idSedeCentral;
$etiquetasRoles = [
    'Gerente_General' => 'Gerencia General',
    'Administrador_Oficina' => 'Administración de Oficina',
    'Jefe_Proyectos' => 'Jefes de Proyecto',
    'Residente_Obra' => 'Residentes de Obra',
    'Supervisor_Campo' => 'Supervisores de Campo',
    'Empleado' => 'Empleados',
    'Practicante' => 'Practicantes',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sede Central - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/empresa-admin.css?v=20261203">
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
            <div class="panel-page">
                <header class="panel-head">
                    <div>
                        <p class="panel-eyebrow">Seguimiento corporativo</p>
                        <h1 class="panel-title">Sede Central</h1>
                        <p class="panel-subtitle">
                            <?= htmlspecialchars($sedeCentral['ubicacion_nombre'] ?: 'Ubicación no especificada', ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost"
                            href="<?= htmlspecialchars(app_navigation_url('adminEmpresa/crudProyectos', $returnRoute), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                            Volver a proyectos
                        </a>
                    </div>
                </header>

                <section class="stat-grid" aria-label="Resumen de Sede Central">
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Usuarios activos asignados</p>
                            <p class="stat-value"><?= number_format($personalActivo) ?></p>
                            <p class="stat-hint">De <?= number_format($totalPersonal) ?> usuarios asignados a la sede</p>
                        </div>
                        <span class="stat-icon tone-violet">
                            <i class="bi bi-people" aria-hidden="true"></i>
                        </span>
                    </article>
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Personal compartido</p>
                            <p class="stat-value"><?= number_format($personalCompartido) ?></p>
                            <p class="stat-hint">Con asignación en otro proyecto activo o pausado</p>
                        </div>
                        <span class="stat-icon tone-orange">
                            <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                        </span>
                    </article>
                    <a class="stat-card stat-card--link" href="<?= htmlspecialchars($urlInformes, ENT_QUOTES, 'UTF-8') ?>">
                        <div>
                            <p class="stat-label">Informes semanales</p>
                            <p class="stat-value"><?= number_format((int) $sedeCentral['informes_semanales']) ?></p>
                            <p class="stat-hint">Consultar informes de Sede Central</p>
                        </div>
                        <span class="stat-icon tone-blue">
                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                        </span>
                    </a>
                    <a class="stat-card stat-card--link" href="<?= htmlspecialchars($urlAsistencias, ENT_QUOTES, 'UTF-8') ?>">
                        <div>
                            <p class="stat-label">Asistencias de hoy</p>
                            <p class="stat-value"><?= number_format((int) $sedeCentral['asistencias_hoy']) ?></p>
                            <p class="stat-hint">Consultar marcaciones registradas</p>
                        </div>
                        <span class="stat-icon tone-green">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                        </span>
                    </a>
                </section>

                <nav class="project-detail-quick-links" aria-label="Gestión de Sede Central">
                    <a href="<?= htmlspecialchars($urlGestionEquipo, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-people" aria-hidden="true"></i> Administrar equipo y responsables
                    </a>
                    <a href="<?= htmlspecialchars($urlTrazabilidad, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-person-lines-fill" aria-hidden="true"></i> Trazabilidad del personal
                    </a>
                    <a href="<?= htmlspecialchars($urlConfiguracion, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-gear" aria-hidden="true"></i> Configuración de Sede Central
                    </a>
                </nav>

                <section class="project-detail-panel project-detail-team" aria-labelledby="central-team-title">
                    <div class="project-detail-panel__heading">
                        <div>
                            <h2 id="central-team-title">Personal de Sede Central</h2>
                            <p>Usuarios asignados, su asistencia de hoy y otras asignaciones de proyecto.</p>
                        </div>
                    </div>

                    <?php if (empty($personalPagina)): ?>
                        <p class="project-detail-empty">No hay usuarios asignados a Sede Central.</p>
                    <?php else: ?>
                        <ul class="project-detail-member-list">
                            <?php $rolAnterior = null; ?>
                            <?php foreach ($personalPagina as $persona): ?>
                                <?php
                                $nombreRol = (string) $persona['nombre_rol'];
                                $esGerente = $nombreRol === 'Gerente_General';
                                $etiquetaRol = $etiquetasRoles[$nombreRol] ?? str_replace('_', ' ', $nombreRol);
                                if ($nombreRol !== $rolAnterior):
                                    $rolAnterior = $nombreRol;
                                ?>
                                    <li class="project-central-role-heading" role="presentation">
                                        <span><?= htmlspecialchars($etiquetaRol, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($esGerente): ?>
                                            <span class="project-central-role-heading__primary">Principales</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endif; ?>
                                <?php
                                $cargos = $persona['cargos_asignados'] ?: 'Sin cargo asignado';
                                $areas = $persona['areas_asignadas'] ?: 'Sin área asignada';
                                $asistenciaHoy = $persona['asistencia_hoy'];
                                if ($asistenciaHoy === null) {
                                    $estadoAsistencia = 'Sin marcación hoy';
                                } elseif (empty($asistenciaHoy['hora_salida'])) {
                                    $estadoAsistencia = 'En jornada desde ' . substr((string) $asistenciaHoy['hora_entrada'], 0, 5);
                                } else {
                                    $estadoAsistencia = 'Salida registrada a las ' . substr((string) $asistenciaHoy['hora_salida'], 0, 5);
                                }
                                ?>
                                <li class="<?= $esGerente ? 'project-detail-member--lead' : '' ?>">
                                    <div>
                                        <strong><?= htmlspecialchars($persona['apellidos'] . ', ' . $persona['nombres'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span>
                                            <?= htmlspecialchars(str_replace('_', ' ', $nombreRol), ENT_QUOTES, 'UTF-8') ?>
                                            · <?= htmlspecialchars($cargos, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if ($esGerente): ?>
                                            <span class="project-role-badge project-role-badge--lead">Gerencia principal</span>
                                        <?php endif; ?>
                                        <span>Área: <?= htmlspecialchars($areas, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span>Estado: <?= htmlspecialchars($persona['estado'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span>Asistencia hoy: <?= htmlspecialchars($estadoAsistencia, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="project-central-member-projects">
                                        <strong>Otros proyectos asignados</strong>
                                        <?php if (empty($persona['otros_proyectos'])): ?>
                                            <span class="project-role-badge">Sin otra asignación</span>
                                        <?php else: ?>
                                            <?php foreach ($persona['otros_proyectos'] as $otroProyecto): ?>
                                                <?php
                                                $estadoProyecto = $otroProyecto['estado_proyecto'];
                                                $claseEstadoProyecto = strtolower(str_replace(' ', '-', trim($estadoProyecto)));
                                                $urlOtroProyecto = app_navigation_url(
                                                    'adminEmpresa/detalleProyecto',
                                                    'adminEmpresa/sedeCentral'
                                                ) . '&id=' . (int) $otroProyecto['id_proyecto'];
                                                ?>
                                                <div class="project-central-member-projects__item">
                                                    <a href="<?= htmlspecialchars($urlOtroProyecto, ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($otroProyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                                                    </a>
                                                    <span class="project-admin-status project-admin-status--<?= htmlspecialchars($claseEstadoProyecto, ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($estadoProyecto ?: 'Sin estado', ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <p class="project-admin-summary">
                        Mostrando <strong><?= $desdePersonal ?></strong> a <strong><?= $hastaPersonal ?></strong> de
                        <strong><?= $totalPersonal ?></strong> usuarios asignados.
                    </p>
                    <?php if ($totalPaginasPersonal > 1): ?>
                        <nav class="pagination project-admin-pagination" aria-label="Paginación del personal de Sede Central">
                            <?php for ($i = 1; $i <= $totalPaginasPersonal; $i++): ?>
                                <a href="<?= app_navigation_url('adminEmpresa/sedeCentral', $returnRoute) ?>&amp;page=<?= $i ?>"
                                    class="page-link <?= $paginaPersonal === $i ? 'active' : '' ?>"
                                    <?= $paginaPersonal === $i ? 'aria-current="page"' : '' ?>>
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                        </nav>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
