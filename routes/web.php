<?php
/**
 * Web Routes - Define todas las rutas de la aplicación
 * Punto de entrada: /index.php (raíz)
 */

use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;

$viewsDir = __DIR__ . '/../views';

// Ruta Raíz: mostrar el formulario de login
if ($uri === '' || $uri === '/') {
    if (isset($_SESSION['user']) && isset($_SESSION['user_role'])) {
        header('Location: ' . BASE_PATH . 'dashboard');
        exit();
    }
    require_once $viewsDir . '/auth/login.php';
    exit();
}

// Ruta de Login GET (muestra el formulario igual que la raíz)
if ($uri === '/login' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_SESSION['user']) && isset($_SESSION['user_role'])) {
        header('Location: ' . BASE_PATH . 'dashboard');
        exit();
    }
    require_once $viewsDir . '/auth/login.php';
    exit();
}

// Ruta de Login POST
if ($uri === '/login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AuthController())->login();
    exit();
}

// Ruta de Logout
if ($uri === '/logout') {
    (new AuthController())->logout();
    exit();
}

// Búsqueda global: cada categoría se filtra en el controlador según el rol.
if (strpos($uri, '/busqueda') === 0) {
    AuthMiddleware::check();
    $busqueda_route = trim(substr($uri, strlen('/busqueda')), '/');
    if ($busqueda_route === '' || $busqueda_route === 'resultados') {
        (new \App\Controller\BusquedaController())->resultados();
        exit();
    }

    header('HTTP/1.0 404 Not Found');
    require_once $viewsDir . '/layout/404.php';
    exit();
}

// Rutas de Asistencia
if (strpos($uri, '/asistencia') === 0) {
    AuthMiddleware::check();
    $asistencia_route = ltrim(str_replace('/asistencia', '', $uri), '/');
    if (empty($asistencia_route)) {
        $asistencia_route = 'gestionAsistencias';
    }

    // Interceptar llamadas API de asistencia
    if ($asistencia_route === 'registrar') {
        $asistenciaCtrl = new \App\Controller\AsistenciaController();
        $asistenciaCtrl->registrarAsistencia();
        exit();
    }
    if ($asistencia_route === 'guardarJustificacion') {
        $asistenciaCtrl = new \App\Controller\AsistenciaController();
        $asistenciaCtrl->guardarJustificacion();
        exit();
    }
    if ($asistencia_route === 'procesarEvaluacion') {
        $asistenciaCtrl = new \App\Controller\AsistenciaController();
        $asistenciaCtrl->procesarEvaluacion();
        exit();
    }
    if ($asistencia_route === 'asignarHorario') {
        $asistenciaCtrl = new \App\Controller\AsistenciaController();
        $asistenciaCtrl->asignarHorario();
        exit();
    }
    if ($asistencia_route === 'asignarProyecto') {
        $asistenciaCtrl = new \App\Controller\AsistenciaController();
        $asistenciaCtrl->asignarProyecto();
        exit();
    }
    if ($asistencia_route === 'asignarTodo') {
        $asistenciaCtrl = new \App\Controller\AsistenciaController();
        $asistenciaCtrl->asignarTodo();
        exit();
    }
    if ($asistencia_route === 'guardarRegistroGrupal') {
        $asistenciaCtrl = new \App\Controller\AsistenciaController();
        $asistenciaCtrl->guardarRegistroGrupal();
        exit();
    }

    if (file_exists($viewsDir . "/asistencia/{$asistencia_route}.php")) {
        require_once $viewsDir . "/asistencia/{$asistencia_route}.php";
    } else {
        header('HTTP/1.0 404 Not Found');
        require_once $viewsDir . '/layout/404.php';
    }
    exit();
}

