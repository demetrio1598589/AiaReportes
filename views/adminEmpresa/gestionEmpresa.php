<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

$usuario = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Empresa - Sistema de Asistencia</title>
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
                <h2>Gestión de Estructura Empresarial</h2>
                <p>Configuración de áreas, cargos, proyectos y roles del sistema.</p>
            </div>

            <section class="card-grid">
                <!-- CRUD Cargos -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/crudCargos"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeCargo.jpg" class="card-img"
                            alt="Cargos">
                        <div class="card-info">
                            <h3>Gestión de Cargos</h3>
                            <p>Crear, editar y eliminar los puestos de trabajo.</p>
                        </div>
                    </article>
                </a>

                <!-- CRUD Áreas -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/crudAreas"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeAreas.jpg" class="card-img"
                            alt="Áreas">
                        <div class="card-info">
                            <h3>Gestión de Áreas</h3>
                            <p>Administrar las áreas y departamentos de la empresa.</p>
                        </div>
                    </article>
                </a>

                <!-- Gestión de Proyectos -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/crudProyectos"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeProyectos.jpg" class="card-img"
                            alt="Proyectos">
                        <div class="card-info">
                            <h3>Gestión de Proyectos</h3>
                            <p>Configurar proyectos, sedes y perímetros de marcación.</p>
                        </div>
                    </article>
                </a>

                <!-- Roles de Usuarios -->
                <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/rolUsuarios"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/rolesUsuarios.jpg" class="card-img"
                            alt="Roles">
                        <div class="card-info">
                            <h3>Roles de Usuarios</h3>
                            <p>Definir perfiles de acceso y permisos del sistema.</p>
                        </div>
                    </article>
                </a>

            </section>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>