<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/helpers/report_project_context.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;

AuthMiddleware::checkRole([
    'Admin',
    'Gerente_General',
    'Jefe_Proyectos',
    'Residente_Obra',
    'Supervisor_Campo',
    'Administrador_Oficina',
    'Empleado',
    'Practicante',
]);

$usuario_id = (int) ($_SESSION['user']['id_usuario'] ?? 0);
$controller = new InformeController();
$contextoProyecto = app_resolver_proyecto_informe(
    $usuario_id,
    (int) ($_GET['proyecto'] ?? 0)
);
if ($contextoProyecto['requiere_seleccion']) {
    header('Location: ' . BASE_PATH . 'index.php?uri=informes/gestionInformes');
    exit;
}
if ($contextoProyecto['error'] !== '' && !empty($contextoProyecto['proyectos'])) {
    http_response_code(403);
    exit(htmlspecialchars($contextoProyecto['error'], ENT_QUOTES, 'UTF-8'));
}
$proyectoContexto = $contextoProyecto['proyecto'];
$idProyectoContexto = $proyectoContexto ? (int) $proyectoContexto['id_proyecto'] : null;
if ($idProyectoContexto !== null
    && !app_puede_redactar_informe_en_proyecto($idProyectoContexto, (string) ($_SESSION['user_role'] ?? ''))) {
    http_response_code(403);
    exit('Gerencia y administración solo pueden acceder al calendario de redacción de la sede central.');
}
$parametroProyecto = $idProyectoContexto ? '&proyecto=' . $idProyectoContexto : '';

