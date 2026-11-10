<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../App/Controller/AuthController.php';

use App\Controller\AuthController;

// Procesar el login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController();
    $auth->login();
} else {
    // Si no es POST, mostrar el formulario
    require_once __DIR__ . '/../views/auth/login.php';
}
?>



