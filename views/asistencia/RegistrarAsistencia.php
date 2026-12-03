<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
use App\Middleware\AuthMiddleware;
use App\Controller\AsistenciaController;

// Verificar sesión y rol (Solo gerentes/jefes pueden registrar grupalmente)
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Administrador_Oficina']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header("Location: " . (defined('BASE_PATH') ? BASE_PATH : '') . "/login");
    exit;
}

// Cargar datos
$asistenciaCtrl = new AsistenciaController();
$datos = $asistenciaCtrl->datosRegistroGrupal($usuario);

$error = $datos['error'];
$personal = $datos['personal'];
$fecha = $datos['fecha'];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Grupal de Asistencia</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/asistencia.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --primary-blue: #1e3a8a;
            --green: #10b981;
            --green-light: #dcfce7;
            --yellow: #f59e0b;
            --yellow-light: #fef3c7;
            --red: #ef4444;
            --red-light: #fee2e2;
            --gray-text: #64748b;
            --border-soft: #f1f5f9;
        }

        .wrapper-grupal {
            max-width: 1000px;
            margin: 20px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .header-grupal {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-grupal h2 {
            margin: 0;
            color: var(--primary-blue);
            font-weight: 800;
        }

        /* Search & Filters */
        .search-container {
            position: relative;
            margin-bottom: 20px;
            max-width: 400px;
        }

        .search-container i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-text);
        }

        .search-input {
            width: 100%;
            padding: 10px 12px 10px 45px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.1);
        }

        /* Table Styles */
        .table-asistencia {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
        }

        .table-asistencia th {
            padding: 5px 15px;
            text-align: left;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-text);
            font-weight: 700;
        }

        .personal-row {
            background: white;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .personal-row td {
            padding: 15px;
            border-top: 1px solid var(--border-soft);
            border-bottom: 1px solid var(--border-soft);
        }

        .personal-row td:first-child {
            border-left: 1px solid var(--border-soft);
            border-radius: 10px 0 0 10px;
        }

        .personal-row td:last-child {
            border-right: 1px solid var(--border-soft);
            border-radius: 0 10px 10px 0;
        }

        /* User Info */
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            background: #e2e8f0;
        }

        .user-details h4 {
            margin: 0;
            font-size: 0.95rem;
            color: #1e293b;
            font-weight: 600;
        }

        .user-details span {
            font-size: 0.8rem;
            color: var(--gray-text);
        }

        /* Action Buttons */
        .actions-group {
            display: flex;
            gap: 10px;
        }

        .btn-status {
            padding: 8px 16px;
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            color: #475569;
        }

        .btn-status i { font-size: 1rem; }

        /* Status Colors */
        .btn-status.present:hover, .btn-status.present.active {
            background: var(--green); color: white; border-color: var(--green);
        }
        .btn-status.tardanza:hover, .btn-status.tardanza.active {
            background: var(--yellow); color: white; border-color: var(--yellow);
        }
        .btn-status.ausente:hover, .btn-status.ausente.active {
            background: var(--red); color: white; border-color: var(--red);
        }

        /* Row Highlighting */
        .personal-row.status-present { background-color: #f0fdf4; }
        .personal-row.status-late { background-color: #fffbeb; }
        .personal-row.status-absent { background-color: #fef2f2; }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--border-soft);
        }

        .pagination-info { font-size: 0.9rem; color: var(--gray-text); }

        .pagination-buttons { display: flex; gap: 10px; }

        .btn-nav {
            padding: 6px 12px;
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-nav:hover:not(:disabled) {
            background: var(--border-soft);
            border-color: #cbd5e1;
        }

        .btn-nav:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Sync Toast */
        .sync-indicator {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #1e293b;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 0.85rem;
            display: none;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.2);
            z-index: 1000;
        }
    </style>
</head>

<body class="attendance-page">
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="wrapper-grupal">
                <!-- Header -->
                <div class="header-grupal">
                    <div>
                        <span style="color: var(--gray-text); font-size: 0.8rem; font-weight:700; text-transform:uppercase;">Control de Asistencia de Personal</span>
                        <h2>Registro Diario</h2>
                    </div>
                    <div style="background: var(--light-blue); padding: 8px 15px; border-radius: 8px; color: var(--primary-blue); font-weight:700;">
                        <i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($fecha)) ?>
                    </div>
                </div>

                <!-- Buscador -->
                <div class="search-container">
                    <i class="bi bi-search"></i>
                    <input type="text" id="personalSearch" class="search-input" placeholder="Buscar por nombre, apellidos o DNI...">
                </div>

                <?php if ($error): ?>
                    <div style="background: #fef2f2; color: #b91c1c; padding: 20px; border-radius: 10px; border: 1px solid #fee2e2;">
                        <i class="bi bi-exclamation-octagon-fill"></i> <?= $error ?>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="table-asistencia">
                            <thead>
                                <tr>
                                    <th>Colaborador</th>
                                    <th>Identificación</th>
                                    <th>Estado de Asistencia</th>
                                </tr>
                            </thead>
                            <tbody id="personalTableBody">
                                <!-- Se rellena por JS -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    <div class="pagination-container">
                        <div class="pagination-info" id="paginationInfo">
                            Mostrando 0 de 0 colaboradores
                        </div>
                        <div class="pagination-buttons">
                            <button class="btn-nav" id="prevPage" onclick="changePage(-1)"><i class="bi bi-chevron-left"></i> Anterior</button>
                            <button class="btn-nav" id="nextPage" onclick="changePage(1)">Siguiente <i class="bi bi-chevron-right"></i></button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Indicador de Sincronización -->
    <div id="syncIndicator" class="sync-indicator">
        <div class="spinner-border spinner-border-sm" role="status" style="width: 15px; height: 15px; border-width: 2px;"></div>
        <span>Guardando en la nube...</span>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        // Datos crudos inyectados por PHP
        let allPersonal = <?= json_encode($personal) ?>;
        let filteredPersonal = [...allPersonal];
        
        // Configuración de Paginación
        const itemsPerPage = 20;
        let currentPage = 1;

        // Elementos DOM
        const tableBody = document.getElementById('personalTableBody');
        const searchInput = document.getElementById('personalSearch');
        const paginationInfo = document.getElementById('paginationInfo');
        const prevBtn = document.getElementById('prevPage');
        const nextBtn = document.getElementById('nextPage');
        const syncIndicator = document.getElementById('syncIndicator');

        const appPath = "<?= defined('BASE_PATH') ? BASE_PATH : '' ?>";

        function renderTable() {
            const start = (currentPage - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            const pageData = filteredPersonal.slice(start, end);

            tableBody.innerHTML = '';

            if (pageData.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="3" style="text-align:center; padding: 40px; color: var(--gray-text);">No se encontraron resultados para tu búsqueda.</td></tr>';
            }

            pageData.forEach(p => {
                const est = p.estado_asistencia;
                const rowClass = 
                    est === 'Puntual' || est === 'Justificada' ? 'status-present' :
                    est === 'Tardanza' ? 'status-late' :
                    est === 'Falta' ? 'status-absent' : '';

                const row = document.createElement('tr');
                row.className = `personal-row ${rowClass}`;
                row.id = `row-${p.id_usuario}`;

                row.innerHTML = `
                    <td>
                        <div class="user-info">
                            <img src="${p.foto_perfil ? appPath + 'public/Uploads/perfiles/' + p.foto_perfil : 'https://ui-avatars.com/api/?name=' + p.nombres + '+' + p.apellidos + '&background=random'}" class="avatar">
                            <div class="user-details">
                                <h4>${p.nombres} ${p.apellidos}</h4>
                                <span>${p.nombre_rol}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:700; color: #1e293b;">${p.dni}</div>
                    </td>
                    <td>
                        <div class="actions-group">
                            <button class="btn-status present ${ (est === 'Puntual' || est === 'Justificada') ? 'active' : '' }" 
                                onclick="saveAttendance(${p.id_usuario}, 'Puntual', this)">
                                <i class="bi bi-check-circle-fill"></i> Presente
                            </button>
                            <button class="btn-status tardanza ${ est === 'Tardanza' ? 'active' : '' }" 
                                onclick="saveAttendance(${p.id_usuario}, 'Tardanza', this)">
                                <i class="bi bi-clock-fill"></i> Tardanza
                            </button>
                            <button class="btn-status ausente ${ est === 'Falta' ? 'active' : '' }" 
                                onclick="saveAttendance(${p.id_usuario}, 'Falta', this)">
                                <i class="bi bi-x-circle-fill"></i> Falta
                            </button>
                        </div>
                    </td>
                `;
                tableBody.appendChild(row);
            });

            updatePaginationControls();
        }

        function updatePaginationControls() {
            const totalPages = Math.ceil(filteredPersonal.length / itemsPerPage);
            const total = filteredPersonal.length;
            const start = total > 0 ? (currentPage - 1) * itemsPerPage + 1 : 0;
            const end = Math.min(currentPage * itemsPerPage, total);

            paginationInfo.innerText = `Mostrando ${start} - ${end} de ${total} colaboradores`;
            
            prevBtn.disabled = currentPage === 1;
            nextBtn.disabled = currentPage === totalPages || totalPages === 0;
        }

        function changePage(direction) {
            currentPage += direction;
            renderTable();
            window.scrollTo({ top: 300, behavior: 'smooth' });
        }

        // Búsqueda en tiempo real
        searchInput.addEventListener('input', (e) => {
            const term = e.target.value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
            
            filteredPersonal = allPersonal.filter(p => {
                const fullName = `${p.nombres} ${p.apellidos}`.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
                return fullName.includes(term) || p.dni.includes(term);
            });

            currentPage = 1;
            renderTable();
        });

        async function saveAttendance(id_usuario, estado, btn) {
            // Mostrar indicador
            syncIndicator.style.display = 'flex';
            
            // Bloqueo temporal de botones de la fila
            const parentRow = btn.closest('.personal-row');
            const btns = parentRow.querySelectorAll('.btn-status');
            btns.forEach(b => b.disabled = true);

            try {
                const response = await fetch(`${appPath}index.php?uri=asistencia/guardarRegistroGrupal`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_usuario, estado })
                });

                const data = await response.json();

                    if (data.success) {
                    // Actualizar memoria local para que persista durante la sesión actual (filtros/paginación)
                    const user = allPersonal.find(u => u.id_usuario === id_usuario);
                    if(user) user.estado_asistencia = estado;

                    // Actualizar UI
                    btns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    parentRow.classList.remove('status-present', 'status-late', 'status-absent');
                    const rowClass = 
                        estado === 'Puntual' ? 'status-present' :
                        estado === 'Tardanza' ? 'status-late' :
                        estado === 'Falta' ? 'status-absent' : '';
                    if(rowClass) parentRow.classList.add(rowClass);

                    } else {
                    alert("Error al guardar: " + data.message);
                    }
            } catch (error) {
                console.error(error);
                    alert("Error de conexión al servidor.");
            } finally {
                syncIndicator.style.display = 'none';
                btns.forEach(b => b.disabled = false);
            }
        }

        // Inicialización
        renderTable();

    </script>
</body>

</html>
