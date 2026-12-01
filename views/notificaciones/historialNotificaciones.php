<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Controller\NotificacionController;
use App\Middleware\AuthMiddleware;
use App\Models\NotificacionModel;

AuthMiddleware::check();

$rol = (string) ($_SESSION['user_role'] ?? '');
if (!NotificacionController::puedeVerHistorial($rol)) {
    header('HTTP/1.0 403 Forbidden');
    exit('Acceso denegado: el historial está reservado a Admin y Gerencia.');
}

$modelo = new NotificacionModel();
$db = $modelo->getConnection();
$proyectos = $db->query("SELECT id_proyecto, nombre_proyecto FROM proyectos ORDER BY nombre_proyecto ASC")
    ->fetchAll(PDO::FETCH_ASSOC);

$filtros = [
    'tipo' => trim((string) ($_GET['tipo'] ?? '')),
    'buscar' => trim((string) ($_GET['buscar'] ?? '')),
    'desde' => trim((string) ($_GET['desde'] ?? '')),
    'hasta' => trim((string) ($_GET['hasta'] ?? '')),
    'id_proyecto' => (int) ($_GET['id_proyecto'] ?? 0),
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 30;
$offset = ($page - 1) * $limit;

$total = $modelo->contarHistorial($filtros);
$totalPaginas = max(1, (int) ceil($total / $limit));
if ($page > $totalPaginas) {
    $page = $totalPaginas;
    $offset = ($page - 1) * $limit;
}
$notificaciones = $modelo->listarHistorial($filtros, $limit, $offset);

$tipos = [
    'informe_enviado' => 'Informe enviado',
    'informe_revision' => 'Revisión',
    'informe_observacion' => 'Observación',
    'informe_aprobado' => 'Aprobación',
    'informe_subsanado' => 'Subsanación',
    'mensaje' => 'Mensaje',
    'sistema' => 'Sistema',
];

$queryParams = array_filter([
    'uri' => 'notificaciones/historialNotificaciones',
    'tipo' => $filtros['tipo'],
    'buscar' => $filtros['buscar'],
    'desde' => $filtros['desde'],
    'hasta' => $filtros['hasta'],
    'id_proyecto' => $filtros['id_proyecto'] > 0 ? $filtros['id_proyecto'] : '',
], static fn($valor) => $valor !== '' && $valor !== null);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de notificaciones - AIA Ingenieros</title>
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
                        <h1 class="panel-title">Historial de notificaciones</h1>
                        <p class="panel-subtitle">Registro global de avisos generados y enviados en el sistema.</p>
                    </div>
                </header>

            <div class="notif-toolbar">
                <a class="notif-back" href="<?= BASE_PATH ?>index.php?uri=notificaciones/gestionNotificaciones">← Volver</a>
                <span class="notif-toolbar-count"><?= (int) $total ?> registro(s)</span>
            </div>

            <form class="notif-filters" method="get" action="<?= BASE_PATH ?>index.php">
                <input type="hidden" name="uri" value="notificaciones/historialNotificaciones">

                <label>
                    Buscar
                    <input type="search" name="buscar" value="<?= htmlspecialchars($filtros['buscar'], ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Mensaje o usuario">
                </label>

                <label>
                    Tipo
                    <select name="tipo">
                        <option value="">Todos</option>
                        <?php foreach ($tipos as $valor => $etiqueta): ?>
                            <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $filtros['tipo'] === $valor ? 'selected' : '' ?>>
                                <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    Proyecto
                    <select name="id_proyecto">
                        <option value="">Todos</option>
                        <?php foreach ($proyectos as $proyecto): ?>
                            <option value="<?= (int) $proyecto['id_proyecto'] ?>"
                                <?= $filtros['id_proyecto'] === (int) $proyecto['id_proyecto'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    Desde
                    <input type="date" name="desde" value="<?= htmlspecialchars($filtros['desde'], ENT_QUOTES, 'UTF-8') ?>">
                </label>

                <label>
                    Hasta
                    <input type="date" name="hasta" value="<?= htmlspecialchars($filtros['hasta'], ENT_QUOTES, 'UTF-8') ?>">
                </label>

                <div class="notif-filter-actions">
                    <button type="submit" class="notif-btn-primary">Filtrar</button>
                    <a class="notif-btn-secondary"
                        href="<?= BASE_PATH ?>index.php?uri=notificaciones/historialNotificaciones">Limpiar</a>
                </div>
            </form>

            <?php if (empty($notificaciones)): ?>
                <div class="notif-page-empty">
                    <span aria-hidden="true">🗂️</span>
                    <p>No hay notificaciones que coincidan con los filtros.</p>
                </div>
            <?php else: ?>
                <div class="notif-table-wrap">
                    <table class="notif-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Destinatario</th>
                                <th>Origen</th>
                                <th>Tipo</th>
                                <th>Mensaje</th>
                                <th>Informe / proyecto</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($notificaciones as $notificacion): ?>
                                <?php
                                $fecha = (string) ($notificacion['fecha_creacion'] ?? '');
                                $marca = $fecha !== '' ? strtotime($fecha) : false;
                                $tipo = (string) ($notificacion['tipo'] ?? 'sistema');
                                $destinatario = trim((string) ($notificacion['destinatario_nombre'] ?? ''));
                                $origen = trim((string) ($notificacion['origen_nombre'] ?? ''));
                                ?>
                                <tr>
                                    <td class="nowrap"><?= $marca ? date('d/m/Y H:i', $marca) : '' ?></td>
                                    <td>
                                        <?= htmlspecialchars($destinatario !== '' ? $destinatario : '—', ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($notificacion['destinatario_rol'])): ?>
                                            <small class="notif-cell-small"><?= htmlspecialchars((string) $notificacion['destinatario_rol'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($origen !== '' ? $origen : 'Sistema', ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($notificacion['origen_rol'])): ?>
                                            <small class="notif-cell-small"><?= htmlspecialchars((string) $notificacion['origen_rol'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="notif-chip">
                                            <?= htmlspecialchars(NotificacionController::etiquetaTipo($tipo), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="notif-table-message">
                                        <?php if (!empty($notificacion['asunto'])): ?>
                                            <strong><?= htmlspecialchars((string) $notificacion['asunto'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars((string) ($notificacion['mensaje'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($notificacion['id_informe'])): ?>
                                            <a href="<?= BASE_PATH ?>index.php?uri=informes/validarInforme&amp;id=<?= (int) $notificacion['id_informe'] ?>">
                                                <?= htmlspecialchars(trim((string) ($notificacion['tipo_informe'] ?? 'Informe') . ' ' . (string) ($notificacion['fecha_informe'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($notificacion['nombre_proyecto'])): ?>
                                            <small class="notif-cell-small"><?= htmlspecialchars((string) $notificacion['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ((int) ($notificacion['leida'] ?? 0) === 1): ?>
                                            <span class="notif-state notif-state-read">Leída</span>
                                        <?php else: ?>
                                            <span class="notif-state notif-state-unread">No leída</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <nav class="notif-pagination" aria-label="Paginación del historial">
                        <?php if ($page > 1): ?>
                            <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars(http_build_query($queryParams + ['page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>">← Anterior</a>
                        <?php else: ?>
                            <span class="disabled">← Anterior</span>
                        <?php endif; ?>

                        <span>Página <?= (int) $page ?> de <?= (int) $totalPaginas ?></span>

                        <?php if ($page < $totalPaginas): ?>
                            <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars(http_build_query($queryParams + ['page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>">Siguiente →</a>
                        <?php else: ?>
                            <span class="disabled">Siguiente →</span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
