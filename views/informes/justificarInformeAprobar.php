<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\InformeModel;
use App\Utils\FechaHelper;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Administrador_Oficina']);

$usuario_revisor = $_SESSION['user'] ?? null;
$informeModel = new InformeModel();

$rolRevisor = strtolower((string) ($_SESSION['user_role'] ?? ''));
$esResidenteObra = $rolRevisor === 'residente_obra';
$proyectoRevisor = 0;
if ($esResidenteObra) {
    $proyectoRevisor = (int) ((new \App\Models\AsistenciaModel())
        ->obtenerProyectoActual((int) ($usuario_revisor['id_usuario'] ?? 0)) ?? 0);
}

$mensaje = "";
$error = "";

// Manejo de Aprobación/Rechazo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['evaluar_btn'])) {
    $id_justificacion = $_POST['id_justificacion'] ?? '';
    $accion = $_POST['accion'] ?? ''; // Aprobado o Rechazado
    $comentario = $_POST['comentario'] ?? '';

    if (empty($id_justificacion) || empty($accion)) {
        $error = "Faltan datos para procesar la evaluación.";
    } elseif ($esResidenteObra
        && ($proyectoRevisor <= 0
            || $informeModel->obtenerProyectoDeJustificacion((int) $id_justificacion) !== $proyectoRevisor)) {
        $error = "Solo puede evaluar justificaciones de su proyecto asignado.";
    } else {
        if ($informeModel->evaluarJustificacionInforme($id_justificacion, $accion, $usuario_revisor['id_usuario'], $comentario)) {
            $mensaje = "Justificación " . ($accion === 'Aprobado' ? "aprobada" : "rechazada") . " correctamente.";
        } else {
            $error = "Error al procesar la evaluación.";
        }
    }
}

if ($esResidenteObra && $proyectoRevisor <= 0) {
    // Sin proyecto asignado no debe ver justificaciones de otros proyectos.
    $justificaciones = [];
} else {
    $justificaciones = $informeModel->obtenerJustificacionesPendientes($esResidenteObra ? $proyectoRevisor : null);
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aprobar Justificaciones - Sistema de Asistencia</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .just-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
        }

        .just-card:hover {
            transform: translateY(-2px);
        }

        .just-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .just-user {
            font-weight: bold;
            color: var(--primary);
            font-size: 1.1rem;
        }

        .just-date {
            font-size: 0.85rem;
            color: #666;
        }

        .just-body p {
            margin: 8px 0;
        }

        .just-motive {
            background: #f9fafb;
            padding: 10px;
            border-radius: 6px;
            font-style: italic;
            border-left: 3px solid var(--primary);
        }

        .just-evidence {
            margin-top: 10px;
        }

        .just-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn-approve {
            background-color: #10b981;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-reject {
            background-color: #ef4444;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .comment-box {
            width: 100%;
            margin-top: 10px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .badge-type {
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            background: #eef2ff;
            color: #4f46e5;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Aprobar Justificaciones de Informes</h2>
                <p>Gestiona las solicitudes de justificación del personal.</p>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert-success"
                    style="padding:15px; background:#dcfce7; color:#166534; border-radius:8px; margin-bottom:20px;">
                    <?= $mensaje ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert-danger"
                    style="padding:15px; background:#fee2e2; color:#991b1b; border-radius:8px; margin-bottom:20px;">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if (empty($justificaciones)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <p>No hay justificaciones pendientes de revisión.</p>
                </div>
            <?php else: ?>
                <div class="just-list">
                    <?php foreach ($justificaciones as $just): ?>
                        <div class="just-card">
                            <div class="just-header">
                                <div>
                                    <span
                                        class="just-user"><?= htmlspecialchars($just['nombres'] . " " . $just['apellidos']) ?></span>
                                    <br>
                                    <small>DNI: <?= $just['dni'] ?></small>
                                </div>
                                <div style="text-align: right;">
                                    <span class="badge-type"><?= strtoupper($just['tipo_informe'] ?? 'DIARIO') ?></span>
                                    <div class="just-date"><?= htmlspecialchars(FechaHelper::fechaHoraConDia($just['fecha_solicitud'])) ?></div>
                                </div>
                            </div>

                            <div class="just-body">
                                <p><strong>Informe de Fecha:</strong>
                                    <?= htmlspecialchars(FechaHelper::conDiaSemana($just['fecha_informe'])) ?>
                                </p>
                                <p><strong>Proyecto:</strong> <?= htmlspecialchars($just['nombre_proyecto']) ?></p>
                                <p><strong>Motivo:</strong></p>
                                <div class="just-motive"><?= nl2br(htmlspecialchars($just['motivo'])) ?></div>

                                <p><strong>Evidencia:</strong></p>
                                <?php if (!empty($just['evidencia_ruta'])):
                                    $ext = strtolower(pathinfo($just['evidencia_ruta'], PATHINFO_EXTENSION));
                                    $es_imagen = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                                    $ruta_full = (defined('BASE_PATH') ? BASE_PATH : '') . "public/Uploads/informes/" . $just['evidencia_ruta'];
                                    ?>
                                    <div class="just-evidence">
                                        <?php if ($es_imagen): ?>
                                            <a href="<?= $ruta_full ?>" target="_blank" title="Click para ver en tamaño completo">
                                                <img src="<?= $ruta_full ?>" alt="Evidencia"
                                                    style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 1px solid #ddd; object-fit: cover; display: block; margin-bottom: 5px;">
                                                <small style="text-decoration: underline; color: var(--primary);">🔍 Ver imagen
                                                    completa</small>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= $ruta_full ?>" target="_blank" class="btn"
                                                style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: #6366f1; color: white; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.85rem;">
                                                <span>📄 Ver Documento (<?= strtoupper($ext) ?>)</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <p style="color: #94a3b8; font-style: italic; font-size: 0.9rem;">Sin evidencias adjuntas</p>
                                <?php endif; ?>
                            </div>

                            <form method="POST" class="just-actions">
                                <input type="hidden" name="id_justificacion" value="<?= $just['id_justificacion'] ?>">
                                <div style="flex-grow: 1;">
                                    <input type="text" name="comentario" class="comment-box"
                                        placeholder="Comentario opcional...">
                                </div>
                                <button type="submit" name="evaluar_btn" value="1" class="btn-approve"
                                    onclick="this.form.accion.value='Aprobado'">Aprobar</button>
                                <button type="submit" name="evaluar_btn" value="1" class="btn-reject"
                                    onclick="this.form.accion.value='Rechazado'">Rechazar</button>
                                <input type="hidden" name="accion" value="">
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
