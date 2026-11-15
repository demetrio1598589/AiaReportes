<?php
namespace App\Controller;

use App\Models\AsistenciaModel;
use App\Models\InformeModel;

class AsistenciaController
{
    private $model;

    public function __construct()
    {
        date_default_timezone_set('America/Lima');
        $this->model = new AsistenciaModel();
    }

    public function obtenerDatosVista($id_usuario)
    {
        $fecha = date('Y-m-d');
        $hora = date('H:i:s');

        $h = $this->model->obtenerHorarioUsuario($id_usuario);

        $turno_detectado = "Sin horario";
        $id_tipo_horario = null;
        $estado_auto = "Puntual";

        if ($h) {
            $turno_detectado = $h['nombre'];
            $id_tipo_horario = $h['id_tipo_horario'];

            $limite_puntual = date(
                "H:i:s",
                strtotime($h['hora_entrada_esperada'] . " +" . $h['tolerancia_minutos'] . " minutes")
            );

            if ($hora > $limite_puntual) {
                $estado_auto = "Tardanza";
            }
        }

        $asistencia = $this->model->buscarAsistenciaHoy($id_usuario, $fecha);

        return [
            'turno_detectado' => $turno_detectado,
            'id_tipo_horario' => $id_tipo_horario,
            'asistencia' => $asistencia,
            'estado_auto' => $estado_auto
        ];
    }

    public function registrarAsistencia()
    {
        header('Content-Type: application/json');

        try {

            // 🔐 ASEGURAR SESIÓN
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (!isset($_SESSION['user']['id_usuario'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Sesión expirada.'
                ]);
                exit;
            }

            // 🔥 INPUT SEGURO (NO ROMPE)
            $raw = file_get_contents('php://input');
            $input = json_decode($raw, true);

            if (!is_array($input)) {
                $input = [];
            }

            $id_usuario = $_SESSION['user']['id_usuario'];

            // 🔥 SOLO USUARIOS ACTIVOS PUEDEN REGISTRAR ASISTENCIA
            if (!$this->model->esUsuarioActivo($id_usuario)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Tu cuenta está inactiva. No puedes registrar asistencia.'
                ]);
                exit;
            }

            // 🔥 BACKEND CONTROLA TODO (NO FRONTEND)
            $datosVista = $this->obtenerDatosVista($id_usuario);

            $id_tipo_horario = $datosVista['id_tipo_horario'];
            $estado = $datosVista['estado_auto'];

