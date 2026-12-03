<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\DashboardModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Administrador_Oficina', 'Admin', 'Gerente_General']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/'));
    exit;
}

$nombre = trim((string) ($usuario['nombres'] ?? 'Usuario'));

$dashboard = new DashboardModel();
$metricas = $dashboard->resumenOficina();
$actividad = $dashboard->actividadReciente(5);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de oficina - AIA Reportes</title>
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
                        <p class="panel-eyebrow">Panel de control · Administración de oficina</p>
                        <h1 class="panel-title">Hola, <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="panel-subtitle">
                            Tu prioridad es que el equipo esté completo y al día. Consulta asignaciones pendientes y el movimiento semanal.
                        </p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/suspenderUsuarios">
                            <i class="bi bi-person-dash" aria-hidden="true"></i> Suspensiones
                        </a>
                        <a class="panel-btn panel-btn--primary" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/altaUsuario">
                            <i class="bi bi-person-plus" aria-hidden="true"></i> Nuevo colaborador
                        </a>
                    </div>
                </header>

                <section class="stat-grid stat-grid--executive" aria-label="Indicadores de oficina">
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
                            <p class="stat-hint"><?= number_format((int) $metricas['asistencias_hoy']) ?> marcaciones hoy · últimos 30 días</p>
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
                        <span class="stat-icon tone-red"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i></span>
                    </article>
                </section>

                <section class="panel-card" aria-label="Movimiento reciente">
                    <div class="panel-card__head">
                        <div>
                            <h2>Movimiento reciente</h2>
                            <p>Últimos informes semanales presentados por el equipo.</p>
                        </div>
                    </div>
                    <?php if (empty($actividad)): ?>
                        <div class="panel-card__body">
                            <p class="panel-muted" style="margin:0;font-size:0.84rem;">Sin informes recientes.</p>
                        </div>
                    <?php else: ?>
                        <div class="panel-list">
                            <?php foreach ($actividad as $item): ?>
                                <?php [$chipTexto, $chipClase] = DashboardModel::estadoInforme((string) ($item['estado_informe'] ?? 'Borrador')); ?>
                                <div class="panel-list__item">
                                    <span class="panel-list__icon tone-blue"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                                    <span class="panel-list__body">
                                        <span class="panel-list__title"><?= htmlspecialchars((string) ($item['titulo_informe'] ?: 'Informe sin título'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="panel-list__meta"><?= htmlspecialchars(trim(($item['nombres'] ?? '') . ' ' . ($item['apellidos'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                    <span class="panel-list__aside"><span class="chip <?= $chipClase ?>"><?= htmlspecialchars($chipTexto, ENT_QUOTES, 'UTF-8') ?></span></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="panel-section" aria-label="Accesos rápidos">
                    <div class="panel-section-head">
                        <div>
                            <h2>Accesos rápidos</h2>
                            <p>Las tareas que más usas en el día a día.</p>
                        </div>
                    </div>
                    <div class="module-grid">
                        <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios">
                            <span class="module-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Usuarios</h3>
                            <p class="module-desc">Lista completa con asignación rápida de proyecto, cargo y área.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>
                        <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/altaUsuario">
                            <span class="module-icon tone-green"><i class="bi bi-person-plus-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Alta integral</h3>
                            <p class="module-desc">Crea un colaborador con todas sus asignaciones en una sola pantalla.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>
                        <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=asistencia/gestionAsistencias">
                            <span class="module-icon tone-cyan"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                            <h3 class="module-title">Asistencias</h3>
                            <p class="module-desc">Revisa marcaciones y cumplimiento de horarios.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>
                        <a class="module-card" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">
                            <span class="module-icon tone-orange"><i class="bi bi-file-earmark-text-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Informes</h3>
                            <p class="module-desc">Da seguimiento a los informes del personal.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
