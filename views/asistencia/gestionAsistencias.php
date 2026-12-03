<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol para este dashboard
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'] ?? null;

if (!$usuario) {
    header("Location: /login");
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia - Gestion de Asistencias</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261115">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/asistencia.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
</head>

<body class="attendance-page">
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Gestión de Asistencias
                    <a class="help-context-link"
                        href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=asistencia"
                        title="Ver la guía de asistencia">? Ayuda</a>
                </h2>
                <p>Gestión de control de asistencia.</p>
            </div>

            <?php
            $rol_gestion = strtolower($usuario['nombre_rol'] ?? $_SESSION['user_role'] ?? '');
            $roles_gestion = ['admin', 'gerente_general', 'jefe_proyectos', 'administrador_oficina'];
            $roles_globales = ['admin', 'gerente_general', 'administrador_oficina'];
            $roles_supervision = ['residente_obra', 'supervisor_campo', 'ingeniero', 'supervisor'];
            $es_power_user = in_array($rol_gestion, $roles_gestion, true);
            $puede_ver_equipo = $es_power_user || in_array($rol_gestion, $roles_supervision, true);
            $link_mis = in_array($rol_gestion, ['empleado', 'practicante'], true)
                ? 'asistencia/historialMisAsistencias'
                : 'asistencia/historialAsistenciaJefe';
            ?>

            <section class="attendance-dashboard-section" aria-labelledby="attendance-personal-title">
                <header class="attendance-section-heading">
                    <div>
                        <span>ASISTENCIA</span>
                        <h3 id="attendance-personal-title">Mi jornada</h3>
                    </div>
                    <p>Marca y consulta tus propios registros.</p>
                </header>
                <div class="attendance-dashboard-grid">
                    <a class="attendance-dashboard-link" href="<?= app_navigation_url('asistencia/marcarAsistencia', 'asistencia/gestionAsistencias') ?>">
                        <article class="card">
                            <span class="attendance-card-icon tone-orange" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none">
                                    <path d="M12 3v2m0 14v2M5.64 5.64l1.42 1.42m9.88 9.88 1.42 1.42M3 12h2m14 0h2M5.64 18.36l1.42-1.42m9.88-9.88 1.42-1.42" />
                                    <circle cx="12" cy="12" r="5" />
                                    <path d="m9.8 12.1 1.5 1.5 3.2-3.4" />
                                </svg>
                            </span>
                            <div class="card-info">
                                <h3>Marcar asistencia</h3>
                                <p>Registra tu entrada o salida según tu sede o proyecto.</p>
                            </div>
                        </article>
                    </a>
                    <a class="attendance-dashboard-link" href="<?= app_navigation_url($link_mis, 'asistencia/gestionAsistencias') ?>">
                        <article class="card">
                            <span class="attendance-card-icon tone-blue" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 7v5l3.5 2" />
                                </svg>
                            </span>
                            <div class="card-info">
                                <h3>Mi historial</h3>
                                <p>Consulta tus entradas, salidas y estados.</p>
                            </div>
                        </article>
                    </a>
                    <a class="attendance-dashboard-link" href="<?= app_navigation_url('asistencia/justificarAsistencia', 'asistencia/gestionAsistencias') ?>">
                        <article class="card">
                            <span class="attendance-card-icon tone-violet" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none">
                                    <path d="M7 3.75h7l4 4v12.5H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" />
                                    <path d="M14 4v4h4m-8 4h4m-4 3h5m-5 3h3" />
                                </svg>
                            </span>
                            <div class="card-info">
                                <h3>Justificaciones</h3>
                                <p>Envía sustentos para faltas o tardanzas.</p>
                            </div>
                        </article>
                    </a>
                </div>
            </section>

            <?php if ($puede_ver_equipo): ?>
                <section class="attendance-dashboard-section" aria-labelledby="attendance-team-title">
                    <header class="attendance-section-heading">
                        <div>
                            <span>SEGÚN TU RESPONSABILIDAD</span>
                            <h3 id="attendance-team-title">Equipo y proyectos</h3>
                        </div>
                        <p>Herramientas disponibles para roles de gestión y supervisión.</p>
                    </header>
                    <div class="attendance-dashboard-grid">
                        <?php if ($es_power_user): ?>
                            <a class="attendance-dashboard-link" href="<?= app_navigation_url('asistencia/RegistrarAsistencia', 'asistencia/gestionAsistencias') ?>">
                                <article class="card">
                                    <span class="attendance-card-icon tone-green" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <circle cx="9" cy="8" r="3" />
                                            <path d="M3.5 19v-1.5A4.5 4.5 0 0 1 8 13h2a4.5 4.5 0 0 1 4.5 4.5V19" />
                                            <path d="M17 8v6m-3-3h6m-3 5v3" />
                                        </svg>
                                    </span>
                                    <div class="card-info">
                                        <h3>Registro de equipo</h3>
                                        <p>Gestiona la lista diaria del proyecto.</p>
                                    </div>
                                </article>
                            </a>
                        <?php endif; ?>
                        <?php if (in_array($rol_gestion, $roles_globales, true)): ?>
                            <a class="attendance-dashboard-link" href="<?= app_navigation_url('asistencia/historialAsistenciaEmpleado', 'asistencia/gestionAsistencias') ?>&amp;modo=global">
                                <article class="card">
                                    <span class="attendance-card-icon tone-blue" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="M4 19.25h16M6.5 16V10m5 6V5m5 11v-4" />
                                            <circle cx="6.5" cy="7" r="1.5" />
                                            <circle cx="11.5" cy="3" r="1.5" />
                                            <circle cx="16.5" cy="9" r="1.5" />
                                        </svg>
                                    </span>
                                    <div class="card-info">
                                        <h3>Historial de empresa</h3>
                                        <p>Revisa las marcaciones de toda la organización.</p>
                                    </div>
                                </article>
                            </a>
                        <?php else: ?>
                            <a class="attendance-dashboard-link" href="<?= app_navigation_url('asistencia/HistorialAsistenciaMiEquipo', 'asistencia/gestionAsistencias') ?>">
                                <article class="card">
                                    <span class="attendance-card-icon tone-orange" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <circle cx="9" cy="8" r="3" />
                                            <path d="M3.5 19v-1.5A4.5 4.5 0 0 1 8 13h2a4.5 4.5 0 0 1 4.5 4.5V19" />
                                            <circle cx="17" cy="9" r="2.25" />
                                            <path d="M16 14h1.5a3 3 0 0 1 3 3v2" />
                                        </svg>
                                    </span>
                                    <div class="card-info">
                                        <h3>Historial de equipo</h3>
                                        <p>Consulta asistencia del proyecto a tu cargo.</p>
                                    </div>
                                </article>
                            </a>
                        <?php endif; ?>
                        <?php if (in_array($rol_gestion, ['gerente_general', 'jefe_proyectos'], true)): ?>
                            <a class="attendance-dashboard-link" href="<?= app_navigation_url('asistencia/marcacionesSinGeolocalizacion', 'asistencia/gestionAsistencias') ?>">
                                <article class="card">
                                    <span class="attendance-card-icon tone-orange" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="M12 3v9m0 5v.1M5.64 5.64l12.72 12.72M4 20 20 4" />
                                            <circle cx="12" cy="12" r="9" />
                                        </svg>
                                    </span>
                                    <div class="card-info">
                                        <h3>Marcaciones sin geolocalización</h3>
                                        <p>Revisa las marcaciones excepcionales de tus proyectos.</p>
                                    </div>
                                </article>
                            </a>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>