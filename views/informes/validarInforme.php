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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->procesarValidacion($_POST);
}

$id_viendo = $_GET['id'] ?? null;
$informe = null;
$detalles = [];

if ($id_viendo) {
    $db = (new \Config\Database())->getConnection();
    $sql = "SELECT i.*, u.nombres, u.apellidos, u.dni FROM informes i JOIN usuarios u ON i.id_usuario = u.id_usuario WHERE i.id_informe = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id_viendo]);
    $informe = $stmt->fetch(\PDO::FETCH_ASSOC);

    if ($informe) {
        $sqlD = "SELECT * FROM informe_detalles WHERE id_informe = ?";
        $stmtD = $db->prepare($sqlD);
        $stmtD->execute([$id_viendo]);
        $detalles_db = $stmtD->fetchAll(\PDO::FETCH_ASSOC);

        $mod = new \App\Models\InformeModel();
        foreach ($detalles_db as $d) {
            $d['fotos'] = $mod->obtenerFotosPorDetalle($d['id_detalle']);
            $detalles[] = $d;
        }
    }
} else {
    $search = $_GET['search'] ?? null;
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    if ($page < 1)
        $page = 1;

    $res = $controller->obtenerValidaciones($_SESSION['user_role'] ?? '', $search, $page);
    $informes = $res['data'];
    $total_records = $res['total'];
    $limit = $res['limit'];
    $total_pages = ceil($total_records / $limit);
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Validar Informes</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/menu.js"></script>
    <style>
        .list-container {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .btn-view {
            padding: 6px 12px;
            background: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }

        .btn-view:hover {
            background: #0056b3;
        }

        /* Viewer styles */
        .report-view {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .report-header {
            border-bottom: 2px solid #0056b3;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .report-header h2 {
            margin: 0 0 10px 0;
            color: #333;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
        }

        .actividad-bloque {
            border: 1px solid #e0e0e0;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #10b981;
        }

        .fotos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .fotos-grid img {
            width: 100%;
            aspect-ratio: 4/3;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #ccc;
            cursor: pointer;
        }

        .validation-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #eee;
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .btn-aprobar {
            background: #10b981;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }

        .btn-aprobar:hover {
            background: #059669;
        }

        .btn-rechazar {
            background: #ef4444;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }

        .btn-rechazar:hover {
            background: #dc2626;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 15px;
            color: #555;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        /* Pagination & Search */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #007bff;
            border-radius: 4px;
            font-size: 14px;
        }

        .pagination a:hover {
            background: #f8f9fa;
        }

        .pagination .active {
            background: #007bff;
            color: #fff;
            border-color: #007bff;
        }

        .search-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .search-container input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 15px;
        }

        .btn-search {
            padding: 10px 20px;
            background: #4b5563;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-search:hover {
            background: #374151;
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <?php if (!$id_viendo): ?>
                <h2>Validación de Informes</h2>

                <!-- Buscador -->
                <form method="GET" class="search-container">
                    <input type="hidden" name="uri" value="informes/validarInforme">
                    <input type="text" name="search" placeholder="Buscar por nombre, apellidos o DNI..."
                        value="<?= htmlspecialchars($search ?? '') ?>">
                    <button type="submit" class="btn-search">🔍 Buscar</button>
                    <?php if ($search): ?>
                        <a href="?uri=informes/validarInforme" style="padding: 10px; text-decoration:none; color:#ef4444;">✖
                            Limpiar</a>
                    <?php endif; ?>
                </form>

                <div class="list-container">
                    <?php if (empty($informes)): ?>
                        <p>No se encontraron informes pendientes de validación.</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Tipo</th>
                                    <th>Título</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($informes as $inf): ?>
                                    <tr>
                                        <td><?= htmlspecialchars(FechaHelper::formatoCortoConDia($inf['fecha_informe'])) ?></td>
                                        <td><?= htmlspecialchars($inf['nombres'] . ' ' . $inf['apellidos']) ?> (DNI:
                                            <?= htmlspecialchars($inf['dni']) ?>)
                                        </td>
                                        <td><?= htmlspecialchars($inf['tipo_informe']) ?></td>
                                        <td><?= htmlspecialchars($inf['titulo_informe']) ?></td>
                                        <td><strong><?= htmlspecialchars($inf['estado_informe']) ?></strong></td>
                                        <td>
                                            <a href="?uri=informes/validarInforme&id=<?= $inf['id_informe'] ?>"
                                                class="btn-view">Revisar</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <!-- Paginación -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php
                                $query_search = $search ? "&search=" . urlencode($search) : "";

                                if ($page > 1): ?>
                                    <a href="?uri=informes/validarInforme&page=<?= $page - 1 ?><?= $query_search ?>">« Anterior</a>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="active"><?= $i ?></span>
                                    <?php else: ?>
                                        <a href="?uri=informes/validarInforme&page=<?= $i ?><?= $query_search ?>"><?= $i ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <a href="?uri=informes/validarInforme&page=<?= $page + 1 ?><?= $query_search ?>">Siguiente »</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <a href="?uri=informes/validarInforme" class="back-link">← Volver a la lista</a>

                <?php if (!$informe): ?>
                    <p>Informe no encontrado.</p>
                <?php else: ?>
                    <div class="report-view">
                        <div class="report-header">
                            <h2>Visor de Informe <?= htmlspecialchars($informe['tipo_informe']) ?></h2>
                            <span
                                style="display:inline-block; padding:4px 8px; background:#e0f2fe; color:#0369a1; border-radius:4px; font-weight:bold;">
                                Estado: <?= htmlspecialchars($informe['estado_informe']) ?>
                            </span>
                        </div>

                        <div class="info-grid">
                            <div><strong>Usuario:</strong>
                                <?= htmlspecialchars($informe['nombres'] . ' ' . $informe['apellidos']) ?></div>
                            <div><strong>Fecha de Informe:</strong>
                                <?= htmlspecialchars(FechaHelper::conDiaSemana($informe['fecha_informe'])) ?>
                            </div>
                            <div><strong>Título:</strong> <?= htmlspecialchars($informe['titulo_informe']) ?></div>
                        </div>

                        <h3>Contenido</h3>
                        <?php if (empty($detalles)): ?>
                            <p>No hay actividades registradas en este informe o es semanal.</p>
                        <?php else: ?>
                            <?php foreach ($detalles as $idx => $d): ?>
                                <div class="actividad-bloque">
                                    <h4 style="margin-top:0; color:#374151;">
                                        <?= ($idx + 1) . ". " . htmlspecialchars($d['titulo_actividad']) ?>
                                    </h4>
                                    <?php if (!empty($d['descripcion_es_html'])): ?>
                                        <div class="informe-html"><?= $d['descripcion_actividad'] ?></div>
                                    <?php else: ?>
                                        <p style="white-space: pre-wrap; color:#555;"><?= htmlspecialchars($d['descripcion_actividad']) ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($d['fotos'])): ?>
                                        <div class="fotos-grid">
                                            <?php foreach ($d['fotos'] as $f):
                                                $ruta = (defined('BASE_PATH') ? BASE_PATH : '') . 'Public/Uploads/informes/' . $f['ruta_archivo'];
                                                ?>
                                                <img src="<?= $ruta ?>" loading="lazy" onclick="window.open(this.src)">
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Acciones de Validacion -->
                        <?php if (in_array($informe['estado_informe'], ['Enviado', 'En Correccion'])): ?>
                            <form method="POST" class="validation-actions">
                                <input type="hidden" name="id_informe" value="<?= $informe['id_informe'] ?>">
                                <button type="submit" name="accion" value="aprobar" class="btn-aprobar"
                                    onclick="return confirm('¿Aprobar informe?')">
                                    Aprobar Informe
                                </button>
                                <button type="submit" name="accion" value="rechazar" class="btn-rechazar"
                                    onclick="return confirm('¿Marcar como En Corrección?')">
                                    En Corrección
                                </button>
                            </form>
                        <?php else: ?>
                            <div
                                style="margin-top:20px; padding:15px; background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; border-radius:6px; text-align:center;">
                                Este informe ya no requiere validación (Estado Actual: <?= $informe['estado_informe'] ?>)
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
