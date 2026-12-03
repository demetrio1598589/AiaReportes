<?php
// ==========================================
// 1. Cargar dependencias y verificar sesión
// ==========================================
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/UsuarioModel.php';
require_once __DIR__ . '/../layout/pager.php';

use App\Middleware\AuthMiddleware;
use App\Models\UsuarioModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

$usuario = $_SESSION['user'] ?? null;
$returnRoute = app_navigation_return_route('adminUsuarios', 'adminUsuarios/gestionUsuarios');
if (!$usuario) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/') . 'index.php?uri=login');
    exit;
}

// ==========================================
// 2. Parámetros de búsqueda y paginación
// ==========================================
$search = trim($_POST['search'] ?? $_GET['search'] ?? '');
$page = max(1, (int) ($_POST['page'] ?? $_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$model = new UsuarioModel();
$total_usuarios = $model->contarUsuariosPaginado($search);
$total_pages = (int) ceil($total_usuarios / $limit);
if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $limit;
$usuarios = $model->listarUsuariosPaginadoGestion($search, $limit, $offset);

$desde = $total_usuarios > 0 ? $offset + 1 : 0;
$hasta = min($offset + $limit, $total_usuarios);

// ==========================================
// 3. Procesar el formulario y guardar mensaje en SESIÓN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_usuario'], $_POST['estado'])) {
    $id = (int) $_POST['id_usuario'];
    $estadoActual = $_POST['estado'];
    $nuevoEstado = ($estadoActual === 'Activo') ? 'Suspendido' : 'Activo';

    if ($id == $_SESSION['user']['id_usuario']) {
        $_SESSION['message'] = 'No puedes cambiar el estado de tu propia cuenta.';
        $_SESSION['message_type'] = 'error';
    } else {
        $userTarget = UsuarioModel::findById($id);
        if ($userTarget && ($userTarget['nombre_rol'] ?? '') === 'Admin') {
            $_SESSION['message'] = 'No se puede suspender ni tocar la cuenta del Administrador.';
            $_SESSION['message_type'] = 'error';
        } else {
            if ($model->updateStatus($id, $nuevoEstado)) {
                $_SESSION['message'] = 'Estado del usuario actualizado correctamente.';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Error al actualizar el estado.';
                $_SESSION['message_type'] = 'error';
            }
        }
    }

    $redirect = app_navigation_url('adminUsuarios/suspenderUsuarios', $returnRoute);
    if (!empty($search)) {
        $redirect .= '&search=' . urlencode($search);
    }
    if ($page > 1) {
        $redirect .= '&page=' . $page;
    }
    header('Location: ' . $redirect);
    exit;
}

// ==========================================
// 4. Recuperar mensaje de sesión (si existe)
// ==========================================
$message = $_SESSION['message'] ?? null;
$message_type = $_SESSION['message_type'] ?? null;
unset($_SESSION['message'], $_SESSION['message_type']);

$urlForPage = static function (int $i) use ($search, $returnRoute): string {
    return app_navigation_url('adminUsuarios/suspenderUsuarios', $returnRoute) . '&search=' . urlencode($search) . '&page=' . $i;
};

$iniciales = static function (string $nombres, string $apellidos): string {
    return mb_strtoupper(mb_substr(trim($nombres), 0, 1) . mb_substr(trim($apellidos), 0, 1));
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suspensiones - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/footer.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="panel-page">
                <header class="panel-head">
                    <div>
                        <p class="panel-eyebrow">Gestión de personas</p>
                        <h1 class="panel-title">Suspensiones</h1>
                        <p class="panel-subtitle">
                            Suspende o reactiva cuentas de usuario. Las cuentas suspendidas no podrán iniciar sesión.
                        </p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_return_url('adminUsuarios', 'adminUsuarios/gestionUsuarios') ?>">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al listado
                        </a>
                    </div>
                </header>

                <?php if ($message): ?>
                    <div class="panel-alert <?= $message_type === 'success' ? 'panel-alert--success' : 'panel-alert--error' ?>" id="mensaje-flotante" role="status">
                        <i class="bi <?= $message_type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <section class="panel-card" aria-label="Listado de usuarios">
                    <div class="panel-toolbar">
                        <form class="panel-search" action="<?= BASE_PATH ?>index.php" method="GET" role="search">
                            <input type="hidden" name="uri" value="adminUsuarios/suspenderUsuarios">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-search panel-muted" aria-hidden="true"></i>
                            <input class="panel-input" type="search" name="search"
                                placeholder="Buscar por nombre, apellido o DNI…"
                                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="panel-btn panel-btn--primary">Buscar</button>
                            <?php if (!empty($search)): ?>
                                <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/suspenderUsuarios', $returnRoute) ?>">Limpiar</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="panel-table-wrap">
                        <table class="panel-table">
                            <thead>
                                <tr>
                                    <th>Colaborador</th>
                                    <th>Correo</th>
                                    <th>Rol</th>
                                    <th>Estado actual</th>
                                    <th style="text-align:right;">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($usuarios)): ?>
                                    <tr>
                                        <td colspan="5">
                                            <div class="panel-empty">
                                                <i class="bi bi-person-x" aria-hidden="true"></i>
                                                <strong>Sin resultados</strong>
                                                <span>No hay usuarios que coincidan con la búsqueda.</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($usuarios as $user): ?>
                                        <?php if (($user['nombre_rol'] ?? '') === 'Admin') { continue; } ?>
                                        <?php
                                        $estado = (string) ($user['estado'] ?? 'Inactivo');
                                        $activo = $estado === 'Activo';
                                        $suspendido = in_array($estado, ['Suspendido', 'Inactivo'], true);
                                        $chip = $activo ? 'chip--green' : ($suspendido ? 'chip--red' : 'chip--gray');
                                        $nombreCompleto = trim(($user['nombres'] ?? '') . ' ' . ($user['apellidos'] ?? ''));
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar"><?= htmlspecialchars($iniciales((string) ($user['nombres'] ?? ''), (string) ($user['apellidos'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                                                    <div class="user-meta">
                                                        <strong><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <span>DNI <?= htmlspecialchars((string) ($user['dni'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="is-muted"><?= htmlspecialchars((string) ($user['correo'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="chip chip--blue"><?= htmlspecialchars((string) ($user['nombre_rol'] ?? 'Sin rol'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td><span class="chip <?= $chip ?> chip--dot"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td>
                                                <div class="panel-actions-cell">
                                                    <form method="POST" action="<?= BASE_PATH ?>index.php?uri=adminUsuarios/suspenderUsuarios" style="margin:0;">
                                                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="id_usuario" value="<?= (int) $user['id_usuario'] ?>">
                                                        <input type="hidden" name="estado" value="<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="page" value="<?= (int) $page ?>">
                                                        <?php if ($activo || $suspendido): ?>
                                                            <button type="submit" class="panel-btn panel-btn--sm <?= $activo ? 'panel-btn--danger' : 'panel-btn--primary' ?>">
                                                                <i class="bi <?= $activo ? 'bi-pause-circle' : 'bi-check-circle' ?>" aria-hidden="true"></i>
                                                                <?= $activo ? 'Suspender' : 'Reactivar' ?>
                                                            </button>
                                                        <?php else: ?>
                                                            <span class="panel-muted">No disponible</span>
                                                        <?php endif; ?>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="panel-footer">
                        <?= panelCount($desde, $hasta, $total_usuarios, 'colaboradores') ?>
                        <?= panelPager($page, $total_pages, $urlForPage) ?>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mensaje = document.getElementById('mensaje-flotante');
            if (mensaje) {
                setTimeout(function () {
                    mensaje.style.transition = 'opacity 400ms ease';
                    mensaje.style.opacity = '0';
                    setTimeout(function () { mensaje.remove(); }, 450);
                }, 2600);
            }
        });
    </script>
</body>

</html>
