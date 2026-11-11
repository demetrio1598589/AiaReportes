<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../App/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);
$usuario = $_SESSION['user'];
$id_usuario = $_SESSION['user']['id_usuario'];
$controller = new InformeController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->guardar($_POST, $_FILES);
}

$fecha_req = $_GET['fecha'] ?? null;
$data = $controller->gestionarInformeDiario($id_usuario, $fecha_req);

$debeMarcarAsistencia = (isset($data['error']) && $data['error'] === 'debe_marcar_asistencia');
$esEditable = (($data['estado_informe'] ?? 'Borrador') === 'Borrador' || ($data['estado_informe'] ?? '') === 'En Correccion' || ($data['estado_informe'] ?? '') === 'Observado') && !$debeMarcarAsistencia;
$informes_semana = $data['informes_semana'] ?? [];

$db = (new \Config\Database())->getConnection();
$checkSede = $db->prepare("SELECT 1 FROM asignaciones_proyecto WHERE id_usuario = ? AND id_proyecto = 1 LIMIT 1");
$checkSede->execute([$id_usuario]);
$es_sede_central = $checkSede->fetchColumn() ? true : false;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Informe Diario</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/js/menu.js"></script>
    <style>
        /* Estilos específicos para informe diario dentro de .content */
        .content .actividad-bloque {
            border: 1px solid #e5e7eb;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            background-color: #fff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .content .actividad-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e5e7eb;
        }

        .content .actividad-header h4 {
            margin: 0;
            color: #374151;
        }

        .content .btn-crear {
            background: #fc7f00;
            color: #fff;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-bottom: 20px;
        }

        .content .btn-crear:hover {
            background: #e67300;
        }

        .content .btn-eliminar-act {
            background: #ef4444;
            color: #fff;
            border: none;
            padding: 4px 12px;
            border-radius: 6px;
            cursor: pointer;
        }

        .content .btn-eliminar-act:hover {
            background: #dc2626;
        }

        /* Campos de actividad */
        .content .actividad-campo {
            margin-bottom: 20px;
        }

        .content .actividad-campo label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #374151;
        }

        .content .actividad-campo input,
        .content .actividad-campo textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }

        .content .actividad-campo input:focus,
        .content .actividad-campo textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .content .actividad-campo textarea {
            min-height: 100px;
            resize: vertical;
        }

        /* Grid de actividades responsive */
        .content .actividades-wrapper {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        @media (min-width: 900px) {
            .content .actividades-wrapper:has(.actividad-bloque:nth-child(2)) {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Fotos grid */
        .content .fotos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
            margin: 15px 0;
        }

        .content .foto-item {
            position: relative;
            background: #f9fafb;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            border: 1px solid #e5e7eb;
            transition: transform 0.2s;
            aspect-ratio: 4 / 3;
        }

        .content .foto-item:hover {
            transform: scale(1.02);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .content .foto-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .content .btn-eliminar-foto {
            position: absolute;
            top: 6px;
            right: 6px;
            background: rgba(239, 68, 68, 0.9);
            color: white;
            padding: 4px 8px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            border-radius: 4px;
            z-index: 10;
        }

        .content .btn-eliminar-foto:hover {
            background: #dc2626;
        }

        .content .upload-section {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }

        .content .upload-section label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .content .upload-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .content .upload-section input[type="file"] {
            flex: 1;
            padding: 8px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: #f9fafb;
        }

        .content .actividades-header {
            align-items: flex-start;
            gap: 16px;
        }

        .content .actividades-header .btn-crear {
            margin-bottom: 0;
            white-space: nowrap;
        }

        /* Botón para cámara web de laptop */
        .content .btn-webcam {
            background: #4f46e5;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .content .btn-webcam:hover {
            background: #4338ca;
        }

        .content .semana-btn {
            background: #3b82f6;
            color: #fff;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            margin-right: 8px;
            margin-bottom: 8px;
            display: inline-block;
            font-size: 13px;
        }

        .content .semana-btn:hover {
            background: #2563eb;
        }

        .content .btn-save,
        .content .btn-send {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-right: 10px;
        }

        .content .btn-save {
            background: #6b7280;
            color: white;
        }

        .content .btn-save:hover {
            background: #4b5563;
        }

        .content .btn-send {
            background: #fc7f00;
            color: white;
        }

        .content .btn-send:hover {
            background: #e67300;
        }

        .content .alert-info {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            padding: 12px;
            border-radius: 6px;
        }

        /* Modales */
        .lightbox-modal,
        .webcam-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.95);
            justify-content: center;
            align-items: center;
        }

        .lightbox-content {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }

        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 40px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }

        .lightbox-close:hover {
            color: #9ca3af;
        }

        /* Estilos específicos modal webcam */
        .webcam-content {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            max-width: 95%;
        }

        #webcam-video {
            width: 100%;
            max-width: 500px;
            background: #000;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        /* Checkbox personalizado */
        .content .form-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .comprimiendo-text {
            color: #2563eb;
            font-size: 0.9em;
            font-weight: normal;
            margin-left: 10px;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }

            100% {
                opacity: 1;
            }
        }

        /* Botón Asistencia */
        .content .btn-attendance {
            background: #10b981;
            color: #fff;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 10px;
            transition: background 0.3s;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .content .btn-attendance:hover {
            background: #059669;
        }

        .top-navigation-reports {
            background: #f9fafb;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .top-navigation-reports h3 {
            margin-top: 0;
            font-size: 1.1rem;
            color: #374151;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <?php if ($debeMarcarAsistencia): ?>
                <div class="top-navigation-reports" style="margin-bottom: 20px;">
                    <div style="margin-bottom: 0;">
                        <a href="<?= BASE_PATH ?>index.php?uri=asistencia/marcarAsistencia"
                            class="btn-attendance">
                            <span>⏱️</span> Ir a marcar asistencia
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <h2>Informe Diario -
                <?= htmlspecialchars(FechaHelper::conDiaSemana($data['fecha_informe'] ?? date('Y-m-d'))) ?>
            </h2>
            <p>Estado: <strong><?= strtoupper($data['estado_informe'] ?? 'BORRADOR') ?></strong></p>

            <?php if ($debeMarcarAsistencia): ?>
                <div class="alert alert-info"
                    style="margin: 20px 0; background: #fff7ed; border-color: #fdba74; color: #9a3412; display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 1.5rem;">⚠️</span>
                    <div>
                        <strong>Atención:</strong> Debe marcar su asistencia de hoy para poder generar el informe.
                        <br>
                        <small>Si desea ver informes de otros días, selecciónelos en la lista superior.</small>
                    </div>
                </div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data" id="form-informe">
                <input type="hidden" name="informe_id" value="<?= htmlspecialchars($data['id_informe'] ?? '') ?>">
                <input type="hidden" name="fecha_target" value="<?= htmlspecialchars($_GET['fecha'] ?? '') ?>">

                <div class="informe-documento">
                <div class="informe-editor">
                    <div class="informe-editor-header">
                        <h3>Contenido del informe</h3>
                        <span class="version-badge">Versión actual: v<?= max(1, (int) ($data['version_actual'] ?? 1)) ?></span>
                    </div>
                    <p class="informe-editor-help">Redacte el contenido con formato: negritas, listas, tablas e imágenes.
                        El contenido se guarda sanitizado en el servidor.</p>

                    <?php if ($esEditable): ?>
                        <textarea name="contenido_html" id="contenido_html"
                            rows="14"><?= htmlspecialchars($data['contenido_html'] ?? '') ?></textarea>
                    <?php else: ?>
                        <div class="informe-html"><?= $data['contenido_html'] ?? '' ?></div>
                    <?php endif; ?>
                </div>

                <div class="documento-actividades">
                    <div class="informe-editor-header actividades-header">
                        <div>
                            <h3>Actividades del informe</h3>
                            <span class="documento-hint">Forman parte del mismo documento. Cada actividad se muestra enmarcada.</span>
                        </div>
                        <?php if ($esEditable): ?>
                            <button type="button" class="btn-crear" onclick="agregarActividad()">➕ Añadir actividad</button>
                        <?php endif; ?>
                    </div>
                    <div class="actividades-wrapper" id="actividades-container">
                    <?php
                    $detalles = $data['detalles'] ?? [];
                    if (empty($detalles) && $esEditable):
                        ?>
                        <div class="actividad-bloque" data-idx="0">
                            <div class="actividad-header">
                                <h4>Actividad 1</h4>
                                <button type="button" class="btn-eliminar-act"
                                    onclick="eliminarActividad(this)">Quitar</button>
                            </div>
                            <input type="hidden" name="detalles[0][id_detalle]" value="new">
                            <div class="actividad-campo">
                                <label>Título de la actividad</label>
                                <input type="text" name="detalles[0][titulo]" placeholder="Ej: Excavación de zanjas">
                            </div>
                            <div class="actividad-campo">
                                <label>Descripción de la actividad</label>
                                <textarea class="actividad-editor" id="actividad_editor_0"
                                    name="detalles[0][descripcion]"
                                    placeholder="Describa detalladamente las actividades realizadas..."></textarea>
                            </div>
                            <div class="upload-section">
                                <label>📸 Añadir Fotos <span class="indicator"></span></label>
                                <div class="upload-controls">
                                    <input type="file" id="input_foto_0" name="fotos_0[]" multiple accept="image/*"
                                        capture="environment">
                                    <button type="button" class="btn-webcam" onclick="abrirWebcam('input_foto_0')">💻 Usar
                                        Webcam</button>
                                </div>
                                <small style="color: #6b7280; display:block; margin-top:5px;">La compresión aplica tanto
                                    para la cámara del celular como para la laptop.</small>
                            </div>
                        </div>
                        <?php
                    else:
                        foreach ($detalles as $idx => $det):
                            ?>
                            <div class="actividad-bloque" data-idx="<?= $idx ?>">
                                <div class="actividad-header">
                                    <h4>Actividad <?= $idx + 1 ?></h4>
                                    <?php if ($esEditable): ?>
                                        <button type="button" class="btn-eliminar-act"
                                            onclick="eliminarActividad(this)">Quitar</button>
                                    <?php endif; ?>
                                </div>
                                <input type="hidden" name="detalles[<?= $idx ?>][id_detalle]" value="<?= $det['id_detalle'] ?>">
                                <div class="actividad-campo">
                                    <label>Título de la actividad</label>
                                    <input type="text" name="detalles[<?= $idx ?>][titulo]"
                                        value="<?= htmlspecialchars($det['titulo_actividad'] ?? '') ?>" <?= !$esEditable ? 'disabled' : '' ?>>
                                </div>
                                <div class="actividad-campo">
                                    <label>Descripción de la actividad</label>
                                    <textarea class="actividad-editor" id="actividad_editor_<?= $idx ?>"
                                        name="detalles[<?= $idx ?>][descripcion]"
                                        <?= !$esEditable ? 'disabled' : '' ?>><?= $det['descripcion_editor'] ?? '' ?></textarea>
                                </div>

                                <?php if (!empty($det['fotos'])): ?>
                                    <div class="actividad-campo">
                                        <label>📸 Fotos (<?= count($det['fotos']) ?>)</label>
                                        <div class="fotos-grid">
                                            <?php foreach ($det['fotos'] as $foto):
                                                $ruta_foto = (defined('BASE_PATH') ? BASE_PATH : '') . 'Public/Uploads/informes/' . $foto['ruta_archivo'];
                                                ?>
                                                <div class="foto-item" onclick="abrirLightbox('<?= $ruta_foto ?>')">
                                                    <img src="<?= $ruta_foto ?>" alt="Foto" loading="lazy">
                                                    <?php if ($esEditable): ?>
                                                        <button type="submit" formnovalidate name="eliminar_foto"
                                                            value="<?= $foto['id_foto'] ?>" class="btn-eliminar-foto"
                                                            onclick="event.stopPropagation(); return confirm('¿Eliminar esta foto?')">✕</button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($esEditable): ?>
                                    <div class="upload-section">
                                        <label>📸 Añadir más fotos <span class="indicator"></span></label>
                                        <div class="upload-controls">
                                            <input type="file" id="input_foto_<?= $idx ?>" name="fotos_<?= $idx ?>[]" multiple
                                                accept="image/*" capture="environment">
                                            <button type="button" class="btn-webcam"
                                                onclick="abrirWebcam('input_foto_<?= $idx ?>')">💻 Usar Webcam</button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php
                        endforeach;
                    endif;
                    ?>
                    </div>
                </div>
                </div>

                <hr style="margin:20px 0;">

                <?php if ($esEditable): ?>
                    <div class="actions">
                        <input type="hidden" name="comentario_version" id="comentario_version" value="">
                        <button type="submit" name="accion" value="borrador" class="btn-save">Guardar Borrador</button>
                        <button type="submit" name="accion" value="guardar_version" class="btn-version">Guardar
                            versión</button>
                        <button type="submit" name="accion" value="enviar" class="btn-send"
                            onclick="return confirm('¿Desea enviar el informe? Ya no podrá editarlo.')">Presentar
                            Informe</button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" style="margin-top:20px;">El informe ya ha sido enviado o aprobado y no
                        puede ser modificado.</div>
                <?php endif; ?>
            </form>

            <div class="version-modal" id="modal-version" role="dialog" aria-modal="true"
                aria-labelledby="modal-version-titulo">
                <div class="version-modal-card">
                    <h3 id="modal-version-titulo">Guardar versión</h3>
                    <p>Se creará un snapshot inmutable del contenido actual del informe. El guardado normal no crea
                        versiones.</p>
                    <label for="comentario_version_modal">Comentario (opcional)</label>
                    <textarea id="comentario_version_modal" rows="3"
                        placeholder="Ej: Versión con las observaciones atendidas"></textarea>
                    <div class="version-modal-actions">
                        <button type="button" class="btn-version-cancel" id="modal-version-cancelar">Cancelar</button>
                        <button type="button" class="btn-version" id="modal-version-confirmar">Guardar versión</button>
                    </div>
                </div>
            </div>

            <?php if (isset($_GET['version_ok'])): ?>
                <div class="aia-alert aia-alert-success" style="margin-top:16px;">
                    Versión v<?= (int) $_GET['version_ok'] ?> guardada correctamente.
                </div>
            <?php elseif (isset($_GET['error'])): ?>
                <div class="aia-alert aia-alert-danger" style="margin-top:16px;">
                    <?= htmlspecialchars((string) $_GET['error']) ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['revision_ok'])): ?>
                <div class="aia-alert aia-alert-success" style="margin-top:16px;">
                    <?= htmlspecialchars((string) $_GET['revision_ok']) ?>
                </div>
            <?php elseif (isset($_GET['revision_error'])): ?>
                <div class="aia-alert aia-alert-danger" style="margin-top:16px;">
                    <?= htmlspecialchars((string) $_GET['revision_error']) ?>
                </div>
            <?php endif; ?>

            <?php
            $versiones = $data['versiones'] ?? [];
            $versionActual = $data['version_actual'] ?? 1;
            $idInforme = (int) ($data['id_informe'] ?? 0);
            require __DIR__ . '/_versionesInforme.php';
            ?>

            <?php
            $observaciones = $data['observaciones'] ?? [];
            $obsResumen = $data['obs_resumen'] ?? [];
            $modoPanel = 'redactor';
            $estadoInforme = $data['estado_informe'] ?? 'Borrador';
            $puedeSubsanar = in_array($estadoInforme, ['Observado', 'En Correccion', 'En Revision'], true);
            $puedeGestionar = false;
            $destino = 'diario';
            $fechaDestino = $data['fecha_informe'] ?? date('Y-m-d');
            require __DIR__ . '/_observacionesInforme.php';
            ?>

            <div class="top-navigation-reports" style="margin-top: 30px;">
                <h3><span class="icon">📅</span> Informes de la semana</h3>
                <div class="weekly-reports-list">
                    <?php if (!empty($informes_semana)): ?>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                            <?php foreach ($informes_semana as $infSem): ?>
                                <div style="display: inline-flex; margin-bottom: 8px;">
                                    <a href="<?= BASE_PATH ?>index.php?uri=informes/verInformeDiario&id=<?= $infSem['id_informe'] ?>"
                                        class="semana-btn" title="Estado: <?= $infSem['estado_informe'] ?>" style="margin-bottom: 0; <?php if($es_sede_central) echo 'border-top-right-radius: 0; border-bottom-right-radius: 0; margin-right: 0;'; ?>">
                                        Día <?= htmlspecialchars(FechaHelper::formatoDiaMesConDia($infSem['fecha_informe'])) ?> -
                                        <?= htmlspecialchars($infSem['estado_informe']) ?>
                                    </a>
                                    <?php if ($es_sede_central): ?>
                                        <a href="<?= BASE_PATH ?>index.php?uri=informes/editarInformeDiarioDeLaSemana&id=<?= $infSem['id_informe'] ?>"
                                            class="semana-btn" style="background: #fbbf24; color: #000; margin-bottom: 0; margin-left: 1px; border-top-left-radius: 0; border-bottom-left-radius: 0;" 
                                            title="Editar Informe">
                                            ✏️
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color:#9ca3af; font-size:0.9em; font-style: italic;">No hay otros informes registrados
                            esta semana.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="webcam-modal" class="webcam-modal">
        <div class="webcam-content">
            <h3 style="margin-top:0; color:#374151;">Cámara de Equipo</h3>
            <video id="webcam-video" autoplay playsinline></video>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button type="button" onclick="capturarDeWebcam()" class="btn-send">📸 Tomar y Añadir Foto</button>
                <button type="button" onclick="cerrarWebcam()" class="btn-save">Cancelar</button>
            </div>
            <p id="webcam-status" style="margin-top: 10px; font-size: 13px; color: #6b7280;"></p>
        </div>
    </div>

    <div id="lightbox" class="lightbox-modal" onclick="cerrarLightbox()">
        <span class="lightbox-close">&times;</span>
        <img class="lightbox-content" id="img-lightbox">
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        function inicializarEditorActividad(elemento) {
            if (!window.tinymce || !elemento) return;

            tinymce.init({
                target: elemento,
                license_key: 'gpl',
                height: 240,
                menubar: false,
                branding: false,
                promotion: false,
                plugins: 'lists link image code autolink',
                toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link image | removeformat code',
                block_formats: 'Párrafo=p; Título 3=h3; Título 4=h4',
                content_style: 'body { font-family: "Segoe UI", Arial, sans-serif; font-size: 15px; color: #1f2937; line-height: 1.6; } ul { padding-left: 22px; } img { max-width: 100%; height: auto; }',
                paste_data_images: false,
                convert_urls: false,
                setup: function (editor) {
                    editor.on('change', function () {
                        editor.save();
                    });
                }
            });
        }

        let counter = document.querySelectorAll('.actividad-bloque').length;

        function agregarActividad() {
            const container = document.getElementById('actividades-container');
            const idx = counter++;

            const div = document.createElement('div');
            div.className = 'actividad-bloque';
            div.setAttribute('data-idx', idx);

            div.innerHTML = `
                <div class="actividad-header">
                    <h4>Nueva Actividad</h4>
                    <button type="button" class="btn-eliminar-act" onclick="eliminarActividad(this)">Quitar</button>
                </div>
                <input type="hidden" name="detalles[${idx}][id_detalle]" value="new">
                <div class="actividad-campo">
                    <label>Título de la actividad:</label>
                    <input type="text" name="detalles[${idx}][titulo]" placeholder="Ej: Excavación de zanjas">
                </div>
                <div class="actividad-campo">
                    <label>Descripción de la actividad:</label>
                    <textarea class="actividad-editor" id="actividad_editor_${idx}" name="detalles[${idx}][descripcion]" placeholder="Describa detalladamente las actividades realizadas..."></textarea>
                </div>
                <div class="upload-section">
                    <label>📸 Añadir Fotos <span class="indicator"></span></label>
                    <div class="upload-controls">
                        <input type="file" id="input_foto_${idx}" name="fotos_${idx}[]" multiple accept="image/*" capture="environment">
                        <button type="button" class="btn-webcam" onclick="abrirWebcam('input_foto_${idx}')">💻 Usar Webcam</button>
                    </div>
                </div>
            `;
            container.appendChild(div);

            const total = container.querySelectorAll('.actividad-bloque').length;
            const titulo = div.querySelector('.actividad-header h4');
            if (titulo) titulo.textContent = 'Actividad ' + total;

            inicializarEditorActividad(div.querySelector('textarea.actividad-editor'));
        }

        function eliminarActividad(btn) {
            if (confirm('¿Seguro que desea quitar esta actividad? Los datos y fotos se eliminaran permanentemente al GUARDAR el informe.')) {
                const bloque = btn.closest('.actividad-bloque');
                bloque.remove();
                document.querySelector('.actions').scrollIntoView({ behavior: 'smooth' });
            }
        }

        // Funciones del Lightbox
        function abrirLightbox(src) {
            const modal = document.getElementById('lightbox');
            const img = document.getElementById('img-lightbox');
            img.src = src;
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function cerrarLightbox() {
            const modal = document.getElementById('lightbox');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                cerrarLightbox();
                cerrarWebcam();
            }
        });

        // ------------------------------------------------------------------
        // SCRIPT DE COMPRESIÓN DE IMÁGENES (FRONTEND)
        // ------------------------------------------------------------------

        // Función centralizada de compresión para usarla en ambos métodos
        function compressImage(file, maxWidth, maxHeight, quality) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = event => {
                    const img = new Image();
                    img.src = event.target.result;
                    img.onload = () => {
                        let width = img.width;
                        let height = img.height;

                        if (width > maxWidth || height > maxHeight) {
                            if (width > height) {
                                height = Math.round((height *= maxWidth / width));
                                width = maxWidth;
                            } else {
                                width = Math.round((width *= maxHeight / height));
                                height = maxHeight;
                            }
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');

                        ctx.fillStyle = '#FFFFFF';
                        ctx.fillRect(0, 0, width, height);
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob(blob => {
                            if (!blob) {
                                reject(new Error('Fallo al crear el blob de la imagen.'));
                                return;
                            }
                            resolve(blob);
                        }, 'image/jpeg', quality);
                    };
                    img.onerror = error => reject(error);
                };
                reader.onerror = error => reject(error);
            });
        }

        // Evento para cuando se sube una foto usando el explorador de archivos o celular
        document.addEventListener('change', async function (e) {
            if (e.target.type === 'file' && e.target.accept.includes('image')) {
                const files = e.target.files;
                if (!files || files.length === 0) return;

                const dataTransfer = new DataTransfer();
                const MAX_WIDTH = 1280;
                const MAX_HEIGHT = 1280;
                const QUALITY = 0.8;

                const labelElement = e.target.closest('.upload-section').querySelector('.indicator');
                if (labelElement) {
                    labelElement.innerHTML = '<span class="comprimiendo-text">(Comprimiendo, espere...)</span>';
                }

                const submitBtns = document.querySelectorAll('.btn-save, .btn-send, .btn-version');
                submitBtns.forEach(btn => btn.disabled = true);

                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    if (!file.type.startsWith('image/')) {
                        dataTransfer.items.add(file);
                        continue;
                    }

                    try {
                        const compressedBlob = await compressImage(file, MAX_WIDTH, MAX_HEIGHT, QUALITY);
                        const newFileName = file.name.replace(/\.[^/.]+$/, "") + ".jpg";
                        const compressedFile = new File([compressedBlob], newFileName, {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });
                        dataTransfer.items.add(compressedFile);
                    } catch (error) {
                        console.error("Error al comprimir:", error);
                        dataTransfer.items.add(file);
                    }
                }

                e.target.files = dataTransfer.files;

                if (labelElement) {
                    labelElement.innerHTML = '';
                }
                submitBtns.forEach(btn => btn.disabled = false);
            }
        });

        // ------------------------------------------------------------------
        // SCRIPT PARA MANEJO DE WEBCAM EN LAPTOP/PC
        // ------------------------------------------------------------------
        let webcamStream = null;
        let activeInputId = null;

        async function abrirWebcam(inputId) {
            activeInputId = inputId;
            const modal = document.getElementById('webcam-modal');
            const video = document.getElementById('webcam-video');
            const statusText = document.getElementById('webcam-status');

            statusText.textContent = "Solicitando permisos de cámara...";
            modal.style.display = 'flex';

            try {
                webcamStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } });
                video.srcObject = webcamStream;
                statusText.textContent = "Cámara activa. Listo para capturar.";
            } catch (err) {
                console.error("Error accediendo a la cámara: ", err);
                statusText.textContent = "No se pudo acceder a la cámara. Verifique permisos del navegador.";
            }
        }

        function cerrarWebcam() {
            const modal = document.getElementById('webcam-modal');
            modal.style.display = 'none';
            if (webcamStream) {
                webcamStream.getTracks().forEach(track => track.stop());
                webcamStream = null;
            }
            activeInputId = null;
        }

        async function capturarDeWebcam() {
            if (!activeInputId || !webcamStream) return;

            const video = document.getElementById('webcam-video');
            const targetInput = document.getElementById(activeInputId);
            const statusText = document.getElementById('webcam-status');

            statusText.textContent = "Capturando y comprimiendo...";

            // 1. Dibujar el fotograma del video en un canvas temporal
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            // 2. Convertir el canvas a Blob
            canvas.toBlob(async (blob) => {
                if (!blob) {
                    statusText.textContent = "Error al capturar la imagen.";
                    return;
                }

                // 3. Crear un archivo simulado y pasarlo por nuestra función compresora
                const tempFileName = `webcam_${Date.now()}.jpg`;
                const rawFile = new File([blob], tempFileName, { type: 'image/jpeg' });

                try {
                    const compressedBlob = await compressImage(rawFile, 1280, 1280, 0.8);
                    const finalFile = new File([compressedBlob], tempFileName, {
                        type: 'image/jpeg',
                        lastModified: Date.now()
                    });

                    // 4. Agregar el nuevo archivo al <input type="file"> SIN borrar los que ya estaban
                    const dataTransfer = new DataTransfer();

                    // Añadir archivos existentes
                    if (targetInput.files) {
                        for (let i = 0; i < targetInput.files.length; i++) {
                            dataTransfer.items.add(targetInput.files[i]);
                        }
                    }
                    // Añadir el nuevo archivo capturado
                    dataTransfer.items.add(finalFile);

                    // Actualizar el input
                    targetInput.files = dataTransfer.files;

                    // Alerta visual de éxito al usuario
                    alert(`¡Foto tomada con éxito! Hay ${targetInput.files.length} archivo(s) adjunto(s) en esta actividad.`);
                    cerrarWebcam();

                } catch (error) {
                    console.error("Error comprimiendo foto de webcam:", error);
                    statusText.textContent = "Error al procesar la imagen.";
                }
            }, 'image/jpeg', 1.0);
        }
    </script>

    <?php if ($esEditable): ?>
        <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/vendor/tinymce/tinymce.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (window.tinymce) {
                    tinymce.init({
                        selector: '#contenido_html',
                        license_key: 'gpl',
                        height: 420,
                        menubar: false,
                        branding: false,
                        promotion: false,
                        plugins: 'lists link table image code fullscreen autolink',
                        toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | alignleft aligncenter alignright | link table image | removeformat code fullscreen',
                        block_formats: 'Párrafo=p; Título 2=h2; Título 3=h3; Título 4=h4',
                        content_style: 'body { font-family: "Segoe UI", Arial, sans-serif; font-size: 15px; color: #1f2937; } table { border-collapse: collapse; width: 100%; } td, th { border: 1px solid #cbd5e1; padding: 6px; } img { max-width: 100%; height: auto; }',
                        paste_data_images: false,
                        convert_urls: false,
                        setup: function (editor) {
                            editor.on('change', function () {
                                editor.save();
                            });
                        }
                    });

                    tinymce.init({
                        selector: 'textarea.actividad-editor',
                        license_key: 'gpl',
                        height: 240,
                        menubar: false,
                        branding: false,
                        promotion: false,
                        plugins: 'lists link image code autolink',
                        toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link image | removeformat code',
                        block_formats: 'Párrafo=p; Título 3=h3; Título 4=h4',
                        content_style: 'body { font-family: "Segoe UI", Arial, sans-serif; font-size: 15px; color: #1f2937; line-height: 1.6; } ul { padding-left: 22px; } img { max-width: 100%; height: auto; }',
                        paste_data_images: false,
                        convert_urls: false,
                        setup: function (editor) {
                            editor.on('change', function () {
                                editor.save();
                            });
                        }
                    });
                }

                const form = document.getElementById('form-informe');
                if (!form) return;

                const btnVersion = form.querySelector('button[value="guardar_version"]');
                const modal = document.getElementById('modal-version');
                const modalTexto = document.getElementById('comentario_version_modal');
                const hiddenComentario = document.getElementById('comentario_version');
                let versionConfirmada = false;

                function abrirModalVersion() {
                    if (!modal) return;
                    modal.classList.add('is-open');
                    if (modalTexto) {
                        modalTexto.value = hiddenComentario ? hiddenComentario.value : '';
                        modalTexto.focus();
                    }
                }

                function cerrarModalVersion() {
                    if (modal) modal.classList.remove('is-open');
                }

                if (btnVersion) {
                    btnVersion.addEventListener('click', function (event) {
                        event.preventDefault();
                        abrirModalVersion();
                    });
                }

                const btnCancelar = document.getElementById('modal-version-cancelar');
                if (btnCancelar) btnCancelar.addEventListener('click', cerrarModalVersion);

                const btnConfirmar = document.getElementById('modal-version-confirmar');
                if (btnConfirmar) {
                    btnConfirmar.addEventListener('click', function () {
                        if (hiddenComentario) hiddenComentario.value = modalTexto ? modalTexto.value : '';
                        cerrarModalVersion();
                        versionConfirmada = true;
                        form.requestSubmit(btnVersion);
                    });
                }

                if (modal) {
                    modal.addEventListener('click', function (event) {
                        if (event.target === modal) cerrarModalVersion();
                    });
                }

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') cerrarModalVersion();
                });

                form.addEventListener('submit', function (event) {
                    if (window.tinymce) {
                        tinymce.triggerSave();
                    }

                    const submitter = event.submitter || document.activeElement;
                    if (submitter && submitter.value === 'guardar_version' && !versionConfirmada) {
                        event.preventDefault();
                        abrirModalVersion();
                        return;
                    }
                    versionConfirmada = false;
                });
            });
        </script>
    <?php endif; ?>
</body>

</html>
