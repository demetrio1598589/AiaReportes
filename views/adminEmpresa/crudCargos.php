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
        $mensaje = "Cargo creado correctamente.";
    if ($_GET['msg'] === 'editado')
        $mensaje = "Cargo actualizado correctamente.";
    if ($_GET['msg'] === 'eliminado')
        $mensaje = "Cargo eliminado correctamente.";
}

// Procesar Eliminación
if (isset($_GET['delete'])) {
    $id_del = $_GET['delete'];
    if ($empresaModel->esCargoEnUso($id_del)) {
        $error = "No se puede eliminar el cargo porque existen usuarios asignados a este puesto.";
    } else {
        if ($empresaModel->deleteCargo($id_del)) {
            header('Location: ' . app_navigation_url('adminEmpresa/crudCargos', $returnRoute) . '&msg=eliminado');
            exit();
        } else {
            $error = "Error al intentar eliminar el cargo.";
        }
    }
}

$total_cargos = $empresaModel->countCargos($search);
$total_pages = (int) ceil($total_cargos / $limit);
if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $limit;
$cargos = $empresaModel->searchCargos($search, $limit, $offset);
$desde = $total_cargos > 0 ? $offset + 1 : 0;
$hasta = min($offset + $limit, $total_cargos);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Cargos - Sistema de Asistencia</title>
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
            align-items: center;
            /* Alineación vertical */
            gap: 10px;
            /* Espacio entre botones */
            width: 100%;
            /* Ocupar todo el ancho de la página */
            margin-bottom: 20px;
        }

        .btn-add {
            margin-left: auto;
            /* EMPUJA EL BOTÓN AL EXTREMO DERECHO */
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 10px 20px;
            background-color: #28a745;
            /* Verde para destacar */
            color: white;
            text-decoration: none;
            border-radius: 4px;
            white-space: nowrap;
            /* Evita que el texto se rompa en dos líneas */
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
                <h2>Gestión de Cargos</h2>
                <p>Haz clic en el nombre o la descripción para ver quiénes ocupan cada cargo y en qué proyectos.</p>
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
                        <input type="hidden" name="uri" value="adminEmpresa/crudCargos">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="text" name="search" class="search-input" placeholder="Buscar por nombre..."
                            value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn-action" style="padding: 10px 20px;">Buscar</button>
                    </form>

                    <a href="<?= app_navigation_url('adminEmpresa/crearCargo', 'adminEmpresa/crudCargos') ?>" class="btn-add">
                        <i class="bi bi-plus-circle-fill"></i> Agregar Nuevo
                    </a>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th style="width: 30%;">Nombre del Cargo</th>
                                <th>Descripción</th>
                                <th style="width: 140px;">Usuarios activos</th>
                                <th style="width: 120px; text-align: center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cargos)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #94a3b8; padding: 40px;">No se
                                        encontraron cargos vinculados.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($cargos as $index => $cargo): ?>
                                    <tr>
                                        <td style="color: #94a3b8; font-weight: 600;"><?= $offset + $index + 1 ?></td>
                                        <td>
                                            <button type="button" class="company-assignment-trigger"
                                                data-company-assignment-trigger data-type="cargo"
                                                data-id="<?= (int) $cargo['id_cargo'] ?>"
                                                aria-haspopup="dialog"
                                                data-title="Personal del cargo: <?= htmlspecialchars($cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?>">
                                                <strong><?= htmlspecialchars($cargo['nombre_cargo']) ?></strong>
                                                <i class="bi bi-people" aria-hidden="true"></i>
                                            </button>
                                        </td>
                                        <td style="color: #64748b; font-size: 0.95rem;">
                                            <button type="button" class="company-assignment-trigger company-assignment-trigger--description"
                                                data-company-assignment-trigger data-type="cargo"
                                                data-id="<?= (int) $cargo['id_cargo'] ?>"
                                                aria-haspopup="dialog"
                                                data-title="Personal del cargo: <?= htmlspecialchars($cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($cargo['descripcion_cargo']) ?>
                                            </button>
                                        </td>
                                        <td>
                                            <span class="company-user-count">
                                                <?= (int) ($cargo['cantidad_usuarios'] ?? 0) ?>
                                            </span>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="action-btns">
                                                <a href="<?= app_navigation_url('adminEmpresa/editarCargo', 'adminEmpresa/crudCargos') ?>&amp;id=<?= (int) $cargo['id_cargo'] ?>"
                                                    class="btn-icon btn-edit" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="<?= app_navigation_url('adminEmpresa/crudCargos', $returnRoute) ?>&amp;delete=<?= (int) $cargo['id_cargo'] ?>"
                                                    class="btn-icon btn-delete" title="Eliminar"
                                                    onclick="return confirm('¿Está seguro de eliminar este cargo?')">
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
                            <a href="?uri=adminEmpresa/crudCargos&amp;return_to=<?= urlencode($returnRoute) ?>&amp;page=<?= $i ?>&amp;search=<?= urlencode($search) ?>"
                                class="page-link <?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
                <p style="margin-top:16px;color:#64748b;font-size:.85rem;">
                    Mostrando <strong><?= $desde ?></strong> a <strong><?= $hasta ?></strong> de <strong><?= $total_cargos ?></strong> cargos
                </p>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/assignmentPreviewDialog.php'; ?>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
