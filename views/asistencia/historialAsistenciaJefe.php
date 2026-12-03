<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Controller\AsistenciaController;

// ╔══════════════════════════════════════════════════════════╗
// ║  ACCESO: Jefes de Proyecto, Residente, etc.             ║
// ╚══════════════════════════════════════════════════════════╝
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina',]);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header("Location: /login");
    exit;
}

// Forzamos modo 'mis' para que el controlador solo traiga sus propios registros
$asistenciaCtrl = new AsistenciaController();

$range = $_GET['range'] ?? null;
$from = $_GET['from'] ?? null;
$to = $_GET['to'] ?? null;

$parametros = [
    'modo' => 'mis',
    'range' => $range,
    'from' => $from,
    'to' => $to,
];

$data = $asistenciaCtrl->obtenerDatosHistorial($parametros, $usuario);

$registros = $data['registros'] ?? [];
$stats = $data['stats'] ?? ['total' => 0, 'puntuales' => 0, 'tardanzas' => 0, 'faltas' => 0];
$from_show = $data['filtros']['desde'] ?? $from;
$to_show = $data['filtros']['hasta'] ?? $to;

// Calcular porcentaje de puntualidad para la tarjeta resumen
$pct_puntual = $stats['total'] > 0
    ? round(($stats['puntuales'] / $stats['total']) * 100)
    : 0;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Historial de Asistencia | Jefe de Proyectos</title>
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
            --primary: #4f46e5;
            --primary-2: #6366f1;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --gray: #64748b;
            --bg-light: #f8fafc;
            --border: #e2e8f0;
            --card-shadow: 0 1px 3px rgba(0, 0, 0, .08), 0 4px 12px rgba(79, 70, 229, .06);
        }

        /* ── WRAPPER ────────────────────────────────── */
        .jhist-wrapper {
            padding: 20px 18px;
            max-width: 1100px;
            margin: 0 auto;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        /* ── ENCABEZADO ──────────────────────────────── */
        .jhist-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 22px;
            gap: 12px;
            flex-wrap: wrap;
        }

        .jhist-title-block .badge-role {
            display: inline-block;
            font-size: 0.6rem;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--primary);
            background: #ede9fe;
            padding: 3px 8px;
            border-radius: 20px;
            margin-bottom: 6px;
        }

        .jhist-title-block h2 {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
        }

        .jhist-title-block p {
            margin: 4px 0 0;
            font-size: 0.8rem;
            color: var(--gray);
        }

        /* ── TARJETA RESUMEN PERSONAL ────────────────── */
        .jhist-profile-bar {
            display: flex;
            align-items: center;
            gap: 14px;
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border-radius: 12px;
            padding: 14px 20px;
            margin-bottom: 22px;
            color: white;
        }

        .profile-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        .profile-info strong {
            display: block;
            font-size: 0.95rem;
            font-weight: 700;
        }

        .profile-info span {
            font-size: 0.75rem;
            opacity: .8;
        }

        .profile-pct {
            margin-left: auto;
            text-align: center;
        }

        .pct-circle {
            font-size: 1.6rem;
            font-weight: 900;
            line-height: 1;
        }

        .pct-label {
            font-size: 0.65rem;
            opacity: .8;
            display: block;
            letter-spacing: .5px;
        }

        /* ── FILTROS ─────────────────────────────────── */
        .jhist-filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 20px;
        }

        .filter-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--gray);
            margin-right: 4px;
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

        .fdivider {
            width: 1px;
            height: 20px;
            background: var(--border);
            margin: 0 4px;
        }

        .date-range-form {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .date-range-form input[type="date"] {
            padding: 4px 8px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.74rem;
            color: var(--dark);
            outline: none;
        }

        .date-range-form input[type="date"]:focus {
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
            background: #064e3b;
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
            background: #065f46;
        }

        /* ── ESTADÍSTICAS ────────────────────────────── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 22px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px 16px;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            border-radius: 10px 0 0 10px;
        }

        .stat-card.c-total::before {
            background: var(--primary);
        }

        .stat-card.c-ok::before {
            background: var(--success);
        }

        .stat-card.c-warn::before {
            background: var(--warning);
        }

        .stat-card.c-danger::before {
            background: var(--danger);
        }

        .stat-label {
            display: block;
            color: var(--gray);
            font-size: 0.6rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: .5px;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--dark);
        }

        .stat-value.ok {
            color: var(--success);
        }

        .stat-value.warn {
            color: var(--warning);
        }

        .stat-value.bad {
            color: var(--danger);
        }

        /* ── TABLA ───────────────────────────────────── */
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
            background: #fafbff;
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

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .jhist-filter-bar {
                flex-direction: column;
                align-items: flex-start;
            }

            .btn-export {
                margin-left: 0;
            }
        }
    </style>
