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

$idUsuario = (int) ($usuario['id_usuario'] ?? 0);
$nombre = trim((string) ($usuario['nombres'] ?? 'Usuario'));
$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));

$dashboard = new DashboardModel();
$metricas = $dashboard->resumenOficina();
$pendientes = $dashboard->usuariosSinAsignacion(6);
$actividad = $dashboard->actividadReciente(5);

$iniciales = static function (string $nombres, string $apellidos): string {
    $a = mb_substr(trim($nombres), 0, 1);
    $b = mb_substr(trim($apellidos), 0, 1);
    return mb_strtoupper($a . $b);
};

$totalAsignaciones = max(1, (int) $metricas['personal_activo']);
$cobertura = (int) round(100 * ($totalAsignaciones - (int) $metricas['sin_asignacion']) / $totalAsignaciones);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de oficina - AIA Reportes</title>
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
                        <p class="panel-eyebrow">Panel de control · Administración de oficina</p>
                        <h1 class="panel-title">Hola, <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="panel-subtitle">
                            Tu prioridad es que el equipo esté completo y al día. Aquí ves las asignaciones pendientes y el movimiento del día.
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

                <section class="stat-grid" aria-label="Indicadores de oficina">
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Personal activo</p>
                            <p class="stat-value"><?= number_format((int) $metricas['personal_activo']) ?></p>
                            <p class="stat-hint">Colaboradores habilitados</p>
                        </div>
                        <span class="stat-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Asistencias de hoy</p>
                            <p class="stat-value"><?= number_format((int) $metricas['asistencias_hoy']) ?></p>
                            <p class="stat-hint">Marcaciones del día</p>
                        </div>
                        <span class="stat-icon tone-cyan"><i class="bi bi-fingerprint" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Informes pendientes</p>
                            <p class="stat-value"><?= number_format((int) $metricas['informes_pendientes']) ?></p>
                            <p class="stat-hint">Por revisar o corregir</p>
                        </div>
                        <span class="stat-icon tone-orange"><i class="bi bi-inbox-fill" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Asignaciones incompletas</p>
                            <p class="stat-value"><?= number_format((int) $metricas['sin_asignacion']) ?></p>
                            <p class="stat-hint">Sin área, cargo o proyecto</p>
                        </div>
                        <span class="stat-icon tone-red"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i></span>
                    </article>
                </section>

                <div class="panel-split">
                    <section class="panel-card" aria-label="Cobertura de asignaciones">
                        <div class="panel-card__head">
                            <div>
                                <h2>Estado de las asignaciones</h2>
                                <p>Qué le falta a cada colaborador para quedar operativo.</p>
                            </div>
                            <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios">Gestionar usuarios</a>
                        </div>

                        <div class="panel-card__body" style="display:grid;gap:18px;">
                            <div class="meter">
                                <div class="meter__top">
                                    <span>Cobertura de asignaciones</span>
                                    <strong><?= $cobertura ?>%</strong>
                                </div>
                                <div class="meter__track">
                                    <div class="meter__bar meter__bar--green" style="width: <?= max(0, min(100, $cobertura)) ?>%;"></div>
                                </div>
                            </div>

                            <div class="stat-grid" style="gap:10px;">
                                <a class="panel-card__body assignment-shortcut" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios&amp;pendiente=area">
                                    <p class="stat-label">Sin área</p>
                                    <p class="stat-value" style="font-size:1.4rem;"><?= number_format((int) $metricas['sin_area']) ?></p>
                                </a>
                                <a class="panel-card__body assignment-shortcut" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios&amp;pendiente=cargo">
                                    <p class="stat-label">Sin cargo</p>
                                    <p class="stat-value" style="font-size:1.4rem;"><?= number_format((int) $metricas['sin_cargo']) ?></p>
                                </a>
                                <a class="panel-card__body assignment-shortcut" href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios&amp;pendiente=proyecto">
                                    <p class="stat-label">Sin proyecto</p>
                                    <p class="stat-value" style="font-size:1.4rem;"><?= number_format((int) $metricas['sin_proyecto']) ?></p>
                                </a>
                            </div>
                        </div>
                    </section>

                    <aside class="panel-stack">
                        <section class="panel-card" aria-label="Asignaciones pendientes">
                            <div class="panel-card__head">
                                <div>
                                    <h2>Por completar</h2>
                                    <p>Colaboradores con datos pendientes.</p>
                                </div>
                            </div>

                            <?php if (empty($pendientes)): ?>
                                <div class="panel-card__body">
                                    <p class="panel-muted" style="margin:0;font-size:0.84rem;">
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        Todo el personal está completamente asignado.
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

                        <section class="panel-card" aria-label="Actividad reciente">
                            <div class="panel-card__head">
                                <div>
                                    <h2>Movimiento reciente</h2>
                                    <p>Últimos informes del equipo.</p>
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
                    </aside>
                </div>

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
