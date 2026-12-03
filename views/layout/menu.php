<?php
require_once __DIR__ . '/../../app/helpers/navigation.php';

$script = $_SERVER['SCRIPT_NAME'] ?? '';
$baseUrl = rtrim($script, '/') . '?uri=';
$currentRole = strtolower($_SESSION['user_role'] ?? '');
$currentUri = '/' . trim($_GET['uri'] ?? '', '/');

$isActive = static function (array $prefixes) use ($currentUri): bool {
    foreach ($prefixes as $prefix) {
        if ($prefix === $currentUri || str_starts_with($currentUri, rtrim($prefix, '/') . '/')) {
            return true;
        }
    }
    return false;
};

$linkState = static function (array $prefixes) use ($isActive): string {
    return $isActive($prefixes) ? 'class="active" aria-current="page"' : '';
};

// Determinar el dashboard según el rol del usuario
if (in_array($currentRole, ['admin', 'gerente_general'], true)) {
    $dashboardPath = 'dashboard/superAdmin';
} elseif ($currentRole === 'administrador_oficina') {
    $dashboardPath = 'dashboard/admin';
} else {
    $dashboardPath = 'dashboard/empleado';
}

$rolesUsuarios = ['admin', 'gerente_general', 'administrador_oficina'];
$puedeAdministrarEmpresa = in_array($currentRole, ['admin', 'gerente_general'], true);
$esJefeProyecto = $currentRole === 'jefe_proyectos';
$rutasModuloProyectos = [
    'adminEmpresa/crudProyectos',
    'adminEmpresa/sedeCentral',
    'adminEmpresa/detalleProyecto',
    'adminEmpresa/trazabilidadProyecto',
    'adminEmpresa/proyectosFinalizados',
    'adminEmpresa/agregarProyecto',
];

$rolEtiqueta = [
    'admin' => 'Administrador',
    'gerente_general' => 'Gerente general',
    'administrador_oficina' => 'Administrador de oficina',
    'jefe_proyectos' => 'Jefe de proyectos',
    'residente_obra' => 'Residente de obra',
    'supervisor_campo' => 'Supervisor de campo',
    'empleado' => 'Empleado',
    'practicante' => 'Practicante',
][$currentRole] ?? 'Colaborador';

