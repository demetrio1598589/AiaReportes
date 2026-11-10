<?php
namespace App\Controller;

// Usamos realpath para asegurar que encuentre el modelo sin importar desde donde se llame
require_once __DIR__ . '/../Models/RolModel.php';
use App\Models\RolModel;

class RolController {
    private $rolModel;

    public function __construct() {
        $this->rolModel = new RolModel();

        // Manejador de peticiones POST para las acciones del CRUD
        // Solo se ejecuta si viene una acción específica por POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
            $this->procesarPeticionAJAX();
        }
    }

    /**
     * Retorna todos los roles (Usado por UsuarioController para el select)
     */
    public function listarTodo() {
        return RolModel::all();
    }

    /**
     * Carga la vista principal de gestión de roles
     */
    public function index() {
        $roles = RolModel::all();
        // Asegúrate de que esta ruta sea correcta según tu estructura
        $vista = __DIR__ . '/../../views/adminUsuarios/rolUsuarios.php';
        if (file_exists($vista)) {
            require $vista;
        } else {
            die("Error: La vista rolUsuarios.php no se encuentra en: " . $vista);
        }
    }

    /**
     * Procesa las peticiones AJAX de la vista rolUsuarios.php
     */
    private function procesarPeticionAJAX() {
        // Limpiamos cualquier salida previa para enviar un JSON puro
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json');

        $accion = $_POST['accion'] ?? '';
        $response = ['success' => false, 'mensaje' => 'Acción no válida'];

        try {
            switch ($accion) {
                case 'insertar':
                    $nombre = trim($_POST['nombre_rol'] ?? '');
                    $descripcion = trim($_POST['descripcion_rol'] ?? ''); // Capturar descripción
                    if (empty($nombre)) {
                        $response['mensaje'] = 'El nombre del rol es obligatorio';
                    } else {
                        $id = $this->rolModel->create([
                            'nombre_rol' => $nombre,
                            'descripcion_rol' => $descripcion
                            
                            ]);
                        $response = [
                            'success' => (bool)$id, 
                            'mensaje' => $id ? 'Rol creado correctamente' : 'Error al crear el rol en la BD'
                        ];
                    }
                    break;

                case 'obtener':
                    $id = (int)($_POST['id_rol'] ?? 0);
                    $rol = RolModel::findById($id);
                    echo json_encode($rol ? $rol : []);
                    exit;

                case 'actualizar':
                    $id = (int)($_POST['id_rol'] ?? 0);
                    // 🔒 Protección: No permitir modificar el rol Administrador (id = 1)
                    if ($id === 1) {
                        $response = ['success' => false, 'mensaje' => 'El rol Administrador no puede ser modificado.'];
                        break;
                    }
                    $nombre = trim($_POST['nombre_rol'] ?? '');
                    $descripcion = trim($_POST['descripcion_rol'] ?? '');
                    $ok = $this->rolModel->update($id, [
                        'nombre_rol' => $nombre,
                        'descripcion_rol' => $descripcion
                        ]);
                    $response = [
                        'success' => $ok,
                        'mensaje' => $ok ? 'Rol actualizado con éxito' : 'No hubo cambios o error al actualizar'
                    ];
                    break;

                case 'eliminar':
                    $id = (int)($_POST['id_rol'] ?? 0);
                    // 🔒 Protección: No permitir eliminar el rol Administrador (id = 1)
                    if ($id === 1) {
                        $response = ['success' => false, 'mensaje' => 'El rol Administrador no puede ser eliminado.'];
                        break;
                    }
                    // El bloque try-catch capturará errores de FK si el rol está en uso
                    $ok = $this->rolModel->delete($id);
                    $response = [
                        'success' => $ok,
                        'mensaje' => $ok ? 'Rol eliminado' : 'No se pudo eliminar el rol'
                    ];
                    break;
            }
        } catch (\Exception $e) {
            // Error común: Integridad referencial (el rol tiene usuarios asignados)
            if (strpos($e->getMessage(), '1451') !== false) {
                $response['mensaje'] = "No se puede eliminar: Hay usuarios asignados a este rol.";
            } else {
                $response['mensaje'] = "Error de base de datos: " . $e->getMessage();
            }
        }

        echo json_encode($response);
        exit;
    }
}

// Auto-ejecución eliminada para compatibilidad con enrutador central.
