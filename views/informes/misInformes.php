<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::check();
$usuario = $_SESSION['user'];
$controller = new InformeController();

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;

// Filtro por tipo: por defecto se muestran los informes semanales.
$tipo = (string) ($_GET['tipo'] ?? 'Semanal');
if (!in_array($tipo, ['Todos', 'Semanal', 'Diario'], true)) {
    $tipo = 'Semanal';
}

$fecha_desde = trim((string) ($_GET['fecha_desde'] ?? ''));
$fecha_hasta = trim((string) ($_GET['fecha_hasta'] ?? ''));

// Validar formato de fechas para no enviar valores inválidos al modelo.
foreach (['fecha_desde', 'fecha_hasta'] as $campoFecha) {
    if ($$campoFecha !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $$campoFecha)) {
        $$campoFecha = '';
    }
}

$filtros = ['id_usuario' => $usuario['id_usuario']];
if ($tipo !== 'Todos') {
    $filtros['tipo_informe'] = $tipo;
}
if ($fecha_desde !== '') {
    $filtros['fecha_desde'] = $fecha_desde;
}
if ($fecha_hasta !== '') {
    $filtros['fecha_hasta'] = $fecha_hasta;
}

$res = $controller->obtenerHistorial($filtros, $page);

$informes = $res['data'];
$total_records = $res['total'];
$limit = $res['limit'];
$total_pages = ceil($total_records / $limit);
$desdeRegistro = $total_records > 0 ? (($page - 1) * $limit + 1) : 0;
$hastaRegistro = min($page * $limit, $total_records);