$rutaActual = trim((string) ($uri ?? $_GET['uri'] ?? ''), '/');
$partesRuta = explode('/', $rutaActual);
$moduloActual = $partesRuta[0] ?? '';
$paginaActual = $partesRuta[1] ?? '';
$esVistaProyectos = in_array($rutaActual, $rutasModuloProyectos, true);
$seccionesBreadcrumb = [
    'dashboard' => ['label' => 'Dashboard', 'url' => $dashboardPath],
    'perfil' => ['label' => 'Mi perfil', 'url' => 'perfil/perfilUsuario'],
    'adminUsuarios' => ['label' => 'Gestión de usuarios', 'url' => 'adminUsuarios/gestionUsuarios'],
    'adminEmpresa' => ['label' => 'Empresa', 'url' => 'adminEmpresa/gestionEmpresa'],
    'asistencia' => ['label' => 'Asistencia', 'url' => 'asistencia/gestionAsistencias'],
    'informes' => ['label' => 'Informes', 'url' => 'informes/gestionInformes'],
    'notificaciones' => ['label' => 'Notificaciones', 'url' => 'notificaciones/gestionNotificaciones'],
    'ayudas' => ['label' => 'Ayudas', 'url' => 'ayudas/gestionAyudas'],
];
$paginasInicioBreadcrumb = [
    'dashboard' => basename($dashboardPath),
    'perfil' => 'perfilUsuario',
    'adminUsuarios' => 'gestionUsuarios',
    'adminEmpresa' => 'gestionEmpresa',
    'asistencia' => 'gestionAsistencias',
    'informes' => 'gestionInformes',
    'notificaciones' => 'gestionNotificaciones',
    'ayudas' => 'gestionAyudas',
];
$rutasBreadcrumb = [
    'dashboard/superAdmin' => 'Panel directivo',
    'dashboard/admin' => 'Panel de oficina',
    'dashboard/empleado' => 'Mi panel',
    'dashboard/calendario' => 'Calendario del sistema',
    'dashboard/dia' => 'Actividad del día',
    'perfil/perfilUsuario' => 'Mi perfil',
    'perfil/modificarDatos' => 'Datos personales',
    'perfil/actualizarFoto' => 'Foto de perfil',
    'perfil/actualizarFirma' => 'Firma digital',
    'perfil/cambiarPassword' => 'Cambiar contraseña',
    'adminUsuarios/gestionUsuarios' => 'Usuarios',
    'adminUsuarios/crudUsuarios' => 'Listado y asignaciones',
    'adminUsuarios/detalleUsuario' => 'Detalle del usuario',
    'adminUsuarios/detalleUsuario/informes' => 'Informes del usuario',
    'adminUsuarios/detalleUsuario/asistencias' => 'Asistencias del usuario',
    'adminUsuarios/detalleUsuario/notificaciones' => 'Notificaciones del usuario',
    'adminUsuarios/historialMovimientosPersonal' => 'Movimientos de personal',
    'adminUsuarios/historialAsignaciones' => 'Historial de asignaciones',
    'adminUsuarios/trazabilidadUsuario' => 'Trazabilidad del usuario',
    'adminUsuarios/altaUsuario' => 'Alta o edición de usuario',
    'adminUsuarios/agregarUsuario' => 'Nuevo usuario',
    'adminUsuarios/suspenderUsuarios' => 'Suspensiones',
    'adminUsuarios/asignarArea' => 'Asignación de áreas',
    'adminUsuarios/asignarCargo' => 'Asignación de cargos',
    'adminUsuarios/AsignacionHorario' => 'Proyectos y horarios',
    'adminEmpresa/gestionEmpresa' => 'Empresa',
    'adminEmpresa/crudAreas' => 'Áreas',
    'adminEmpresa/crearArea' => 'Crear área',
    'adminEmpresa/editarArea' => 'Editar área',
    'adminEmpresa/crudCargos' => 'Cargos',
    'adminEmpresa/crearCargo' => 'Crear cargo',
    'adminEmpresa/editarCargo' => 'Editar cargo',
    'adminEmpresa/crudHorarios' => 'Horarios',
    'adminEmpresa/crudProyectos' => 'Proyectos',
    'adminEmpresa/sedeCentral' => 'Sede Central',
    'adminEmpresa/agregarProyecto' => 'Crear proyecto',
    'adminEmpresa/detalleProyecto' => 'Detalle del proyecto',
    'adminEmpresa/trazabilidadProyecto' => 'Trazabilidad del personal',
    'adminEmpresa/proyectosFinalizados' => 'Proyectos finalizados',
    'adminEmpresa/rolUsuarios' => 'Roles y permisos',
    'asistencia/gestionAsistencias' => 'Asistencia',
    'asistencia/marcarAsistencia' => 'Marcar asistencia',
    'asistencia/historialMisAsistencias' => 'Mi historial',
    'asistencia/historialAsistenciaJefe' => 'Mi historial',
    'asistencia/historialAsistenciaEmpleado' => 'Historial de asistencia',
    'asistencia/HistorialAsistenciaMiEquipo' => 'Historial del equipo',
    'asistencia/marcacionesSinGeolocalizacion' => 'Marcaciones sin geolocalización',
    'asistencia/justificarAsistencia' => 'Justificaciones',
    'asistencia/RegistrarAsistencia' => 'Registro de equipo',
    'informes/gestionInformes' => 'Gestión de informes',
    'informes/informeDiario' => 'Informe diario',
    'informes/informeSemanal' => 'Informe semanal',
    'informes/misInformes' => 'Mis informes',
    'informes/calendarioInformes' => 'Calendario',
    'informes/validarInforme' => 'Revisar informes',
    'informes/historialInformes' => 'Historial general',
    'informes/informesPorProyecto' => 'Informes por proyecto',
    'informes/generados' => 'Informes generados',
    'informes/verInformeDiario' => 'Detalle del informe',
    'informes/versionesInforme' => 'Versiones del informe',
    'informes/editarInformeDiarioDeLaSemana' => 'Editar informe diario',
    'informes/corregirInformeDiario' => 'Corregir informes diarios',
    'informes/corregirInformeSemanal' => 'Corregir informes semanales',
    'notificaciones/gestionNotificaciones' => 'Gestión de notificaciones',
    'notificaciones/ultimasNotificaciones' => 'Últimas notificaciones',
    'notificaciones/misNotificaciones' => 'Mis notificaciones',
    'notificaciones/enviarNotificacion' => 'Enviar notificación',
    'notificaciones/historialNotificaciones' => 'Historial de notificaciones',
    'ayudas/gestionAyudas' => 'Centro de ayuda',
];
$breadcrumbSeccion = $seccionesBreadcrumb[$moduloActual] ?? null;
$rutaInicioModulo = $breadcrumbSeccion['url'] ?? '';
if ($esVistaProyectos) {
    $breadcrumbSeccion = [
        'label' => 'Proyectos',
        'url' => $esJefeProyecto ? 'dashboard/empleado' : 'adminEmpresa/crudProyectos',
    ];
    $rutaInicioModulo = 'adminEmpresa/crudProyectos';
}
$rutaPadrePredeterminada = app_navigation_default_return_route($rutaActual);
$rutaPadreBreadcrumb = $rutaPadrePredeterminada !== ''
    ? app_navigation_return_route($moduloActual, $rutaPadrePredeterminada)
    : '';
