<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\DashboardModel;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header('Location: ' . BASE_PATH);
    exit;
}

$fecha = (string) ($_GET['fecha'] ?? '');
$fechaValidada = DateTime::createFromFormat('!Y-m-d', $fecha);
if (!$fechaValidada || $fechaValidada->format('Y-m-d') !== $fecha) {
    http_response_code(400);
    exit('Fecha inválida.');
}

$idUsuario = (int) ($usuario['id_usuario'] ?? 0);
$limiteEventos = 10;
$offsetEventos = max(0, (int) ($_GET['offset'] ?? 0));
$actividad = (new DashboardModel())->actividadDeFecha($idUsuario, $fecha, $limiteEventos, $offsetEventos);
$eventos = $actividad['eventos'];
$totalActividad = $actividad['total'];
$siguienteOffset = $offsetEventos + count($eventos);
$mes = (string) ($_GET['mes'] ?? date('Y-m', strtotime($fecha)));
$mesValidado = DateTime::createFromFormat('!Y-m', $mes);
if (!$mesValidado || $mesValidado->format('Y-m') !== $mes) {
    http_response_code(400);
    exit('Mes inválido.');
}
$diasSemana = [1 => 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
$mesesFecha = [
    1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
    'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
];
$tituloFecha = ucfirst(
    $diasSemana[(int) date('N', strtotime($fecha))]
    . ' ' . date('j', strtotime($fecha))
    . ' de ' . $mesesFecha[(int) date('n', strtotime($fecha))]
    . ' de ' . date('Y', strtotime($fecha))
);

if (($_GET['fragmento'] ?? '') === '1') {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/_eventos.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actividad del <?= htmlspecialchars(date('d/m/Y', strtotime($fecha)), ENT_QUOTES, 'UTF-8') ?> - AIA Reportes</title>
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
                        <p class="panel-eyebrow">Calendario del sistema · Detalle diario</p>
                        <h1 class="panel-title"><?= htmlspecialchars($tituloFecha, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="panel-subtitle"><?= number_format($totalActividad) ?> eventos registrados para esta fecha. Se muestran primero los 10 más recientes.</p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= BASE_PATH ?>index.php?uri=dashboard/calendario&amp;mes=<?= urlencode($mes) ?>">
                            <i class="bi bi-calendar3" aria-hidden="true"></i> Volver al calendario
                        </a>
                    </div>
                </header>

                <section class="panel-card daily-event-card" aria-label="Actividad del día">
                    <div class="panel-card__head">
                        <div>
                            <h2>Actividad del día</h2>
                            <p id="daily-events-count" aria-live="polite">
                                Mostrando <?= min($siguienteOffset, $totalActividad) ?> de <?= number_format($totalActividad) ?> eventos
                            </p>
                        </div>
                    </div>
                    <div id="daily-events-list" class="daily-event-list" aria-live="polite">
                        <?php if (empty($eventos)): ?>
                            <p class="daily-event-empty">No hay actividad registrada este día.</p>
                        <?php else: ?>
                            <?php require __DIR__ . '/_eventos.php'; ?>
                        <?php endif; ?>
                    </div>
                    <div class="daily-events-more">
                        <button
                            class="panel-btn panel-btn--ghost"
                            id="daily-events-more"
                            type="button"
                            data-offset="<?= $siguienteOffset ?>"
                            data-date="<?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $siguienteOffset >= $totalActividad ? 'hidden' : '' ?>>
                            Mostrar más
                        </button>
                        <p id="daily-events-error" class="daily-events-error" role="alert" hidden></p>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
    <script>
        (() => {
            const button = document.getElementById('daily-events-more');
            const list = document.getElementById('daily-events-list');
            const count = document.getElementById('daily-events-count');
            const error = document.getElementById('daily-events-error');
            const total = <?= (int) $totalActividad ?>;

            if (!button || !list || !count || !error) {
                return;
            }

            button.addEventListener('click', async () => {
                const offset = Number(button.dataset.offset || 0);
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.textContent = 'Cargando…';
                error.hidden = true;

                try {
                    const params = new URLSearchParams({
                        uri: 'dashboard/dia',
                        fecha: button.dataset.date || '',
                        offset: String(offset),
                        fragmento: '1'
                    });
                    const response = await fetch('<?= BASE_PATH ?>index.php?' + params.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!response.ok) {
                        throw new Error('No se pudieron cargar más eventos.');
                    }

                    const html = await response.text();
                    const fragment = new DOMParser().parseFromString(html, 'text/html');
                    const nuevosEventos = fragment.body.children.length;
                    if (nuevosEventos === 0) {
                        throw new Error('No hay más eventos para mostrar.');
                    }

                    list.insertAdjacentHTML('beforeend', html);
                    const nuevoOffset = offset + nuevosEventos;
                    button.dataset.offset = String(nuevoOffset);
                    count.textContent = 'Mostrando ' + Math.min(nuevoOffset, total) + ' de ' + total + ' eventos';
                    button.hidden = nuevoOffset >= total;
                } catch (exception) {
                    error.textContent = exception instanceof Error
                        ? exception.message
                        : 'No se pudieron cargar más eventos.';
                    error.hidden = false;
                } finally {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                    button.textContent = 'Mostrar más';
                }
            });
        })();
    </script>
</body>
</html>
