<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
use App\Models\UsuarioModel;

$id_usuario = $_SESSION['user']['id_usuario'];
$mensaje = '';
$uploadDir = __DIR__ . '/../../public/Uploads/firmas/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$userModel = new UsuarioModel();
$userData = $userModel->obtenerUsuarioPorId($id_usuario);

// --- FUNCIÓN AUXILIAR: Combinar firma con logo ---
function combinarFirmaConLogo($firmaTmp, $firmaExt, $logoPath, $destino)
{
    // Crear recurso de imagen de la firma subida
    $srcFirma = null;
    if ($firmaExt === 'png') {
        $srcFirma = imagecreatefrompng($firmaTmp);
    } else if ($firmaExt === 'jpg' || $firmaExt === 'jpeg') {
        $srcFirma = imagecreatefromjpeg($firmaTmp);
    }

    if (!$srcFirma) {
        return false;
    }

    // Cargar el logo de la empresa
    if (!file_exists($logoPath)) {
        imagedestroy($srcFirma);
        return false;
    }

    $logoImg = imagecreatefrompng($logoPath);
    if (!$logoImg) {
        imagedestroy($srcFirma);
        return false;
    }

    // Obtener dimensiones
    $logoW = imagesx($logoImg);
    $logoH = imagesy($logoImg);
    $firmaW = imagesx($srcFirma);
    $firmaH = imagesy($srcFirma);

    // Calcular dimensiones del lienzo (Canvas)
    $canvasW = $logoW + $firmaW + 20; // +20px de espacio entre ambos
    $canvasH = max($logoH, $firmaH);

    // Crear lienzo transparente
    $canvas = imagecreatetruecolor($canvasW, $canvasH);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
    imagefill($canvas, 0, 0, $transparent);

    // Pegar Logo a la izquierda (centrado verticalmente)
    $logoY = ($canvasH - $logoH) / 2;
    imagecopy($canvas, $logoImg, 0, $logoY, 0, 0, $logoW, $logoH);

    // Pegar Firma a la derecha del logo
    $firmaY = ($canvasH - $firmaH) / 2;
    imagecopy($canvas, $srcFirma, $logoW + 20, $firmaY, 0, 0, $firmaW, $firmaH);

    // Guardar resultado final
    $resultado = imagepng($canvas, $destino);

    // Liberar memoria
    imagedestroy($canvas);
    imagedestroy($logoImg);
    imagedestroy($srcFirma);

    return $resultado;
}

// --- PROCESAR ELIMINACIÓN ---
if (isset($_POST['accion']) && $_POST['accion'] === 'eliminar') {
    $firmaActual = $userData['firma_digital'] ?? '';
    if (!empty($firmaActual)) {
        $rutaFisica = $uploadDir . $firmaActual;
        if (file_exists($rutaFisica)) {
            unlink($rutaFisica);
        }
        if ($userModel->actualizarFirmaDigital($id_usuario, ['firma_digital' => null])) {
            $_SESSION['user']['firma_digital'] = null;
            $mensaje = "<div class='alert success'>Firma digital eliminada correctamente.</div>";
            $userData['firma_digital'] = null; // Actualizar para la vista
        } else {
            $mensaje = "<div class='alert error'>Error al actualizar la base de datos.</div>";
        }
    }
}

