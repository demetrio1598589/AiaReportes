<?php
namespace App\Controller;

require_once __DIR__ . '/../Models/UsuarioModel.php';
use App\Models\UsuarioModel;
use App\Middleware\AuthMiddleware;

class UsuarioController
{
    private $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
    }

    /**
     * Muestra la tabla de usuarios. 
     * Si recibe un DNI por GET, filtra la lista.
     */
    public function index()
    {
        $dni = $_GET['dni'] ?? '';

        if (!empty($dni)) {
            $resultado = $this->usuarioModel->findByDNI($dni);
            // Si encuentra al usuario lo mete en un array, si no, array vacío
            $usuarios = $resultado ? [$resultado] : [];
        } else {
            $usuarios = UsuarioModel::all();
        }

        // Esta ruta debe coincidir con tu estructura de carpetas
        require __DIR__ . '/../../Views/adminUsuarios/crudUsuarios.php';
    }

    /**
     * Retorna la lista de usuarios para ser usada directamente en vistas
     */
    public function listarParaVista()
    {
        return UsuarioModel::all();
    }

    /**
     * PROCESADOR DE ACCIONES AJAX (POST)
     * Este método centraliza Agregar, Editar, Obtener y Eliminar
     */
    public function procesarPeticion()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            header('Content-Type: application/json');
            $accion = $_POST['accion'] ?? '';
            $response = ['success' => false, 'mensaje' => 'Acción no válida'];

            try {
                switch ($accion) {
                    case 'insertar':
                        // El modelo create ya hace el password_hash
                        $id = $this->usuarioModel->create($_POST);

                        if ($id === false) {
                            $response = ['success' => false, 'mensaje' => 'Error al guardar en BD'];
                            break;
                        }

                        $response = [
                            'success' => true,
                            'mensaje' => 'Usuario creado con éxito'
                        ];
                        break;

                    case 'obtener':
                        $id = (int) $_POST['id_usuario'];
                        $user = UsuarioModel::findById($id);
                        if ($user && ($user['nombre_rol'] ?? '') === 'Admin') {
                            echo json_encode(['success' => false, 'mensaje' => 'No se puede obtener ni editar al administrador.']);
                            exit;
                        }
                        echo json_encode($user);
                        exit; // Salida inmediata para el fetch de edición

                    case 'actualizar':
                        $id = (int) $_POST['id_usuario'];
                        $userTarget = UsuarioModel::findById($id);
                        if ($userTarget && ($userTarget['nombre_rol'] ?? '') === 'Admin') {
                            $response = ['success' => false, 'mensaje' => 'No se puede editar ni alterar al administrador.'];
                            break;
                        }
                        $ok = $this->usuarioModel->update($id, $_POST);
                        $response = [
                            'success' => $ok,
                            'mensaje' => $ok ? 'Usuario actualizado' : 'No hubo cambios o error'
                        ];
                        break;

                    case 'eliminar':
                        $id = (int) $_POST['id_usuario'];
                        $userTarget = UsuarioModel::findById($id);
                        if ($userTarget && ($userTarget['nombre_rol'] ?? '') === 'Admin') {
                            $response = ['success' => false, 'mensaje' => 'No se puede eliminar al administrador.'];
                            break;
                        }
                        $ok = $this->usuarioModel->delete($id);
                        $response = [
                            'success' => $ok,
                            'mensaje' => $ok ? 'Usuario eliminado' : 'No se pudo eliminar'
                        ];
                        break;
                }
            } catch (\Exception $e) {
                $response['mensaje'] = "Error: " . $e->getMessage();
            }

            echo json_encode($response);
            exit;
        }
    }

    public function suspender()
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);
        $usuarios = $this->usuarioModel->getAllWithRoles();
        $message = $_SESSION['message'] ?? null;
        $message_type = $_SESSION['message_type'] ?? null;
        unset($_SESSION['message'], $_SESSION['message_type']);
        require __DIR__ . '/../../Views/adminUsuarios/suspenderUsuarios.php';
    }

    public function toggleStatus()
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_usuario'], $_POST['estado'])) {
            $id = (int) $_POST['id_usuario'];
            $estadoActual = $_POST['estado'];
            $nuevoEstado = ($estadoActual === 'Activo') ? 'Inactivo' : 'Activo';

            if ($id == $_SESSION['user']['id_usuario']) {
                $_SESSION['message'] = "No puedes cambiar el estado de tu propia cuenta.";
                $_SESSION['message_type'] = "error";
                header('Location: ' . BASE_PATH . 'index.php?uri=usuarios/suspender');
                exit;
            }

            $userTarget = UsuarioModel::findById($id);
            if ($userTarget && ($userTarget['nombre_rol'] ?? '') === 'Admin') {
                $_SESSION['message'] = "No se puede suspender ni tocar la cuenta del Administrador.";
                $_SESSION['message_type'] = "error";
                header('Location: ' . BASE_PATH . 'index.php?uri=usuarios/suspender');
                exit;
            }

            if ($this->usuarioModel->updateStatus($id, $nuevoEstado)) {
                $_SESSION['message'] = "Estado del usuario actualizado correctamente.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Error al actualizar el estado.";
                $_SESSION['message_type'] = "error";
            }
        }
        header('Location: ' . BASE_PATH . 'index.php?uri=usuarios/suspender');
        exit;
    }
}

// La auto-ejecución se mantiene igual (no se modifica)
$controller = new UsuarioController();

// Si es una petición POST (AJAX), procesamos y morimos aquí.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->procesarPeticion();
}

// Si entras por URL con ?dni=, ejecutamos el index
if (isset($_GET['dni'])) {
    $controller->index();
}