// Rutas de Informes
if (strpos($uri, '/informes') === 0) {
    AuthMiddleware::check();
    $informes_route = trim(substr($uri, strlen('/informes')), '/');
    if (empty($informes_route)) {
        $informes_route = 'gestionInformes';
    }

    // Acciones POST de revisión y observaciones (P6).
    $accionesRevision = [
        'procesarRevision' => 'guardarRevision',
        'procesarObservacion' => 'procesarObservacion',
        'aprobarInforme' => 'aprobarInforme',
        'archivarInforme' => 'archivarInforme',
    ];
    if (isset($accionesRevision[$informes_route])) {
        $metodo = $accionesRevision[$informes_route];
        (new \App\Controller\RevisionController())->{$metodo}();
        exit();
    }

    // Generación de informes de días sin asistencia o con asistencia sin informe (P7).
    // Subida de imágenes del editor unificado (P5 revisión).
    if (in_array($informes_route, ['generarSinAsistencia', 'generarDesdeAsistencia', 'subirImagenEditor'], true)) {
        (new \App\Controller\InformeController())->{$informes_route}();
        exit();
    }

    if (in_array($informes_route, ['corregirInformeDiario', 'corregirInformeSemanal'], true)) {
        header('Location: ' . BASE_PATH . 'index.php?uri=informes/misInformes');
        exit();
    }

    if (in_array($informes_route, ['informesPorProyecto', 'historialInformes'], true)) {
        $_GET['modo'] = 'proyecto';
        require_once $viewsDir . '/informes/historialInformes.php';
        exit();
    }

    if (file_exists($viewsDir . "/informes/{$informes_route}.php")) {
        require_once $viewsDir . "/informes/{$informes_route}.php";
    } else {
        header('HTTP/1.0 404 Not Found');
        require_once $viewsDir . '/layout/404.php';
    }
    exit();
}

// Rutas de Proyectos
if (strpos($uri, '/proyectos') === 0) {
    header('Location: ' . rtrim(defined('BASE_PATH') ? BASE_PATH : '', '/') . '/adminEmpresa/crudProyectos');
    exit();
}

// Ruta Usuarios (solo admin)
if (strpos($uri, '/adminUsuarios') === 0) {
    AuthMiddleware::check();
    AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

    $admin_route = ltrim(str_replace('/adminUsuarios', '', $uri), '/');
    if (empty($admin_route)) {
        $admin_route = 'gestionUsuarios';
    }

    if ($admin_route === 'crudProyectos') {
        header("Location: " . $base_path . "/proyectos");
        exit();
    }

    $seccionesDetalleUsuario = [
        'detalleUsuario' => 'perfil',
        'detalleUsuario/informes' => 'informes',
        'detalleUsuario/asistencias' => 'asistencias',
        'detalleUsuario/notificaciones' => 'notificaciones',
    ];
    if (isset($seccionesDetalleUsuario[$admin_route])) {
        (new \App\Controller\UsuarioController())->detalle($seccionesDetalleUsuario[$admin_route]);
        exit();
    }

    // Alias: el alta antigua redirige a la vista integral.
    if ($admin_route === 'agregarUsuario') {
        $queryExtra = isset($_GET['id']) ? '&id=' . (int) $_GET['id'] : '';
        $returnRoute = app_navigation_return_route('adminUsuarios', '');
        if ($returnRoute !== '') {
            $queryExtra .= '&return_to=' . rawurlencode($returnRoute);
        }
        header('Location: ' . $base_path . '/index.php?uri=adminUsuarios/altaUsuario' . $queryExtra);
        exit();
    }

    // Alta y edición integral de usuario (P3).
    if (in_array($admin_route, [
        'altaUsuario',
        'procesarAltaIntegral',
        'procesarEdicionIntegral',
        'obtenerUsuarioIntegral',
        'crearCatalogoRapido',
        'crearAreaRapida',
        'crearCargoRapido',
        'crearHorarioRapido',
        'crearProyectoRapido',
    ], true)) {
        $usuarioCtrl = new \App\Controller\UsuarioController();

        switch ($admin_route) {
            case 'altaUsuario':
                $usuarioCtrl->alta();
                break;
            case 'procesarAltaIntegral':
                $usuarioCtrl->procesarAltaIntegral();
                break;
            case 'procesarEdicionIntegral':
                $usuarioCtrl->procesarEdicionIntegral();
                break;
            case 'obtenerUsuarioIntegral':
                $usuarioCtrl->obtenerIntegral();
                break;
            default:
                if ($admin_route === 'crearAreaRapida') {
                    $_POST['tipo'] = 'area';
                } elseif ($admin_route === 'crearCargoRapido') {
                    $_POST['tipo'] = 'cargo';
                } elseif ($admin_route === 'crearHorarioRapido') {
                    $_POST['tipo'] = 'horario';
                } elseif ($admin_route === 'crearProyectoRapido') {
                    $_POST['tipo'] = 'proyecto';
                }
                $usuarioCtrl->crearCatalogoRapido();
                break;
        }
        exit();
    }

    // Interceptar peticiones AJAX del controlador de usuarios
    if ($admin_route === 'procesar') {
        (new \App\Controller\UsuarioController())->procesarPeticion();
        exit();
    }

    if ($admin_route === 'historialAsignaciones') {
        (new \App\Controller\HistorialAsignacionController())->index();
        exit();
    }

    if ($admin_route === 'historialMovimientosPersonal') {
        (new \App\Controller\HistorialAsignacionController())->usuarios();
        exit();
    }

    if ($admin_route === 'trazabilidadUsuario') {
        (new \App\Controller\HistorialAsignacionController())->usuario((int) ($_GET['id'] ?? 0));
        exit();
    }

    if (file_exists($viewsDir . "/adminUsuarios/{$admin_route}.php")) {
        require_once $viewsDir . "/adminUsuarios/{$admin_route}.php";
    } else {
        header('HTTP/1.0 404 Not Found');
        require_once $viewsDir . '/layout/404.php';
    }
    exit();
}

