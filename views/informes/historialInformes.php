<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../App/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Administrador_Oficina']);
$controller = new InformeController();

$filtros = [
    'search' => $_GET['search'] ?? null,
    'tipo_informe' => $_GET['tipo'] ?? null,
    'fecha_desde' => $_GET['desde'] ?? null,
    'fecha_hasta' => $_GET['hasta'] ?? null
];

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
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/menu.js"></script>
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
                <h2 style="font-size: 1.75rem; color: #1a202c;">Historial Maestro de Informes</h2>
                <p style="color: #718096;">Administración y consulta de reportes semanales y mensuales de todo el
                    personal.</p>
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
                            <option value="Semanal" <?= $filtros['tipo_informe'] === 'Semanal' ? 'selected' : '' ?>>Semanal
                            </option>
                            <option value="Mensual" <?= $filtros['tipo_informe'] === 'Mensual' ? 'selected' : '' ?>>Mensual
                            </option>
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
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Colaborador</th>
                                <th>Reporte</th>
                                <th>Título / Proyecto</th>
                                <th>Estado</th>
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
                                        <a href="?uri=informes/informeSemanalImprimir&fecha=<?= $inf['fecha_informe'] ?>&id_usuario=<?= $inf['id_usuario'] ?>"
                                            target="_blank" class="btn-view">
                                            <span>🖨️</span> PDF
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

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
