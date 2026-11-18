<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Controller\NotificacionController;
use App\Middleware\AuthMiddleware;
use App\Models\NotificacionModel;

AuthMiddleware::check();

$idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
$rol = (string) ($_SESSION['user_role'] ?? '');

$modelo = new NotificacionModel();
$totalRecibidas = $modelo->contarPorUsuario($idUsuario);
$noLeidas = $modelo->contarNoLeidas($idUsuario);
$ultimos7 = $modelo->contarPorUsuario($idUsuario, 7);
$ultimas = $modelo->listarPorUsuario($idUsuario, 5, 0, 7);

$puedeEnviar = NotificacionController::puedeEnviar($rol);
$puedeHistorial = NotificacionController::puedeVerHistorial($rol);

$mensajeExito = $_SESSION['notif_success'] ?? null;
$mensajeError = $_SESSION['notif_error'] ?? null;
unset($_SESSION['notif_success'], $_SESSION['notif_error']);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones - AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css?v=20261117b">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/footer.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Notificaciones</h2>
                <p>Avisos de informes, revisiones y mensajes internos.</p>
            </div>

            <?php if ($mensajeExito): ?>
                <div class="notif-alert notif-alert-success"><?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($mensajeError): ?>
                <div class="notif-alert notif-alert-error"><?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php
            $tarjetasNotif = [
                [
                    'titulo' => 'Últimas notificaciones',
                    'descripcion' => 'Actividad de los últimos 7 días.',
                    'detalle' => (int) $ultimos7 . ' aviso(s)',
                    'url' => 'notificaciones/ultimasNotificaciones',
                ],
                [
                    'titulo' => 'Mis notificaciones',
                    'descripcion' => 'Todo lo que has recibido.',
                    'detalle' => (int) $totalRecibidas . ' en total'
                        . ($noLeidas > 0 ? ' · ' . (int) $noLeidas . ' sin leer' : ''),
                    'url' => 'notificaciones/misNotificaciones',
                ],
            ];

            if ($puedeEnviar) {
                $tarjetasNotif[] = [
                    'titulo' => 'Enviar notificación',
                    'descripcion' => 'Dirige un mensaje a revisores, gerentes o administradores.',
                    'detalle' => 'Mensaje manual',
                    'url' => 'notificaciones/enviarNotificacion',
                ];
            }

            if ($puedeHistorial) {
                $tarjetasNotif[] = [
                    'titulo' => 'Historial de notificaciones',
                    'descripcion' => 'Consulta todo lo generado en el sistema.',
                    'detalle' => 'Admin y Gerencia',
                    'url' => 'notificaciones/historialNotificaciones',
                ];
            }
            ?>

            <section class="card-grid">
                <?php foreach ($tarjetasNotif as $tarjeta): ?>
                    <a href="<?= BASE_PATH ?>index.php?uri=<?= htmlspecialchars($tarjeta['url'], ENT_QUOTES, 'UTF-8') ?>"
                        style="text-decoration:none;color:inherit;">
                        <article class="card notif-card">
                            <div class="notif-card-banner">
                                <img src="<?= BASE_PATH ?>public/img/dashboardCard/notificacion.jpg" class="card-img"
                                    alt="" aria-hidden="true" loading="lazy">
                                <span class="notif-card-banner-title">
                                    <?= htmlspecialchars($tarjeta['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <div class="card-info">
                                <h3><?= htmlspecialchars($tarjeta['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p><?= htmlspecialchars($tarjeta['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                                <span class="notif-card-count"><?= htmlspecialchars($tarjeta['detalle'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </article>
                    </a>
                <?php endforeach; ?>
            </section>

            <section class="notif-recent">
                <div class="notif-section-head">
                    <h3>Actividad reciente</h3>
                    <a href="<?= BASE_PATH ?>index.php?uri=notificaciones/ultimasNotificaciones">Ver todas</a>
                </div>
                <?php
                $notificaciones = $ultimas;
                $notifMensajeVacio = 'No hay notificaciones en los últimos 7 días.';
                require __DIR__ . '/_listaNotificaciones.php';
                ?>
            </section>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
