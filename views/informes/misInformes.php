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

$res = $controller->obtenerHistorial(['id_usuario' => $usuario['id_usuario']], $page);

$informes = $res['data'];
$total_records = $res['total'];
$limit = $res['limit'];
$total_pages = ceil($total_records / $limit);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Mis Informes - AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261116c">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css">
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
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="title" style="margin-bottom: 30px;">
                <h2 style="color: #1a202c; font-size: 1.75rem;">Mis Informes de Gestión
                    <a class="help-context-link"
                        href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=historial"
                        title="Ver la guía de historial y reportes">? Ayuda</a>
                </h2>
                <p style="color: #718096;">Consulte y descargue sus informes diarios, semanales y mensuales presentados.</p>
            </div>

            <div class="list-container">
                <?php if (empty($informes)): ?>
                    <div style="text-align: center; color: #718096; padding: 40px 20px;">
                        <span style="font-size: 3rem; display: block; margin-bottom: 10px;">📄</span>
                        <p>Aún no ha generado informes diarios, semanales o mensuales.</p>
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
                                                <span>👁️</span> Ver
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanalImprimir&fecha=<?= $inf['fecha_informe'] ?>"
                                                target="_blank" class="btn-view">
                                                <span>🖨️</span> Ver / Imprimir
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
                            <?php if ($page > 1): ?>
                                <a href="<?= BASE_PATH ?>index.php?uri=informes/misInformes&page=<?= $page - 1 ?>">« Anterior</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="<?= BASE_PATH ?>index.php?uri=informes/misInformes&page=<?= $i ?>"
                                    class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="<?= BASE_PATH ?>index.php?uri=informes/misInformes&page=<?= $page + 1 ?>">Siguiente »</a>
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
