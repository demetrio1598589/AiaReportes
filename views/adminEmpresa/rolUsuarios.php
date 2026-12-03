<?php
// Requerimos el controlador para que la variable $rolController esté disponible
require_once __DIR__ . '/../../app/controller/RolController.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Controller\RolController;
use App\Middleware\AuthMiddleware;

// 1. Verificación de Seguridad 🛡️
AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$usuario_sesion = $_SESSION['user'] ?? null;
if (!$usuario_sesion) {
    header("Location: /login");
    exit;
}

// 2. Carga de datos 📊
$rolController = new RolController();
$roles = $rolController->listarTodo();
$totalRoles = count($roles);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Gestión de Roles - Sistema de Asistencia</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>

    <style>
        .content-white-card {
            background: #fff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th {
            background: #030083;
            color: #fff;
            padding: 15px;
            text-align: left;
            text-transform: uppercase;
            font-size: 0.85rem;
            border-bottom: 2px solid #edf2f7;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #edf2f7;
            color: #333;
            vertical-align: middle;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .btn-accion {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-editar {
            background: #eef2ff;
            color: #4f46e5;
        }

        .btn-editar:hover {
            background: #4f46e5;
            color: white;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            position: relative;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .campo {
            margin-bottom: 20px;
        }

        .campo label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #4a5568;
            font-size: 0.9rem;
        }

        .campo input,
        .campo textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            background: #f8fafc;
        }

        .campo input[readonly] {
            background: #edf2f7;
            color: #718096;
            cursor: not-allowed;
        }

        .mensaje {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-save {
            background: #1e293b;
            color: white;
            padding: 12px 25px;
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-save.active {
            opacity: 1;
            cursor: pointer;
        }

        .btn-save.active:hover {
            background: #0f172a;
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
                <h2><i class="bi bi-shield-lock-fill"></i> Gestión de Roles del Sistema</h2>
                <p>Consulta y describe los niveles de acceso. Los nombres de roles están protegidos.</p>
            </div>

            <div class="content-white-card">
                <div id="mensaje-rol" class="mensaje" style="display: none;"></div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 60px;">ID</th>
                            <th>Nombre del Rol</th>
                            <th>Descripción Operativa</th>
                            <th style="width: 100px; text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($roles)): ?>
                            <tr>
                                <td colspan="4" style="text-align:center; padding: 40px; color: #94a3b8;">No hay roles
                                    registrados en el sistema.</td>
                            </tr>
                        <?php else: ?>
                            <?php $contador = 1; // 👈 Inicializa el contador ?>
                            <?php foreach ($roles as $r): ?>
                                <tr>
                                    <td style="color: #94a3b8; font-weight: 600;"><?= $contador++ ?></td>
                                    <!-- 👈 Muestra 1,2,3... -->
                                    <td><strong><?= htmlspecialchars($r['nombre_rol']) ?></strong></td>
                                    <td style="color: #4a5568; font-size: 0.95rem;">
                                        <?= htmlspecialchars($r['descripcion_rol'] ?? 'Sin descripción') ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <button class="btn-accion btn-editar" title="Editar Descripción"
                                            onclick="editarRol(<?= $r['id_rol'] ?>)">
                                            <i class="bi bi-pencil-square"></i> Editar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                <p style="margin-top:16px;color:#64748b;font-size:.85rem;">
                    Mostrando <strong><?= $totalRoles > 0 ? 1 : 0 ?></strong> a <strong><?= $totalRoles ?></strong> de <strong><?= $totalRoles ?></strong> roles
                </p>
            </div>
        </main>
    </div>

    <div id="modal-rol" class="modal">
        <div class="modal-content">
            <h2 id="modal-titulo" style="margin-top: 0; color: #1e293b; font-size: 1.25rem;">Modificar Descripción</h2>
            <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 20px;">Solo se puede actualizar la descripción
                del rol seleccionado.</p>
            <hr style="border: 0; border-top: 1px solid #e2e8f0; margin-bottom: 20px;">
            <form id="form-rol">
                <input type="hidden" id="id_rol" name="id_rol">
                <input type="hidden" id="accion" name="accion" value="actualizar">

                <div class="campo">
                    <label>Nombre del Rol (Protegido):</label>
                    <input type="text" id="nombre_rol" name="nombre_rol" readonly>
                </div>

                <div class="campo">
                    <label>Descripción Operativa:</label>
                    <textarea id="descripcion_rol" name="descripcion_rol" rows="4"
                        placeholder="Describa las responsabilidades de este rol..."></textarea>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 30px;">
                    <button type="button" onclick="cerrarModal()" class="btn-accion"
                        style="background:#f1f5f9; color:#475569; flex: 1; justify-content: center;">Cancelar</button>
                    <button type="submit" id="btn-submit" class="btn-accion btn-save"
                        style="flex: 1; justify-content: center;">💾 Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        // Ruta al controlador
        const URL_API = window.BASE_PATH + 'index.php?uri=adminEmpresa/roles/procesar';

        const formRol = document.getElementById('form-rol');
        const descInput = document.getElementById('descripcion_rol');
        const btnSubmit = document.getElementById('btn-submit');
        let descripcionOriginal = '';

        function alertar(texto, tipo) {
            const box = document.getElementById('mensaje-rol');
            box.textContent = texto;
            box.className = 'mensaje ' + tipo;
            box.style.display = 'block';
            setTimeout(() => box.style.display = 'none', 4000);
        }

        function cerrarModal() {
            document.getElementById('modal-rol').style.display = 'none';
        }

        // Detectar cambios para habilitar/deshabilitar botón
        descInput.addEventListener('input', () => {
            const haCambiado = descInput.value.trim() !== descripcionOriginal.trim();
            if (haCambiado) {
                btnSubmit.classList.add('active');
                btnSubmit.disabled = false;
            } else {
                btnSubmit.classList.remove('active');
                btnSubmit.disabled = true;
            }
        });

        function editarRol(id) {
            const fd = new FormData();
            fd.append('accion', 'obtener');
            fd.append('id_rol', id);

            fetch(URL_API, {
                method: 'POST',
                body: fd
            })
                .then(res => res.json())
                .then(data => {
                    if (data.id_rol) {
                        document.getElementById('id_rol').value = data.id_rol;
                        document.getElementById('nombre_rol').value = data.nombre_rol;
                        descripcionOriginal = data.descripcion_rol || '';
                        descInput.value = descripcionOriginal;

                        // Resetear estado del botón
                        btnSubmit.classList.remove('active');
                        btnSubmit.disabled = true;

                        document.getElementById('modal-rol').style.display = 'block';
                    }
                });
        }

        formRol.addEventListener('submit', function (e) {
            e.preventDefault();
            if (btnSubmit.disabled) return;

            fetch(URL_API, {
                method: 'POST',
                body: new FormData(this)
            })
                .then(res => res.json())
                .then(data => {
                    alertar(data.mensaje, data.success ? 'success' : 'error');
                    if (data.success) {
                        cerrarModal();
                        setTimeout(() => location.reload(), 1500);
                    }
                });
        });

        window.onclick = (e) => {
            if (e.target == document.getElementById('modal-rol')) cerrarModal();
        }
    </script>
</body>

</html>
