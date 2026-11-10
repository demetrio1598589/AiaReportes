<?php
// La sesión ya fue destruida por AuthController antes de cargar esta vista
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$baseUrl = rtrim($script, '/');
$loginUrl = $baseUrl . '?uri=login';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="10;url=<?= $loginUrl ?>" />
    <title>Sesión Cerrada</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>Public/css/styles.css">
    <style>
        body {
            background-color: #f8fafc;
            /* Fondo gris muy claro, estilo dashboard */
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            font-family: Arial, sans-serif;
        }

        .logout-card {
            background: #ffffff;
            padding: 40px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            text-align: center;
            max-width: 400px;
            width: 90%;
        }

        .logout-icon {
            font-size: 60px;
            margin-bottom: 15px;
        }

        .logout-title {
            color: #111827;
            font-size: 24px;
            margin-bottom: 10px;
            margin-top: 0;
        }

        .logout-text {
            color: #4b5563;
            font-size: 16px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .countdown {
            font-weight: bold;
            color: #3b82f6;
            /* Azul resaltado */
            font-size: 18px;
        }

        .btn-login {
            display: inline-block;
            background: #10b981;
            /* Verde para acción positiva */
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 16px;
            transition: background 0.3s;
            margin-top: 10px;
            width: 100%;
            box-sizing: border-box;
        }

        .btn-login:hover {
            background: #059669;
        }
    </style>
</head>

<body>

    <div class="logout-card">
        <div class="logout-icon">👋</div>
        <h2 class="logout-title">¡Hasta pronto!</h2>
        <p class="logout-text">Tu sesión se ha cerrado correctamente y de forma segura.</p>

        <p class="logout-text" style="font-size: 14px;">
            Serás redirigido al inicio en <span class="countdown" id="timer">10</span> segundos...
        </p>

        <a href="<?= $loginUrl ?>" class="btn-login">Volver a iniciar sesión</a>
    </div>

    <script>
        let timeLeft = 10;
        const timerElement = document.getElementById('timer');
        const redirectUrl = '<?= $loginUrl ?>';

        // Actualiza el contador cada segundo
        const countdownInterval = setInterval(() => {
            timeLeft--;
            timerElement.textContent = timeLeft;

            // Cuando llegue a 0, redirige al login
            if (timeLeft <= 0) {
                clearInterval(countdownInterval);
                window.location.href = redirectUrl;
            }
        }, 1000);
    </script>

</body>

</html>
