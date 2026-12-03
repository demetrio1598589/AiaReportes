<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Controller\AsistenciaController;

// ╔══════════════════════════════════════════════════════════╗
// ║  ACCESO EXCLUSIVO: Solo el Jefe de Proyectos            ║
// ║  Muestra asistencia de Empleados y Practicantes         ║
// ║  asignados al mismo proyecto del jefe autenticado       ║
// ╚══════════════════════════════════════════════════════════╝
AuthMiddleware::checkRole(['Admin', 'Administrador', 'Gerente_General', 'Gerente', 'Jefe_Proyectos', 'Administrador_Oficina']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header("Location: /login");
    exit;
}

$asistenciaCtrl = new AsistenciaController();

$dni = $_GET['dni'] ?? null;
$range = $_GET['range'] ?? null;
$from = $_GET['from'] ?? null;
$to = $_GET['to'] ?? null;
$proyectoSolicitado = max(0, (int) ($_GET['proyecto'] ?? 0));

// Determinar el modo de visualización: 'equipo' (por defecto) o 'global'
$modo_solicitado = $_GET['modo'] ?? 'equipo';

$parametros = [
    'modo' => $modo_solicitado,
    'dni' => $dni,
    'range' => $range,
    'from' => $from,
    'to' => $to,
    'id_proyecto' => $proyectoSolicitado,
];

$data = $asistenciaCtrl->obtenerDatosHistorial($parametros, $usuario);
$idProyectoFiltro = ($data['modo_efectivo'] ?? '') === 'global'
    ? (int) ($data['filtros']['id_proyecto'] ?? 0)
    : 0;
$proyectoFiltro = $idProyectoFiltro > 0
    ? (new \App\Models\ProyectoModel())->getById($idProyectoFiltro)
    : null;
$parametroProyecto = $idProyectoFiltro > 0 ? '&proyecto=' . $idProyectoFiltro : '';

$registros = $data['registros'] ?? [];
$stats = $data['stats'] ?? ['total' => 0, 'puntuales' => 0, 'tardanzas' => 0, 'faltas' => 0];
$from_show = $data['filtros']['desde'] ?? $from;
$to_show = $data['filtros']['hasta'] ?? $to;

// Nombre del proyecto actual del jefe (para mostrar en la cabecera)
$nombre_proyecto_jefe = '';
if (!empty($registros)) {
    $nombre_proyecto_jefe = $registros[0]['nombre_proyecto'] ?? '';
}

