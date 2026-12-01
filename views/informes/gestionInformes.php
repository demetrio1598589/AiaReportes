<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/helpers/report_project_context.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol para esta pagina
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'] ?? null;

if (!$usuario) {
    header("Location: /login");
    exit;
}

$contextoProyecto = app_resolver_proyecto_informe(
    (int) ($usuario['id_usuario'] ?? 0),
    (int) ($_GET['proyecto'] ?? 0)
);
$mostrarSelectorProyectos = $contextoProyecto['requiere_seleccion'];
$proyectoContexto = $contextoProyecto['proyecto'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia - Gestion de Informes</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130c">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <?php
            $rol = strtolower((string) ($_SESSION['user_role'] ?? ''));
            $modulosInforme = [
                [
                    'ruta' => 'informes/informeDiario',
                    'titulo' => 'Informe diario',
                    'descripcion' => 'Registra las actividades y novedades de tu jornada.',
                    'icono' => 'M6 2h9l5 5v15H6z M15 2v6h6 M9 13h8 M9 17h8',
                ],
                [
                    'ruta' => 'informes/informeSemanal',
                    'titulo' => 'Informe semanal',
                    'descripcion' => 'Resume el avance y los resultados de la semana.',
                    'icono' => 'M7 3v4 M17 3v4 M4 9h16 M5 5h14v16H5z M8 13h3 M13 13h3 M8 17h3',
                ],
                [
                    'ruta' => 'informes/misInformes',
                    'titulo' => 'Mis informes',
                    'descripcion' => 'Consulta tus informes, estados y versiones.',
                    'icono' => 'M4 5h16v15H4z M8 9h8 M8 13h8 M8 17h5',
                ],
                [
                    'ruta' => 'informes/calendarioInformes',
                    'titulo' => 'Calendario',
                    'descripcion' => 'Revisa tus informes y asistencias por fecha.',
                    'icono' => 'M7 3v4 M17 3v4 M4 9h16 M5 5h14v16H5z M8 13h2 M14 13h2 M8 17h2',
                ],
            ];
            if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'administrador_oficina'], true)) {
                array_splice($modulosInforme, 2, 0, [[
                    'ruta' => 'informes/validarInforme',
                    'titulo' => 'Revisar informes',
                    'descripcion' => 'Revisa observaciones, versiones y aprobaciones.',
                    'icono' => 'M6 3h12v18H6z M9 8h6 M9 12h3 M9 16l2 2 4-5',
                ]]);
            }
            if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'administrador_oficina'], true)) {
                $modulosInforme[] = [
                    'ruta' => 'informes/informesPorProyecto',
                    'titulo' => 'Informes por proyecto',
                    'descripcion' => 'Consulta semanales, estados y versiones dentro de cada proyecto.',
                    'icono' => 'M4 6h7v6H4z M13 6h7v6h-7z M4 14h7v6H4z M13 14h7v6h-7z',
                ];
            }
            if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'administrador_oficina'], true)) {
                $modulosInforme[] = [
                    'ruta' => 'informes/generados',
                    'titulo' => 'Informes generados',
                    'descripcion' => 'Consulta los informes creados por el sistema o por justificación.',
                    'icono' => 'M6 2h9l5 5v15H6z M15 2v6h6 M9 13h8 M9 17h5 M12 11v6 M9 14h6',
                ];
            }
            ?>
            <section class="report-hub">
                <header class="report-hub-head">
                    <div>
                        <h2><?= $mostrarSelectorProyectos ? 'Selecciona un proyecto' : 'Informes' ?></h2>
                        <p><?= $mostrarSelectorProyectos
                            ? 'Elige el proyecto para abrir sus informes diarios, semanales y calendario.'
                            : 'Accede a las tareas disponibles para tu rol y mantén el seguimiento del trabajo en un solo lugar.' ?></p>
                    </div>
                </header>
                <?php if ($contextoProyecto['error'] !== ''): ?>
                    <div class="aia-alert aia-alert-danger">
                        <?= htmlspecialchars($contextoProyecto['error'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <?php if ($mostrarSelectorProyectos): ?>
                    <div class="report-hub-grid">
                        <?php foreach ($contextoProyecto['proyectos'] as $proyecto): ?>
                            <a class="report-hub-card" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes&proyecto=<?= (int) $proyecto['id_proyecto'] ?>">
                                <span class="report-hub-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" focusable="false">
                                        <path d="M3 21h18 M5 21V7l7-4 7 4v14 M9 10h2 M13 10h2 M9 14h2 M13 14h2"></path>
                                    </svg>
                                </span>
                                <span class="report-hub-copy">
                                    <h3><?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p><?= htmlspecialchars($proyecto['estado_proyecto'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($proyecto['tipo_lugar'], ENT_QUOTES, 'UTF-8') ?></p>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <?php if ($proyectoContexto): ?>
                        <?php if (count($contextoProyecto['proyectos']) > 1): ?>
                            <a class="report-hub-back" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">← Cambiar proyecto</a>
                        <?php endif; ?>
                        <p class="report-hub-project"><?= htmlspecialchars($proyectoContexto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <div class="report-hub-grid">
                    <?php foreach ($modulosInforme as $moduloInforme): ?>
                        <a class="report-hub-card" href="<?= BASE_PATH ?>index.php?uri=<?= htmlspecialchars($moduloInforme['ruta'], ENT_QUOTES, 'UTF-8') ?><?= $proyectoContexto ? '&proyecto=' . (int) $proyectoContexto['id_proyecto'] : '' ?>">
                            <span class="report-hub-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false">
                                    <path d="<?= htmlspecialchars($moduloInforme['icono'], ENT_QUOTES, 'UTF-8') ?>"></path>
                                </svg>
                            </span>
                            <span class="report-hub-copy">
                                <h3><?= htmlspecialchars($moduloInforme['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p><?= htmlspecialchars($moduloInforme['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                            </span>
                        </a>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>