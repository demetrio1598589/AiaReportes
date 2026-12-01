<?php

use App\Models\ProyectoModel;

function app_puede_redactar_informe_en_proyecto(int $idProyecto, string $rol): bool
{
    if ($idProyecto <= 0) {
        return false;
    }

    $rol = strtolower(trim($rol));
    if (in_array($rol, ['admin', 'gerente_general'], true)) {
        return $idProyecto === ProyectoModel::CENTRAL_OFFICE_PROJECT_ID;
    }

    return true;
}

/**
 * Resolves the selected project for an employee report flow.
 *
 * @return array{proyectos:array<int,array<string,mixed>>,proyecto:?array,requiere_seleccion:bool,error:string}
 */
function app_resolver_proyecto_informe(int $idUsuario, int $idProyectoSolicitado = 0): array
{
    $proyectos = (new ProyectoModel())->getByUsuario($idUsuario);
    if ($idProyectoSolicitado > 0) {
        foreach ($proyectos as $proyecto) {
            if ((int) $proyecto['id_proyecto'] === $idProyectoSolicitado) {
                return [
                    'proyectos' => $proyectos,
                    'proyecto' => $proyecto,
                    'requiere_seleccion' => false,
                    'error' => '',
                ];
            }
        }

        return [
            'proyectos' => $proyectos,
            'proyecto' => null,
            'requiere_seleccion' => false,
            'error' => 'El proyecto solicitado no está asignado a este usuario.',
        ];
    }

    if (count($proyectos) === 1) {
        return [
            'proyectos' => $proyectos,
            'proyecto' => $proyectos[0],
            'requiere_seleccion' => false,
            'error' => '',
        ];
    }

    return [
        'proyectos' => $proyectos,
        'proyecto' => null,
        'requiere_seleccion' => count($proyectos) > 1,
        'error' => $proyectos
            ? ''
            : 'No tiene proyectos asignados para consultar o generar informes.',
    ];
}
