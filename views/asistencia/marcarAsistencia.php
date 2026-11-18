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
    <title>Sistema de Asistencia - Marcar Asistencia</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261115">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
</head>

<body>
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

                        <div class="action-zone">
                            <div
                                style="margin-bottom: 15px; display: flex; flex-direction: column; align-items: center; gap: 8px;">
                                <button type="button" id="btn-ubicacion"
                                    style="background-color: transparent; border: 1px solid var(--primary); color: var(--primary); padding: 8px 15px; border-radius: 5px; cursor: pointer; font-size: 0.8rem; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.2s;">
                                    📍 Obtener Ubicación
                                </button>
                                <span id="ubicacion-status" style="font-size: 0.75rem; color: var(--gray);">No se ha
                                    capturado ubicación.</span>
                            </div>

                            <div style="margin-bottom: 10px;">
                                <label style="font-size: 0.8rem; color: var(--gray); cursor: pointer;">
                                    <input type="checkbox" id="chk-temprano" value="1"> Marcar Asistencia
                                </label>
                            </div>
                            <button id="btn-registrar" class="btn-professional" data-horario="<?= $id_tipo_horario ?>"
                                <?= ($clase_estado == 'completed') ? 'disabled' : '' ?>>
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
                            <p class="disclaimer">Se registrará automáticamente la hora oficial del sistema.</p>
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
                // Reloj en tiempo real
                function updateClock() {
                    const now = new Date();
                    const clockElement = document.getElementById('txt-reloj');
                    if (clockElement) {
                        clockElement.textContent = now.toLocaleTimeString('es-ES', { hour12: false });
                    }
                }
                setInterval(updateClock, 1000);
                updateClock();

                // Variables para geolocalización
                let userLat = null;
                let userLng = null;

                document.getElementById('btn-ubicacion').addEventListener('click', function () {
                    const btnUbi = this;
                    const statusSpan = document.getElementById('ubicacion-status');

                    if (!navigator.geolocation) {
                        alert("Tu navegador no soporta la geolocalización.");
                        return;
                    }

                    btnUbi.innerHTML = "⏳ Obteniendo...";
                    btnUbi.disabled = true;

                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            userLat = position.coords.latitude;
                            userLng = position.coords.longitude;
                            btnUbi.innerHTML = "✅ Ubicación Obtenida";
                            btnUbi.style.backgroundColor = "#dcfce7";
                            btnUbi.style.borderColor = "#166534";
                            btnUbi.style.color = "#166534";
                            statusSpan.textContent = `Lat: ${userLat.toFixed(5)}, Lng: ${userLng.toFixed(5)}`;
                            statusSpan.style.color = "#166534";
                        },
                        (error) => {
                            let msg = "Error desconocido.";
                            if (error.code === 1) msg = "Permiso denegado.";
                            if (error.code === 2) msg = "Posición no disponible.";
                            if (error.code === 3) msg = "Tiempo de espera agotado.";
                            alert("No pudimos obtener tu ubicación: " + msg);
                            btnUbi.innerHTML = "📍 Obtener Ubicación (Opcional)";
                            btnUbi.disabled = false;
                        },
                        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                    );
                });

                // Lógica del botón de registro
                document.getElementById('btn-registrar').addEventListener('click', function () {
                    let idHorario = this.getAttribute('data-horario');
                    const chkTemprano = document.getElementById('chk-temprano').checked;

                    if ((!idHorario || idHorario === "" || idHorario === "null") && !chkTemprano) {
                        alert("No se detectó un turno activo. No puede registrar fuera de horario.");
                        return;
                    }

                    // Si está marcado "estuve temprano" pero no hay horario, podemos enviar un dummy o null
                    // El backend deberá saber manejarlo si enviamos la bandera 'es_temprano'
                    if ((!idHorario || idHorario === "" || idHorario === "null") && chkTemprano) {
                        idHorario = 1; // Un horario por defecto para forzar la prueba
                    }

                    const btn = this;
                    const originalText = btn.innerHTML;

                    // Bloquear botón y mostrar proceso
                    btn.innerHTML = "Procesando...";
                    btn.disabled = true;

                    // Payload de datos
                    const payload = {
                        id_tipo_horario: idHorario,
                        es_temprano: chkTemprano
                    };

                    if (userLat !== null && userLng !== null) {
                        payload.latitud = userLat;
                        payload.longitud = userLng;
                    }

                    // URL Dinámica usando la constante BASE_PATH del proyecto
                    fetch("<?= defined('BASE_PATH') ? BASE_PATH : '' ?>index.php?uri=asistencia/registrar", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    })
                        .then(response => {
                            if (!response.ok) throw new Error('Error en la red');
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                alert(data.message);
                                window.location.reload(); // Recarga para ver el cambio de estado
                            } else {
                                alert("Atención: " + data.message);
                                btn.innerHTML = originalText;
                                btn.disabled = false;
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert("Error crítico al conectar con el servidor.");
                            btn.innerHTML = originalText;
                            btn.disabled = false;
                        });
                });
            </script>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
