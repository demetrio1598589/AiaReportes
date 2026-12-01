<?php
namespace App\Models;

use Config\Database;
use PDO;

class AsistenciaModel
{
    public const SEDE_CENTRAL_PROYECTO_ID = 1;

    private $conn;

    public function __construct(?PDO $db = null)
    {
        date_default_timezone_set('America/Lima');
        $this->conn = $db ?? (new Database())->getConnection();

        // 🔥 VALIDACIÓN CRÍTICA
        if (!$this->conn) {
            throw new \Exception("Error: conexión a base de datos es NULL");
        }
    }

    public function obtenerHorarioUsuario($id_usuario)
    {
        $query = "
            SELECT th.*
            FROM usuarios_horarios uh
            INNER JOIN tipos_horario th ON th.id_tipo_horario = uh.id_tipo_horario
            WHERE uh.id_usuario = :id_usuario
            AND uh.activo = 1
            AND CURDATE() BETWEEN uh.fecha_inicio AND IFNULL(uh.fecha_fin, CURDATE())
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_usuario' => $id_usuario]);

        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    public function buscarAsistenciaHoy($id_usuario, $fecha)
    {
        $query = "
            SELECT a.*, th.nombre as nombre_turno 
            FROM asistencias a
            INNER JOIN tipos_horario th ON a.id_tipo_horario = th.id_tipo_horario
            WHERE a.id_usuario = :id_usuario AND a.fecha = :fecha 
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':id_usuario' => $id_usuario,
            ':fecha' => $fecha
        ]);

        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    public function obtenerProyectoActual($id_usuario)
    {
        $query = "
            SELECT ap.id_proyecto
            FROM asignaciones_proyecto ap
            INNER JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
            WHERE ap.id_usuario = :id_usuario
              AND p.estado_proyecto = 'Activo'
              AND CURDATE() >= p.fecha_inicio
              AND (p.fecha_fin_indeterminada = 1 OR CURDATE() <= p.fecha_fin_estimada)
            ORDER BY fecha_asignacion DESC
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_usuario' => $id_usuario]);

        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? $res['id_proyecto'] : null;
    }

