<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
use App\Models\UsuarioModel;

$id_usuario = $_SESSION['user']['id_usuario'];
$mensaje = '';
$uploadDir = dirname(__DIR__, 2) . '/public/Uploads/perfiles/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userModel = new UsuarioModel();
    $guardadoExitoso = false;
    $newName = '';

    if (!empty($_POST['foto_base64'])) {
        $imgData = $_POST['foto_base64'];
        $imgData = str_replace('data:image/jpeg;base64,', '', $imgData);
        $imgData = str_replace('data:image/png;base64,', '', $imgData);
        $imgData = str_replace(' ', '+', $imgData);
        $data = base64_decode($imgData);

        $newName = 'user_' . $id_usuario . '_' . time() . '.jpg';
        $destination = $uploadDir . $newName;

        if (file_put_contents($destination, $data)) {
            $guardadoExitoso = true;
        } else {
            $mensaje = "<div class='alert error'>Error al guardar la captura de la cámara.</div>";
        }
    } elseif (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['foto_perfil'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($ext, $allowed)) {
            $newName = 'user_' . $id_usuario . '_' . time() . '.' . $ext;
            $destination = $uploadDir . $newName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $guardadoExitoso = true;
            } else {
                $mensaje = "<div class='alert error'>Error al mover el archivo subido.</div>";
            }
        } else {
            $mensaje = "<div class='alert error'>Formato no permitido. Use JPG, PNG o GIF.</div>";
        }
    } else {
        $mensaje = "<div class='alert error'>Por favor, seleccione un archivo o tome una foto.</div>";
    }

    if ($guardadoExitoso) {
        if ($userModel->actualizarFotoPerfil($id_usuario, ['foto_perfil' => $newName])) {
            $_SESSION['user']['foto_perfil'] = $newName;
            $mensaje = "<div class='alert success'>Foto de perfil actualizada correctamente.</div>";
        } else {
            $mensaje = "<div class='alert error'>Error al guardar en la base de datos.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Actualizar Foto</title>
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

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            justify-content: center;
        }

        .tab-btn {
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            border-radius: 6px;
            cursor: pointer;
            color: #4b5563;
            font-weight: bold;
            width: 50%;
        }

        .tab-btn.active {
            background: #10b981;
            color: #fff;
            border-color: #10b981;
        }

        input[type="file"] {
            width: 100%;
            padding: 40px 15px;
            text-align: center;
            background: #f9fafb;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            cursor: pointer;
            box-sizing: border-box;
        }

        input[type="file"]:hover {
            border-color: #10b981;
        }

        #videoElement {
            width: 100%;
            max-height: 300px;
            border-radius: 8px;
            background: #000;
            display: none;
            margin-bottom: 10px;
        }

        .btn-capture {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: bold;
        }

        .btn-capture:hover {
            background: #2563eb;
        }

        .btn-submit {
            background: #10b981;
            color: #fff;
            padding: 12px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: bold;
            transition: background 0.3s;
        }

        .btn-submit:hover {
            background: #059669;
        }

        .btn-cancel {
            background: #ef4444;
            color: #fff;
            padding: 12px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: bold;
            transition: background 0.3s;
        }

        .btn-cancel:hover {
            background: #dc2626;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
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
                <h2>Mi Perfil</h2>
            </div>

            <div class="profile-card">
                <h3>Actualizar Foto de Perfil</h3>
                <?= $mensaje ?>

                <form method="POST" enctype="multipart/form-data" id="profileForm">

                    <div id="step1">
                        <div class="tabs" id="tabsContainer">
                            <button type="button" class="tab-btn active" id="btnTabFile">📁 Elegir Archivo</button>
                            <button type="button" class="tab-btn" id="btnTabCamera">📷 Tomar Foto</button>
                        </div>

                        <div id="fileSection">
                            <input type="file" name="foto_perfil" id="fotoInput" accept="image/*">
                        </div>

                        <div id="cameraSection" style="display: none;">
                            <video id="videoElement" autoplay playsinline></video>
                            <button type="button" class="btn-capture" id="btnCapture">📸 Capturar Foto</button>
                        </div>
                    </div>

                    <div id="step2" style="display: none;">
                        <div id="previewContainer"
                            style="border: 2px solid #10b981; border-radius: 8px; padding: 10px; text-align: center; background: #f8fafc;">
                            <h4 style="margin-bottom: 10px; color: #4b5563;">Vista Previa</h4>
                            <img id="imagePreview" src="" alt="Vista previa"
                                style="max-width: 100%; max-height: 250px; border-radius: 8px;">
                        </div>

                        <div class="action-buttons">
                            <button type="submit" class="btn-submit" id="btnSubmit">✔️ Subir Foto</button>
                            <button type="button" class="btn-cancel" id="btnCancel">❌ Cancelar</button>
                        </div>
                    </div>

                    <canvas id="canvasElement" style="display: none;"></canvas>
                    <input type="hidden" name="foto_base64" id="fotoBase64">

                    <a href="<?= app_navigation_return_url('perfil', 'perfil/perfilUsuario') ?>" class="btn-back">Volver al Perfil</a>
                </form>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        // Referencias DOM
        const step1 = document.getElementById('step1');
        const step2 = document.getElementById('step2');
        const btnTabFile = document.getElementById('btnTabFile');
        const btnTabCamera = document.getElementById('btnTabCamera');
        const fileSection = document.getElementById('fileSection');
        const cameraSection = document.getElementById('cameraSection');

        const fotoInput = document.getElementById('fotoInput');
        const videoElement = document.getElementById('videoElement');
        const canvasElement = document.getElementById('canvasElement');
        const fotoBase64 = document.getElementById('fotoBase64');
        const imagePreview = document.getElementById('imagePreview');
        const btnCapture = document.getElementById('btnCapture');
        const btnCancel = document.getElementById('btnCancel');

        let stream = null;

        // --- SECUENCIA: PASAR AL PASO 2 (VISTA PREVIA) ---
        function mostrarPaso2(src) {
            imagePreview.setAttribute('src', src);
            step1.style.display = 'none';
            step2.style.display = 'block';
            detenerCamara(); // Apagamos la luz de la cámara si estaba prendida
        }

        // --- SECUENCIA: VOLVER AL PASO 1 (CANCELAR) ---
        btnCancel.addEventListener('click', () => {
            fotoInput.value = '';
            fotoBase64.value = '';
            imagePreview.setAttribute('src', '');

            step2.style.display = 'none';
            step1.style.display = 'block';

            // Si la pestaña actual era la cámara, volver a encenderla
            if (btnTabCamera.classList.contains('active')) {
                iniciarCamara();
            }
        });

        // --- NAVEGACIÓN ENTRE PESTAÑAS (ARCHIVO / CÁMARA) ---
        btnTabFile.addEventListener('click', () => {
            btnTabFile.classList.add('active');
            btnTabCamera.classList.remove('active');
            fileSection.style.display = 'block';
            cameraSection.style.display = 'none';
            detenerCamara();
        });

        btnTabCamera.addEventListener('click', async () => {
            btnTabCamera.classList.add('active');
            btnTabFile.classList.remove('active');
            fileSection.style.display = 'none';
            cameraSection.style.display = 'block';
            await iniciarCamara();
        });

        // --- LÓGICA: ELEGIR ARCHIVO ---
        fotoInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file && file.type.match('image.*')) {
                const reader = new FileReader();
                reader.onload = function () {
                    mostrarPaso2(this.result);
                };
                reader.readAsDataURL(file);
            } else {
                alert('Por favor, selecciona un archivo de imagen válido.');
                this.value = '';
            }
        });

        // --- LÓGICA: TOMAR FOTO (CÁMARA) ---
        async function iniciarCamara() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: true });
                videoElement.srcObject = stream;
                videoElement.style.display = 'block';
            } catch (error) {
                alert("No se pudo acceder a la cámara. Revisa los permisos.");
                btnTabFile.click(); // Regresa a la pestaña de archivo si falla
            }
        }

        function detenerCamara() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                videoElement.style.display = 'none';
            }
        }

        btnCapture.addEventListener('click', () => {
            canvasElement.width = videoElement.videoWidth;
            canvasElement.height = videoElement.videoHeight;
            const context = canvasElement.getContext('2d');
            context.drawImage(videoElement, 0, 0, canvasElement.width, canvasElement.height);

            const dataURL = canvasElement.toDataURL('image/jpeg');
            fotoBase64.value = dataURL;

            mostrarPaso2(dataURL);
        });
    </script>
</body>

</html>
