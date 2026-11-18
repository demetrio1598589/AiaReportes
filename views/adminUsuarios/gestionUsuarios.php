<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol para esta pagina
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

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
    <title>Sistema de Asistencia - Gestión de Usuarios</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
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
                <h2>Gestión de Usuarios</h2>
                <p>Configuración de cuentas, suspensiones y asignaciones de personal.</p>
            </div>

            <section class="card-grid">
                <!-- Alta integral -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/altaUsuario"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeUsuarios.jpg" class="card-img"
                            alt="Alta integral de usuario">
                        <div class="card-info">
                            <h3>Alta integral de usuario</h3>
                            <p>Crear o editar un colaborador con todas sus asignaciones en una sola pantalla.</p>
                        </div>
                    </article>
                </a>

                <!-- Gestión de Usuarios -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeUsuarios.jpg" class="card-img"
                            alt="Gestión de Usuarios">
                        <div class="card-info">
                            <h3>Gestión de Usuarios</h3>
                            <p>Crear, editar y administrar cuentas de usuario.</p>
                        </div>
                    </article>
                </a>

                <!-- Suspender Usuarios -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/suspenderUsuarios"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/admin1.jpeg" class="card-img"
                            alt="Suspender Usuarios">
                        <div class="card-info">
                            <h3>Suspender Usuarios</h3>
                            <p>Activar o desactivar el acceso de los colaboradores.</p>
                        </div>
                    </article>
                </a>

                <!-- Asignar Área -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/asignarArea"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/asignarArea.jpg" class="card-img"
                            alt="Asignar Área">
                        <div class="card-info">
                            <h3>Asignar Área</h3>
                            <p>Vincular colaboradores con sus unidades organizativas.</p>
                        </div>
                    </article>
                </a>

                <!-- Asignar Cargo -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/asignarCargo"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/asignarCargo.jpg" class="card-img"
                            alt="Asignar Cargo">
                        <div class="card-info">
                            <h3>Asignar Cargo</h3>
                            <p>Establecer el puesto de trabajo de cada colaborador.</p>
                        </div>
                    </article>
                </a>

                <!-- Asignacion de Proyectos -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/AsignacionHorario"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/asignacionHorarioProyecto.jpg"
                            class="card-img" alt="Proyectos">
                        <div class="card-info">
                            <h3>Asignacion de Proyectos y horarios</h3>
                            <p>Asignar proyectos a los usuarios.</p>
                        </div>
                    </article>
                </a>
            </section>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>