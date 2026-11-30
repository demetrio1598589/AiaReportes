<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/models/UsuarioModel.php';
require_once __DIR__ . '/../../app/models/RolModel.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\UsuarioModel;
use App\Models\RolModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Supervisor_Campo', 'Administrador_Oficina']);

$usuario_sesion = $_SESSION['user'] ?? null;
if (!$usuario_sesion) {
    header("Location: /login");
    exit;
}

$usuarioModel = new UsuarioModel();
$rolModel = new RolModel();

// Parámetros de búsqueda y paginación
$search = $_GET['search'] ?? '';
$page = (int) ($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

$total_usuarios = $usuarioModel->contarUsuariosPaginado($search);
$usuarios = $usuarioModel->listarUsuariosPaginadoGestion($search, $limit, $offset);
$total_pages = ceil($total_usuarios / $limit);

$roles = $rolModel->all();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Gestión de Usuarios - Sistema de Asistencia</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        /* Estilos adicionales para garantizar responsividad (igual que en proyectos) */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 1rem;
        }

        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .data-table th { background-color: #030083; font-weight: 600; color: #fff; }

        .actions {
            white-space: nowrap;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn-accion {
            background: none;
            border: none;
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            text-decoration: none;
        }
        .btn-editar {
            background: #007bff;
            color: white;
        }
        .btn-borrar {
            background: #dc3545;
            color: white;
        }
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        .badge.activo {
            background: #d4edda;
            color: #155724;
        }
        .badge.inactivo {
            background: #fff3cd;
            color: #856404;
        }
        .estado-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            margin-right: 6px;
            border-radius: 50%;
            background: #dc2626;
            vertical-align: 1px;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 30px;
            flex-wrap: wrap;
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
            background: #1e293b;
            color: white;
            border-color: #1e293b;
        }
        .page-link:hover:not(.active) {
            background: #f1f5f9;
        }
        /* Modal (igual) */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            overflow-y: auto;
        }
        .modal-content {
            background: white;
            margin: 80px auto;
            padding: 25px;
            border-radius: 12px;
            width: 90%;
            max-width: 700px;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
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
        .campo-full {
            grid-column: span 2;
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
            background: #1e293b;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        .mensaje {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            display: none;
        }
        .mensaje.success {
            background: #d4edda;
            color: #155724;
        }
        .mensaje.error {
            background: #f8d7da;
            color: #721c24;
        }
        /* Estilos para el buscador y botón (igual que proyectos) */
        .search-container {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }
        .search-input {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            flex: 1;
            min-width: 200px;
        }
        .btn-buscar, .btn-limpiar, .btn-add {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-buscar {
            background-color: #030083;
            color: white;
        }
        .btn-limpiar {
            background-color: #6c757d;
            color: white;
        }
        .btn-add {
            background-color: #28a745;
            color: white;
            text-decoration: none;
        }
        .btn-add:hover {
            background-color: #218838;
        }
        /* Ajustes responsivos (igual que proyectos) */
        @media (max-width: 768px) {
            .container {
                padding: 0 10px;
            }
            .title h2 {
                font-size: 1.5rem;
            }
            .search-container {
                flex-direction: column;
                align-items: stretch;
            }
            .btn-buscar, .btn-limpiar, .btn-add {
                justify-content: center;
                width: 100%;
            }
            .table-container > div[style*="display: flex"] {
                flex-direction: column;
                align-items: stretch !important;
            }
            .table-container h3 {
                margin-bottom: 10px;
                text-align: center;
            }
            .alert {
                font-size: 0.9rem;
                padding: 10px;
            }
            .data-table th,
            .data-table td {
                padding: 8px 6px;
                font-size: 0.85rem;
            }
            .page-link {
                padding: 6px 12px;
                font-size: 0.8rem;
            }
            .modal-content {
                margin: 40px auto;
                width: 95%;
            }
            .form-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            .campo-full {
                grid-column: span 1;
            }
        }
        @media (max-width: 480px) {
            .data-table th,
            .data-table td {
                font-size: 0.75rem;
                padding: 6px 4px;
            }
            .btn-accion {
                font-size: 0.7rem;
                padding: 4px 8px;
            }
        }
    </style>
    <script>
        window.BASE_PATH = '<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>';
    </script>
</head>
<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="title">
                <h2><i class="bi bi-people-fill"></i> Gestión de Usuarios</h2>
                <p>Administra los colaboradores del sistema.</p>
            </div>

            <!-- Contenedor igual que proyectos -->
            <div class="table-container">
                <!-- Cabecera con buscador y botón (igual que proyectos) -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                    <div class="search-container" style="flex:1;">
                        <form action="index.php" method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; width: 100%;">
                            <input type="hidden" name="uri" value="adminUsuarios/crudUsuarios">
                            <input type="text" name="search" class="search-input" 
                                   placeholder="DNI, Nombre o Apellido..." 
                                   value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn-buscar">🔍 Buscar</button>
                            <?php if (!empty($search)): ?>
                                <button type="button" class="btn-limpiar" onclick="clearSearch()">✖ Limpiar</button>
                            <?php endif; ?>
                        </form>
                    </div>
                    <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/altaUsuario" class="btn-add">
                        ➕ Agregar Nuevo
                    </a>
                </div>

                <div id="mensaje" class="mensaje"></div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Rol</th>
                                <th>Nombre Completo</th>
                                <th>DNI</th>
                                <th>Cargo</th>
                                <th>Área</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usuarios)): ?>
                                <tr>
                                    <td colspan="8" style="text-align:center; padding:40px; color:#94a3b8;">
                                        No se encontraron colaboradores.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($usuarios as $idx => $u): ?>
                                    <?php if (($u['nombre_rol'] ?? '') === 'Admin') continue; ?>
                                    <?php $numero = $offset + $idx + 1; ?>
                                    <tr>
                                        <td><?= $numero ?></td>
                                        <td><?= htmlspecialchars($u['nombre_rol'] ?? 'Sin Rol') ?></td>
                                        <td><strong><?= htmlspecialchars($u['apellidos'] . ', ' . $u['nombres']) ?></strong></td>
                                        <td><code><?= htmlspecialchars($u['dni']) ?></code></td>
                                        <td>
                                            <?php if (!empty($u['cargo_actual'])): ?>
                                                <small><strong><?= htmlspecialchars($u['cargo_actual']) ?></strong></small>
                                            <?php else: ?>
                                                <small style="color: #94a3b8; font-style: italic;">Sin cargo</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($u['area_actual'])): ?>
                                                <small><strong><?= htmlspecialchars($u['area_actual']) ?></strong></small>
                                            <?php else: ?>
                                                <small style="color: #94a3b8; font-style: italic;">Sin área</small>
                                            <?php endif; ?>
                                        </td>
                                        <?php $estadoUsuario = $u['estado'] ?? 'Inactivo'; ?>
                                        <td>
                                            <span class="badge <?= strtolower($estadoUsuario) ?>">
                                                <?php if ($estadoUsuario !== 'Activo'): ?>
                                                    <span class="estado-dot" aria-label="Estado diferente de activo"></span>
                                                <?php endif; ?>
                                                <?= htmlspecialchars($estadoUsuario, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <a class="btn-accion btn-editar"
                                                href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/altaUsuario&amp;id=<?= (int) $u['id_usuario'] ?>">✏️ Editar</a>
                                            <button class="btn-accion btn-borrar" onclick="eliminarUsuario(<?= $u['id_usuario'] ?>)">🗑️</button>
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
                            <a href="<?= (defined('BASE_PATH') ? BASE_PATH : '/') ?>index.php?uri=adminUsuarios/crudUsuarios&search=<?= urlencode($search) ?>&page=<?= $i ?>" class="page-link <?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Modal Editar Usuario (sin cambios) -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Editar Usuario</h3>
                <i class="bi bi-x-lg" style="cursor:pointer;" onclick="cerrarModal()"></i>
            </div>
            <form id="form-usuario">
                <input type="hidden" id="id_usuario" name="id_usuario">
                <input type="hidden" name="accion" value="actualizar">
                <div class="form-grid">
                    <div class="form-group"><label>Nombres:</label><input type="text" id="nombres" name="nombres" class="form-control" required></div>
                    <div class="form-group"><label>Apellidos:</label><input type="text" id="apellidos" name="apellidos" class="form-control" required></div>
                    <div class="form-group"><label>DNI:</label><input type="text" id="dni" name="dni" class="form-control" required maxlength="8"></div>
                    <div class="form-group"><label>Estado:</label><select id="estado" name="estado" class="form-control"><option value="Activo">Activo</option><option value="Inactivo">Inactivo</option></select></div>
                    <div class="campo-full"><label>Nueva Contraseña (opcional):</label><input type="password" name="password" class="form-control" placeholder="Dejar vacío para no cambiar"></div>
                </div>
                <div style="margin-top:25px; display:flex; gap:15px;">
                    <button type="submit" class="btn-submit">Guardar Cambios</button>
                    <button type="button" class="btn-clear" style="width:100%;" onclick="cerrarModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        const CONTROLLER = window.BASE_PATH + 'app/controller/UsuarioController.php';
        function mostrarMensaje(texto, tipo) {
            const msg = document.getElementById('mensaje');
            msg.textContent = texto;
            msg.className = `mensaje ${tipo}`;
            msg.style.display = 'block';
            setTimeout(() => msg.style.display = 'none', 1000);
        }
        function cerrarModal() { document.getElementById('modal').style.display = 'none'; }
        function editarUsuario(id) {
            const formData = new FormData();
            formData.append('accion', 'obtener');
            formData.append('id_usuario', id);
            fetch(CONTROLLER, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('id_usuario').value = data.id_usuario;
                    document.getElementById('nombres').value = data.nombres;
                    document.getElementById('apellidos').value = data.apellidos;
                    document.getElementById('dni').value = data.dni;
                    document.getElementById('id_rol').value = data.id_rol;
                    document.getElementById('estado').value = data.estado;
                    document.getElementById('modal').style.display = 'block';
                });
        }
        function eliminarUsuario(id) {
            if (confirm('¿Eliminar este usuario permanentemente?')) {
                const formData = new FormData();
                formData.append('accion', 'eliminar');
                formData.append('id_usuario', id);
                fetch(CONTROLLER, { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        mostrarMensaje(data.mensaje, data.success ? 'success' : 'error');
                        if (data.success) setTimeout(() => location.reload(), 1000);
                    });
            }
        }
        document.getElementById('form-usuario').addEventListener('submit', function(e) {
            e.preventDefault();
            fetch(CONTROLLER, { method: 'POST', body: new FormData(this) })
                .then(res => res.json())
                .then(data => {
                    mostrarMensaje(data.mensaje, data.success ? 'success' : 'error');
                    if (data.success) { cerrarModal(); setTimeout(() => location.reload(), 1000); }
                });
        });
        function clearSearch() { window.location.href = 'index.php?uri=adminUsuarios/crudUsuarios'; }
        window.onclick = function(event) { const modal = document.getElementById('modal'); if (event.target == modal) cerrarModal(); };
    </script>
</body>
</html>