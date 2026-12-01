<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\AsistenciaModel;
use App\Models\ProyectoModel;

AuthMiddleware::checkRole(['Gerente_General', 'Jefe_Proyectos']);

$rol = strtolower((string) ($_SESSION['user_role'] ?? ''));
$idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
$proyectoModel = new ProyectoModel();
$proyectos = $rol === 'gerente_general'
    ? $proyectoModel->getAll()
    : $proyectoModel->getByUsuario($idUsuario);
$idsProyectos = array_values(array_unique(array_map(
    static function (array $proyecto): int {
        return (int) $proyecto['id_proyecto'];
    },
    array_filter(
        $proyectos,
        static function (array $proyecto): bool {
            return (int) $proyecto['id_proyecto'] !== ProyectoModel::CENTRAL_OFFICE_PROJECT_ID;
        }
    )
)));

$buscar = trim((string) ($_GET['buscar'] ?? ''));
$buscar = mb_substr($buscar, 0, 100, 'UTF-8');
$desde = trim((string) ($_GET['desde'] ?? ''));
$hasta = trim((string) ($_GET['hasta'] ?? ''));
foreach (['desde', 'hasta'] as $campoFecha) {
    if ($$campoFecha !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $$campoFecha)) {
        $$campoFecha = '';
    }
}
if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
    $hasta = '';
}

$proyectoSolicitado = (int) ($_GET['proyecto'] ?? 0);
$proyectoNoPermitido = $proyectoSolicitado > 0
    && !in_array($proyectoSolicitado, $idsProyectos, true);

