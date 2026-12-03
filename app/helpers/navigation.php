<?php

function app_navigation_allowed_return_routes(): array
{
    return [
        'dashboard' => [
            'dashboard/superAdmin',
            'dashboard/admin',
            'dashboard/empleado',
            'dashboard/calendario',
            'dashboard/dia',
        ],
        'perfil' => [
            'perfil/perfilUsuario',
            'perfil/modificarDatos',
            'perfil/actualizarFoto',
            'perfil/actualizarFirma',
            'perfil/cambiarPassword',
        ],
        'adminUsuarios' => [
            'adminUsuarios/gestionUsuarios',
            'adminUsuarios/crudUsuarios',
            'adminUsuarios/detalleUsuario',
            'adminUsuarios/detalleUsuario/informes',
            'adminUsuarios/detalleUsuario/asistencias',
            'adminUsuarios/detalleUsuario/notificaciones',
            'adminUsuarios/historialMovimientosPersonal',
            'adminUsuarios/historialAsignaciones',
            'adminUsuarios/trazabilidadUsuario',
            'adminUsuarios/altaUsuario',
            'adminUsuarios/suspenderUsuarios',
            'adminUsuarios/asignarArea',
            'adminUsuarios/asignarCargo',
            'adminUsuarios/AsignacionHorario',
        ],
        'adminEmpresa' => [
            'adminEmpresa/gestionEmpresa',
            'adminEmpresa/crudAreas',
            'adminEmpresa/crearArea',
            'adminEmpresa/editarArea',
            'adminEmpresa/crudCargos',
            'adminEmpresa/crearCargo',
            'adminEmpresa/editarCargo',
            'adminEmpresa/crudHorarios',
            'adminEmpresa/crudProyectos',
            'adminEmpresa/sedeCentral',
            'adminEmpresa/agregarProyecto',
            'adminEmpresa/detalleProyecto',
            'adminEmpresa/trazabilidadProyecto',
            'adminEmpresa/proyectosFinalizados',
            'adminEmpresa/rolUsuarios',
        ],
        'asistencia' => [
            'asistencia/gestionAsistencias',
            'asistencia/marcarAsistencia',
            'asistencia/historialMisAsistencias',
            'asistencia/historialAsistenciaJefe',
            'asistencia/historialAsistenciaEmpleado',
            'asistencia/HistorialAsistenciaMiEquipo',
            'asistencia/justificarAsistencia',
            'asistencia/RegistrarAsistencia',
        ],
        'informes' => [
            'informes/gestionInformes',
            'informes/informeDiario',
            'informes/informeSemanal',
            'informes/misInformes',
            'informes/calendarioInformes',
            'informes/validarInforme',
            'informes/historialInformes',
            'informes/informesPorProyecto',
            'informes/generados',
            'informes/verInformeDiario',
            'informes/versionesInforme',
            'informes/editarInformeDiarioDeLaSemana',
            'informes/corregirInformeDiario',
            'informes/corregirInformeSemanal',
        ],
        'notificaciones' => [
            'notificaciones/gestionNotificaciones',
            'notificaciones/ultimasNotificaciones',
            'notificaciones/misNotificaciones',
            'notificaciones/enviarNotificacion',
            'notificaciones/historialNotificaciones',
        ],
        'ayudas' => [
            'ayudas/gestionAyudas',
        ],
    ];
}

