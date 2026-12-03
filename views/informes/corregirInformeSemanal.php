<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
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
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130b">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <h2>Correcciones de Informes Semanales</h2>
            <p style="margin-bottom:20px; color:#555;">Aquí aparecen los informes semanales que un revisor observó o
                devolvió para corrección, y las semanas con informes diarios que aún no tienen semanal.</p>

            <?php
            $porCorregir = array_values(array_filter($semanales, static function ($s) {
                return ($s['categoria'] ?? '') === 'correccion';
            }));
            $faltantes = array_values(array_filter($semanales, static function ($s) {
                return ($s['categoria'] ?? '') !== 'correccion';
            }));
            ?>

            <?php if (empty($semanales)): ?>
                <div style="background:#d1fae5; color:#065f46; padding:15px; border-radius:6px; margin-top:20px;">
                    <strong>¡Excelente!</strong> No tiene informes semanales observados, devueltos ni semanas pendientes.
                </div>
            <?php endif; ?>

            <?php if (!empty($porCorregir)): ?>
                <div
                    style="background:white; padding:20px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.1); margin-bottom:20px;">
                    <h3 style="margin-top:0; color:#b91c1c;">📝 Revisados que necesitan corrección
                        <span
                            style="display:inline-block; padding:2px 8px; border-radius:999px; background:#fee2e2; color:#b91c1c; font-size:12px;">
                            <?= count($porCorregir) ?>
                        </span>
                    </h3>
                    <table style="width:100%; border-collapse:collapse;">
                        <thead>
                            <tr style="border-bottom:2px solid #eee; background:#f9fafb;">
                                <th style="padding:12px; text-align:left;">Semana</th>
                                <th style="padding:12px; text-align:left;">Motivo</th>
                                <th style="padding:12px; text-align:left;">Estado</th>
                                <th style="padding:12px; text-align:left;">Última revisión</th>
                                <th style="padding:12px; text-align:left;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($porCorregir as $s):
                                $inicio = date('Y-m-d', strtotime('monday this week', strtotime($s['fecha_target'])));
                                $fin = date('Y-m-d', strtotime('+6 days', strtotime($inicio)));
                                ?>
                                <tr style="border-bottom:1px solid #eee;">
                                    <td style="padding:12px;">
                                        <strong>SEM <?= (int) date('W', strtotime($inicio)) ?></strong>
                                        <div style="font-size:12px; color:#6b7280;">
                                            <?= date('d/m', strtotime($inicio)) ?> - <?= date('d/m/Y', strtotime($fin)) ?>
                                        </div>
                                    </td>
                                    <td style="padding:12px; color:#b91c1c;">
                                        <strong><?= htmlspecialchars($s['motivo']) ?></strong>
                                        <?php if (!empty($s['observaciones_abiertas'])): ?>
                                            <div style="font-size:12px; color:#6b7280; margin-top:2px;">
                                                <?= (int) $s['observaciones_abiertas'] ?>
                                                observación<?= (int) $s['observaciones_abiertas'] === 1 ? '' : 'es' ?>
                                                abierta<?= (int) $s['observaciones_abiertas'] === 1 ? '' : 's' ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($s['ultima_observacion'])): ?>
                                            <div
                                                style="font-size:12px; color:#6b7280; margin-top:4px; font-style:italic; max-width:420px;">
                                                “<?= htmlspecialchars(mb_strimwidth((string) $s['ultima_observacion'], 0, 160, '…')) ?>”
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:12px;"><?= htmlspecialchars($s['estado']) ?></td>
                                    <td style="padding:12px; color:#6b7280; font-size:13px;">
                                        <?= !empty($s['fecha_revision'])
                                            ? FechaHelper::fechaHoraConDia($s['fecha_revision'])
                                            : '—' ?>
                                    </td>
                                    <td style="padding:12px;">
                                        <a href="?uri=informes/informeSemanal&fecha=<?= urlencode($s['fecha_target']) ?>"
                                            style="background:#10b981; color:white; padding:6px 12px; border-radius:4px; text-decoration:none; display:inline-block;">
                                            Corregir
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (!empty($faltantes)): ?>
                <div style="background:white; padding:20px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.1);">
                    <h3 style="margin-top:0; color:#92400e;">📅 Semanas pendientes de informe
                        <span
                            style="display:inline-block; padding:2px 8px; border-radius:999px; background:#fef3c7; color:#92400e; font-size:12px;">
                            <?= count($faltantes) ?>
                        </span>
                    </h3>
                    <table style="width:100%; border-collapse:collapse;">
                        <thead>
                            <tr style="border-bottom:2px solid #eee; background:#f9fafb;">
                                <th style="padding:12px; text-align:left;">Semana</th>
                                <th style="padding:12px; text-align:left;">Motivo</th>
                                <th style="padding:12px; text-align:left;">Estado</th>
                                <th style="padding:12px; text-align:left;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($faltantes as $s):
                                $inicio = date('Y-m-d', strtotime('monday this week', strtotime($s['fecha_target'])));
                                $fin = date('Y-m-d', strtotime('+6 days', strtotime($inicio)));
                                ?>
                                <tr style="border-bottom:1px solid #eee;">
                                    <td style="padding:12px;">
                                        <strong>SEM <?= (int) date('W', strtotime($inicio)) ?></strong>
                                        <div style="font-size:12px; color:#6b7280;">
                                            <?= date('d/m', strtotime($inicio)) ?> - <?= date('d/m/Y', strtotime($fin)) ?>
                                        </div>
                                    </td>
                                    <td style="padding:12px; color:#92400e;">
                                        <strong><?= htmlspecialchars($s['motivo']) ?></strong>
                                    </td>
                                    <td style="padding:12px;"><?= htmlspecialchars($s['estado']) ?></td>
                                    <td style="padding:12px;">
                                        <a href="?uri=informes/informeSemanal&fecha=<?= urlencode($inicio) ?>"
                                            style="background:#10b981; color:white; padding:6px 12px; border-radius:4px; text-decoration:none; display:inline-block;">
                                            Crear informe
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