// Ruta Admin Empresa (Estructura, Proyectos, Roles)
if (strpos($uri, '/adminEmpresa') === 0) {
    AuthMiddleware::check();

    $empresa_route = ltrim(str_replace('/adminEmpresa', '', $uri), '/');
    if (empty($empresa_route)) {
        $empresa_route = 'gestionEmpresa';
    }

    $rutasLecturaJefeProyecto = ['detalleProyecto', 'trazabilidadProyecto'];
    AuthMiddleware::checkRole(
        in_array($empresa_route, $rutasLecturaJefeProyecto, true)
            ? ['Admin', 'Gerente_General', 'Jefe_Proyectos']
            : ['Admin', 'Gerente_General']
    );

    if ($empresa_route === 'personalAsignado') {
        (new \App\Controller\EmpresaController())->personalAsignado();
        exit();
    }

    if ($empresa_route === 'trazabilidadProyecto') {
        (new \App\Controller\HistorialAsignacionController())->proyecto((int) ($_GET['id'] ?? 0));
        exit();
    }

    // Interceptar peticiones AJAX de roles
    if ($empresa_route === 'roles/procesar') {
        (new \App\Controller\RolController())->index(); // El constructor ya maneja el procesarPeticionAJAX si es POST
        exit();
    }

    $rutas_proyectos = [
        'crudProyectos',
        'sedeCentral',
        'proyectosFinalizados',
        'detalleProyecto',
        'agregarProyecto',
        'saveProyecto',
        'deleteProyecto',
    ];
    if (in_array($empresa_route, $rutas_proyectos) || strpos($empresa_route, 'proyectos/') === 0) {
        $proyectoCtrl = new \App\Controller\ProyectoController();
        if ($empresa_route === 'crudProyectos') {
            $proyectoCtrl->index();
            exit();
        }
        if ($empresa_route === 'sedeCentral') {
            $proyectoCtrl->sedeCentral();
            exit();
        }
        if ($empresa_route === 'proyectosFinalizados') {
            $proyectoCtrl->finalizados();
            exit();
        }
        if ($empresa_route === 'detalleProyecto') {
            $proyectoCtrl->detalle((int) ($_GET['id'] ?? 0));
            exit();
        }

        // Manejo de acciones del controlador
        if (strpos($empresa_route, 'proyectos/') === 0) {
            $parts = explode('/', str_replace('proyectos/', '', $empresa_route));
            $action = $parts[0];
            $id = $parts[1] ?? null;
            if ($action === 'save')
                $proyectoCtrl->save();
            elseif ($action === 'asignarJefe')
                $proyectoCtrl->asignarJefe();
            elseif ($action === 'asignarApoyo')
                $proyectoCtrl->asignarApoyo();
            elseif ($action === 'retirarUsuario')
                $proyectoCtrl->retirarUsuario();
            elseif ($action === 'reasignarUsuario')
                $proyectoCtrl->reasignarUsuario();
            elseif ($action === 'cerrar')
                $proyectoCtrl->cerrar();
            elseif ($action === 'get' && $id)
                $proyectoCtrl->get($id);
            elseif ($action === 'delete' && $id)
                $proyectoCtrl->delete($id);
            exit();
        }
    }

    if (file_exists($viewsDir . "/adminEmpresa/{$empresa_route}.php")) {
        require_once $viewsDir . "/adminEmpresa/{$empresa_route}.php";
    } else {
        header('HTTP/1.0 404 Not Found');
        require_once $viewsDir . '/layout/404.php';
    }
    exit();
}

