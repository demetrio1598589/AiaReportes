<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controller/AsistenciaController.php';

use App\Middleware\AuthMiddleware;
use App\Controller\AsistenciaController;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);
$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header("Location: /login");
    exit;
}

$asistenciaCtrl = new AsistenciaController();
$data = $asistenciaCtrl->gestionJustificaciones($usuario, $_GET);
$rol_viewer = $data['rol'];
$base_uri_j = "index.php?uri=asistencia/justificarAsistencia";
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centro de Justificaciones - Sistema</title>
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
            <div class="management-container">
                <!-- IF EVALUADOR SWITCH -->
                <?php if (!empty($data['es_evaluador']) && !empty($data['puede_justificar_propio'])): ?>
                    <nav class="filter-nav" style="justify-content: center; margin-bottom: 25px; border-bottom: none;">
                        <div class="status-tabs"
                            styl="display: flex; gap: 5px; background: #f1f5f9; padding: 5px; border-radius: 8px;">
                            <a href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?><?= $base_uri_j ?>&modo=mis" class="tab-item <?= $data['modo_vista'] === 'mis' ? 'active' : '' ?>"
                                style="border-radius: 6px; <?= $data['modo_vista'] === 'mis' ? 'background:white; box-shadow:0 2px 4px rgba(0,0,0,0.05);' : '' ?>">👤
                                Mis Justificaciones</a>
                            <a href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?><?= $base_uri_j ?>&modo=aprobaciones"
                                class="tab-item <?= $data['modo_vista'] === 'aprobaciones' ? 'active' : '' ?>"
                                style="border-radius: 6px; <?= $data['modo_vista'] === 'aprobaciones' ? 'background:white; box-shadow:0 2px 4px rgba(0,0,0,0.05);' : '' ?>">📋
                                Centro de Aprobaciones</a>
                        </div>
                    </nav>
                <?php endif; ?>

                <!-- IF VISTA: MIS JUSTIFICACIONES -->
                <?php if ($data['modo_vista'] === 'mis'): ?>
                    <header class="module-header">
                        <div class="info">
                            <span class="badge-accent">Mi Perfil</span>
                            <h1>Mis Justificaciones</h1>
                            <p>Envía sustentos por tardanzas o inasistencias.</p>
                        </div>
                    </header>

                    <div class="employee-stack">
                        <!-- Formulario de Subida (Solo si hay faltas) -->
                        <?php if (!empty($data['faltas_tardanzas'])): ?>
                            <div class="card-form">
                                <h3>Subir Nueva Justificación</h3>
                                <form id="formJustificar" enctype="multipart/form-data">
                                    <div class="form-group">
                                        <label>Selecciona la Asistencia a justificar:</label>
                                        <select name="id_asistencia" required class="form-control">
                                            <option value="">-- Elige un registro (Falta o Tardanza) --</option>
                                            <?php foreach ($data['faltas_tardanzas'] as $ft): ?>
                                                <option value="<?= $ft['id_asistencia'] ?>">
                                                    <?= date('d/m/Y', strtotime($ft['fecha'])) ?> - <?= $ft['estado_asistencia'] ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Motivo o Sustento de la Ausencia:</label>
                                        <textarea name="motivo" rows="4" required class="form-control"
                                            placeholder="Escribe aquí las razones de la inasistencia o tardanza..."></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label>Evidencia (Foto o PDF):</label>
                                        <input type="file" name="evidencia" required class="form-control" accept="image/*,.pdf">
                                    </div>
                                    <button type="submit" class="btn-primary-form">Enviar Solicitud</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="card-form"
                                style="text-align: center; padding: 40px 20px; background: #f0fdf4; border-color: #bbf7d0;">
                                <h3 style="color: #166534; border: none; margin-bottom: 5px; font-size: 1.4rem;">🎉 ¡Excelente
                                    Asistencia!</h3>
                                <p style="color: #15803d; margin: 0; font-size: 0.95rem;">No cuentas con ninguna falta ni
                                    tardanza pendiente de justificar en tu historial.</p>
                            </div>
                        <?php endif; ?>

                        <!-- Lista de solicitudes -->
                        <div class="card-table">
                            <h3 style="padding: 15px; margin: 0; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                Solicitudes Guardadas</h3>
                            <table class="pro-table">
                                <thead>
                                    <tr>
                                        <th>Fecha del Suceso</th>
                                        <th>Incidencia</th>
                                        <th>Enviado el</th>
                                        <th>Estado de Solicitud</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data['mis_justificaciones'] as $mj): ?>
                                        <tr id="justificacion-<?= (int) $mj['id_justificacion'] ?>">
                                            <td><?= date('d/m/Y', strtotime($mj['fecha_falta'])) ?></td>
                                            <td><span class="indicator-tag red"><?= $mj['estado_falta'] ?></span></td>
                                            <td><?= date('d/m/Y', strtotime($mj['fecha_solicitud'])) ?></td>
                                            <td>
                                                <span class="status-pill status-<?= strtolower($mj['estado_aprobacion']) ?>">
                                                    <?= $mj['estado_aprobacion'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($data['mis_justificaciones'])): ?>
                                        <tr>
                                            <td colspan="4" style="text-align:center; padding: 20px;">No has enviado
                                                justificaciones.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- END IF MODO MIS -->

                    <!-- IF VISTA: CENTRO DE APROBACIONES -->
                <?php else: ?>
                    <header class="module-header">
                        <div class="info">
                            <span class="badge-accent">Evaluación y Control</span>
                            <h1>Centro de Aprobaciones</h1>
                            <p>Evaluación de incidencias y permisos de personal a cargo.</p>
                        </div>
                    </header>

                    <nav class="filter-nav">
                        <div class="status-tabs">
                            <?php 
                            $approval_uri = "index.php?uri=asistencia/justificarAsistencia&modo=aprobaciones";
                            ?>
                            <a href="<?= BASE_PATH ?><?= $approval_uri ?>&status=Pendientes"
                                class="tab-item <?= $data['filtro_actual'] == 'Pendientes' ? 'active' : '' ?>">Nuevas
                                (Pendientes)</a>
                            <a href="<?= BASE_PATH ?><?= $approval_uri ?>&status=En Revisión"
                                class="tab-item <?= $data['filtro_actual'] == 'En Revisión' ? 'active' : '' ?>">Pospuestos
                                (En
                                Revisión)</a>
                            <a href="<?= BASE_PATH ?><?= $approval_uri ?>&status=Finalizados"
                                class="tab-item <?= $data['filtro_actual'] == 'Finalizados' ? 'active' : '' ?>">Finalizados</a>
                        </div>
                    </nav>

                    <div class="card-table">
                        <table class="pro-table" id="justificationTable">
                            <thead>
                                <tr>
                                    <th>Colaborador</th>
                                    <th>Incidencia</th>
                                    <th>Fecha de Falta</th>
                                    <th>Sustento Empleado</th>
                                    <th>Estado</th>
                                    <th class="text-right">Decisión</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data['expedientes'] as $exp): ?>
                                    <tr id="justificacion-<?= (int) $exp['id_justificacion'] ?>">
                                        <td>
                                            <div class="profile-cell">
                                                <div>
                                                    <strong><?= htmlspecialchars($exp['nombres'] . ' ' . $exp['apellidos']) ?></strong>
                                                    <small style="display: block; color: #64748b;">DNI: <?= $exp['dni'] ?> |
                                                        <?= $exp['nombre_proyecto'] ?? 'Grl' ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="indicator-tag red"><?= $exp['estado_falta'] ?></span></td>
                                        <td>
                                            <div class="date-cell">
                                                <span><?= date('d/m/Y', strtotime($exp['fecha_falta'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="brief-text" title="<?= htmlspecialchars($exp['motivo']) ?>">
                                                <?= mb_strimwidth($exp['motivo'], 0, 35, '...') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="status-pill status-<?= strtolower($exp['estado_aprobacion']) ?>">
                                                <?= $exp['estado_aprobacion'] ?>
                                            </div>
                                        </td>
                                        <td class="text-right">
                                            <button class="btn-eval"
                                                onclick="abrirModal(<?= $exp['id_justificacion'] ?>, '<?= htmlspecialchars(addslashes($exp['nombres'] . ' ' . $exp['apellidos'])) ?>', '<?= htmlspecialchars(addslashes($exp['motivo'])) ?>', '<?= defined('BASE_PATH') ? BASE_PATH : '' ?>Public<?= $exp['evidencia_ruta'] ?>')">
                                                📄 Evaluar Expediente
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($data['expedientes'])): ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center; padding:30px;">No hay expedientes en esta
                                            categoría.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Modal de Evaluación -->
                    <div id="evalModal" class="modal-overlay" style="display:none;">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h3>Gestión de Evidencia Adjunta</h3>
                                <button class="btn-close" onclick="cerrarModal()">×</button>
                            </div>
                            <div class="modal-body">
                                <h4 id="modNombre" style="margin-bottom: 5px; color:#1e293b;">Funcionario</h4>
                                <p id="modMotivo"
                                    style="color: #64748b; font-size: 0.95rem; margin-bottom: 20px; border-left: 3px solid #2563eb; padding-left: 10px;">
                                    Motivo textulario</p>

                                <div class="doc-viewer"
                                    style="text-align:center; background:#f8fafc; padding: 10px; border:1px solid #e2e8f0; border-radius:8px;">
                                    <img id="modEvidencia" src=""
                                        style="max-width: 100%; max-height: 400px; display: none; margin: 0 auto; object-fit: contain;"
                                        alt="Evidencia Médica o Sustento" />
                                    <iframe id="modPdf" src=""
                                        style="width: 100%; height: 400px; display: none; border:none;"></iframe>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <input type="hidden" id="modIdJustificacion">
                                <button class="btn-action bg-red" onclick="enviarDecision('Rechazado')">❌ Rechazar</button>
                                <button class="btn-action bg-yellow" onclick="enviarDecision('Pospuesto')">⏳ Posponer
                                    Revisión</button>
                                <button class="btn-action bg-green" onclick="enviarDecision('Aprobado')">✅ Aprobar
                                    Definitivo</button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <style>
                .management-container {
                    padding: 30px;
                    background: #fdfdfd;
                    font-family: sans-serif;
                }

                .module-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 25px;
                }

                .badge-accent {
                    background: #e0e7ff;
                    color: #4338ca;
                    padding: 4px 10px;
                    border-radius: 20px;
                    font-size: 0.7rem;
                    font-weight: 700;
                    text-transform: uppercase;
                }

                .module-header h1 {
                    font-size: 1.6rem;
                    color: #1e293b;
                    margin: 8px 0;
                }

                .employee-stack {
                    display: flex;
                    flex-direction: column;
                    gap: 30px;
                }

                .card-form {
                    background: white;
                    padding: 25px;
                    border-radius: 10px;
                    border: 1px solid #e2e8f0;
                    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
                    width: 100%;
                    box-sizing: border-box;
                }

                .card-form h3 {
                    margin-top: 0;
                    color: #1e293b;
                    border-bottom: 2px solid #f1f5f9;
                    padding-bottom: 10px;
                    margin-bottom: 20px;
                }

                .form-group {
                    margin-bottom: 15px;
                }

                .form-group label {
                    display: block;
                    font-size: 0.85rem;
                    color: #475569;
                    margin-bottom: 7px;
                    font-weight: 600;
                }

                .form-control {
                    width: 100%;
                    padding: 10px;
                    border: 1px solid #cbd5e1;
                    border-radius: 6px;
                    box-sizing: border-box;
                    font-size: 0.9rem;
                    font-family: inherit;
                }

                .form-control:focus {
                    outline: none;
                    border-color: #2563eb;
                }

                .btn-primary-form {
                    background: #2563eb;
                    color: white;
                    border: none;
                    padding: 12px 15px;
                    border-radius: 6px;
                    cursor: pointer;
                    font-weight: 600;
                    width: 100%;
                    transition: 0.2s;
                }

                .btn-primary-form:hover {
                    background: #1d4ed8;
                }

                .card-table {
                    background: white;
                    border-radius: 12px;
                    border: 1px solid #e2e8f0;
                    overflow: hidden;
                    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
                }

                .card-table h3 {
                    font-size: 1.1rem;
                    color: #334155;
                }

                .pro-table {
                    width: 100%;
                    border-collapse: collapse;
                }

                .pro-table th {
                    background: #f8fafc;
                    padding: 15px;
                    text-align: left;
                    font-size: 0.75rem;
                    color: #475569;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }

                .pro-table td {
                    padding: 15px;
                    border-bottom: 1px solid #f1f5f9;
                    font-size: 0.85rem;
                    vertical-align: middle;
                }

                .filter-nav {
                    display: flex;
                    margin-bottom: 20px;
                    border-bottom: 2px solid #f1f5f9;
                }

                .status-tabs a {
                    padding: 10px 15px;
                    text-decoration: none;
                    color: #64748b;
                    font-weight: 600;
                    position: relative;
                }

                .status-tabs a.active {
                    color: #2563eb;
                }

                .status-tabs a.active::after {
                    content: '';
                    position: absolute;
                    bottom: -2px;
                    left: 0;
                    width: 100%;
                    height: 2px;
                    background: #2563eb;
                }

                .status-pill {
                    padding: 5px 12px;
                    border-radius: 20px;
                    font-size: 0.75rem;
                    font-weight: 700;
                    display: inline-block;
                }

                .status-pendiente,
                .status-pospuesto {
                    background: #fef3c7;
                    color: #92400e;
                }

                .status-aprobado {
                    background: #dcfce7;
                    color: #166534;
                }

                .status-rechazado {
                    background: #fee2e2;
                    color: #991b1b;
                }

                .indicator-tag {
                    padding: 4px 10px;
                    border-radius: 6px;
                    font-size: 0.7rem;
                    font-weight: 700;
                }

                .indicator-tag.red {
                    background: #fef2f2;
                    color: #991b1b;
                    border: 1px solid #fca5a5;
                }

                /* MODAL STYLES */
                .modal-overlay {
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(15, 23, 42, 0.75);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 9999;
                    backdrop-filter: blur(2px);
                }

                .modal-content {
                    background: white;
                    width: 95%;
                    max-width: 650px;
                    border-radius: 12px;
                    overflow: hidden;
                    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
                    display: flex;
                    flex-direction: column;
                    max-height: 90vh;
                }

                .modal-header {
                    padding: 18px 24px;
                    background: white;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    border-bottom: 1px solid #e2e8f0;
                }

                .modal-header h3 {
                    margin: 0;
                    font-size: 1.25rem;
                    color: #0f172a;
                }

                .btn-close {
                    background: #f1f5f9;
                    border: none;
                    font-size: 1.2rem;
                    cursor: pointer;
                    color: #475569;
                    width: 32px;
                    height: 32px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    transition: 0.2s;
                }

                .btn-close:hover {
                    background: #e2e8f0;
                    color: #0f172a;
                }

                .modal-body {
                    padding: 24px;
                    overflow-y: auto;
                    flex: 1;
                }

                .modal-footer {
                    padding: 18px 24px;
                    background: #f8fafc;
                    display: flex;
                    justify-content: flex-end;
                    gap: 12px;
                    border-top: 1px solid #e2e8f0;
                }

                .btn-eval {
                    background: #f1f5f9;
                    color: #334155;
                    padding: 8px 14px;
                    border: 1px solid #cbd5e1;
                    border-radius: 6px;
                    cursor: pointer;
                    font-size: 0.8rem;
                    font-weight: 600;
                    transition: 0.2s;
                }

                .btn-eval:hover {
                    background: #2563eb;
                    color: white;
                    border-color: #2563eb;
                }

                .btn-action {
                    padding: 10px 16px;
                    border: none;
                    border-radius: 6px;
                    font-weight: 600;
                    color: white;
                    cursor: pointer;
                    font-size: 0.85rem;
                    transition: transform 0.1s;
                }

                .btn-action:hover {
                    transform: translateY(-2px);
                }

                .bg-green {
                    background: #10b981;
                }

                .bg-yellow {
                    background: #f59e0b;
                }

                .bg-red {
                    background: #ef4444;
                }
            </style>

            <script>
                // Formulario del Empleado
                const formJ = document.getElementById('formJustificar');
                if (formJ) {
                    formJ.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const formData = new FormData(this);

                        const btn = this.querySelector('button');
                        btn.textContent = "Cargando archivo y enviando solicitud...";
                        btn.disabled = true;

                        fetch("<?= defined('BASE_PATH') ? BASE_PATH : '' ?>index.php?uri=asistencia/guardarJustificacion", {
                            method: 'POST', body: formData
                        }).then(r => r.json()).then(data => {
                            if (data.success) {
                                alert("Éxito: " + data.message);
                                location.reload();
                            } else {
                                alert("Atención: " + data.message);
                                btn.textContent = "Enviar Solicitud";
                                btn.disabled = false;
                            }
                        }).catch(e => {
                            alert("Error crítico conectando con el servidor");
                            btn.textContent = "Enviar Solicitud";
                            btn.disabled = false;
                        });
                    });
                }

                // Modal del Evaluador
                function abrirModal(id, nombre, motivo, ruta_evidencia) {
                    document.getElementById('modIdJustificacion').value = id;
                    document.getElementById('modNombre').textContent = nombre;
                    document.getElementById('modMotivo').textContent = 'Sustento: "' + motivo + '"';

                    const ext = ruta_evidencia.split('.').pop().toLowerCase();
                    const img = document.getElementById('modEvidencia');
                    const pdf = document.getElementById('modPdf');

                    if (ext === 'pdf') {
                        img.style.display = 'none';
                        pdf.src = ruta_evidencia;
                        pdf.style.display = 'block';
                    } else {
                        pdf.style.display = 'none';
                        img.src = ruta_evidencia;
                        img.style.display = 'block';
                    }

                    document.getElementById('evalModal').style.display = 'flex';
                }

                function cerrarModal() {
                    document.getElementById('evalModal').style.display = 'none';
                    document.getElementById('modPdf').src = "";
                }

                function enviarDecision(estado) {
                    const id = document.getElementById('modIdJustificacion').value;
                    if (!confirm("⚠️ Has seleccionado [" + estado + "]. ¿Deseas aplicar esta decisión ahora?")) return;

                    document.querySelectorAll('.btn-action').forEach(b => b.disabled = true);

                    fetch("<?= defined('BASE_PATH') ? BASE_PATH : '' ?>index.php?uri=asistencia/procesarEvaluacion", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id_justificacion: id, estado: estado })
                    }).then(r => r.json()).then(data => {
                        if (data.success) {
                            alert("Decisión exitosa: " + data.message);
                            location.reload();
                        } else {
                            alert("Error: " + data.message);
                            document.querySelectorAll('.btn-action').forEach(b => b.disabled = false);
                        }
                    }).catch(e => {
                        alert("Error de conexión con el servidor");
                        document.querySelectorAll('.btn-action').forEach(b => b.disabled = false);
                    });
                }
            </script>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
