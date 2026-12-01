<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\NotificacionModel;

AuthMiddleware::check();

$idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$modelo = new NotificacionModel();
$total = $modelo->contarPorUsuario($idUsuario);
$noLeidas = $modelo->contarNoLeidas($idUsuario);
$totalPaginas = max(1, (int) ceil($total / $limit));
if ($page > $totalPaginas) {
    $page = $totalPaginas;
    $offset = ($page - 1) * $limit;
}
$notificaciones = $modelo->listarPorUsuario($idUsuario, $limit, $offset, null);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis notificaciones - AIA Ingenieros</title>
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
                        <p class="panel-eyebrow">Notificaciones</p>
                        <h1 class="panel-title">Mis notificaciones</h1>
                        <p class="panel-subtitle">Historial completo de las notificaciones que has recibido.</p>
                    </div>
                </header>

            <div class="notif-toolbar">
                <a class="notif-back" href="<?= BASE_PATH ?>index.php?uri=notificaciones/gestionNotificaciones">← Volver</a>
                <span class="notif-toolbar-count">
                    <?= (int) $total ?> en total
                    <?php if ($noLeidas > 0): ?>
                        · <?= (int) $noLeidas ?> sin leer
                    <?php endif; ?>
                </span>
            </div>

            <?php
            $notifMensajeVacio = 'Todavía no has recibido notificaciones.';
            require __DIR__ . '/_listaNotificaciones.php';
            ?>

            <?php if ($totalPaginas > 1): ?>
                <nav class="notif-pagination" aria-label="Paginación de notificaciones">
                    <?php if ($page > 1): ?>
                        <a href="?uri=notificaciones/misNotificaciones&amp;page=<?= $page - 1 ?>">← Anterior</a>
                    <?php else: ?>
                        <span class="disabled">← Anterior</span>
                    <?php endif; ?>

                    <span>Página <?= (int) $page ?> de <?= (int) $totalPaginas ?></span>

                    <?php if ($page < $totalPaginas): ?>
                        <a href="?uri=notificaciones/misNotificaciones&amp;page=<?= $page + 1 ?>">Siguiente →</a>
                    <?php else: ?>
                        <span class="disabled">Siguiente →</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