// Rutas de Dashboard (protegidas)
if (strpos($uri, '/dashboard') === 0) {
    AuthMiddleware::check();

    $dashboard_route = str_replace('/dashboard', '', $uri);
    $dashboard_route = ltrim($dashboard_route, '/');

    // Si es raíz del dashboard, redirigir al dashboard del usuario
    if (empty($dashboard_route)) {
        $role = strtolower($_SESSION['user_role'] ?? 'empleado');
        $dashboardByRole = [
            'admin' => 'superAdmin',
            'gerente_general' => 'superAdmin',
            'administrador_oficina' => 'admin',
        ];
        $dashboard = $dashboardByRole[$role] ?? 'empleado';
        header('Location: ' . $base_path . '/dashboard/' . $dashboard);
        exit();
    }

    // Cargar dashboard específico del rol
    if (file_exists($viewsDir . "/dashboard/{$dashboard_route}.php")) {
        require_once $viewsDir . "/dashboard/{$dashboard_route}.php";
    } else {
        header('HTTP/1.0 404 Not Found');
        require_once $viewsDir . '/layout/404.php';
    }
    exit();
}

// Rutas de Perfil (usuarios autenticados)
if (strpos($uri, '/perfil') === 0) {
    AuthMiddleware::check();

    // Limpiamos el '/perfil' inicial para saber qué archivo buscar
    $resto = substr($uri, strlen('/perfil'));
    $resto = ltrim($resto, '/');

    // Determinamos el archivo final
    if ($resto === '' || $resto === 'Usuario' || $resto === 'perfilUsuario') {
        $archivo = 'perfilUsuario';
    } else {
        // En caso de que sea algo como 'modificarDatos'
        $partes = explode('/', $resto);
        $archivo = $partes[0];
    }

    $ruta_vista = $viewsDir . "/perfil/{$archivo}.php";

    if (file_exists($ruta_vista)) {
        require_once $ruta_vista;
    } else {
        header('HTTP/1.0 404 Not Found');
        if (file_exists($viewsDir . '/layout/404.php')) {
            require_once $viewsDir . '/layout/404.php';
        } else {
            echo "404 Not Found";
        }
    }
    exit();
}

// Rutas de Notificaciones
if (strpos($uri, '/notificaciones') === 0) {
    AuthMiddleware::check();

    $notificaciones_route = ltrim(str_replace('/notificaciones', '', $uri), '/');
    if (empty($notificaciones_route)) {
        $notificaciones_route = 'gestionNotificaciones';
    }

    $accionesNotificaciones = [
        'listar',
        'cargarMas',
        'contar',
        'marcarLeidas',
        'abrir',
        'procesarEnvio',
    ];

    if (in_array($notificaciones_route, $accionesNotificaciones, true)) {
        (new \App\Controller\NotificacionController())->{$notificaciones_route}();
        exit();
    }

    if (file_exists($viewsDir . "/notificaciones/{$notificaciones_route}.php")) {
        require_once $viewsDir . "/notificaciones/{$notificaciones_route}.php";
    } else {
        header('HTTP/1.0 404 Not Found');
        require_once $viewsDir . '/layout/404.php';
    }
    exit();
}

// Rutas de Ayudas (usuarios autenticados)
if (strpos($uri, '/ayudas') === 0) {
    AuthMiddleware::check();

    // Limpiamos el '/ayudas' inicial para saber qué archivo buscar
    $resto = substr($uri, strlen('/ayudas'));
    $resto = ltrim($resto, '/');

    // Determinamos el archivo final
    if ($resto === '' || $resto === 'Usuario' || $resto === 'gestionAyudas') {
        $archivo = 'gestionAyudas';
    } else {
        // En caso de que sea algo como 'modificarDatos'
        $partes = explode('/', $resto);
        $archivo = $partes[0];
    }

    $ruta_vista = $viewsDir . "/ayudas/{$archivo}.php";

    if (file_exists($ruta_vista)) {
        require_once $ruta_vista;
    } else {
        header('HTTP/1.0 404 Not Found');
        if (file_exists($viewsDir . '/layout/404.php')) {
            require_once $viewsDir . '/layout/404.php';
        } else {
            echo "404 Not Found";
        }
    }
    exit();
}

// 404 - Ruta no encontrada
header('HTTP/1.0 404 Not Found');
require_once $viewsDir . '/layout/404.php';
