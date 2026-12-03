<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\DashboardModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/'));
    exit;
}

$nombre = trim((string) ($usuario['nombres'] ?? 'Usuario'));
$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
$rolEtiqueta = $rolActual === 'gerente_general' ? 'Gerente general' : 'Administrador';

$dashboard = new DashboardModel();
$metricas = $dashboard->resumenGlobal();
$actividad = $dashboard->actividadReciente(6);
$proyectos = $dashboard->proyectosActivos(4);

$estadoChip = static function (string $estado): array {
    return DashboardModel::estadoInforme($estado);
};

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel general - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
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
                        <p class="panel-eyebrow">Panel de control · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></p>
                        <h1 class="panel-title">Hola, <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="panel-subtitle">
                            Este es el pulso de la organización: personal, asistencias, informes semanales y proyectos en un solo lugar.
                        </p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('asistencia/gestionAsistencias') ?>">
                            <i class="bi bi-clock-history" aria-hidden="true"></i> Asistencias
                        </a>
                        <a class="panel-btn panel-btn--primary" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">
                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i> Revisar informes
                        </a>
                    </div>
                </header>

                <section class="stat-grid stat-grid--executive" aria-label="Indicadores principales">
                    <article class="stat-card stat-card--compact">
                        <div>
                            <p class="stat-label">Personal activo</p>
                            <p class="stat-value"><?= number_format((int) $metricas['personal_activo']) ?></p>
                            <p class="stat-hint">Colaboradores habilitados</p>
                        </div>
                        <span class="stat-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card stat-card--compact">
                        <div>
                            <p class="stat-label">Asistencia y puntualidad</p>
                            <p class="stat-value"><?= (int) $metricas['puntualidad'] ?>%</p>
                            <p class="stat-hint"><?= number_format((int) $metricas['asistencias_hoy']) ?> marcaciones hoy · puntualidad últimos 30 días</p>
                        </div>
                        <span class="stat-icon tone-cyan"><i class="bi bi-fingerprint" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card stat-card--compact">
                        <div>
                            <p class="stat-label">Semanales pendientes</p>
                            <p class="stat-value"><?= number_format((int) $metricas['informes_pendientes']) ?></p>
                            <p class="stat-hint">Por revisar o corregir</p>
                        </div>
                        <span class="stat-icon tone-orange"><i class="bi bi-inbox-fill" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card stat-card--compact">
                        <div>
                            <p class="stat-label">Asignaciones incompletas</p>
                            <p class="stat-value"><?= number_format((int) $metricas['sin_asignacion']) ?></p>
                            <div class="assignment-stat-links" aria-label="Personas sin asignación">
                                <?php foreach ([
                                    'area' => ['Sin área', (int) $metricas['sin_area']],
                                    'cargo' => ['Sin cargo', (int) $metricas['sin_cargo']],
                                    'proyecto' => ['Sin proyecto', (int) $metricas['sin_proyecto']],
                                ] as $tipoAsignacion => [$etiquetaAsignacion, $cantidadAsignacion]): ?>
                                    <?php if ($cantidadAsignacion > 0): ?>
                                        <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios&amp;pendiente=<?= $tipoAsignacion ?>">
                                            <?= htmlspecialchars($etiquetaAsignacion, ENT_QUOTES, 'UTF-8') ?>
                                            <strong><?= number_format($cantidadAsignacion) ?></strong>
                                        </a>
                                    <?php else: ?>
                                        <span><?= htmlspecialchars($etiquetaAsignacion, ENT_QUOTES, 'UTF-8') ?> <strong>0</strong></span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <span class="stat-icon tone-red"><i class="bi bi-person-lines-fill" aria-hidden="true"></i></span>
                    </article>
                </section>

                <section class="panel-section" aria-label="Proyectos activos y última actividad semanal">
                    <div class="panel-section-head">
                        <div>
                            <h2>Proyectos activos</h2>
                            <p>Última actividad basada en informes semanales presentados.</p>
                        </div>
                        <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/crudProyectos">Ver proyectos</a>
                    </div>
                    <?php if (empty($proyectos)): ?>
                        <div class="panel-empty">
                            <i class="bi bi-diagram-3" aria-hidden="true"></i>
                            <strong>No hay proyectos activos</strong>
                            <span>Los proyectos en operación aparecerán aquí.</span>
                        </div>
                    <?php else: ?>
                        <div class="project-dashboard-grid">
                            <?php foreach ($proyectos as $p): ?>
                                <a class="project-dashboard-card" href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/detalleProyecto&amp;id=<?= (int) $p['id_proyecto'] ?>">
                                    <span class="project-dashboard-card__top">
                                        <span class="project-dashboard-card__icon tone-green"><i class="bi bi-diagram-3-fill" aria-hidden="true"></i></span>
                                        <span class="chip chip--green">Activo</span>
                                    </span>
                                    <strong class="project-dashboard-card__name"><?= htmlspecialchars((string) $p['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="project-dashboard-card__meta">
                                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                        <?= htmlspecialchars((string) ($p['ubicacion_nombre'] ?: 'Sin ubicación'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="project-dashboard-card__activity">
                                        <strong>Último semanal</strong>
                                        <?php if (!empty($p['ultima_actividad'])): ?>
                                            <span><?= htmlspecialchars((string) ($p['ultimo_informe'] ?: 'Informe semanal'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <small><?= date('d/m/Y', strtotime((string) $p['ultima_actividad'])) ?> · <?= (int) $p['personas'] ?> personas</small>
                                        <?php else: ?>
                                            <span>Sin informes presentados</span>
                                            <small><?= (int) $p['personas'] ?> personas asignadas</small>
                                        <?php endif; ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <a class="calendar-dashboard-link" href="<?= BASE_PATH ?>index.php?uri=dashboard/calendario">
                    <span class="calendar-dashboard-link__icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                    <span>
                        <strong>Calendario del sistema</strong>
                        <small>Consulta informes semanales, asistencias y avisos por día.</small>
                    </span>
                    <i class="bi bi-arrow-right calendar-dashboard-link__arrow" aria-hidden="true"></i>
                </a>

                <section class="panel-section" aria-label="Accesos rápidos">
                    <div class="panel-section-head">
                        <div>
                            <h2>Gestión del sistema</h2>
                            <p>Entra directo al módulo que necesitas administrar.</p>
                        </div>
                    </div>

                    <div class="module-grid">
                        <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/gestionUsuarios">
                            <span class="module-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Usuarios</h3>
                            <p class="module-desc">Altas integrales, asignaciones de cargo, área y proyecto, además de suspensiones.</p>
                            <span class="module-meta"><?= number_format((int) $metricas['personal_activo']) ?> colaboradores activos</span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('asistencia/gestionAsistencias') ?>">
                            <span class="module-icon tone-cyan"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                            <h3 class="module-title">Asistencias</h3>
                            <p class="module-desc">Revisa marcaciones, tardanzas y el cumplimiento de horarios del personal.</p>
                            <span class="module-meta"><?= number_format((int) $metricas['asistencias_hoy']) ?> registros hoy</span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">
                            <span class="module-icon tone-orange"><i class="bi bi-file-earmark-text-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Informes</h3>
                            <p class="module-desc">Da seguimiento a informes semanales enviados, observados y aprobados.</p>
                            <span class="module-meta"><?= number_format((int) $metricas['informes_pendientes']) ?> semanales pendientes de revisión</span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                            <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/gestionEmpresa">
                                <span class="module-icon tone-violet"><i class="bi bi-buildings-fill" aria-hidden="true"></i></span>
                                <h3 class="module-title">Empresa</h3>
                                <p class="module-desc">Administra áreas, cargos, proyectos y la estructura de la organización.</p>
                                <span class="module-meta"><?= number_format((int) $metricas['areas']) ?> áreas · <?= number_format((int) $metricas['cargos']) ?> cargos</span>
                                <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                            </a>

                            <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/crudProyectos">
                                <span class="module-icon tone-green"><i class="bi bi-diagram-3-fill" aria-hidden="true"></i></span>
                                <h3 class="module-title">Proyectos</h3>
                                <p class="module-desc">Configura sedes, perímetros de marcación y proyectos activos.</p>
                                <span class="module-meta"><?= number_format((int) $metricas['proyectos_activos']) ?> proyectos activos</span>
                                <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                            </a>
                        <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=notificaciones/gestionNotificaciones">
                            <span class="module-icon tone-red"><i class="bi bi-bell-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Notificaciones</h3>
                            <p class="module-desc">Comunica avisos y mantén informado al equipo.</p>
                            <span class="module-meta">Canal interno</span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>
                    </div>
                </section>

                <div class="panel-split panel-split--single">
                    <section class="panel-card" aria-label="Actividad reciente">
                        <div class="panel-card__head">
                            <div>
                                <h2>Actividad reciente</h2>
                                <p>Últimos informes semanales presentados en el sistema.</p>
                            </div>
                            <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">Ver todos</a>
                        </div>

                        <?php if (empty($actividad)): ?>
                            <div class="panel-empty">
                                <i class="bi bi-inbox" aria-hidden="true"></i>
                                <strong>Sin actividad todavía</strong>
                                <span>Los informes semanales aparecerán aquí cuando el equipo empiece a presentarlos.</span>
                            </div>
                        <?php else: ?>
                            <div class="panel-list">
                                <?php foreach ($actividad as $item): ?>
                                    <?php [$chipTexto, $chipClase] = $estadoChip((string) ($item['estado_informe'] ?? 'Borrador')); ?>
                                    <a class="panel-list__item" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">
                                        <span class="panel-list__icon tone-blue">
                                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                                        </span>
                                        <span class="panel-list__body">
                                            <span class="panel-list__title"><?= htmlspecialchars((string) ($item['titulo_informe'] ?: 'Informe sin título'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="panel-list__meta">
                                                <?= htmlspecialchars(trim(($item['nombres'] ?? '') . ' ' . ($item['apellidos'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                                                <?= !empty($item['nombre_proyecto']) ? ' · ' . htmlspecialchars((string) $item['nombre_proyecto'], ENT_QUOTES, 'UTF-8') : '' ?>
                                            </span>
                                        </span>
                                        <span class="panel-list__aside">
                                            <span class="chip <?= $chipClase ?>"><?= htmlspecialchars($chipTexto, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span><?= !empty($item['fecha_creacion']) ? date('d/m/Y', strtotime((string) $item['fecha_creacion'])) : '' ?></span>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                </div>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
