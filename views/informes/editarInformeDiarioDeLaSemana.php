<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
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

$informe_id = $_GET['id'] ?? null;
$data = $controller->verInforme($informe_id, $id_usuario);

if (!$data) {
    die("Informe no encontrado o permisos insuficientes.");
}

$idProyectoContexto = (int) $data['id_proyecto'];
$debeMarcarAsistencia = false;
$esEditable = in_array($data['estado_informe'] ?? '', ['Borrador', 'En Correccion', 'Observado'], true)
    && empty($data['edicion_bloqueada']);

// Recuperar informes de la semana
$datos_diario = $controller->gestionarInformeDiario($id_usuario, $data['fecha_informe'], $idProyectoContexto);
$informes_semana = $datos_diario['informes_semana'] ?? [];

$es_sede_central = $idProyectoContexto === \App\Models\AsistenciaModel::SEDE_CENTRAL_PROYECTO_ID;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Informe Diario</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        /* Estilos específicos para informe diario dentro de .content */
        .content .actividad-bloque {
            border: 1px solid #e5e7eb;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            background-color: #fff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            min-width: 0;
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
            min-width: 0;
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
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .content .upload-section input[type="file"] {
            flex: 1 1 200px;
            min-width: 0;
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

        /* Checkbox personalizado */
        .content .form-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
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
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130b">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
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

            <h2>Editar Informe Diario -
                <?= htmlspecialchars(FechaHelper::conDiaSemana($data['fecha_informe'] ?? date('Y-m-d'))) ?>
                <a class="help-context-link"
                    href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=informe-diario"
                    title="Ver la guía del Informe Diario">? Ayuda</a>
            </h2>
            <p>Estado: <strong><?= strtoupper($data['estado_informe'] ?? 'BORRADOR') ?></strong> <span style="background: #fbbf24; padding: 2px 6px; border-radius: 4px; font-size: 0.8em; margin-left: 10px;">Modo Edición Especial</span></p>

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
                <input type="hidden" name="id_proyecto" value="<?= $idProyectoContexto ?>">
                <input type="hidden" name="fecha_target" value="<?= htmlspecialchars($_GET['fecha'] ?? '') ?>">

                <div class="informe-documento">
                    <?php require __DIR__ . '/_editorInformeDiario.php'; ?>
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
                    <div class="alert alert-info" style="margin-top:20px;">
                        <?php if (!empty($data['edicion_bloqueada'])): ?>
                            El informe supera los 30 días y ya no se puede editar ni guardar.
                        <?php else: ?>
                            El informe ya fue enviado, aprobado o archivado y no puede ser modificado.
                        <?php endif; ?>
                    </div>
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

            <?php
            $versiones = $data['versiones'] ?? [];
            $versionActual = $data['version_actual'] ?? 1;
            require __DIR__ . '/_versionesInforme.php';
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
                                        <a href="<?= BASE_PATH ?>index.php?uri=informes/editarInformeDiarioDeLaSemana&id=<?= $infSem['id_informe'] ?>&proyecto=<?= $idProyectoContexto ?>"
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

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <?php if ($esEditable): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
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