// Índice de empleados únicos para el resumen
$empleados_unicos = [];
foreach ($registros as $r) {
    $key = $r['dni'];
    if (!isset($empleados_unicos[$key])) {
        $empleados_unicos[$key] = [
            'nombre' => $r['nombres'] . ' ' . $r['apellidos'],
            'rol' => $r['nombre_rol'] ?? '-',
            'dni' => $r['dni'],
            'total' => 0,
            'puntuales' => 0,
            'tardanzas' => 0,
            'faltas' => 0,
        ];
    }
    $est = strtolower($r['estado_asistencia'] ?? '');
    $empleados_unicos[$key]['total']++;
    if ($est === 'puntual' || $est === 'justificada')
        $empleados_unicos[$key]['puntuales']++;
    elseif ($est === 'tardanza')
        $empleados_unicos[$key]['tardanzas']++;
    elseif ($est === 'falta')
        $empleados_unicos[$key]['faltas']++;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $modo_solicitado === 'global' ? 'Historial Global' : 'Historial de Equipo' ?> | Asistencias</title>
    <meta name="description"
        content="Visualización detallada de asistencias <?= $modo_solicitado === 'global' ? 'de toda la empresa' : 'de personal asignado a su proyecto' ?>">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/asistencia.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        :root {
            --primary: #2563eb;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #0f172a;
            --gray: #64748b;
            --bg-light: #f8fafc;
            --border: #e2e8f0;
            --card-shadow: 0 1px 3px rgba(0, 0, 0, .07), 0 4px 12px rgba(15, 118, 110, .05);
        }

        /* ── WRAPPER ─────────────────────────────────── */
        .ehist-wrapper {
            padding: 20px 18px;
            max-width: 1200px;
            margin: 0 auto;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        /* ── ENCABEZADO ──────────────────────────────── */
        .ehist-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 20px;
        }

        .ehist-header .label {
            font-size: 0.65rem;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .ehist-header h2 {
            font-size: 1.4rem;
            color: var(--dark);
            margin: 4px 0 0 0;
            font-weight: 800;
        }

        .ehist-header p {
            font-size: 0.8rem;
            color: var(--gray);
            margin: 2px 0 0 0;
        }

        /* Banner Removido */

        /* ── BÚSQUEDA + FILTROS ──────────────────────── */
        .ehist-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 20px;
        }

        .search-box {
            display: flex;
            align-items: center;
            background: var(--bg-light);
            border: 1px solid var(--border);
            border-radius: 7px;
            padding: 4px 10px;
            gap: 6px;
        }

        .search-box input {
            border: none;
            background: transparent;
            padding: 4px 2px;
            font-size: 0.82rem;
            outline: none;
            width: 180px;
            color: var(--dark);
        }

        .search-box button {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 5px;
            padding: 4px 10px;
            cursor: pointer;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .tsep {
            width: 1px;
            height: 22px;
            background: var(--border);
        }

        .filter-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--gray);
        }

        .fbtn {
            padding: 5px 13px;
            border-radius: 6px;
            border: 1px solid var(--border);
            text-decoration: none;
            color: var(--gray);
            font-size: 0.74rem;
            font-weight: 600;
            transition: all .15s;
            white-space: nowrap;
        }

        .fbtn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .fbtn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .date-range-form {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .date-range-form span {
            font-size: 0.74rem;
            color: var(--gray);
        }

        .date-range-form input[type="date"] {
            padding: 4px 8px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.74rem;
            color: var(--dark);
            outline: none;
        }

        .date-range-form input:focus {
            border-color: var(--primary);
        }

        .btn-filter-go {
            background: var(--primary);
            color: white;
            border: none;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-export {
            margin-left: auto;
            background: #166534;
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: background .15s;
        }

        .btn-export:hover {
            background: #14532d;
        }

        /* ── STATS ───────────────────────────────────── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            box-shadow: none;
        }

        .stat-label {
            display: block;
            color: var(--gray);
            font-size: 0.6rem;
            text-transform: uppercase;
            font-weight: 700;
        }

        .stat-value {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--dark);
        }

        .stat-value.ok { color: var(--success); }
        .stat-value.warn { color: var(--warning); }
        .stat-value.bad { color: var(--danger); }
        .stat-value.info { color: var(--info); }

        /* ── TABS ────────────────────────────────────── */
        .tab-bar {
            display: flex;
            gap: 2px;
            border-bottom: 2px solid var(--border);
            margin-bottom: 16px;
        }

        .tab-btn {
            padding: 8px 16px;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--gray);
            background: none;
            border: none;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all .15s;
        }

        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .tab-btn:hover {
            color: var(--primary);
        }

        /* ── RESUMEN POR EMPLEADO ────────────────────── */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 12px;
            margin-bottom: 10px;
        }

        .emp-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px;
            box-shadow: var(--card-shadow);
            cursor: pointer;
            transition: border-color .15s, box-shadow .15s;
        }

        .emp-card:hover {
            border-color: var(--primary-2);
            box-shadow: 0 4px 16px rgba(15, 118, 110, .12);
        }

        .emp-card.active-filter {
            border-color: var(--primary);
            background: #f0fdfa;
        }

        .emp-name {
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--dark);
            margin-bottom: 2px;
        }

        .emp-meta {
            font-size: 0.7rem;
            color: var(--gray);
            margin-bottom: 10px;
        }

        .emp-stats {
            display: flex;
            gap: 8px;
        }

        .emp-stat {
            flex: 1;
            text-align: center;
        }

        .emp-stat .val {
            font-size: 1rem;
            font-weight: 800;
            display: block;
        }

        .emp-stat .lbl {
            font-size: 0.6rem;
            color: var(--gray);
            text-transform: uppercase;
        }

        .val-ok {
            color: var(--success);
        }

        .val-warn {
            color: var(--warning);
        }

        .val-bad {
            color: var(--danger);
        }

        /* ── TABLA DETALLADA ─────────────────────────── */
        .table-container {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table th {
            background: var(--bg-light);
            padding: 11px 14px;
            color: var(--gray);
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: .5px;
            border-bottom: 1px solid var(--border);
            font-weight: 700;
            white-space: nowrap;
        }

        .history-table td {
            padding: 11px 14px;
            border-bottom: 1px solid var(--border);
            font-size: 0.8rem;
            color: var(--dark);
        }

        .history-table tbody tr:last-child td {
            border-bottom: none;
        }

        .history-table tbody tr:hover {
            background: #f0fdfa;
        }

        .user-cell strong {
            display: block;
            font-size: 0.82rem;
        }

        .user-cell small {
            font-size: 0.7rem;
            color: var(--gray);
        }

        .badge {
            padding: 3px 9px;
            border-radius: 20px;
            font-size: 0.63rem;
            font-weight: 800;
            letter-spacing: .3px;
            white-space: nowrap;
        }

        .badge-puntual {
            background: #dcfce7;
            color: #166534;
        }

        .badge-tardanza {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-falta {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-justificada {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-rol-emp {
            background: #f1f5f9;
            color: #475569;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 0.6rem;
        }

        .empty-row td {
            text-align: center;
            padding: 40px;
            color: var(--gray);
            font-size: 0.85rem;
        }

        .empty-icon {
            font-size: 2rem;
            display: block;
            margin-bottom: 8px;
        }

        /* hide/show panels */
        .tab-panel {
            display: none;
        }

        .tab-panel.visible {
            display: block;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .ehist-toolbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .btn-export {
                margin-left: 0;
            }
        }
        /* Paginación */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            align-items: center;
        }

        .page-btn {
            padding: 8px 14px;
            border: 1px solid var(--border);
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            color: var(--gray);
            font-weight: 600;
            transition: all 0.3s;
        }

        .page-btn:hover:not(:disabled) {
            border-color: var(--primary);
            color: var(--primary);
        }

        .page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .page-info {
            font-size: 0.85rem;
            color: var(--gray);
            margin: 0 10px;
            font-weight: 700;
        }

        tr.hidden-page {
            display: none !important;
        }
    </style>
</head>

<body class="attendance-page">
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="ehist-wrapper">

                <!-- Encabezado -->
                <div class="ehist-header">
                    <div>
                        <span class="label"><?= $modo_solicitado === 'global' ? 'REPORTE CORPORATIVO' : 'REPORTE DE PROYECTO' ?></span>
                        <h2><?= $modo_solicitado === 'global' ? 'Historial Global de Asistencia' : 'Historial de Asistencia del Equipo' ?></h2>
                        <p><?= $proyectoFiltro
                            ? 'Seguimiento de asistencias de ' . htmlspecialchars((string) $proyectoFiltro['nombre_proyecto'], ENT_QUOTES, 'UTF-8')
                            : ($modo_solicitado === 'global' ? 'Seguimiento de todo el personal de la empresa' : 'Seguimiento de empleados y practicantes asignados a tu proyecto') ?></p>
                        <?php if ($proyectoFiltro): ?>
                            <a class="fbtn" style="margin-top:8px;"
                                href="<?= BASE_PATH ?>index.php?uri=asistencia/historialAsistenciaEmpleado&amp;modo=global">Ver toda la empresa</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Banner Removido -->

                <!-- Barra de búsqueda y filtros -->
                <div class="ehist-toolbar">
                    <form class="search-box" id="searchForm" method="GET" action="">
                        <input type="hidden" name="uri" value="asistencia/historialAsistenciaEmpleado">
                        <input type="hidden" name="modo" value="<?= htmlspecialchars($modo_solicitado) ?>">
                        <?php if ($idProyectoFiltro > 0): ?>
                            <input type="hidden" name="proyecto" value="<?= $idProyectoFiltro ?>">
                        <?php endif; ?>
                        <svg width="15" height="15" fill="none" stroke="#64748b" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" name="dni" id="dniInput" placeholder="Buscar por DNI o nombre..."
                            value="<?= htmlspecialchars($dni ?? '') ?>">
                        <button type="submit">Buscar</button>
                    </form>

                    <div class="tsep"></div>
                    <span class="filter-label">Período:</span>

                    <a href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>index.php?uri=asistencia/historialAsistenciaEmpleado&modo=<?= htmlspecialchars($modo_solicitado) ?>&range=week<?= htmlspecialchars($parametroProyecto, ENT_QUOTES, 'UTF-8') ?>"
                        class="fbtn <?= $range === 'week' ? 'active' : '' ?>">Esta semana</a>
                    <a href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>index.php?uri=asistencia/historialAsistenciaEmpleado&modo=<?= htmlspecialchars($modo_solicitado) ?>&range=month<?= htmlspecialchars($parametroProyecto, ENT_QUOTES, 'UTF-8') ?>"
                        class="fbtn <?= $range === 'month' ? 'active' : '' ?>">Este mes</a>

                    <form class="date-range-form" id="dateFilterForm" method="GET" action="">
                        <input type="hidden" name="uri" value="asistencia/historialAsistenciaEmpleado">
                        <input type="hidden" name="modo" value="<?= htmlspecialchars($modo_solicitado) ?>">
                        <?php if ($idProyectoFiltro > 0): ?>
                            <input type="hidden" name="proyecto" value="<?= $idProyectoFiltro ?>">
                        <?php endif; ?>
                        <?php if ($dni): ?>
                            <input type="hidden" name="dni" value="<?= htmlspecialchars($dni) ?>">
                        <?php endif; ?>
                        <input type="date" name="from" id="dateFrom" value="<?= htmlspecialchars($from_show ?? '') ?>">
                        <span>al</span>
                        <input type="date" name="to" id="dateTo" value="<?= htmlspecialchars($to_show ?? '') ?>">
                        <button type="submit" class="btn-filter-go">Filtrar</button>
                    </form>

                    <button class="btn-export" id="exportBtn">
                        <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                        </svg>
                        Exportar CSV
                    </button>
                </div>

                <!-- Estadísticas globales del equipo -->
                <div class="stats-grid">
                    <div class="stat-card c-total">
                        <span class="stat-label">Total Registros</span>
                        <span class="stat-value info"><?= $stats['total'] ?></span>
                    </div>
                    <div class="stat-card c-ok">
                        <span class="stat-label">Puntuales</span>
                        <span class="stat-value ok"><?= $stats['puntuales'] ?></span>
                    </div>
                    <div class="stat-card c-warn">
                        <span class="stat-label">Tardanzas</span>
                        <span class="stat-value warn"><?= $stats['tardanzas'] ?></span>
                    </div>
                    <div class="stat-card c-danger">
                        <span class="stat-label">Faltas</span>
                        <span class="stat-value bad"><?= $stats['faltas'] ?></span>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="tab-bar">
                    <button class="tab-btn active" id="tab-resumen" onclick="switchTab('resumen')">Resumen por
                        Persona</button>
                    <button class="tab-btn" id="tab-detalle" onclick="switchTab('detalle')">Detalle de
                        Registros</button>
                </div>

                <!-- PANEL: Resumen por persona -->
                <div class="tab-panel visible" id="panel-resumen">
                    <?php if (!empty($empleados_unicos)): ?>
                        <div class="summary-grid" id="summaryGrid">
                            <?php foreach ($empleados_unicos as $dni_emp => $emp): ?>
                                <div class="emp-card" data-dni="<?= htmlspecialchars($dni_emp) ?>"
                                    onclick="filtrarPorEmpleado('<?= htmlspecialchars($dni_emp) ?>')">
                                    <div class="emp-name"><?= htmlspecialchars($emp['nombre']) ?></div>
                                    <div class="emp-meta">
                                        DNI: <?= htmlspecialchars($dni_emp) ?>
                                        &nbsp;|&nbsp; <span class="badge-rol-emp"><?= htmlspecialchars($emp['rol']) ?></span>
                                    </div>
                                    <div class="emp-stats">
                                        <div class="emp-stat">
                                            <span class="val ok val-ok"><?= $emp['puntuales'] ?></span>
                                            <span class="lbl">Puntuales</span>
                                        </div>
                                        <div class="emp-stat">
                                            <span class="val warn val-warn"><?= $emp['tardanzas'] ?></span>
                                            <span class="lbl">Tardanzas</span>
                                        </div>
                                        <div class="emp-stat">
                                            <span class="val bad val-bad"><?= $emp['faltas'] ?></span>
                                            <span class="lbl">Faltas</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align:center;padding:40px;color:var(--gray);">
                            <span style="font-size:2rem;display:block;margin-bottom:8px;">👥</span>
                            No hay miembros del equipo con registros en el período seleccionado.
                        </div>
                    <?php endif; ?>

                    <!-- Controles de Paginación Resumen -->
                    <div class="pagination" id="paginationSummary" style="display: none;">
                        <button class="page-btn" id="prevPageSummary" onclick="changePageSummary(-1)">Anterior</button>
                        <span class="page-info" id="pageInfoSummary">Página 1</span>
                        <button class="page-btn" id="nextPageSummary" onclick="changePageSummary(1)">Siguiente</button>
                    </div>
                </div>

                <!-- PANEL: Detalle de registros -->
                <div class="tab-panel" id="panel-detalle">
                    <div class="table-container">
                        <table class="history-table" id="attendanceTable">
                            <thead>
                                <tr>
                                    <th>Empleado / Rol</th>
                                    <th>DNI</th>
                                    <th>Fecha</th>
                                    <th>Turno</th>
                                    <th>Entrada</th>
                                    <th>Salida</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($registros)): ?>
                                    <?php foreach ($registros as $reg): ?>
                                        <?php
                                        $estado = strtolower($reg['estado_asistencia'] ?? '');
                                        $badgeClass = match ($estado) {
                                            'puntual' => 'badge-puntual',
                                            'tardanza' => 'badge-tardanza',
                                            'falta' => 'badge-falta',
                                            'justificada' => 'badge-justificada',
                                            default => 'badge-tardanza'
                                        };
                                        ?>
                                        <tr data-dni="<?= htmlspecialchars($reg['dni']) ?>">
                                            <td>
                                                <div class="user-cell">
                                                    <strong><?= htmlspecialchars($reg['nombres'] . ' ' . $reg['apellidos']) ?></strong>
                                                    <small>
                                                        <span
                                                            class="badge-rol-emp"><?= htmlspecialchars($reg['nombre_rol'] ?? '-') ?></span>
                                                    </small>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($reg['dni']) ?></td>
                                            <td><strong><?= date('d/m/Y', strtotime($reg['fecha'])) ?></strong></td>
                                            <td><?= htmlspecialchars($reg['nombre_turno'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($reg['hora_entrada'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($reg['hora_salida'] ?? '--:--:--') ?></td>
                                            <td><span
                                                    class="badge <?= $badgeClass ?>"><?= htmlspecialchars($reg['estado_asistencia'] ?? '-') ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="empty-row">
                                        <td colspan="7">
                                            <span class="empty-icon">📋</span>
                                            No hay registros de asistencia del equipo en el período seleccionado.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Controles de Paginación Detalle -->
                    <div class="pagination" id="paginationDetail" style="display: none;">
                        <button class="page-btn" id="prevPageDetail" onclick="changePageDetail(-1)">Anterior</button>
                        <span class="page-info" id="pageInfoDetail">Página 1</span>
                        <button class="page-btn" id="nextPageDetail" onclick="changePageDetail(1)">Siguiente</button>
                    </div>
                </div>

            </div><!-- /.ehist-wrapper -->
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        let pageDetail = 1;
        let pageSummary = 1;
        const itemsPerPage = 20;

        // ── Paginación de la tabla de detalles ────────────────
        function renderPaginationDetail() {
            const table = document.getElementById('attendanceTable');
            if (!table) return;

            const tbody = table.querySelector('tbody');
            const allRows = Array.from(tbody.querySelectorAll('tr:not(.empty-row)'));
            const visibleRows = allRows.filter(row => row.getAttribute('data-search-hidden') !== 'true');
            
            const totalPages = Math.ceil(visibleRows.length / itemsPerPage) || 1;
            if (pageDetail < 1) pageDetail = 1;
            if (pageDetail > totalPages) pageDetail = totalPages;

            const start = (pageDetail - 1) * itemsPerPage;
            const end = start + itemsPerPage;

            visibleRows.forEach((row, idx) => {
                if (idx >= start && idx < end) row.classList.remove('hidden-page');
                else row.classList.add('hidden-page');
            });

            const paginationEl = document.getElementById('paginationDetail');
            if (visibleRows.length <= itemsPerPage) {
                paginationEl.style.display = 'none';
            } else {
                paginationEl.style.display = 'flex';
                document.getElementById('pageInfoDetail').innerText = `Página ${pageDetail} de ${totalPages}`;
                document.getElementById('prevPageDetail').disabled = (pageDetail === 1);
                document.getElementById('nextPageDetail').disabled = (pageDetail === totalPages);
            }
        }

        // ── Paginación de tarjetas de resumen ─────────────────
        function renderPaginationSummary() {
            const grid = document.getElementById('summaryGrid');
            if (!grid) return;

            const allCards = Array.from(grid.querySelectorAll('.emp-card'));
            const visibleCards = allCards.filter(card => card.getAttribute('data-search-hidden') !== 'true');
            
            const totalPages = Math.ceil(visibleCards.length / itemsPerPage) || 1;
            if (pageSummary < 1) pageSummary = 1;
            if (pageSummary > totalPages) pageSummary = totalPages;

            const start = (pageSummary - 1) * itemsPerPage;
            const end = start + itemsPerPage;

            visibleCards.forEach((card, idx) => {
                if (idx >= start && idx < end) card.style.display = '';
                else card.style.display = 'none';
            });

            const paginationEl = document.getElementById('paginationSummary');
            if (visibleCards.length <= itemsPerPage) {
                paginationEl.style.display = 'none';
            } else {
                paginationEl.style.display = 'flex';
                document.getElementById('pageInfoSummary').innerText = `Página ${pageSummary} de ${totalPages}`;
                document.getElementById('prevPageSummary').disabled = (pageSummary === 1);
                document.getElementById('nextPageSummary').disabled = (pageSummary === totalPages);
            }
        }

        function changePageDetail(dir) {
            pageDetail += dir;
            renderPaginationDetail();
            document.getElementById('attendanceTable').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function changePageSummary(dir) {
            pageSummary += dir;
            renderPaginationSummary();
            document.getElementById('summaryGrid').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // ── Cambio de tabs ────────────────────────────────────
        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('visible'));

            document.getElementById('tab-' + tab).classList.add('active');
            document.getElementById('panel-' + tab).classList.add('visible');
        }

        // ── Clic en card de empleado: filtra la tabla y cambia a pestaña detalle ──
        let filtroActivo = null;

        function filtrarPorEmpleado(dni) {
            const cards = document.querySelectorAll('.emp-card');

            if (filtroActivo === dni) {
                // Quitar filtro
                filtroActivo = null;
                cards.forEach(c => c.classList.remove('active-filter'));
                document.querySelectorAll('#attendanceTable tbody tr[data-dni]').forEach(r => r.style.display = '');
            } else {
                filtroActivo = dni;
                cards.forEach(c => {
                    c.classList.toggle('active-filter', c.dataset.dni === dni);
                });
                // Filtrar tabla
                document.querySelectorAll('#attendanceTable tbody tr[data-dni]').forEach(r => {
                    if (r.dataset.dni === dni) {
                        r.style.display = '';
                        r.removeAttribute('data-search-hidden');
                    } else {
                        r.style.display = 'none';
                        r.setAttribute('data-search-hidden', 'true');
                    }
                });
            }
            pageDetail = 1;
            renderPaginationDetail();
            switchTab('detalle');
        }

        document.addEventListener('DOMContentLoaded', function () {

            // ── Búsqueda en tiempo real ───────────────────────
            const dniInput = document.getElementById('dniInput');
            if (dniInput) {
                dniInput.addEventListener('input', function () {
                    const q = this.value.toLowerCase();
                    // Filtrar cards de resumen
                    document.querySelectorAll('.emp-card').forEach(card => {
                        const txt = card.textContent.toLowerCase();
                        if (txt.includes(q)) card.removeAttribute('data-search-hidden');
                        else card.setAttribute('data-search-hidden', 'true');
                    });
                    // Filtrar filas tabla detalle
                    document.querySelectorAll('#attendanceTable tbody tr[data-dni]').forEach(row => {
                        const show = row.textContent.toLowerCase().includes(q);
                        if (show) row.removeAttribute('data-search-hidden');
                        else row.setAttribute('data-search-hidden', 'true');
                    });
                    pageDetail = 1;
                    pageSummary = 1;
                    renderPaginationDetail();
                    renderPaginationSummary();
                });
            }

            // Inicializar paginación
            renderPaginationDetail();
            renderPaginationSummary();

            // ── Validación de fechas ──────────────────────────
            document.getElementById('dateFilterForm').addEventListener('submit', function (e) {
                const from = document.getElementById('dateFrom').value;
                const to = document.getElementById('dateTo').value;
                if (from && to && from > to) {
                    e.preventDefault();
                    alert('La fecha de inicio no puede ser mayor a la fecha final.');
                }
            });

            // ── Exportar Excel Profesional ──────────────────────────────────
            document.getElementById('exportBtn').addEventListener('click', function () {
                const table = document.getElementById('attendanceTable');
                if (!table) return;

                // Clonamos para manipular sin afectar la UI
                const tableClone = table.cloneNode(true);
                
                // Mostrar todas las filas en el clon (por si hay paginación activa)
                tableClone.querySelectorAll('tr').forEach(tr => {
                    tr.style.display = '';
                    tr.classList.remove('hidden-page');
                });

                // Generar el HTML con estilos para Excel
                let html = `
                    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
                    <head>
                        <meta charset="utf-8">
                        <style>
                            table { border-collapse: collapse; font-family: Calibri, sans-serif; }
                            th { background-color: #1e293b; color: #ffffff; border: 1px solid #cbd5e1; padding: 10px; text-align: left; }
                            td { border: 1px solid #cbd5e1; padding: 8px; vertical-align: middle; }
                            .badge-puntual { color: #166534; background-color: #dcfce7; }
                            .badge-tardanza { color: #92400e; background-color: #fef3c7; }
                            .badge-falta { color: #991b1b; background-color: #fee2e2; }
                            .badge-justificada { color: #1e40af; background-color: #dbeafe; }
                            tr:nth-child(even) { background-color: #f8fafc; }
                        </style>
                    </head>
                    <body>
                        <h2>Reporte de Asistencia del Equipo</h2>
                        <p>Generado el: ${new Date().toLocaleString()}</p>
                        ${tableClone.outerHTML}
                    </body>
                    </html>
                `;

                const blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'asistencia_equipo_' + new Date().toISOString().slice(0, 10) + '.xls';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            });
        });
    </script>
</body>

</html>
