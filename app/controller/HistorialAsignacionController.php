<?php

namespace App\Controller;

use App\Models\HistorialAsignacionModel;
use App\Middleware\AuthMiddleware;

class HistorialAsignacionController
{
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
