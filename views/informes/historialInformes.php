<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Administrador_Oficina']);
$controller = new InformeController();

$tipoSolicitado = array_key_exists('tipo', $_GET)
    ? (string) ($_GET['tipo'] ?? '')
    : 'Semanal';
if (!in_array($tipoSolicitado, ['', 'Diario', 'Semanal', 'Mensual'], true)) {
    $tipoSolicitado = 'Semanal';
}

$filtros = [
    'search' => $_GET['search'] ?? null,
    'tipo_informe' => $tipoSolicitado !== '' ? $tipoSolicitado : null,
    'id_proyecto' => $_GET['proyecto'] ?? null,
    'origen' => $_GET['origen'] ?? null,
    'fecha_desde' => $_GET['desde'] ?? null,
    'fecha_hasta' => $_GET['hasta'] ?? null
];

$proyectosFiltro = (new \App\Models\ProyectoModel())->getAll();

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;

$res = $controller->obtenerHistorial($filtros, $page);

$informes = $res['data'];
$total_records = $res['total'];
$limit = $res['limit'];
$total_pages = ceil($total_records / $limit);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Historial General de Informes - AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261116c">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .filter-container {
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            border: 1px solid #e2e8f0;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-weight: 600;
            color: #4a5568;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px 12px;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.2s;
        }

        .filter-group input:focus {
            border-color: #4f46e5;
            outline: none;
        }

        .list-container {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 15px 12px;
            border-bottom: 1px solid #edf2f7;
            text-align: left;
        }

        th {
            background-color: #f7fafc;
            color: #4a5568;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
        }

        tr:hover {
            background-color: #f8fafc;
        }

        .btn-search {
            background: #1e293b;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.2s;
        }

        .btn-search:hover {
            background: #0f172a;
        }

        .btn-view {
            padding: 8px 14px;
            background: #4f46e5;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-view:hover {
            background: #4338ca;
        }

        .pagination {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 25px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 14px;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            color: #4a5568;
            border-radius: 6px;
            font-size: 14px;
        }

        .pagination .active {
            background: #4f46e5;
            color: #fff;
            border-color: #4f46e5;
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
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="title" style="margin-bottom: 30px;">
                <h2 style="font-size: 1.75rem; color: #1a202c;">Historial Maestro de Informes
                    <a class="help-context-link"
                        href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=historial"
                        title="Ver la guía de historial y reportes">? Ayuda</a>
                </h2>
                <p style="color: #718096;">Administración y consulta de reportes de todo el personal. Por defecto se
                    muestran los informes semanales.</p>
            </div>

            <!-- Filtros -->
            <div class="filter-container">
                <form method="GET" class="filter-form">
                    <input type="hidden" name="uri" value="informes/historialInformes">

                    <div class="filter-group">
                        <label>👤 Colaborador (Nombre / DNI)</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($filtros['search'] ?? '') ?>"
                            placeholder="DNI o Nombre...">
                    </div>

                    <div class="filter-group">
                        <label>📂 Tipo</label>
                        <select name="tipo">
                            <option value="">Todos los tipos</option>
                            <option value="Diario" <?= $filtros['tipo_informe'] === 'Diario' ? 'selected' : '' ?>>Diario
                            </option>
                            <option value="Semanal" <?= $filtros['tipo_informe'] === 'Semanal' ? 'selected' : '' ?>>Semanal
                            </option>
                            <option value="Mensual" <?= $filtros['tipo_informe'] === 'Mensual' ? 'selected' : '' ?>>Mensual
                            </option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>🏗️ Proyecto / Obra</label>
                        <select name="proyecto">
                            <option value="">Todos los proyectos</option>
                            <?php foreach ($proyectosFiltro as $proyecto): ?>
                                <option value="<?= (int) $proyecto['id_proyecto'] ?>"
                                    <?= (string) ($filtros['id_proyecto'] ?? '') === (string) $proyecto['id_proyecto'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $proyecto['nombre_proyecto']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>🔖 Origen</label>
                        <select name="origen">
                            <option value="">Todos los orígenes</option>
                            <option value="Normal" <?= $filtros['origen'] === 'Normal' ? 'selected' : '' ?>>Normal</option>
                            <option value="Retroactivo" <?= $filtros['origen'] === 'Retroactivo' ? 'selected' : '' ?>>
                                Retroactivo</option>
                            <option value="Sin Asistencia" <?= $filtros['origen'] === 'Sin Asistencia' ? 'selected' : '' ?>>
                                Sin asistencia</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>📅 Desde</label>
                        <input type="date" name="desde" value="<?= htmlspecialchars($filtros['fecha_desde'] ?? '') ?>">
                    </div>

                    <div class="filter-group">
                        <label>📅 Hasta</label>
                        <input type="date" name="hasta" value="<?= htmlspecialchars($filtros['fecha_hasta'] ?? '') ?>">
                    </div>

                    <button type="submit" class="btn-search">🔍 Filtrar Resultados</button>
                    <a href="?uri=informes/historialInformes"
                        style="text-align: center; color: #e53e3e; text-decoration: none; font-size: 12px; font-weight: 600;">Limpiar
                        Filtros</a>
                </form>
            </div>

            <div class="list-container">
                <?php if (empty($informes)): ?>
                    <div style="text-align: center; color: #718096; padding: 40px;">
                        <span style="font-size: 3rem;">🔍</span>
                        <p>No se encontraron resultados para los criterios seleccionados.</p>
                    </div>
                <?php else: ?>
                    <div class="tabla-responsive tabla-responsive--wide">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Colaborador</th>
                                <th>Reporte</th>
                                <th>Título / Proyecto</th>
                                <th>Estado</th>
                                <th>Origen</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($informes as $inf): ?>
                                <tr>
                                    <td style="font-weight: 500;"><?= htmlspecialchars(FechaHelper::formatoCortoConDia($inf['fecha_informe'])) ?></td>
                                    <td>
                                        <div style="font-weight: 700; color: #2d3748;">
                                            <?= htmlspecialchars($inf['nombres'] . ' ' . $inf['apellidos']) ?>
                                        </div>
                                        <div style="font-size: 11px; color: #718096;">DNI: <?= htmlspecialchars($inf['dni']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="tipo-badge badge-<?= strtolower($inf['tipo_informe']) ?>">
                                            <?= $inf['tipo_informe'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-size: 13px; font-weight: 600; color: #4a5568;">
                                            <?= htmlspecialchars($inf['titulo_informe'] ?? 'Sin título') ?>
                                        </div>
                                        <div style="font-size: 11px; color: #a0aec0;">
                                            <?= htmlspecialchars($inf['nombre_proyecto'] ?? 'General') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span
                                            style="font-size: 12px; font-weight: 700; color: <?= $inf['estado_informe'] === 'Aprobado' ? '#059669' : ($inf['estado_informe'] === 'En Correccion' ? '#dc2626' : '#4b5563') ?>;">
                                            <?= htmlspecialchars($inf['estado_informe']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php $origen = $inf['origen_informe'] ?? 'Normal'; ?>
                                        <?php if ($origen === 'Sin Asistencia'): ?>
                                            <span
                                                style="display:inline-block; padding:3px 8px; border-radius:999px; background:#fef3c7; color:#92400e; font-size:11px; font-weight:700;">
                                                Sin asistencia
                                            </span>
                                            <?php if (!empty($inf['generador'])): ?>
                                                <div style="font-size:11px; color:#a0aec0; margin-top:3px;">
                                                    Generó: <?= htmlspecialchars((string) $inf['generador']) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="font-size:12px; color:#4b5563;"><?= htmlspecialchars($origen) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (($inf['tipo_informe'] ?? '') === 'Diario'): ?>
                                            <a href="?uri=informes/verInformeDiario&id=<?= (int) $inf['id_informe'] ?>"
                                                target="_blank" class="btn-view">
                                                <span>👁️</span> Ver
                                            </a>
                                        <?php else: ?>
                                            <a href="?uri=informes/informeSemanalImprimir&fecha=<?= $inf['fecha_informe'] ?>&id_usuario=<?= $inf['id_usuario'] ?>"
                                                target="_blank" class="btn-view">
                                                <span>🖨️</span> PDF
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php
                            $params = $_GET;
                            unset($params['page']);
                            $q = http_build_query($params);

                            if ($page > 1): ?>
                                <a href="?<?= $q ?>&page=<?= $page - 1 ?>">Anterior</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?<?= $q ?>&page=<?= $i ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="?<?= $q ?>&page=<?= $page + 1 ?>">Siguiente</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <p style="font-size: 12px; color: #a0aec0; margin-top: 20px; text-align: right;">Total encontrados:
                        <?= $total_records ?> (Límite visual 200)
                    </p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
