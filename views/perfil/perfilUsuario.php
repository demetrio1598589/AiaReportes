<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

use App\Models\UsuarioModel;

// Validar que exista la sesión del usuario
if (!isset($_SESSION['user']['id_usuario'])) {
    header('Location: ?uri=login');
    exit();
}
$id_usuario = $_SESSION['user']['id_usuario'];
$userModel = new UsuarioModel();
$userData = $userModel->obtenerUsuarioPorId($id_usuario);

// Obtener datos adicionales (horario, área, cargos)
$horario = $userModel->obtenerHorarioUsuario($id_usuario);
$area = $userModel->obtenerAreaPrincipal($id_usuario);
$cargos = $userModel->obtenerCargosUsuario($id_usuario);

//require_once __DIR__ . '/../../models/ProyectoModel.php';
$proyectoModel = new \App\Models\ProyectoModel();
$proyectosAsignados = $proyectoModel->getByUsuario($id_usuario);

// --- LÓGICA DE FOTO ROBUSTA ---
$foto = trim($userData['foto_perfil'] ?? '');
$baseUrl = rtrim(defined('BASE_PATH') ? BASE_PATH : '/', '/');

// Imagen por defecto
$fotoPath = $baseUrl . '/public/img/user-icon.png';

if (!empty($foto) && $foto !== 'default_user.png' && $foto !== 'user-icon.png') {
    // Verificamos existencia física de forma absoluta
    $fileRelativePath = 'public/Uploads/perfiles/' . $foto;
    $fileAbsolutePath = dirname(__DIR__, 2) . '/' . $fileRelativePath;

    if (file_exists($fileAbsolutePath)) {
        $fotoPath = $baseUrl . '/' . $fileRelativePath;
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Perfil de Colaborador</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/menu.js"></script>
    <style>
        .profile-card {
            background: #fff;
            border-radius: 12px;
            padding: 30px;
            max-width: 100%;
            margin: 0;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            align-items: center;
        }

        /* En pantallas pequeñas: apilar en 1 columna */
        @media (max-width: 768px) {
            .profile-card {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
                text-align: center;
            }
        }

        .foto {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 300px;
        }

        @media (max-width: 768px) {
            .foto {
                min-height: auto;
            }
        }

        .profile-img-large {
            width: 250px;
            height: 250px;
            border-radius: 12px;
            object-fit: cover;
            border: 4px solid #030366;
        }

        @media (max-width: 768px) {
            .profile-img-large {
                width: 180px;
                height: 180px;
            }
        }

        .datos {
            text-align: left;
        }

        @media (max-width: 768px) {
            .datos {
                text-align: center;
            }
        }

        .datos h3 {
            margin: 0 0 10px 0;
            font-size: 1.8rem;
        }

        @media (max-width: 768px) {
            .datos h3 {
                font-size: 1.4rem;
            }
        }

        .status {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: bold;
            display: inline-block;
        }

        .status.activo {
            background: #d1fae5;
            color: #065f46;
        }

        .status.inactivo {
            background: #fee2e2;
            color: #991b1b;
        }

        .profile-details {
            grid-column: 1 / -1;
            margin-top: 0;
            text-align: left;
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }

        @media (max-width: 768px) {
            .profile-details {
                grid-column: 1;
            }
        }

        .profile-details p {
            margin: 10px 0;
            border-bottom: 1px solid #eee;
            padding-bottom: 8px;
        }

        .profile-details p:last-child {
            border-bottom: none;
        }

        .data-label {
            font-weight: 600;
            color: #374151;
            width: 120px;
            display: inline-block;
        }

        .data-value {
            color: #111827;
        }

        .profile-actions {
            grid-column: 1 / -1;
            margin-top: 0;
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        @media (max-width: 768px) {
            .profile-actions {
                justify-content: center;
            }
        }

        .btn-action {
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            font-weight: 500;
            transition: background 0.3s;
        }

        .btn-edit {
            background: #2563eb;
        }

        .btn-edit:hover {
            background: #1d4ed8;
        }

        .btn-pass {
            background: #4b5563;
        }

        .btn-pass:hover {
            background: #374151;
        }

        .btn-foto {
            background: #10b981;
        }

        .btn-foto:hover {
            background: #059669;
        }
    </style>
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
                <div class="foto">
                    <img src="<?= $fotoPath ?>" class="profile-img-large" alt="Foto de perfil">
                </div>
                <div class="datos">
                    <h3><?= htmlspecialchars($userData['nombres'] . ' ' . $userData['apellidos']) ?></h3>
                    <p style="color: #6b7280; margin-bottom: 5px; font-weight: 600;">
                        <?php
                        $cargoActivo = '';
                        if (!empty($cargos)) {
                            foreach ($cargos as $cargo) {
                                if ($cargo['estado_cargo'] === 'Activo') {
                                    $cargoActivo = $cargo['nombre_cargo'];
                                    break;
                                }
                            }
                        }
                        echo htmlspecialchars($cargoActivo ?? 'Sin cargo asignado');
                        ?>
                    </p>
                    <p style="color: #666; margin-bottom: 10px; font-size: 0.85rem;">
                        <?= htmlspecialchars($area ?? 'Sin área asignada') ?>
                    </p>
                    <span class="status <?= strtolower($userData['estado']) ?>"><?= $userData['estado'] ?></span>
                </div>


                <div class="profile-details">
                    <?php
                    function renderRow($label, $value)
                    {
                        if (empty($value) || $value === 'Sin asignar' || $value === 'Sin área asignada')
                            return '';
                        return '<p><span class="data-label">' . $label . ':</span> <span class="data-value">' . htmlspecialchars($value) . '</span></p>';
                    }

                    echo renderRow('DNI', $userData['dni']);
                    echo renderRow('Género', $userData['genero']);
                    echo renderRow('Profesión', $userData['profesion']);

                    // Horario
                    if (!empty($horario)) {
                        echo renderRow('Horario', $horario);
                    }

                    // Rol
                    if (!empty($userData['nombre_rol'])) {
                        echo renderRow('Rol', $userData['nombre_rol']);
                    }

                    // Área Principal
                    if (!empty($area)) {
                        echo renderRow('Área', $area);
                    }

                    // Cargos
                    if (!empty($cargos)) {
                        echo '<p><span class="data-label">Cargo(s):</span> <span class="data-value">';
                        foreach ($cargos as $cargo) {
                            $estado = $cargo['estado_cargo'] === 'Activo' ? '🟢 ' : '⚪ ';
                            echo '<div style="margin: 5px 0;">' . $estado . htmlspecialchars($cargo['nombre_cargo']);
                            if ($cargo['estado_cargo'] === 'Activo') {
                                echo ' <small style="color: #2563eb;">[Activo]</small>';
                            }
                            echo '</div>';
                        }
                        echo '</span></p>';
                    }

                    echo renderRow('Correo', $userData['correo'] ?? '');
                    echo renderRow('Teléfono', $userData['telefono'] ?? '');
                    echo renderRow('Dirección', $userData['direccion'] ?? '');
                    ?>

                    <p><span class="data-label">Lugar(es) Trabajo:</span> <span class="data-value">
                            <?php if (!empty($proyectosAsignados)): ?>
                                <?php foreach ($proyectosAsignados as $index => $proy): ?>
                                    <strong><?= htmlspecialchars($proy['nombre_proyecto']) ?></strong>
                                    (<?= $proy['tipo_lugar'] ?>)<?= $index < count($proyectosAsignados) - 1 ? ', ' : '' ?>
                                    <?php if ($proy['es_responsable']): ?>
                                        <small style="color: #2563eb;">[Responsable]</small>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="color: #9ca3af; font-style: italic;">Sin proyectos asignados</span>
                            <?php endif; ?>
                        </span>
                    </p>

                    <?php if (!empty($userData['firma_digital'])): ?>
                        <div style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 15px;">
                            <span class="data-label" style="display: block; margin-bottom: 10px;">Firma Digital:</span>
                            <img src="<?= (defined('BASE_PATH') ? BASE_PATH : '') ?>public/Uploads/firmas/<?= $userData['firma_digital'] ?>"
                                alt="Firma Digital" style="max-height: 80px; border: 1px solid #eee; background: #fff;">
                        </div>
                    <?php endif; ?>

                    <p><span class="data-label">Registro:</span> <span
                            class="data-value"><?= date('d/m/Y', strtotime($userData['fecha_registro'])) ?></span></p>
                </div>

                <div class="profile-actions">
                    <a href="?uri=perfil/modificarDatos" class="btn-action btn-edit">Modificar Datos</a>
                    <a href="?uri=perfil/actualizarFoto" class="btn-action btn-foto"
                        style="background: #10b981;">Actualizar Foto</a>
                    <a href="?uri=perfil/actualizarFirma" class="btn-action btn-firma"
                        style="background: #3b82f6;">Actualizar Firma</a>
                    <a href="?uri=perfil/cambiarPassword" class="btn-action btn-pass"
                        style="background: #4b5563;">Cambiar Contraseña</a>
                </div>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
