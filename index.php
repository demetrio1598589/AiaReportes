<?php
ob_start();
/**
 * PUNTO DE ENTRADA PRINCIPAL - /index.php (RAÍZ)
 */

require_once __DIR__ . '/autoload.php';

spl_autoload_register(function ($class) {
    $prefix = "App\\";
    $baseDir = __DIR__ . "/App/";
    $len = strlen($prefix);

    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace("\\", "/", $relativeClass) . ".php";

    if (file_exists($file)) {
        require $file;
    }
});

// Calcular base path
$base_path = dirname($_SERVER['SCRIPT_NAME']);
$base_path = str_replace('\\', '/', $base_path); // Normalizar para Windows/Linux

if ($base_path === '/' || $base_path === '.') {
    $base_path = '/';
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', rtrim($base_path, '/') . '/');
}

// Ensure session cookie limited to application base path
if (!headers_sent()) {
    session_set_cookie_params([
        'path' => BASE_PATH
    ]);
}

session_start();

// ===============================
// URI handling (SIN CAMBIOS)
// ===============================
$uri = isset($_GET['uri']) ? trim($_GET['uri'], '/') : '';

if (isset($_GET['uri'])) {
    $uri = '/' . ltrim($_GET['uri'], '/');
} else {
    $uri = '/';
    if (isset($_SERVER['REQUEST_URI'])) {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        if (strpos($path, $base_path) === 0) {
            $path = substr($path, strlen($base_path));
        }

        if (strpos($path, '/index.php') === 0) {
            $path = substr($path, strlen('/index.php'));
        }

        $uri = $path === '' ? '/' : $path;
    }
}

$uri = rtrim($uri, '/');

// Debug (sin cambios)
if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION['diagnostic'] = [
        'base_path' => $base_path,
        'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
        'computed_uri' => $uri,
        'method' => $_SERVER['REQUEST_METHOD'] ?? ''
    ];
}

// Cargar rutas
require_once __DIR__ . '/Routes/web.php';