$filtros = [
    'ids_proyectos' => $idsProyectos,
    'id_proyecto' => $proyectoNoPermitido ? -1 : $proyectoSolicitado,
    'buscar' => $buscar,
    'desde' => $desde,
    'hasta' => $hasta,
];
$modelo = new AsistenciaModel();
$totalRegistros = $modelo->contarMarcacionesSinGeolocalizacion($filtros);
$limite = 20;
$totalPaginas = max(1, (int) ceil($totalRegistros / $limite));
$pagina = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPaginas);
$registros = $modelo->obtenerMarcacionesSinGeolocalizacion(
    $filtros,
    $limite,
    ($pagina - 1) * $limite
);
$parametrosPagina = [
    'uri' => 'asistencia/marcacionesSinGeolocalizacion',
    'buscar' => $buscar,
    'proyecto' => $proyectoSolicitado > 0 ? $proyectoSolicitado : '',
    'desde' => $desde,
    'hasta' => $hasta,
];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marcaciones sin geolocalización - AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/asistencia.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .no-geo-page { max-width: 1280px; margin: 0 auto; padding: 20px; }
        .no-geo-header, .no-geo-filters, .no-geo-table-wrap { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; }
        .no-geo-header { padding: 22px; margin-bottom: 16px; }
        .no-geo-header h1 { margin: 0 0 6px; color: #0f172a; }
        .no-geo-header p { margin: 0; color: #64748b; }
        .no-geo-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; align-items: end; padding: 18px; margin-bottom: 16px; }
        .no-geo-filters label { display: grid; gap: 6px; color: #334155; font-size: .85rem; font-weight: 650; }
        .no-geo-filters input, .no-geo-filters select { min-width: 0; padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 7px; }
        .no-geo-actions { display: flex; gap: 8px; align-items: center; }
        .no-geo-actions button, .no-geo-actions a { padding: 9px 13px; border: 0; border-radius: 7px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .no-geo-actions button { background: #1d4ed8; color: #fff; }
        .no-geo-actions a { background: #f1f5f9; color: #334155; }
        .no-geo-table-wrap { overflow-x: auto; }
        .no-geo-table { width: 100%; border-collapse: collapse; }
        .no-geo-table th, .no-geo-table td { padding: 12px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
        .no-geo-table th { background: #f8fafc; color: #475569; font-size: .75rem; text-transform: uppercase; }
        .no-geo-table small { display: block; color: #64748b; margin-top: 3px; }
        .no-geo-badge { display: inline-block; padding: 4px 8px; border-radius: 999px; background: #fff7ed; color: #9a3412; font-size: .75rem; font-weight: 750; }
        .no-geo-reason { max-width: 430px; white-space: pre-wrap; overflow-wrap: anywhere; color: #475569; }
        .no-geo-empty { padding: 32px; text-align: center; color: #64748b; }
        .no-geo-pagination { display: flex; justify-content: center; gap: 8px; margin: 18px 0; }
        .no-geo-pagination a, .no-geo-pagination span { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; color: #334155; text-decoration: none; }
        .no-geo-pagination .active { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
    </style>
</head>

<body class="attendance-page">
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <section class="no-geo-page">
                <header class="no-geo-header">
                    <a href="<?= BASE_PATH ?>index.php?uri=asistencia/gestionAsistencias">← Gestión de asistencias</a>
                    <h1>Marcaciones sin geolocalización</h1>
                    <p>
                        <?= $rol === 'gerente_general'
                            ? 'Consulta las marcaciones excepcionales de todos los proyectos.'
                            : 'Consulta las marcaciones excepcionales de tus proyectos asignados.' ?>
                    </p>
                </header>
                <?php if ($proyectoNoPermitido): ?>
                    <div class="aia-alert aia-alert-danger">El proyecto seleccionado no está disponible en tu alcance.</div>
                <?php endif; ?>

                <form class="no-geo-filters" method="get" action="<?= BASE_PATH ?>index.php">
                    <input type="hidden" name="uri" value="asistencia/marcacionesSinGeolocalizacion">
                    <label>
                        Usuario, nombre o DNI
                        <input type="search" name="buscar" value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
                    </label>
                    <label>
                        Proyecto
                        <select name="proyecto">
                            <option value="0">Todos los proyectos</option>
                            <?php foreach ($proyectos as $proyecto): ?>
                                <?php if ((int) $proyecto['id_proyecto'] === ProyectoModel::CENTRAL_OFFICE_PROJECT_ID) continue; ?>
                                <option value="<?= (int) $proyecto['id_proyecto'] ?>"
                                    <?= $proyectoSolicitado === (int) $proyecto['id_proyecto'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Desde
                        <input type="date" name="desde" value="<?= htmlspecialchars($desde, ENT_QUOTES, 'UTF-8') ?>">
                    </label>
                    <label>
                        Hasta
                        <input type="date" name="hasta" value="<?= htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8') ?>">
                    </label>
                    <div class="no-geo-actions">
                        <button type="submit">Filtrar</button>
                        <a href="<?= BASE_PATH ?>index.php?uri=asistencia/marcacionesSinGeolocalizacion">Limpiar</a>
                    </div>
                </form>

                <div class="no-geo-table-wrap">
                    <table class="no-geo-table">
                        <thead>
                            <tr>
                                <th>Fecha y marcación</th>
                                <th>Usuario</th>
                                <th>Proyecto</th>
                                <th>Entrada / salida</th>
                                <th>Motivo registrado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($registros === []): ?>
                                <tr><td class="no-geo-empty" colspan="5">No hay marcaciones que coincidan con los filtros.</td></tr>
                            <?php else: ?>
                                <?php foreach ($registros as $registro): ?>
                                    <?php
                                    $observaciones = (string) ($registro['observaciones'] ?? '');
                                    $sinGeoEntrada = stripos($observaciones, 'MARCACIÓN SIN GEOLOCALIZACIÓN (entrada)') !== false;
                                    $sinGeoSalida = stripos($observaciones, 'MARCACIÓN SIN GEOLOCALIZACIÓN (salida)') !== false;
                                    $tipoMarcacion = $sinGeoEntrada && $sinGeoSalida
                                        ? 'Entrada y salida'
                                        : ($sinGeoSalida ? 'Salida' : 'Entrada');
                                    ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars(date('d/m/Y', strtotime((string) $registro['fecha'])), ENT_QUOTES, 'UTF-8') ?>
                                            <small><span class="no-geo-badge"><?= htmlspecialchars($tipoMarcacion, ENT_QUOTES, 'UTF-8') ?></span></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars(trim($registro['nombres'] . ' ' . $registro['apellidos']), ENT_QUOTES, 'UTF-8') ?>
                                            <small><?= htmlspecialchars((string) $registro['dni'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $registro['nombre_rol'], ENT_QUOTES, 'UTF-8') ?></small>
                                        </td>
                                        <td><?= htmlspecialchars((string) ($registro['nombre_proyecto'] ?? 'Proyecto no disponible'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            Entrada: <?= htmlspecialchars((string) ($registro['hora_entrada'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                            <small>Salida: <?= htmlspecialchars((string) ($registro['hora_salida'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></small>
                                        </td>
                                        <td class="no-geo-reason"><?= htmlspecialchars($observaciones, ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <nav class="no-geo-pagination" aria-label="Paginación">
                        <?php for ($numeroPagina = 1; $numeroPagina <= $totalPaginas; $numeroPagina++): ?>
                            <?php $urlPagina = BASE_PATH . 'index.php?' . http_build_query($parametrosPagina + ['page' => $numeroPagina]); ?>
                            <?php if ($numeroPagina === $pagina): ?>
                                <span class="active" aria-current="page"><?= $numeroPagina ?></span>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($urlPagina, ENT_QUOTES, 'UTF-8') ?>"><?= $numeroPagina ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
                <p><?= (int) $totalRegistros ?> marcación(es) encontrada(s).</p>
            </section>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
