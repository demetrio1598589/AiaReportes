<?php
namespace App\Controller;
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/SessionModel.php';

use App\Models\UsuarioModel;
use App\Models\SessionModel;
use App\Models\AsistenciaModel;
use App\Models\InformeModel;

class AuthController
{

    private $sessionModel;
    private $maxSesiones = 3;

    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->sessionModel = new SessionModel();
    }

    public function login()
    {
        // logging entry
        file_put_contents(__DIR__ . '/../../logs/login.log', "login called, method={$_SERVER['REQUEST_METHOD']}, uri={$_SERVER['REQUEST_URI']}\n", FILE_APPEND);
        $registroLogin = $_POST;
        if (isset($registroLogin['password'])) {
            $registroLogin['password'] = '***';
        }
        file_put_contents(__DIR__ . '/../../logs/login.log', "POST=" . json_encode($registroLogin) . "\n", FILE_APPEND);
        // Validar método POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Método de solicitud inválido.';
            $this->redirectToLogin();
        }

        // Obtener datos
        $dni = isset($_POST['dni']) ? trim($_POST['dni']) : '';
        $pass = isset($_POST['password']) ? $_POST['password'] : '';

        // Validar campos vacíos
        if (empty($dni) || empty($pass)) {
            $_SESSION['error'] = 'Por favor complete todos los campos.';
            $this->redirectToLogin();
        }

        // Buscar usuario por DNI
        $userModel = new UsuarioModel();
        $user = $userModel->buscarPorDNI($dni);

        if (!$user) {
            $_SESSION['error'] = 'Usuario no encontrado.';
            $this->redirectToLogin();
        }

        // Verificar contraseña
        if (!password_verify($pass, $user['password_hash'])) {
            $_SESSION['error'] = 'Contraseña incorrecta.';
            $this->redirectToLogin();
        }

        // Verificar estado del usuario
        if ($user['estado'] !== 'Activo') {
            $_SESSION['error'] = 'Su cuenta está suspendida o inactiva. Contacte al administrador.';
            $this->redirectToLogin();
        }

        // Control de sesiones simultáneas (máximo 3)
        $this->controlarSesionesSimultaneas($user['id_usuario']);

        // Generar token único para esta sesión
        $token = bin2hex(random_bytes(32));

        // Registrar la nueva sesión
        $sesionData = [
            'id_usuario' => $user['id_usuario'],
            'token_sesion' => $token,
            'ip_acceso' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'dispositivo_info' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI'
        ];

        if (!$this->sessionModel->crearSesion($sesionData)) {
            $_SESSION['error'] = 'Error al registrar la sesión.';
            $this->redirectToLogin();
        }

        // Guardar datos en sesión (regenerar id para evitar fijación)
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['id_usuario'] = $user['id_usuario'];
        $_SESSION['user_role'] = $user['nombre_rol'];
        $_SESSION['token_sesion'] = $token;
        $_SESSION['success'] = 'Bienvenido ' . $user['nombres'] . ' ' . $user['apellidos'] . '.';

        // Si pertenece a la sede central, registrar la entrada automáticamente
        if ($this->autoMarcarAsistenciaSedeCentral($user)) {
            $_SESSION['success'] .= ' Tu asistencia de hoy fue registrada automáticamente.';
        }

        // Redirigir según rol
        $this->redirectByRole($user['nombre_rol']);
    }

    /**
     * Registra la asistencia (entrada) automáticamente tras el login únicamente
     * para usuarios que pertenecen a la sede central.
     */
    private function autoMarcarAsistenciaSedeCentral($usuario)
    {
        try {
            $asistenciaModel = new AsistenciaModel();

            if (!$asistenciaModel->perteneceSedeCentral($usuario['id_usuario'])) {
                return false;
            }

            // Solo se registra asistencia a usuarios activos
            if (!$asistenciaModel->esUsuarioActivo($usuario['id_usuario'])) {
                return false;
            }

            $fecha = date('Y-m-d');

            // La asistencia automática solo aplica de lunes a viernes.
            // Sábado y domingo quedan para marcación manual si el colaborador labora.
            if ((int) date('N', strtotime($fecha)) >= 6) {
                return false;
            }

            // Si hoy ya tiene registro, no duplicarlo
            if ($asistenciaModel->buscarAsistenciaHoy($usuario['id_usuario'], $fecha)) {
                return false;
            }

            $horario = $asistenciaModel->obtenerHorarioUsuario($usuario['id_usuario']);
            if (!$horario) {
                return false;
            }

            $id_proyecto = $asistenciaModel->obtenerProyectoActual($usuario['id_usuario']);
            if (!$id_proyecto) {
                return false;
            }

            $hora = date('H:i:s');
            $limite_puntual = date(
                "H:i:s",
                strtotime($horario['hora_entrada_esperada'] . " +" . $horario['tolerancia_minutos'] . " minutes")
            );
            $estado = ($hora > $limite_puntual) ? 'Tardanza' : 'Puntual';

            $resEntrada = $asistenciaModel->registrarEntrada([
                ':id_usuario' => $usuario['id_usuario'],
                ':id_proyecto' => $id_proyecto,
                ':id_tipo_horario' => $horario['id_tipo_horario'],
                ':fecha' => $fecha,
                ':hora_entrada' => $hora,
                ':estado' => $estado,
                ':latitud' => null,
                ':longitud' => null
            ]);

            if ($resEntrada) {
                $id_asistencia = $asistenciaModel->getConnection()->lastInsertId();
                $informeModel = new InformeModel();
                $informeModel->crearInforme($usuario['id_usuario'], $id_asistencia, $id_proyecto, $fecha);
                return true;
            }
        } catch (\Throwable $e) {
            error_log("Error al auto-marcar asistencia sede central: " . $e->getMessage());
        }

        return false;
    }

    public function logout()
    {
        // diagnostic log entry
        $logPath = __DIR__ . '/../../logs';
        if (!is_dir($logPath)) {
            mkdir($logPath, 0777, true);
        }
        file_put_contents($logPath . '/logout.log', "logout called, uri={$_SERVER['REQUEST_URI']} method={$_SERVER['REQUEST_METHOD']}\n", FILE_APPEND);
        // Verificar si hay sesión activa y cerrar en DB
        if (isset($_SESSION['id_usuario']) && isset($_SESSION['token_sesion'])) {
            // Cerrar la sesión específica en la base de datos
            $this->sessionModel->cerrarSesionPorToken($_SESSION['id_usuario'], $_SESSION['token_sesion']);
        }
        // destruir sesión PHP
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        // mostrar la vista de logout en lugar de redirigir inmediatamente
        require_once __DIR__ . '/../../views/auth/logout.php';
        exit();
    }

    private function controlarSesionesSimultaneas($id_usuario)
    {
        // Obtener sesiones activas del usuario
        $sessionesActivas = $this->sessionModel->getSesionesActivas($id_usuario);

        // Si ya alcanzó el máximo, eliminar la más antigua
        if (count($sessionesActivas) >= $this->maxSesiones) {
            $this->sessionModel->eliminarSesionMasAntigua($id_usuario);
        }
    }

    private function safeRedirect($url)
    {
        header('Location: ' . $url);
        exit();
    }

    private function redirectToLogin()
    {
        // build target directly from current script name (index.php path)
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $target = rtrim($script, '/') . '?uri=login';
        $this->safeRedirect($target);
    }

    private function redirectByRole($rol)
    {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $target = rtrim($script, '/');
        switch (strtolower($rol)) {
            case 'admin':
            case 'gerente_general':
                $target .= '?uri=dashboard/superAdmin';
                break;
            case 'administrador_oficina':
                $target .= '?uri=dashboard/admin';
                break;
            case 'jefe_proyectos':
            case 'residente_obra':
            case 'supervisor_campo':
            case 'empleado':
            case 'practicante':
                $target .= '?uri=dashboard/empleado';
                break;
            default:
                $target .= '?uri=dashboard/empleado';
        }
        $this->safeRedirect($target);
    }

    public function verificarTokenSesion()
    {
        if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['token_sesion'])) {
            return false;
        }

        return $this->sessionModel->verificarToken(
            $_SESSION['id_usuario'],
            $_SESSION['token_sesion']
        );
    }
}
?>
