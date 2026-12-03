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
$usuario_id = $_SESSION['user']['id_usuario'];
$informe_id = $_GET['id'] ?? null;

$controller = new InformeController();
$data = $controller->verInforme($informe_id, $usuario_id);

if (!$data) {
    die("Informe no encontrado o permisos insuficientes.");
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Ver Informe Diario</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .actividad-bloque {
            border: 1px solid #ccc;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            background-color: #f9f9f9;
        }

        .actividad-header {
            margin-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 10px;
        }

        .fotos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
            margin-bottom: 10px;
        }

        .foto-item {
            position: relative;
            border: 1px solid #ddd;
            padding: 5px;
            background: #fff;
            cursor: pointer;
            height: 120px;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .foto-item img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }

        .semana-btn {
            background: #3b82f6;
            color: #fff;
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }

        .semana-btn:hover {
            background: #2563eb;
        }

        /* Actividad Responsive Layout */
        .actividad-body {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }

        @media (min-width: 768px) {
            .actividad-body {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* Lightbox */
        .lightbox-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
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
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            user-select: none;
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
            <a href="<?= BASE_PATH ?>index.php?uri=informes/informeDiario&fecha=<?= urlencode((string) $data['fecha_informe']) ?>&proyecto=<?= (int) $data['id_proyecto'] ?>"
                style="color: #3b82f6; text-decoration: none;">&larr; Volver al Informe de Hoy</a>

            <!-- Los avisos de revisión (revision_ok / revision_error) se muestran
                dentro del panel de observaciones, arriba de la tarjeta. -->

            <h2 style="margin-top:20px;">Informe Diario - <?= htmlspecialchars(FechaHelper::conDiaSemana($data['fecha_informe'])) ?></h2>
            <p class="report-hub-project"><?= htmlspecialchars((string) ($data['nombre_proyecto'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            <p>Estado: <strong><?= strtoupper($data['estado_informe']) ?></strong>
                · Versión actual: <strong>v<?= max(1, (int) ($data['version_actual'] ?? 1)) ?></strong>
            </p>

            <div class="informe-documento">
            <?php if (!empty($data['contenido_html'])): ?>
                <div class="informe-editor">
                    <div class="informe-editor-header">
                        <h3>Documento del informe</h3>
                    </div>
                    <div class="informe-html"><?= $data['contenido_html'] ?></div>
                </div>
            <?php else: ?>
            <div class="documento-actividades">
                <div class="informe-editor-header">
                    <h3>Actividades del informe</h3>
                    <span class="documento-hint">Forman parte del mismo documento</span>
                </div>
                <div class="actividades-wrapper" id="actividades-container">
                <?php
                $detalles = $data['detalles'] ?? [];
                if (empty($detalles)):
                    ?>
                    <p>No se registraron actividades en este informe.</p>
                    <?php
                else:
                    foreach ($detalles as $idx => $det):
                        ?>
                        <div class="actividad-bloque">
                            <div class="actividad-header">
                                <h4 style="margin:0;">Actividad <?= $idx + 1 ?></h4>
                            </div>
                            <div class="actividad-body">
                                <div class="form-group">
                                    <label>Título de la actividad:</label>
                                    <div class="actividad-titulo"><?= htmlspecialchars($det['titulo_actividad'] ?? '') ?></div>
                                </div>
                                <div class="form-group">
                                    <label>Descripción de la actividad:</label>
                                    <?php if (!empty($det['descripcion_es_html'])): ?>
                                        <div class="informe-html"><?= $det['descripcion_actividad'] ?></div>
                                    <?php else: ?>
                                        <div class="actividad-descripcion" style="white-space: pre-wrap;"><?= htmlspecialchars($det['descripcion_actividad'] ?? '') ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($det['fotos'])): ?>
                                <h5 style="margin-top:10px; margin-bottom:5px;">Fotos de la actividad:</h5>
                                <div class="fotos-grid">
                                    <?php foreach ($det['fotos'] as $foto): ?>
                                        <div class="foto-item"
                                            onclick="abrirLightbox('<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/Uploads/informes/<?= $foto['ruta_archivo'] ?>')">
                                            <img
                                                src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/Uploads/informes/<?= $foto['ruta_archivo'] ?>">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="font-size:0.9em; color:#666;">Sin fotos adjuntas.</p>
                            <?php endif; ?>
                        </div>
                        <?php
                    endforeach;
                endif;
                ?>
                </div>
            </div>
            <?php endif; ?>
            </div>

            <?php
            $versiones = $data['versiones'] ?? [];
            $versionActual = $data['version_actual'] ?? 1;
            $idInforme = (int) ($data['id_informe'] ?? 0);
            $rutaRegresoVersiones = 'informes/verInformeDiario';
            require __DIR__ . '/_versionesInforme.php';
            ?>

            <?php
            $observaciones = $data['observaciones'] ?? [];
            $obsResumen = $data['obs_resumen'] ?? [];
            $modoPanel = 'redactor';
            $estadoInforme = $data['estado_informe'] ?? 'Borrador';
            $puedeSubsanar = in_array($estadoInforme, ['Observado', 'En Correccion', 'En Revision'], true);
            $puedeGestionar = false;
            $destino = 'ver_diario';
            $fechaDestino = $data['fecha_informe'] ?? date('Y-m-d');
            require __DIR__ . '/_observacionesInforme.php';
            ?>

        </main>
    </div>

    <!-- Lightbox Modal -->
    <div id="lightbox" class="lightbox-modal" onclick="cerrarLightbox()">
        <span class="lightbox-close">&times;</span>
        <img class="lightbox-content" id="img-lightbox">
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        function abrirLightbox(src) {
            document.getElementById('img-lightbox').src = src;
            document.getElementById('lightbox').style.display = 'flex';
        }

        function cerrarLightbox() {
            document.getElementById('lightbox').style.display = 'none';
        }
    </script>
</body>

</html>