if ($esVistaProyectos && !in_array($rutaPadreBreadcrumb, $rutasModuloProyectos, true)) {
    $rutaPadreBreadcrumb = 'adminEmpresa/crudProyectos';
}
$etiquetaPadreBreadcrumb = $rutasBreadcrumb[$rutaPadreBreadcrumb] ?? null;
$rutasPermitidasBreadcrumb = app_navigation_allowed_return_routes()[$moduloActual] ?? [];
$rutaAbueloBreadcrumb = '';
if ($rutaPadreBreadcrumb !== '' && $rutaPadreBreadcrumb !== $rutaInicioModulo) {
    $rutaAbueloCandidata = trim((string) ($_GET['return_parent'] ?? ''), '/');
    if (in_array($rutaAbueloCandidata, $rutasPermitidasBreadcrumb, true)
        && $rutaAbueloCandidata !== $rutaPadreBreadcrumb
        && $rutaAbueloCandidata !== $rutaActual
        && $rutaAbueloCandidata !== $rutaInicioModulo) {
        $rutaAbueloBreadcrumb = $rutaAbueloCandidata;
    }
}
$etiquetaAbueloBreadcrumb = $rutasBreadcrumb[$rutaAbueloBreadcrumb] ?? null;
$hrefPadreBreadcrumb = $rutaPadreBreadcrumb !== ''
    ? app_navigation_url(
        $rutaPadreBreadcrumb,
        $rutaAbueloBreadcrumb !== '' ? $rutaAbueloBreadcrumb : null
    )
    : '';
if ($rutaPadreBreadcrumb === 'adminEmpresa/detalleProyecto' && (int) ($_GET['id'] ?? 0) > 0) {
    $hrefPadreBreadcrumb .= '&id=' . (int) $_GET['id'];
} elseif (in_array($rutaPadreBreadcrumb, [
    'adminUsuarios/detalleUsuario',
    'adminUsuarios/detalleUsuario/informes',
    'adminUsuarios/detalleUsuario/asistencias',
    'adminUsuarios/detalleUsuario/notificaciones',
    'adminUsuarios/trazabilidadUsuario',
], true) && (int) ($_GET['id'] ?? 0) > 0) {
    $hrefPadreBreadcrumb .= '&id=' . (int) $_GET['id'];
} elseif ($rutaPadreBreadcrumb === 'dashboard/calendario') {
    $mesBreadcrumb = (string) ($_GET['mes'] ?? '');
    $mesValido = DateTime::createFromFormat('!Y-m', $mesBreadcrumb);
    if ($mesValido && $mesValido->format('Y-m') === $mesBreadcrumb) {
        $hrefPadreBreadcrumb .= '&mes=' . urlencode($mesBreadcrumb);
    }
}
$breadcrumbPagina = $rutasBreadcrumb[$rutaActual] ?? null;
$hrefSeccionBreadcrumb = $breadcrumbSeccion
    ? app_navigation_url($breadcrumbSeccion['url'])
    : '';
