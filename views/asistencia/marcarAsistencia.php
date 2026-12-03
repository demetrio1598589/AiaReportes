<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Controller\AsistenciaController;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header("Location: /login");
    exit;
}

// Inicializar controlador y obtener datos para la vista
$asistenciaCtrl = new AsistenciaController();
$datosVista = $asistenciaCtrl->obtenerDatosVista($usuario['id_usuario']);

// Variables para el HTML
$turno_detectado = $datosVista['turno_detectado'] ?? "No detectado";
$id_tipo_horario = $datosVista['id_tipo_horario'] ?? null;
$asistencia_hoy = $datosVista['asistencia'] ?? null;
$proyectos_asignados = $datosVista['proyectos_asignados'] ?? [];
$solo_sede_central = !empty($datosVista['solo_sede_central']);

// Lógica de estados visuales
$texto_estado = "Pendiente de Entrada";
$clase_estado = "pending";

if ($asistencia_hoy) {
    if (is_null($asistencia_hoy['hora_salida'])) {
        $texto_estado = "Entrada Marcada";
        $clase_estado = "success-text";
    } else {
        $texto_estado = "Jornada Completa";
        $clase_estado = "completed";
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia - Marcar Asistencia</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261115">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/asistencia.css?v=20261201">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
</head>

<body class="attendance-page">
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div style="display:flex; justify-content:flex-end; margin-bottom:12px;">
                <a class="help-context-link" style="margin-left:0;"
                    href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=asistencia"
                    title="Ver la guía de asistencia">? Ayuda</a>
            </div>
            <div class="attendance-wrapper">
                <div class="attendance-card">
                    <div class="card-header">
                        <div class="user-meta">
                            <span class="label">SISTEMA DE ASISTENCIA</span>
                            <h2 class="user-name">
                                <?= htmlspecialchars($usuario['nombres'] . " " . $usuario['apellidos']) ?>
                            </h2>
                            <p class="user-detail">DNI: <?= $usuario['dni'] ?> | <?= date('d/m/Y') ?></p>
                        </div>
                        <div class="live-clock">
                            <span id="txt-reloj">00:00:00</span>
                            <small>Hora del Servidor</small>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="status-grid">
                            <div class="status-item">
                                <span class="status-label">Su Horario</span>
                                <span class="status-value active-shift"><?= htmlspecialchars($turno_detectado) ?></span>
                            </div>
                            <div class="status-item">
                                <span class="status-label">Estado de Registro</span>
                                <span class="status-value <?= $clase_estado ?>"><?= $texto_estado ?></span>
                            </div>
                        </div>

                        <div class="attendance-sites">
                            <strong><?= $solo_sede_central ? 'Sede asignada' : 'Proyectos habilitados para marcar' ?></strong>
                            <?php if ($solo_sede_central): ?>
                                <span><?= htmlspecialchars($proyectos_asignados[0]['nombre_proyecto']) ?> · registro automático al iniciar sesión</span>
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($proyectos_asignados as $proyecto): ?>
                                        <li><?= htmlspecialchars($proyecto['nombre_proyecto']) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <span>La ubicación se valida contra cualquiera de tus proyectos activos.</span>
                            <?php endif; ?>
                        </div>

                        <div class="action-zone">
                            <?php if (!$solo_sede_central): ?>
                            <div class="location-capture">
                                <button type="button" id="btn-ubicacion">
                                    📍 Obtener Ubicación
                                </button>
                                <span id="ubicacion-status" role="status" aria-live="polite">No se ha
                                    capturado ubicación.</span>
                                <?php if (!empty($proyectos_asignados) && $id_tipo_horario && $clase_estado !== 'completed'): ?>
                                    <button type="button" id="btn-show-emergency" class="btn-location-exception">
                                        Marcar sin geolocalización
                                    </button>
                                    <small class="attendance-exception-hint">
                                        Si la ubicación no está disponible o indica otro lugar, puedes marcar excepcionalmente y se avisará a los responsables.
                                    </small>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                                <p class="attendance-office-note">Tu asistencia de entrada se registra al iniciar sesión desde la sede central.</p>
                            <?php endif; ?>

                            <button id="btn-registrar" class="btn-professional" data-horario="<?= $id_tipo_horario ?>"
                                <?= ($clase_estado == 'completed' || !$id_tipo_horario || empty($proyectos_asignados)) ? 'disabled' : '' ?>>
                                <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                    <path
                                        d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm4.59-12.42L10 14.17l-2.59-2.58L6 13l4 4 8-8z" />
                                </svg>
                                <?php
                                if ($clase_estado == 'pending')
                                    echo 'REGISTRAR ENTRADA';
                                elseif ($clase_estado == 'success-text')
                                    echo 'REGISTRAR SALIDA';
                                else
                                    echo 'ASISTENCIA COMPLETA';
                                ?>
                            </button>
                            <p class="disclaimer">Se registrará la hora oficial del servidor y el proyecto verificado.</p>
                            <?php if (!$solo_sede_central && $clase_estado === 'success-text'): ?>
                                <section class="attendance-confirmation" id="earlyExitPanel" hidden>
                                    <p id="earlyExitMessage" role="alert"></p>
                                    <label for="confirmEarlyExit">
                                        <input type="checkbox" id="confirmEarlyExit">
                                        Confirmo que deseo marcar mi salida antes de cumplir el horario.
                                    </label>
                                </section>
                            <?php endif; ?>
                            <?php if (!$id_tipo_horario): ?>
                                <p class="attendance-disabled-note">No tienes un horario activo asignado. Contacta a tu administrador antes de marcar.</p>
                            <?php elseif (empty($proyectos_asignados)): ?>
                                <p class="attendance-disabled-note">No tienes proyectos activos asignados. Contacta a tu administrador antes de marcar.</p>
                            <?php endif; ?>

                            <?php if (!$solo_sede_central && !empty($proyectos_asignados) && $id_tipo_horario && $clase_estado !== 'completed'): ?>
                                <section class="emergency-panel" id="emergencyPanel" hidden>
                                    <div>
                                        <span class="emergency-eyebrow">Alternativa excepcional</span>
                                        <h3>Marcar sin geolocalización</h3>
                                        <p>La marcación quedará registrada sin coordenadas y se notificará a Gerencia y a los responsables del proyecto.</p>
                                    </div>
                                    <label for="emergencyProject">Proyecto asignado</label>
                                    <select id="emergencyProject" required>
                                        <option value="">Selecciona el proyecto</option>
                                        <?php foreach ($proyectos_asignados as $proyecto): ?>
                                            <option value="<?= (int) $proyecto['id_proyecto'] ?>">
                                                <?= htmlspecialchars($proyecto['nombre_proyecto']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="emergencyReason">Motivo para marcar sin geolocalización</label>
                                    <textarea id="emergencyReason" rows="3" minlength="10" maxlength="500" required
                                        placeholder="Indica por qué necesitas marcar sin geolocalización (10 a 500 caracteres)."></textarea>
                                    <label class="emergency-confirmation" for="confirmExceptionalMark">
                                        <input type="checkbox" id="confirmExceptionalMark">
                                        Confirmo que deseo marcar sin geolocalización y acepto que se notifique a los responsables.
                                    </label>
                                    <button type="button" id="btn-emergency" class="btn-emergency">
                                        Registrar y notificar
                                    </button>
                                    <p class="emergency-status" id="emergencyStatus" role="status"></p>
                                </section>
                            <?php endif; ?>
                            <?php if (!$solo_sede_central && $clase_estado === 'pending'): ?>
                                <section class="attendance-confirmation" id="geofenceOverridePanel" hidden>
                                    <p id="geofenceOverrideMessage" role="alert"></p>
                                    <label for="confirmGeofenceOverride">
                                        <input type="checkbox" id="confirmGeofenceOverride">
                                        Confirmo que deseo marcar de todas maneras y acepto que se notifique a los responsables.
                                    </label>
                                    <button type="button" id="btn-geofence-override" class="btn-professional">
                                        Marcar fuera del área y notificar
                                    </button>
                                </section>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="recent-logs">
                    <h3>Registro de Hoy</h3>
                    <table class="minimal-table">
                        <thead>
                            <tr>
                                <th>Horario</th>
                                <th>Entrada</th>
                                <th>Salida</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($asistencia_hoy): ?>
                                <tr>
                                    <td><?= htmlspecialchars($asistencia_hoy['nombre_turno'] ?? 'General') ?></td>
                                    <td><?= $asistencia_hoy['hora_entrada'] ?></td>
                                    <td><?= $asistencia_hoy['hora_salida'] ?? '--:--:--' ?></td>
                                    <td><span class="badge success"><?= $asistencia_hoy['estado_asistencia'] ?></span></td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; color: #94a3b8; padding: 15px;">No hay
                                        marcaciones hoy.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <style>
                :root {
                    --primary: #2563eb;
                    --dark: #0f172a;
                    --gray: #64748b;
                    --bg-light: #f8fafc;
                    --border: #e2e8f0;
                }

                /* Contenedor más pequeño y centrado */
                .attendance-wrapper {
                    max-width: 600px;
                    margin: 0 auto;
                    padding: 10px;
                }

                .attendance-card {
                    background: #fff;
                    border: 1px solid var(--border);
                    border-radius: 8px;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                    overflow: hidden;
                    margin-bottom: 1.5rem;
                }

                .card-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 1rem 1.2rem;
                    background: var(--bg-light);
                    border-bottom: 1px solid var(--border);
                }

                .user-name {
                    color: var(--dark);
                    font-size: 1.1rem;
                    margin: 0;
                    font-weight: 600;
                }

                .label {
                    font-size: 0.65rem;
                    font-weight: 800;
                    color: var(--primary);
                    letter-spacing: 0.5px;
                }

                .user-detail {
                    color: var(--gray);
                    font-size: 0.75rem;
                }

                #txt-reloj {
                    display: block;
                    font-size: 1.6rem;
                    font-weight: 700;
                    color: var(--dark);
                    line-height: 1.1;
                }

                .live-clock small {
                    color: var(--gray);
                    text-transform: uppercase;
                    font-size: 0.55rem;
                    font-weight: 600;
                }

                .card-body {
                    padding: 1.2rem;
                }

                .status-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 1rem;
                    margin-bottom: 1.5rem;
                }

                .status-label {
                    display: block;
                    color: var(--gray);
                    font-size: 0.7rem;
                    margin-bottom: 2px;
                }

                .status-value {
                    font-weight: 600;
                    font-size: 0.95rem;
                    color: var(--dark);
                }

                .active-shift {
                    color: var(--primary);
                }

                .success-text {
                    color: #10b981;
                }

                .pending {
                    color: #f59e0b;
                }

                .action-zone {
                    text-align: center;
                    border-top: 1px solid #f1f5f9;
                    padding-top: 1rem;
                }

                .btn-professional {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    background: var(--dark);
                    color: white;
                    border: none;
                    padding: 0.7rem 1.8rem;
                    border-radius: 5px;
                    font-weight: 600;
                    font-size: 0.85rem;
                    cursor: pointer;
                    transition: all 0.2s;
                }

                .btn-professional:hover:not(:disabled) {
                    background: #000;
                    transform: translateY(-1px);
                }

                .btn-professional:disabled {
                    background: #e2e8f0;
                    color: #94a3b8;
                    cursor: not-allowed;
                }

                .disclaimer {
                    margin-top: 0.6rem;
                    font-size: 0.65rem;
                    color: var(--gray);
                }

                .recent-logs h3 {
                    font-size: 0.85rem;
                    color: var(--dark);
                    margin-bottom: 0.5rem;
                }

                .minimal-table {
                    width: 100%;
                    border-collapse: collapse;
                    background: white;
                    border: 1px solid var(--border);
                    border-radius: 6px;
                }

                .minimal-table th {
                    text-align: left;
                    padding: 8px;
                    background: var(--bg-light);
                    color: var(--gray);
                    font-size: 0.7rem;
                    text-transform: uppercase;
                }

                .minimal-table td {
                    padding: 8px;
                    border-bottom: 1px solid var(--border);
                    font-size: 0.8rem;
                }

                .badge {
                    padding: 2px 6px;
                    border-radius: 4px;
                    font-size: 0.7rem;
                    font-weight: 600;
                }

                .badge.success {
                    background: #dcfce7;
                    color: #166534;
                }
            </style>

            <script>
                function updateClock() {
                    const now = new Date();
                    const clockElement = document.getElementById('txt-reloj');
                    if (clockElement) {
                        clockElement.textContent = now.toLocaleTimeString('es-ES', { hour12: false });
                    }
                }
                setInterval(updateClock, 1000);
                updateClock();

                let userLat = null;
                let userLng = null;
                const requiereGeolocalizacion = <?= $solo_sede_central ? 'false' : 'true' ?>;
                const emergencyPanel = document.getElementById('emergencyPanel');
                const emergencyStatus = document.getElementById('emergencyStatus');
                const showEmergencyButton = document.getElementById('btn-show-emergency');
                const locationButton = document.getElementById('btn-ubicacion');
                const geofenceOverridePanel = document.getElementById('geofenceOverridePanel');
                const earlyExitPanel = document.getElementById('earlyExitPanel');

                function mostrarAlternativaEmergencia(mensaje) {
                    if (!emergencyPanel) return;
                    emergencyPanel.hidden = false;
                    if (emergencyStatus) emergencyStatus.textContent = mensaje;
                    emergencyPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }

                if (showEmergencyButton && emergencyPanel) {
                    showEmergencyButton.addEventListener('click', function () {
                        emergencyPanel.hidden = false;
                        emergencyPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        document.getElementById('emergencyProject').focus();
                    });
                }

                if (locationButton) {
                    locationButton.addEventListener('click', function () {
                        const button = this;
                        const statusSpan = document.getElementById('ubicacion-status');
                        if (!navigator.geolocation) {
                            mostrarAlternativaEmergencia('Este navegador no permite obtener la ubicación.');
                            return;
                        }

                        button.innerHTML = "⏳ Obteniendo...";
                        button.disabled = true;

                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                userLat = position.coords.latitude;
                                userLng = position.coords.longitude;
                                button.innerHTML = "✅ Ubicación obtenida";
                                button.disabled = false;
                                statusSpan.textContent = `Lat: ${userLat.toFixed(5)}, Lng: ${userLng.toFixed(5)}`;
                                if (emergencyPanel) emergencyPanel.hidden = true;
                            },
                            (error) => {
                                const mensajes = {
                                    1: 'Permiso denegado.',
                                    2: 'Posición no disponible.',
                                    3: 'Se agotó el tiempo de espera.'
                                };
                                const mensaje = mensajes[error.code] || 'No se pudo determinar la ubicación.';
                                button.innerHTML = "📍 Intentar de nuevo";
                                button.disabled = false;
                                statusSpan.textContent = mensaje;
                                mostrarAlternativaEmergencia(`${mensaje} Puedes intentar de nuevo o marcar sin geolocalización.`);
                            },
                            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                        );
                    });
                }

                async function enviarMarcacion(payload, button) {
                    const textoOriginal = button.innerHTML;
                    button.disabled = true;
                    button.innerHTML = 'Procesando...';
                    let registrada = false;

                    try {
                        const response = await fetch("<?= defined('BASE_PATH') ? BASE_PATH : '' ?>index.php?uri=asistencia/registrar", {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                        const data = await response.json();
                        if (!response.ok || !data.success) {
                            if (data.code === 'EARLY_EXIT_CONFIRMATION_REQUIRED' && earlyExitPanel) {
                                earlyExitPanel.hidden = false;
                                document.getElementById('earlyExitMessage').textContent = data.message;
                                earlyExitPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                document.getElementById('confirmEarlyExit').focus();
                                alert(data.message);
                                return;
                            }
                            if (data.code === 'OUTSIDE_GEOFENCE' && geofenceOverridePanel) {
                                geofenceOverridePanel.hidden = false;
                                document.getElementById('geofenceOverrideMessage').textContent = data.message;
                                geofenceOverridePanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                document.getElementById('confirmGeofenceOverride').focus();
                                alert(data.message);
                                return;
                            }
                            if (data.emergency_available) {
                                mostrarAlternativaEmergencia(data.message);
                            }
                            throw new Error(data.message || 'No se pudo registrar la asistencia.');
                        }

                        registrada = true;
                        alert(data.message);
                        window.location.reload();
                    } catch (error) {
                        alert(error.message || 'No se pudo conectar con el servidor.');
                    } finally {
                        if (!registrada) {
                            button.innerHTML = textoOriginal;
                            button.disabled = false;
                        }
                    }
                }

                document.getElementById('btn-registrar').addEventListener('click', function () {
                    if (!this.dataset.horario || !this.dataset.horario.trim()) {
                        alert('No tienes un horario activo asignado. Contacta a tu administrador.');
                        return;
                    }

                    if (requiereGeolocalizacion && (userLat === null || userLng === null)) {
                        mostrarAlternativaEmergencia('Obtén tu ubicación para validar la asistencia o elige marcar sin geolocalización.');
                        return;
                    }

                    const payload = {};
                    if (userLat !== null && userLng !== null) {
                        payload.latitud = userLat;
                        payload.longitud = userLng;
                    }
                    const confirmEarlyExit = document.getElementById('confirmEarlyExit');
                    if (confirmEarlyExit) {
                        payload.confirmar_salida_temprana = confirmEarlyExit.checked;
                    }
                    const confirmGeofenceOverride = document.getElementById('confirmGeofenceOverride');
                    if (confirmGeofenceOverride) {
                        payload.confirmar_marcacion_excepcional = confirmGeofenceOverride.checked;
                    }
                    enviarMarcacion(payload, this);
                });

                const emergencyButton = document.getElementById('btn-emergency');
                if (emergencyButton) {
                    emergencyButton.addEventListener('click', function () {
                        const projectId = document.getElementById('emergencyProject').value;
                        const reason = document.getElementById('emergencyReason').value.trim();
                        const confirmed = document.getElementById('confirmExceptionalMark').checked;
                        if (!projectId || reason.length < 10 || reason.length > 500 || !confirmed) {
                            emergencyStatus.textContent = 'Selecciona un proyecto, escribe un motivo de 10 a 500 caracteres y confirma que marcarás sin geolocalización.';
                            return;
                        }

                        enviarMarcacion({
                            marcacion_emergencia: true,
                            confirmar_marcacion_excepcional: confirmed,
                            confirmar_salida_temprana: document.getElementById('confirmEarlyExit')
                                ? document.getElementById('confirmEarlyExit').checked
                                : false,
                            id_proyecto: projectId,
                            motivo_emergencia: reason
                        }, this);
                    });
                }

                const geofenceOverrideButton = document.getElementById('btn-geofence-override');
                if (geofenceOverrideButton) {
                    geofenceOverrideButton.addEventListener('click', function () {
                        const confirmed = document.getElementById('confirmGeofenceOverride').checked;
                        if (!confirmed) {
                            alert('Confirma que deseas marcar fuera del área; se notificará a los responsables.');
                            document.getElementById('confirmGeofenceOverride').focus();
                            return;
                        }
                        if (userLat === null || userLng === null) {
                            alert('Obtén tu ubicación primero o usa la opción de marcar sin geolocalización.');
                            return;
                        }

                        enviarMarcacion({
                            latitud: userLat,
                            longitud: userLng,
                            confirmar_marcacion_excepcional: true
                        }, this);
                    });
                }
            </script>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
