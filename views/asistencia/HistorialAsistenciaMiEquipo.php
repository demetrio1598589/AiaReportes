<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Controller\AsistenciaController;

// 1. Verificación de Seguridad
AuthMiddleware::checkRole([
    'Admin',
    'Gerente_General',
    'Jefe_Proyectos',
    'Residente_Obra',
    'Supervisor_Campo',
    'Ingeniero',
    'Supervisor',
    'Administrador_Oficina'
]);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header("Location: /login");
    exit;
}

// 2. Lógica del Controlador para el Historial
$asistenciaCtrl = new AsistenciaController();

// Capturamos los parámetros de la URL para la búsqueda
$dni = $_GET['dni'] ?? null;
$range = $_GET['range'] ?? null;
$from = $_GET['from'] ?? null;
$to = $_GET['to'] ?? null;

// Obtener los datos estructurados del Backend FORZANDO EL MODO EQUIPO
$parametros = [
    'dni' => $dni,
    'range' => $range,
    'from' => $from,
    'to' => $to,
    'modo' => 'equipo' // HARDCODEADO por seguridad: Fuerza "obtenerPersonalPorProyecto" filtrado en Controller
];
$data = $asistenciaCtrl->obtenerDatosHistorial($parametros, $usuario);

$registros = $data['registros'] ?? [];
$stats = $data['stats'] ?? ['total' => 0, 'puntuales' => 0, 'tardanzas' => 0, 'faltas' => 0];
$rol_viewer = $data['rol_viewer'] ?? 'Empleado';

// Mostramos en la UI lo que se usó realmente como filtro de fechas
$from_show = $data['filtros']['desde'] ?? $from;
$to_show = $data['filtros']['hasta'] ?? $to;
$modo_efectivo = $data['modo_efectivo'] ?? 'mis';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Asistencia - Sistema</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/asistencia.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
</head>

