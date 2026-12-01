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
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css">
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
                        <p class="panel-eyebrow">Centro de notificaciones</p>
                        <h1 class="panel-title">Notificaciones</h1>
                        <p class="panel-subtitle">Avisos de informes, revisiones y mensajes internos.</p>
                    </div>
                </header>

                <?php if ($mensajeExito): ?>
                    <div class="notif-alert notif-alert-success"><?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($mensajeError): ?>
                    <div class="notif-alert notif-alert-error"><?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if (!$puedeEnviar): ?>
                    <div class="notif-alert">
                        No puedes enviar notificaciones manuales. El sistema enviará automáticamente los avisos de revisión que correspondan.
                    </div>
                <?php endif; ?>

                <?php
                $tarjetasNotif = [
                    [
                        'titulo' => 'Últimas notificaciones',
                        'descripcion' => 'Actividad de los últimos 7 días.',
                        'detalle' => (int) $ultimos7 . ' aviso(s)',
                        'icono' => 'bi bi-bell-fill',
                        'tono' => 'tone-blue',
                        'url' => 'notificaciones/ultimasNotificaciones',
                    ],
                    [
                        'titulo' => 'Mis notificaciones',
                        'descripcion' => 'Todo lo que has recibido.',
                        'detalle' => (int) $totalRecibidas . ' en total'
                            . ($noLeidas > 0 ? ' · ' . (int) $noLeidas . ' sin leer' : ''),
                        'icono' => 'bi bi-inbox-fill',
                        'tono' => 'tone-orange',
                        'url' => 'notificaciones/misNotificaciones',
                    ],
                ];

                if ($puedeEnviar) {
                    $tarjetasNotif[] = [
                        'titulo' => 'Enviar notificación',
                        'descripcion' => 'Dirige un mensaje a revisores, gerentes o administradores.',
                        'detalle' => 'Mensaje manual',
                        'icono' => 'bi bi-send-fill',
                        'tono' => 'tone-violet',
                        'url' => 'notificaciones/enviarNotificacion',
                    ];
                }

                if ($puedeHistorial) {
                    $tarjetasNotif[] = [
                        'titulo' => 'Historial de notificaciones',
                        'descripcion' => 'Consulta todo lo generado en el sistema.',
                        'detalle' => 'Admin y Gerencia',
                        'icono' => 'bi bi-archive-fill',
                        'tono' => 'tone-cyan',
                        'url' => 'notificaciones/historialNotificaciones',
                    ];
                }
                ?>

                <section class="panel-section" aria-label="Opciones de notificaciones">
                    <div class="module-grid">
                        <?php foreach ($tarjetasNotif as $tarjeta): ?>
                            <a class="module-card"
                                href="<?= BASE_PATH ?>index.php?uri=<?= htmlspecialchars($tarjeta['url'], ENT_QUOTES, 'UTF-8') ?>">
                                <span class="module-icon <?= htmlspecialchars($tarjeta['tono'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="<?= htmlspecialchars($tarjeta['icono'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                                </span>
                                <h2 class="module-title"><?= htmlspecialchars($tarjeta['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <p class="module-desc"><?= htmlspecialchars($tarjeta['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                                <span class="module-meta"><?= htmlspecialchars($tarjeta['detalle'], ENT_QUOTES, 'UTF-8') ?></span>
                                <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="notif-recent">
                    <div class="notif-section-head">
                        <h2>Actividad reciente</h2>
                        <a href="<?= BASE_PATH ?>index.php?uri=notificaciones/ultimasNotificaciones">Ver todas</a>
                    </div>
                    <?php
                    $notificaciones = $ultimas;
                    $notifMensajeVacio = 'No hay notificaciones en los últimos 7 días.';
                    require __DIR__ . '/_listaNotificaciones.php';
                    ?>
                </section>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
