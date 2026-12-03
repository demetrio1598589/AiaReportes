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

$mes = (string) ($_GET['mes'] ?? date('Y-m'));
$mesFecha = DateTime::createFromFormat('!Y-m', $mes);
if (!$mesFecha || $mesFecha->format('Y-m') !== $mes) {
    http_response_code(400);
    exit('Mes inválido.');
}

$inicioMes = $mes . '-01';
$finMes = date('Y-m-t', strtotime($inicioMes));
$hoy = date('Y-m-d');
$inicioSemanaActual = new DateTimeImmutable($hoy);
$inicioSemanaActual = $inicioSemanaActual->modify('monday this week');
$inicioSemanasPrevias = $inicioSemanaActual->modify('-14 days')->format('Y-m-d');
$incluyeSemanasPrevias = $mes === date('Y-m');
$inicioCalendario = $incluyeSemanasPrevias
    ? min($inicioMes, $inicioSemanasPrevias)
    : $inicioMes;
$resumenDias = (new DashboardModel())->actividadCalendario(
    (int) ($usuario['id_usuario'] ?? 0),
    $inicioCalendario,
    $finMes
);
$mesAnterior = date('Y-m', strtotime($inicioMes . ' -1 month'));
$mesSiguiente = date('Y-m', strtotime($inicioMes . ' +1 month'));
$meses = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
];
$tituloMes = $meses[(int) $mesFecha->format('n')] . ' ' . $mesFecha->format('Y');
$descripcionCalendario = $incluyeSemanasPrevias
    ? 'Mes completo y dos semanas completas anteriores a esta semana. Selecciona un día para ver su actividad.'
    : 'Mes completo. Selecciona un día para ver su actividad.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario del sistema - AIA Reportes</title>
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
                        <p class="panel-eyebrow">Dashboard · Seguimiento</p>
                        <h1 class="panel-title">Calendario del sistema</h1>
                        <p class="panel-subtitle">Consulta informes semanales presentados, marcaciones y avisos importantes por día.</p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= BASE_PATH ?>index.php?uri=dashboard/superAdmin">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al dashboard
                        </a>
                    </div>
                </header>

                <section class="panel-card executive-calendar" aria-label="Calendario mensual">
                    <div class="panel-card__head executive-calendar__head">
                        <div>
                            <h2><?= htmlspecialchars($tituloMes, ENT_QUOTES, 'UTF-8') ?></h2>
                            <p><?= htmlspecialchars($descripcionCalendario, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <nav class="calendar-month-nav" aria-label="Navegar por meses">
                            <a class="panel-btn panel-btn--ghost panel-btn--sm" href="<?= BASE_PATH ?>index.php?uri=dashboard/calendario&amp;mes=<?= urlencode($mesAnterior) ?>" aria-label="Mes anterior">
                                <i class="bi bi-chevron-left" aria-hidden="true"></i>
                            </a>
                            <?php if ($mes !== date('Y-m')): ?>
                                <a class="panel-btn panel-btn--ghost panel-btn--sm" href="<?= BASE_PATH ?>index.php?uri=dashboard/calendario" aria-label="Ir al mes actual">Hoy</a>
                            <?php endif; ?>
                            <a class="panel-btn panel-btn--ghost panel-btn--sm" href="<?= BASE_PATH ?>index.php?uri=dashboard/calendario&amp;mes=<?= urlencode($mesSiguiente) ?>" aria-label="Mes siguiente">
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </a>
                        </nav>
                    </div>
                    <?php require __DIR__ . '/_calendar.php'; ?>
                    <div class="calendar-legend" aria-label="Leyenda">
                        <span><i class="calendar-legend__dot calendar-legend__dot--report" aria-hidden="true"></i>Informes semanales</span>
                        <span><i class="calendar-legend__dot calendar-legend__dot--attendance" aria-hidden="true"></i>Asistencias</span>
                        <span><i class="calendar-legend__dot calendar-legend__dot--notice" aria-hidden="true"></i>Avisos importantes</span>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
