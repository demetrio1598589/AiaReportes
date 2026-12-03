<?php
// Usamos rutas absolutas con __DIR__ para evitar errores de carga
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controller/RolController.php';

use App\Middleware\AuthMiddleware;
use App\Controller\RolController;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

$usuario_sesion = $_SESSION['user'] ?? null;

if (!$usuario_sesion) {
    header("Location: /login");
    exit;
}

// CARGAMOS LOS ROLES DESDE LA BASE DE DATOS 📊
$rolCtrl = new RolController();
$roles_db = $rolCtrl->listarTodo();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Sistema de asistencia - Agregar Usuario</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .form-container {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            max-width: 850px;
            margin: 20px auto;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* Estilo para los campos individuales */
        .campo {
            display: flex;
            flex-direction: column;
            gap: 8px;
            /* Espacio entre el label y el input */
        }

        /* Hacer que los campos con 'full-width' ocupen las dos columnas */
        .campo.full-width {
            grid-column: span 2;
        }

        /* Estilo para los inputs, selects y texto */
        .campo input,
        .campo select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 100%;
            /* Para que llenen su columna */
            box-sizing: border-box;
            /* Crucial para que el padding no rompa el ancho */
        }

        .campo {
            margin-bottom: 15px;
        }

        .campo label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #444;
            font-size: 14px;
        }

        .campo input,
        .campo select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        .full-width {
            grid-column: span 2;
        }

        .btn-save {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-save:hover {
            background: #218838;
        }

        .btn-back {
            text-decoration: none;
            color: #666;
            padding: 12px 20px;
        }

        #mensaje-respuesta {
            display: none;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-weight: 500;
        }

        .msg-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .msg-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
    <script>
        // Variable global para BASE_PATH - agnóstica al nombre de la carpeta raíz
        window.BASE_PATH = '<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>';
    </script>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2><i class="bi bi-person-plus-fill"></i> Registrar Nuevo Usuario</h2>
                <p>Ingrese la información requerida para crear una nueva cuenta.</p>
            </div>

            <section class="form-container">
                <div id="mensaje-respuesta"></div>

                <form id="form-agregar">
                    <input type="hidden" name="accion" value="insertar">

                    <div class="form-grid">
                        <div class="campo">
                            <label><i class="bi bi-person"></i> Nombres:</label>
                            <input type="text" name="nombres" required placeholder="Nombres">
                        </div>
                        <div class="campo">
                            <label><i class="bi bi-person"></i> Apellidos:</label>
                            <input type="text" name="apellidos" required placeholder="Apellidos">
                        </div>
                        <div class="campo">
                            <label><i class="bi bi-card-heading"></i> DNI:</label>
                            <input type="text" name="dni" maxlength="8" pattern="\d{8}" required
                                placeholder="8 dígitos">
                        </div>
                        <div class="campo">
                            <label><i class="bi bi-telephone"></i> Teléfono:</label>
                            <input type="text" name="telefono" maxlength="9" pattern="\d{9}"
                                placeholder="Ej: 987654321">
                        </div>
                        <div class="campo full-width">
                            <label><i class="bi bi-envelope"></i> Correo Electrónico:</label>
                            <input type="email" name="correo" required placeholder="usuario@ejemplo.com">
                        </div>

                        <div class="campo">
                            <label><i class="bi bi-shield-lock"></i> Asignar Rol:</label>
                            <select name="id_rol" required>
                                <option value="">Seleccione un rol...</option>
                                <?php foreach ($roles_db as $r): ?>
                                    <?php if ($r['nombre_rol'] === 'Admin')
                                        continue; ?>
                                    <option value="<?= $r['id_rol'] ?>"><?= htmlspecialchars($r['nombre_rol']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="campo">
                            <label><i class="bi bi-key"></i> Contraseña Inicial:</label>
                            <input type="password" name="password" required minlength="6"
                                placeholder="Mínimo 6 caracteres">
                        </div>

                        <div class="campo">
                            <label><i class="bi bi-toggle-on"></i> Estado Inicial:</label>
                            <select name="estado">
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                            </select>
                        </div>

                        <div class="campo">
                            <label><i class="bi bi-image"></i> Foto (opcional):</label>
                            <input type="text" name="foto_perfil" value="default_user.png">
                        </div>

                        <div class="campo full-width">
                            <label><i class="bi bi-geo-alt"></i> Dirección:</label>
                            <input type="text" name="direccion" placeholder="Dirección domiciliaria">
                        </div>
                    </div>

                    <div
                        style="margin-top: 30px; display: flex; justify-content: flex-end; align-items: center; gap: 15px;">
                        <a href="<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios"
                            class="btn-back">Cancelar</a>
                        <button type="submit" class="btn-save" id="btn-submit">
                            <i class="bi bi-person-check"></i> Registrar Usuario
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        document.getElementById('form-agregar').addEventListener('submit', function (e) {
            e.preventDefault();

            const btn = document.getElementById('btn-submit');
            const msgDiv = document.getElementById('mensaje-respuesta');
            const formData = new FormData(this);

            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Procesando...';

            const CONTROLLER = window.BASE_PATH + 'index.php?uri=adminUsuarios/procesar';
            fetch(CONTROLLER, {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    msgDiv.textContent = data.mensaje;
                    msgDiv.style.display = 'block';

                    if (data.success) {
                        msgDiv.className = 'msg-success';
                        setTimeout(() => {
                            // REDIRECCIÓN CORRECTA: Usando la ruta del enrutador
                            window.location.href = '<?= BASE_PATH ?>index.php?uri=adminUsuarios/crudUsuarios';
                        }, 1500);
                    } else {
                        msgDiv.className = 'msg-error';
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-person-check"></i> Registrar Usuario';
                    }
                })
                .catch(error => {
                    msgDiv.textContent = 'Error de conexión: El controlador no responde.';
                    msgDiv.className = 'msg-error';
                    msgDiv.style.display = 'block';
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-person-check"></i> Registrar Usuario';
                });
        });
    </script>
</body>

</html>
