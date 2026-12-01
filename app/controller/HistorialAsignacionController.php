<?php

namespace App\Controller;

use App\Models\HistorialAsignacionModel;
use App\Middleware\AuthMiddleware;

class HistorialAsignacionController
{
    public function usuarios(): void
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $limite = 50;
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

        require __DIR__ . '/../../views/adminUsuarios/historialMovimientosPersonal.php';
    }

    public function usuario(int $idUsuario): void
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

        $model = new HistorialAsignacionModel((new \Config\Database())->getConnection());
        $trazabilidad = $model->obtenerTrazabilidadUsuario($idUsuario);
        if ($idUsuario <= 0 || $trazabilidad === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        require __DIR__ . '/../../views/adminUsuarios/trazabilidadUsuario.php';
    }

    public function proyecto(int $idProyecto): void
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

        $model = new HistorialAsignacionModel((new \Config\Database())->getConnection());
        $trazabilidad = $model->obtenerTrazabilidadProyecto($idProyecto);
        if ($idProyecto <= 0 || $trazabilidad === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $proyecto = $trazabilidad['proyecto'];
        $personas = $trazabilidad['personas'];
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
        $limite = 50;
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $database = new \Config\Database();
        $model = new HistorialAsignacionModel($database->getConnection());
        $total = $model->contar($tipo, $busqueda);
        $totalPaginas = max(1, (int) ceil($total / $limite));
        $pagina = min($pagina, $totalPaginas);
        $registros = $model->listar($tipo, $busqueda, $limite, ($pagina - 1) * $limite);

        require __DIR__ . '/../../views/adminUsuarios/historialAsignaciones.php';
    }
}
