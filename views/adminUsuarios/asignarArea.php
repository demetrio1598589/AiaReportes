<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\EmpresaModel;
use App\Models\UsuarioModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

$empresaModel = new EmpresaModel();
$usuarioModel = new UsuarioModel();

$mensaje = "";
$error = "";

// Procesar Asignación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['asignar'])) {
    $id_usuario = $_POST['id_usuario'] ?? '';
    $id_area = $_POST['id_area'] ?? '';
    $es_principal = isset($_POST['es_principal']) ? 1 : 0;

    if (!empty($id_usuario) && !empty($id_area)) {
        if ($empresaModel->asignarUsuarioAArea($id_usuario, $id_area, $es_principal)) {
            $mensaje = "Área asignada correctamente.";
        } else {
            $error = "Error al asignar el área.";
        }
    } else {
        $error = "Debe seleccionar un usuario y un área.";
    }
}

// Datos para la vista con paginación
$search = trim((string) ($_GET['search'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$total_usuarios = $usuarioModel->countBuscarUsuarios($search);
$total_pages = (int) ceil($total_usuarios / $limit);
if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $limit;
$usuarios = $usuarioModel->buscarUsuarios($search, $limit, $offset);
$desde = $total_usuarios > 0 ? $offset + 1 : 0;
$hasta = min($offset + $limit, $total_usuarios);
$areas = $empresaModel->getAllAreas();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignar Área - Gestión de Personal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .content-white-card {
            background: #fff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        .filter-container {
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            margin-bottom: 25px;
            background: #f8fafc;
        }

        .filter-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex-grow: 1;
            max-width: 500px;
        }

        .filter-group label {
            font-weight: 600;
            color: #4a5568;
            font-size: 13px;
            text-transform: uppercase;
        }

        .filter-input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .btn-search {
            background: #1e293b;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            height: 45px;
        }

        .btn-search:hover {
            background: #0f172a;
        }

        .btn-clear {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e0;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            height: 45px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .btn-clear:hover {
            background: #e2e8f0;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            margin-top: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 15px;
            background: #f8fafc;
            color: #64748b;
            font-size: 0.85rem;
            text-transform: uppercase;
            border-bottom: 2px solid #edf2f7;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
        }

        .btn-change {
            background: #eef2ff;
            color: #030083;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-change:hover {
            background: #030083;
            color: white;
        }

        .badge-principal {
            background: #dcfce7;
            color: #166534;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 700;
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
            background: #030083;
            color: white;
            border-color: #030083;
        }

        .page-link:hover:not(.active) {
            background: #f1f5f9;
        }

        /* Estilos Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            overflow-y: auto;
        }

        .modal-content {
            background: white;
            margin: 80px auto;
            padding: 25px;
            border-radius: 12px;
            width: 90%;
            max-width:
                600px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #334155;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: inherit;
        }

        .btn-submit {
            background: #030083;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: opacity 0.2s;
        }

        .btn-submit:hover {
            opacity: 0.9;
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
                <h2>Asignar Área al Personal</h2>
                <p>Gestiona la ubicación administrativa de los colaboradores en la empresa.</p>
            </div>
            <div class="content-white-card">

                <?php if ($mensaje): ?>
                    <div class="alert-success"
                        style="padding:15px; background:#dcfce7; color:#166534; border-radius:8px; margin-bottom:20px;"><i
                            class="bi bi-check-circle-fill"></i> <?= $mensaje ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert-danger"
                        style="padding:15px; background:#fee2e2; color:#991b1b; border-radius:8px; margin-bottom:20px;"><i
                            class="bi bi-exclamation-triangle-fill"></i> <?= $error ?></div>
                <?php endif; ?>

                <div class="filter-container">
                    <form action="" method="GET" class="filter-form" id="searchForm">
                        <input type="hidden" name="uri" value="adminUsuarios/asignarArea">

                        <div class="filter-group">
                            <label>👤 Buscar Colaborador</label>
                            <input type="text" name="search" id="searchInput" class="filter-input"
                                placeholder="DNI, Nombre o Apellido..." value="<?= htmlspecialchars($search) ?>">
                        </div>

                        <button type="submit" class="btn-search">🔍 Buscar</button>

                        <button type="button" id="btnClear" class="btn-clear"
                            style="display: <?= $search ? 'inline-flex' : 'none' ?>;" onclick="clearSearch()">
                            <i class="bi bi-x-lg" style="margin-right: 5px;"></i> Limpiar
                        </button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Nombre Completo</th>
                                <th style="width: 120px;">DNI</th>
                                <th>Área Actual (Principal)</th>
                                <th style="width: 150px; text-align: center;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usuarios)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #94a3b8; padding: 40px;">No se
                                        encontraron colaboradores.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($usuarios as $idx => $u): ?>
                                    <tr>
                                        <td style="color: #94a3b8; font-weight: 600;"><?= $offset + $idx + 1 ?></td>
                                        <td><a class="panel-link" href="<?= app_navigation_url('adminUsuarios/detalleUsuario', 'adminUsuarios/asignarArea') ?>&amp;id=<?= (int) $u['id_usuario'] ?>">
                                                <?= htmlspecialchars($u['apellidos'] . ", " . $u['nombres'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </td>
                                        <td><code><?= htmlspecialchars($u['dni']) ?></code></td>
                                        <td>
                                            <?php if ($u['area_actual']): ?>
                                                <span class="badge-principal"><?= htmlspecialchars($u['area_actual']) ?></span>
                                            <?php else: ?>
                                                <span style="color: #cbd5e1;">Sin asignar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <button class="btn-change"
                                                onclick="selectUser(<?= $u['id_usuario'] ?>, '<?= htmlspecialchars($u['nombres'] . ' ' . $u['apellidos']) ?>')">Cambiar
                                                Área</button>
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
                            <a href="?uri=adminUsuarios/asignarArea&page=<?= $i ?>&search=<?= urlencode($search) ?>"
                                class="page-link <?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
                <p style="margin-top:16px;color:#64748b;font-size:.85rem;">
                    Mostrando <strong><?= $desde ?></strong> a <strong><?= $hasta ?></strong> de <strong><?= $total_usuarios ?></strong> colaboradores
                </p>
            </div>
        </main>
    </div>

    <!-- Modal de Asignación -->
    <div id="assignmentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Asignar Área para <span id="selectedUserName" style="color: #030083;"></span></h3>
                <i class="bi bi-x-lg" style="cursor: pointer;" onclick="closeModal()"></i>
            </div>
            <form action="" method="POST" id="assignForm" onsubmit="return confirmAssign()">
                <input type="hidden" id="userId" name="id_usuario">
                <input type="hidden" name="asignar" value="1">

                <div class="form-grid">
                    <div class="form-group" style="grid-column: span 2;">
                        <label for="areaInput">Buscar y Seleccionar Área:</label>
                        <input list="areasList" id="areaInput" class="form-control"
                            placeholder="Escriba para filtrar áreas..." required>
                        <input type="hidden" name="id_area" id="idAreaHidden">
                        <datalist id="areasList">
                            <?php foreach ($areas as $a): ?>
                                <option data-id="<?= $a['id_area'] ?>" value="<?= htmlspecialchars($a['nombre_area']) ?>">
                                <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="form-group"
                        style="grid-column: span 2; display: flex; flex-direction: column; gap: 5px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" name="es_principal" id="es_principal" checked
                                style="width: 20px; height: 20px;">
                            <label for="es_principal" style="margin-bottom: 0;">Marcar como Área Principal</label>
                        </div>
                        <p style="margin-top: 5px; font-size: 0.75rem; color: #64748b;">
                            <i class="bi bi-info-circle"></i> Al marcar como <strong>Principal</strong>, las otras áreas
                            asignadas al colaborador dejarán de serlo.
                        </p>
                    </div>
                </div>

                <div style="margin-top: 25px; display: flex; gap: 15px;">
                    <button type="submit" class="btn-submit">Confirmar Asignación</button>
                    <button type="button" class="btn-change" style="background:#f1f5f9; color:#64748b; width: 100%;"
                        onclick="closeModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        const searchInput = document.getElementById('searchInput');
        const btnClear = document.getElementById('btnClear');

        function toggleClear() {
            if (btnClear) {
                btnClear.style.display = searchInput.value.length > 0 ? 'inline-flex' : 'none';
            }
        }

        searchInput.addEventListener('input', toggleClear);

        function clearSearch() {
            searchInput.value = '';
            document.getElementById('searchForm').submit();
        }

        function selectUser(id, name) {
            document.getElementById('userId').value = id;
            document.getElementById('selectedUserName').innerText = name;
            document.getElementById('assignmentModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('assignmentModal').style.display = 'none';
            document.getElementById('assignForm').reset();
        }

        function confirmAssign() {
            const areaVal = document.getElementById('areaInput').value;
            const option = document.querySelector(`#areasList option[value="${areaVal}"]`);

            if (!option) {
                alert('Debe seleccionar un área de la lista.');
                return false;
            }

            document.getElementById('idAreaHidden').value = option.getAttribute('data-id');
            return confirm('¿Está seguro de asignar esta área al colaborador?');
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function (event) {
            const modal = document.getElementById('assignmentModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>

</html>
