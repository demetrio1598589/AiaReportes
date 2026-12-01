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
        $search = trim((string) ($_GET['search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = 20;
        
        $total = $this->proyectoModel->contarProyectosPaginado($search);
        $totalPages = (int) ceil($total / $limit);
        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $limit;
        $data = $this->proyectoModel->getAllPaginado($search, $limit, $offset);
        
        $proyectos = [
            'total' => $total,
            'data' => $data,
            'page' => $page,
        ];
        
        require_once __DIR__ . '/../../views/adminEmpresa/crudProyectos.php';
    }

    // Guardar proyecto (crear o actualizar)
    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valores permitidos por los ENUM de la tabla `proyectos`.
            $tiposLugar = ['Obra', 'Oficina', 'Remoto'];
            $estadosProyecto = ['Activo', 'Finalizado', 'Pausado'];

            $tipoLugar = $_POST['tipo_lugar'] ?? '';
            if (!in_array($tipoLugar, $tiposLugar, true)) {
                $tipoLugar = 'Obra';
            }

            $estadoProyecto = $_POST['estado_proyecto'] ?? '';
            if (!in_array($estadoProyecto, $estadosProyecto, true)) {
                $estadoProyecto = 'Activo';
            }

            $idProyecto = (int) ($_POST['id_proyecto'] ?? 0);
            $fechaInicio = trim((string) ($_POST['fecha_inicio'] ?? ''));
            $fechaFin = trim((string) ($_POST['fecha_fin_estimada'] ?? ''));
            $fechaFinIndeterminada = !empty($_POST['fecha_fin_indeterminada']);
            $fechaAnteriorAutorizada = !empty($_POST['permitir_fecha_inicio_anterior']);
            $fechaInicioValida = \DateTime::createFromFormat('Y-m-d', $fechaInicio);

            $error = '';
            if (!$fechaInicioValida || $fechaInicioValida->format('Y-m-d') !== $fechaInicio) {
                $error = 'Indique una fecha de inicio válida.';
            } elseif ($idProyecto <= 0 && $fechaInicio < date('Y-m-d') && !$fechaAnteriorAutorizada) {
                $error = 'La fecha de inicio no puede ser anterior a hoy sin habilitar la creación retroactiva.';
            } elseif ($fechaFinIndeterminada && $estadoProyecto === 'Finalizado') {
                $error = 'Un proyecto finalizado debe tener una fecha de fin definida.';
            } elseif (!$fechaFinIndeterminada) {
                $fechaFinValida = \DateTime::createFromFormat('Y-m-d', $fechaFin);
                if (!$fechaFinValida || $fechaFinValida->format('Y-m-d') !== $fechaFin) {
                    $error = 'Indique una fecha de fin o marque que es indeterminada.';
                } elseif ($fechaFin < $fechaInicio) {
                    $error = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
                }
            }

            if ($error !== '') {
                $_SESSION['message'] = $error;
                $_SESSION['message_type'] = 'error';
                $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');
                header('Location: ' . app_navigation_url($returnRoute));
                exit;
            }

            $data = [
                ':nombre_proyecto' => $_POST['nombre_proyecto'],
                ':ubicacion_nombre' => $_POST['ubicacion_nombre'],
                ':latitud_centro' => $_POST['latitud_centro'],
                ':longitud_centro' => $_POST['longitud_centro'],
                ':radio_permitido_metros' => $_POST['radio_permitido_metros'],
                ':tipo_lugar' => $tipoLugar,
                ':estado_proyecto' => $estadoProyecto,
                ':fecha_inicio' => $fechaInicio,
                ':fecha_fin_estimada' => $fechaFinIndeterminada ? null : $fechaFin,
                ':fecha_fin_indeterminada' => $fechaFinIndeterminada ? 1 : 0
            ];
            
            if ($idProyecto <= 0) {
                // Crear nuevo
                $result = $this->proyectoModel->create($data);
                $message = $result ? "Proyecto creado exitosamente" : "Error al crear el proyecto";
            } else {
                // Actualizar existente
                $result = $this->proyectoModel->update($idProyecto, $data);
                $message = $result ? "Proyecto actualizado exitosamente" : "Error al actualizar el proyecto";
            }
            
            $_SESSION['message'] = $message;
            $_SESSION['message_type'] = $result ? 'success' : 'error';
            $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');
            header('Location: ' . app_navigation_url($returnRoute));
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
        $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');
        header('Location: ' . app_navigation_url('adminEmpresa/crudProyectos', $returnRoute));
        exit;
    }
}
?>