function app_navigation_default_return_route(string $route): string
{
    static $defaults = [
        'dashboard/calendario' => 'dashboard/superAdmin',
        'dashboard/dia' => 'dashboard/calendario',
        'perfil/modificarDatos' => 'perfil/perfilUsuario',
        'perfil/actualizarFoto' => 'perfil/perfilUsuario',
        'perfil/actualizarFirma' => 'perfil/perfilUsuario',
        'perfil/cambiarPassword' => 'perfil/perfilUsuario',
        'adminUsuarios/crudUsuarios' => 'adminUsuarios/gestionUsuarios',
        'adminUsuarios/detalleUsuario' => 'adminUsuarios/crudUsuarios',
        'adminUsuarios/detalleUsuario/informes' => 'adminUsuarios/detalleUsuario',
        'adminUsuarios/detalleUsuario/asistencias' => 'adminUsuarios/detalleUsuario',
        'adminUsuarios/detalleUsuario/notificaciones' => 'adminUsuarios/detalleUsuario',
        'adminUsuarios/historialMovimientosPersonal' => 'adminUsuarios/gestionUsuarios',
        'adminUsuarios/historialAsignaciones' => 'adminUsuarios/gestionUsuarios',
        'adminUsuarios/trazabilidadUsuario' => 'adminUsuarios/detalleUsuario',
        'adminUsuarios/altaUsuario' => 'adminUsuarios/gestionUsuarios',
        'adminUsuarios/suspenderUsuarios' => 'adminUsuarios/gestionUsuarios',
        'adminUsuarios/asignarArea' => 'adminUsuarios/gestionUsuarios',
        'adminUsuarios/asignarCargo' => 'adminUsuarios/gestionUsuarios',
        'adminUsuarios/AsignacionHorario' => 'adminUsuarios/gestionUsuarios',
        'adminEmpresa/crudAreas' => 'adminEmpresa/gestionEmpresa',
        'adminEmpresa/crearArea' => 'adminEmpresa/gestionEmpresa',
        'adminEmpresa/editarArea' => 'adminEmpresa/gestionEmpresa',
        'adminEmpresa/crudCargos' => 'adminEmpresa/gestionEmpresa',
        'adminEmpresa/crearCargo' => 'adminEmpresa/gestionEmpresa',
        'adminEmpresa/editarCargo' => 'adminEmpresa/gestionEmpresa',
        'adminEmpresa/crudHorarios' => 'adminEmpresa/gestionEmpresa',
        'adminEmpresa/crudProyectos' => 'adminEmpresa/gestionEmpresa',
        'adminEmpresa/sedeCentral' => 'adminEmpresa/crudProyectos',
        'adminEmpresa/agregarProyecto' => 'adminEmpresa/crudProyectos',
        'adminEmpresa/detalleProyecto' => 'adminEmpresa/crudProyectos',
        'adminEmpresa/trazabilidadProyecto' => 'adminEmpresa/detalleProyecto',
        'adminEmpresa/proyectosFinalizados' => 'adminEmpresa/crudProyectos',
        'adminEmpresa/rolUsuarios' => 'adminEmpresa/gestionEmpresa',
        'asistencia/marcarAsistencia' => 'asistencia/gestionAsistencias',
        'asistencia/historialMisAsistencias' => 'asistencia/gestionAsistencias',
        'asistencia/historialAsistenciaJefe' => 'asistencia/gestionAsistencias',
        'asistencia/historialAsistenciaEmpleado' => 'asistencia/gestionAsistencias',
        'asistencia/HistorialAsistenciaMiEquipo' => 'asistencia/gestionAsistencias',
        'asistencia/justificarAsistencia' => 'asistencia/gestionAsistencias',
        'asistencia/RegistrarAsistencia' => 'asistencia/gestionAsistencias',
        'informes/informeDiario' => 'informes/gestionInformes',
        'informes/informeSemanal' => 'informes/gestionInformes',
        'informes/misInformes' => 'informes/gestionInformes',
        'informes/calendarioInformes' => 'informes/gestionInformes',
        'informes/validarInforme' => 'informes/gestionInformes',
        'informes/historialInformes' => 'informes/gestionInformes',
        'informes/informesPorProyecto' => 'informes/gestionInformes',
        'informes/generados' => 'informes/gestionInformes',
        'informes/verInformeDiario' => 'informes/misInformes',
        'informes/versionesInforme' => 'informes/misInformes',
        'informes/editarInformeDiarioDeLaSemana' => 'informes/misInformes',
        'informes/corregirInformeDiario' => 'informes/misInformes',
        'informes/corregirInformeSemanal' => 'informes/misInformes',
        'notificaciones/ultimasNotificaciones' => 'notificaciones/gestionNotificaciones',
        'notificaciones/misNotificaciones' => 'notificaciones/gestionNotificaciones',
        'notificaciones/enviarNotificacion' => 'notificaciones/gestionNotificaciones',
        'notificaciones/historialNotificaciones' => 'notificaciones/gestionNotificaciones',
    ];

    return $defaults[$route] ?? '';
}

function app_navigation_return_route(string $module, string $fallback): string
{
    $value = $_POST['return_to'] ?? $_GET['return_to'] ?? '';
    $candidate = is_string($value) ? trim($value, '/') : '';
    $allowedRoutes = app_navigation_allowed_return_routes()[$module] ?? [];

    return in_array($candidate, $allowedRoutes, true) ? $candidate : $fallback;
}

function app_navigation_url(string $route, ?string $returnTo = null): string
{
    $query = ['uri' => trim($route, '/')];
    if ($returnTo !== null) {
        $query['return_to'] = trim($returnTo, '/');
    }

    return BASE_PATH . 'index.php?' . http_build_query($query);
}

function app_navigation_return_url(string $module, string $fallback): string
{
    return app_navigation_url(app_navigation_return_route($module, $fallback));
}
