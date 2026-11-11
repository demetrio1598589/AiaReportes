<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../App/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);
$usuario_id = $_SESSION['user']['id_usuario'];
$controller = new InformeController();
$semanales = $controller->obtenerSemanalesPorCorregir($usuario_id);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Corregir Informes Semanales</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/menu.js"></script>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <h2>Correcciones Pendientes de Informes Semanales</h2>
            <p style="margin-bottom:20px; color:#555;">Listado de informes semanales observados (En Corrección) o
                semanas pendientes de presentación.</p>

            <?php if (empty($semanales)): ?>
                <div style="background:#d1fae5; color:#065f46; padding:15px; border-radius:6px; margin-top:20px;">
                    <strong>¡Excelente!</strong> No tiene informes semanales faltantes ni rechazados (En Corrección).
                </div>
            <?php else: ?>
                <div style="background:white; padding:20px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.1);">
                    <table style="width:100%; border-collapse:collapse;">
                        <thead>
                            <tr style="border-bottom:2px solid #eee; background:#f9fafb;">
                                <th style="padding:12px; text-align:left;">Semana Terminada El</th>
                                <th style="padding:12px; text-align:left;">Motivo</th>
                                <th style="padding:12px; text-align:left;">Estado</th>
                                <th style="padding:12px; text-align:left;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($semanales as $s): ?>
                                <tr style="border-bottom:1px solid #eee;">
                                    <td style="padding:12px;"><?= FechaHelper::conDiaSemana($s['fecha_target']) ?></td>
                                    <td style="padding:12px; color:#ef4444;">
                                        <strong><?= htmlspecialchars($s['motivo']) ?></strong>
                                    </td>
                                    <td style="padding:12px;"><?= htmlspecialchars($s['estado']) ?></td>
                                    <td style="padding:12px;">
                                        <a href="?uri=informes/informeSemanal&fecha=<?= urlencode($s['fecha_target']) ?>"
                                            style="background:#10b981; color:white; padding:6px 12px; border-radius:4px; text-decoration:none; display:inline-block;">
                                            <?= $s['estado'] === 'Falta Crear' ? 'Crear Informe' : 'Corregir' ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