            if (!$id_tipo_horario) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No tienes un horario asignado.'
                ]);
                exit;
            }

            // 🔥 PROYECTO AUTOMÁTICO
            $id_proyecto = $this->model->obtenerProyectoActual($id_usuario);

            if (!$id_proyecto) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No tienes un proyecto asignado.'
                ]);
                exit;
            }

            // ==========================================
            // 📍 VALIDACIÓN DE GEOLOCALIZACIÓN
            // ==========================================
            $latitud_usuario = $input['latitud'] ?? null;
            $longitud_usuario = $input['longitud'] ?? null;

            if ($latitud_usuario !== null && $longitud_usuario !== null) {
                $proyectoData = $this->model->obtenerDatosProyecto($id_proyecto);
                if ($proyectoData && !empty($proyectoData['latitud_centro'])) {
                    $lat1 = (float) $latitud_usuario;
                    $lon1 = (float) $longitud_usuario;
                    $lat2 = (float) $proyectoData['latitud_centro'];
                    $lon2 = (float) $proyectoData['longitud_centro'];
                    $radio = (int) ($proyectoData['radio_permitido_metros'] ?: 100);

                    // Fórmula Haversine
                    $earthRadius = 6371000; // Radio de la Tierra en metros
                    $dLat = deg2rad($lat2 - $lat1);
                    $dLon = deg2rad($lon2 - $lon1);
                    $a = sin($dLat / 2) * sin($dLat / 2) +
                        cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
                        sin($dLon / 2) * sin($dLon / 2);
                    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
                    $distancia = $earthRadius * $c;

                    if ($distancia > $radio) {
                        echo json_encode([
                            'success' => false,
                            'message' => "Estás fuera de la zona permitida para este proyecto. Distancia: " . round($distancia) . " metros. Radio permitido: $radio metros."
                        ]);
                        exit;
                    }
                }
            }
            // ==========================================

            $fecha = date('Y-m-d');
            $hora = date('H:i:s');

            $asistencia = $this->model->buscarAsistenciaHoy($id_usuario, $fecha);

            // 🟢 REGISTRAR ENTRADA
            if (!$asistencia) {

                $resEntrada = $this->model->registrarEntrada([
                    ':id_usuario' => $id_usuario,
                    ':id_proyecto' => $id_proyecto,
                    ':id_tipo_horario' => $id_tipo_horario,
                    ':fecha' => $fecha,
                    ':hora_entrada' => $hora,
                    ':estado' => $estado,
                    ':latitud' => $latitud_usuario,
                    ':longitud' => $longitud_usuario
                ]);

                if ($resEntrada) {
                    // El informe diario se crea automáticamente solo de lunes a viernes.
                    // En sábado o domingo el colaborador decide si genera el informe del día.
                    if ((int) date('N', strtotime($fecha)) <= 5) {
                        $id_asistencia = $this->model->getConnection()->lastInsertId();
                        $informeModel = new InformeModel();
                        $informeModel->crearInforme($id_usuario, $id_asistencia, $id_proyecto, $fecha);
                    }
                }

                echo json_encode([
                    'success' => true,
                    'message' => "Entrada registrada ($estado)"
                ]);
            }

            // 🔵 REGISTRAR SALIDA
            elseif (is_null($asistencia['hora_salida'])) {

                $this->model->registrarSalida(
                    $asistencia['id_asistencia'],
                    $hora,
                    $latitud_usuario,
                    $longitud_usuario
                );

                echo json_encode([
                    'success' => true,
                    'message' => 'Salida registrada correctamente.'
                ]);
            }

            // 🔴 YA COMPLETÓ
            else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Ya completaste tu asistencia hoy.'
                ]);
            }

        } catch (\Throwable $e) {

            // 🔥 ERROR REAL (DEBUG)
            echo json_encode([
                'success' => false,
                'message' => 'Error interno del servidor',
                'error_real' => $e->getMessage(),
                'linea' => $e->getLine(),
                'archivo' => $e->getFile()
            ]);
        }

        exit;
    }

    // 🔥 OPCIONAL: compatibilidad con tu ruta actual
    public function marcarAsistencia()
    {
        return $this->registrarAsistencia();
    }

    public function obtenerDatosHistorial($getParams, $usuario)
    {
        $filtros = [];

        // 1. Regla de seguridad por Rol
        $rol = $usuario['nombre_rol'] ?? $_SESSION['user_role'] ?? 'Empleado';
        $rol_lower = strtolower($rol);
        $modo = $getParams['modo'] ?? '';

        $roles_propios = ['empleado', 'practicante'];
        $roles_proyecto = ['jefe_proyectos', 'residente_obra', 'supervisor_campo', 'ingeniero', 'supervisor'];

        // Determinar el alcance efectivo
        if (in_array($rol_lower, $roles_propios) || $modo === 'mis') {
            $filtros['id_usuario'] = $usuario['id_usuario'] ?? null;
            $modo_efectivo = 'mis';
        } elseif (in_array($rol_lower, $roles_proyecto) || $modo === 'equipo') {
            $id_proyecto = $this->model->obtenerProyectoActual($usuario['id_usuario']);
            if ($id_proyecto) {
                $filtros['id_proyecto'] = $id_proyecto;
            } else {
                // Si no tiene proyecto asignado, forzamos DNI imposible para que no filtre a toda la empresa
                $filtros['dni'] = '-1';
            }
            // Aún si están filtrados por su proyecto, pueden buscar por DNI específico
            if (!empty($getParams['dni'])) {
                $filtros['search'] = trim($getParams['dni']);
            }
            $filtros['excluir_usuario'] = $usuario['id_usuario'];
            $modo_efectivo = 'equipo';
        } else {
            // Administrador: Visualiza todo
            if (!empty($getParams['dni'])) {
                $filtros['search'] = trim($getParams['dni']);
            }
            $modo_efectivo = 'global';
        }

        // 2. Filtros de Fecha
        if (!empty($getParams['from']) && !empty($getParams['to'])) {
            $filtros['desde'] = $getParams['from'];
            $filtros['hasta'] = $getParams['to'];
        } elseif (!empty($getParams['range'])) {
            if ($getParams['range'] === 'week') {
                $filtros['desde'] = date('Y-m-d', strtotime('monday this week'));
                $filtros['hasta'] = date('Y-m-d', strtotime('sunday this week'));
            } elseif ($getParams['range'] === 'month') {
                $filtros['desde'] = date('Y-m-d', strtotime('first day of this month'));
                $filtros['hasta'] = date('Y-m-d', strtotime('last day of this month'));
            }
        }

        // Si no hay filtro, mostrar el mes actual por defecto
        if (empty($filtros['desde']) && empty($filtros['hasta'])) {
            $filtros['desde'] = date('Y-m-d', strtotime('first day of this month'));
            $filtros['hasta'] = date('Y-m-d', strtotime('last day of this month'));
        }

        // 3. Ejecutar consulta en base al filtro consolidado
        $registros = $this->model->obtenerHistorialAsistencias($filtros);

        // 4. Calcular Estadísticas
        $stats = [
            'total' => count($registros),
            'puntuales' => 0,
            'tardanzas' => 0,
            'faltas' => 0
        ];

        foreach ($registros as $reg) {
            $est = strtolower($reg['estado_asistencia'] ?? '');
            if ($est === 'puntual' || $est === 'justificada') {
                $stats['puntuales']++;
            } elseif ($est === 'tardanza') {
                $stats['tardanzas']++;
            } elseif ($est === 'falta') {
                $stats['faltas']++;
            }
        }

        return [
            'registros' => $registros,
            'stats' => $stats,
            'filtros' => $filtros,
            'rol_viewer' => $rol,
            'modo_efectivo' => $modo_efectivo
        ];
    }


    // ============================================
    // MÓDULO JUSTIFICACIONES
    // ============================================

    public function gestionJustificaciones($usuario, $getParams)
    {
        $rol = strtolower($usuario['nombre_rol'] ?? $_SESSION['user_role'] ?? 'Empleado');
        $data = ['rol' => $rol];

        $roles_evaluadores = ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'supervisor_campo', 'administrador_oficina', 'ingeniero', 'supervisor'];
        $data['es_evaluador'] = in_array($rol, $roles_evaluadores);

        $data['puede_justificar_propio'] = !in_array($rol, ['admin', 'gerente_general']);

        $data['modo_vista'] = $getParams['modo'] ?? 'mis';
        
        // Si no puede justificar su tiempo (ej. Admin o Gerente General), forzamos vista de aprobaciones
        if (!$data['puede_justificar_propio'] && $data['es_evaluador']) {
            $data['modo_vista'] = 'aprobaciones';
        }

        if (!$data['es_evaluador']) {
            $data['modo_vista'] = 'mis';
        }

        if ($data['modo_vista'] === 'mis') {
            // Empleado (o cualquier rol) ve sus faltas y sus justificaciones dadas
            $data['faltas_tardanzas'] = $this->model->obtenerFaltasTardanzasUsuario($usuario['id_usuario']);
            $data['mis_justificaciones'] = $this->model->obtenerMisJustificaciones($usuario['id_usuario']);
        } else {
            // Evaluador ve expedientes
            $filtros = [];
            if (in_array($rol, ['jefe_proyectos', 'residente_obra', 'supervisor_campo', 'ingeniero', 'supervisor'])) {
                $filtros['id_proyecto'] = $this->model->obtenerProyectoActual($usuario['id_usuario']);
                if (!$filtros['id_proyecto'])
                    $filtros['id_proyecto'] = -1;
            }
            $filtros['estado'] = $getParams['status'] ?? 'Pendientes'; // Mapeado a interface
            if ($filtros['estado'] == 'Pendientes')
                $filtros['estado'] = 'Pendiente';
            if ($filtros['estado'] == 'En Revisión')
                $filtros['estado'] = 'Pospuesto';
            if ($filtros['estado'] == 'Finalizados')
                $filtros['estado'] = 'All'; // Se controlará en DB

            $filtros['search'] = $getParams['search'] ?? '';
            $filtros['excluir_usuario'] = $usuario['id_usuario']; // No puede evaluarse a sí mismo

            $data['expedientes'] = $this->model->obtenerListaJustificaciones($filtros);
            $data['filtro_actual'] = $getParams['status'] ?? 'Pendientes';
        }

        return $data;
    }

    public function guardarJustificacion()
    {
        header('Content-Type: application/json');
        try {
            if (session_status() === PHP_SESSION_NONE)
                session_start();
            if (!isset($_SESSION['user']['id_usuario']))
                throw new \Exception('Sesión expirada.');

            $id_usuario = $_SESSION['user']['id_usuario'];
            $id_asistencia = $_POST['id_asistencia'] ?? null;
            $motivo = $_POST['motivo'] ?? '';

            if (!$id_asistencia || empty($motivo)) {
                throw new \Exception('Datos incompletos.');
            }

            // Subir archivo
            $evidencia_ruta = '';
            if (isset($_FILES['evidencia']) && $_FILES['evidencia']['error'] === UPLOAD_ERR_OK) {
                // Configurar ruta public/Uploads/justificaciones
                $uploadDir = __DIR__ . '/../../public/Uploads/justificaciones/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fileName = time() . '_' . basename($_FILES['evidencia']['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['evidencia']['tmp_name'], $targetFile)) {
                    // Guardamos la ruta relativa apta para la web
                    $evidencia_ruta = '/Uploads/justificaciones/' . $fileName;
                } else {
                    throw new \Exception('Error al subir la evidencia.');
                }
            } else {
                throw new \Exception('Debe adjuntar una evidencia válida (PDF, JPG, PNG).');
            }

            $this->model->subirJustificacion([
                ':id_asistencia' => $id_asistencia,
                ':id_usuario' => $id_usuario,
                ':motivo' => trim($motivo),
                ':evidencia_ruta' => $evidencia_ruta
            ]);

            echo json_encode(['success' => true, 'message' => 'Justificación enviada correctamente.']);

        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function procesarEvaluacion()
    {
        header('Content-Type: application/json');
        try {
            if (session_status() === PHP_SESSION_NONE)
                session_start();
            if (!isset($_SESSION['user']['id_usuario']))
                throw new \Exception('Sesión expirada.');

            $input = json_decode(file_get_contents('php://input'), true);
            $id_justificacion = $input['id_justificacion'] ?? null;
            $estado = $input['estado'] ?? null;
            $id_revisor = $_SESSION['user']['id_usuario'];

            if (!$id_justificacion || !in_array($estado, ['Aprobado', 'Rechazado', 'Pospuesto'])) {
                throw new \Exception('Parámetros de estado inválidos.');
            }

            $this->model->evaluarJustificacion($id_justificacion, $estado, $id_revisor);

            echo json_encode(['success' => true, 'message' => "El expediente ha sido marcado como: $estado"]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    // ============================================
    // MÓDULO ASIGNACIÓN HORARIOS Y PROYECTOS
    // ============================================

    public function datosAsignacionHorario()
    {
        $proyectoModel = new \App\Models\ProyectoModel();
        return [
            'sinAsignacion' => $this->model->obtenerUsuariosSinAsignacionV2(),
            'conAsignacion' => $this->model->obtenerTodosUsuariosConAsignacionV2(),
            'horarios'      => $this->model->obtenerTiposHorario(),
            'proyectos'     => $proyectoModel->obtenerProyectosActivos()
        ];
    }

    public function asignarHorario()
    {
        header('Content-Type: application/json');
        try {
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['user']['id_usuario']) || !in_array($_SESSION['user']['nombre_rol'], ['Admin', 'Gerente_General', 'Administrador_Oficina', 'Jefe_Proyectos'])) {
                throw new \Exception('Acceso Denegado.');
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $id_usuario = $input['id_usuario'] ?? null;
            $id_horario = $input['id_horario'] ?? null;

            if (!$id_usuario || !$id_horario) {
                throw new \Exception('Datos incompletos.');
            }

            $this->model->asignarHorarioAUsuario($id_usuario, $id_horario);
            echo json_encode(['success' => true, 'message' => 'Horario asignado correctamente.']);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function asignarProyecto()
    {
        header('Content-Type: application/json');
        try {
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['user']['id_usuario']) || !in_array($_SESSION['user']['nombre_rol'], ['Admin', 'Gerente_General', 'Administrador_Oficina', 'Jefe_Proyectos'])) {
                throw new \Exception('Acceso Denegado.');
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $id_usuario = $input['id_usuario'] ?? null;
            $id_proyecto = $input['id_proyecto'] ?? null;

            if (!$id_usuario || !$id_proyecto) {
                throw new \Exception('Datos incompletos.');
            }

            $proyectoModel = new \App\Models\ProyectoModel();
            $proyectoModel->asignarProyectoAUsuario($id_usuario, $id_proyecto);
            echo json_encode(['success' => true, 'message' => 'Proyecto asignado correctamente.']);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function asignarTodo()
    {
        header('Content-Type: application/json');
        try {
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['user']['id_usuario']) || !in_array($_SESSION['user']['nombre_rol'], ['Admin', 'Gerente_General', 'Administrador_Oficina', 'Jefe_Proyectos'])) {
                throw new \Exception('Acceso Denegado.');
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $id_usuario = $input['id_usuario'] ?? null;
            $id_horario = $input['id_horario'] ?? null;
            $id_proyecto = $input['id_proyecto'] ?? null;

            if (!$id_usuario || !$id_horario || !$id_proyecto) {
                throw new \Exception('Datos incompletos.');
            }

            $ok = $this->model->asignarTodo($id_usuario, $id_horario, $id_proyecto);
            
            echo json_encode([
                'success' => $ok, 
                'message' => $ok ? 'Asignación consolidada correctamente.' : 'Error al procesar la asignación múltiple.'
            ]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    // ============================================
    // MÓDULO REGISTRO GRUPAL / MASIVO (JEFE DE PROYECTO)
    // ============================================

    public function datosRegistroGrupal($usuario)
    {
        $id_proyecto = $this->model->obtenerProyectoActual($usuario['id_usuario']);
        $fecha = date('Y-m-d');
        
        if (!$id_proyecto) {
            return [
                'error' => 'No tienes un proyecto asignado activo. Para tomar lista debes pertenecer a un proyecto.',
                'personal' => [],
                'fecha' => $fecha
            ];
        }

        $personal = $this->model->obtenerPersonalPorProyecto($id_proyecto, $fecha, $usuario['id_usuario']);
        return [
            'error' => null,
            'personal' => $personal,
            'fecha' => $fecha
        ];
    }

    public function guardarRegistroGrupal()
    {
        header('Content-Type: application/json');
        try {
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['user']['id_usuario'])) {
                throw new \Exception('Sesión expirada.');
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $id_usuario_marcacion = $input['id_usuario'] ?? null;
            $estado = $input['estado'] ?? null;

            if (!$id_usuario_marcacion || !in_array($estado, ['Puntual', 'Tardanza', 'Falta'])) {
                throw new \Exception('Datos no válidos.');
            }

            // Solo se puede registrar asistencia a usuarios activos
            if (!$this->model->esUsuarioActivo($id_usuario_marcacion)) {
                throw new \Exception('Solo se puede registrar asistencia a usuarios activos.');
            }

            // Validar que el jefe actual tenga un proyecto asginado
            $id_jefe = $_SESSION['user']['id_usuario'];
            $id_proyecto = $this->model->obtenerProyectoActual($id_jefe);
            
            if (!$id_proyecto) {
                throw new \Exception('No tienes proyecto asignado como responsable.');
            }

            $fecha = date('Y-m-d');
            // Si es falta definimos hora nula o 00:00:00
            $hora = ($estado === 'Falta') ? '00:00:00' : date('H:i:s');

            $this->model->upsertAsistenciaManual($id_usuario_marcacion, $id_proyecto, $fecha, $estado, $hora);

            echo json_encode(['success' => true, 'message' => "Registrado como $estado correctamente."]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}
