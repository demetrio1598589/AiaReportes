<?php

namespace App\Controller;

use App\Models\EmpresaModel;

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
            $respuesta = [
                'usuarios' => $empresaModel->usuariosPorAsignacion($tipo, $id),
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
