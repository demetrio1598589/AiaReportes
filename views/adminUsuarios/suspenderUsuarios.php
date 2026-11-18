<?php
// ==========================================
// 1. Cargar dependencias y verificar sesión
// ==========================================
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/UsuarioModel.php';

use App\Middleware\AuthMiddleware;
use App\Models\UsuarioModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header("Location: " . (defined('BASE_PATH') ? BASE_PATH : '/') . "login");
    exit;
}

// ==========================================
// 2. Parámetros de búsqueda y paginación
// ==========================================
$search = trim($_GET['search'] ?? '');
$page = (int) ($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

$model = new UsuarioModel();
$total_usuarios = $model->contarUsuariosPaginado($search);
$usuarios = $model->listarUsuariosPaginadoGestion($search, $limit, $offset);
$total_pages = ceil($total_usuarios / $limit);

// ==========================================
// 3. Procesar el formulario y guardar mensaje en SESIÓN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_usuario'], $_POST['estado'])) {
    $id = (int) $_POST['id_usuario'];
    $estadoActual = $_POST['estado'];
    $nuevoEstado = ($estadoActual === 'Activo') ? 'Inactivo' : 'Activo';

    if ($id == $_SESSION['user']['id_usuario']) {
        $_SESSION['message'] = "No puedes cambiar el estado de tu propia cuenta.";
        $_SESSION['message_type'] = "error";
    } else {
        $userTarget = UsuarioModel::findById($id);
        if ($userTarget && ($userTarget['nombre_rol'] ?? '') === 'Admin') {
            $_SESSION['message'] = "No se puede suspender ni tocar la cuenta del Administrador.";
            $_SESSION['message_type'] = "error";
        } else {
            if ($model->updateStatus($id, $nuevoEstado)) {
                $_SESSION['message'] = "Estado del usuario actualizado correctamente.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Error al actualizar el estado.";
                $_SESSION['message_type'] = "error";
        }
    }
}

    // Redirigir a la misma página con los parámetros actuales (URI correcta)
    $redirect = (defined('BASE_PATH') ? BASE_PATH : '/') . 'index.php?uri=adminUsuarios/suspenderUsuarios';
    if (!empty($search)) $redirect .= '&search=' . urlencode($search);
    if ($page > 1) $redirect .= '&page=' . $page;
    header("Location: " . $redirect);
    exit;
}

// ==========================================
// 4. Recuperar mensaje de sesión (si existe)
// ==========================================
$message = $_SESSION['message'] ?? null;
$message_type = $_SESSION['message_type'] ?? null;
unset($_SESSION['message'], $_SESSION['message_type']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suspender Usuarios - Sistema de Asistencia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        /* Tus estilos (igual que antes) */
        .btn-suspend { background-color: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; }
        .btn-suspend:hover { background-color: #c82333; }
        .btn-activate { background-color: #28a745; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; }
        .btn-activate:hover { background-color: #218838; }
        .badge-activo { background-color: #d4edda; color: #155724; padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; }
        .badge-inactivo { background-color: #f8d7da; color: #721c24; padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; }
        .actions form { display: inline-block; margin: 0; }
        .table-container { background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-top: 20px; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .data-table th { background-color: #030083; font-weight: 600; color: #fff; }
        .alert { padding: 12px; border-radius: 4px; margin-bottom: 20px; transition: opacity 0.5s ease; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .text-center { text-align: center; }
        .search-container { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: center; }
        .search-input { padding: 10px; border: 1px solid #ccc; border-radius: 4px; flex: 1; min-width: 200px; }
        .btn-action { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; background-color: #030083; color: white; }
        .btn-clear { background-color: #6c757d; }
        .pagination { display: flex; justify-content: center; gap: 5px; margin-top: 20px; flex-wrap: wrap; }
        .page-link { padding: 8px 14px; border-radius: 6px; background: white; border: 1px solid #ddd; text-decoration: none; color: #333; }
        .page-link.active { background: #1e293b; color: white; border-color: #1e293b; }
        @media (max-width: 768px) {
            .data-table th, .data-table td { padding: 8px; font-size: 0.8rem; }
            .btn-suspend, .btn-activate { padding: 4px 8px; font-size: 0.7rem; }
            .search-container { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="title">
                <h2>Gestión de Suspensión de Usuarios</h2>
                <p>Active o suspenda cuentas de usuario. Los usuarios suspendidos no podrán iniciar sesión.</p>
            </div>

            <?php if ($message): ?>
                <div id="mensaje-flotante" class="alert alert-<?= $message_type ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Buscador -->
            <div class="search-container">
                <form action="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>index.php" method="GET" style="display: flex; gap: 10px; flex: 1; flex-wrap: wrap;">
                    <input type="hidden" name="uri" value="adminUsuarios/suspenderUsuarios">
                    <input type="text" name="search" class="search-input" 
                           placeholder="Buscar por nombre o apellido..." 
                           value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn-action">🔍 Buscar</button>
                    <?php if (!empty($search)): ?>
                        <a href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>index.php?uri=adminUsuarios/suspenderUsuarios" class="btn-action btn-clear">✖ Limpiar</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-container">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Estado Actual</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usuarios)): ?>
                                <tr><td colspan="6" class="text-center">No hay usuarios registrados.<?= !empty($search) ? ' No se encontraron resultados para "' . htmlspecialchars($search) . '".' : '' ?></td></tr>
                            <?php else: ?>
                                <?php $contador = $offset + 1; foreach ($usuarios as $user): if (($user['nombre_rol'] ?? '') === 'Admin') continue; ?>
                                    <tr>
                                    <td><?= $contador++ ?></td>
                                    <td><?= htmlspecialchars(($user['nombres'] ?? '') . ' ' . ($user['apellidos'] ?? '')) ?></td>
                                        <td><?= htmlspecialchars($user['correo'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($user['nombre_rol'] ?? 'Sin rol') ?></td>
                                    <td><span class="badge <?= ($user['estado'] ?? 'Inactivo') === 'Activo' ? 'badge-activo' : 'badge-inactivo' ?>"><?= $user['estado'] ?? 'Inactivo' ?></span></td>
                                        <td class="actions">
                                        <form method="POST" action="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>index.php?uri=adminUsuarios/suspenderUsuarios">
                                                <input type="hidden" name="id_usuario" value="<?= $user['id_usuario'] ?>">
                                                <input type="hidden" name="estado" value="<?= $user['estado'] ?? 'Inactivo' ?>">
                                            <!-- Campos ocultos para mantener búsqueda y página -->
                                            <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                            <input type="hidden" name="page" value="<?= $page ?>">
                                            <button type="submit" class="<?= ($user['estado'] ?? 'Inactivo') === 'Activo' ? 'btn-suspend' : 'btn-activate' ?>">
                                                <?php if (($user['estado'] ?? 'Inactivo') === 'Activo'): ?><i class="fas fa-ban"></i> Suspender<?php else: ?><i class="fas fa-check-circle"></i> Activar<?php endif; ?>
                                                </button>
                                            </form>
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
                        <a href="<?= (defined('BASE_PATH') ? BASE_PATH : '/') ?>index.php?uri=adminUsuarios/suspenderUsuarios&search=<?= urlencode($search) ?>&page=<?= $i ?>" class="page-link <?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        // Ocultar el mensaje después de 1 segundo
        document.addEventListener('DOMContentLoaded', function() {
            const mensaje = document.getElementById('mensaje-flotante');
            if (mensaje) {
                setTimeout(function() {
                    mensaje.style.opacity = '0';
                    setTimeout(function() { mensaje.remove(); }, 500);
                }, 1000);
            }
        });
    </script>
</body>
</html>