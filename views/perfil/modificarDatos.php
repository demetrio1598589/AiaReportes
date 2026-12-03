<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
use App\Models\UsuarioModel;

$id_usuario = $_SESSION['user']['id_usuario'];
$userModel = new UsuarioModel();
$userData = $userModel->obtenerUsuarioPorId($id_usuario);
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dataToUpdate = [
        'nombres' => $_POST['nombres'],
        'apellidos' => $_POST['apellidos'],
        'genero' => $_POST['genero'],
        'profesion' => $_POST['profesion'],
        'telefono' => $_POST['telefono'],
        'direccion' => $_POST['direccion'],
        'correo' => $_POST['correo'],
        'dni' => $_POST['dni']
    ];

    if ($userModel->modificarDatosPerfil($id_usuario, $dataToUpdate)) {
        $mensaje = "<div class='alert success'>Datos actualizados correctamente.</div>";
        $userData = $userModel->obtenerUsuarioPorId($id_usuario);
        $_SESSION['user'] = $userData; // Actualizar sesión
    } else {
        $mensaje = "<div class='alert error'>Error al actualizar los datos.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Modificar Datos</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/menu.js"></script>
    <style>
        /* Estilos idénticos a perfilUsuario.php */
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

        /* Estilos del formulario */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #374151;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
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

        /* Botón azul (haciendo juego con perfilUsuario) */
        .btn-submit {
            background: #2563eb;
            color: #fff;
            padding: 12px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: 500;
            transition: background 0.3s;
            margin-top: 10px;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .btn-back {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #4b5563;
            text-decoration: none;
            font-weight: 500;
        }

        .btn-back:hover {
            text-decoration: underline;
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/panel.css">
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
                <h3>Modificar Datos Personales</h3>
                <?= $mensaje ?>
                <form method="POST"
                    onsubmit="return confirm('¿Está seguro que desea modificar sus datos personales?');">
                    <div class="form-group">
                        <label>DNI</label>
                        <input type="text" name="dni" value="<?= htmlspecialchars($userData['dni']) ?>" maxlength="8"
                            required>
                    </div>
                    <div class="form-group" style="display: flex; gap: 20px;">
                        <div style="flex: 1;">
                            <label>Nombres</label>
                            <input type="text" name="nombres" value="<?= htmlspecialchars($userData['nombres']) ?>"
                                required>
                        </div>
                        <div style="flex: 1;">
                            <label>Apellidos</label>
                            <input type="text" name="apellidos" value="<?= htmlspecialchars($userData['apellidos']) ?>"
                                required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Género</label>
                        <select name="genero"
                            style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                            <option value="Sin asignar" <?= ($userData['genero'] ?? '') == 'Sin asignar' ? 'selected' : '' ?>>Sin asignar</option>
                            <option value="Masculino" <?= ($userData['genero'] ?? '') == 'Masculino' ? 'selected' : '' ?>>
                                Masculino</option>
                            <option value="Femenino" <?= ($userData['genero'] ?? '') == 'Femenino' ? 'selected' : '' ?>>
                                Femenino</option>
                            <option value="Otro" <?= ($userData['genero'] ?? '') == 'Otro' ? 'selected' : '' ?>>Otro
                            </option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Profesión / Especialidad</label>
                        <input type="text" name="profesion"
                            value="<?= htmlspecialchars($userData['profesion'] ?? '') ?>"
                            placeholder="Ej. Ingeniero Civil, Administradora, etc.">
                    </div>
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="text" name="telefono" value="<?= htmlspecialchars($userData['telefono']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Dirección</label>
                        <input type="text" name="direccion" value="<?= htmlspecialchars($userData['direccion']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Correo Electrónico</label>
                        <input type="email" name="correo" value="<?= htmlspecialchars($userData['correo']) ?>">
                    </div>
                    <button type="submit" class="btn-submit">Guardar Cambios</button>
                    <a href="<?= app_navigation_return_url('perfil', 'perfil/perfilUsuario') ?>" class="btn-back">Volver al Perfil</a>
                </form>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