if ($esVistaProyectos && $esJefeProyecto) {
    $hrefSeccionBreadcrumb .= '#mis-proyectos';
}
$rutasActivasProyecto = [
    '/adminEmpresa/crudProyectos',
    '/adminEmpresa/sedeCentral',
    '/adminEmpresa/proyectosFinalizados',
    '/adminEmpresa/detalleProyecto',
    '/adminEmpresa/trazabilidadProyecto',
    '/adminEmpresa/agregarProyecto',
];
$proyectosMenuActivo = $esJefeProyecto
    ? ($esVistaProyectos ? 'class="active" aria-current="page"' : '')
    : $linkState($rutasActivasProyecto);
?>
<div class="menu-backdrop" id="menuBackdrop" aria-hidden="true"></div>
<aside class="menu" id="sidebarMenu" aria-label="Menú principal">
    <!-- El logo lleva al dashboard, pero no se marca como activo: eso le toca a "Dashboard". -->
    <a class="menu-brand" href="<?= $baseUrl ?><?= $dashboardPath ?>" title="Ir al dashboard">
        <img class="menu-brand-logo" src="<?= BASE_PATH ?>public/img/logoByN.png"
            alt="AIA Consultores y Constructores" loading="lazy">
        <span class="menu-brand-text">Informes</span>
    </a>

    <div class="menu-header">
        <h3 class="menu-title">MENÚ</h3>
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Contraer o expandir menú"
            aria-expanded="true">☰</button>
        <button type="button" class="menu-close" id="menuClose" aria-label="Cerrar menú">×</button>
    </div>

    <div class="menu-role" aria-label="Rol actual">
        <span class="menu-role-dot" aria-hidden="true"></span>
        <span class="menu-role-text"><?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
    </div>

    <ul>
        <li><a href="<?= $baseUrl ?><?= $dashboardPath ?>" <?= $linkState(['/dashboard']) ?>>
                <span class="menu-icon"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span><span
                    class="menu-text">Dashboard</span></a></li>

        <li><a href="<?= $baseUrl ?>perfil/perfilUsuario" <?= $linkState(['/perfil']) ?>>
                <span class="menu-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></span><span
                    class="menu-text">Mi perfil</span></a></li>

        <?php if (in_array($currentRole, $rolesUsuarios, true)): ?>
            <li><a href="<?= $baseUrl ?>adminUsuarios/gestionUsuarios" <?= $linkState(['/adminUsuarios']) ?>>
                    <span class="menu-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span><span
                        class="menu-text">Usuarios</span></a></li>
        <?php endif; ?>

        <?php if ($puedeAdministrarEmpresa): ?>
            <li><a href="<?= $baseUrl ?>adminEmpresa/gestionEmpresa" <?= $linkState([
                '/adminEmpresa/gestionEmpresa',
                '/adminEmpresa/crudAreas',
                '/adminEmpresa/crearArea',
                '/adminEmpresa/editarArea',
                '/adminEmpresa/crudCargos',
                '/adminEmpresa/crearCargo',
                '/adminEmpresa/editarCargo',
                '/adminEmpresa/crudHorarios',
                '/adminEmpresa/rolUsuarios',
            ]) ?>>
                    <span class="menu-icon"><i class="bi bi-buildings-fill" aria-hidden="true"></i></span><span
                        class="menu-text">Empresa</span></a></li>
            <li><a href="<?= $baseUrl ?>adminEmpresa/crudProyectos" <?= $linkState([
                '/adminEmpresa/crudProyectos',
                '/adminEmpresa/sedeCentral',
                '/adminEmpresa/proyectosFinalizados',
                '/adminEmpresa/detalleProyecto',
                '/adminEmpresa/trazabilidadProyecto',
                '/adminEmpresa/agregarProyecto',
            ]) ?>>
                    <span class="menu-icon"><i class="bi bi-diagram-3-fill" aria-hidden="true"></i></span><span
                        class="menu-text">Proyectos</span></a></li>
        <?php elseif ($esJefeProyecto): ?>
            <li><a href="<?= $baseUrl ?>dashboard/empleado#mis-proyectos" <?= $proyectosMenuActivo ?>>
                    <span class="menu-icon"><i class="bi bi-diagram-3-fill" aria-hidden="true"></i></span><span
                        class="menu-text">Mis proyectos</span></a></li>
        <?php endif; ?>

        <li><a href="<?= $baseUrl ?>asistencia/gestionAsistencias" <?= $linkState(['/asistencia']) ?>>
                <span class="menu-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span><span
                    class="menu-text">Asistencia</span></a></li>
        <li><a href="<?= $baseUrl ?>informes/gestionInformes" <?= $linkState(['/informes']) ?>>
                <span class="menu-icon"><i class="bi bi-file-earmark-text-fill" aria-hidden="true"></i></span><span
                    class="menu-text">Informes</span></a></li>
        <li><a href="<?= $baseUrl ?>notificaciones/gestionNotificaciones" <?= $linkState(['/notificaciones']) ?>>
                <span class="menu-icon"><i class="bi bi-bell-fill" aria-hidden="true"></i></span><span
                    class="menu-text">Notificaciones</span></a></li>
        <li><a href="<?= $baseUrl ?>ayudas/gestionAyudas" <?= $linkState(['/ayudas']) ?>>
                <span class="menu-icon"><i class="bi bi-life-preserver" aria-hidden="true"></i></span><span
                    class="menu-text">Ayudas</span></a></li>
    </ul>

    <div class="menu-foot">
        <a href="<?= $baseUrl ?>logout" class="menu-logout">
            <span class="menu-icon"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></span><span
                class="menu-text">Cerrar sesión</span></a>
    </div>
