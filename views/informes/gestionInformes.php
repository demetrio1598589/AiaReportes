<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol para esta pagina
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
    <title>Sistema de Asistencia - Gestion de Informes</title>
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
                <h2>Gestión de Informes</h2>
                <p>Presentación de control de informes.</p>
            </div>

            <!-- Contenido específico se añadirá aquí -->
            <section class="card-grid">
                <a href="<?= BASE_PATH ?>index.php?uri=informes/informeDiario"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/informeDiario.jpg" class="card-img"
                            alt="Informe Diario">
                        <div class="card-info">
                            <h3>Informe Diario</h3>
                            <p>Llena tu informe diario.</p>
                        </div>
                    </article>
                </a>

                <a href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/informeSemanal.jpg" class="card-img"
                            alt="Informe semanal">
                        <div class="card-info">
                            <h3>Informe semanal</h3>
                            <p>Presenta tu informe semanal.</p>
                        </div>
                    </article>
                </a>

                <?php
                $rol = strtolower($_SESSION['user_role'] ?? '');
                if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra'])):
                    ?>
                    <a href="<?= BASE_PATH ?>index.php?uri=informes/validarInforme"
                        style="text-decoration: none; color: inherit;">
                        <article class="card">
                            <img src="<?= BASE_PATH ?>public/img/dashboardCard/validarInformes.jpg" class="card-img"
                                alt="Validar Informes">
                            <div class="card-info">
                                <h3>Validar Informes</h3>
                                <p>Revisa y aprueba informes presentados.</p>
                            </div>
                        </article>
                    </a>
                <?php endif; ?>

                <a href="<?= BASE_PATH ?>index.php?uri=informes/corregirInformeDiario"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/corregirDiarios.jpg" class="card-img"
                            alt="Corregir Diarios">
                        <div class="card-info">
                            <h3>Corregir Diarios</h3>
                            <p>Corrige tus informes diarios observados o devueltos.</p>
                        </div>
                    </article>
                </a>

                <a href="<?= BASE_PATH ?>index.php?uri=informes/corregirInformeSemanal"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/corregirSemanales.jpg" class="card-img"
                            alt="Corregir Semanales">
                        <div class="card-info">
                            <h3>Corregir Semanales</h3>
                            <p>Corrige tus informes semanales observados o devueltos.</p>
                        </div>
                    </article>
                </a>

                <a href="<?= BASE_PATH ?>index.php?uri=informes/misInformes"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/misInformes.jpg" class="card-img"
                            alt="Mis Informes">
                        <div class="card-info">
                            <h3>Mis Informes</h3>
                            <p>Historial de tus informes semanales y diarios.</p>
                        </div>
                    </article>
                </a>

                <a href="<?= BASE_PATH ?>index.php?uri=informes/calendarioInformes"
                    style="text-decoration: none; color: inherit;">
                    <article class="card">
                        <img src="<?= BASE_PATH ?>public/img/dashboardCard/reportesDeInformes.jpg" class="card-img"
                            alt="Calendario de informes">
                        <div class="card-info">
                            <h3>Calendario de informes</h3>
                            <p>Vista mensual de tus informes por estado y asistencia.</p>
                        </div>
                    </article>
                </a>

                <?php if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'administrador_oficina'], true)): ?>

                    <a href="<?= BASE_PATH ?>index.php?uri=informes/historialInformes"
                        style="text-decoration: none; color: inherit;">
                        <article class="card">
                            <img src="<?= BASE_PATH ?>public/img/dashboardCard/historialGeneral.jpg" class="card-img"
                                alt="Historial General">
                            <div class="card-info">
                                <h3>Historial General</h3>
                                <p>Consultar informes de todo el personal.</p>
                            </div>
                        </article>
                    </a>
                <?php endif; ?>

                <?php if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'administrador_oficina'], true)): ?>

                    <a href="<?= BASE_PATH ?>index.php?uri=informes/generados"
                        style="text-decoration: none; color: inherit;">
                        <article class="card">
                            <img src="<?= BASE_PATH ?>public/img/dashboardCard/validarInformes.jpg" class="card-img"
                                alt="Informes Generados">
                            <div class="card-info">
                                <h3>Informes Generados</h3>
                                <p>Revisa los informes creados sin asistencia o por justificación.</p>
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