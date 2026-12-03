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

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: ' . app_navigation_url($returnRoute));
    exit();
}

$area = $empresaModel->getAreaById($id);
if (!$area) {
    die("Área no encontrada.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre_area'] ?? '';
    $descripcion = $_POST['descripcion_area'] ?? '';

    if (!empty($nombre)) {
        if ($empresaModel->updateArea($id, $nombre, $descripcion)) {
            header('Location: ' . app_navigation_url($returnRoute) . '&msg=editado');
            exit();
        } else {
            $error = "Error al actualizar el área.";
        }
    } else {
        $error = "El nombre del área es obligatorio.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Área - Sistema de Asistencia</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Editar Área</h2>
                <p>Modifica los detalles del área seleccionada.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-danger"
                    style="padding:15px; background:#fee2e2; color:#991b1b; border-radius:8px; margin-bottom:20px;">
                    <?= $error ?></div>
            <?php endif; ?>

            <div style="background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                <form action="" method="POST">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px;">Nombre del Área:</label>
                        <input type="text" name="nombre_area" value="<?= htmlspecialchars($area['nombre_area']) ?>"
                            style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;" required>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px;">Descripción:</label>
                        <textarea name="descripcion_area" rows="4"
                            style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;"><?= htmlspecialchars($area['descripcion_area_empresa']) ?></textarea>
                    </div>

                    <div style="display: flex; gap: 10px; margin-top: 30px;">
                        <button type="submit"
                            style="background: var(--primary); color: white; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 600; cursor: pointer;">Actualizar
                            Área</button>
                        <a href="<?= app_navigation_return_url('adminEmpresa', 'adminEmpresa/gestionEmpresa') ?>"
                            style="background: #64748b; color: white; text-decoration: none; padding: 12px 25px; border-radius: 8px; font-weight: 600;">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