// Parámetros que deben conservarse en la paginación.
$paramsFiltro = ['uri' => 'informes/misInformes', 'tipo' => $tipo];
if ($fecha_desde !== '') {
    $paramsFiltro['fecha_desde'] = $fecha_desde;
}
if ($fecha_hasta !== '') {
    $paramsFiltro['fecha_hasta'] = $fecha_hasta;
}
$queryFiltro = http_build_query($paramsFiltro);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Mis Informes - AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .list-container {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-top: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf2f7;
            text-align: left;
        }

        th {
            background-color: #f7fafc;
            color: #4a5568;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.025em;
        }

        tr:hover {
            background-color: #f8fafc;
        }

        .tipo-badge {
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-semanal {
            background: #e0f2fe;
            color: #0369a1;
        }

        .badge-mensual {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-view {
            padding: 8px 14px;
            background: #4f46e5;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: background 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-view:hover {
            background: #4338ca;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 30px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 16px;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            color: #4a5568;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .pagination a:hover {
            background: #edf2f7;
            border-color: #cbd5e0;
        }

        .pagination .active {
            background: #4f46e5;
            color: #fff;
            border-color: #4f46e5;
            box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
        }

        .filtros-informes {
            background: #fff;
            border-radius: 10px;
            padding: 18px 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            align-items: flex-end;
            margin-bottom: 16px;
        }

        .filtros-informes .grupo {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .filtros-informes label {
            font-size: 12px;
            font-weight: 700;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .filtros-informes input[type="date"] {
            padding: 9px 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: inherit;
            color: #2d3748;
        }

        .tipo-tabs {
            display: inline-flex;
            background: #f1f5f9;
            border-radius: 10px;
            padding: 4px;
            gap: 2px;
        }

        .tipo-tabs a {
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            color: #4a5568;
            font-size: 13px;
            font-weight: 600;
        }

        .tipo-tabs a.activo {
            background: #4f46e5;
            color: #fff;
            box-shadow: 0 2px 6px rgba(79, 70, 229, 0.3);
        }

        .btn-filtrar {
            padding: 10px 18px;
            background: #4f46e5;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-limpiar {
            padding: 10px 14px;
            background: #eef2ff;
            color: #4338ca;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130b">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="title">
                <h2>Mis informes
                    <a class="help-context-link"
                        href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=historial"
                        title="Ver la guía de historial y reportes">? Ayuda</a>
                </h2>
                <p>Consulta tus informes diarios y semanales. Por defecto se muestran los informes semanales.</p>
            </div>

            <form method="GET" action="<?= BASE_PATH ?>index.php" class="filtros-informes">
                <input type="hidden" name="uri" value="informes/misInformes">

                <div class="grupo">
                    <label>Tipo de informe</label>
                    <div class="tipo-tabs">
                        <?php foreach (['Todos' => 'Todos', 'Semanal' => 'Semanales', 'Diario' => 'Diarios'] as $valor => $etiqueta): ?>
                            <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars(http_build_query(array_merge(
                                ['uri' => 'informes/misInformes', 'tipo' => $valor],
                                $fecha_desde !== '' ? ['fecha_desde' => $fecha_desde] : [],
                                $fecha_hasta !== '' ? ['fecha_hasta' => $fecha_hasta] : []
                            ))) ?>" class="<?= $tipo === $valor ? 'activo' : '' ?>">
                                <?= $etiqueta ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grupo">
                    <label for="fecha_desde">Desde</label>
                    <input type="date" id="fecha_desde" name="fecha_desde" value="<?= htmlspecialchars($fecha_desde) ?>">
                </div>

                <div class="grupo">
                    <label for="fecha_hasta">Hasta</label>
                    <input type="date" id="fecha_hasta" name="fecha_hasta" value="<?= htmlspecialchars($fecha_hasta) ?>">
                </div>

                <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
                <button type="submit" class="btn-filtrar">Buscar</button>
                <a href="<?= BASE_PATH ?>index.php?uri=informes/misInformes&tipo=<?= urlencode($tipo) ?>"
                    class="btn-limpiar">Limpiar fechas</a>
            </form>

            <div class="list-container">
                <?php if (empty($informes)): ?>
                    <div class="report-empty-state">
                        <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                        <p>
                            <?php if ($tipo === 'Semanal'): ?>
                                No se encontraron informes semanales con los filtros seleccionados.
                            <?php elseif ($tipo === 'Diario'): ?>
                                No se encontraron informes diarios con los filtros seleccionados.
                            <?php else: ?>
                                No se encontraron informes con los filtros seleccionados.
                            <?php endif; ?>
                        </p>
                        <a href="<?= BASE_PATH ?>index.php?uri=informes/gestionInformes"
                            style="color: #4f46e5; text-decoration: underline; margin-top: 10px; display: inline-block;">Ir
                            a gestión de informes</a>
                    </div>
                <?php else: ?>
                    <div class="tabla-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha Informe</th>
                                <th>Tipo</th>
                                <th>Título / Proyecto</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($informes as $inf): ?>
                                <tr>
                                    <td style="font-weight: 500; color: #2d3748;">
                                        <?= htmlspecialchars(FechaHelper::formatoCortoConDia($inf['fecha_informe'])) ?>
                                    </td>
                                    <td>
                                        <span class="tipo-badge badge-<?= strtolower($inf['tipo_informe']) ?>">
                                            <?= $inf['tipo_informe'] ?>
                                        </span>
                                        <?php if (($inf['origen_informe'] ?? 'Normal') === 'Sin Asistencia'): ?>
                                            <div
                                                style="margin-top:4px; display:inline-block; padding:2px 8px; border-radius:999px; background:#fef3c7; color:#92400e; font-size:10px; font-weight:700;">
                                                Sin asistencia
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #2d3748;">
                                            <?= htmlspecialchars($inf['titulo_informe'] ?? 'Sin título') ?>
                                        </div>
                                        <div style="font-size: 12px; color: #718096;">
                                            <?= htmlspecialchars($inf['nombre_proyecto'] ?? 'Sede Central') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span
                                            style="font-size: 13px; font-weight: 600; color: <?= $inf['estado_informe'] === 'Aprobado' ? '#059669' : ($inf['estado_informe'] === 'En Correccion' ? '#dc2626' : '#4b5563') ?>;">
                                            <?= htmlspecialchars($inf['estado_informe']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (($inf['tipo_informe'] ?? '') === 'Diario'): ?>
                                            <a href="<?= BASE_PATH ?>index.php?uri=informes/verInformeDiario&id=<?= (int) $inf['id_informe'] ?>"
                                                target="_blank" class="btn-view">
                                                <i class="bi bi-eye" aria-hidden="true"></i> Ver
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanalImprimir&id=<?= (int) $inf['id_informe'] ?>&proyecto=<?= (int) $inf['id_proyecto'] ?>"
                                                target="_blank" class="btn-view">
                                                <i class="bi bi-printer" aria-hidden="true"></i> Ver / Imprimir
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <p class="total-registros">
                        Mostrando <?= $desdeRegistro ?>–<?= $hastaRegistro ?> de <?= $total_records ?> informes
                    </p>
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="<?= BASE_PATH ?>index.php?<?= $queryFiltro ?>&page=<?= $page - 1 ?>">« Anterior</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="<?= BASE_PATH ?>index.php?<?= $queryFiltro ?>&page=<?= $i ?>"
                                    class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="<?= BASE_PATH ?>index.php?<?= $queryFiltro ?>&page=<?= $page + 1 ?>">Siguiente »</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
