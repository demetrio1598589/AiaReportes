<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\EmpresaModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$empresaModel = new EmpresaModel();
$mensaje = "";
$error = "";
$returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');

// Obtener parámetros de búsqueda y paginación
$search = trim((string) ($_GET['search'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Manejo de mensajes por redirección
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'creado')
        $mensaje = "Área creada correctamente.";
    if ($_GET['msg'] === 'editado')
        $mensaje = "Área actualizada correctamente.";
    if ($_GET['msg'] === 'eliminado')
        $mensaje = "Área eliminada correctamente.";
}

// Procesar Eliminación
if (isset($_GET['delete'])) {
    $id_del = $_GET['delete'];
    if ($empresaModel->esAreaEnUso($id_del)) {
        $error = "No se puede eliminar el área porque existen usuarios asignados a ella.";
    } else {
        if ($empresaModel->deleteArea($id_del)) {
            header('Location: ' . app_navigation_url('adminEmpresa/crudAreas', $returnRoute) . '&msg=eliminado');
            exit();
        } else {
            $error = "Error al intentar eliminar el área.";
        }
    }
}

$total_areas = $empresaModel->countAreas($search);
$total_pages = (int) ceil($total_areas / $limit);
if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $limit;
$areas = $empresaModel->searchAreas($search, $limit, $offset);
$desde = $total_areas > 0 ? $offset + 1 : 0;
$hasta = min($offset + $limit, $total_areas);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Áreas - Sistema de Asistencia</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/empresa-admin.css?v=20261201">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/assignment-preview.js?v=20261201"></script>
    <style>
        .full-card {
            background: #fff;
            border-radius: 12px;
            padding: 25px;
            width: 100%;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .search-container {
            display: flex;
            gap: 10px;
            flex-grow: 1;
            max-width: 500px;
        }

        .search-input {
            flex-grow: 1;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .btn-add {
            background: #10b981;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add:hover {
            background-color: #1d4ed8;
            transform: translateY(-1px);
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 15px;
            background: #030083;
            color: #fff;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid #edf2f7;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
        }

        tr:hover {
            background: #f9fafb;
        }

        .action-btns {
            display: flex;
            gap: 8px;
        }

        .btn-icon {
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-edit {
            background: #eef2ff;
            color: #4f46e5;
        }

        .btn-edit:hover {
            background: #4f46e5;
            color: white;
        }

        .btn-delete {
            background: #fef2f2;
            color: #ef4444;
        }

        .btn-delete:hover {
            background: #ef4444;
            color: white;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 30px;
        }

        .page-link {
            padding: 8px 14px;
            border-radius: 6px;
            background: white;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #333;
            transition: all 0.2s;
        }

        .page-link.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .page-link:hover:not(.active) {
            background: #f1f5f9;
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Gestión de Áreas</h2>
                <p>Haz clic en el nombre o la descripción para ver quiénes están asignados y en qué proyectos.</p>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert-success"
                    style="padding:15px; background:#dcfce7; color:#166534; border-radius:8px; margin-bottom:20px;">
                    <?= $mensaje ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert-danger"
                    style="padding:15px; background:#fee2e2; color:#991b1b; border-radius:8px; margin-bottom:20px;">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <div class="full-card">
                <div class="header-actions">
                    <form action="" method="GET" class="search-container">
                        <input type="hidden" name="uri" value="adminEmpresa/crudAreas">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="text" name="search" class="search-input" placeholder="Buscar por nombre..."
                            value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn-action" style="padding: 10px 20px;">Buscar</button>
                    </form>

                    <a href="<?= app_navigation_url('adminEmpresa/crearArea', 'adminEmpresa/crudAreas') ?>" class="btn-add">
                        <i class="bi bi-plus-circle-fill"></i> Agregar Nueva
                    </a>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th style="width: 30%;">Nombre del Área</th>
                                <th>Descripción</th>
                                <th style="width: 140px;">Usuarios activos</th>
                                <th style="width: 120px; text-align: center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($areas)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #94a3b8; padding: 40px;">No se
                                        encontraron áreas vinculadas.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($areas as $index => $area): ?>
                                    <tr>
                                        <td style="color: #94a3b8; font-weight: 600;"><?= $offset + $index + 1 ?></td>
                                        <td>
                                            <button type="button" class="company-assignment-trigger"
                                                data-company-assignment-trigger data-type="area"
                                                data-id="<?= (int) $area['id_area'] ?>"
                                                aria-haspopup="dialog"
                                                data-title="Personal del área: <?= htmlspecialchars($area['nombre_area'], ENT_QUOTES, 'UTF-8') ?>">
                                                <strong><?= htmlspecialchars($area['nombre_area']) ?></strong>
                                                <i class="bi bi-people" aria-hidden="true"></i>
                                            </button>
                                        </td>
                                        <td style="color: #64748b; font-size: 0.95rem;">
                                            <button type="button" class="company-assignment-trigger company-assignment-trigger--description"
                                                data-company-assignment-trigger data-type="area"
                                                data-id="<?= (int) $area['id_area'] ?>"
                                                aria-haspopup="dialog"
                                                data-title="Personal del área: <?= htmlspecialchars($area['nombre_area'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($area['descripcion_area_empresa']) ?>
                                            </button>
                                        </td>
                                        <td>
                                            <span class="company-user-count">
                                                <?= (int) ($area['cantidad_usuarios'] ?? 0) ?>
                                            </span>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="action-btns">
                                                <a href="<?= app_navigation_url('adminEmpresa/editarArea', 'adminEmpresa/crudAreas') ?>&amp;id=<?= (int) $area['id_area'] ?>"
                                                    class="btn-icon btn-edit" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="<?= app_navigation_url('adminEmpresa/crudAreas', $returnRoute) ?>&amp;delete=<?= (int) $area['id_area'] ?>"
                                                    class="btn-icon btn-delete" title="Eliminar"
                                                    onclick="return confirm('¿Está seguro de eliminar esta área?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?uri=adminEmpresa/crudAreas&amp;return_to=<?= urlencode($returnRoute) ?>&amp;page=<?= $i ?>&amp;search=<?= urlencode($search) ?>"
                                class="page-link <?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
                <p style="margin-top:16px;color:#64748b;font-size:.85rem;">
                    Mostrando <strong><?= $desde ?></strong> a <strong><?= $hasta ?></strong> de <strong><?= $total_areas ?></strong> áreas
                </p>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/assignmentPreviewDialog.php'; ?>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
