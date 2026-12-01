<?php

namespace App\Models;

require_once __DIR__ . '/../../config/Database.php';

use Config\Database;
use PDO;
use RuntimeException;

/**
 * Notificaciones internas del sistema.
 *
 * Cada fila pertenece a un único destinatario. Los avisos de informes se
 * generan para Gerencia y los responsables asignados al proyecto; Admin queda
 * fuera de esos avisos automáticos y solo recibe mensajes dirigidos a él.
 */
class NotificacionModel
{
    public const ROLES_REVISORES = [
        'Jefe_Proyectos',
        'Residente_Obra',
        'Supervisor_Campo',
        'Administrador_Oficina',
    ];
    public const ROLES_GERENTES = ['Gerente_General'];
    public const ROLES_ADMIN = ['Admin'];

    private const TIPOS_VALIDOS = [
        'informe_enviado',
        'informe_revision',
        'informe_observacion',
        'informe_aprobado',
        'informe_subsanado',
        'recordatorio',
        'mensaje',
        'sistema',
    ];

    private PDO $conn;

    public function __construct(?PDO $db = null)
    {
        date_default_timezone_set('America/Lima');
        $this->conn = $db ?: (new Database())->getConnection();
    }

    public function getConnection(): PDO
    {
        return $this->conn;
    }

