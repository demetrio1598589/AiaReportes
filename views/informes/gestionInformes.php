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

$rol = strtolower((string) ($_SESSION['user_role'] ?? ''));
$idUsuario = (int) ($usuario['id_usuario'] ?? 0);
$esAlcanceGlobal = in_array($rol, ['admin', 'gerente_general'], true);
if ($esAlcanceGlobal) {
    $proyectosActivos = (new \App\Models\ProyectoModel())->getActivos();
    $proyectoSolicitado = (int) ($_GET['proyecto'] ?? 0);
    $proyectoContexto = null;
    foreach ($proyectosActivos as $proyectoActivo) {
        if ((int) $proyectoActivo['id_proyecto'] === $proyectoSolicitado) {
            $proyectoContexto = $proyectoActivo;
            break;
        }
    }

    $contextoProyecto = [
        'proyectos' => $proyectosActivos,
        'proyecto' => $proyectoContexto,
        'requiere_seleccion' => $proyectoSolicitado <= 0
            && (count($proyectosActivos) > 1 || $proyectosActivos === []),
        'error' => $proyectoSolicitado > 0 && !$proyectoContexto
            ? 'El proyecto solicitado no está activo o no está disponible para consulta.'
            : '',
    ];
    if ($proyectoSolicitado <= 0 && count($proyectosActivos) === 1) {
        $contextoProyecto['proyecto'] = $proyectosActivos[0];
    }
} else {
    $contextoProyecto = app_resolver_proyecto_informe(
        $idUsuario,
        (int) ($_GET['proyecto'] ?? 0)
    );
}
$mostrarSelectorProyectos = $contextoProyecto['requiere_seleccion'];
$proyectoContexto = $contextoProyecto['proyecto'];
$soloRevisionProyecto = $esAlcanceGlobal
    && $proyectoContexto
    && !app_puede_redactar_informe_en_proyecto(
        (int) $proyectoContexto['id_proyecto'],
        $rol
    );
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia - Gestion de Informes</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261201">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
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
            $modulosRedaccion = [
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
                    'ruta' => 'informes/calendarioInformes',
                    'titulo' => 'Calendario',
                    'descripcion' => 'Revisa tus informes y asistencias por fecha.',
                    'icono' => 'M7 3v4 M17 3v4 M4 9h16 M5 5h14v16H5z M8 13h2 M14 13h2 M8 17h2',
                ],
                [
                    'ruta' => 'informes/misInformes',
                    'titulo' => 'Mis informes',
                    'descripcion' => 'Consulta el estado y las versiones de tus informes.',
                    'icono' => 'M4 5h16v15H4z M8 9h8 M8 13h8 M8 17h5',
                ],
            ];
            $modulosGestion = [];
            if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'administrador_oficina'], true)) {
                $modulosGestion[] = [
                    'ruta' => 'informes/validarInforme',
                    'titulo' => 'Revisar informes',
                    'descripcion' => 'Gestiona informes pendientes: revisa su contenido, registra observaciones o aprueba.',
                    'icono' => 'M6 3h12v18H6z M9 8h6 M9 12h3 M9 16l2 2 4-5',
                ];
            }
            if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'administrador_oficina'], true)) {
                $modulosGestion[] = [
                    'ruta' => 'informes/informesPorProyecto',
                    'titulo' => 'Informes por proyecto',
                    'descripcion' => 'Consulta el historial semanal agrupado por proyecto y filtra por colaborador; no es la bandeja de aprobación.',
                    'icono' => 'M4 6h7v6H4z M13 6h7v6h-7z M4 14h7v6H4z M13 14h7v6h-7z',
                ];
            }
            if (in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'administrador_oficina'], true)) {
                $modulosGestion[] = [
                    'ruta' => 'informes/generados',
                    'titulo' => 'Informes generados',
                    'descripcion' => 'Consulta informes creados automáticamente o a partir de justificaciones.',
                    'icono' => 'M6 2h9l5 5v15H6z M15 2v6h6 M9 13h8 M9 17h5 M12 11v6 M9 14h6',
                ];
            }
            ?>
            <section class="report-hub">
                <header class="report-hub-head">
                    <div>
                        <h2><?= $mostrarSelectorProyectos ? 'Selecciona un proyecto' : 'Informes' ?></h2>
                        <p><?= $mostrarSelectorProyectos
                            ? ($esAlcanceGlobal
                                ? 'Elige un proyecto activo para revisar sus informes.'
                                : 'Elige el proyecto para abrir sus informes diarios, semanales y calendario.')
                            : 'Accede a las tareas disponibles para tu rol y mantén el seguimiento del trabajo en un solo lugar.' ?></p>
                    </div>
                </header>
                <?php if ($contextoProyecto['error'] !== ''): ?>
                    <div class="aia-alert aia-alert-danger">
                        <?= htmlspecialchars($contextoProyecto['error'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <?php if ($mostrarSelectorProyectos): ?>
                    <?php if ($contextoProyecto['proyectos'] === []): ?>
                        <div class="report-empty-state">
                            <i class="bi bi-folder2-open" aria-hidden="true"></i>
                            <p>No hay proyectos activos disponibles para revisar.</p>
                        </div>
                    <?php else: ?>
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
                                <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($proyectoContexto): ?>
                        <?php if (count($contextoProyecto['proyectos']) > 1): ?>
                            <a class="report-hub-back" href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes">← Cambiar proyecto</a>
                        <?php endif; ?>
                        <p class="report-hub-project"><?= htmlspecialchars($proyectoContexto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                        <?php if ($soloRevisionProyecto): ?>
                            <div class="aia-alert aia-alert-info">
                                En proyectos fuera de la sede central, Gerencia y Admin pueden consultar y revisar informes, pero no redactarlos.
                            </div>
                        <?php endif; ?>
                        <?php if (!$soloRevisionProyecto): ?>
                    <section class="report-hub-group" aria-labelledby="report-writing-heading">
                        <h3 class="report-hub-group-title" id="report-writing-heading">Redacción y consulta</h3>
                        <div class="report-hub-grid">
                            <?php foreach ($modulosRedaccion as $moduloInforme): ?>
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
                                    <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>
                    <?php if ($modulosGestion !== []): ?>
                        <section class="report-hub-group" aria-labelledby="report-management-heading">
                            <h3 class="report-hub-group-title" id="report-management-heading">Revisión y consulta de gestión</h3>
                            <div class="report-hub-grid">
                                <?php foreach ($modulosGestion as $moduloInforme): ?>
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
                                        <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>