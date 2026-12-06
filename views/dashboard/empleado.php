<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\DashboardModel;

// Verificar sesión y rol para este dashboard
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/'));
    exit;
}

$idUsuario = (int) ($usuario['id_usuario'] ?? 0);
$nombre = trim((string) ($usuario['nombres'] ?? 'Usuario'));
$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
$esJefatura = in_array($rolActual, ['jefe_proyectos', 'residente_obra', 'supervisor_campo'], true);

$rolEtiqueta = [
    'jefe_proyectos' => 'Jefe de proyectos',
    'residente_obra' => 'Residente de obra',
    'supervisor_campo' => 'Supervisor de campo',
    'empleado' => 'Empleado',
    'practicante' => 'Practicante',
    'administrador_oficina' => 'Administrador de oficina',
][$rolActual] ?? 'Colaborador';
$descripcionPanel = $esJefatura
    ? 'Prioriza la revisión semanal y el seguimiento de tus proyectos y equipo.'
    : 'Consulta tu jornada, tus informes pendientes y los proyectos asignados.';

$dashboard = new DashboardModel();
$metricas = $dashboard->resumenPersonal($idUsuario);
$proyectos = $dashboard->proyectosDeUsuario($idUsuario, 5);
$informes = $dashboard->informesDeUsuario($idUsuario, 4);
$equipo = $esJefatura ? $dashboard->resumenProyectos($idUsuario) : [];

