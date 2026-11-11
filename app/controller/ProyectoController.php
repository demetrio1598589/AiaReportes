<?php

namespace App\Controller;

use App\Models\ProyectoModel;

class ProyectoController {
    private $proyectoModel;

    public function __construct() {
        $this->proyectoModel = new ProyectoModel();
    }

    // Listar proyectos
    public function index() {
        $search = $_GET['search'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $total = $this->proyectoModel->contarProyectosPaginado($search);
        $data = $this->proyectoModel->getAllPaginado($search, $limit, $offset);
        
        $proyectos = [
            'total' => $total,
            'data' => $data
        ];
        
        require_once __DIR__ . '/../../views/adminEmpresa/crudProyectos.php';
    }

    // Guardar proyecto (crear o actualizar)
    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                ':nombre_proyecto' => $_POST['nombre_proyecto'],
                ':ubicacion_nombre' => $_POST['ubicacion_nombre'],
                ':latitud_centro' => $_POST['latitud_centro'],
                ':longitud_centro' => $_POST['longitud_centro'],
                ':radio_permitido_metros' => $_POST['radio_permitido_metros'],
                ':tipo_lugar' => $_POST['tipo_lugar'],
                ':estado_proyecto' => $_POST['estado_proyecto'],
                ':fecha_inicio' => !empty($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : null,
                ':fecha_fin_estimada' => !empty($_POST['fecha_fin_estimada']) ? $_POST['fecha_fin_estimada'] : null
            ];
            
            if (empty($_POST['id_proyecto'])) {
                // Crear nuevo
                $result = $this->proyectoModel->create($data);
                $message = $result ? "Proyecto creado exitosamente" : "Error al crear el proyecto";
            } else {
                // Actualizar existente
                $result = $this->proyectoModel->update($_POST['id_proyecto'], $data);
                $message = $result ? "Proyecto actualizado exitosamente" : "Error al actualizar el proyecto";
            }
            
            $_SESSION['message'] = $message;
            $_SESSION['message_type'] = $result ? 'success' : 'error';
            $baseForLocation = defined('BASE_PATH') ? BASE_PATH : '';
            header("Location: " . $baseForLocation . "/index.php?uri=adminEmpresa/crudProyectos");
            exit;
        }
    }
    
    // Obtener proyecto por ID (para editar)
    public function get($id) {
        $proyecto = $this->proyectoModel->getById($id);
        header('Content-Type: application/json');
        echo json_encode($proyecto);
        exit;
    }
    
    // Eliminar proyecto
    public function delete($id) {
        $result = $this->proyectoModel->delete($id);
        $_SESSION['message'] = $result ? "Proyecto eliminado exitosamente" : "Error al eliminar el proyecto";
        $_SESSION['message_type'] = $result ? 'success' : 'error';
        $baseForLocation = defined('BASE_PATH') ? BASE_PATH : '';
        header("Location: " . $baseForLocation . "/index.php?uri=adminEmpresa/crudProyectos");
        exit;
    }
}
?>
