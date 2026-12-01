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

$idUsuario = (int) ($usuario['id_usuario'] ?? 0);
$nombre = trim((string) ($usuario['nombres'] ?? 'Usuario'));
$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
$rolEtiqueta = $rolActual === 'gerente_general' ? 'Gerente general' : 'Administrador';

$dashboard = new DashboardModel();
$metricas = $dashboard->resumenGlobal();
$actividad = $dashboard->actividadReciente(6);
$pendientes = $dashboard->usuariosSinAsignacion(5);
$proyectos = $dashboard->proyectosActivos(5);

$baseUrl = rtrim((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/') . '?uri=';

$estadoChip = static function (string $estado): array {
    return DashboardModel::estadoInforme($estado);
};

$iniciales = static function (string $nombres, string $apellidos): string {
    $a = mb_substr(trim($nombres), 0, 1);
    $b = mb_substr(trim($apellidos), 0, 1);
    return mb_strtoupper($a . $b);
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel general - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=20261117">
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
                            Este es el pulso de la organización: personal, asistencias, informes y proyectos en un solo lugar.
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

                <section class="stat-grid" aria-label="Indicadores principales">
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Personal activo</p>
                            <p class="stat-value"><?= number_format((int) $metricas['personal_activo']) ?></p>
                            <p class="stat-hint">Colaboradores con acceso habilitado</p>
                        </div>
                        <span class="stat-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Asistencias de hoy</p>
                            <p class="stat-value"><?= number_format((int) $metricas['asistencias_hoy']) ?></p>
                            <p class="stat-hint">Marcaciones registradas hoy</p>
                        </div>
                        <span class="stat-icon tone-cyan"><i class="bi bi-fingerprint" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Puntualidad (30 días)</p>
                            <p class="stat-value"><?= (int) $metricas['puntualidad'] ?>%</p>
                            <div class="meter" style="margin-top:8px;">
                                <div class="meter__track">
                                    <div class="meter__bar meter__bar--green" style="width: <?= max(0, min(100, (int) $metricas['puntualidad'])) ?>%;"></div>
                                </div>
                            </div>
                        </div>
                        <span class="stat-icon tone-green"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Informes pendientes</p>
                            <p class="stat-value"><?= number_format((int) $metricas['informes_pendientes']) ?></p>
                            <p class="stat-hint">Enviados, en revisión u observados</p>
                        </div>
                        <span class="stat-icon tone-orange"><i class="bi bi-inbox-fill" aria-hidden="true"></i></span>
                    </article>
                </section>

                <section class="stat-grid" aria-label="Asignaciones pendientes">
                    <a class="stat-card stat-card--link" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios&amp;pendiente=area">
                        <div>
                            <p class="stat-label">Sin área</p>
                            <p class="stat-value"><?= number_format((int) $metricas['sin_area']) ?></p>
                            <p class="stat-hint">Asignar área</p>
                        </div>
                        <span class="stat-icon tone-violet"><i class="bi bi-grid-1x2" aria-hidden="true"></i></span>
                    </a>
                    <a class="stat-card stat-card--link" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios&amp;pendiente=cargo">
                        <div>
                            <p class="stat-label">Sin cargo</p>
                            <p class="stat-value"><?= number_format((int) $metricas['sin_cargo']) ?></p>
                            <p class="stat-hint">Asignar cargo</p>
                        </div>
                        <span class="stat-icon tone-orange"><i class="bi bi-briefcase" aria-hidden="true"></i></span>
                    </a>
                    <a class="stat-card stat-card--link" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios&amp;pendiente=proyecto">
                        <div>
                            <p class="stat-label">Sin proyecto</p>
                            <p class="stat-value"><?= number_format((int) $metricas['sin_proyecto']) ?></p>
                            <p class="stat-hint">Asignar proyecto</p>
                        </div>
                        <span class="stat-icon tone-green"><i class="bi bi-diagram-3" aria-hidden="true"></i></span>
                    </a>
                </section>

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
                            <p class="module-desc">Da seguimiento a los informes enviados, observados y aprobados.</p>
                            <span class="module-meta"><?= number_format((int) $metricas['informes_pendientes']) ?> pendientes de revisión</span>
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

                <div class="panel-split">
                    <section class="panel-card" aria-label="Actividad reciente">
                        <div class="panel-card__head">
                            <div>
                                <h2>Actividad reciente</h2>
                                <p>Últimos informes registrados en el sistema.</p>
                            </div>
                            <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">Ver todos</a>
                        </div>

                        <?php if (empty($actividad)): ?>
                            <div class="panel-empty">
                                <i class="bi bi-inbox" aria-hidden="true"></i>
                                <strong>Sin actividad todavía</strong>
                                <span>Los informes aparecerán aquí cuando el equipo empiece a registrar.</span>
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

                    <aside class="panel-stack">
                        <section class="panel-card" aria-label="Asignaciones pendientes">
                            <div class="panel-card__head">
                                <div>
                                    <h2>Asignaciones por completar</h2>
                                    <p>Colaboradores sin área, cargo o proyecto.</p>
                                </div>
                                <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios">Gestionar</a>
                            </div>

                            <?php if (empty($pendientes)): ?>
                                <div class="panel-card__body">
                                    <p class="panel-muted" style="margin:0;font-size:0.84rem;">
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        Todo el personal tiene sus asignaciones completas.
                                    </p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($pendientes as $p): ?>
                                    <div class="assignment-row">
                                        <span class="user-avatar"><?= htmlspecialchars($iniciales((string) ($p['nombres'] ?? ''), (string) ($p['apellidos'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                                        <div class="assignment-row__body">
                                            <strong><?= htmlspecialchars(trim(($p['apellidos'] ?? '') . ', ' . ($p['nombres'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                                            <div class="assignment-row__tags">
                                                <?php if ((int) $p['falta_area'] === 1): ?><span class="chip chip--amber">Sin área</span><?php endif; ?>
                                                <?php if ((int) $p['falta_cargo'] === 1): ?><span class="chip chip--red">Sin cargo</span><?php endif; ?>
                                                <?php if ((int) $p['falta_proyecto'] === 1): ?><span class="chip chip--blue">Sin proyecto</span><?php endif; ?>
                                            </div>
                                        </div>
                                        <a class="panel-icon-btn assignment-row__action"
                                            href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/altaUsuario&amp;id=<?= (int) $p['id_usuario'] ?>"
                                            title="Editar asignaciones">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </section>

                        <section class="panel-card" aria-label="Proyectos activos">
                            <div class="panel-card__head">
                                <div>
                                    <h2>Proyectos activos</h2>
                                    <p>Obras y sedes en operación.</p>
                                </div>
                                <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/crudProyectos">Ver todos</a>
                            </div>

                            <?php if (empty($proyectos)): ?>
                                <div class="panel-card__body">
                                    <p class="panel-muted" style="margin:0;font-size:0.84rem;">No hay proyectos activos registrados.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($proyectos as $p): ?>
                                    <div class="project-item">
                                        <div class="project-item__top">
                                            <strong><?= htmlspecialchars((string) $p['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span class="chip chip--green">Activo</span>
                                        </div>
                                        <div class="project-item__meta">
                                            <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= htmlspecialchars((string) ($p['ubicacion_nombre'] ?: 'Sin ubicación'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span><i class="bi bi-person" aria-hidden="true"></i><?= (int) $p['personas'] ?> asignados</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </section>
                    </aside>
                </div>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