    public function obtenerProyectosAsignados(int $id_usuario): array
    {
        $query = "
            SELECT DISTINCT p.id_proyecto, p.nombre_proyecto, p.latitud_centro,
                            p.longitud_centro, p.radio_permitido_metros, p.tipo_lugar
            FROM asignaciones_proyecto ap
            INNER JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
            WHERE ap.id_usuario = :id_usuario
              AND p.estado_proyecto = 'Activo'
              AND CURDATE() >= p.fecha_inicio
              AND (p.fecha_fin_indeterminada = 1 OR CURDATE() <= p.fecha_fin_estimada)
            ORDER BY p.nombre_proyecto ASC
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_usuario' => $id_usuario]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function estaAsignadoAProyecto(int $id_usuario, int $id_proyecto): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT 1
             FROM asignaciones_proyecto ap
             INNER JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
             WHERE ap.id_usuario = :id_usuario
               AND ap.id_proyecto = :id_proyecto
               AND p.estado_proyecto = 'Activo'
               AND CURDATE() >= p.fecha_inicio
               AND (p.fecha_fin_indeterminada = 1 OR CURDATE() <= p.fecha_fin_estimada)
             LIMIT 1"
        );
        $stmt->execute([
            ':id_usuario' => $id_usuario,
            ':id_proyecto' => $id_proyecto,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function esResponsableDeProyecto($id_usuario)
    {
        $query = "
            SELECT es_responsable 
            FROM asignaciones_proyecto 
            WHERE id_usuario = :id_usuario
            ORDER BY fecha_asignacion DESC
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_usuario' => $id_usuario]);

        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res && $res['es_responsable'] == 1;
    }

    public function perteneceSedeCentral($id_usuario)
    {
        $proyectos = $this->obtenerProyectosAsignados((int) $id_usuario);

        return count($proyectos) === 1
            && (int) $proyectos[0]['id_proyecto'] === self::SEDE_CENTRAL_PROYECTO_ID;
    }

    public function esUsuarioActivo($id_usuario)
    {
        $query = "SELECT estado FROM usuarios WHERE id_usuario = :id_usuario LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_usuario' => $id_usuario]);
        return $stmt->fetchColumn() === 'Activo';
    }

    public function registrarEntrada($data)
    {
        $data[':observaciones'] = $data[':observaciones'] ?? null;
        $query = "
            INSERT INTO asistencias 
            (id_usuario, id_proyecto, id_tipo_horario, fecha, hora_entrada, estado_asistencia,
             latitud_entrada, longitud_entrada, observaciones)
            VALUES (:id_usuario, :id_proyecto, :id_tipo_horario, :fecha, :hora_entrada, :estado,
                    :latitud, :longitud, :observaciones)
        ";

        $stmt = $this->conn->prepare($query);
        return $stmt->execute($data);
    }

    public function registrarSalida(
        $id_asistencia,
        $hora_salida,
        $latitud = null,
        $longitud = null,
        ?string $observaciones = null
    )
    {
        $params = [
            ':hora_salida' => $hora_salida,
            ':latitud' => $latitud,
            ':longitud' => $longitud,
            ':id' => $id_asistencia
        ];

        $observaciones = trim((string) $observaciones);
        if ($observaciones !== '') {
            $query = "
                UPDATE asistencias
                SET hora_salida = :hora_salida,
                    latitud_salida = :latitud,
                    longitud_salida = :longitud,
                    observaciones = CONCAT_WS(CHAR(10), NULLIF(observaciones, ''), :observaciones)
                WHERE id_asistencia = :id
            ";
            $params[':observaciones'] = $observaciones;
        } else {
            $query = "
                UPDATE asistencias
                SET hora_salida = :hora_salida,
                    latitud_salida = :latitud,
                    longitud_salida = :longitud
                WHERE id_asistencia = :id
            ";
        }

        $stmt = $this->conn->prepare($query);
        return $stmt->execute($params);
    }

    public function obtenerDatosProyecto($id_proyecto)
    {
        $query = "
            SELECT latitud_centro, longitud_centro, radio_permitido_metros 
            FROM proyectos 
            WHERE id_proyecto = :id
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id_proyecto]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function obtenerHistorialAsistencias($filtros)
    {
        $params = [];
        $where = "1=1";

        if (!empty($filtros['id_usuario'])) {
            $where .= " AND a.id_usuario = :id_usuario_propio";
            $params[':id_usuario_propio'] = $filtros['id_usuario'];
        }

        if (!empty($filtros['dni'])) {
            $where .= " AND u.dni = :dni_exacto";
            $params[':dni_exacto'] = $filtros['dni'];
        }

        if (!empty($filtros['search'])) {
            $where .= " AND (u.dni LIKE :search OR u.apellidos LIKE :search OR u.nombres LIKE :search)";
            $params[':search'] = '%' . $filtros['search'] . '%';
        }

        // --- Nuevo Filtro de Proyecto (Para Ingeniero/Supervisor) ---
        if (!empty($filtros['id_proyecto'])) {
            $where .= " AND a.id_proyecto = :id_proyecto";
            $params[':id_proyecto'] = $filtros['id_proyecto'];
        }

        if (!empty($filtros['excluir_usuario'])) {
            $where .= " AND u.id_usuario != :excluir_usuario";
            $params[':excluir_usuario'] = $filtros['excluir_usuario'];
        }

        if (!empty($filtros['desde']) && !empty($filtros['hasta'])) {
            $where .= " AND a.fecha BETWEEN :desde AND :hasta";
            $params[':desde'] = $filtros['desde'];
            $params[':hasta'] = $filtros['hasta'];
        }

        $query = "
            SELECT 
                a.id_asistencia, a.fecha, a.hora_entrada, a.hora_salida, a.estado_asistencia,
                u.nombres, u.apellidos, u.dni,
                r.nombre_rol,
                th.nombre as nombre_turno,
                p.nombre_proyecto
            FROM asistencias a
            INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
            INNER JOIN roles r ON u.id_rol = r.id_rol
            LEFT JOIN tipos_horario th ON a.id_tipo_horario = th.id_tipo_horario
            LEFT JOIN proyectos p ON a.id_proyecto = p.id_proyecto
            WHERE $where
            ORDER BY a.fecha DESC, a.hora_entrada DESC
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ============================================
    // MÓDULO JUSTIFICACIONES
    // ============================================

    // Obtiene Faltas y Tardanzas que NO han sido justificadas del empleado
    public function obtenerFaltasTardanzasUsuario($id_usuario)
    {
        $query = "
            SELECT a.id_asistencia, a.fecha, a.estado_asistencia 
            FROM asistencias a
            LEFT JOIN justificaciones_asistencia j ON a.id_asistencia = j.id_asistencia
            WHERE a.id_usuario = :id_usuario 
            AND a.estado_asistencia IN ('Falta', 'Tardanza')
            AND j.id_justificacion IS NULL
            ORDER BY a.fecha DESC
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_usuario' => $id_usuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtiene las solicitudes de justificación del propio empleado
    public function obtenerMisJustificaciones($id_usuario)
    {
        $query = "
            SELECT j.*, a.fecha as fecha_falta, a.estado_asistencia as estado_falta 
            FROM justificaciones_asistencia j
            INNER JOIN asistencias a ON j.id_asistencia = a.id_asistencia
            WHERE j.id_usuario = :id_usuario
            ORDER BY j.fecha_solicitud DESC
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_usuario' => $id_usuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Insertar nueva justificación por el empleado
    public function subirJustificacion($data)
    {
        $query = "
            INSERT INTO justificaciones_asistencia 
            (id_asistencia, id_usuario, motivo, evidencia_ruta) 
            VALUES (:id_asistencia, :id_usuario, :motivo, :evidencia_ruta)
        ";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute($data);
    }

    // Listar justificaciones para evaluar Admin/Ingeniero
    public function obtenerListaJustificaciones($filtros)
    {
        $params = [];
        $where = "1=1";

        if (!empty($filtros['id_proyecto'])) {
            $where .= " AND a.id_proyecto = :id_proyecto";
            $params[':id_proyecto'] = $filtros['id_proyecto'];
        }

        if (!empty($filtros['estado']) && strtolower($filtros['estado']) !== 'todos' && strtolower($filtros['estado']) !== 'all') {
            $where .= " AND j.estado_aprobacion = :estado";
            $params[':estado'] = $filtros['estado'];
        }

        if (!empty($filtros['search'])) {
            $where .= " AND (u.dni LIKE :search OR u.apellidos LIKE :search OR u.nombres LIKE :search)";
            $params[':search'] = "%" . $filtros['search'] . "%";
        }

        if (!empty($filtros['excluir_usuario'])) {
            $where .= " AND j.id_usuario != :excluir_usuario";
            $params[':excluir_usuario'] = $filtros['excluir_usuario'];
        }

        $query = "
            SELECT 
                j.*, 
                a.fecha as fecha_falta, a.estado_asistencia as estado_falta, a.hora_entrada,
                u.nombres, u.apellidos, u.dni,
                th.nombre as nombre_turno,
                p.nombre_proyecto
            FROM justificaciones_asistencia j
            INNER JOIN asistencias a ON j.id_asistencia = a.id_asistencia
            INNER JOIN usuarios u ON j.id_usuario = u.id_usuario
            LEFT JOIN tipos_horario th ON a.id_tipo_horario = th.id_tipo_horario
            LEFT JOIN proyectos p ON a.id_proyecto = p.id_proyecto
            WHERE $where
            ORDER BY j.fecha_solicitud DESC
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Evaluar y actualizar estados (Jefe/Admin)
    public function evaluarJustificacion($id_justificacion, $estado, $id_revisor)
    {
        $query = "
            UPDATE justificaciones_asistencia 
            SET estado_aprobacion = :estado, revisado_por = :revisor
            WHERE id_justificacion = :id
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':estado' => $estado,
            ':revisor' => $id_revisor,
            ':id' => $id_justificacion
        ]);

        if ($estado === 'Aprobado') {
            // Transformar la asistencia original a "Justificada"
            $stmt2 = $this->conn->prepare("SELECT id_asistencia FROM justificaciones_asistencia WHERE id_justificacion = ?");
            $stmt2->execute([$id_justificacion]);
            $res = $stmt2->fetch(PDO::FETCH_ASSOC);
            if ($res) {
                $stmt3 = $this->conn->prepare("UPDATE asistencias SET estado_asistencia = 'Justificada' WHERE id_asistencia = ?");
                $stmt3->execute([$res['id_asistencia']]);
            }
        }
        return true;
    }
    public function tieneRegistroHoy($id_usuario)
    {
        $query = "
            SELECT id_asistencia, hora_entrada, hora_salida, fecha
            FROM asistencias 
            WHERE id_usuario = :id_usuario 
            AND fecha = CURDATE()
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_usuario' => $id_usuario]);

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultado ?: null;
    }

    // ============================================
    // MÓDULO ASIGNACIÓN HORARIOS Y PROYECTOS
    // ============================================

    public function obtenerUsuariosSinAsignacion()
    {
        $query = "
            SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, r.nombre_rol,
                   (CASE WHEN uh.id_tipo_horario IS NOT NULL THEN 1 ELSE 0 END) as tiene_horario,
                   (CASE WHEN ap.id_proyecto IS NOT NULL THEN 1 ELSE 0 END) as tiene_proyecto,
                   uh.id_tipo_horario AS id_horario_actual,
                   ap.id_proyecto AS id_proyecto_actual
            FROM usuarios u
            INNER JOIN roles r ON u.id_rol = r.id_rol
            LEFT JOIN usuarios_horarios uh ON uh.id_usuario = u.id_usuario 
                AND uh.activo = 1 
                AND CURDATE() BETWEEN uh.fecha_inicio AND IFNULL(uh.fecha_fin, CURDATE())
            LEFT JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
            WHERE r.nombre_rol IN ('Empleado', 'Practicante') 
            HAVING tiene_horario = 0 OR tiene_proyecto = 0
            ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos ASC
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Versión 2: Obtiene usuarios sin asignación sin restricción de rol
     */
    public function obtenerUsuariosSinAsignacionV2()
    {
        $query = "
            SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, r.nombre_rol,
                   (CASE WHEN uh.id_tipo_horario IS NOT NULL THEN 1 ELSE 0 END) as tiene_horario,
                   (CASE WHEN ap.id_proyecto IS NOT NULL THEN 1 ELSE 0 END) as tiene_proyecto,
                   uh.id_tipo_horario AS id_horario_actual,
                   ap.id_proyecto AS id_proyecto_actual
            FROM usuarios u
            INNER JOIN roles r ON u.id_rol = r.id_rol
            LEFT JOIN usuarios_horarios uh ON uh.id_usuario = u.id_usuario 
                AND uh.activo = 1 
                AND CURDATE() BETWEEN uh.fecha_inicio AND IFNULL(uh.fecha_fin, CURDATE())
            LEFT JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
            WHERE 1=1
            HAVING tiene_horario = 0 OR tiene_proyecto = 0
            ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos ASC
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerTiposHorario()
    {
        $query = "SELECT id_tipo_horario, nombre, hora_entrada_esperada, hora_salida_esperada FROM tipos_horario ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene TODOS los usuarios activos (Empleado/Practicante) con sus asignaciones actuales
     * para la pestaña de "Cambio de Horarios/Proyectos"
     */
    public function obtenerTodosUsuariosConAsignacion()
    {
        $query = "
            SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, r.nombre_rol,
                   uh.id_tipo_horario AS id_horario_actual,
                   th.nombre AS nombre_horario_actual,
                   ap.id_proyecto AS id_proyecto_actual,
                   p.nombre_proyecto AS nombre_proyecto_actual
            FROM usuarios u
            INNER JOIN roles r ON u.id_rol = r.id_rol
            LEFT JOIN usuarios_horarios uh ON uh.id_usuario = u.id_usuario 
                AND uh.activo = 1 
                AND CURDATE() BETWEEN uh.fecha_inicio AND IFNULL(uh.fecha_fin, CURDATE())
            LEFT JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
            LEFT JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
            LEFT JOIN tipos_horario th ON th.id_tipo_horario = uh.id_tipo_horario
            WHERE r.nombre_rol IN ('Empleado', 'Practicante')
              AND uh.id_tipo_horario IS NOT NULL
              AND ap.id_proyecto IS NOT NULL
            ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos ASC
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Versión 2: Obtiene todos los usuarios con asignación sin restricción de rol
     */
    public function obtenerTodosUsuariosConAsignacionV2()
    {
        $query = "
            SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, r.nombre_rol,
                   uh.id_tipo_horario AS id_horario_actual,
                   th.nombre AS nombre_horario_actual,
                   ap.id_proyecto AS id_proyecto_actual,
                   p.nombre_proyecto AS nombre_proyecto_actual
            FROM usuarios u
            INNER JOIN roles r ON u.id_rol = r.id_rol
            LEFT JOIN usuarios_horarios uh ON uh.id_usuario = u.id_usuario 
                AND uh.activo = 1 
                AND CURDATE() BETWEEN uh.fecha_inicio AND IFNULL(uh.fecha_fin, CURDATE())
            LEFT JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
            LEFT JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
            LEFT JOIN tipos_horario th ON th.id_tipo_horario = uh.id_tipo_horario
            WHERE 1=1
              AND uh.id_tipo_horario IS NOT NULL
              AND ap.id_proyecto IS NOT NULL
            ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos ASC
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function asignarHorarioAUsuario($id_usuario, $id_tipo_horario)
    {
        $stmt1 = $this->conn->prepare("UPDATE usuarios_horarios SET activo = 0, fecha_fin = CURDATE() WHERE id_usuario = :id_usuario AND activo = 1");
        $stmt1->execute([':id_usuario' => $id_usuario]);

        $query = "INSERT INTO usuarios_horarios (id_usuario, id_tipo_horario, fecha_inicio, activo) VALUES (:id_usuario, :id_tipo_horario, CURDATE(), 1)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':id_usuario' => $id_usuario,
            ':id_tipo_horario' => $id_tipo_horario
        ]);
    }

    /**
     * ASIGNACIÓN CONSOLIDADA (HORARIO + PROYECTO)
     * Usa una transacción para asegurar atomicidad y evitar errores parciales.
     */
    public function asignarTodo($id_usuario, $id_horario, $id_proyecto): bool
    {
        try {
            $this->conn->beginTransaction();
            $this->asignarHorarioProyectoTx($id_usuario, $id_horario, $id_proyecto);
            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Error en asignarTodo: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Asignación consolidada sin transacción interna.
     * Debe invocarse dentro de una transacción orquestada por el llamador.
     * Acepta horario y/o proyecto nulos para aplicar solo la parte indicada.
     */
    public function asignarHorarioProyectoTx($id_usuario, $id_horario = null, $id_proyecto = null): bool
    {
        // 1. Desactivar horario actual y asignar el nuevo (solo si se indicó horario).
        if (!empty($id_horario)) {
            $stmt1 = $this->conn->prepare(
                "UPDATE usuarios_horarios SET activo = 0, fecha_fin = CURDATE() WHERE id_usuario = :id_usuario AND activo = 1"
            );
            $stmt1->execute([':id_usuario' => $id_usuario]);

            $stmt2 = $this->conn->prepare(
                "INSERT INTO usuarios_horarios (id_usuario, id_tipo_horario, fecha_inicio, activo) 
                 VALUES (:id_usuario, :id_horario, CURDATE(), 1)"
            );
            $stmt2->execute([
                ':id_usuario' => $id_usuario,
                ':id_horario' => $id_horario
            ]);
        }

        // 2. Agregar el proyecto indicado sin retirar otras asignaciones.
        if (!empty($id_proyecto)) {
            $stmtExiste = $this->conn->prepare(
                "SELECT 1 FROM asignaciones_proyecto
                 WHERE id_usuario = :id_usuario AND id_proyecto = :id_proyecto LIMIT 1"
            );
            $stmtExiste->execute([
                ':id_usuario' => $id_usuario,
                ':id_proyecto' => $id_proyecto,
            ]);
            if (!$stmtExiste->fetchColumn()) {
                $stmt4 = $this->conn->prepare(
                "INSERT INTO asignaciones_proyecto (id_proyecto, id_usuario, es_responsable) 
                 VALUES (:id_proyecto, :id_usuario, 0)"
                );
                $stmt4->execute([
                    ':id_proyecto' => $id_proyecto,
                    ':id_usuario' => $id_usuario
                ]);
            }
        }

        return true;
    }

    // ============================================
    // CATÁLOGOS RÁPIDOS (alta unificada de usuario)
    // ============================================

    public function buscarTipoHorarioPorNombre(string $nombre): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM tipos_horario WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(?)) LIMIT 1"
        );
        $stmt->execute([$nombre]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function crearTipoHorario(
        string $nombre,
        ?string $descripcion,
        ?string $horaEntrada,
        ?string $horaSalida,
        int $tolerancia = 15
    ): int {
        $stmt = $this->conn->prepare(
            "INSERT INTO tipos_horario (nombre, descripcion, hora_entrada_esperada, hora_salida_esperada, tolerancia_minutos)
             VALUES (:nombre, :descripcion, :entrada, :salida, :tolerancia)"
        );
        $stmt->execute([
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
            ':entrada' => $horaEntrada ?: null,
            ':salida' => $horaSalida ?: null,
            ':tolerancia' => $tolerancia,
        ]);
        return (int) $this->conn->lastInsertId();
    }

    // ============================================
    // MÓDULO REGISTRO GRUPAL / MASIVO (JEFE DE PROYECTO)
    // ============================================

    public function obtenerPersonalPorProyecto($id_proyecto, $fecha, $id_usuario_excluir = null)
    {
        $where = "asig.id_proyecto = :id_proyecto AND u.estado = 'Activo'";
        $params = [
            ':id_proyecto' => $id_proyecto,
            ':fecha' => $fecha
        ];

        if ($id_usuario_excluir) {
            $where .= " AND u.id_usuario != :id_excluir";
            $params[':id_excluir'] = $id_usuario_excluir;
        }

        $query = "
            SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, u.foto_perfil, r.nombre_rol,
                   a.id_asistencia, a.estado_asistencia, a.hora_entrada, a.hora_salida
            FROM asignaciones_proyecto asig
            INNER JOIN usuarios u ON asig.id_usuario = u.id_usuario
            INNER JOIN roles r ON u.id_rol = r.id_rol
            LEFT JOIN asistencias a ON a.id_usuario = u.id_usuario AND a.fecha = :fecha AND a.id_proyecto = :id_proyecto
            WHERE $where
              AND r.nombre_rol != 'Jefe_Proyectos'
            ORDER BY r.nombre_rol ASC, u.apellidos ASC
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function upsertAsistenciaManual($id_usuario, $id_proyecto, $fecha, $estado, $hora)
    {
        // Obtener horario usuario
        $horario = $this->obtenerHorarioUsuario($id_usuario);
        $id_tipo_horario = $horario ? $horario['id_tipo_horario'] : null;

        // Revisar si ya existe
        $query = "SELECT id_asistencia FROM asistencias WHERE id_usuario = :id_usuario AND fecha = :fecha LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':id_usuario' => $id_usuario,
            ':fecha' => $fecha
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            // Update
            $uQuery = "UPDATE asistencias SET estado_asistencia = :estado WHERE id_asistencia = :id";
            $uStmt = $this->conn->prepare($uQuery);
            return $uStmt->execute([':estado' => $estado, ':id' => $row['id_asistencia']]);
        } else {
            // Insert
            $iQuery = "
                INSERT INTO asistencias (id_usuario, id_proyecto, id_tipo_horario, fecha, hora_entrada, estado_asistencia) 
                VALUES (:id_usuario, :id_proyecto, :id_tipo_horario, :fecha, :hora, :estado)
            ";
            $iStmt = $this->conn->prepare($iQuery);
            return $iStmt->execute([
                ':id_usuario' => $id_usuario,
                ':id_proyecto' => $id_proyecto,
                ':id_tipo_horario' => $id_tipo_horario,
                ':fecha' => $fecha,
                ':hora' => $hora,
                ':estado' => $estado
            ]);
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }
}