// --- PROCESAR SUBIDA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['firma_archivo'])) {
    $file = $_FILES['firma_archivo'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png'];

        if (in_array($ext, $allowed)) {
            $logoPath = __DIR__ . '/../../public/img/logoFirma.png';
            $newName = 'firma_' . $id_usuario . '_' . time() . '.png';
            $destination = $uploadDir . $newName;
            $gdAvailable = extension_loaded('gd');
            $logoExists = file_exists($logoPath);

            $guardadoExitoso = false;

            // Intentar combinar firma con logo si GD está disponible
            if ($gdAvailable && $logoExists) {
                if (combinarFirmaConLogo($file['tmp_name'], $ext, $logoPath, $destination)) {
                    $guardadoExitoso = true;
                    $mensajeExito = "Firma y logo de empresa combinados correctamente.";
                } else {
                    // Si la función falla, intenta guardar solo la imagen
                    $newName = 'firma_' . $id_usuario . '_' . time() . '.' . $ext;
                    $destination = $uploadDir . $newName;
                    if (move_uploaded_file($file['tmp_name'], $destination)) {
                        $guardadoExitoso = true;
                        $mensajeExito = "Firma guardada correctamente.";
                    } else {
                        $mensaje = "<div class='alert error'>Error al guardar la firma digital.</div>";
                    }
                }
            } else {
                // Guardar firma sin logo (fallback)
                $newName = 'firma_' . $id_usuario . '_' . time() . '.' . $ext;
                $destination = $uploadDir . $newName;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $guardadoExitoso = true;
                    $mensajeExito = "Firma guardada correctamente.";
                } else {
                    $mensaje = "<div class='alert error'>Error al guardar la firma digital.</div>";
                }
            }

            // Si se guardó exitosamente, actualizar en BD
            if ($guardadoExitoso) {
                $firmaAnterior = $userData['firma_digital'] ?? '';
                if (!empty($firmaAnterior) && file_exists($uploadDir . $firmaAnterior)) {
                    unlink($uploadDir . $firmaAnterior);
                }

                if ($userModel->actualizarFirmaDigital($id_usuario, ['firma_digital' => $newName])) {
                    $_SESSION['user']['firma_digital'] = $newName;
                    $mensaje = "<div class='alert success'>" . $mensajeExito . "</div>";
                    $userData = $userModel->obtenerUsuarioPorId($id_usuario);
                } else {
                    $mensaje = "<div class='alert error'>Error al actualizar la base de datos.</div>";
                }
            }
        } else {
            $mensaje = "<div class='alert error'>Formato no permitido. Use JPG o PNG.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Actualizar Firma Digital</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>

    <style>
        .profile-card {
            background: #fff;
            border-radius: 12px;
            padding: 30px;
            max-width: 650px;
            margin: 20px auto;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        .profile-card h3 {
            text-align: center;
            margin-bottom: 20px;
            color: #111827;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            text-align: center;
        }

        .alert.success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #34d399;
        }

        .alert.error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #f87171;
        }

        .current-signature {
            text-align: center;
            margin-bottom: 25px;
            padding: 20px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }

        .current-signature img {
            max-width: 100%;
            max-height: 150px;
            border: 1px solid #ddd;
            padding: 5px;
            background: white;
        }

        input[type="file"] {
            width: 100%;
            padding: 40px 15px;
            text-align: center;
            background: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            cursor: pointer;
            box-sizing: border-box;
        }

        input[type="file"]:hover {
            border-color: #3b82f6;
        }

        .btn-submit {
            background: #3b82f6;
            color: #fff;
            padding: 12px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: bold;
            margin-top: 15px;
        }

        .btn-submit:hover {
            background: #2563eb;
        }

        .btn-delete {
            background: #ef4444;
            color: #fff;
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            margin-top: 10px;
        }

        .btn-delete:hover {
            background: #dc2626;
        }

        .btn-back {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: #4b5563;
            text-decoration: none;
            font-weight: 500;
        }

        .btn-back:hover {
            text-decoration: underline;
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Firma Digital</h2>
            </div>

            <div class="profile-card">
                <h3>Gestión de Firma Digital</h3>
                <?= $mensaje ?>

                <div class="current-signature">
                    <p style="margin-bottom: 10px; font-weight: bold; color: #374151;">Firma Actual:</p>
                    <?php if (!empty($userData['firma_digital'])): ?>
                        <img src="<?= (defined('BASE_PATH') ? BASE_PATH : '') ?>public/Uploads/firmas/<?= $userData['firma_digital'] ?>"
                            alt="Firma Digital">
                        <form method="POST" style="margin-top: 10px;"
                            onsubmit="return confirm('¿Está seguro de eliminar su firma actual?');">
                            <input type="hidden" name="accion" value="eliminar">
                            <button type="submit" class="btn-delete">🗑️ Eliminar Firma</button>
                        </form>
                    <?php else: ?>
                        <p style="color: #6b7280; font-style: italic;">No se ha registrado una firma digital.</p>
                    <?php endif; ?>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <label style="display: block; margin-bottom: 10px; font-weight: bold; color: #374151;">Subir nueva
                        firma:</label>
                    <input type="file" name="firma_archivo" id="firmaInput" accept="image/*" required>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 5px;">Formatos permitidos: JPG, PNG, GIF. Se
                        recomienda fondo transparente o blanco.</p>

                    <button type="submit" class="btn-submit">📤 Subir Firma</button>
                    <a href="<?= app_navigation_return_url('perfil', 'perfil/perfilUsuario') ?>" class="btn-back">Volver al Perfil</a>
                </form>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
