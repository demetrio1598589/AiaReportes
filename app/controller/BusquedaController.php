<?php

namespace App\Controller;

use App\Models\AsistenciaModel;
use App\Models\BusquedaModel;

class BusquedaController
{
    public function resultados(): void
    {
        $usuario = $_SESSION['user'] ?? [];
        $idUsuario = (int) ($usuario['id_usuario'] ?? 0);
        $rol = strtolower((string) ($_SESSION['user_role'] ?? ''));
        $error = '';
        $consultaInput = $_GET['q'] ?? '';
        $consulta = \is_string($consultaInput) ? trim($consultaInput) : '';
        if (isset($_GET['q']) && !\is_string($_GET['q'])) {
            $error = 'El término de búsqueda no es válido.';
        }
        $tipoInput = $_GET['tipo'] ?? 'todo';
        $tipo = \is_string($tipoInput) ? strtolower(trim($tipoInput)) : 'todo';
        if (isset($_GET['tipo']) && !\is_string($_GET['tipo'])) {
            $error = 'El tipo de búsqueda no es válido.';
        }
        $paginaInput = $_GET['page'] ?? 1;
        $pagina = \is_scalar($paginaInput) ? max(1, min(100000, (int) $paginaInput)) : 1;
        if (isset($_GET['page']) && !\is_scalar($_GET['page'])) {
            $error = 'La página solicitada no es válida.';
        }
        $modelo = new BusquedaModel();
        $tiposDisponibles = $modelo->tiposDisponibles($rol);
        $resultados = [];

        if (!\array_key_exists($tipo, $tiposDisponibles)) {
            $error = 'No tienes permiso para consultar ese tipo de información.';
            $tipo = 'todo';
        }
        $longitudConsulta = function_exists('mb_strlen') ? mb_strlen($consulta, 'UTF-8') : \strlen($consulta);
        if ($longitudConsulta > 120) {
            $error = 'La búsqueda no puede superar los 120 caracteres.';
            $consulta = function_exists('mb_substr')
                ? mb_substr($consulta, 0, 120, 'UTF-8')
                : substr($consulta, 0, 120);
        }

        $limite = $tipo === 'todo' ? 5 : 20;
        $offset = $tipo === 'todo' ? 0 : ($pagina - 1) * $limite;
        if ($consulta !== '' && $error === '') {
            $rolesCampo = ['jefe_proyectos', 'residente_obra', 'supervisor_campo'];
            $necesitaProyectoActual = \in_array($rol, $rolesCampo, true)
                && \in_array($tipo, ['todo', 'justificaciones'], true);
            $proyectoActual = null;
            if ($necesitaProyectoActual) {
                $asistenciaModel = new AsistenciaModel();
                $proyectoActual = $asistenciaModel->obtenerProyectoActual($idUsuario);
            }
            $resultados = $modelo->buscar(
                $consulta,
                $tipo,
                $idUsuario,
                $rol,
                $limite,
                $offset,
                $proyectoActual !== null ? (int) $proyectoActual : null
            );
        }

        $baseUri = BASE_PATH . 'index.php?';
        $dashboardRuta = \in_array($rol, ['admin', 'gerente_general'], true)
            ? 'dashboard/superAdmin'
            : ($rol === 'administrador_oficina' ? 'dashboard/admin' : 'dashboard/empleado');

        foreach ($resultados as &$grupo) {
            foreach ($grupo['items'] as &$item) {
                $item['url'] = $baseUri . http_build_query(
                    array_merge(['uri' => $item['ruta']], $item['parametros'] ?? [])
                );
                if (!empty($item['ancla'])) {
                    $item['url'] .= '#' . rawurlencode((string) $item['ancla']);
                }
            }
            unset($item);
        }
        unset($grupo);

        require __DIR__ . '/../../views/busqueda/resultados.php';
    }
}