// Mes consultado (YYYY-MM). Sin parámetro se usa el mes actual.
$mes = (string) ($_GET['mes'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
    $mes = date('Y-m');
}

$primerDia = $mes . '-01';
$ultimoDia = date('Y-m-t', strtotime($primerDia));

// La cuadrícula empieza el lunes de la semana del día 1 y termina el domingo
// de la semana del último día del mes.
$inicioGrid = date('Y-m-d', strtotime('monday this week', strtotime($primerDia)));
$finGrid = date('Y-m-d', strtotime('sunday this week', strtotime($ultimoDia)));

$datos = $controller->obtenerCalendarioInformes($usuario_id, $inicioGrid, $finGrid, $idProyectoContexto);

$diariosPorFecha = [];
foreach ($datos['diarios'] as $diario) {
    $diariosPorFecha[(string) $diario['fecha_informe']] = $diario;
}

$asistencias = array_fill_keys(array_map('strval', $datos['asistencias']), true);

$semanalesPorLunes = [];
foreach ($datos['semanales'] as $semanal) {
    $lunesSemana = date('Y-m-d', strtotime('monday this week', strtotime((string) $semanal['fecha_informe'])));
    $semanalesPorLunes[$lunesSemana] = $semanal;
}

/**
 * Clasifica un informe (o su ausencia) en uno de los estados del calendario.
 *
 * @return array{clase:string,texto:string}
 */
$clasificar = static function (?array $informe, bool $tuvoAsistencia, bool $esFuturo = false): array {
    if ($informe) {
        $estado = (string) ($informe['estado_informe'] ?? '');
        $observacionesAbiertas = (int) ($informe['observaciones_abiertas'] ?? 0);

        if ($estado === 'Aprobado') {
            return ['clase' => 'aprobado', 'texto' => 'Aprobado'];
        }

        // Un informe en corrección o con observaciones pendientes requiere que
        // el autor subsane antes de volver a revisión.
        if ($observacionesAbiertas > 0 || $estado === 'En Correccion') {
            return ['clase' => 'subsanar', 'texto' => 'Requiere subsanación'];
        }

        if ($estado === 'Observado') {
            return ['clase' => 'observado', 'texto' => 'Observado'];
        }

        if ($estado === 'En Revision') {
            return ['clase' => 'revision', 'texto' => 'En revisión'];
        }
        if ($estado === 'Enviado') {
            return ['clase' => 'enviado', 'texto' => 'Enviado'];
        }
        if ($estado === 'Borrador') {
            return ['clase' => 'borrador', 'texto' => 'Borrador'];
        }
        if ($estado === 'Archivado') {
            return ['clase' => 'archivado', 'texto' => 'Archivado'];
        }

        return ['clase' => 'pendiente', 'texto' => $estado !== '' ? $estado : 'Pendiente'];
    }

    if ($tuvoAsistencia) {
        return ['clase' => 'sin-informe', 'texto' => 'Sin informe'];
    }

    // Los días posteriores a hoy todavía no se pueden evaluar.
    if ($esFuturo) {
        return ['clase' => 'futuro', 'texto' => 'Aún no aplica'];
    }

    return ['clase' => 'sin-actividad', 'texto' => 'Sin actividad'];
};

$meses = [
    1 => 'Enero',
    2 => 'Febrero',
    3 => 'Marzo',
    4 => 'Abril',
    5 => 'Mayo',
    6 => 'Junio',
    7 => 'Julio',
    8 => 'Agosto',
    9 => 'Septiembre',
    10 => 'Octubre',
    11 => 'Noviembre',
    12 => 'Diciembre',
];

$anio = (int) date('Y', strtotime($primerDia));
$numeroMes = (int) date('n', strtotime($primerDia));
$tituloMes = $meses[$numeroMes] . ' ' . $anio;
$mesAnterior = date('Y-m', strtotime($primerDia . ' -1 month'));
$mesSiguiente = date('Y-m', strtotime($primerDia . ' +1 month'));
$mesActual = date('Y-m');
$hoy = date('Y-m-d');

$dias = [];
$cursor = $inicioGrid;
while ($cursor <= $finGrid) {
    $dias[] = $cursor;
    $cursor = date('Y-m-d', strtotime($cursor . ' +1 day'));
}
$semanas = array_chunk($dias, 7);

// Resumen del mes visible (solo los días del mes, no los de los bordes).
$resumen = [
    'aprobado' => 0,
    'subsanar' => 0,
    'observado' => 0,
    'revision' => 0,
    'enviado' => 0,
    'borrador' => 0,
    'pendiente' => 0,
    'archivado' => 0,
    'sin-informe' => 0,
    'sin-actividad' => 0,
    'futuro' => 0,
];
foreach ($dias as $fecha) {
    if (substr($fecha, 0, 7) !== $mes) {
        continue;
    }
    $info = $clasificar($diariosPorFecha[$fecha] ?? null, isset($asistencias[$fecha]), $fecha > $hoy);
    $resumen[$info['clase']]++;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario de Informes - AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .cal-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #fff;
            border-radius: 12px;
            padding: 16px 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            margin-bottom: 16px;
        }

        .cal-mes {
            font-size: 1.35rem;
            font-weight: 800;
            color: #1a202c;
            margin: 0;
        }

        .cal-nav {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cal-nav a {
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #4a5568;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }

        .cal-nav a:hover {
            background: #f8fafc;
        }

        .cal-nav a.hoy {
            background: #4f46e5;
            color: #fff;
            border-color: #4f46e5;
        }

        .cal-resumen {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 16px;
        }

        .cal-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 999px;
            background: #fff;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            font-weight: 600;
            color: #4a5568;
        }

        .cal-chip .punto {
            width: 9px;
            height: 9px;
            border-radius: 50%;
        }

        .cal-scroll {
            background: #fff;
            border-radius: 12px;
            padding: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            overflow-x: auto;
        }

        .cal-grid {
            display: grid;
            grid-template-columns: 118px repeat(7, minmax(120px, 1fr));
            gap: 6px;
            min-width: 980px;
        }

        .cal-cabecera {
            padding: 10px 8px;
            text-align: center;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #4a5568;
            background: #f7fafc;
            border-radius: 8px;
        }

        .cal-cabecera.semana {
            text-align: left;
        }

        .cal-semana {
            border-radius: 10px;
            padding: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 4px;
            font-size: 12px;
        }

        .cal-semana .semana-titulo {
            font-weight: 800;
            color: #1f2937;
        }

        .cal-semana .semana-rango {
            color: #718096;
            font-size: 11px;
        }

        .cal-semana .semana-estado {
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        .cal-semana a {
            color: #4f46e5;
            font-weight: 700;
            text-decoration: none;
            font-size: 11px;
        }

        .cal-semana a:hover {
            text-decoration: underline;
        }

        .cal-dia {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            padding: 8px;
            min-height: 92px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            background: #fff;
        }

        .cal-dia-num {
            font-size: 14px;
            font-weight: 800;
            color: #2d3748;
        }

        .cal-dia.hoy {
            outline: 2px solid #4f46e5;
            outline-offset: -2px;
        }

        .cal-dia.fuera-mes {
            opacity: 0.45;
        }

        .cal-dia-estado {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        .cal-dia-nota {
            font-size: 10px;
            color: #718096;
        }

        .cal-dia a {
            margin-top: auto;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            color: #4338ca;
        }

        .cal-dia a:hover {
            text-decoration: underline;
        }

        /* Estados */
        .estado-aprobado {
            background: #ecfdf5;
            border-color: #a7f3d0;
        }

        .estado-aprobado .cal-dia-estado,
        .estado-aprobado .semana-estado {
            color: #047857;
        }

        .estado-subsanar {
            background: #f5f3ff;
            border-color: #ddd6fe;
        }

        .estado-subsanar .cal-dia-estado,
        .estado-subsanar .semana-estado {
            color: #6d28d9;
        }

        .estado-observado {
            background: #fef2f2;
            border-color: #fecaca;
        }

        .estado-observado .cal-dia-estado,
        .estado-observado .semana-estado {
            color: #b91c1c;
        }

        .estado-revision {
            background: #eff6ff;
            border-color: #bfdbfe;
        }

        .estado-revision .cal-dia-estado,
        .estado-revision .semana-estado {
            color: #1d4ed8;
        }

        .estado-enviado {
            background: #eef2ff;
            border-color: #c7d2fe;
        }

        .estado-enviado .cal-dia-estado,
        .estado-enviado .semana-estado {
            color: #4338ca;
        }

        .estado-borrador {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .estado-borrador .cal-dia-estado,
        .estado-borrador .semana-estado {
            color: #b45309;
        }

        .estado-pendiente {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .estado-pendiente .cal-dia-estado,
        .estado-pendiente .semana-estado {
            color: #b45309;
        }

        .estado-archivado {
            background: #f1f5f9;
            border-color: #e2e8f0;
        }

        .estado-archivado .cal-dia-estado,
        .estado-archivado .semana-estado {
            color: #64748b;
        }

        .estado-sin-informe {
            background: #fff7ed;
            border-color: #fdba74;
            border-style: dashed;
        }

        .estado-sin-informe .cal-dia-estado,
        .estado-sin-informe .semana-estado {
            color: #c2410c;
        }

        .estado-sin-actividad {
            background: #f8fafc;
            border-color: #e2e8f0;
        }

        .estado-sin-actividad .cal-dia-estado,
        .estado-sin-actividad .semana-estado {
            color: #94a3b8;
        }

        .estado-futuro {
            background: #f1f5f9;
            border-color: #cbd5e1;
            border-style: dashed;
        }

        .estado-futuro .cal-dia-estado,
        .estado-futuro .semana-estado {
            color: #64748b;
        }

        .cal-leyenda {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 16px;
            padding: 14px 18px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            font-size: 12px;
            color: #4a5568;
        }

        .cal-leyenda span.item {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .cal-leyenda .punto {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        @media (max-width: 720px) {
            .cal-grid {
                min-width: 860px;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130b">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="title" style="margin-bottom: 18px;">
                <h2 style="font-size: 1.75rem; color: #1a202c;">Calendario de informes</h2>
                <?php if ($proyectoContexto): ?>
                    <p class="report-hub-project"><?= htmlspecialchars($proyectoContexto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php elseif ($contextoProyecto['error'] !== ''): ?>
                    <div class="aia-alert aia-alert-info"><?= htmlspecialchars($contextoProyecto['error'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <p style="color: #718096;">Vista mensual de tus informes diarios y semanales. Los días sin informe se
                    cotejan con la asistencia registrada.</p>
            </div>

            <div class="cal-toolbar">
                <h3 class="cal-mes"><?= htmlspecialchars($tituloMes) ?></h3>
                <div class="cal-nav">
                    <a href="<?= BASE_PATH ?>index.php?uri=informes/calendarioInformes&mes=<?= urlencode($mesAnterior) ?><?= $parametroProyecto ?>">‹ Mes anterior</a>
                    <?php if ($mes !== $mesActual): ?>
                        <a class="hoy"
                            href="<?= BASE_PATH ?>index.php?uri=informes/calendarioInformes&mes=<?= urlencode($mesActual) ?><?= $parametroProyecto ?>">Hoy</a>
                    <?php endif; ?>
                    <a href="<?= BASE_PATH ?>index.php?uri=informes/calendarioInformes&mes=<?= urlencode($mesSiguiente) ?><?= $parametroProyecto ?>">Mes siguiente ›</a>
                </div>
            </div>

            <div class="cal-resumen">
                <span class="cal-chip"><span class="punto" style="background:#10b981;"></span>
                    <?= (int) $resumen['aprobado'] ?> aprobados</span>
                <span class="cal-chip"><span class="punto" style="background:#8b5cf6;"></span>
                    <?= (int) $resumen['subsanar'] ?> requieren subsanación</span>
                <span class="cal-chip"><span class="punto" style="background:#ef4444;"></span>
                    <?= (int) $resumen['observado'] ?> observados</span>
                <span class="cal-chip"><span class="punto" style="background:#3b82f6;"></span>
                    <?= (int) $resumen['revision'] ?> en revisión</span>
                <span class="cal-chip"><span class="punto" style="background:#6366f1;"></span>
                    <?= (int) $resumen['enviado'] ?> enviados</span>
                <span class="cal-chip"><span class="punto" style="background:#f59e0b;"></span>
                    <?= (int) $resumen['borrador'] ?> borradores</span>
                <span class="cal-chip"><span class="punto" style="background:#f97316;"></span>
                    <?= (int) $resumen['sin-informe'] ?> sin informe</span>
                <span class="cal-chip"><span class="punto" style="background:#cbd5e1;"></span>
                    <?= (int) $resumen['sin-actividad'] ?> sin actividad</span>
                <span class="cal-chip"><span class="punto" style="background:#64748b;"></span>
                    <?= (int) $resumen['futuro'] ?> aún no aplica</span>
            </div>

            <div class="cal-scroll">
                <div class="cal-grid">
                    <div class="cal-cabecera semana">Semana</div>
                    <div class="cal-cabecera">Lun</div>
                    <div class="cal-cabecera">Mar</div>
                    <div class="cal-cabecera">Mié</div>
                    <div class="cal-cabecera">Jue</div>
                    <div class="cal-cabecera">Vie</div>
                    <div class="cal-cabecera">Sáb</div>
                    <div class="cal-cabecera">Dom</div>

                    <?php foreach ($semanas as $semana): ?>
                        <?php
                        $lunesSemana = $semana[0];
                        $domingoSemana = $semana[6];
                        $semanal = $semanalesPorLunes[$lunesSemana] ?? null;

                        $tieneDiariosSemana = false;
                        foreach ($semana as $fechaSemana) {
                            if (isset($diariosPorFecha[$fechaSemana])) {
                                $tieneDiariosSemana = true;
                                break;
                            }
                        }

                        if ($semanal) {
                            $infoSemana = $clasificar($semanal, false, $lunesSemana > $hoy);
                        } elseif ($tieneDiariosSemana) {
                            $infoSemana = ['clase' => 'sin-informe', 'texto' => 'Sin semanal'];
                        } elseif ($lunesSemana > $hoy) {
                            $infoSemana = ['clase' => 'futuro', 'texto' => 'Aún no aplica'];
                        } else {
                            $infoSemana = ['clase' => 'sin-actividad', 'texto' => 'Sin diarios'];
                        }
                        ?>
                        <div class="cal-semana estado-<?= $infoSemana['clase'] ?>">
                            <span class="semana-titulo">SEM <?= (int) date('W', strtotime($lunesSemana)) ?></span>
                            <span class="semana-rango">
                                <?= date('d/m', strtotime($lunesSemana)) ?> - <?= date('d/m', strtotime($domingoSemana)) ?>
                            </span>
                            <span class="semana-estado"><?= htmlspecialchars($infoSemana['texto']) ?></span>
                            <?php if ($semanal): ?>
                                <a
                                    href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= urlencode($lunesSemana) ?><?= $parametroProyecto ?>">Abrir semanal</a>
                            <?php elseif ($tieneDiariosSemana): ?>
                                <a
                                    href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= urlencode($lunesSemana) ?><?= $parametroProyecto ?>">Crear semanal</a>
                            <?php endif; ?>
                        </div>

                        <?php foreach ($semana as $fecha): ?>
                            <?php
                            $enMes = substr($fecha, 0, 7) === $mes;
                            $diario = $diariosPorFecha[$fecha] ?? null;
                            $tuvoAsistencia = isset($asistencias[$fecha]);
                            $info = $clasificar($diario, $tuvoAsistencia, $fecha > $hoy);
                            $clases = 'cal-dia estado-' . $info['clase'];
                            if (!$enMes) {
                                $clases .= ' fuera-mes';
                            }
                            if ($fecha === $hoy) {
                                $clases .= ' hoy';
                            }

                            $textoEnlace = 'Abrir diario';
                            if ($diario) {
                                $estadoDiario = (string) ($diario['estado_informe'] ?? '');
                                $obsDiario = (int) ($diario['observaciones_abiertas'] ?? 0);
                                if ($estadoDiario === 'Aprobado') {
                                    $textoEnlace = 'Ver diario';
                                } elseif ($obsDiario > 0 || in_array($estadoDiario, ['Observado', 'En Correccion'], true)) {
                                    $textoEnlace = 'Subsanar';
                                } elseif ($estadoDiario === 'Borrador') {
                                    $textoEnlace = 'Editar diario';
                                }
                            } elseif ($tuvoAsistencia) {
                                $textoEnlace = 'Crear informe';
                            }
                            ?>
                            <div class="<?= $clases ?>">
                                <span class="cal-dia-num"><?= (int) date('j', strtotime($fecha)) ?></span>
                                <span class="cal-dia-estado"><?= htmlspecialchars($info['texto']) ?></span>
                                <?php if (!$diario && $tuvoAsistencia): ?>
                                    <span class="cal-dia-nota">Con asistencia</span>
                                <?php endif; ?>
                                <?php if ($diario || $tuvoAsistencia): ?>
                                    <a
                                        href="<?= BASE_PATH ?>index.php?uri=informes/informeDiario&fecha=<?= urlencode($fecha) ?><?= $parametroProyecto ?>"><?= $textoEnlace ?></a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="cal-leyenda">
                <span class="item"><span class="punto" style="background:#10b981;"></span> Aprobado</span>
                <span class="item"><span class="punto" style="background:#8b5cf6;"></span> Requiere subsanación</span>
                <span class="item"><span class="punto" style="background:#ef4444;"></span> Observado</span>
                <span class="item"><span class="punto" style="background:#3b82f6;"></span> En revisión</span>
                <span class="item"><span class="punto" style="background:#6366f1;"></span> Enviado</span>
                <span class="item"><span class="punto" style="background:#f59e0b;"></span> Borrador</span>
                <span class="item"><span class="punto" style="background:#f97316;"></span> Sin informe (con asistencia)</span>
                <span class="item"><span class="punto" style="background:#cbd5e1;"></span> Sin actividad</span>
                <span class="item"><span class="punto" style="background:#64748b;"></span> Aún no aplica (fecha futura)</span>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