<body class="attendance-page">
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="attendance-history-wrapper">
                <div class="history-header">
                    <div class="title-section">
                        <span class="label">REPORTE DE EQUIPO</span>
                        <h2>Historial de Mi Equipo</h2>
                    </div>

                    <?php if ($modo_efectivo !== 'mis'): ?>
                        <form action="<?= BASE_PATH ?>index.php" method="GET" class="search-dni-form" id="searchForm">
                            <input type="hidden" name="uri" value="asistencia/HistorialAsistenciaMiEquipo">
                            <div class="input-group">
                                <input type="text" name="dni" id="dniInput" placeholder="Buscar DNI o Nombre..."
                                    value="<?= htmlspecialchars($dni ?? '') ?>">
                                <button type="submit" class="btn-search">
                                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="filter-bar">
                    <div class="filter-options">
                        <?php 
                        $base_uri = "index.php?uri=asistencia/HistorialAsistenciaMiEquipo";
                        ?>
                        <a href="<?= BASE_PATH ?><?= $base_uri ?>&range=week" class="filter-btn <?= $range == 'week' ? 'active' : '' ?>">Esta Semana</a>
                        <a href="<?= BASE_PATH ?><?= $base_uri ?>&range=month" class="filter-btn <?= $range == 'month' ? 'active' : '' ?>">Este Mes</a>

                        <form action="<?= BASE_PATH ?>index.php" method="GET" class="date-range-form" id="dateFilterForm">
                            <input type="hidden" name="uri" value="asistencia/HistorialAsistenciaMiEquipo">
                            <input type="date" name="from" id="dateFrom"
                                value="<?= htmlspecialchars($from_show ?? '') ?>">
                            <span>al</span>
                            <input type="date" name="to" id="dateTo" value="<?= htmlspecialchars($to_show ?? '') ?>">
                            <button type="submit" class="btn-filter-go">Filtrar</button>
                        </form>
                    </div>
                    <button class="btn-export" id="exportBtn">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                        </svg>
                        Exportar
                    </button>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <span class="stat-label">Total Registros</span>
                        <span class="stat-value"><?= $stats['total'] ?></span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Puntuales</span>
                        <span class="stat-value success"><?= $stats['puntuales'] ?></span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Tardanzas</span>
                        <span class="stat-value warning"><?= $stats['tardanzas'] ?></span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Faltas</span>
                        <span class="stat-value danger"><?= $stats['faltas'] ?></span>
                    </div>
                </div>

                <div class="table-container">
                    <table class="history-table" id="attendanceTable">
                        <thead>
                            <tr>
                                <th>Empleado</th>
                                <th>DNI</th>
                                <th>Proyecto</th>
                                <th>Fecha</th>
                                <th>Turno</th>
                                <th>Entrada</th>
                                <th>Salida</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($registros)): ?>
                                <?php foreach ($registros as $reg): ?>
                                    <tr class="history-row">
                                        <td>
                                            <div class="user-info">
                                                <strong><?= htmlspecialchars($reg['nombres'] . ' ' . $reg['apellidos']) ?></strong>
                                                <span><?= htmlspecialchars($reg['nombre_rol'] ?? 'Personal') ?></span>
                                            </div>
                                        </td>
                                        <td class="col-dni"><?= $reg['dni'] ?></td>
                                        <td><span
                                                style="font-size:0.75rem; color:#475569; font-weight:600;"><?= htmlspecialchars($reg['nombre_proyecto'] ?? 'No Asignado') ?></span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($reg['fecha'])) ?></td>
                                        <td><?= $reg['nombre_turno'] ?></td>
                                        <td><?= $reg['hora_entrada'] ?></td>
                                        <td><?= $reg['hora_salida'] ?? '--:--:--' ?></td>
                                        <td>
                                            <span
                                                class="badge <?= strtolower($reg['estado_asistencia']) == 'puntual' ? 'success' : 'warning' ?>">
                                                <?= $reg['estado_asistencia'] ?>
                                            </span>
                                        </td>
                                        <td><button class="btn-view" onclick="verDetalle('<?= $reg['dni'] ?>')">Ver</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align:center; padding: 30px; color: #94a3b8;">No hay
                                        registros para mostrar.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Controles de Paginación -->
                <div class="pagination" id="paginationControls" style="display: none;">
                    <button class="page-btn" id="prevPage" onclick="changePage(-1)">Anterior</button>
                    <span class="page-info" id="pageInfo">Página 1</span>
                    <button class="page-btn" id="nextPage" onclick="changePage(1)">Siguiente</button>
                </div>
            </div>

            <style>
                /* (Mantiene tus estilos originales intactos) */
                :root {
                    --primary: #2563eb;
                    --success: #10b981;
                    --warning: #f59e0b;
                    --danger: #ef4444;
                    --dark: #0f172a;
                    --gray: #64748b;
                    --bg-light: #f8fafc;
                    --border: #e2e8f0;
                }

                .attendance-history-wrapper {
                    padding: 15px;
                    max-width: 1200px;
                    margin: 0 auto;
                    font-family: sans-serif;
                }

                .history-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: flex-end;
                    margin-bottom: 20px;
                }

                .label {
                    font-size: 0.65rem;
                    font-weight: 800;
                    color: var(--primary);
                    letter-spacing: 1px;
                }

                .history-header h2 {
                    font-size: 1.4rem;
                    color: var(--dark);
                    margin: 4px 0 0 0;
                }

                .search-dni-form .input-group {
                    display: flex;
                    background: white;
                    border: 1px solid var(--border);
                    border-radius: 6px;
                    padding: 2px;
                }

                .search-dni-form input {
                    border: none;
                    padding: 8px;
                    outline: none;
                    font-size: 0.85rem;
                    width: 160px;
                }

                .btn-search {
                    background: var(--dark);
                    color: white;
                    border: none;
                    padding: 5px 12px;
                    border-radius: 4px;
                    cursor: pointer;
                }

                .filter-bar {
                    display: flex;
                    justify-content: space-between;
                    background: white;
                    padding: 10px;
                    border: 1px solid var(--border);
                    border-radius: 8px;
                    margin-bottom: 20px;
                }

                .filter-options {
                    display: flex;
                    gap: 8px;
                    align-items: center;
                }

                .filter-btn {
                    padding: 6px 12px;
                    border-radius: 5px;
                    border: 1px solid var(--border);
                    text-decoration: none;
                    color: var(--gray);
                    font-size: 0.75rem;
                    font-weight: 600;
                }

                .filter-btn.active {
                    background: var(--primary);
                    color: white;
                    border-color: var(--primary);
                }

                .date-range-form {
                    display: flex;
                    gap: 5px;
                    align-items: center;
                    margin-left: 10px;
                }

                .date-range-form input {
                    padding: 4px;
                    border: 1px solid var(--border);
                    border-radius: 4px;
                    font-size: 0.75rem;
                }

                .btn-filter-go {
                    background: var(--primary);
                    color: white;
                    border: none;
                    padding: 5px 10px;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 0.75rem;
                }

                .btn-export {
                    background: #15803d;
                    color: white;
                    border: none;
                    padding: 8px 15px;
                    border-radius: 6px;
                    font-size: 0.75rem;
                    font-weight: 700;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    gap: 5px;
                }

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

                .stat-value.success {
                    color: var(--success);
                }

                .stat-value.warning {
                    color: var(--warning);
                }

                .stat-value.danger {
                    color: var(--danger);
                }

                .table-container {
                    background: white;
                    border: 1px solid var(--border);
                    border-radius: 8px;
                    overflow: hidden;
                }

                .history-table {
                    width: 100%;
                    border-collapse: collapse;
                    text-align: left;
                }

                .history-table th {
                    background: var(--bg-light);
                    padding: 12px;
                    color: var(--gray);
                    font-size: 0.7rem;
                    text-transform: uppercase;
                    border-bottom: 1px solid var(--border);
                }

                .history-table td {
                    padding: 12px;
                    border-bottom: 1px solid var(--border);
                    font-size: 0.8rem;
                }

                .badge {
                    padding: 3px 7px;
                    border-radius: 4px;
                    font-size: 0.65rem;
                    font-weight: 700;
                }

                .badge.success {
                    background: #dcfce7;
                    color: #166534;
                }

                .badge.warning {
                    background: #fef3c7;
                    color: #92400e;
                }

                .btn-view {
                    background: #f1f5f9;
                    border: 1px solid var(--border);
                    padding: 4px 10px;
                    border-radius: 4px;
                    cursor: pointer;
                    color: var(--gray);
                    transition: 0.2s;
                }

                .btn-view:hover {
                    background: var(--primary);
                    color: white;
                    border-color: var(--primary);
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

                .history-row.hidden {
                    display: none;
                }
            </style>

            <script>
                let currentPage = 1;
                const itemsPerPage = 20;

                function renderPagination() {
                    const attendanceTable = document.getElementById('attendanceTable');
                    if (!attendanceTable) return;

                    const tbody = attendanceTable.querySelector('tbody');
                    const allRows = Array.from(tbody.querySelectorAll('tr.history-row'));
                    if (allRows.length === 0) return;

                    const dniInput = document.getElementById('dniInput');
                    const query = dniInput ? dniInput.value.toLowerCase() : '';

                    // Filter rows
                    const filteredRows = allRows.filter(row => {
                        const text = row.textContent.toLowerCase();
                        return text.includes(query);
                    });

                    const totalPages = Math.ceil(filteredRows.length / itemsPerPage) || 1;

                    if (currentPage < 1) currentPage = 1;
                    if (currentPage > totalPages) currentPage = totalPages;

                    const startIndex = (currentPage - 1) * itemsPerPage;
                    const endIndex = startIndex + itemsPerPage;

                    // Hide all
                    allRows.forEach(row => row.classList.add('hidden'));

                    // Show current page
                    filteredRows.slice(startIndex, endIndex).forEach(row => {
                        row.classList.remove('hidden');
                    });

                    // Update UI Pagination Controls
                    const paginationEl = document.getElementById('paginationControls');
                    if (filteredRows.length === 0) {
                        paginationEl.style.display = 'none';
                    } else {
                        paginationEl.style.display = 'flex';
                        document.getElementById('pageInfo').innerText = `Página ${currentPage} de ${totalPages}`;
                        document.getElementById('prevPage').disabled = currentPage === 1;
                        document.getElementById('nextPage').disabled = currentPage === totalPages;
                    }
                }

                function changePage(direction) {
                    currentPage += direction;
                    renderPagination();
                }

                document.addEventListener('DOMContentLoaded', function () {
                    const dniInput = document.getElementById('dniInput');
                    const attendanceTable = document.getElementById('attendanceTable');
                    const exportBtn = document.getElementById('exportBtn');

                    // 1. Inicializar Paginación
                    renderPagination();

                    // 2. Filtrado en tiempo real reactivando paginación
                    if (dniInput) {
                        dniInput.addEventListener('input', function () {
                            currentPage = 1; // reset page
                            renderPagination();
                        });
                    }

                    // 2. Validación de Fechas antes de filtrar
                    document.getElementById('dateFilterForm').addEventListener('submit', function (e) {
                        const from = document.getElementById('dateFrom').value;
                        const to = document.getElementById('dateTo').value;

                        if (from && to && from > to) {
                            e.preventDefault();
                            alert("La fecha de inicio no puede ser mayor a la fecha final.");
                        }
                    });

                    // 3. Funcionalidad de Exportar (Excel Profesional)
                    exportBtn.addEventListener('click', function () {
                        const table = document.getElementById('attendanceTable');
                        if (!table) return;

                        // Clonamos para manipular sin afectar la UI
                        const tableClone = table.cloneNode(true);
                        
                        // Eliminar columna de Acción de cada fila si existe
                        tableClone.querySelectorAll('tr').forEach(tr => {
                            const lastCol = tr.lastElementChild;
                            if (lastCol && (lastCol.tagName === 'TH' || lastCol.querySelector('button') || lastCol.innerText === 'Acción')) {
                                tr.removeChild(lastCol);
                            }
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
                                    .success { color: #166534; background-color: #dcfce7; }
                                    .warning { color: #92400e; background-color: #fef3c7; }
                                    .danger { color: #991b1b; background-color: #fee2e2; }
                                    tr:nth-child(even) { background-color: #f8fafc; }
                                </style>
                            </head>
                            <body>
                                <h2>Reporte de Asistencia de Equipo</h2>
                                <p>Generado el: ${new Date().toLocaleString()}</p>
                                ${tableClone.outerHTML}
                            </body>
                            </html>
                        `;

                        const blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = 'reporte_asistencia_equipo_' + new Date().toISOString().slice(0, 10) + '.xls';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        URL.revokeObjectURL(url);
                    });
                });

                // 4. Acción del botón "Ver" detalle
                function verDetalle(dni) {
                    console.log("Consultando detalles para el DNI: " + dni);
                    // Aquí puedes abrir un modal o redirigir:
                    // window.location.href = 'detalle_empleado.php?dni=' + dni;
                    alert("Abriendo expediente del empleado con DNI: " + dni);
                }
            </script>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