</aside>
<?php if ($breadcrumbSeccion && $breadcrumbPagina): ?>
    <?php
    if ($moduloActual === 'dashboard') {
        $esInicioModulo = \in_array($paginaActual, ['superAdmin', 'admin', 'empleado'], true);
    } else {
        $esInicioModulo = $esVistaProyectos
            ? $paginaActual === 'crudProyectos'
            : $paginaActual === ($paginasInicioBreadcrumb[$moduloActual] ?? '');
    }
    ?>
    <nav class="app-breadcrumb" aria-label="Ruta de navegación">
        <a class="app-breadcrumb-home" href="<?= $baseUrl ?><?= $dashboardPath ?>" aria-label="Inicio">
            <i class="bi bi-house-door" aria-hidden="true"></i>
        </a>
        <?php if (!$esInicioModulo): ?>
            <span class="app-breadcrumb-separator" aria-hidden="true">/</span>
            <a href="<?= htmlspecialchars($hrefSeccionBreadcrumb, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($breadcrumbSeccion['label'], ENT_QUOTES, 'UTF-8') ?></a>
            <?php if ($rutaAbueloBreadcrumb !== '' && $etiquetaAbueloBreadcrumb !== null): ?>
                <span class="app-breadcrumb-separator" aria-hidden="true">/</span>
                <a href="<?= app_navigation_url($rutaAbueloBreadcrumb) ?>"><?= htmlspecialchars($etiquetaAbueloBreadcrumb, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
            <?php if ($rutaPadreBreadcrumb !== '' && $rutaPadreBreadcrumb !== $rutaInicioModulo && $rutaPadreBreadcrumb !== $rutaActual && $etiquetaPadreBreadcrumb !== null): ?>
                <span class="app-breadcrumb-separator" aria-hidden="true">/</span>
                <a href="<?= htmlspecialchars($hrefPadreBreadcrumb, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($etiquetaPadreBreadcrumb, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
        <?php endif; ?>
        <span class="app-breadcrumb-separator" aria-hidden="true">/</span>
        <span aria-current="page"><?= htmlspecialchars($esInicioModulo ? $breadcrumbSeccion['label'] : $breadcrumbPagina, ENT_QUOTES, 'UTF-8') ?></span>
    </nav>
<?php endif; ?>
