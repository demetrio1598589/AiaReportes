<?php

namespace App\Models;

require_once __DIR__ . '/../../config/Database.php';
use Config\Database;
use PDO;

class ProyectoModel {
    public const CENTRAL_OFFICE_PROJECT_ID = 1;

    private $db;

    public function __construct(?PDO $db = null) {
        $this->db = $db ?? (new Database())->getConnection();
    }

    // Obtener todos los proyectos
    public function getAll() {
        $sql = "SELECT * FROM proyectos ORDER BY id_proyecto DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getSedeCentralResumen(): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id_proyecto, p.ubicacion_nombre,
                    (SELECT COUNT(*)
                     FROM informes i
                     WHERE i.id_proyecto = p.id_proyecto
                       AND i.tipo_informe = 'Semanal') AS informes_semanales,
                    (SELECT COUNT(DISTINCT a.id_usuario)
                     FROM asistencias a
                     WHERE a.id_proyecto = p.id_proyecto
                       AND a.fecha = CURDATE()) AS asistencias_hoy
             FROM proyectos p
             WHERE p.id_proyecto = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => self::CENTRAL_OFFICE_PROJECT_ID]);
        $sedeCentral = $stmt->fetch(PDO::FETCH_ASSOC);

        return $sedeCentral ?: null;
    }

    public function getSedeCentralAsistenciasHoy(): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.id_usuario, a.hora_entrada, a.hora_salida
             FROM asistencias a
             JOIN (
                 SELECT id_usuario, MAX(id_asistencia) AS id_asistencia
                 FROM asistencias
                 WHERE id_proyecto = :id
                   AND fecha = CURDATE()
                 GROUP BY id_usuario
             ) ultima ON ultima.id_asistencia = a.id_asistencia"
        );
        $stmt->execute([':id' => self::CENTRAL_OFFICE_PROJECT_ID]);

        $asistencias = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $asistencia) {
            $asistencias[(int) $asistencia['id_usuario']] = $asistencia;
        }

        return $asistencias;
    }

    // Obtener proyectos con paginación y búsqueda
    public function getAllPaginado($search = '', $limit = 20, $offset = 0) {
        $sql = "SELECT p.*,
                       (SELECT COUNT(DISTINCT ap.id_usuario)
                        FROM asignaciones_proyecto ap
                        JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                        WHERE ap.id_proyecto = p.id_proyecto) AS personas_asignadas,
                       (SELECT COUNT(DISTINCT a.id_usuario)
                        FROM asistencias a
                        WHERE a.id_proyecto = p.id_proyecto AND a.fecha = CURDATE()) AS asistencias_hoy,
                       (SELECT COUNT(*)
                        FROM informes i
                        WHERE i.id_proyecto = p.id_proyecto
                          AND i.tipo_informe = 'Semanal') AS informes_total,
                       (SELECT COUNT(*)
                        FROM informes i
                        WHERE i.id_proyecto = p.id_proyecto
                          AND i.tipo_informe = 'Semanal'
                          AND i.estado_informe IN ('Enviado', 'En Revision', 'Observado', 'En Correccion')) AS informes_pendientes,
                       (SELECT CONCAT_WS(' ', u.nombres, u.apellidos)
                        FROM asignaciones_proyecto ap
                        JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                        JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
                        WHERE ap.id_proyecto = p.id_proyecto
                        ORDER BY ap.fecha_asignacion ASC
                        LIMIT 1) AS jefe_proyecto,
                       (SELECT COUNT(DISTINCT ap.id_usuario)
                        FROM asignaciones_proyecto ap
                        JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                        JOIN roles r ON r.id_rol = u.id_rol
                        WHERE ap.id_proyecto = p.id_proyecto
                          AND ap.es_responsable = 1
                          AND r.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo')) AS apoyos_asignados
                FROM proyectos p
                WHERE p.id_proyecto <> :sede_central
                  AND p.estado_proyecto <> 'Finalizado'";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " AND (p.nombre_proyecto LIKE :search OR p.ubicacion_nombre LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        $sql .= " ORDER BY p.id_proyecto DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        
        $stmt->bindValue(':sede_central', self::CENTRAL_OFFICE_PROJECT_ID, PDO::PARAM_INT);
        if (!empty($search)) {
            $stmt->bindValue(':search', $params[':search'], PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    // Contar total de proyectos para paginación
    public function contarProyectosPaginado($search = '') {
        $sql = "SELECT COUNT(*) FROM proyectos
                WHERE id_proyecto <> :sede_central
                  AND estado_proyecto <> 'Finalizado'";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " AND (nombre_proyecto LIKE :search OR ubicacion_nombre LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':sede_central', self::CENTRAL_OFFICE_PROJECT_ID, PDO::PARAM_INT);
        if (!empty($search)) {
            $stmt->bindValue(':search', $params[':search'], PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    public function getFinalizadosPaginado(string $search = '', int $limit = 20, int $offset = 0): array
    {
        $sql = "SELECT p.*,
                       (SELECT COUNT(DISTINCT ap.id_usuario)
                        FROM asignaciones_proyecto ap
                        JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                        WHERE ap.id_proyecto = p.id_proyecto) AS personas_asignadas,
                       (SELECT COUNT(DISTINCT a.id_usuario)
                        FROM asistencias a
                        WHERE a.id_proyecto = p.id_proyecto AND a.fecha = CURDATE()) AS asistencias_hoy,
                       (SELECT COUNT(*)
                        FROM informes i
                        WHERE i.id_proyecto = p.id_proyecto
                          AND i.tipo_informe = 'Semanal') AS informes_total,
                       (SELECT COUNT(*)
                        FROM informes i
                        WHERE i.id_proyecto = p.id_proyecto
                          AND i.tipo_informe = 'Semanal'
                          AND i.estado_informe IN ('Enviado', 'En Revision', 'Observado', 'En Correccion')) AS informes_pendientes,
                       (SELECT CONCAT_WS(' ', u.nombres, u.apellidos)
                        FROM asignaciones_proyecto ap
                        JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                        JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
                        WHERE ap.id_proyecto = p.id_proyecto
                        ORDER BY ap.fecha_asignacion ASC
                        LIMIT 1) AS jefe_proyecto
                FROM proyectos p
                WHERE p.id_proyecto <> :sede_central
                  AND p.estado_proyecto = 'Finalizado'";
        $params = [];
        if ($search !== '') {
            $sql .= " AND (p.nombre_proyecto LIKE :search OR p.ubicacion_nombre LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY p.id_proyecto DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':sede_central', self::CENTRAL_OFFICE_PROJECT_ID, PDO::PARAM_INT);
        if ($search !== '') {
            $stmt->bindValue(':search', $params[':search'], PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarProyectosFinalizados(string $search = ''): int
    {
        $sql = "SELECT COUNT(*)
                FROM proyectos
                WHERE id_proyecto <> :sede_central
                  AND estado_proyecto = 'Finalizado'";
        if ($search !== '') {
            $sql .= ' AND (nombre_proyecto LIKE :search OR ubicacion_nombre LIKE :search)';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':sede_central', self::CENTRAL_OFFICE_PROJECT_ID, PDO::PARAM_INT);
        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getDetalleAdministracion(int $idProyecto): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*,
                    (SELECT COUNT(DISTINCT ap.id_usuario)
                     FROM asignaciones_proyecto ap
                     JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                     JOIN roles r ON r.id_rol = u.id_rol
                     WHERE ap.id_proyecto = p.id_proyecto
                       AND (ap.id_proyecto <> :sede_central OR r.nombre_rol <> 'Admin')) AS personas_asignadas,
                    (SELECT COUNT(DISTINCT a.id_usuario)
                     FROM asistencias a
                     WHERE a.id_proyecto = p.id_proyecto AND a.fecha = CURDATE()) AS asistencias_hoy,
                    (SELECT COUNT(*)
                     FROM informes i
                     WHERE i.id_proyecto = p.id_proyecto
                       AND i.tipo_informe = 'Semanal') AS informes_total,
                    (SELECT COUNT(*)
                     FROM informes i
                     WHERE i.id_proyecto = p.id_proyecto
                       AND i.tipo_informe = 'Semanal'
                       AND i.estado_informe IN ('Enviado', 'En Revision', 'Observado', 'En Correccion')) AS informes_pendientes,
                    (SELECT COUNT(DISTINCT ap.id_usuario)
                     FROM asignaciones_proyecto ap
                     JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                     JOIN roles r ON r.id_rol = u.id_rol
                     WHERE ap.id_proyecto = p.id_proyecto
                       AND ap.es_responsable = 1
                       AND r.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo')) AS apoyos_asignados,
                    (SELECT CONCAT_WS(' ', u.nombres, u.apellidos)
                     FROM asignaciones_proyecto ap
                     JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                     JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
                     WHERE ap.id_proyecto = p.id_proyecto
                     ORDER BY ap.fecha_asignacion ASC
                     LIMIT 1) AS jefe_proyecto,
                    (SELECT u.id_usuario
                     FROM asignaciones_proyecto ap
                     JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                     JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
                     WHERE ap.id_proyecto = p.id_proyecto
                     ORDER BY ap.fecha_asignacion ASC
                     LIMIT 1) AS id_jefe_proyecto
             FROM proyectos p
             WHERE p.id_proyecto = :id
             LIMIT 1"
        );
        $stmt->execute([
            ':id' => $idProyecto,
            ':sede_central' => self::CENTRAL_OFFICE_PROJECT_ID,
        ]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);
        return $project ?: null;
    }

    public function jefeAsignadoAProyecto(int $idUsuario, int $idProyecto): bool
    {
        if ($idUsuario <= 0 || $idProyecto <= 0) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT 1
             FROM asignaciones_proyecto ap
             JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
             JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
             WHERE ap.id_usuario = :id_usuario
               AND ap.id_proyecto = :id_proyecto
             LIMIT 1"
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_proyecto' => $idProyecto,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function getResponsablesGlobales(): array
    {
        $stmt = $this->db->query(
            "SELECT u.id_usuario, u.nombres, u.apellidos, r.nombre_rol
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.estado = 'Activo'
               AND r.nombre_rol IN ('Admin', 'Gerente_General')
             ORDER BY FIELD(r.nombre_rol, 'Gerente_General', 'Admin'), u.apellidos, u.nombres"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getJefesDisponibles(int $idProyecto): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_usuario, u.nombres, u.apellidos,
                    COUNT(DISTINCT CASE
                        WHEN p.estado_proyecto <> 'Finalizado'
                         AND p.id_proyecto <> :sede_central
                        THEN p.id_proyecto END) AS proyectos_activos
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
             LEFT JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
             LEFT JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
             WHERE u.estado = 'Activo'
             GROUP BY u.id_usuario, u.nombres, u.apellidos
             HAVING proyectos_activos < 3
                 OR SUM(CASE WHEN ap.id_proyecto = :id_proyecto THEN 1 ELSE 0 END) > 0
             ORDER BY u.apellidos, u.nombres"
        );
        $stmt->execute([
            ':sede_central' => self::CENTRAL_OFFICE_PROJECT_ID,
            ':id_proyecto' => $idProyecto,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getApoyosDisponibles(int $idProyecto): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_usuario, u.nombres, u.apellidos, r.nombre_rol,
                    MAX(CASE WHEN actual.id_usuario IS NOT NULL AND actual.es_responsable = 1 THEN 1 ELSE 0 END) AS es_apoyo_actual
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
                        AND r.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo')
             LEFT JOIN asignaciones_proyecto actual
                    ON actual.id_usuario = u.id_usuario AND actual.id_proyecto = :id_proyecto_actual
             WHERE u.estado = 'Activo'
               AND (
                    (actual.id_usuario IS NOT NULL AND actual.es_responsable = 1)
                    OR (SELECT COUNT(DISTINCT ap.id_usuario)
                        FROM asignaciones_proyecto ap
                        JOIN usuarios ua ON ua.id_usuario = ap.id_usuario AND ua.estado = 'Activo'
                        JOIN roles ra ON ra.id_rol = ua.id_rol
                        WHERE ap.id_proyecto = :id_proyecto_conteo
                          AND ap.es_responsable = 1
                          AND ra.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo')) < 2
               )
             GROUP BY u.id_usuario, u.nombres, u.apellidos, r.nombre_rol
             ORDER BY u.apellidos, u.nombres"
        );
        $stmt->execute([
            ':id_proyecto_actual' => $idProyecto,
            ':id_proyecto_conteo' => $idProyecto,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener proyecto por ID
    public function getById($id) {
        $sql = "SELECT * FROM proyectos WHERE id_proyecto = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    // Crear proyecto
    public function create($data) {
        $sql = "INSERT INTO proyectos (nombre_proyecto, ubicacion_nombre, latitud_centro, longitud_centro, radio_permitido_metros, tipo_lugar, estado_proyecto, fecha_inicio, fecha_fin_estimada, fecha_fin_indeterminada) 
                VALUES (:nombre_proyecto, :ubicacion_nombre, :latitud_centro, :longitud_centro, :radio_permitido_metros, :tipo_lugar, :estado_proyecto, :fecha_inicio, :fecha_fin_estimada, :fecha_fin_indeterminada)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function crearConJefe(array $data, int $idJefe): int
    {
        $this->db->beginTransaction();
        try {
            if (!$this->create($data)) {
                throw new \RuntimeException('No se pudo crear el proyecto.');
            }
            $idProyecto = (int) $this->db->lastInsertId();
            $this->asignarJefeProyectoTx($idJefe, $idProyecto);
            $this->db->commit();
            return $idProyecto;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function tieneJefeActivo(int $idProyecto): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1
             FROM asignaciones_proyecto ap
             JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
             JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
             WHERE ap.id_proyecto = :id_proyecto
             LIMIT 1"
        );
        $stmt->execute([':id_proyecto' => $idProyecto]);
        return (bool) $stmt->fetchColumn();
    }

    private function validarJefaturaOperativa(int $idProyecto): void
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_usuario
             FROM asignaciones_proyecto ap
             JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
             JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
             WHERE ap.id_proyecto = :id_proyecto
             LIMIT 1"
        );
        $stmt->execute([':id_proyecto' => $idProyecto]);
        $idJefe = (int) $stmt->fetchColumn();
        if ($idJefe <= 0) {
            throw new \RuntimeException('Asigne primero un Jefe de Proyecto antes de activar o pausar el proyecto.');
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT p.id_proyecto)
             FROM asignaciones_proyecto ap
             JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
             WHERE ap.id_usuario = :id_jefe
               AND p.id_proyecto <> :sede_central
               AND p.id_proyecto <> :id_proyecto
               AND p.estado_proyecto <> 'Finalizado'"
        );
        $stmt->execute([
            ':id_jefe' => $idJefe,
            ':sede_central' => self::CENTRAL_OFFICE_PROJECT_ID,
            ':id_proyecto' => $idProyecto,
        ]);
        if ((int) $stmt->fetchColumn() >= 3) {
            throw new \RuntimeException('El proyecto no puede quedar activo: su jefe ya alcanzó el límite de tres proyectos activos o pausados.');
        }
    }

    /**
     * Busca un proyecto por nombre sin distinguir mayúsculas.
     */
    public function buscarPorNombre($nombre)
    {
        $sql = "SELECT * FROM proyectos WHERE LOWER(nombre_proyecto) = LOWER(:nombre) LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':nombre' => trim((string) $nombre)]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Crea un proyecto mínimo desde el alta integral y devuelve su ID.
     * Las coordenadas quedan en 0 porque el alta rápida no las solicita.
     */
    public function crearRapidoYDevolverId($nombre, $ubicacion = null, $tipoLugar = 'Obra')
    {
        $tiposValidos = ['Obra', 'Oficina', 'Remoto'];
        if (!in_array($tipoLugar, $tiposValidos, true)) {
            $tipoLugar = 'Obra';
        }

        $sql = "INSERT INTO proyectos
                    (nombre_proyecto, ubicacion_nombre, latitud_centro, longitud_centro,
                     radio_permitido_metros, tipo_lugar, estado_proyecto,
                     fecha_inicio, fecha_fin_indeterminada)
                VALUES (:nombre, :ubicacion, 0, 0, 100, :tipo_lugar, 'Activo',
                        CURDATE(), 1)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre' => trim((string) $nombre),
            ':ubicacion' => $ubicacion !== null && trim((string) $ubicacion) !== ''
                ? trim((string) $ubicacion)
                : null,
            ':tipo_lugar' => $tipoLugar,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function validarCierre(int $idProyecto): array
    {
        $proyecto = $this->getById($idProyecto);
        if (!$proyecto) {
            throw new \RuntimeException('El proyecto no existe.');
        }

        return $this->evaluarCierre($idProyecto, $proyecto);
    }

    public function cerrarProyecto(int $idProyecto): void
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM proyectos WHERE id_proyecto = :id FOR UPDATE'
            );
            $stmt->execute([':id' => $idProyecto]);
            $proyecto = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$proyecto) {
                throw new \RuntimeException('El proyecto no existe.');
            }

            $validacion = $this->evaluarCierre($idProyecto, $proyecto);
            if (!$validacion['puede_cerrar']) {
                throw new \RuntimeException(implode(' ', $validacion['pendientes']));
            }

            $stmt = $this->db->prepare(
                "UPDATE proyectos SET estado_proyecto = 'Finalizado'
                 WHERE id_proyecto = :id"
            );
            $stmt->execute([':id' => $idProyecto]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function evaluarCierre(int $idProyecto, array $proyecto): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM informes
             WHERE id_proyecto = :id
               AND tipo_informe = 'Semanal'
               AND COALESCE(estado_informe, '') NOT IN ('Aprobado', 'Archivado')"
        );
        $stmt->execute([':id' => $idProyecto]);
        $informesPendientes = (int) $stmt->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT id_usuario)
             FROM asignaciones_proyecto WHERE id_proyecto = :id'
        );
        $stmt->execute([':id' => $idProyecto]);
        $personasAsignadas = (int) $stmt->fetchColumn();

        $fechaFin = $proyecto['fecha_fin_estimada'] ?? null;
        $fechaIndeterminada = (int) ($proyecto['fecha_fin_indeterminada'] ?? 0) === 1;
        $fechaDefinida = !$fechaIndeterminada && \is_string($fechaFin) && $fechaFin !== '';
        $hoy = (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
        $fechaCumplida = $fechaDefinida && $fechaFin <= $hoy;

        $pendientes = [];
        if (($proyecto['estado_proyecto'] ?? '') === 'Finalizado') {
            $pendientes[] = 'El proyecto ya está cerrado.';
        }
        if ($idProyecto === self::CENTRAL_OFFICE_PROJECT_ID) {
            $pendientes[] = 'La sede central no se puede cerrar como proyecto operativo.';
        }
        if ($informesPendientes > 0) {
            $pendientes[] = 'Quedan ' . $informesPendientes
                . ' informe(s) semanal(es) sin aprobar o archivar.';
        }
        if ($personasAsignadas > 0) {
            $pendientes[] = 'Quedan ' . $personasAsignadas
                . ' empleado(s) asignado(s); libérelos o reasígnelos.';
        }
        if (!$fechaDefinida) {
            $pendientes[] = 'Defina una fecha de culminación para el proyecto.';
        } elseif (!$fechaCumplida) {
            $pendientes[] = 'La fecha de culminación todavía no ha llegado (' . $fechaFin . ').';
        }

        return [
            'informes_pendientes' => $informesPendientes,
            'personas_asignadas' => $personasAsignadas,
            'fecha_fin_estimada' => $fechaFin,
            'fecha_definida' => $fechaDefinida,
            'fecha_cumplida' => $fechaCumplida,
            'cerrado' => ($proyecto['estado_proyecto'] ?? '') === 'Finalizado',
            'puede_cerrar' => $pendientes === [],
            'pendientes' => $pendientes,
        ];
    }
    
    // Actualizar proyecto
    public function update($id, $data) {
        $idProyecto = (int) $id;
        if (($data[':estado_proyecto'] ?? '') === 'Finalizado') {
            throw new \RuntimeException('Use el proceso de cierre del proyecto para finalizarlo.');
        }
        if ($idProyecto !== self::CENTRAL_OFFICE_PROJECT_ID) {
            $this->validarJefaturaOperativa($idProyecto);
        }
        $sql = "UPDATE proyectos SET 
                nombre_proyecto = :nombre_proyecto,
                ubicacion_nombre = :ubicacion_nombre,
                latitud_centro = :latitud_centro,
                longitud_centro = :longitud_centro,
                radio_permitido_metros = :radio_permitido_metros,
                tipo_lugar = :tipo_lugar,
                estado_proyecto = :estado_proyecto,
                fecha_inicio = :fecha_inicio,
                fecha_fin_estimada = :fecha_fin_estimada,
                fecha_fin_indeterminada = :fecha_fin_indeterminada
                WHERE id_proyecto = :id AND estado_proyecto <> 'Finalizado'";
        $stmt = $this->db->prepare($sql);
        $data[':id'] = $id;
        $ok = $stmt->execute($data);
        if (!$ok) {
            return false;
        }
        if ($stmt->rowCount() === 0) {
            $actual = $this->getById($idProyecto);
            if (!$actual) {
                return false;
            }
            if (($actual['estado_proyecto'] ?? '') === 'Finalizado') {
                throw new \RuntimeException('No se puede editar un proyecto cerrado.');
            }
        }
        return true;
    }
    
    // Eliminar proyecto
    public function delete($id) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT id_usuario FROM asignaciones_proyecto WHERE id_proyecto = :id'
            );
            $stmt->execute([':id' => $id]);
            $historial = new HistorialAsignacionModel($this->db);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $idUsuario) {
                $historial->registrarCambio((int) $idUsuario, 'Proyecto', (int) $id, null);
            }

            $stmt = $this->db->prepare('DELETE FROM proyectos WHERE id_proyecto = :id');
            $ok = $stmt->execute([':id' => $id]);
            $this->db->commit();
            return $ok;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
    
    // Obtener proyectos activos
    public function getActivos() {
        $sql = "SELECT * FROM proyectos WHERE estado_proyecto = 'Activo' ORDER BY nombre_proyecto";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene los proyectos asignados a un usuario específico
     */
    public function getByUsuario($id_usuario) {
        $sql = "SELECT p.*, ap.es_responsable, ap.fecha_asignacion 
                FROM proyectos p
                INNER JOIN asignaciones_proyecto ap ON p.id_proyecto = ap.id_proyecto
                WHERE ap.id_usuario = :id_usuario";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Comprueba que una fecha de informe pertenezca al período configurado.
     *
     * @return array{valido:bool,mensaje:string}
     */
    public function validarFechaInforme(int $idProyecto, string $fecha): array
    {
        $proyecto = $this->getById($idProyecto);
        if (!$proyecto) {
            return ['valido' => false, 'mensaje' => 'El proyecto seleccionado no existe.'];
        }

        $fechaInicio = (string) ($proyecto['fecha_inicio'] ?? '');
        if ($fechaInicio === '') {
            return ['valido' => false, 'mensaje' => 'El proyecto no tiene fecha de inicio configurada.'];
        }
        if ($fecha < $fechaInicio) {
            return ['valido' => false, 'mensaje' => 'La fecha del informe es anterior al inicio del proyecto.'];
        }

        $finIndeterminado = (int) ($proyecto['fecha_fin_indeterminada'] ?? 0) === 1;
        $fechaFin = (string) ($proyecto['fecha_fin_estimada'] ?? '');
        if ($finIndeterminado && $proyecto['estado_proyecto'] === 'Finalizado') {
            return ['valido' => false, 'mensaje' => 'Configure la fecha de fin de un proyecto finalizado antes de generar informes.'];
        }
        if (!$finIndeterminado && $fechaFin === '') {
            return ['valido' => false, 'mensaje' => 'Configure la fecha de fin o marque que el proyecto no tiene fecha de fin.'];
        }
        if (!$finIndeterminado && $fecha > $fechaFin) {
            return ['valido' => false, 'mensaje' => 'La fecha del informe está fuera del rango del proyecto.'];
        }
        if ($proyecto['estado_proyecto'] === 'Pausado') {
            return ['valido' => false, 'mensaje' => 'No se pueden generar informes mientras el proyecto esté pausado.'];
        }

        return ['valido' => true, 'mensaje' => ''];
    }

    /**
     * Comprueba que una semana de informe se cruce con el período del proyecto.
     *
     * @return array{valido:bool,mensaje:string}
     */
    public function validarRangoSemanal(int $idProyecto, string $inicio, string $fin): array
    {
        $proyecto = $this->getById($idProyecto);
        if (!$proyecto) {
            return ['valido' => false, 'mensaje' => 'El proyecto seleccionado no existe.'];
        }

        $fechaInicio = (string) ($proyecto['fecha_inicio'] ?? '');
        if ($fechaInicio === '') {
            return ['valido' => false, 'mensaje' => 'El proyecto no tiene fecha de inicio configurada.'];
        }

        $finIndeterminado = (int) ($proyecto['fecha_fin_indeterminada'] ?? 0) === 1;
        $fechaFin = (string) ($proyecto['fecha_fin_estimada'] ?? '');
        if (!$finIndeterminado && $fechaFin === '') {
            return ['valido' => false, 'mensaje' => 'Configure la fecha de fin o marque que el proyecto no tiene fecha de fin.'];
        }
        if ($finIndeterminado && $proyecto['estado_proyecto'] === 'Finalizado') {
            return ['valido' => false, 'mensaje' => 'Configure la fecha de fin de un proyecto finalizado antes de generar informes.'];
        }
        if ($proyecto['estado_proyecto'] === 'Pausado') {
            return ['valido' => false, 'mensaje' => 'No se pueden generar informes mientras el proyecto esté pausado.'];
        }
        if ($fin < $fechaInicio || (!$finIndeterminado && $inicio > $fechaFin)) {
            return ['valido' => false, 'mensaje' => 'La semana está fuera del rango del proyecto.'];
        }

        return ['valido' => true, 'mensaje' => ''];
    }

    public function usuarioAsignado(int $idUsuario, int $idProyecto): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM asignaciones_proyecto
             WHERE id_usuario = :id_usuario AND id_proyecto = :id_proyecto
             LIMIT 1'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_proyecto' => $idProyecto,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public function retirarUsuarioProyecto(int $idUsuario, int $idProyecto): void
    {
        $this->db->beginTransaction();
        try {
            $this->retirarUsuarioProyectoTx($idUsuario, $idProyecto);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function reasignarUsuarioProyecto(int $idUsuario, int $idProyectoOrigen, int $idProyectoDestino): void
    {
        if ($idProyectoOrigen === $idProyectoDestino) {
            throw new \RuntimeException('Seleccione un proyecto distinto al actual.');
        }

        $this->db->beginTransaction();
        try {
            $this->bloquearUsuarioYObtenerRol($idUsuario);
            $idsProyectos = [$idProyectoOrigen, $idProyectoDestino];
            sort($idsProyectos, SORT_NUMERIC);
            $stmt = $this->db->prepare(
                'SELECT id_proyecto, estado_proyecto
                 FROM proyectos
                 WHERE id_proyecto IN (:primero, :segundo)
                 ORDER BY id_proyecto
                 FOR UPDATE'
            );
            $stmt->execute([
                ':primero' => $idsProyectos[0],
                ':segundo' => $idsProyectos[1],
            ]);
            $proyectos = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            if (\count($proyectos) !== 2) {
                throw new \RuntimeException('No se encontraron ambos proyectos para completar la reasignación.');
            }
            if ($proyectos[$idProyectoOrigen] === 'Finalizado') {
                throw new \RuntimeException('No se puede reasignar personal desde un proyecto cerrado.');
            }

            $eraResponsable = $this->retirarUsuarioProyectoTx($idUsuario, $idProyectoOrigen);
            if ($eraResponsable) {
                $this->asignarApoyoProyectoTx($idUsuario, $idProyectoDestino);
            } else {
                $this->asignarProyectoAUsuarioTx($idUsuario, $idProyectoDestino);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function retirarUsuarioProyectoTx(int $idUsuario, int $idProyecto): bool
    {
        $stmtProyecto = $this->db->prepare(
            'SELECT estado_proyecto FROM proyectos WHERE id_proyecto = :id FOR UPDATE'
        );
        $stmtProyecto->execute([':id' => $idProyecto]);
        $estadoProyecto = $stmtProyecto->fetchColumn();
        if ($estadoProyecto === false || $estadoProyecto === 'Finalizado') {
            throw new \RuntimeException('El proyecto no existe o ya está cerrado.');
        }

        $stmt = $this->db->prepare(
            "SELECT r.nombre_rol, ap.es_responsable
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
             WHERE u.id_usuario = :id_usuario AND ap.id_proyecto = :id_proyecto"
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_proyecto' => $idProyecto,
        ]);
        $asignacion = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$asignacion) {
            throw new \RuntimeException('El usuario ya no está asignado a este proyecto.');
        }

        if ($asignacion['nombre_rol'] === 'Jefe_Proyectos') {
            $stmt = $this->db->prepare(
                "SELECT 1
                 FROM asignaciones_proyecto ap
                 JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                 JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
                 WHERE ap.id_proyecto = :id_proyecto AND ap.id_usuario <> :id_usuario
                 LIMIT 1"
            );
            $stmt->execute([
                ':id_proyecto' => $idProyecto,
                ':id_usuario' => $idUsuario,
            ]);
            if (!$stmt->fetchColumn()) {
                throw new \RuntimeException(
                    'Asigne primero otro Jefe de Proyecto antes de liberar al jefe actual.'
                );
            }
        }

        $stmt = $this->db->prepare(
            'DELETE FROM asignaciones_proyecto
             WHERE id_usuario = :id_usuario AND id_proyecto = :id_proyecto'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_proyecto' => $idProyecto,
        ]);
        (new HistorialAsignacionModel($this->db))->registrarCambio(
            $idUsuario,
            'Proyecto',
            $idProyecto,
            null
        );
        return (bool) $asignacion['es_responsable'];
    }

    public function obtenerProyectosActivos()
    {
        $query = "SELECT id_proyecto, nombre_proyecto FROM proyectos WHERE estado_proyecto = 'Activo' ORDER BY nombre_proyecto ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function asignarProyectoAUsuario($id_usuario, $id_proyecto)
    {
        $iniciaTransaccion = !$this->db->inTransaction();
        if ($iniciaTransaccion) {
            $this->db->beginTransaction();
        }
        try {
            $this->asignarProyectoAUsuarioTx((int) $id_usuario, (int) $id_proyecto);
            if ($iniciaTransaccion) {
                $this->db->commit();
            }
            return true;
        } catch (\Throwable $e) {
            if ($iniciaTransaccion && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function asignarJefeProyecto(int $idUsuario, int $idProyecto): void
    {
        $iniciaTransaccion = !$this->db->inTransaction();
        if ($iniciaTransaccion) {
            $this->db->beginTransaction();
        }

        try {
            $this->asignarJefeProyectoTx($idUsuario, $idProyecto, true);
            if ($iniciaTransaccion) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciaTransaccion && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function asignarApoyoProyecto(int $idUsuario, int $idProyecto): void
    {
        $iniciaTransaccion = !$this->db->inTransaction();
        if ($iniciaTransaccion) {
            $this->db->beginTransaction();
        }

        try {
            $this->asignarApoyoProyectoTx($idUsuario, $idProyecto);
            if ($iniciaTransaccion) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciaTransaccion && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function asignarProyectoAUsuarioTx(int $idUsuario, int $idProyecto): void
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('La asignación del proyecto requiere una transacción activa.');
        }

        $rol = $this->bloquearUsuarioYObtenerRol($idUsuario);
        $this->bloquearProyectoAsignable($idProyecto);

        if ($idProyecto === self::CENTRAL_OFFICE_PROJECT_ID) {
            if ($rol === 'Jefe_Proyectos') {
                throw new \RuntimeException('La sede central no es un proyecto operativo y no requiere Jefe de Proyecto.');
            }
            $this->guardarAsignacion($idUsuario, $idProyecto, false);
            return;
        }

        if (in_array($rol, ['Admin', 'Gerente_General'], true)) {
            throw new \RuntimeException('Gerencia y Administración tienen acceso global; no se asignan a proyectos operativos.');
        }

        if ($rol === 'Jefe_Proyectos') {
            $this->asignarJefeProyectoTx($idUsuario, $idProyecto, false, $rol, true);
            return;
        }

        $this->exigirJefeAsignado($idProyecto);
        $this->guardarAsignacion($idUsuario, $idProyecto, false);
    }

    public function asignarJefeProyectoTx(
        int $idUsuario,
        int $idProyecto,
        bool $reemplazar = false,
        ?string $rolBloqueado = null,
        bool $proyectoBloqueado = false
    ): void {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('La asignación del jefe requiere una transacción activa.');
        }

        $rol = $rolBloqueado ?? $this->bloquearUsuarioYObtenerRol($idUsuario);
        if (!$proyectoBloqueado) {
            $this->bloquearProyectoAsignable($idProyecto);
        }
        if ($idProyecto === self::CENTRAL_OFFICE_PROJECT_ID) {
            throw new \RuntimeException('La sede central no es un proyecto operativo y no requiere Jefe de Proyecto.');
        }
        if ($rol !== 'Jefe_Proyectos') {
            throw new \RuntimeException('Solo un usuario con rol Jefe de Proyectos puede ocupar esta responsabilidad.');
        }

        $stmt = $this->db->prepare(
            "SELECT ap.id_usuario
             FROM asignaciones_proyecto ap
             JOIN usuarios u ON u.id_usuario = ap.id_usuario
             JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
             WHERE ap.id_proyecto = :id_proyecto
             FOR UPDATE"
        );
        $stmt->execute([':id_proyecto' => $idProyecto]);
        $jefesActuales = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $otroJefe = null;
        foreach ($jefesActuales as $idJefeActual) {
            if ($idJefeActual !== $idUsuario) {
                $otroJefe = $idJefeActual;
                break;
            }
        }
        if ($otroJefe !== null && !$reemplazar) {
            throw new \RuntimeException('El proyecto ya tiene un Jefe de Proyecto. Use la opción de reasignación para reemplazarlo.');
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT p.id_proyecto)
             FROM asignaciones_proyecto ap
             JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
             WHERE ap.id_usuario = :id_usuario
               AND p.id_proyecto <> :sede_central
               AND p.estado_proyecto <> 'Finalizado'
               AND ap.id_proyecto <> :id_proyecto"
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':sede_central' => self::CENTRAL_OFFICE_PROJECT_ID,
            ':id_proyecto' => $idProyecto,
        ]);
        if ((int) $stmt->fetchColumn() >= 3 && !in_array($idUsuario, $jefesActuales, true)) {
            throw new \RuntimeException('Un Jefe de Proyecto puede estar asignado como máximo a tres proyectos activos o pausados.');
        }

        if ($otroJefe !== null) {
            (new HistorialAsignacionModel($this->db))->registrarCambio(
                $otroJefe,
                'Proyecto',
                $idProyecto,
                null
            );
            $stmt = $this->db->prepare(
                'DELETE FROM asignaciones_proyecto
                 WHERE id_proyecto = :id_proyecto AND id_usuario = :id_usuario'
            );
            $stmt->execute([
                ':id_proyecto' => $idProyecto,
                ':id_usuario' => $otroJefe,
            ]);
        }

        $this->guardarAsignacion($idUsuario, $idProyecto, false);
    }

    public function asignarApoyoProyectoTx(int $idUsuario, int $idProyecto): void
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('La asignación del apoyo requiere una transacción activa.');
        }

        $rol = $this->bloquearUsuarioYObtenerRol($idUsuario);
        $this->bloquearProyectoAsignable($idProyecto);
        if ($idProyecto === self::CENTRAL_OFFICE_PROJECT_ID) {
            throw new \RuntimeException('La sede central no admite asignaciones de apoyo de proyecto.');
        }
        if (!in_array($rol, ['Residente_Obra', 'Supervisor_Campo'], true)) {
            throw new \RuntimeException('Solo Residentes de Obra y Supervisores de Campo pueden ocupar los dos cupos de apoyo.');
        }

        $this->exigirJefeAsignado($idProyecto);
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT ap.id_usuario)
             FROM asignaciones_proyecto ap
             JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
             JOIN roles r ON r.id_rol = u.id_rol
             WHERE ap.id_proyecto = :id_proyecto
               AND ap.es_responsable = 1
               AND r.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo')
               AND ap.id_usuario <> :id_usuario"
        );
        $stmt->execute([
            ':id_proyecto' => $idProyecto,
            ':id_usuario' => $idUsuario,
        ]);
        if ((int) $stmt->fetchColumn() >= 2 && !$this->esApoyoAsignado($idUsuario, $idProyecto)) {
            throw new \RuntimeException('El proyecto ya tiene sus dos responsables de apoyo asignados.');
        }

        $this->guardarAsignacion($idUsuario, $idProyecto, true);
    }

    private function bloquearUsuarioYObtenerRol(int $idUsuario): string
    {
        $stmt = $this->db->prepare(
            "SELECT r.nombre_rol, u.estado
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.id_usuario = :id_usuario
             FOR UPDATE"
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario || $usuario['estado'] !== 'Activo') {
            throw new \RuntimeException('Solo se puede asignar a usuarios activos.');
        }
        return (string) $usuario['nombre_rol'];
    }

    private function bloquearProyectoAsignable(int $idProyecto): void
    {
        $stmt = $this->db->prepare(
            'SELECT estado_proyecto FROM proyectos WHERE id_proyecto = :id_proyecto FOR UPDATE'
        );
        $stmt->execute([':id_proyecto' => $idProyecto]);
        $estado = $stmt->fetchColumn();
        if ($estado === false) {
            throw new \RuntimeException('El proyecto seleccionado no existe.');
        }
        if ($estado === 'Finalizado') {
            throw new \RuntimeException('No se puede asignar personal a un proyecto finalizado.');
        }
    }

    private function exigirJefeAsignado(int $idProyecto): void
    {
        $stmt = $this->db->prepare(
            "SELECT 1
             FROM asignaciones_proyecto ap
             JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
             JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
             WHERE ap.id_proyecto = :id_proyecto
             LIMIT 1"
        );
        $stmt->execute([':id_proyecto' => $idProyecto]);
        if (!$stmt->fetchColumn()) {
            throw new \RuntimeException('Asigne primero un Jefe de Proyecto antes de incorporar personal.');
        }
    }

    private function esApoyoAsignado(int $idUsuario, int $idProyecto): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM asignaciones_proyecto
             WHERE id_usuario = :id_usuario
               AND id_proyecto = :id_proyecto
               AND es_responsable = 1
             LIMIT 1"
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_proyecto' => $idProyecto,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    private function guardarAsignacion(int $idUsuario, int $idProyecto, bool $esResponsable): void
    {
        $existe = $this->usuarioAsignado($idUsuario, $idProyecto);
        $stmt = $this->db->prepare(
            'INSERT INTO asignaciones_proyecto (id_proyecto, id_usuario, es_responsable)
             VALUES (:id_proyecto, :id_usuario, :es_responsable)
             ON DUPLICATE KEY UPDATE es_responsable = VALUES(es_responsable)'
        );
        $stmt->execute([
            ':id_proyecto' => $idProyecto,
            ':id_usuario' => $idUsuario,
            ':es_responsable' => $esResponsable ? 1 : 0,
        ]);
        if (!$existe) {
            (new HistorialAsignacionModel($this->db))->registrarCambio(
                $idUsuario,
                'Proyecto',
                null,
                $idProyecto
            );
        }
    }

}
?>