</head>

<body class="attendance-page">
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="jhist-wrapper">

                <!-- Encabezado -->
                <div class="jhist-header">
                    <div class="jhist-title-block">
                        <span class="badge-role">Acceso Personal</span>
                        <h2>Mi Historial de Asistencia</h2>
                        <p>Visualiza y filtra tus propios registros de asistencia</p>
                    </div>
                </div>



                <!-- Barra de filtros SIN BUSCADOR -->
                <div class="jhist-filter-bar">
                    <span class="filter-label">Período:</span>
                    <?php 
                    $base_uri = "index.php?uri=asistencia/historialAsistenciaJefe";
                    ?>
                    <a href="<?= BASE_PATH ?><?= $base_uri ?>&range=week"
                        class="fbtn <?= $range === 'week' ? 'active' : '' ?>">Esta semana</a>
                    <a href="<?= BASE_PATH ?><?= $base_uri ?>&range=month"
                        class="fbtn <?= $range === 'month' ? 'active' : '' ?>">Este mes</a>

                    <div class="fdivider"></div>

                    <form class="date-range-form" id="dateFilterForm" method="GET" action="<?= BASE_PATH ?>index.php">
                        <input type="hidden" name="uri" value="asistencia/historialAsistenciaJefe">
                        <input type="date" name="from" id="dateFrom" value="<?= htmlspecialchars($from_show ?? '') ?>">
                        <span style="color:var(--gray);font-size:.75rem;">al</span>
                        <input type="date" name="to" id="dateTo" value="<?= htmlspecialchars($to_show ?? '') ?>">
                        <button type="submit" class="btn-filter-go">Filtrar</button>
                    </form>

                    <button class="btn-export" id="exportBtn">
                        <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                        </svg>
                        Exportar
                    </button>
                </div>

                <!-- Estadísticas -->
                <div class="stats-grid">
                    <div class="stat-card c-total">
                        <span class="stat-label">Total Registros</span>
                        <span class="stat-value"><?= $stats['total'] ?></span>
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

                <!-- Tabla -->
                <div class="table-container">
                    <table class="history-table" id="attendanceTable">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Proyecto</th>
                                <th>Turno</th>
                                <th>Hora Entrada</th>
                                <th>Hora Salida</th>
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
                                    <tr>
                                        <td><strong><?= date('d/m/Y', strtotime($reg['fecha'])) ?></strong></td>
                                        <td><?= htmlspecialchars($reg['nombre_proyecto'] ?? 'No asignado') ?></td>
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
                                    <td colspan="6">
                                        <span class="empty-icon">📋</span>
                                        No hay registros de asistencia en el período seleccionado.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div><!-- /.jhist-wrapper -->
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // --- Validación de fechas ---
            document.getElementById('dateFilterForm').addEventListener('submit', function (e) {
                const from = document.getElementById('dateFrom').value;
                const to = document.getElementById('dateTo').value;
                if (from && to && from > to) {
                    e.preventDefault();
                    alert('La fecha de inicio no puede ser mayor a la fecha final.');
                }
            });

            // --- Exportar Excel Profesional ---
            document.getElementById('exportBtn').addEventListener('click', function () {
                const table = document.getElementById('attendanceTable');
                if (!table) return;

                // Clonamos para manipular sin afectar la UI
                const tableClone = table.cloneNode(true);
                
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
                        <h2>Mi Reporte de Asistencia</h2>
                        <p>Generado el: ${new Date().toLocaleString()}</p>
                        ${tableClone.outerHTML}
                    </body>
                    </html>
                `;

                const blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'mi_asistencia_' + new Date().toISOString().slice(0, 10) + '.xls';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            });
        });
    </script>
</body>

</html>
