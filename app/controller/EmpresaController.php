<?php

namespace App\Controller;

use App\Models\EmpresaModel;
use App\Models\ProyectoModel;

class EmpresaController
{
    public function personalAsignado(): void
    {
        $tipo = (string) ($_GET['tipo'] ?? '');
        $id = (int) ($_GET['id'] ?? 0);

        if (!\in_array($tipo, ['area', 'cargo', 'proyecto'], true) || $id <= 0) {
            http_response_code(400);
            $respuesta = ['error' => 'La consulta de asignación no es válida.'];
        } else {
            $empresaModel = new EmpresaModel();
            $usuarios = $empresaModel->usuariosPorAsignacion($tipo, $id);
            if ($tipo === 'proyecto' && $id === ProyectoModel::CENTRAL_OFFICE_PROJECT_ID) {
                $usuarios = \array_values(\array_filter(
                    $usuarios,
                    static fn(array $usuario): bool => strcasecmp((string) ($usuario['nombre_rol'] ?? ''), 'Admin') !== 0
                ));
            }
            $respuesta = [
                'usuarios' => $usuarios,
            ];
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        $json = json_encode(
            $respuesta,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        );
        if ($json === false) {
            throw new \RuntimeException('No se pudo serializar la respuesta de asignaciones.');
        }
        echo $json;
    }
}