    /**
     * Crea una notificación para un destinatario.
     *
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $idDestinatario = (int) ($datos['id_destinatario'] ?? 0);
        $mensaje = trim((string) ($datos['mensaje'] ?? ''));

        if ($idDestinatario <= 0) {
            throw new RuntimeException('La notificación necesita un destinatario válido.');
        }

        if ($mensaje === '') {
            throw new RuntimeException('La notificación necesita un mensaje.');
        }

        $tipo = (string) ($datos['tipo'] ?? 'sistema');
        if (!in_array($tipo, self::TIPOS_VALIDOS, true)) {
            $tipo = 'sistema';
        }

        $categoria = trim((string) ($datos['categoria'] ?? 'Sistema'));
        if ($categoria === '') {
            $categoria = 'Sistema';
        }

        $asunto = trim((string) ($datos['asunto'] ?? ''));
        $enlace = trim((string) ($datos['enlace'] ?? ''));

        $sql = "INSERT INTO notificacion_informe
                    (id_destinatario, id_origen, id_informe, id_proyecto,
                     tipo, categoria, asunto, mensaje, enlace, abrir_nueva_pestana, fecha_creacion)
                VALUES
                    (:id_destinatario, :id_origen, :id_informe, :id_proyecto,
                     :tipo, :categoria, :asunto, :mensaje, :enlace, :abrir_nueva_pestana, NOW())";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id_destinatario' => $idDestinatario,
            ':id_origen' => !empty($datos['id_origen']) ? (int) $datos['id_origen'] : null,
            ':id_informe' => !empty($datos['id_informe']) ? (int) $datos['id_informe'] : null,
            ':id_proyecto' => !empty($datos['id_proyecto']) ? (int) $datos['id_proyecto'] : null,
            ':tipo' => $tipo,
            ':categoria' => substr($categoria, 0, 20),
            ':asunto' => $asunto !== '' ? substr($asunto, 0, 160) : null,
            ':mensaje' => $mensaje,
            ':enlace' => $enlace !== '' ? substr($enlace, 0, 500) : null,
            ':abrir_nueva_pestana' => !empty($datos['abrir_nueva_pestana']) ? 1 : 0,
        ]);

        return (int) $this->conn->lastInsertId();
    }

    /**
     * Crea la misma notificación para varios destinatarios.
     *
     * @param array<int, int|string> $destinatarios
     * @param array<string, mixed> $datos
     */
    public function crearParaDestinatarios(array $destinatarios, array $datos): int
    {
        $ids = [];
        foreach ($destinatarios as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        if (empty($ids)) {
            return 0;
        }

        $creadas = 0;
        $iniciaTransaccion = !$this->conn->inTransaction();
        try {
            if ($iniciaTransaccion) {
                $this->conn->beginTransaction();
            }

            foreach ($ids as $id) {
                $datos['id_destinatario'] = $id;
                $this->crear($datos);
                $creadas++;
            }

            if ($iniciaTransaccion) {
                $this->conn->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciaTransaccion && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }

        return $creadas;
    }

    /**
     * Notificaciones recibidas por un usuario, de la más reciente a la más antigua.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPorUsuario(int $idUsuario, int $limit = 10, int $offset = 0, ?int $dias = null): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $sql = $this->sqlListado();
        $params = [':id_destinatario' => $idUsuario];

        if ($dias !== null && $dias > 0) {
            $sql .= " AND n.fecha_creacion >= DATE_SUB(NOW(), INTERVAL " . (int) $dias . " DAY)";
        }

        $sql .= " ORDER BY n.fecha_creacion DESC, n.id_notificacion DESC
                  LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarPorUsuario(int $idUsuario, ?int $dias = null): int
    {
        $sql = "SELECT COUNT(*) FROM notificacion_informe n WHERE n.id_destinatario = :id";
        if ($dias !== null && $dias > 0) {
            $sql .= " AND n.fecha_creacion >= DATE_SUB(NOW(), INTERVAL " . (int) $dias . " DAY)";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idUsuario]);

        return (int) $stmt->fetchColumn();
    }

    public function contarNoLeidas(int $idUsuario, ?int $dias = null): int
    {
        $sql = "SELECT COUNT(*) FROM notificacion_informe
                WHERE id_destinatario = :id AND leida = 0";
        if ($dias !== null && $dias > 0) {
            $sql .= " AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL " . (int) $dias . " DAY)";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idUsuario]);

        return (int) $stmt->fetchColumn();
    }

    public function marcarLeida(int $idNotificacion, int $idUsuario): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE notificacion_informe
             SET leida = 1, fecha_lectura = COALESCE(fecha_lectura, NOW())
             WHERE id_notificacion = :id AND id_destinatario = :destinatario"
        );
        $stmt->execute([
            ':id' => $idNotificacion,
            ':destinatario' => $idUsuario,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function marcarTodasLeidas(int $idUsuario, ?int $dias = null): int
    {
        $sql = "UPDATE notificacion_informe
                SET leida = 1, fecha_lectura = COALESCE(fecha_lectura, NOW())
                WHERE id_destinatario = :id AND leida = 0";
        if ($dias !== null && $dias > 0) {
            $sql .= " AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL " . (int) $dias . " DAY)";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idUsuario]);

        return $stmt->rowCount();
    }

    /**
     * Devuelve una notificación solo si pertenece al usuario indicado.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerParaUsuario(int $idNotificacion, int $idUsuario): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT n.*, CONCAT_WS(' ', o.nombres, o.apellidos) AS origen_nombre
             FROM notificacion_informe n
             LEFT JOIN usuarios o ON o.id_usuario = n.id_origen
             WHERE n.id_notificacion = :id AND n.id_destinatario = :destinatario
             LIMIT 1"
        );
        $stmt->execute([
            ':id' => $idNotificacion,
            ':destinatario' => $idUsuario,
        ]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    /**
     * Historial global para Admin y Gerente General.
     *
     * @param array<string, mixed> $filtros
     * @return array<int, array<string, mixed>>
     */
    public function listarHistorial(
        array $filtros,
        int $limit = 30,
        int $offset = 0,
        int $idUsuario = 0,
        string $rol = ''
    ): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        [$where, $params] = $this->construirFiltrosHistorial($filtros, $idUsuario, $rol);

        $sql = "SELECT n.*,
                       CONCAT_WS(' ', d.nombres, d.apellidos) AS destinatario_nombre,
                       rd.nombre_rol AS destinatario_rol,
                       CONCAT_WS(' ', o.nombres, o.apellidos) AS origen_nombre,
                       ro.nombre_rol AS origen_rol,
                       p.nombre_proyecto,
                       i.tipo_informe,
                       i.fecha_informe
                FROM notificacion_informe n
                JOIN usuarios d ON d.id_usuario = n.id_destinatario
                LEFT JOIN roles rd ON rd.id_rol = d.id_rol
                LEFT JOIN usuarios o ON o.id_usuario = n.id_origen
                LEFT JOIN roles ro ON ro.id_rol = o.id_rol
                LEFT JOIN proyectos p ON p.id_proyecto = n.id_proyecto
                LEFT JOIN informes i ON i.id_informe = n.id_informe
                {$where}
                ORDER BY n.fecha_creacion DESC, n.id_notificacion DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $filtros
     */
    public function contarHistorial(array $filtros, int $idUsuario = 0, string $rol = ''): int
    {
        [$where, $params] = $this->construirFiltrosHistorial($filtros, $idUsuario, $rol);

        $sql = "SELECT COUNT(*)
                FROM notificacion_informe n
                JOIN usuarios d ON d.id_usuario = n.id_destinatario
                LEFT JOIN usuarios o ON o.id_usuario = n.id_origen
                {$where}";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Usuarios activos que pueden recibir una notificación manual.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarUsuariosNotificables(int $idEmisor = 0, string $rolEmisor = ''): array
    {
        if (strcasecmp($rolEmisor, 'Jefe_Proyectos') === 0 && $idEmisor > 0) {
            $sql = "SELECT u.id_usuario, u.nombres, u.apellidos, r.nombre_rol,
                           CASE WHEN r.nombre_rol = 'Gerente_General' THEN 1 ELSE 0 END AS destinatario_global,
                           GROUP_CONCAT(DISTINCT ap_dest.id_proyecto ORDER BY ap_dest.id_proyecto) AS proyectos_destinatario
                    FROM usuarios u
                    JOIN roles r ON r.id_rol = u.id_rol
                    LEFT JOIN asignaciones_proyecto ap_dest
                      ON ap_dest.id_usuario = u.id_usuario
                     AND ap_dest.id_proyecto IN (
                         SELECT ap_jefe.id_proyecto
                         FROM asignaciones_proyecto ap_jefe
                         JOIN usuarios jefe ON jefe.id_usuario = ap_jefe.id_usuario AND jefe.estado = 'Activo'
                         JOIN roles rol_jefe ON rol_jefe.id_rol = jefe.id_rol
                                             AND rol_jefe.nombre_rol = 'Jefe_Proyectos'
                         WHERE ap_jefe.id_usuario = :id_emisor
                           AND ap_jefe.id_proyecto <> :sede_central
                     )
                    WHERE u.estado = 'Activo'
                      AND (r.nombre_rol = 'Gerente_General' OR ap_dest.id_usuario IS NOT NULL)
                    GROUP BY u.id_usuario, u.nombres, u.apellidos, r.nombre_rol
                    ORDER BY FIELD(r.nombre_rol, 'Gerente_General', 'Jefe_Proyectos',
                                  'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina',
                                  'Empleado', 'Practicante', 'Admin'),
                             u.apellidos ASC, u.nombres ASC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':id_emisor' => $idEmisor,
                ':sede_central' => \App\Models\ProyectoModel::CENTRAL_OFFICE_PROJECT_ID,
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $sql = "SELECT u.id_usuario, u.nombres, u.apellidos, r.nombre_rol
                FROM usuarios u
                JOIN roles r ON r.id_rol = u.id_rol
                WHERE u.estado = 'Activo'
                ORDER BY FIELD(r.nombre_rol,
                         'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra',
                         'Administrador_Oficina', 'Supervisor_Campo', 'Empleado',
                         'Practicante', 'Admin'),
                         u.apellidos ASC, u.nombres ASC";

        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Projects visible in notification filters and, for project leads, eligible for sending.
     *
     * @return array<int, array<string, mixed>>
     */
    public function proyectosEnAlcance(int $idUsuario, string $rol, bool $paraEnvio = false): array
    {
        if (in_array($rol, ['Admin', 'Gerente_General'], true)) {
            $stmt = $this->conn->query(
                'SELECT id_proyecto, nombre_proyecto
                 FROM proyectos
                 ORDER BY nombre_proyecto ASC'
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if (strcasecmp($rol, 'Jefe_Proyectos') !== 0 || $idUsuario <= 0) {
            return [];
        }

        $sql = "SELECT DISTINCT p.id_proyecto, p.nombre_proyecto
                FROM asignaciones_proyecto ap
                JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
                JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
                JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
                WHERE ap.id_usuario = :id_usuario
                  AND p.id_proyecto <> :sede_central";
        if ($paraEnvio) {
            $sql .= " AND p.estado_proyecto <> 'Finalizado'";
        }
        $sql .= ' ORDER BY p.nombre_proyecto ASC';

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':sede_central' => \App\Models\ProyectoModel::CENTRAL_OFFICE_PROJECT_ID,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Active members assigned to a project led by the sender.
     *
     * @return array<int, int>
     */
    public function destinatariosProyecto(int $idProyecto, int $idEmisor): array
    {
        $stmt = $this->conn->prepare(
            "SELECT DISTINCT equipo.id_usuario
             FROM asignaciones_proyecto jefatura
             JOIN usuarios jefe ON jefe.id_usuario = jefatura.id_usuario AND jefe.estado = 'Activo'
             JOIN roles rol_jefe ON rol_jefe.id_rol = jefe.id_rol
                                 AND rol_jefe.nombre_rol = 'Jefe_Proyectos'
             JOIN asignaciones_proyecto equipo ON equipo.id_proyecto = jefatura.id_proyecto
             JOIN usuarios miembro ON miembro.id_usuario = equipo.id_usuario AND miembro.estado = 'Activo'
             WHERE jefatura.id_usuario = :id_emisor
               AND jefatura.id_proyecto = :id_proyecto
               AND jefatura.id_proyecto <> :sede_central"
        );
        $stmt->execute([
            ':id_emisor' => $idEmisor,
            ':id_proyecto' => $idProyecto,
            ':sede_central' => \App\Models\ProyectoModel::CENTRAL_OFFICE_PROJECT_ID,
        ]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Recipient options available in the global notification history.
     *
     * @return array<int, array<string, mixed>>
     */
    public function destinatariosEnAlcance(int $idUsuario, string $rol, int $idProyecto = 0): array
    {
        if (in_array($rol, ['Admin', 'Gerente_General'], true)) {
            return $this->conn->query(
                "SELECT u.id_usuario, u.nombres, u.apellidos, r.nombre_rol
                 FROM usuarios u
                 JOIN roles r ON r.id_rol = u.id_rol
                 WHERE u.estado = 'Activo'
                 ORDER BY u.apellidos, u.nombres"
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        if (strcasecmp($rol, 'Jefe_Proyectos') !== 0) {
            return [];
        }

        $proyectos = $this->proyectosEnAlcance($idUsuario, $rol);
        if ($idProyecto > 0 && !in_array(
            $idProyecto,
            array_map(static fn(array $p): int => (int) $p['id_proyecto'], $proyectos),
            true
        )) {
            return [];
        }

        $sql = "SELECT DISTINCT u.id_usuario, u.nombres, u.apellidos, r.nombre_rol
                FROM usuarios u
                JOIN roles r ON r.id_rol = u.id_rol
                WHERE u.estado = 'Activo'
                  AND (
                    r.nombre_rol = 'Gerente_General'
                    OR EXISTS (
                        SELECT 1
                        FROM asignaciones_proyecto equipo
                        JOIN asignaciones_proyecto jefatura
                          ON jefatura.id_proyecto = equipo.id_proyecto
                        JOIN usuarios jefe ON jefe.id_usuario = jefatura.id_usuario AND jefe.estado = 'Activo'
                        JOIN roles rol_jefe ON rol_jefe.id_rol = jefe.id_rol
                                            AND rol_jefe.nombre_rol = 'Jefe_Proyectos'
                        WHERE equipo.id_usuario = u.id_usuario
                          AND jefatura.id_usuario = :id_usuario";
        $params = [':id_usuario' => $idUsuario];
        if ($idProyecto > 0) {
            $sql .= ' AND jefatura.id_proyecto = :id_proyecto';
            $params[':id_proyecto'] = $idProyecto;
        }
        $sql .= ' ) )
                ORDER BY u.apellidos, u.nombres';

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Destinatarios de un informe: Gerencia global y responsables asignados al
     * proyecto. Los apoyos deben estar marcados como responsables.
     *
     * @param array<int, int> $excluir
     * @return array<int, int>
     */
    public function destinatariosInforme(int $idProyecto, array $excluir = []): array
    {
        if ($idProyecto <= 0) {
            return [];
        }

        $stmt = $this->conn->prepare(
            "SELECT DISTINCT u.id_usuario, r.nombre_rol
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             JOIN asignaciones_proyecto ap
               ON ap.id_usuario = u.id_usuario AND ap.id_proyecto = :proyecto
             WHERE u.estado = 'Activo'
               AND (
                    r.nombre_rol = 'Jefe_Proyectos'
                    OR (
                        ap.es_responsable = 1
                        AND r.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo')
                    )
               )"
        );
        $stmt->execute([':proyecto' => $idProyecto]);
        $asignados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $destinatarios = [];
        foreach ($asignados as $fila) {
            $destinatarios[(int) $fila['id_usuario']] = (int) $fila['id_usuario'];
        }

        $gerentes = $this->conn->query(
            "SELECT u.id_usuario
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.estado = 'Activo' AND r.nombre_rol = 'Gerente_General'"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($gerentes as $id) {
            $destinatarios[(int) $id] = (int) $id;
        }

        foreach ($excluir as $id) {
            unset($destinatarios[(int) $id]);
        }

        return array_values($destinatarios);
    }

    /**
     * Gerentes generales y responsables de proyecto que deben conocer una
     * marcación realizada sin geolocalización.
     *
     * @return array<int, int>
     */
    public function destinatariosMarcacionEmergencia(int $idProyecto, int $idOrigen = 0): array
    {
        if ($idProyecto <= 0) {
            return [];
        }

        $destinatarios = $this->conn->query(
            "SELECT u.id_usuario
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.estado = 'Activo' AND r.nombre_rol = 'Gerente_General'"
        )->fetchAll(PDO::FETCH_COLUMN);

        $stmt = $this->conn->prepare(
            "SELECT DISTINCT u.id_usuario
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
             WHERE u.estado = 'Activo'
               AND ap.id_proyecto = :proyecto
               AND (
                    r.nombre_rol = 'Jefe_Proyectos'
                    OR (ap.es_responsable = 1 AND r.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo'))
               )"
        );
        $stmt->execute([':proyecto' => $idProyecto]);
        $responsables = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $ids = [];
        foreach (array_merge($destinatarios, $responsables) as $id) {
            $id = (int) $id;
            if ($id > 0 && $id !== $idOrigen) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * Destinatarios de un grupo de envío manual.
     *
     * @return array<int, int>
     */
    public function destinatariosPorGrupo(string $grupo): array
    {
        $roles = match ($grupo) {
            'revisores' => self::ROLES_REVISORES,
            'gerentes' => self::ROLES_GERENTES,
            'admins' => self::ROLES_ADMIN,
            default => [],
        };

        if (empty($roles)) {
            return [];
        }

        $marcadores = [];
        $params = [];
        foreach (array_values($roles) as $i => $rol) {
            $marcadores[] = ':rol' . $i;
            $params[':rol' . $i] = $rol;
        }

        $sql = "SELECT u.id_usuario
                FROM usuarios u
                JOIN roles r ON r.id_rol = u.id_rol
                WHERE u.estado = 'Activo'
                  AND r.nombre_rol IN (" . implode(', ', $marcadores) . ")";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    private function sqlListado(): string
    {
        return "SELECT n.id_notificacion, n.id_destinatario, n.id_origen, n.id_informe,
                       n.id_proyecto, n.tipo, n.categoria, n.asunto, n.mensaje,
                       n.enlace, n.abrir_nueva_pestana, n.leida, n.fecha_lectura,
                       n.fecha_creacion,
                       CONCAT_WS(' ', o.nombres, o.apellidos) AS origen_nombre,
                       r.nombre_rol AS origen_rol
                FROM notificacion_informe n
                LEFT JOIN usuarios o ON o.id_usuario = n.id_origen
                LEFT JOIN roles r ON r.id_rol = o.id_rol
                WHERE n.id_destinatario = :id_destinatario";
    }

    /**
     * @param array<string, mixed> $filtros
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function construirFiltrosHistorial(array $filtros, int $idUsuario = 0, string $rol = ''): array
    {
        $where = "WHERE 1 = 1";
        $params = [];

        $destinatario = (int) ($filtros['id_destinatario'] ?? 0);
        if ($destinatario > 0) {
            $where .= " AND n.id_destinatario = :id_destinatario";
            $params[':id_destinatario'] = $destinatario;
        } elseif ($destinatario < 0) {
            $where .= ' AND 1 = 0';
        }

        $tipo = trim((string) ($filtros['tipo'] ?? ''));
        if ($tipo !== '') {
            $where .= " AND n.tipo = :tipo";
            $params[':tipo'] = $tipo;
        }

        $proyecto = (int) ($filtros['id_proyecto'] ?? 0);
        if ($proyecto > 0) {
            $where .= " AND n.id_proyecto = :id_proyecto";
            $params[':id_proyecto'] = $proyecto;
        } elseif ($proyecto < 0) {
            $where .= ' AND 1 = 0';
        }

        if (strcasecmp($rol, 'Jefe_Proyectos') === 0) {
            if ($idUsuario <= 0) {
                $where .= ' AND 1 = 0';
            } else {
                $where .= " AND (
                    EXISTS (
                        SELECT 1
                        FROM usuarios gerente
                        JOIN roles rol_gerente ON rol_gerente.id_rol = gerente.id_rol
                                              AND rol_gerente.nombre_rol = 'Gerente_General'
                        WHERE gerente.id_usuario = n.id_destinatario
                    )
                    OR EXISTS (
                        SELECT 1
                        FROM asignaciones_proyecto equipo
                        WHERE equipo.id_usuario = n.id_destinatario
                          AND equipo.id_proyecto = n.id_proyecto
                          AND equipo.id_proyecto IN (
                              SELECT jefatura.id_proyecto
                              FROM asignaciones_proyecto jefatura
                              JOIN usuarios jefe ON jefe.id_usuario = jefatura.id_usuario
                                                 AND jefe.estado = 'Activo'
                              JOIN roles rol_jefe ON rol_jefe.id_rol = jefe.id_rol
                                                  AND rol_jefe.nombre_rol = 'Jefe_Proyectos'
                              WHERE jefatura.id_usuario = :scope_destinatarios
                                AND jefatura.id_proyecto <> :scope_central
                          )
                    )
                )";
                $params[':scope_destinatarios'] = $idUsuario;
                $params[':scope_central'] = \App\Models\ProyectoModel::CENTRAL_OFFICE_PROJECT_ID;
            }
        }

        $dias = (int) ($filtros['dias'] ?? 0);
        if ($dias > 0) {
            $where .= " AND n.fecha_creacion >= DATE_SUB(NOW(), INTERVAL " . $dias . " DAY)";
        }

        $desde = trim((string) ($filtros['desde'] ?? ''));
        if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $where .= " AND n.fecha_creacion >= :desde";
            $params[':desde'] = $desde . ' 00:00:00';
        }

        $hasta = trim((string) ($filtros['hasta'] ?? ''));
        if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $where .= " AND n.fecha_creacion <= :hasta";
            $params[':hasta'] = $hasta . ' 23:59:59';
        }

        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        if ($buscar !== '') {
            $where .= " AND (n.mensaje LIKE :buscar OR n.asunto LIKE :buscar
                             OR CONCAT_WS(' ', d.nombres, d.apellidos) LIKE :buscar
                             OR CONCAT_WS(' ', o.nombres, o.apellidos) LIKE :buscar)";
            $params[':buscar'] = '%' . $buscar . '%';
        }

        return [$where, $params];
    }
}
