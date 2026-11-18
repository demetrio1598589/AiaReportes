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
    <title>Plantilla - Sistema de Asistencia</title>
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
                <section class="card-grid">
                    <a href="<?= BASE_PATH ?>index.php?uri=asistencia/gestionAsistencias"
                        style="text-decoration: none; color: inherit;">
                        <article class="card">
                            <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeAsistencias.jpg"
                                class="card-img" alt="Asistencias">
                            <div class="card-info">
                                <h3>Asistencias</h3>
                                <p>Control de tu asistencia y horarios.</p>
                            </div>
                        </article>
                    </a>

                    <a href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes"
                        style="text-decoration: none; color: inherit;">
                        <article class="card">
                            <img src="<?= BASE_PATH ?>public/img/dashboardCard/gestionDeInformes.jpg" class="card-img"
                                alt="Informes">
                            <div class="card-info">
                                <h3>Informes</h3>
                                <p>Presentación de informes diarios y semanales.</p>
                            </div>
                        </article>
                    </a>
                </section>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>