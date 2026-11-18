<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

$usuario = $_SESSION['user'] ?? null;

if (!$usuario) {
    header("Location: " . (defined('BASE_PATH') ? BASE_PATH : '/'));
    exit;
}

$script = $_SERVER['SCRIPT_NAME'] ?? '';
$baseUrl = rtrim($script, '/') . '?uri=';
?>
<!DOCTYPE html>
<html lang="es">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sistema de Asistencia</title>
<link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
<link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
<link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
<script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
<script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
<script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php';
    ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Panel de Administración</h2>
                <p>Bienvenido al sistema.</p>
            </div>

            <section class="card-grid">
                <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/gestionUsuarios"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeUsuarios.jpg" class="card-img"
                            alt="Usuarios">
                        <div class="card-info">
                            <h3>Gestión de Usuarios</h3>
                            <p>Gestión de usuarios del sistema.</p>
                        </div>
                    </article>
                </a>

                <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/crudProyectos"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeEmpresa.jpg" class="card-img"
                            alt="Unidades">
                        <div class="card-info">
                            <h3>Gestión de Empresa</h3>
                            <p>Gestión de estructura empresarial.</p>
                        </div>
                    </article>
                </a>

                <a href="<?= BASE_PATH ?>index.php?uri=asistencia/gestionAsistencias"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeAsistencias.jpg" class="card-img"
                            alt="Asistencias">
                        <div class="card-info">
                            <h3>Gestión de Asistencias</h3>
                            <p>Gestión de asistencia del personal.</p>
                        </div>
                    </article>
                </a>

                <a href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeInformes.jpg" class="card-img"
                            alt="Informes">
                        <div class="card-info">
                            <h3>Gestión de Informes</h3>
                            <p>Informes de labores del personal.</p>
                        </div>
                    </article>
                </a>

                <a href="<?= BASE_PATH ?>index.php?uri=adminEmpresa/crudProyectos"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeProyectos.jpg" class="card-img"
                            alt="Unidades">
                        <div class="card-info">
                            <h3>Gestión de Proyectos</h3>
                            <p>Proyectos a cargo de la empresa.</p>
                        </div>
                    </article>
                </a>

                <article class="card">
                    <img src="<?= BASE_PATH ?>public/img/dashboardCard/admin1.jpeg" class="card-img" alt="Reportes">
                    <div class="card-info">
                        <h3>Reportes de asistencias</h3>
                        <p>Analíticas y ritmo de asistencias.</p>
                    </div>
                </article>

                <article class="card">
                    <img src="<?= BASE_PATH ?>public/img/dashboardCard/admin1.jpeg" class="card-img" alt="Reportes">
                    <div class="card-info">
                        <h3>Reportes de informes</h3>
                        <p>Analíticas y ritmo de informes.</p>
                    </div>
                </article>

            </section>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>