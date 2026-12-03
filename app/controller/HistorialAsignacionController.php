<?php

namespace App\Controller;

use App\Models\HistorialAsignacionModel;
use App\Models\ProyectoModel;
use App\Middleware\AuthMiddleware;

class HistorialAsignacionController
{
    public function usuarios(): void
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $limite = 20;
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $model = new HistorialAsignacionModel((new \Config\Database())->getConnection());
        $total = $model->contarUsuariosConUltimoMovimiento($busqueda);
        $totalPaginas = max(1, (int) ceil($total / $limite));
        $pagina = min($pagina, $totalPaginas);
        $usuarios = $model->listarUsuariosConUltimoMovimiento(
            $busqueda,
            $limite,
            ($pagina - 1) * $limite
        );
        $desde = $total > 0 ? (($pagina - 1) * $limite) + 1 : 0;
        $hasta = min($pagina * $limite, $total);

        require __DIR__ . '/../../views/adminUsuarios/historialMovimientosPersonal.php';
    }

    public function usuario(int $idUsuario): void
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

        if ($idUsuario <= 0) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $model = new HistorialAsignacionModel((new \Config\Database())->getConnection());
        $total = $model->contarEventosUsuario($idUsuario);
        $limite = 20;
        $totalPaginas = max(1, (int) ceil($total / $limite));
        $pagina = min(max(1, (int) ($_GET['pagina'] ?? 1)), $totalPaginas);
        $desde = $total > 0 ? (($pagina - 1) * $limite) + 1 : 0;
        $hasta = min($pagina * $limite, $total);
        $trazabilidad = $model->obtenerTrazabilidadUsuario(
            $idUsuario,
            $limite,
            ($pagina - 1) * $limite
        );
        if ($trazabilidad === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $empresaModel = new \App\Models\EmpresaModel();
        $areas = $empresaModel->getAllAreas();
        $cargos = $empresaModel->getAllCargos();
        $proyectosActivos = (new ProyectoModel())->obtenerProyectosActivos();
        require __DIR__ . '/../../views/adminUsuarios/trazabilidadUsuario.php';
    }

    public function proyecto(int $idProyecto): void
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos']);

        $rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
        $esSedeCentral = $idProyecto === ProyectoModel::CENTRAL_OFFICE_PROJECT_ID;
        if ($esSedeCentral && !\in_array($rolActual, ['admin', 'gerente_general'], true)) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        if (!\in_array($rolActual, ['admin', 'gerente_general'], true)
            && !(new ProyectoModel())->jefeAsignadoAProyecto(
                (int) ($_SESSION['id_usuario'] ?? 0),
                $idProyecto
            )) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $model = new HistorialAsignacionModel((new \Config\Database())->getConnection());
        $trazabilidad = $model->obtenerTrazabilidadProyecto($idProyecto);
        if ($idProyecto <= 0 || $trazabilidad === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $proyecto = $trazabilidad['proyecto'];
        $personas = $trazabilidad['personas'];
        if ($esSedeCentral) {
            $personas = \array_values(\array_filter(
                $personas,
                static fn(array $persona): bool => strcasecmp((string) ($persona['nombre_rol'] ?? ''), 'Admin') !== 0
            ));

            $prioridadRoles = [
                'Gerente_General' => 0,
                'Administrador_Oficina' => 1,
                'Jefe_Proyectos' => 2,
                'Residente_Obra' => 3,
                'Supervisor_Campo' => 4,
                'Empleado' => 5,
                'Practicante' => 6,
            ];
            \usort($personas, static function (array $a, array $b) use ($prioridadRoles): int {
                $prioridadA = $prioridadRoles[$a['nombre_rol'] ?? ''] ?? PHP_INT_MAX;
                $prioridadB = $prioridadRoles[$b['nombre_rol'] ?? ''] ?? PHP_INT_MAX;

                return ($prioridadA <=> $prioridadB)
                    ?: strcasecmp((string) $a['usuario_nombre'], (string) $b['usuario_nombre']);
            });
        }

        require __DIR__ . '/../../views/adminEmpresa/trazabilidadProyecto.php';
    }

    public function index(): void
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

        $tipos = ['Area', 'Cargo', 'Proyecto', 'Rol'];
        $tipo = (string) ($_GET['tipo'] ?? '');
        if (!\in_array($tipo, $tipos, true)) {
            $tipo = '';
        }
        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $limite = 20;
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $database = new \Config\Database();
        $model = new HistorialAsignacionModel($database->getConnection());
        $total = $model->contar($tipo, $busqueda);
        $totalPaginas = max(1, (int) ceil($total / $limite));
        $pagina = min($pagina, $totalPaginas);
        $registros = $model->listar($tipo, $busqueda, $limite, ($pagina - 1) * $limite);
        $desde = $total > 0 ? (($pagina - 1) * $limite) + 1 : 0;
        $hasta = min($pagina * $limite, $total);

        require __DIR__ . '/../../views/adminUsuarios/historialAsignaciones.php';
    }
}
