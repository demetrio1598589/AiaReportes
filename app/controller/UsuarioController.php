<?php
namespace App\Controller;

require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/EmpresaModel.php';
require_once __DIR__ . '/../models/AsistenciaModel.php';
require_once __DIR__ . '/../models/RolModel.php';
require_once __DIR__ . '/../models/ProyectoModel.php';
require_once __DIR__ . '/../models/HistorialAsignacionModel.php';
require_once __DIR__ . '/../models/InformeModel.php';
require_once __DIR__ . '/../models/NotificacionModel.php';
require_once __DIR__ . '/../helpers/navigation.php';
use App\Models\UsuarioModel;
use App\Models\EmpresaModel;
use App\Models\AsistenciaModel;
use App\Models\RolModel;
use App\Models\ProyectoModel;
use App\Models\HistorialAsignacionModel;
use App\Models\InformeModel;
use App\Models\NotificacionModel;
use App\Middleware\AuthMiddleware;
use App\Controller\NotificacionController;

class UsuarioController
{
    private $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
    }

    /**
     * Muestra la tabla de usuarios. 
     * Si recibe un DNI por GET, filtra la lista.
     */
    public function index()
    {
        $dni = $_GET['dni'] ?? '';

        if (!empty($dni)) {
            $resultado = $this->usuarioModel->findByDNI($dni);
            // Si encuentra al usuario lo mete en un array, si no, array vacío
            $usuarios = $resultado ? [$resultado] : [];
        } else {
            $usuarios = UsuarioModel::all();
        }

        // Esta ruta debe coincidir con tu estructura de carpetas
        require __DIR__ . '/../../views/adminUsuarios/crudUsuarios.php';
    }

    /**
     * Retorna la lista de usuarios para ser usada directamente en vistas
     */
    public function listarParaVista()
    {
        return UsuarioModel::all();
    }

    public function detalle(string $seccion = 'perfil'): void
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

        $idUsuario = (int) ($_GET['id'] ?? 0);
        $usuario = $idUsuario > 0 ? $this->usuarioModel->obtenerIntegral($idUsuario) : null;
        if ($usuario === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $secciones = ['perfil', 'informes', 'asistencias', 'notificaciones'];
        if (!in_array($seccion, $secciones, true)) {
            http_response_code(404);
            require __DIR__ . '/../../views/layout/404.php';
            return;
        }

        $rolActual = (string) ($_SESSION['user_role'] ?? '');
        $puedeVerNotificaciones = NotificacionController::puedeVerHistorial($rolActual);
        if ($seccion === 'notificaciones' && !$puedeVerNotificaciones) {
            http_response_code(403);
            exit('No tiene permisos para consultar las notificaciones de este usuario.');
        }

        $rutaPorSeccion = [
            'perfil' => 'adminUsuarios/detalleUsuario',
            'informes' => 'adminUsuarios/detalleUsuario/informes',
            'asistencias' => 'adminUsuarios/detalleUsuario/asistencias',
            'notificaciones' => 'adminUsuarios/detalleUsuario/notificaciones',
        ];
        $rutaActual = $rutaPorSeccion[$seccion];
        $returnRoute = app_navigation_return_route(
            'adminUsuarios',
            'adminUsuarios/crudUsuarios'
        );
        $rutasPermitidas = app_navigation_allowed_return_routes()['adminUsuarios'] ?? [];
        $returnParentSolicitado = trim((string) ($_GET['return_parent'] ?? ''), '/');
        $perfilReturnRoute = in_array($returnParentSolicitado, $rutasPermitidas, true)
            ? $returnParentSolicitado
            : $returnRoute;

        $limite = 20;
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $total = 0;
        $registros = [];
        $totalPaginas = 1;
        $desde = 0;
        $hasta = 0;

        if ($seccion !== 'perfil') {
            $idActor = (int) ($_SESSION['id_usuario'] ?? $_SESSION['user']['id_usuario'] ?? 0);
            $esAlcanceGlobal = in_array(strtolower($rolActual), ['admin', 'gerente_general'], true);
            $idsProyectosPermitidos = [];
            if (!$esAlcanceGlobal) {
                $proyectosAlcance = (new ProyectoModel())->getByUsuario($idActor);
                $idsProyectosPermitidos = array_values(array_unique(array_map(
                    static fn(array $proyecto): int => (int) $proyecto['id_proyecto'],
                    $proyectosAlcance
                )));
            }

            if ($seccion === 'informes') {
                $modelo = new InformeModel();
                $filtros = ['id_usuario' => $idUsuario];
                if (!$esAlcanceGlobal) {
                    $filtros['id_proyecto'] = $idsProyectosPermitidos;
                }
                $total = $modelo->contarHistorial($filtros);
                $totalPaginas = max(1, (int) ceil($total / $limite));
                $pagina = min($pagina, $totalPaginas);
                $registros = $modelo->obtenerHistorial(
                    $filtros,
                    $limite,
                    ($pagina - 1) * $limite
                );
            } elseif ($seccion === 'asistencias') {
                $modelo = new AsistenciaModel($this->usuarioModel->getConnection());
                $filtros = ['id_usuario' => $idUsuario];
                if (!$esAlcanceGlobal) {
                    $filtros['id_proyecto'] = $idsProyectosPermitidos;
                }
                $total = $modelo->contarHistorialAsistencias($filtros);
                $totalPaginas = max(1, (int) ceil($total / $limite));
                $pagina = min($pagina, $totalPaginas);
                $registros = $modelo->obtenerHistorialAsistencias(
                    $filtros,
                    $limite,
                    ($pagina - 1) * $limite
                );
            } elseif ($seccion === 'notificaciones') {
                $modelo = new NotificacionModel($this->usuarioModel->getConnection());
                $filtros = ['id_destinatario' => $idUsuario];
                $total = $modelo->contarHistorial($filtros, $idActor, $rolActual);
                $totalPaginas = max(1, (int) ceil($total / $limite));
                $pagina = min($pagina, $totalPaginas);
                $registros = $modelo->listarHistorial(
                    $filtros,
                    $limite,
                    ($pagina - 1) * $limite,
                    $idActor,
                    $rolActual
                );
            }

            $desde = $total > 0 ? (($pagina - 1) * $limite) + 1 : 0;
            $hasta = min($pagina * $limite, $total);
        }

        require __DIR__ . '/../../views/adminUsuarios/detalleUsuario.php';
    }

    /**
     * PROCESADOR DE ACCIONES AJAX (POST)
     * Este método centraliza Agregar, Editar, Obtener y Eliminar
     */
    public function procesarPeticion()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            header('Content-Type: application/json');
            $accion = $_POST['accion'] ?? '';
            $response = ['success' => false, 'mensaje' => 'Acción no válida'];

            try {
                switch ($accion) {
                    case 'insertar':
                        // El modelo create ya hace el password_hash
                        $id = $this->usuarioModel->create($_POST);

                        if ($id === false) {
                            $response = ['success' => false, 'mensaje' => 'Error al guardar en BD'];
                            break;
                        }

                        $response = [
                            'success' => true,
                            'mensaje' => 'Usuario creado con éxito'
                        ];
                        break;

                    case 'obtener':
                        $id = (int) $_POST['id_usuario'];
                        $user = UsuarioModel::findById($id);
                        if ($user && ($user['nombre_rol'] ?? '') === 'Admin') {
                            echo json_encode(['success' => false, 'mensaje' => 'No se puede obtener ni editar al administrador.']);
                            exit;
                        }
                        if (is_array($user)) {
                            unset($user['password_hash']);
                        }
                        echo json_encode($user);
                        exit; // Salida inmediata para el fetch de edición

                    case 'actualizar':
                        $id = (int) $_POST['id_usuario'];
                        $userTarget = UsuarioModel::findById($id);
                        if ($userTarget && ($userTarget['nombre_rol'] ?? '') === 'Admin') {
                            $response = ['success' => false, 'mensaje' => 'No se puede editar ni alterar al administrador.'];
                            break;
                        }
                        $ok = $this->usuarioModel->update($id, $_POST);
                        $response = [
                            'success' => $ok,
                            'mensaje' => $ok ? 'Usuario actualizado' : 'No hubo cambios o error'
                        ];
                        break;

                    case 'eliminar':
                        $id = (int) $_POST['id_usuario'];
                        $userTarget = UsuarioModel::findById($id);
                        if ($userTarget && ($userTarget['nombre_rol'] ?? '') === 'Admin') {
                            $response = ['success' => false, 'mensaje' => 'No se puede eliminar al administrador.'];
                            break;
                        }
                        if ($this->usuarioModel->tieneInformes($id)) {
                            $response = [
                                'success' => false,
                                'mensaje' => 'El usuario tiene informes asociados. Para conservar el historial, cambie su estado a Archivado en lugar de eliminarlo.'
                            ];
                            break;
                        }
                        $ok = $this->usuarioModel->delete($id);
                        $response = [
                            'success' => $ok,
                            'mensaje' => $ok ? 'Usuario eliminado' : 'No se pudo eliminar'
                        ];
                        break;

                    case 'asignar_area':
                    case 'asignar_cargo':
                    case 'asignar_proyecto':
                        $id = (int) ($_POST['id_usuario'] ?? 0);
                        $userTarget = UsuarioModel::findById($id);
                        if (!$userTarget || ($userTarget['nombre_rol'] ?? '') === 'Admin') {
                            $response = ['success' => false, 'mensaje' => 'Colaborador no válido.'];
                            break;
                        }

                        $tipo = substr($accion, strlen('asignar_'));
                        $campo = 'id_' . $tipo;
                        $seleccion = trim((string) ($_POST[$campo] ?? ''));
                        $liberar = $seleccion === '__liberar__';
                        if (!$liberar && (!ctype_digit($seleccion) || (int) $seleccion <= 0)) {
                            $etiqueta = [
                                'area' => 'un área',
                                'cargo' => 'un cargo',
                                'proyecto' => 'un proyecto',
                            ][$tipo] ?? 'una asignación';
                            $response = ['success' => false, 'mensaje' => 'Selecciona ' . $etiqueta . ' o libera la asignación actual.'];
                            break;
                        }

                        $idAsignacion = $liberar ? 0 : (int) $seleccion;
                        $esPrincipal = (int) ($_POST['es_principal'] ?? 1) === 1 ? 1 : 0;
                        $this->usuarioModel->actualizarAsignacionRapida($id, $tipo, $idAsignacion, $esPrincipal);

                        $nombresTipo = [
                            'area' => 'Área',
                            'cargo' => 'Cargo',
                            'proyecto' => 'Proyecto',
                        ];
                        $mensajesLiberacion = [
                            'area' => 'Área liberada correctamente.',
                            'cargo' => 'Cargo liberado correctamente.',
                            'proyecto' => 'Proyecto liberado correctamente.',
                        ];
                        $nombreTipo = $nombresTipo[$tipo] ?? 'Asignación';
                        $response = [
                            'success' => true,
                            'mensaje' => $liberar
                                ? ($mensajesLiberacion[$tipo] ?? 'Asignación liberada correctamente.')
                                : $nombreTipo . ' asignado correctamente.',
                        ];
                        break;

                }
            } catch (\Exception $e) {
                $response['mensaje'] = "Error: " . $e->getMessage();
            }

            echo json_encode($response);
            exit;
        }
    }

    /**
     * Muestra el formulario unificado de alta y edición de usuario.
     * GET adminUsuarios/altaUsuario            -> alta
     * GET adminUsuarios/altaUsuario&id=ID      -> edición integral
     */
    public function alta()
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

        $id = (int) ($_GET['id'] ?? 0);
        $usuario = null;

        if ($id > 0) {
            $usuario = $this->usuarioModel->obtenerIntegral($id);
            if (!$usuario) {
                http_response_code(404);
                require __DIR__ . '/../../views/layout/404.php';
                return;
            }
            if (($usuario['nombre_rol'] ?? '') === 'Admin') {
                $_SESSION['message'] = 'La cuenta del administrador no se puede editar desde esta vista.';
                $_SESSION['message_type'] = 'error';
                $returnRoute = app_navigation_return_route('adminUsuarios', 'adminUsuarios/gestionUsuarios');
                header('Location: ' . app_navigation_url($returnRoute));
                exit;
            }
        }

        $roles = RolModel::all();
        $empresaModel = new EmpresaModel();
        $cargos = $empresaModel->getAllCargos();
        $areas = $empresaModel->getAllAreas();
        $asistenciaModel = new AsistenciaModel();
        $horarios = $asistenciaModel->obtenerTiposHorario();
        $proyectoModel = new ProyectoModel();
        $proyectos = $proyectoModel->obtenerProyectosActivos();

        require __DIR__ . '/../../views/adminUsuarios/altaUsuario.php';
    }

    public function procesarAltaIntegral()
    {
        $this->guardarIntegral(false);
    }

    public function procesarEdicionIntegral()
    {
        $this->guardarIntegral(true);
    }

    /**
     * Endpoint AJAX para recuperar un usuario con todas sus asociaciones.
     */
    public function obtenerIntegral()
    {
        $this->verificarAccesoJson();

        $id = (int) ($_POST['id_usuario'] ?? $_GET['id_usuario'] ?? 0);
        $usuario = $id > 0 ? $this->usuarioModel->obtenerIntegral($id) : null;

        if (!$usuario) {
            echo json_encode(['success' => false, 'mensaje' => 'Usuario no encontrado.']);
            exit;
        }
        if (($usuario['nombre_rol'] ?? '') === 'Admin') {
            echo json_encode(['success' => false, 'mensaje' => 'La cuenta del administrador no se puede editar.']);
            exit;
        }

        echo json_encode(['success' => true, 'usuario' => $usuario]);
        exit;
    }

    /**
     * Crea un catálogo rápido (área, cargo, horario o proyecto) y lo devuelve como JSON.
     */
    public function crearCatalogoRapido()
    {
        $this->verificarAccesoJson();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'mensaje' => 'Método no permitido.']);
            exit;
        }

        header('Content-Type: application/json; charset=utf-8');

        $tipo = strtolower(trim($_POST['tipo'] ?? ''));
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if ($nombre === '') {
            echo json_encode(['success' => false, 'mensaje' => 'El nombre es obligatorio.']);
            exit;
        }
        if (mb_strlen($nombre) > 100) {
            echo json_encode(['success' => false, 'mensaje' => 'El nombre no debe superar los 100 caracteres.']);
            exit;
        }

        try {
            if ($tipo === 'area' || $tipo === 'cargo') {
                $empresaModel = new EmpresaModel();
                $existente = $tipo === 'area'
                    ? $empresaModel->buscarAreaPorNombre($nombre)
                    : $empresaModel->buscarCargoPorNombre($nombre);

                if ($existente) {
                    echo json_encode([
                        'success' => true,
                        'existente' => true,
                        'id' => (int) ($tipo === 'area' ? $existente['id_area'] : $existente['id_cargo']),
                        'nombre' => $tipo === 'area' ? $existente['nombre_area'] : $existente['nombre_cargo'],
                        'mensaje' => 'El registro ya existía y fue seleccionado.'
                    ]);
                    exit;
                }

                $id = $tipo === 'area'
                    ? $empresaModel->crearAreaYDevolverId($nombre, $descripcion ?: null)
                    : $empresaModel->crearCargoYDevolverId($nombre, $descripcion ?: null);

                $this->registrarAuditoria([
                    'accion' => 'catalogo_creado',
                    'tipo' => $tipo,
                    'id' => $id,
                    'nombre' => $nombre,
                ]);

                echo json_encode([
                    'success' => true,
                    'existente' => false,
                    'id' => $id,
                    'nombre' => $nombre,
                    'mensaje' => ($tipo === 'area' ? 'Área creada correctamente.' : 'Cargo creado correctamente.')
                ]);
                exit;
            }

            if ($tipo === 'horario') {
                $horaEntrada = trim($_POST['hora_entrada'] ?? '');
                $horaSalida = trim($_POST['hora_salida'] ?? '');
                $tolerancia = (int) ($_POST['tolerancia'] ?? 15);

                if (!preg_match('/^\d{2}:\d{2}$/', $horaEntrada) || !preg_match('/^\d{2}:\d{2}$/', $horaSalida)) {
                    echo json_encode(['success' => false, 'mensaje' => 'Indique una hora de entrada y salida válidas.']);
                    exit;
                }
                if ($tolerancia < 0 || $tolerancia > 120) {
                    echo json_encode(['success' => false, 'mensaje' => 'La tolerancia debe estar entre 0 y 120 minutos.']);
                    exit;
                }

                $asistenciaModel = new AsistenciaModel();
                $existente = $asistenciaModel->buscarTipoHorarioPorNombre($nombre);
                if ($existente) {
                    echo json_encode([
                        'success' => true,
                        'existente' => true,
                        'id' => (int) $existente['id_tipo_horario'],
                        'nombre' => $existente['nombre'],
                        'mensaje' => 'El horario ya existía y fue seleccionado.'
                    ]);
                    exit;
                }

                $id = $asistenciaModel->crearTipoHorario($nombre, $descripcion ?: null, $horaEntrada, $horaSalida, $tolerancia);
                $this->registrarAuditoria([
                    'accion' => 'catalogo_creado',
                    'tipo' => 'horario',
                    'id' => $id,
                    'nombre' => $nombre,
                ]);
                echo json_encode([
                    'success' => true,
                    'existente' => false,
                    'id' => $id,
                    'nombre' => $nombre,
                    'mensaje' => 'Horario creado correctamente.'
                ]);
                exit;
            }

            if ($tipo === 'proyecto') {
                $ubicacion = trim($_POST['ubicacion'] ?? '');
                $tipoLugar = trim($_POST['tipo_lugar'] ?? 'Obra');

                if (mb_strlen($ubicacion) > 255) {
                    echo json_encode(['success' => false, 'mensaje' => 'La ubicación no debe superar los 255 caracteres.']);
                    exit;
                }
                if (!in_array($tipoLugar, ['Obra', 'Oficina', 'Remoto'], true)) {
                    echo json_encode(['success' => false, 'mensaje' => 'Seleccione un tipo de lugar válido.']);
                    exit;
                }

                $proyectoModel = new ProyectoModel();
                $existente = $proyectoModel->buscarPorNombre($nombre);
                if ($existente) {
                    echo json_encode([
                        'success' => true,
                        'existente' => true,
                        'id' => (int) $existente['id_proyecto'],
                        'nombre' => $existente['nombre_proyecto'],
                        'mensaje' => 'El proyecto ya existía y fue seleccionado.'
                    ]);
                    exit;
                }

                $id = $proyectoModel->crearRapidoYDevolverId($nombre, $ubicacion, $tipoLugar);
                $this->registrarAuditoria([
                    'accion' => 'catalogo_creado',
                    'tipo' => 'proyecto',
                    'id' => $id,
                    'nombre' => $nombre,
                ]);
                echo json_encode([
                    'success' => true,
                    'existente' => false,
                    'id' => $id,
                    'nombre' => $nombre,
                    'mensaje' => 'Proyecto creado correctamente.'
                ]);
                exit;
            }

            echo json_encode(['success' => false, 'mensaje' => 'Tipo de catálogo no válido.']);
        } catch (\Throwable $e) {
            error_log('Error en crearCatalogoRapido: ' . $e->getMessage());
            $mensaje = 'No se pudo crear el registro.';
            if ($e instanceof \PDOException && $e->getCode() === '23000') {
                $mensaje = 'Ya existe un registro con ese nombre.';
            }
            echo json_encode(['success' => false, 'mensaje' => $mensaje]);
        }
        exit;
    }

    private function guardarIntegral(bool $esEdicion): void
    {
        $this->verificarAccesoJson();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'mensaje' => 'Método no permitido.']);
            exit;
        }

        header('Content-Type: application/json; charset=utf-8');

        $id = (int) ($_POST['id_usuario'] ?? 0);
        $fotoSubida = null;

        try {
            if ($esEdicion) {
                $objetivo = $id > 0 ? UsuarioModel::findById($id) : null;
                if (!$objetivo) {
                    echo json_encode(['success' => false, 'mensaje' => 'El usuario a editar no existe.']);
                    exit;
                }
                if (($objetivo['nombre_rol'] ?? '') === 'Admin') {
                    echo json_encode(['success' => false, 'mensaje' => 'La cuenta del administrador no se puede editar.']);
                    exit;
                }
            }

            $errores = $this->validarIntegral($_POST, $esEdicion, $id);
            if (!empty($errores)) {
                echo json_encode([
                    'success' => false,
                    'mensaje' => 'Revise los campos marcados antes de guardar.',
                    'errores' => $errores
                ]);
                exit;
            }

            $dni = trim($_POST['dni'] ?? '');
            $fotoActual = trim($_POST['foto_actual'] ?? '');
            $fotoPerfil = $fotoActual !== '' ? $fotoActual : 'default_user.png';

            if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                    throw new \RuntimeException('No se pudo subir la fotografía. Intente nuevamente.');
                }
                if (($_FILES['foto']['size'] ?? 0) > 2 * 1024 * 1024) {
                    throw new \RuntimeException('La fotografía no debe superar los 2 MB.');
                }

                $extension = strtolower(pathinfo($_FILES['foto']['name'] ?? '', PATHINFO_EXTENSION));
                if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new \RuntimeException('Formato de fotografía no permitido. Use JPG, PNG o WEBP.');
                }

                $directorio = dirname(__DIR__, 2) . '/public/Uploads/perfiles/';
                if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
                    throw new \RuntimeException('No se pudo preparar el directorio de fotografías.');
                }

                $fotoPerfil = 'user_' . preg_replace('/\D/', '', $dni) . '_' . time() . '.' . $extension;
                $destino = $directorio . $fotoPerfil;
                if (!move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                    throw new \RuntimeException('No se pudo guardar la fotografía en el servidor.');
                }
                $fotoSubida = $destino;
            }

            $data = [
                'nombres' => trim($_POST['nombres'] ?? ''),
                'apellidos' => trim($_POST['apellidos'] ?? ''),
                'dni' => $dni,
                'telefono' => trim($_POST['telefono'] ?? ''),
                'correo' => trim($_POST['correo'] ?? ''),
                'direccion' => trim($_POST['direccion'] ?? ''),
                'genero' => in_array($_POST['genero'] ?? '', ['Masculino', 'Femenino', 'Sin asignar', 'Otro'], true)
                    ? $_POST['genero']
                    : 'Sin asignar',
                'profesion' => trim($_POST['profesion'] ?? ''),
                'id_rol' => (int) ($_POST['id_rol'] ?? 0),
                'estado' => in_array($_POST['estado'] ?? '', ['Activo', 'Inactivo', 'Suspendido', 'Archivado'], true)
                    ? $_POST['estado']
                    : 'Activo',
                'password' => (string) ($_POST['password'] ?? ''),
                'foto_perfil' => $fotoPerfil,
                'id_cargo' => (int) ($_POST['id_cargo'] ?? 0),
                'id_area' => (int) ($_POST['id_area'] ?? 0),
                'areas_secundarias' => array_map('intval', (array) ($_POST['areas_secundarias'] ?? [])),
                'id_horario' => (int) ($_POST['id_horario'] ?? 0),
                'id_proyectos' => array_values(array_unique(array_filter(
                    array_map('intval', (array) ($_POST['id_proyectos'] ?? [])),
                    static function (int $id): bool {
                        return $id > 0;
                    }
                ))),
            ];

            if ($esEdicion) {
                $this->usuarioModel->actualizarConAsignaciones($id, $data);
                $mensaje = 'Usuario y asignaciones actualizados correctamente.';
            } else {
                $id = $this->usuarioModel->crearConAsignaciones($data);
                $mensaje = 'Usuario y asignaciones registrados correctamente.';
            }

            $this->registrarAuditoria([
                'accion' => $esEdicion ? 'usuario_actualizado' : 'usuario_creado',
                'id_usuario' => $id,
                'datos' => [
                    'nombres' => $data['nombres'],
                    'apellidos' => $data['apellidos'],
                    'dni' => $data['dni'],
                    'correo' => $data['correo'],
                    'id_rol' => $data['id_rol'],
                    'estado' => $data['estado'],
                ],
                'asignaciones' => [
                    'id_cargo' => $data['id_cargo'],
                    'id_area' => $data['id_area'],
                    'areas_secundarias' => $data['areas_secundarias'],
                    'id_horario' => $data['id_horario'],
                    'id_proyectos' => $data['id_proyectos'],
                ],
            ]);

            echo json_encode([
                'success' => true,
                'mensaje' => $mensaje,
                'id_usuario' => $id,
                'redirect' => app_navigation_url(app_navigation_return_route('adminUsuarios', 'adminUsuarios/gestionUsuarios'))
            ]);
        } catch (\Throwable $e) {
            if ($fotoSubida !== null && is_file($fotoSubida)) {
                @unlink($fotoSubida);
            }
            error_log('Error en guardarIntegral: ' . $e->getMessage());

            $mensaje = 'No se pudo guardar el usuario. No se aplicó ningún cambio.';
            if ($e instanceof \PDOException) {
                $driverCode = (int) ($e->errorInfo[1] ?? 0);
                if ($driverCode === 1062) {
                    $mensaje = 'El DNI o el correo ya están registrados en otro usuario.';
                } elseif ($driverCode === 1452) {
                    $mensaje = 'Una de las asignaciones seleccionadas ya no existe. Recargue la página y vuelva a intentarlo.';
                }
            }

            echo json_encode(['success' => false, 'mensaje' => $mensaje]);
        }
        exit;
    }

    private function validarIntegral(array $data, bool $esEdicion, int $id): array
    {
        $errores = [];

        if (trim($data['nombres'] ?? '') === '') {
            $errores['nombres'] = 'Los nombres son obligatorios.';
        }
        if (trim($data['apellidos'] ?? '') === '') {
            $errores['apellidos'] = 'Los apellidos son obligatorios.';
        }

        $dni = trim($data['dni'] ?? '');
        if (!preg_match('/^\d{8}$/', $dni)) {
            $errores['dni'] = 'El DNI debe tener exactamente 8 dígitos.';
        }

        $correo = trim($data['correo'] ?? '');
        if ($correo === '') {
            $errores['correo'] = 'El correo electrónico es obligatorio.';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'El correo electrónico no es válido.';
        }

        $telefono = trim($data['telefono'] ?? '');
        if ($telefono !== '' && !preg_match('/^\d{9}$/', $telefono)) {
            $errores['telefono'] = 'El celular debe contener exactamente 9 dígitos.';
        }

        if ((int) ($data['id_rol'] ?? 0) <= 0) {
            $errores['id_rol'] = 'Seleccione un rol para el usuario.';
        }
        if ((int) ($data['id_area'] ?? 0) <= 0) {
            $errores['id_area'] = 'Seleccione un área principal para el usuario.';
        }
        if ((int) ($data['id_horario'] ?? 0) <= 0) {
            $errores['id_horario'] = 'Seleccione un horario para el usuario.';
        }
        $idProyectos = array_values(array_unique(array_filter(
            array_map('intval', (array) ($data['id_proyectos'] ?? [])),
            static function (int $id): bool {
                return $id > 0;
            }
        )));
        if (empty($idProyectos)) {
            $errores['id_proyectos'] = 'Seleccione al menos un proyecto para el usuario.';
        } else {
            $proyectoModel = new ProyectoModel();
            foreach ($idProyectos as $idProyecto) {
                $proyecto = $proyectoModel->getById($idProyecto);
                if (!$proyecto || ($proyecto['estado_proyecto'] ?? '') !== 'Activo') {
                    $errores['id_proyectos'] = 'Uno o más proyectos ya no están disponibles.';
                    break;
                }
            }
        }

        $password = (string) ($data['password'] ?? '');
        $confirmacion = (string) ($data['password_confirm'] ?? '');

        if (!$esEdicion && $password === '') {
            $errores['password'] = 'La contraseña inicial es obligatoria.';
        } elseif ($password !== '' && mb_strlen($password) < 6) {
            $errores['password'] = 'La contraseña debe tener al menos 6 caracteres.';
        }
        if ($password !== '' && $password !== $confirmacion) {
            $errores['password_confirm'] = 'Las contraseñas no coinciden.';
        }

        if (!empty($errores['dni']) || !empty($errores['correo'])) {
            return $errores;
        }

        $conn = $this->usuarioModel->getConnection();

        $sql = "SELECT id_usuario FROM usuarios WHERE dni = :dni";
        $params = [':dni' => $dni];
        if ($esEdicion) {
            $sql .= " AND id_usuario <> :id";
            $params[':id'] = $id;
        }
        $stmt = $conn->prepare($sql . " LIMIT 1");
        $stmt->execute($params);
        if ($stmt->fetchColumn()) {
            $errores['dni'] = 'Ya existe un usuario registrado con ese DNI.';
        }

        if ($correo !== '') {
            $sql = "SELECT id_usuario FROM usuarios WHERE LOWER(correo) = LOWER(:correo)";
            $params = [':correo' => $correo];
            if ($esEdicion) {
                $sql .= " AND id_usuario <> :id";
                $params[':id'] = $id;
            }
            $stmt = $conn->prepare($sql . " LIMIT 1");
            $stmt->execute($params);
            if ($stmt->fetchColumn()) {
                $errores['correo'] = 'Ya existe un usuario registrado con ese correo.';
            }
        }

        return $errores;
    }

    /**
     * Registro de auditoría en archivo (P3). La auditoría estructurada en BD
     * se implementará en el paquete P4.
     */
    private function registrarAuditoria(array $evento): void
    {
        $directorio = dirname(__DIR__, 2) . '/logs';
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            error_log('No se pudo preparar el directorio de auditoría.');
            return;
        }

        $evento = array_merge([
            'fecha' => (new \DateTimeImmutable('now', new \DateTimeZone('America/Lima')))->format('c'),
            'actor_id' => $_SESSION['id_usuario'] ?? null,
            'actor_dni' => $_SESSION['user']['dni'] ?? null,
            'actor_rol' => $_SESSION['user_role'] ?? null,
        ], $evento);

        $linea = json_encode($evento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($linea !== false) {
            @file_put_contents($directorio . '/auditoria_usuarios.log', $linea . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }

    private function verificarAccesoJson(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!isset($_SESSION['user'], $_SESSION['id_usuario'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'mensaje' => 'La sesión expiró. Recargue la página e intente nuevamente.']);
            exit;
        }

        $rol = strtolower($_SESSION['user_role'] ?? '');
        if (!in_array($rol, ['admin', 'gerente_general', 'administrador_oficina'], true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'mensaje' => 'No tiene permisos para realizar esta acción.']);
            exit;
        }
    }

    public function suspender()
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);
        $usuarios = $this->usuarioModel->getAllWithRoles();
        $message = $_SESSION['message'] ?? null;
        $message_type = $_SESSION['message_type'] ?? null;
        unset($_SESSION['message'], $_SESSION['message_type']);
        require __DIR__ . '/../../views/adminUsuarios/suspenderUsuarios.php';
    }

    public function toggleStatus()
    {
        AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_usuario'], $_POST['estado'])) {
            $id = (int) $_POST['id_usuario'];
            $estadoActual = $_POST['estado'];
            $nuevoEstado = ($estadoActual === 'Activo') ? 'Inactivo' : 'Activo';

            if ($id == $_SESSION['user']['id_usuario']) {
                $_SESSION['message'] = "No puedes cambiar el estado de tu propia cuenta.";
                $_SESSION['message_type'] = "error";
                header('Location: ' . BASE_PATH . 'index.php?uri=usuarios/suspender');
                exit;
            }

            $userTarget = UsuarioModel::findById($id);
            if ($userTarget && ($userTarget['nombre_rol'] ?? '') === 'Admin') {
                $_SESSION['message'] = "No se puede suspender ni tocar la cuenta del Administrador.";
                $_SESSION['message_type'] = "error";
                header('Location: ' . BASE_PATH . 'index.php?uri=usuarios/suspender');
                exit;
            }

            if ($this->usuarioModel->updateStatus($id, $nuevoEstado)) {
                $_SESSION['message'] = "Estado del usuario actualizado correctamente.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Error al actualizar el estado.";
                $_SESSION['message_type'] = "error";
            }
        }
        header('Location: ' . BASE_PATH . 'index.php?uri=usuarios/suspender');
        exit;
    }
}

// Auto-ejecución solo cuando el archivo se invoca directamente
// (crudUsuarios.php postea a app/controller/UsuarioController.php de forma directa).
$scriptActual = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($scriptActual !== '' && realpath($scriptActual) === realpath(__FILE__)) {
    $controller = new UsuarioController();

    // Si es una petición POST (AJAX), procesamos y morimos aquí.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $controller->procesarPeticion();
    }

    // Si entras por URL con ?dni=, ejecutamos el index
    if (isset($_GET['dni'])) {
        $controller->index();
    }
}