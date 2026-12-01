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
        $proyectos = $this->model->obtenerProyectosAsignados((int) $id_usuario);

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
            'estado_auto' => $estado_auto,
            'proyectos_asignados' => $proyectos,
            'solo_sede_central' => count($proyectos) === 1
                && (int) $proyectos[0]['id_proyecto'] === AsistenciaModel::SEDE_CENTRAL_PROYECTO_ID,
        ];
    }

    public function registrarAsistencia()
    {
        header('Content-Type: application/json');

        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (!isset($_SESSION['user']['id_usuario'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Sesión expirada.'
                ]);
                return;
            }

            $raw = file_get_contents('php://input');
            $input = json_decode($raw, true);
            if (!is_array($input)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'La solicitud de asistencia no es válida.'
                ]);
                return;
            }

            $id_usuario = (int) $_SESSION['user']['id_usuario'];

            if (!$this->model->esUsuarioActivo($id_usuario)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Tu cuenta está inactiva. No puedes registrar asistencia.'
                ]);
                return;
            }

            $datosVista = $this->obtenerDatosVista($id_usuario);
            $id_tipo_horario = $datosVista['id_tipo_horario'];
            $estado = $datosVista['estado_auto'];

            if (!$id_tipo_horario) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No tienes un horario asignado.'
                ]);
                return;
            }

            $proyectos = $datosVista['proyectos_asignados'];
            if (empty($proyectos)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No tienes proyectos activos asignados. Contacta a tu administrador.'
                ]);
                return;
            }

            $fecha = date('Y-m-d');
            $hora = date('H:i:s');
            $asistencia = $this->model->buscarAsistenciaHoy($id_usuario, $fecha);
            if ($asistencia && !is_null($asistencia['hora_salida'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Ya completaste tu asistencia hoy.'
                ]);
                return;
            }

            $esEmergencia = filter_var(
                $input['marcacion_emergencia'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );
            $confirmarMarcacionExcepcional = filter_var(
                $input['confirmar_marcacion_excepcional'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );
            $confirmarSalidaTemprana = filter_var(
                $input['confirmar_salida_temprana'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );
            if ($esEmergencia && (!$confirmarMarcacionExcepcional || !empty($datosVista['solo_sede_central']))) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Confirma la marcación sin geolocalización desde un proyecto fuera de la sede central.'
                ]);
                return;
            }

            $id_proyecto = null;
            $latitud_usuario = null;
            $longitud_usuario = null;
            $proyectoSeleccionado = null;
            $motivoEmergencia = '';
            $marcacionFueraDeRango = false;

            if ($esEmergencia) {
                $id_proyecto_input = filter_var($input['id_proyecto'] ?? null, FILTER_VALIDATE_INT);
                $motivoEmergencia = trim((string) ($input['motivo_emergencia'] ?? ''));
                if (!$id_proyecto_input || mb_strlen($motivoEmergencia, 'UTF-8') < 10 || mb_strlen($motivoEmergencia, 'UTF-8') > 500) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Selecciona un proyecto asignado e indica un motivo de entre 10 y 500 caracteres.'
                    ]);
                    return;
                }

                foreach ($proyectos as $proyecto) {
                    if ((int) $proyecto['id_proyecto'] === (int) $id_proyecto_input) {
                        $proyectoSeleccionado = $proyecto;
                        break;
                    }
                }

                if (!$proyectoSeleccionado) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'El proyecto seleccionado no está asignado a tu cuenta o ya no está activo.'
                    ]);
                    return;
                }

                $id_proyecto = (int) $proyectoSeleccionado['id_proyecto'];
            } elseif (!empty($datosVista['solo_sede_central'])) {
                $proyectoSeleccionado = $proyectos[0];
                $id_proyecto = (int) $proyectoSeleccionado['id_proyecto'];
            } elseif ($asistencia) {
                $id_proyecto = (int) $asistencia['id_proyecto'];
                $datosProyecto = $this->model->obtenerDatosProyecto($id_proyecto);
                if (!$datosProyecto) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'No se encontró el proyecto asociado a tu entrada de hoy.'
                    ]);
                    return;
                }
                $proyectoSeleccionado = array_merge($datosProyecto, [
                    'id_proyecto' => $id_proyecto,
                ]);
            } else {
                $latitud_input = $input['latitud'] ?? null;
                $longitud_input = $input['longitud'] ?? null;

                if (!is_numeric($latitud_input) || !is_numeric($longitud_input)) {
                    echo json_encode([
                        'success' => false,
                        'code' => 'GEOLOCATION_REQUIRED',
                        'emergency_available' => true,
                        'message' => 'Debes permitir la geolocalización para validar tu ubicación o elegir la opción de marcar sin geolocalización.'
                    ]);
                    return;
                }

                $latitud_usuario = (float) $latitud_input;
                $longitud_usuario = (float) $longitud_input;
                if (!is_finite($latitud_usuario) || !is_finite($longitud_usuario)
                    || $latitud_usuario < -90 || $latitud_usuario > 90
                    || $longitud_usuario < -180 || $longitud_usuario > 180) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Las coordenadas recibidas no son válidas.'
                    ]);
                    return;
                }

                $proyectoMasCercano = null;
                $distanciaMasCorta = null;
                $hayGeocercaConfigurada = false;

                foreach ($proyectos as $proyecto) {
                    $latitudProyecto = $proyecto['latitud_centro'] ?? null;
                    $longitudProyecto = $proyecto['longitud_centro'] ?? null;
                    if (!is_numeric($latitudProyecto) || !is_numeric($longitudProyecto)) {
                        continue;
                    }

                    $latitudProyecto = (float) $latitudProyecto;
                    $longitudProyecto = (float) $longitudProyecto;
                    if (!is_finite($latitudProyecto) || !is_finite($longitudProyecto)
                        || $latitudProyecto < -90 || $latitudProyecto > 90
                        || $longitudProyecto < -180 || $longitudProyecto > 180
                        || ($latitudProyecto === 0.0 && $longitudProyecto === 0.0)) {
                        continue;
                    }

                    $hayGeocercaConfigurada = true;
                    $distancia = $this->distanciaMetros(
                        $latitud_usuario,
                        $longitud_usuario,
                        $latitudProyecto,
                        $longitudProyecto
                    );
                    if ($distanciaMasCorta === null || $distancia < $distanciaMasCorta) {
                        $proyectoMasCercano = $proyecto;
                        $distanciaMasCorta = $distancia;
                    }
                }

                if (!$hayGeocercaConfigurada) {
                    echo json_encode([
                        'success' => false,
                        'code' => 'PROJECT_GEOFENCE_UNAVAILABLE',
                        'emergency_available' => true,
                        'message' => 'Tus proyectos aún no tienen coordenadas válidas. Puedes marcar sin geolocalización y avisaremos a los responsables.'
                    ]);
                    return;
                } elseif ($distanciaMasCorta !== null
                    && $distanciaMasCorta <= max(1, (int) ($proyectoMasCercano['radio_permitido_metros'] ?? 100))) {
                    $proyectoSeleccionado = $proyectoMasCercano;
                    $id_proyecto = (int) $proyectoMasCercano['id_proyecto'];
                } elseif ($confirmarMarcacionExcepcional
                    && empty($datosVista['asistencia'])
                    && $proyectoMasCercano) {
                    $proyectoSeleccionado = $proyectoMasCercano;
                    $id_proyecto = (int) $proyectoMasCercano['id_proyecto'];
                    $marcacionFueraDeRango = true;
                } else {
                    echo json_encode([
                        'success' => false,
                        'code' => 'OUTSIDE_GEOFENCE',
                        'message' => 'No estás dentro del área permitida de tus proyectos asignados. Puedes confirmar la marcación excepcional y se notificará a los responsables.'
                    ]);
                    return;
                }
            }

            if (!$id_proyecto || !$proyectoSeleccionado) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No se pudo determinar el proyecto para registrar la asistencia.'
                ]);
                return;
            }

            $observacionSalidaAnticipada = null;
            if ($asistencia && empty($datosVista['solo_sede_central'])) {
                $horarioUsuario = $this->model->obtenerHorarioUsuario($id_usuario);
                $horaSalidaEsperada = $horarioUsuario['hora_salida_esperada'] ?? null;
                if ($horaSalidaEsperada && $hora < $horaSalidaEsperada) {
                    if (!$confirmarSalidaTemprana) {
                        echo json_encode([
                            'success' => false,
                            'code' => 'EARLY_EXIT_CONFIRMATION_REQUIRED',
                            'hora_salida_esperada' => substr($horaSalidaEsperada, 0, 5),
                            'message' => 'Aún no has cumplido tu horario. Tu salida está programada para las '
                                . substr($horaSalidaEsperada, 0, 5)
                                . '. Confirma si deseas marcar la salida de todas maneras.'
                        ], JSON_UNESCAPED_UNICODE);
                        return;
                    }

                    $observacionSalidaAnticipada = 'SALIDA ANTICIPADA CONFIRMADA. Horario de salida: '
                        . substr($horaSalidaEsperada, 0, 5);
                }
            }

            $destinatariosEmergencia = [];
            $observacionEmergencia = null;
            $requiereNotificacion = $esEmergencia || $marcacionFueraDeRango;
            if ($requiereNotificacion) {
                $nombreUsuario = trim(
                    (string) ($_SESSION['user']['nombres'] ?? '') . ' '
                    . (string) ($_SESSION['user']['apellidos'] ?? '')
                );
                $evento = $asistencia ? 'salida' : 'entrada';
                if ($esEmergencia) {
                    $observacionEmergencia = sprintf(
                        'MARCACIÓN SIN GEOLOCALIZACIÓN (%s). Proyecto declarado: %s. Motivo: %s',
                        $evento,
                        $proyectoSeleccionado['nombre_proyecto'],
                        $motivoEmergencia
                    );
                } else {
                    $observacionEmergencia = sprintf(
                        'MARCACIÓN FUERA DE GEOCERCA CONFIRMADA (%s). Proyecto: %s.',
                        $evento,
                        $proyectoSeleccionado['nombre_proyecto']
                    );
                }
                $destinatariosEmergencia = (new \App\Models\NotificacionModel())
                    ->destinatariosMarcacionEmergencia($id_proyecto, $id_usuario);
                if (empty($destinatariosEmergencia)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'No hay un Gerente General o responsable activo para recibir el aviso de marcación sin geolocalización. Contacta a administración.'
                    ]);
                    return;
                }
            }

            $conexion = $this->model->getConnection();
            $escrituraExitosa = false;
            $id_asistencia = $asistencia['id_asistencia'] ?? null;
            if ($requiereNotificacion) {
                $conexion->beginTransaction();
            }

            try {
                if (!$asistencia) {
                    $escrituraExitosa = $this->model->registrarEntrada([
                    ':id_usuario' => $id_usuario,
                    ':id_proyecto' => $id_proyecto,
                    ':id_tipo_horario' => $id_tipo_horario,
                    ':fecha' => $fecha,
                    ':hora_entrada' => $hora,
                    ':estado' => $estado,
                    ':latitud' => $latitud_usuario,
                    ':longitud' => $longitud_usuario,
                    ':observaciones' => $observacionEmergencia,
                    ]);
                    if ($escrituraExitosa) {
                        $id_asistencia = $conexion->lastInsertId();
                    }
                } else {
                    $escrituraExitosa = $this->model->registrarSalida(
                        $id_asistencia,
                        $hora,
                        $latitud_usuario,
                        $longitud_usuario,
                        trim(implode("\n", array_filter([
                            $observacionEmergencia,
                            $observacionSalidaAnticipada,
                        ]))) ?: null
                    );
                }

                if (!$escrituraExitosa) {
                    throw new \RuntimeException('No se pudo guardar la asistencia.');
                }

                $cantidadNotificaciones = 0;
                if ($requiereNotificacion) {
                    $notificacionModel = new \App\Models\NotificacionModel($conexion);
                    $cantidadNotificaciones = $notificacionModel->crearParaDestinatarios(
                        $destinatariosEmergencia,
                        [
                            'id_origen' => $id_usuario,
                            'id_proyecto' => $id_proyecto,
                            'tipo' => 'sistema',
                            'categoria' => 'Asistencia',
                            'asunto' => $esEmergencia
                                ? 'Marcación sin geolocalización'
                                : 'Marcación fuera de geocerca',
                            'mensaje' => $esEmergencia
                                ? sprintf(
                                    '%s registró una %s sin geolocalización el %s a las %s en %s. Motivo: %s',
                                    $nombreUsuario,
                                    $evento,
                                    date('d/m/Y'),
                                    $hora,
                                    $proyectoSeleccionado['nombre_proyecto'],
                                    $motivoEmergencia
                                )
                                : sprintf(
                                    '%s registró una %s fuera del rango geográfico permitido el %s a las %s en %s.',
                                    $nombreUsuario,
                                    $evento,
                                    date('d/m/Y'),
                                    $hora,
                                    $proyectoSeleccionado['nombre_proyecto']
                                ),
                            'enlace' => 'index.php?uri=asistencia/HistorialAsistenciaMiEquipo',
                        ]
                    );

                    if ($cantidadNotificaciones === 0) {
                        throw new \RuntimeException('No se pudo enviar el aviso de marcación sin geolocalización.');
                    }

                    $conexion->commit();
                }
            } catch (\Throwable $e) {
                if ($requiereNotificacion && $conexion->inTransaction()) {
                    $conexion->rollBack();
                }
                throw $e;
            }

            $tipoRegistro = $asistencia ? 'Salida registrada' : "Entrada registrada ($estado)";
            $mensaje = $requiereNotificacion
                ? ($esEmergencia
                    ? "Marcación sin geolocalización registrada. Se notificó a $cantidadNotificaciones responsable(s)."
                    : "Marcación excepcional registrada. Se notificó a $cantidadNotificaciones responsable(s).")
                : "$tipoRegistro en {$proyectoSeleccionado['nombre_proyecto']}.";

            if (!$asistencia && (int) date('N', strtotime($fecha)) <= 5) {
                try {
                    (new InformeModel())->crearInforme($id_usuario, $id_asistencia, $id_proyecto, $fecha);
                } catch (\Throwable $e) {
                    error_log('No se pudo crear el informe automático de asistencia: ' . $e->getMessage());
                    $mensaje .= ' La asistencia sí quedó registrada, pero no se pudo crear el informe automático.';
                }
            }

            echo json_encode(['success' => true, 'message' => $mensaje], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            error_log('Error al registrar asistencia: ' . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => 'No se pudo registrar la asistencia. Intenta nuevamente o contacta a administración.'
            ], JSON_UNESCAPED_UNICODE);
        }

        exit;
    }

    private function distanciaMetros(float $latitud1, float $longitud1, float $latitud2, float $longitud2): float
    {
        $radioTierra = 6371000;
        $diferenciaLatitud = deg2rad($latitud2 - $latitud1);
        $diferenciaLongitud = deg2rad($longitud2 - $longitud1);
        $a = sin($diferenciaLatitud / 2) ** 2
            + cos(deg2rad($latitud1)) * cos(deg2rad($latitud2))
            * sin($diferenciaLongitud / 2) ** 2;
        $a = min(1.0, max(0.0, $a));

        return $radioTierra * 2 * atan2(sqrt($a), sqrt(1 - $a));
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
            if (!empty($getParams['id_proyecto'])) {
                $idProyecto = (int) $getParams['id_proyecto'];
                if ($idProyecto > 0) {
                    $filtros['id_proyecto'] = $idProyecto;
                }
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

            $rol = strtolower(trim((string) ($_SESSION['user']['nombre_rol'] ?? '')));
            if (!in_array($rol, ['admin', 'gerente_general', 'jefe_proyectos', 'administrador_oficina'], true)) {
                throw new \Exception('No tienes permiso para registrar asistencia de otras personas.');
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
            if (!$this->model->estaAsignadoAProyecto((int) $id_usuario_marcacion, (int) $id_proyecto)) {
                throw new \Exception('El colaborador no está asignado a tu proyecto activo.');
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
