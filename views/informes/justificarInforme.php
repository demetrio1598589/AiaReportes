<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\InformeModel;
use App\Utils\FechaHelper;

// Verificar sesión y rol para esta pagina
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'] ?? null;

if (!$usuario) {
    header("Location: /login");
    exit;
}

$informeModel = new InformeModel();
$usuario_id = $usuario['id_usuario'];

$mensaje = "";
$error = "";

// Manejo del formulario de justificación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['justificar_btn'])) {
    $fecha_seleccionada = $_POST['fecha_asistencia'] ?? ''; // id_asistencia|id_proyecto|fecha|id_informe
    $motivo = $_POST['motivo'] ?? '';
    $evidencia = $_FILES['evidencia'] ?? null;

    if (empty($fecha_seleccionada) || empty($motivo)) {
        $error = "Debe seleccionar un registro y proporcionar un motivo.";
    } else {
        $partes = explode('|', $fecha_seleccionada);
        $id_asistencia = ($partes[0] === 'NULL') ? null : $partes[0];
        $id_proyecto = $partes[1] ?? '';
        $fecha = $partes[2] ?? '';
        $id_informe = $partes[3] ?? '';

        // Si no hay id_informe, crearlo como borrador retroactivo
        if (empty($id_informe)) {
            $id_informe = $informeModel->crearInformeRetroactivo($usuario_id, $id_asistencia, $id_proyecto, $fecha);
        }

        // Subir evidencia si existe
        $ruta_archivo = null;
        if (!empty($evidencia['name']) && $evidencia['error'] === UPLOAD_ERR_OK) {
            $nombre_archivo = time() . "_" . basename($evidencia['name']);

            // Ruta relativa desde public/Uploads/informes/
            $rel_path = "{$usuario_id}/justificaciones/";
            // Ruta absoluta en el servidor
            $upload_dir = __DIR__ . "/../../public/Uploads/informes/" . $rel_path;

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $ruta_destino = $upload_dir . $nombre_archivo;
            if (move_uploaded_file($evidencia['tmp_name'], $ruta_destino)) {
                $ruta_archivo = $rel_path . $nombre_archivo;
            } else {
                $error = "No se pudo subir la evidencia.";
            }
        }

        if (empty($error)) {
            try {
                if ($informeModel->crearJustificacion($id_informe, $usuario_id, $motivo, $ruta_archivo)) {
                    $mensaje = "Justificación enviada correctamente y está pendiente de aprobación.";
                } else {
                    $error = "No se pudo registrar la justificación.";
                }
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Ya existe una justificación para el informe seleccionado.";
                } else {
                    $error = "Error en la base de datos: " . $e->getMessage();
                }
            }
        }
    }
}

// Obtener la data para el select
$asistenciasEInformes = $informeModel->obtenerInformesParaJustificar($usuario_id);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Justificar Informe - Sistema de Asistencia</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .form-group select,
        .form-group textarea,
        .form-group input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .alert-success {
            padding: 15px;
            background-color: #d4edda;
            color: #155724;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .alert-danger {
            padding: 15px;
            background-color: #f8d7da;
            color: #721c24;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .btn-send {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }

        .btn-send:hover {
            background-color: #0056b3;
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Justificar Informe</h2>
                <p>Solicita una justificación para editar un informe enviado o por un informe no entregado a tiempo.</p>
            </div>

            <?php if (!empty($mensaje)): ?>
                <div class="alert-success"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="fecha_asistencia">Selecciona el Informe / Fecha:</label>
                    <select name="fecha_asistencia" id="fecha_asistencia" required>
                        <option value="">-- Seleccione un registro --</option>
                        <?php foreach ($asistenciasEInformes as $row):
                            $fecha_fmt = FechaHelper::formatoCortoConDia($row['fecha']);
                            $estado = $row['estado_informe'] ?? 'No Entregado';
                            $id_informe = $row['id_informe'] ?? '';

                            // id_asistencia | id_proyecto | fecha | id_informe
                            $val = ($row['id_asistencia'] ?? 'NULL') . '|' . $row['id_proyecto'] . '|' . ($row['fecha'] ?? '') . '|' . $id_informe;

                            $tipo = $row['tipo_display'] ?? 'Diario';
                            $texto = "[$tipo] Fecha: $fecha_fmt - Estado: " . strtoupper($estado);
                            if (!empty($row['titulo_informe'])) {
                                $texto .= " (" . htmlspecialchars($row['titulo_informe']) . ")";
                            }
                            ?>
                            <option value="<?= htmlspecialchars($val) ?>">
                                <?= $texto ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="motivo">Motivo de la justificación:</label>
                    <textarea name="motivo" id="motivo"
                        placeholder="Ej: No se envió a tiempo por falta de internet y no se sincronizó..."
                        required></textarea>
                </div>

                <div class="form-group">
                    <label for="evidencia">Evidencia Opcional (Foto o documento):</label>
                    <input type="file" name="evidencia" id="evidencia" accept="image/*,.pdf,.doc,.docx">
                    <small>Permitido: Imágenes y documentos (PDF, DOC).</small>
                </div>

                <div class="actions">
                    <button type="submit" name="justificar_btn" class="btn-send">Enviar Justificación</button>
                    <a href="gestionInformes"
                        style="margin-left: 15px; text-decoration: underline; color: #555;">Cancelar</a>
                </div>
            </form>

        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
