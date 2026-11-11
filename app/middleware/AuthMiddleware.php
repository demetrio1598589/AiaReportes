<?php
namespace App\Middleware;

class AuthMiddleware {

    private static function getBaseUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $base = dirname($_SERVER['SCRIPT_NAME']);
        $base = ($base === '\\') ? '/' : $base;
        return $protocol . '://' . $host . rtrim($base, '/');
    }

    /**
     * Verifica si el usuario tiene sesión activa
     */
    public static function check(){
        if (!isset($_SESSION['user']) || !isset($_SESSION['id_usuario'])) {
            $_SESSION['error'] = 'Debe iniciar sesión para continuar.';
            header('Location: ' . rtrim(self::getBaseUrl(), '/') . '/index.php?uri=login');
            exit();
        }
    }

    /**
     * Verifica si el usuario tiene un rol específico
     */
    public static function checkRole($role) {
        self::check();

        $current = strtolower($_SESSION['user_role'] ?? '');
        if (is_array($role)) {
            $allowed = array_map('strtolower', $role);
            if (!in_array($current, $allowed)) {
                header('HTTP/1.0 403 Forbidden');
                die('Acceso denegado: permisos insuficientes.');
            }
        } else {
            if ($current !== strtolower($role)) {
                header('HTTP/1.0 403 Forbidden');
                die('Acceso denegado: permisos insuficientes.');
            }
        }
    }
}
