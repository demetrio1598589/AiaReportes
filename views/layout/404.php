<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Página no encontrada - 404</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .error-container {
            text-align: center;
            padding: 60px 20px;
            background: #fff;
            border-radius: 12px;
            max-width: 600px;
            margin: 40px auto;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        .error-code {
            font-size: 100px;
            font-weight: bold;
            color: #ef4444;
            /* Rojo para error */
            margin: 0;
            line-height: 1;
        }

        .error-title {
            font-size: 26px;
            color: #111827;
            margin-top: 15px;
            margin-bottom: 10px;
        }

        .error-text {
            color: #4b5563;
            font-size: 16px;
            margin-bottom: 35px;
        }

        .btn-home {
            background: #3b82f6;
            color: #fff;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 16px;
            transition: background 0.3s;
            display: inline-block;
        }

        .btn-home:hover {
            background: #2563eb;
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/menu.php'; ?>

        <main class="content">
            <div class="error-container">
                <h1 class="error-code">404</h1>
                <h2 class="error-title">¡Ups! Página no encontrada</h2>
                <p class="error-text">La dirección que buscas no existe, ha sido movida o no tienes permisos para
                    acceder a ella.</p>

                <?php
                // Determinar a dónde enviarlo dependiendo de su rol
                $rol = strtolower($_SESSION['user_role'] ?? '');

                // Ruta por defecto si no tiene rol o algo falla
                $homeUrl = '?uri=perfil/perfilUsuario';

                if (in_array($rol, ['admin', 'administrador', 'gerente_general'], true)) {
                    $homeUrl = '?uri=dashboard/superAdmin';
                } elseif ($rol === 'administrador_oficina') {
                    $homeUrl = '?uri=dashboard/admin';
                } elseif ($rol === 'empleado') {
                    $homeUrl = '?uri=dashboard/empleado';
                } elseif ($rol === 'supervisor') {
                    $homeUrl = '?uri=dashboard/supervisor';
                } elseif ($rol === 'ingeniero') {
                    $homeUrl = '?uri=dashboard/ingeniero';
                }
                ?>

                <a href="<?= $homeUrl ?>" class="btn-home">⬅️ Volver al Inicio</a>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/footer.php'; ?>
</body>

</html>
