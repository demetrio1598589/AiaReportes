<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controller/AsistenciaController.php';

use App\Middleware\AuthMiddleware;
use App\Controller\AsistenciaController;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Administrador_Oficina']);

$asistenciaController = new AsistenciaController();
$viewData = $asistenciaController->datosAsignacionHorario();

$sinAsignacion = $viewData['sinAsignacion'] ?? [];
$conAsignacion = $viewData['conAsignacion'] ?? [];
$catalogoHorarios = $viewData['horarios'] ?? [];
$catalogoProyectos = $viewData['proyectos'] ?? [];
$assetsPath = (defined('BASE_PATH') ? BASE_PATH : '') . '/Public';
$appPath = (defined('BASE_PATH') ? BASE_PATH : '');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión Avanzada de Personal | AIA</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4f46e5;
            --bg-body: #f1f5f9;
            --surface: #ffffff;
            --text-main: #1e293b;
        }

        .m-container {
            padding: 30px;
            max-width: 1400px;
            margin: 0 auto;
            font-family: 'Outfit', sans-serif;
        }

        /* Sistema de Pestañas */
        .tabs-header {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }

        .tab-btn {
            padding: 12px 24px;
            cursor: pointer;
            border: none;
            background: none;
            font-weight: 600;
            color: #64748b;
            border-bottom: 3px solid transparent;
            transition: 0.3s;
            font-family: 'Outfit', sans-serif;
            font-size: 0.95rem;
        }

        .tab-btn:hover {
            color: var(--primary);
        }

        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.4s;
        }

        .tab-content.active {
            display: block;
        }

        /* Barra de Búsqueda y Filtros */
        .filter-bar {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .search-input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            outline: none;
            font-family: 'Outfit', sans-serif;
            font-size: 0.9rem;
            transition: border 0.3s;
        }

        .search-input:focus {
            border-color: var(--primary);
        }

        /* Tabla y Diseño */
        .glass-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }

        .m-table {
            width: 100%;
            border-collapse: collapse;
        }

        .m-table th {
            background: #f8fafc;
            padding: 15px;
            text-align: left;
            font-size: 0.85rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .m-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .m-table tr:hover {
            background: #fafbff;
        }

        .user-row.hidden {
            display: none;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .badge-warning {
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fdba74;
        }

        .badge-success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #6ee7b7;
        }

        .badge-info {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #93c5fd;
        }

        .btn-action {
            padding: 8px 18px;
            cursor: pointer;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-family: 'Outfit', sans-serif;
            font-size: 0.85rem;
            transition: transform 0.2s, box-shadow 0.2s;
            color: white;
        }

        .btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-assign {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
        }

        .btn-update {
            background: linear-gradient(135deg, #10b981, #34d399);
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #94a3b8;
        }

        .empty-state .empty-icon {
            font-size: 3rem;
            margin-bottom: 10px;
        }

        .user-name {
            font-weight: 600;
            color: #1e293b;
        }

        .user-dni {
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .user-role {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 2px;
        }

        /* Toast de notificación */
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            padding: 15px 25px;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            z-index: 9999;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.4s ease;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            font-family: 'Outfit', sans-serif;
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .toast-success {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .toast-error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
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
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            font-size: 0.9rem;
            color: #64748b;
            transition: all 0.3s;
        }

        .page-btn:hover:not(:disabled) {
            border-color: var(--primary);
            color: var(--primary);
        }

        .page-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .page-info {
            font-size: 0.9rem;
            color: #64748b;
            margin: 0 10px;
            font-weight: 600;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="m-container">
                <header style="margin-bottom: 25px;">
                    <h1 style="font-weight: 800; margin: 0;">Panel de Control de Personal</h1>
                    <p style="color: #64748b; margin-top: 5px;">Administra asignaciones nuevas y cambios de
                        configuración.</p>
                </header>

                <div class="filter-bar">
                    <input type="text" id="globalSearch" class="search-input" placeholder="Buscar por Nombre o DNI..."
                        onkeyup="handleSearch()">
                </div>

                <div class="tabs-header">
                    <button class="tab-btn active" onclick="switchTab(event, 'tab-asignar')">Pendientes de
                        Asignación</button>
                    <button class="tab-btn" onclick="switchTab(event, 'tab-cambios')">Cambio de Horarios /
                        Proyectos</button>
                </div>

                <!-- TAB 1: Pendientes de Asignación (sin horario o sin proyecto) -->
                <div id="tab-asignar" class="tab-content active">
                    <div class="glass-card">
                        <?php if (empty($sinAsignacion)): ?>
                            <div class="empty-state">
                                <div class="empty-icon">🎉</div>
                                <h3>¡Todo en orden!</h3>
                                <p>Todos los colaboradores tienen horario y proyecto asignado.</p>
                            </div>
                        <?php else: ?>
                            <table class="m-table" id="table-asignar">
                                <thead>
                                    <tr>
                                        <th>Colaborador</th>
                                        <th>Rol</th>
                                        <th>Estado</th>
                                        <th>Horario</th>
                                        <th>Proyecto</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sinAsignacion as $c): ?>
                                        <tr class="user-row"
                                            data-search="<?= strtolower($c['nombres'] . ' ' . $c['apellidos'] . ' ' . $c['dni']) ?>">
                                            <td>
                                                <div class="user-name">
                                                    <a class="panel-link" href="<?= app_navigation_url('adminUsuarios/detalleUsuario', 'adminUsuarios/AsignacionHorario') ?>&amp;id=<?= (int) $c['id_usuario'] ?>">
                                                        <?= htmlspecialchars($c['nombres'] . ' ' . $c['apellidos'], ENT_QUOTES, 'UTF-8') ?>
                                                    </a>
                                                </div>
                                                <div class="user-dni">DNI: <?= htmlspecialchars($c['dni']) ?></div>
                                            </td>
                                            <td><span class="badge badge-info"><?= htmlspecialchars($c['nombre_rol']) ?></span>
                                            </td>
                                            <td>
                                                <?php
                                                $faltaH = ($c['tiene_horario'] == 0);
                                                $faltaP = ($c['tiene_proyecto'] == 0);
                                                if ($faltaH && $faltaP)
                                                    echo '<span class="badge badge-warning">Sin Horario ni Proyecto</span>';
                                                elseif ($faltaH)
                                                    echo '<span class="badge badge-warning">Sin Horario</span>';
                                                else
                                                    echo '<span class="badge badge-warning">Sin Proyecto</span>';
                                                ?>
                                            </td>
                                            <td>
                                                <select id="h_asig_<?= $c['id_usuario'] ?>" class="search-input"
                                                    style="min-width:140px;">
                                                    <option value="">-- Horario --</option>
                                                    <?php foreach ($catalogoHorarios as $h): ?>
                                                        <option value="<?= $h['id_tipo_horario'] ?>"
                                                            <?= (isset($c['id_horario_actual']) && $c['id_horario_actual'] == $h['id_tipo_horario']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($h['nombre']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <select id="p_asig_<?= $c['id_usuario'] ?>" class="search-input"
                                                    style="min-width:140px;">
                                                    <option value="">-- Proyecto --</option>
                                                    <?php foreach ($catalogoProyectos as $p): ?>
                                                        <option value="<?= $p['id_proyecto'] ?>" <?= (isset($c['id_proyecto_actual']) && $c['id_proyecto_actual'] == $p['id_proyecto']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($p['nombre_proyecto']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <button class="btn-action btn-assign"
                                                    onclick="saveAssignment(<?= $c['id_usuario'] ?>, 'asig')">Asignar</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 2: Cambio de Horarios/Proyectos (todos los que ya tienen ambos) -->
                <div id="tab-cambios" class="tab-content">
                    <div class="glass-card">
                        <?php if (empty($conAsignacion)): ?>
                            <div class="empty-state">
                                <div class="empty-icon">📋</div>
                                <h3>Sin registros</h3>
                                <p>Aún no hay colaboradores con horario y proyecto asignado.</p>
                            </div>
                        <?php else: ?>
                            <table class="m-table" id="table-cambios">
                                <thead>
                                    <tr>
                                        <th>Colaborador</th>
                                        <th>Rol</th>
                                        <th>Horario Actual</th>
                                        <th>Proyecto Actual</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($conAsignacion as $c): ?>
                                        <tr class="user-row"
                                            data-search="<?= strtolower($c['nombres'] . ' ' . $c['apellidos'] . ' ' . $c['dni']) ?>">
                                            <td>
                                                <div class="user-name">
                                                    <a class="panel-link" href="<?= app_navigation_url('adminUsuarios/detalleUsuario', 'adminUsuarios/AsignacionHorario') ?>&amp;id=<?= (int) $c['id_usuario'] ?>">
                                                        <?= htmlspecialchars($c['nombres'] . ' ' . $c['apellidos'], ENT_QUOTES, 'UTF-8') ?>
                                                    </a>
                                                </div>
                                                <div class="user-dni">DNI: <?= htmlspecialchars($c['dni']) ?></div>
                                            </td>
                                            <td><span class="badge badge-info"><?= htmlspecialchars($c['nombre_rol']) ?></span>
                                            </td>
                                            <td>
                                                <select id="h_cam_<?= $c['id_usuario'] ?>" class="search-input"
                                                    style="min-width:140px;">
                                                    <?php foreach ($catalogoHorarios as $h): ?>
                                                        <option value="<?= $h['id_tipo_horario'] ?>"
                                                            <?= ($c['id_horario_actual'] == $h['id_tipo_horario']) ? 'selected' : '' ?>><?= htmlspecialchars($h['nombre']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <select id="p_cam_<?= $c['id_usuario'] ?>" class="search-input"
                                                    style="min-width:140px;">
                                                    <?php foreach ($catalogoProyectos as $p): ?>
                                                        <option value="<?= $p['id_proyecto'] ?>"
                                                            <?= ($c['id_proyecto_actual'] == $p['id_proyecto']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($p['nombre_proyecto']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <button class="btn-action btn-update"
                                                    onclick="saveAssignment(<?= $c['id_usuario'] ?>, 'cam')">Actualizar</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Controles de Paginación -->
                <div class="pagination" id="paginationControls" style="display: none;">
                    <button class="page-btn" id="prevPage" onclick="changePage(-1)">Anterior</button>
                    <span class="page-info" id="pageInfo">Página 1</span>
                    <button class="page-btn" id="nextPage" onclick="changePage(1)">Siguiente</button>
                </div>

            </div>
        </main>
    </div>

    <!-- Toast de notificación -->
    <div id="toast" class="toast"></div>

    <script>
        // Toast de notificación
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast toast-' + type + ' show';
            setTimeout(() => toast.classList.remove('show'), 3500);
        }

        let currentPage = 1;
        const itemsPerPage = 20;

        // Cambiar entre pestañas
        function switchTab(evt, tabName) {
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            evt.currentTarget.classList.add('active');

            // Resetear búsqueda y paginación
            document.getElementById('globalSearch').value = '';
            currentPage = 1;
            renderPagination();
        }

        function handleSearch() {
            currentPage = 1;
            renderPagination();
        }

        function renderPagination() {
            const query = document.getElementById('globalSearch').value.toLowerCase();
            const activeTab = document.querySelector('.tab-content.active');
            if (!activeTab) return;

            const rows = Array.from(activeTab.querySelectorAll('.user-row'));

            // Filtrar filas según la búsqueda
            const filteredRows = rows.filter(row => {
                const text = row.getAttribute('data-search');
                return text.includes(query);
            });

            const totalPages = Math.ceil(filteredRows.length / itemsPerPage) || 1;

            if (currentPage < 1) currentPage = 1;
            if (currentPage > totalPages) currentPage = totalPages;

            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;

            // Ocultar todo
            rows.forEach(row => row.classList.add('hidden'));

            // Mostrar sólo la página actual
            filteredRows.slice(startIndex, endIndex).forEach(row => {
                row.classList.remove('hidden');
            });

            // Actualizar controles de paginación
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

        // Guardado Genérico (Horario + Proyecto)
        async function saveAssignment(userId, mode) {
            const hSelect = document.getElementById(`h_${mode}_${userId}`);
            const pSelect = document.getElementById(`p_${mode}_${userId}`);

            const hVal = hSelect ? hSelect.value : '';
            const pVal = pSelect ? pSelect.value : '';

            if (!hVal || !pVal) {
                showToast('⚠️ Seleccione horario y proyecto antes de continuar.', 'error');
                return;
            }

            if (!confirm('¿Desea procesar los cambios para este colaborador?')) return;

            try {
                // Asignar Horario
                const resH = await fetch('<?= $appPath ?>index.php?uri=asistencia/asignarHorario', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_usuario: userId, id_horario: hVal })
                });
                const dataH = await resH.json();

                if (!dataH.success) {
                    showToast('❌ Error en horario: ' + dataH.message, 'error');
                    return;
                }

                // Asignar Proyecto
                const resP = await fetch('<?= $appPath ?>index.php?uri=asistencia/asignarProyecto', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_usuario: userId, id_proyecto: pVal })
                });
                const dataP = await resP.json();

                if (!dataP.success) {
                    showToast('❌ Error en proyecto: ' + dataP.message, 'error');
                    return;
                }

                showToast('✅ Asignación actualizada correctamente.');
                setTimeout(() => location.reload(), 1500);

            } catch (e) {
                showToast('❌ Error de conexión con el servidor.', 'error');
                console.error(e);
            }
        }

        // Inicializar paginación al cargar
        document.addEventListener('DOMContentLoaded', renderPagination);
    </script>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
