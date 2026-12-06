<?php

namespace App\Controller;

use App\Models\ProyectoModel;
use App\Models\EmpresaModel;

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
            'finalizados' => $this->proyectoModel->contarProyectosFinalizados(),
        ];
        
        require_once __DIR__ . '/../../views/adminEmpresa/crudProyectos.php';
    }

    public function sedeCentral(): void
    {
        $sedeCentral = $this->proyectoModel->getSedeCentralResumen();
        if ($sedeCentral === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $idSedeCentral = (int) $sedeCentral['id_proyecto'];
        $asistenciasHoy = $this->proyectoModel->getSedeCentralAsistenciasHoy();
        $personalPorId = [];
        $asignaciones = (new EmpresaModel())->usuariosPorAsignacion('proyecto', $idSedeCentral);
        foreach ($asignaciones as $asignacion) {
            $nombreRol = (string) ($asignacion['nombre_rol'] ?? '');
            if (strcasecmp($nombreRol, 'Admin') === 0) {
                continue;
            }

            $idUsuario = (int) $asignacion['id_usuario'];
            if (!isset($personalPorId[$idUsuario])) {
                $personalPorId[$idUsuario] = [
                    'id_usuario' => $idUsuario,
                    'nombres' => (string) $asignacion['nombres'],
                    'apellidos' => (string) $asignacion['apellidos'],
                    'estado' => (string) $asignacion['estado'],
                    'nombre_rol' => $nombreRol,
                    'cargos_asignados' => (string) ($asignacion['cargos_asignados'] ?? ''),
                    'areas_asignadas' => (string) ($asignacion['areas_asignadas'] ?? ''),
                    'asistencia_hoy' => $asistenciasHoy[$idUsuario] ?? null,
                    'otros_proyectos' => [],
                ];
            }

            $idProyecto = (int) ($asignacion['id_proyecto'] ?? 0);
            if ($idProyecto > 0 && $idProyecto !== $idSedeCentral) {
                $personalPorId[$idUsuario]['otros_proyectos'][$idProyecto] = [
                    'id_proyecto' => $idProyecto,
                    'nombre_proyecto' => (string) ($asignacion['nombre_proyecto'] ?? ''),
                    'estado_proyecto' => (string) ($asignacion['estado_proyecto'] ?? ''),
                ];
            }
        }

        $personal = array_values($personalPorId);
        $prioridadRoles = [
            'Gerente_General' => 0,
            'Administrador_Oficina' => 1,
            'Jefe_Proyectos' => 2,
            'Residente_Obra' => 3,
            'Supervisor_Campo' => 4,
            'Empleado' => 5,
            'Practicante' => 6,
        ];
        \usort($personal, static function (array $a, array $b) use ($prioridadRoles): int {
            $prioridadA = $prioridadRoles[$a['nombre_rol']] ?? PHP_INT_MAX;
            $prioridadB = $prioridadRoles[$b['nombre_rol']] ?? PHP_INT_MAX;

            return ($prioridadA <=> $prioridadB)
                ?: strcasecmp($a['apellidos'] . ' ' . $a['nombres'], $b['apellidos'] . ' ' . $b['nombres']);
        });

        $personalActivo = 0;
        $personalCompartido = 0;
        foreach ($personal as &$persona) {
            $persona['otros_proyectos'] = array_values($persona['otros_proyectos']);
            if ($persona['estado'] !== 'Activo') {
                continue;
            }

            $personalActivo++;
            foreach ($persona['otros_proyectos'] as $otroProyecto) {
                if (\in_array($otroProyecto['estado_proyecto'], ['Activo', 'Pausado'], true)) {
                    $personalCompartido++;
                    break;
                }
            }
        }
        unset($persona);

        $totalPersonal = \count($personal);
        $limitePersonal = 20;
        $totalPaginasPersonal = (int) ceil($totalPersonal / $limitePersonal);
        $paginaPersonal = max(1, (int) ($_GET['page'] ?? 1));
        if ($totalPaginasPersonal > 0 && $paginaPersonal > $totalPaginasPersonal) {
            $paginaPersonal = $totalPaginasPersonal;
        }
        $desdePersonal = $totalPersonal > 0 ? (($paginaPersonal - 1) * $limitePersonal) + 1 : 0;
        $hastaPersonal = min($paginaPersonal * $limitePersonal, $totalPersonal);
        $personalPagina = \array_slice($personal, ($paginaPersonal - 1) * $limitePersonal, $limitePersonal);

        $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
        require __DIR__ . '/../../views/adminEmpresa/sedeCentral.php';
    }

    public function finalizados(): void
    {
        $search = trim((string) ($_GET['search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = 20;
        $total = $this->proyectoModel->contarProyectosFinalizados($search);
        $totalPages = (int) ceil($total / $limit);
        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }
        $data = $this->proyectoModel->getFinalizadosPaginado($search, $limit, ($page - 1) * $limit);
        require __DIR__ . '/../../views/adminEmpresa/proyectosFinalizados.php';
    }

    public function detalle(int $idProyecto): void
    {
        $rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
        $puedeAdministrar = \in_array($rolActual, ['admin', 'gerente_general'], true);
        if ($idProyecto === ProyectoModel::CENTRAL_OFFICE_PROJECT_ID && !$puedeAdministrar) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        if (!$puedeAdministrar
            && !$this->proyectoModel->jefeAsignadoAProyecto(
                (int) ($_SESSION['id_usuario'] ?? 0),
                $idProyecto
            )) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $proyecto = $this->proyectoModel->getDetalleAdministracion($idProyecto);
        if (!$proyecto) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $equipo = (new EmpresaModel())->usuariosPorAsignacion('proyecto', $idProyecto);
        if ($idProyecto === ProyectoModel::CENTRAL_OFFICE_PROJECT_ID) {
            $equipo = \array_values(\array_filter(
                $equipo,
                static fn(array $persona): bool => strcasecmp((string) ($persona['nombre_rol'] ?? ''), 'Admin') !== 0
            ));
        }
        $supervisionGlobal = $puedeAdministrar ? $this->proyectoModel->getResponsablesGlobales() : [];
        if ($idProyecto === ProyectoModel::CENTRAL_OFFICE_PROJECT_ID) {
            $supervisionGlobal = \array_values(\array_filter(
                $supervisionGlobal,
                static fn(array $persona): bool => strcasecmp((string) ($persona['nombre_rol'] ?? ''), 'Admin') !== 0
            ));
        }
        $esEditable = $puedeAdministrar && $proyecto['estado_proyecto'] !== 'Finalizado';
        $cierre = $puedeAdministrar ? $this->proyectoModel->validarCierre($idProyecto) : [];
        $jefesDisponibles = $esEditable ? $this->proyectoModel->getJefesDisponibles($idProyecto) : [];
        $apoyosDisponibles = $esEditable && !empty($proyecto['jefe_proyecto'])
            ? $this->proyectoModel->getApoyosDisponibles($idProyecto)
            : [];
        $proyectosDisponibles = $esEditable
            ? array_values(array_filter(
                $this->proyectoModel->obtenerProyectosActivos(),
                static fn(array $item): bool => (int) $item['id_proyecto'] !== $idProyecto
            ))
            : [];
        $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
        $message = $_SESSION['message'] ?? null;
        $messageType = $_SESSION['message_type'] ?? null;
        unset($_SESSION['message'], $_SESSION['message_type']);

        require __DIR__ . '/../../views/adminEmpresa/detalleProyecto.php';
    }

    public function asignarJefe(): void
    {
        $idProyecto = (int) ($_POST['id_proyecto'] ?? 0);
        $idUsuario = (int) ($_POST['id_usuario'] ?? 0);
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || $idProyecto <= 0 || $idUsuario <= 0) {
                throw new \RuntimeException('Seleccione un Jefe de Proyecto válido.');
            }
            $this->proyectoModel->asignarJefeProyecto($idUsuario, $idProyecto);
            $_SESSION['message'] = 'Jefe de Proyecto asignado correctamente.';
            $_SESSION['message_type'] = 'success';
        } catch (\Throwable $e) {
            $_SESSION['message'] = $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
        $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
        header('Location: ' . app_navigation_url('adminEmpresa/detalleProyecto', $returnRoute) . '&id=' . $idProyecto);
        exit;
    }

    public function asignarApoyo(): void
    {
        $idProyecto = (int) ($_POST['id_proyecto'] ?? 0);
        $idUsuario = (int) ($_POST['id_usuario'] ?? 0);
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || $idProyecto <= 0 || $idUsuario <= 0) {
                throw new \RuntimeException('Seleccione un responsable de apoyo válido.');
            }
            $this->proyectoModel->asignarApoyoProyecto($idUsuario, $idProyecto);
            $_SESSION['message'] = 'Responsable de apoyo asignado correctamente.';
            $_SESSION['message_type'] = 'success';
        } catch (\Throwable $e) {
            $_SESSION['message'] = $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
        $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
        header('Location: ' . app_navigation_url('adminEmpresa/detalleProyecto', $returnRoute) . '&id=' . $idProyecto);
        exit;
    }

    public function retirarUsuario(): void
    {
        $idProyecto = (int) ($_POST['id_proyecto'] ?? 0);
        $idUsuario = (int) ($_POST['id_usuario'] ?? 0);
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || $idProyecto <= 0 || $idUsuario <= 0) {
                throw new \RuntimeException('Seleccione un usuario válido para liberar.');
            }
            $this->proyectoModel->retirarUsuarioProyecto($idUsuario, $idProyecto);
            $_SESSION['message'] = 'Usuario liberado del proyecto correctamente.';
            $_SESSION['message_type'] = 'success';
        } catch (\Throwable $e) {
            $_SESSION['message'] = $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
        $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
        header('Location: ' . app_navigation_url('adminEmpresa/detalleProyecto', $returnRoute) . '&id=' . $idProyecto);
        exit;
    }

    public function reasignarUsuario(): void
    {
        $idProyectoOrigen = (int) ($_POST['id_proyecto_origen'] ?? 0);
        $idProyectoDestino = (int) ($_POST['id_proyecto_destino'] ?? 0);
        $idUsuario = (int) ($_POST['id_usuario'] ?? 0);
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
                || $idProyectoOrigen <= 0
                || $idProyectoDestino <= 0
                || $idUsuario <= 0) {
                throw new \RuntimeException('Seleccione un usuario y un proyecto válidos para reasignar.');
            }
            $this->proyectoModel->reasignarUsuarioProyecto(
                $idUsuario,
                $idProyectoOrigen,
                $idProyectoDestino
            );
            $_SESSION['message'] = 'Usuario reasignado correctamente.';
            $_SESSION['message_type'] = 'success';
        } catch (\Throwable $e) {
            $_SESSION['message'] = $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
        $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
        header('Location: ' . app_navigation_url('adminEmpresa/detalleProyecto', $returnRoute) . '&id=' . $idProyectoOrigen);
        exit;
    }

    public function cerrar(): void
    {
        $idProyecto = (int) ($_POST['id_proyecto'] ?? 0);
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || $idProyecto <= 0) {
                throw new \RuntimeException('Solicitud de cierre no válida.');
            }
            $this->proyectoModel->cerrarProyecto($idProyecto);
            $_SESSION['message'] = 'Proyecto cerrado correctamente.';
            $_SESSION['message_type'] = 'success';
        } catch (\Throwable $e) {
            $_SESSION['message'] = $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
        $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
        header('Location: ' . app_navigation_url('adminEmpresa/detalleProyecto', $returnRoute) . '&id=' . $idProyecto);
        exit;
    }

    // Guardar proyecto (crear o actualizar)
    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Valores permitidos por los ENUM de la tabla `proyectos`.
            $tiposLugar = ['Obra', 'Oficina', 'Remoto'];
            $estadosProyecto = ['Activo', 'Pausado'];

            $tipoLugar = $_POST['tipo_lugar'] ?? '';
            if (!\in_array($tipoLugar, $tiposLugar, true)) {
                $tipoLugar = 'Obra';
            }

            $estadoProyecto = $_POST['estado_proyecto'] ?? '';

            $idProyecto = (int) ($_POST['id_proyecto'] ?? 0);
            $idJefe = (int) ($_POST['id_jefe_proyecto'] ?? 0);
            $proyectoActual = $idProyecto > 0 ? $this->proyectoModel->getById($idProyecto) : null;
            $fechaInicio = $idProyecto > 0
                ? (string) ($proyectoActual['fecha_inicio'] ?? '')
                : trim((string) ($_POST['fecha_inicio'] ?? ''));
            $fechaFin = trim((string) ($_POST['fecha_fin_estimada'] ?? ''));
            $fechaFinIndeterminada = !empty($_POST['fecha_fin_indeterminada']);
            $fechaAnteriorAutorizada = !empty($_POST['permitir_fecha_inicio_anterior']);
            $fechaInicioValida = \DateTime::createFromFormat('Y-m-d', $fechaInicio);

            $error = '';
            if ($idProyecto > 0 && !$proyectoActual) {
                $error = 'El proyecto que intenta editar no existe.';
            } elseif ($estadoProyecto === 'Finalizado') {
                $error = 'Use la opción de cierre del proyecto para finalizarlo.';
            } elseif (!\in_array($estadoProyecto, $estadosProyecto, true)) {
                $error = 'Seleccione un estado válido para el proyecto.';
            } elseif (!$fechaInicioValida || $fechaInicioValida->format('Y-m-d') !== $fechaInicio) {
                $error = 'Indique una fecha de inicio válida.';
            } elseif ($idProyecto <= 0 && $fechaInicio < date('Y-m-d') && !$fechaAnteriorAutorizada) {
                $error = 'La fecha de inicio no puede ser anterior a hoy sin habilitar la creación retroactiva.';
            } elseif (!$fechaFinIndeterminada) {
                $fechaFinValida = \DateTime::createFromFormat('Y-m-d', $fechaFin);
                if (!$fechaFinValida || $fechaFinValida->format('Y-m-d') !== $fechaFin) {
                    $error = 'Indique una fecha de fin o marque que es indeterminada.';
                } elseif ($fechaFin < $fechaInicio) {
                    $error = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
                }
            }

            if ($error === '' && $idProyecto <= 0) {
                if ($idJefe <= 0) {
                    $error = 'Asigne un Jefe de Proyecto al crear el proyecto.';
                }
            } elseif (
                $error === ''
                && $idProyecto !== ProyectoModel::CENTRAL_OFFICE_PROJECT_ID
                && !$this->proyectoModel->tieneJefeActivo($idProyecto)
            ) {
                $error = 'Asigne primero un Jefe de Proyecto antes de activar o pausar el proyecto.';
            }

            if ($error !== '') {
                $_SESSION['message'] = $error;
                $_SESSION['message_type'] = 'error';
                $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');
                $redirect = $this->projectSaveRedirect($returnRoute, $idProyecto);
                header('Location: ' . $redirect);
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
                ':fecha_fin_estimada' => $fechaFinIndeterminada ? null : $fechaFin,
                ':fecha_fin_indeterminada' => $fechaFinIndeterminada ? 1 : 0
            ];
            
            if ($idProyecto <= 0) {
                $data[':fecha_inicio'] = $fechaInicio;
                try {
                    $this->proyectoModel->crearConJefe($data, $idJefe);
                    $result = true;
                    $message = 'Proyecto creado y Jefe de Proyecto asignado exitosamente.';
                } catch (\Throwable $e) {
                    $result = false;
                    $message = $e->getMessage();
                }
            } else {
                try {
                    $result = $this->proyectoModel->update($idProyecto, $data);
                    $message = $result ? 'Proyecto actualizado exitosamente' : 'Error al actualizar el proyecto';
                } catch (\Throwable $e) {
                    $result = false;
                    $message = $e->getMessage();
                }
            }
            
            $_SESSION['message'] = $message;
            $_SESSION['message_type'] = $result ? 'success' : 'error';
            $returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');
            $redirect = $this->projectSaveRedirect($returnRoute, $idProyecto);
            header('Location: ' . $redirect);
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

    private function validatedReturnParent(): string
    {
        $candidate = trim((string) ($_POST['return_parent'] ?? ''), '/');
        $allowedRoutes = app_navigation_allowed_return_routes()['adminEmpresa'] ?? [];
        return \in_array($candidate, $allowedRoutes, true) ? $candidate : '';
    }

    private function projectSaveRedirect(string $returnRoute, int $idProyecto): string
    {
        if ($returnRoute === 'adminEmpresa/detalleProyecto' && $idProyecto > 0) {
            $returnParent = $this->validatedReturnParent();
            if ($returnParent === '' || $returnParent === 'adminEmpresa/detalleProyecto') {
                $returnParent = 'adminEmpresa/crudProyectos';
            }
            return app_navigation_url('adminEmpresa/detalleProyecto', $returnParent)
                . '&id=' . $idProyecto;
        }

        return app_navigation_url($returnRoute);
    }
}
?>
