<?php
function computeBasePathFromFilesystem()
{
    $indexPath = realpath(__DIR__ . '/../../index.php');
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($indexPath === false) {
        return '/';
    }
    $urlBase = str_replace('\\', '/', dirname($indexPath));
    if ($docRoot !== false && strpos($urlBase, str_replace('\\', '/', $docRoot)) === 0) {
        $urlBase = substr($urlBase, strlen(str_replace('\\', '/', $docRoot)));
    }
    if ($urlBase === '') {
        $urlBase = '/';
    }
    return $urlBase;
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', computeBasePathFromFilesystem());
}

// redirect to base if someone loads this file directly
if (basename($_SERVER['SCRIPT_NAME']) !== 'index.php') {
    header('Location: ' . BASE_PATH . '/');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AIA Ingenieros - Login</title>
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>public/css/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="overlay"></div>
    <div class="login-container">
        <div class="logo-container">
            <img src="<?php echo BASE_PATH; ?>public/img/logo.png" alt="AIA Ingenieros" class="logo">
            <h2 class="title">Registro de Asistencia e Informes</h2>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_SESSION['error']);
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_SESSION['success']);
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['debug'])): ?>
            <div class="alert debug">
                <i class="fas fa-info-circle"></i>
                <?php echo htmlspecialchars($_SESSION['debug']);
                unset($_SESSION['debug']); ?>
            </div>
        <?php endif; ?>

        <?php
        // determine action URL from current script name
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $actionUrl = rtrim($script, '/') . '?uri=login';
        ?>
        <form action="<?php echo $actionUrl; ?>" method="POST" id="loginForm">
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" name="dni" placeholder="Usuario (DNI)" required pattern="[0-9]{8}" maxlength="8"
                        title="Ingrese 8 dígitos">
                </div>
            </div>

            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Contraseña" required id="passwordInput">
                    <i class="fas fa-eye toggle-password" onclick="togglePassword()"></i>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
            </button>
        </form>

        <div class="login-footer">
            <a href="<?php echo $script; ?>?uri=forgot_password.php" class="forgot-link">
                <i class="fas fa-key"></i> ¿Olvidó su contraseña?
            </a>
            <a href="<?php echo $script; ?>?uri=register.php" class="register-link">
                <i class="fas fa-user-plus"></i> ¿Registrarse?
            </a>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('passwordInput');
            const toggleIcon = document.querySelector('.toggle-password');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Validación del formulario
        document.getElementById('loginForm').addEventListener('submit', function (e) {
            const dni = document.querySelector('input[name="dni"]').value;
            if (!/^\d{8}$/.test(dni)) {
                e.preventDefault();
                alert('El DNI debe tener 8 dígitos numéricos');
            }
        });
    </script>
</body>

</html>
