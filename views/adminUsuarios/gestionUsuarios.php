<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/DashboardModel.php';

use App\Middleware\AuthMiddleware;
use App\Models\DashboardModel;

// Verificar sesión y rol para esta pagina
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/'));
    exit;
}

$resumen = (new DashboardModel())->resumenGlobal();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - AIA Reportes</title>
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
                        <p class="panel-eyebrow">Gestión de personas</p>
                        <h1 class="panel-title">Usuarios</h1>
                        <p class="panel-subtitle">
                            Altas, asignaciones y accesos del personal en un solo lugar.
                        </p>
                    </div>
                    <div class="panel-actions">
                        <?php if (in_array($_SESSION['user_role'] ?? '', ['Admin', 'Gerente_General'], true)): ?>
                            <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/historialMovimientosPersonal', 'adminUsuarios/gestionUsuarios') ?>">
                                <i class="bi bi-clock-history" aria-hidden="true"></i> Movimientos de personal
                            </a>
                        <?php endif; ?>
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/suspenderUsuarios', 'adminUsuarios/gestionUsuarios') ?>">
                            <i class="bi bi-person-dash" aria-hidden="true"></i> Suspensiones
                        </a>
                        <a class="panel-btn panel-btn--primary" href="<?= app_navigation_url('adminUsuarios/altaUsuario', 'adminUsuarios/gestionUsuarios') ?>">
                            <i class="bi bi-person-plus" aria-hidden="true"></i> Nuevo colaborador
                        </a>
                    </div>
                </header>

                <section class="stat-grid" aria-label="Resumen de usuarios">
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Personal activo</p>
                            <p class="stat-value"><?= number_format((int) $resumen['personal_activo']) ?></p>
                            <p class="stat-hint">Colaboradores habilitados</p>
                        </div>
                        <span class="stat-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                    </article>
                    <a class="stat-card stat-card--link" href="<?= app_navigation_url('adminUsuarios/crudUsuarios', 'adminUsuarios/gestionUsuarios') ?>&amp;pendiente=area">
                        <div>
                            <p class="stat-label">Sin área</p>
                            <p class="stat-value"><?= number_format((int) $resumen['sin_area']) ?></p>
                            <p class="stat-hint">Pendientes de asignación</p>
                        </div>
                        <span class="stat-icon tone-violet"><i class="bi bi-grid-1x2" aria-hidden="true"></i></span>
                    </a>
                    <a class="stat-card stat-card--link" href="<?= app_navigation_url('adminUsuarios/crudUsuarios', 'adminUsuarios/gestionUsuarios') ?>&amp;pendiente=cargo">
                        <div>
                            <p class="stat-label">Sin cargo</p>
                            <p class="stat-value"><?= number_format((int) $resumen['sin_cargo']) ?></p>
                            <p class="stat-hint">Pendientes de asignación</p>
                        </div>
                        <span class="stat-icon tone-orange"><i class="bi bi-briefcase" aria-hidden="true"></i></span>
                    </a>
                    <a class="stat-card stat-card--link" href="<?= app_navigation_url('adminUsuarios/crudUsuarios', 'adminUsuarios/gestionUsuarios') ?>&amp;pendiente=proyecto">
                        <div>
                            <p class="stat-label">Sin proyecto</p>
                            <p class="stat-value"><?= number_format((int) $resumen['sin_proyecto']) ?></p>
                            <p class="stat-hint">Pendientes de asignación</p>
                        </div>
                        <span class="stat-icon tone-green"><i class="bi bi-diagram-3" aria-hidden="true"></i></span>
                    </a>
                </section>

                <section class="panel-section">
                    <div class="panel-section-head">
                        <div>
                            <h2>¿Qué quieres hacer?</h2>
                            <p>Accesos directos a las tareas más frecuentes.</p>
                        </div>
                    </div>

                    <div class="module-grid">
                        <a class="module-card" href="<?= app_navigation_url('adminUsuarios/crudUsuarios', 'adminUsuarios/gestionUsuarios') ?>">
                            <span class="module-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Listado y asignación rápida</h3>
                            <p class="module-desc">Busca colaboradores y asigna área, cargo o proyecto desde la misma tabla.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <?php if (in_array($_SESSION['user_role'] ?? '', ['Admin', 'Gerente_General'], true)): ?>
                            <a class="module-card" href="<?= app_navigation_url('adminUsuarios/historialMovimientosPersonal', 'adminUsuarios/gestionUsuarios') ?>">
                                <span class="module-icon tone-violet"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                                <h3 class="module-title">Historial de Movimientos de Personal</h3>
                                <p class="module-desc">Consulta el último movimiento de cada usuario y abre su trazabilidad completa.</p>
                                <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>

                        <a class="module-card" href="<?= app_navigation_url('adminUsuarios/altaUsuario', 'adminUsuarios/gestionUsuarios') ?>">
                            <span class="module-icon tone-green"><i class="bi bi-person-plus-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Alta integral</h3>
                            <p class="module-desc">Crea o edita un colaborador con todas sus asignaciones en una sola pantalla.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('adminUsuarios/suspenderUsuarios', 'adminUsuarios/gestionUsuarios') ?>">
                            <span class="module-icon tone-red"><i class="bi bi-person-dash-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Suspensiones</h3>
                            <p class="module-desc">Activa o suspende cuentas sin perder el historial del colaborador.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('adminUsuarios/asignarArea', 'adminUsuarios/gestionUsuarios') ?>">
                            <span class="module-icon tone-violet"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Asignar áreas</h3>
                            <p class="module-desc">Vincula colaboradores con sus unidades organizativas.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('adminUsuarios/asignarCargo', 'adminUsuarios/gestionUsuarios') ?>">
                            <span class="module-icon tone-orange"><i class="bi bi-briefcase-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Asignar cargos</h3>
                            <p class="module-desc">Define el puesto de trabajo de cada colaborador.</p>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('adminUsuarios/AsignacionHorario', 'adminUsuarios/gestionUsuarios') ?>">
                            <span class="module-icon tone-cyan"><i class="bi bi-calendar2-week-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Proyectos y horarios</h3>
                            <p class="module-desc">Asigna proyectos y horarios de trabajo al personal.</p>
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
