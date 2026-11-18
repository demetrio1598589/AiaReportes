<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/AsistenciaModel.php';

use App\Middleware\AuthMiddleware;
use App\Models\AsistenciaModel;

// Verificar sesión y rol para este dashboard
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'] ?? null;

if (!$usuario) {
    header("Location: /login");
    exit;
}

$asistenciaModel = new AsistenciaModel();
$id_equipo_asignado = $asistenciaModel->obtenerProyectoActual($usuario['id_usuario']);
$es_responsable_equipo = !empty($id_equipo_asignado);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia - Gestion de Asistencias</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261115">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
</head>

<body>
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

            <!-- Contenido específico se añadirá aquí -->
            <section class="card-grid">
                <?php
                $rol_gestion = strtolower($usuario['nombre_rol'] ?? $_SESSION['user_role'] ?? '');

                // Definir grupos de acceso según lo solicitado por el usuario
                $es_power_user = in_array($rol_gestion, ['admin', 'gerente_general', 'jefe_proyectos', 'administrador_oficina']);
                ?>

                <!-- 1. MARCAR ASISTENCIA (Para todos) -->
                <a href="<?= BASE_PATH ?>index.php?uri=asistencia/marcarAsistencia"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/marcarAsistencia.jpg" class="card-img"
                            alt="Marcar Asistencia">
                        <div class="card-info">
                            <h3>Marcar Asistencia</h3>
                            <p>Marca tu entrada o salida.</p>
                        </div>
                    </article>
                </a>

                <!-- 2. MI HISTORIAL (Para todos) -->
                <?php
                // Empleados y Practicantes usan la vista simplificada, otros usan la vista de Jefe/Admin
                $link_mis = in_array($rol_gestion, ['empleado', 'practicante'])
                    ? "asistencia/historialMisAsistencias"
                    : "asistencia/historialAsistenciaJefe";
                ?>
                <a href="<?= BASE_PATH ?>index.php?uri=<?= $link_mis ?>" style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/miHistorialDeAsistencia.jpg" class="card-img"
                            alt="Mi Historial">
                        <div class="card-info">
                            <h3>Mi Historial de Asistencia</h3>
                            <p>Visualiza tus propios registros.</p>
                        </div>
                    </article>
                </a>

                <!-- 3. JUSTIFICAR ASISTENCIA (Para todos) -->
                <a href="<?= BASE_PATH ?>index.php?uri=asistencia/justificarAsistencia"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/justificarAsistencia.jpg" class="card-img"
                            alt="Justificar Asistencia">
                        <div class="card-info">
                            <h3>Justificar Asistencia</h3>
                            <p>Justifica faltas o tardanzas.</p>
                        </div>
                    </article>
                </a>

                <!-- 4. HISTORIAL GLOBAL (Solo Power Users / Administrativos) -->
                <?php if (in_array($rol_gestion, ['admin', 'gerente_general', 'administrador_oficina'])): ?>
                    <a href="<?= BASE_PATH ?>index.php?uri=asistencia/historialAsistenciaEmpleado&modo=global"
                        style="text-decoration: none; color: inherit;">
                        <article class="card">
                            <img src="<?= BASE_PATH ?>public/img/dashboardCard/historialGlobal.jpg" class="card-img"
                                alt="Historial Global">
                            <div class="card-info">
                                <h3>Historial Global</h3>
                                <p>Registro de toda la empresa.</p>
                            </div>
                        </article>
                    </a>
                <?php endif; ?>

                <!-- 5. REGISTRO GRUPAL / MASIVO (Solo roles que gestionan personal en campo) -->
                <?php if ($es_power_user || $es_responsable_equipo): ?>
                    <a href="<?= BASE_PATH ?>index.php?uri=asistencia/RegistrarAsistencia"
                        style="text-decoration: none; color: inherit;">
                        <article class="card">
                            <img src="<?= BASE_PATH ?>public/img/dashboardCard/registrarAsistenciaEquipo.jpg"
                                class="card-img" alt="Registro Masivo">
                            <div class="card-info">
                                <h3>Registrar Lista de Asistencia</h3>
                                <p>Registrar usuarios por lista de proyecto.</p>
                            </div>
                        </article>
                    </a>
                <?php endif; ?>

                <!-- 6. HISTORIAL DE MI EQUIPO (Jefes de Proyecto y Responsables) -->
                <?php if ($es_power_user || $es_responsable_equipo): ?>
                    <a href="<?= BASE_PATH ?>index.php?uri=asistencia/HistorialAsistenciaMiEquipo"
                        style="text-decoration: none; color: inherit;">
                        <article class="card">
                            <img src="<?= BASE_PATH ?>public/img/dashboardCard/historialGeneral.jpg" class="card-img"
                                alt="Historial Equipo">
                            <div class="card-info">
                                <h3>Historial de Equipo</h3>
                                <p>Asistencia de personal a cargo.</p>
                            </div>
                        </article>
                    </a>
                <?php endif; ?>

            </section>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>