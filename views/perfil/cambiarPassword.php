<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
use App\Models\UsuarioModel;

$id_usuario = $_SESSION['user']['id_usuario'];
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userModel = new UsuarioModel();
    $userData = $userModel->obtenerUsuarioPorId($id_usuario);

    $passActual = $_POST['pass_actual'];
    $passNueva = $_POST['pass_nueva'];
    $passConfirm = $_POST['pass_confirm'];

    if (!password_verify($passActual, $userData['password_hash'])) {
        $mensaje = "<div class='alert error'>La contraseña actual es incorrecta.</div>";
    } elseif (strlen($passNueva) < 8) {
        $mensaje = "<div class='alert error'>La nueva contraseña debe tener al menos 8 caracteres.</div>";
    } elseif ($passNueva !== $passConfirm) {
        $mensaje = "<div class='alert error'>Las nuevas contraseñas no coinciden.</div>";
    } else {
        if ($userModel->actualizarClaveUsuario($id_usuario, ['password' => $passNueva])) {
            $mensaje = "<div class='alert success'>Contraseña cambiada exitosamente.</div>";
        } else {
            $mensaje = "<div class='alert error'>Ocurrió un error al cambiar la contraseña.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Cambiar Contraseña</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>public/js/menu.js"></script>
    <style>
        .profile-card {
            background: #fff;
            border-radius: 12px;
            padding: 30px;
            max-width: 1200px;
            margin: 20px auto;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        .profile-card h3 {
            text-align: center;
            margin-bottom: 30px;
            color: #111827;
        }

        /* Contenedor principal con 2 columnas */
        .password-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            align-items: stretch;
        }

        .form-column {
            display: flex;
            flex-direction: column;
        }

        .security-column {
            display: flex;
            flex-direction: column;
        }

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
            border-color: #4b5563;
            box-shadow: 0 0 0 3px rgba(75, 85, 99, 0.1);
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

        /* Requisitos de seguridad */
        .security-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }

        .security-card h4 {
            margin: 0 0 15px 0;
            color: #111827;
            font-size: 16px;
            text-align: center;
        }

        .security-requirements {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .requirement {
            display: flex;
            align-items: center;
            padding: 8px;
            font-size: 14px;
            color: #6b7280;
        }

        .requirement-icon {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            margin-right: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            background: #d1d5db;
            color: #fff;
            flex-shrink: 0;
        }

        .requirement-icon.active {
            background: #10b981;
        }

        .requirement.active {
            color: #065f46;
        }

        .requirement-separator {
            height: 1px;
            background: #d1d5db;
            margin: 5px 0;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            margin-top: auto;
            padding: 10px;
            background: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 6px;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin-right: 10px;
            cursor: pointer;
        }

        .checkbox-group label {
            margin: 0;
            font-weight: 500;
            color: #92400e;
            cursor: pointer;
            font-size: 13px;
        }

        .form-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        /* Botón gris oscuro */
        .btn-submit {
            background: #4b5563;
            color: #fff;
            padding: 12px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            flex: 1;
            font-size: 16px;
            font-weight: 500;
            transition: background 0.3s;
        }

        .btn-submit:hover:not(:disabled) {
            background: #374151;
        }

        .btn-submit:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .btn-back {
            background: transparent;
            color: #4b5563;
            padding: 12px 15px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            text-align: center;
            flex: 1;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: #f3f4f6;
            border-color: #4b5563;
        }

        /* Responsive: En pantallas pequeñas, 1 columna */
        @media (max-width: 768px) {
            .password-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .form-actions {
                grid-column: 1;
                flex-direction: column;
            }

            .btn-submit,
            .btn-back {
                width: 100%;
            }

            .profile-card {
                padding: 20px;
                max-width: 100%;
            }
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
                <h3>Cambiar Contraseña</h3>
                <?= $mensaje ?>

                <div class="password-container">
                    <!-- COLUMNA IZQUIERDA: FORMULARIO -->
                    <div class="form-column">
                        <form method="POST" id="passwordForm" onsubmit="return validarFormulario();">
                            <div class="form-group">
                                <label>Contraseña Actual</label>
                                <input type="password" name="pass_actual" required>
                            </div>
                            <div class="form-group">
                                <label>Nueva Contraseña (Mín. 8 caracteres)</label>
                                <input type="password" id="passNueva" name="pass_nueva" minlength="8" required
                                    onkeyup="validarSeguridad(); validarCoincidencia();">
                            </div>
                            <div class="form-group">
                                <label>Confirmar Nueva Contraseña</label>
                                <input type="password" id="passConfirm" name="pass_confirm" minlength="8" required
                                    onkeyup="validarCoincidencia();">
                            </div>
                        </form>
                    </div>

                    <!-- COLUMNA DERECHA: VALIDACIONES DE SEGURIDAD -->
                    <div class="security-column">
                        <div class="security-card">
                            <h4>Nivel de Seguridad</h4>
                            <div class="security-requirements">
                                <div class="requirement" id="req-numeros">
                                    <div class="requirement-icon" id="icon-numeros">✓</div>
                                    <span>Al menos un número</span>
                                </div>
                                <div class="requirement" id="req-mayusculas">
                                    <div class="requirement-icon" id="icon-mayusculas">✓</div>
                                    <span>Al menos una mayúscula</span>
                                </div>
                                <div class="requirement" id="req-minusculas">
                                    <div class="requirement-icon" id="icon-minusculas">✓</div>
                                    <span>Al menos una minúscula</span>
                                </div>
                                <div class="requirement" id="req-especiales">
                                    <div class="requirement-icon" id="icon-especiales">✓</div>
                                    <span>Al menos un carácter especial</span>
                                </div>
                                <div class="requirement-separator"></div>
                                <div class="requirement" id="req-coincidencia">
                                    <div class="requirement-icon" id="icon-coincidencia">✓</div>
                                    <span>Las contraseñas coinciden</span>
                                </div>
                            </div>

                            <div class="checkbox-group">
                                <input type="checkbox" id="riesgosCheck" name="conocer_riesgos">
                                <label for="riesgosCheck">Conozco los riesgos, Validar mi contraseña ingresada.</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BOTONES (Ocupan todo el ancho) -->
                <div class="form-actions">
                    <button type="submit" class="btn-submit" id="btnSubmit" form="passwordForm" disabled>Actualizar
                        Contraseña</button>
                    <a href="<?= app_navigation_return_url('perfil', 'perfil/perfilUsuario') ?>" class="btn-back">Volver al Perfil</a>
                </div>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        const passNuevaInput = document.getElementById('passNueva');
        const passConfirmInput = document.getElementById('passConfirm');
        const riesgosCheckbox = document.getElementById('riesgosCheck');
        const btnSubmit = document.getElementById('btnSubmit');

        // Validar requisitos de seguridad
        function validarSeguridad() {
            const pass = passNuevaInput.value;

            // Validar números
            const tieneNumeros = /\d/.test(pass);
            actualizarRequisito('numeros', tieneNumeros);

            // Validar mayúsculas
            const tieneMayusculas = /[A-Z]/.test(pass);
            actualizarRequisito('mayusculas', tieneMayusculas);

            // Validar minúsculas
            const tieneMinusculas = /[a-z]/.test(pass);
            actualizarRequisito('minusculas', tieneMinusculas);

            // Validar caracteres especiales
            const tieneEspeciales = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(pass);
            actualizarRequisito('especiales', tieneEspeciales);

            // Actualizar estado del botón
            actualizarBoton();
        }

        // Validar coincidencia de contraseñas
        function validarCoincidencia() {
            const coinciden = passNuevaInput.value === passConfirmInput.value && passConfirmInput.value !== '';
            actualizarRequisito('coincidencia', coinciden);
            actualizarBoton();
        }

        // Actualizar visual de requisito
        function actualizarRequisito(tipo, cumple) {
            const icon = document.getElementById('icon-' + tipo);
            const req = document.getElementById('req-' + tipo);

            if (cumple) {
                icon.classList.add('active');
                req.classList.add('active');
            } else {
                icon.classList.remove('active');
                req.classList.remove('active');
            }
        }

        // Actualizar estado del botón
        function actualizarBoton() {
            const pass = passNuevaInput.value;

            // Si el checkbox está marcado, permitir sin validar requisitos
            if (riesgosCheckbox.checked) {
                const coinciden = pass === passConfirmInput.value && passConfirmInput.value !== '' && pass.length >= 8;
                btnSubmit.disabled = !coinciden;
                return;
            }

            // Si no está marcado, validar todos los requisitos
            const tieneNumeros = /\d/.test(pass);
            const tieneMayusculas = /[A-Z]/.test(pass);
            const tieneMinusculas = /[a-z]/.test(pass);
            const tieneEspeciales = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(pass);
            const coinciden = pass === passConfirmInput.value && passConfirmInput.value !== '';

            const todosRequisitos = tieneNumeros && tieneMayusculas && tieneMinusculas && tieneEspeciales && coinciden;
            btnSubmit.disabled = !todosRequisitos;
        }

        // Listener para el checkbox
        riesgosCheckbox.addEventListener('change', actualizarBoton);

        // Validar formulario antes de enviar
        function validarFormulario() {
            return confirm('¿Está seguro que desea cambiar su contraseña?');
        }
    </script>
</body>

</html>