$asistenciaHoy = $metricas['asistencia_hoy'] ?? null;
$estadoAsistencia = $asistenciaHoy['estado_asistencia'] ?? 'Sin marcar';
$chipAsistencia = match ($estadoAsistencia) {
    'Puntual' => 'chip--green',
    'Tardanza' => 'chip--amber',
    'Falta' => 'chip--red',
    'Permiso', 'Justificado' => 'chip--blue',
    default => 'chip--gray',
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi panel - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css?v=20261202">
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
                        <p class="panel-eyebrow"><?= $esJefatura ? 'Panel de equipo' : 'Mi panel' ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></p>
                        <h1 class="panel-title">Hola, <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="panel-subtitle">
                            <?= htmlspecialchars($descripcionPanel, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('asistencia/marcarAsistencia', 'asistencia/gestionAsistencias') ?>">
                            <i class="bi bi-fingerprint" aria-hidden="true"></i> Marcar asistencia
                        </a>
                        <?php if ($esJefatura): ?>
                            <a class="panel-btn panel-btn--primary" href="<?= BASE_PATH ?>index.php?uri=informes/validarInforme&amp;tipo=Semanal">
                                <i class="bi bi-clipboard-check" aria-hidden="true"></i> Revisar semanales
                            </a>
                        <?php else: ?>
                            <a class="panel-btn panel-btn--primary" href="<?= BASE_PATH ?>index.php?uri=informes/informeDiario">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo informe
                            </a>
                        <?php endif; ?>
                    </div>
                </header>

                <section class="stat-grid" aria-label="Mi resumen">
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Mi asistencia de hoy</p>
                            <p class="stat-value" style="font-size:1.35rem;display:flex;align-items:center;gap:8px;">
                                <span class="chip <?= $chipAsistencia ?> chip--dot"><?= htmlspecialchars($estadoAsistencia, ENT_QUOTES, 'UTF-8') ?></span>
                            </p>
                            <p class="stat-hint">
                                <?php if ($asistenciaHoy): ?>
                                    Entrada <?= htmlspecialchars(substr((string) ($asistenciaHoy['hora_entrada'] ?? ''), 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                    <?= !empty($asistenciaHoy['hora_salida']) ? ' · Salida ' . htmlspecialchars(substr((string) $asistenciaHoy['hora_salida'], 0, 5), ENT_QUOTES, 'UTF-8') : '' ?>
                                <?php else: ?>
                                    Aún no registras tu marcación de hoy
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="stat-icon tone-cyan"><i class="bi bi-fingerprint" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Informes pendientes</p>
                            <p class="stat-value"><?= number_format((int) $metricas['mis_informes_pendientes']) ?></p>
                            <p class="stat-hint">Enviados, en revisión u observados</p>
                        </div>
                        <span class="stat-icon tone-orange"><i class="bi bi-inbox-fill" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Borradores</p>
                            <p class="stat-value"><?= number_format((int) $metricas['mis_borradores']) ?></p>
                            <p class="stat-hint">Listos para terminar y enviar</p>
                        </div>
                        <span class="stat-icon tone-violet"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                    </article>

                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Mis proyectos</p>
                            <p class="stat-value"><?= number_format((int) $metricas['mis_proyectos']) ?></p>
                            <p class="stat-hint"><?= number_format((int) $metricas['mis_informes_mes']) ?> informes este mes</p>
                        </div>
                        <span class="stat-icon tone-green"><i class="bi bi-diagram-3-fill" aria-hidden="true"></i></span>
                    </article>
                </section>

                <?php if ($esJefatura): ?>
                    <section class="stat-grid" aria-label="Resumen de equipo">
                        <article class="stat-card">
                            <div>
                                <p class="stat-label">Equipo en mis proyectos</p>
                                <p class="stat-value"><?= number_format((int) ($equipo['equipo'] ?? 0)) ?></p>
                                <p class="stat-hint">Compañeros asignados contigo</p>
                            </div>
                            <span class="stat-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                        </article>
                        <article class="stat-card">
                            <div>
                                <p class="stat-label">Informes por revisar</p>
                                <p class="stat-value"><?= number_format((int) ($equipo['informes_revision'] ?? 0)) ?></p>
                                <p class="stat-hint">Pendientes en tus proyectos</p>
                            </div>
                            <span class="stat-icon tone-orange"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span>
                        </article>
                        <article class="stat-card">
                            <div>
                                <p class="stat-label">Asistencias del equipo hoy</p>
                                <p class="stat-value"><?= number_format((int) ($equipo['asistencias_equipo_hoy'] ?? 0)) ?></p>
                                <p class="stat-hint">Personas que ya marcaron</p>
                            </div>
                            <span class="stat-icon tone-cyan"><i class="bi bi-person-check-fill" aria-hidden="true"></i></span>
                        </article>
                    </section>
                <?php endif; ?>

                <div class="panel-split">
                    <section class="panel-card" id="mis-proyectos" aria-label="Mis proyectos">
                        <div class="panel-card__head">
                            <div>
                                <h2>Mis proyectos</h2>
                                <p>Lugares de trabajo y responsabilidades asignadas.</p>
                            </div>
                            <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=perfil/perfilUsuario">Ver mi perfil</a>
                        </div>

                        <?php if (empty($proyectos)): ?>
                            <div class="panel-empty">
                                <i class="bi bi-diagram-3" aria-hidden="true"></i>
                                <strong>Sin proyectos asignados</strong>
                                <span>Cuando te asignen un proyecto aparecerá aquí.</span>
                            </div>
                        <?php else: ?>
                            <?php foreach ($proyectos as $p): ?>
                                <?php $chipProyecto = $p['estado_proyecto'] === 'Activo' ? 'chip--green' : ($p['estado_proyecto'] === 'Pausado' ? 'chip--amber' : 'chip--gray'); ?>
                                <div class="project-item">
                                    <div class="project-item__top">
                                        <strong><?= htmlspecialchars((string) $p['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span class="chip <?= $chipProyecto ?>"><?= htmlspecialchars((string) $p['estado_proyecto'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="project-item__meta">
                                        <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= htmlspecialchars((string) ($p['ubicacion_nombre'] ?: 'Sin ubicación'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span><i class="bi bi-briefcase" aria-hidden="true"></i><?= htmlspecialchars((string) $p['tipo_lugar'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ((int) $p['es_responsable'] === 1): ?>
                                            <span class="chip chip--blue">Responsable</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($rolActual === 'jefe_proyectos'): ?>
                                        <a class="project-item__detail" href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/detalleProyecto&amp;id=<?= (int) $p['id_proyecto'] ?>">
                                            Ver seguimiento del proyecto <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>

                    <aside class="panel-stack">
                        <section class="panel-card" aria-label="Mis informes recientes">
                            <div class="panel-card__head">
                                <div>
                                    <h2>Informes recientes</h2>
                                    <p>Informes semanales de los últimos 30 días.</p>
                                </div>
                                <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">Ver todos</a>
                            </div>

                            <?php if (empty($informes)): ?>
                                <div class="panel-card__body">
                                    <p class="panel-muted" style="margin:0;font-size:0.84rem;">Todavía no has registrado informes.</p>
                                </div>
                            <?php else: ?>
                                <div class="panel-list">
                                    <?php foreach ($informes as $item): ?>
                                        <?php [$chipTexto, $chipClase] = DashboardModel::estadoInforme((string) ($item['estado_informe'] ?? 'Borrador')); ?>
                                        <div class="panel-list__item">
                                            <span class="panel-list__icon tone-blue"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                                            <span class="panel-list__body">
                                                <span class="panel-list__title"><?= htmlspecialchars((string) ($item['titulo_informe'] ?: 'Informe sin título'), ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="panel-list__meta">
                                                    <?= !empty($item['nombre_proyecto']) ? htmlspecialchars((string) $item['nombre_proyecto'], ENT_QUOTES, 'UTF-8') : 'Sin proyecto' ?>
                                                    <?= !empty($item['fecha_informe']) ? ' · ' . date('d/m/Y', strtotime((string) $item['fecha_informe'])) : '' ?>
                                                </span>
                                            </span>
                                            <span class="panel-list__aside"><span class="chip <?= $chipClase ?>"><?= htmlspecialchars($chipTexto, ENT_QUOTES, 'UTF-8') ?></span></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>

                        <section class="panel-card" aria-label="Accesos rápidos">
                            <div class="panel-card__head">
                                <div>
                                    <h2>Accesos rápidos</h2>
                                    <p>Lo esencial de tu jornada.</p>
                                </div>
                            </div>
                            <div class="panel-card__body" style="display:grid;gap:10px;">
                                <?php if ($esJefatura): ?>
                                    <a class="profile-action" href="<?= BASE_PATH ?>index.php?uri=asistencia/HistorialAsistenciaMiEquipo">
                                        <span class="profile-action-icon tone-cyan"><i class="bi bi-people" aria-hidden="true"></i></span>
                                        <span><strong>Asistencia del equipo</strong><span>Consulta marcaciones de tus proyectos</span></span>
                                    </a>
                                    <a class="profile-action" href="<?= BASE_PATH ?>index.php?uri=informes/validarInforme&amp;tipo=Semanal">
                                        <span class="profile-action-icon tone-orange"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span>
                                        <span><strong>Revisión semanal</strong><span>Informes pendientes de tus proyectos</span></span>
                                    </a>
                                <?php else: ?>
                                    <a class="profile-action" href="<?= app_navigation_url('asistencia/gestionAsistencias') ?>">
                                        <span class="profile-action-icon tone-cyan"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                                        <span><strong>Mi asistencia</strong><span>Historial y marcaciones</span></span>
                                    </a>
                                    <a class="profile-action" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">
                                        <span class="profile-action-icon tone-orange"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                                        <span><strong>Mis informes</strong><span>Borradores y enviados</span></span>
                                    </a>
                                <?php endif; ?>
                                <a class="profile-action" href="<?= BASE_PATH ?>index.php?uri=notificaciones/gestionNotificaciones">
                                    <span class="profile-action-icon tone-violet"><i class="bi bi-bell" aria-hidden="true"></i></span>
                                    <span><strong>Notificaciones</strong><span>Avisos del sistema</span></span>
                                </a>
                            </div>
                        </section>
                    </aside>
                </div>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
