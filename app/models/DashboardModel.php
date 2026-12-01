<?php

namespace App\Models;

require_once __DIR__ . '/../../config/Database.php';

use Config\Database;
use PDO;

/**
 * Consultas agregadas para los dashboards por rol.
 * Mantiene la lógica de métricas fuera de las vistas.
 */
class DashboardModel
{
    private PDO $conn;

    public function __construct(?PDO $db = null)
    {
        $this->conn = $db ?: (new Database())->getConnection();
    }

    private function scalar(string $sql, array $params = []): int
    {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Métricas globales para Admin y Gerente General.
     */
    public function resumenGlobal(): array
    {
        $pendientes = "('Enviado','En Revision','Observado','En Correccion')";

        return [
            'personal_activo' => $this->scalar(
                "SELECT COUNT(*) FROM usuarios u
                 INNER JOIN roles r ON r.id_rol = u.id_rol
                 WHERE u.estado = 'Activo' AND r.nombre_rol <> 'Admin'"
            ),
            'asistencias_hoy' => $this->scalar(
                "SELECT COUNT(*) FROM asistencias WHERE fecha = CURDATE()"
            ),
            'puntualidad' => (int) $this->scalar(
                "SELECT ROUND(100 * SUM(estado_asistencia = 'Puntual') / NULLIF(COUNT(*), 0))
                 FROM asistencias
                 WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
            ),
            'informes_pendientes' => $this->scalar(
                "SELECT COUNT(*) FROM informes WHERE estado_informe IN $pendientes"
            ),
            'proyectos_activos' => $this->scalar(
                "SELECT COUNT(*) FROM proyectos WHERE estado_proyecto = 'Activo'"
            ),
            'cargos' => $this->scalar("SELECT COUNT(*) FROM cargos"),
            'areas' => $this->scalar("SELECT COUNT(*) FROM areas_empresa"),
            'roles' => $this->scalar("SELECT COUNT(*) FROM roles"),
            'sin_area' => $this->scalar(
                "SELECT COUNT(*) FROM usuarios u
                 INNER JOIN roles r ON r.id_rol = u.id_rol
                 WHERE r.nombre_rol <> 'Admin'
                   AND NOT EXISTS (SELECT 1 FROM usuarios_areas ua WHERE ua.id_usuario = u.id_usuario)"
            ),
            'sin_cargo' => $this->scalar(
                "SELECT COUNT(*) FROM usuarios u
                 INNER JOIN roles r ON r.id_rol = u.id_rol
                 WHERE r.nombre_rol <> 'Admin'
                   AND NOT EXISTS (
                       SELECT 1 FROM usuarios_cargos uc
                       WHERE uc.id_usuario = u.id_usuario AND uc.estado_cargo = 'Activo'
                   )"
            ),
            'sin_proyecto' => $this->scalar(
                "SELECT COUNT(*) FROM usuarios u
                 INNER JOIN roles r ON r.id_rol = u.id_rol
                 WHERE r.nombre_rol <> 'Admin'
                   AND NOT EXISTS (SELECT 1 FROM asignaciones_proyecto ap WHERE ap.id_usuario = u.id_usuario)"
            ),
        ];
    }

    /**
     * Métricas operativas para Administrador de Oficina.
     */
    public function resumenOficina(): array
    {
        $global = $this->resumenGlobal();

        return [
            'personal_activo' => $global['personal_activo'],
            'asistencias_hoy' => $global['asistencias_hoy'],
            'puntualidad' => $global['puntualidad'],
            'informes_pendientes' => $global['informes_pendientes'],
            'sin_area' => $global['sin_area'],
            'sin_cargo' => $global['sin_cargo'],
            'sin_proyecto' => $global['sin_proyecto'],
            'sin_asignacion' => $this->scalar(
                "SELECT COUNT(*) FROM usuarios u
                 INNER JOIN roles r ON r.id_rol = u.id_rol
                 WHERE r.nombre_rol <> 'Admin'
                   AND (
                       NOT EXISTS (SELECT 1 FROM usuarios_areas ua WHERE ua.id_usuario = u.id_usuario)
                       OR NOT EXISTS (
                           SELECT 1 FROM usuarios_cargos uc
                           WHERE uc.id_usuario = u.id_usuario AND uc.estado_cargo = 'Activo'
                       )
                       OR NOT EXISTS (SELECT 1 FROM asignaciones_proyecto ap WHERE ap.id_usuario = u.id_usuario)
                   )"
            ),
        ];
    }

    /**
     * Resumen del colaborador: asistencia, informes y asignaciones.
     */
    public function resumenPersonal(int $idUsuario): array
    {
        $pendientes = "('Enviado','En Revision','Observado','En Correccion')";

        $stmt = $this->conn->prepare(
            "SELECT estado_asistencia, hora_entrada, hora_salida
             FROM asistencias
             WHERE id_usuario = :id AND fecha = CURDATE()
             ORDER BY id_asistencia DESC LIMIT 1"
        );
        $stmt->execute([':id' => $idUsuario]);
        $asistenciaHoy = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return [
            'asistencia_hoy' => $asistenciaHoy,
            'mis_informes_pendientes' => $this->scalar(
                "SELECT COUNT(*) FROM informes WHERE id_usuario = :id AND estado_informe IN $pendientes",
                [':id' => $idUsuario]
            ),
            'mis_borradores' => $this->scalar(
                "SELECT COUNT(*) FROM informes WHERE id_usuario = :id AND estado_informe = 'Borrador'",
                [':id' => $idUsuario]
            ),
            'mis_informes_mes' => $this->scalar(
                "SELECT COUNT(*) FROM informes
                 WHERE id_usuario = :id
                   AND fecha_informe >= DATE_FORMAT(CURDATE(), '%Y-%m-01')",
                [':id' => $idUsuario]
            ),
            'mis_proyectos' => $this->scalar(
                "SELECT COUNT(*) FROM asignaciones_proyecto WHERE id_usuario = :id",
                [':id' => $idUsuario]
            ),
            'mi_horario' => $this->scalar(
                "SELECT COUNT(*) FROM usuarios_horarios WHERE id_usuario = :id AND activo = 1",
                [':id' => $idUsuario]
            ),
        ];
    }

    /**
     * Métricas para jefes, residentes y supervisores.
     */
    public function resumenProyectos(int $idUsuario): array
    {
        $pendientes = "('Enviado','En Revision','Observado','En Correccion')";

        return [
            'mis_proyectos' => $this->scalar(
                "SELECT COUNT(*) FROM asignaciones_proyecto WHERE id_usuario = :id",
                [':id' => $idUsuario]
            ),
            'proyectos_activos' => $this->scalar(
                "SELECT COUNT(*) FROM proyectos p
                 INNER JOIN asignaciones_proyecto ap ON ap.id_proyecto = p.id_proyecto
                 WHERE ap.id_usuario = :id AND p.estado_proyecto = 'Activo'",
                [':id' => $idUsuario]
            ),
            'equipo' => $this->scalar(
                "SELECT COUNT(DISTINCT ap2.id_usuario)
                 FROM asignaciones_proyecto ap1
                 INNER JOIN asignaciones_proyecto ap2 ON ap2.id_proyecto = ap1.id_proyecto
                 WHERE ap1.id_usuario = :id AND ap2.id_usuario <> :id",
                [':id' => $idUsuario]
            ),
            'informes_revision' => $this->scalar(
                "SELECT COUNT(DISTINCT i.id_informe)
                 FROM informes i
                 INNER JOIN asignaciones_proyecto ap ON ap.id_proyecto = i.id_proyecto
                 WHERE ap.id_usuario = :id AND i.estado_informe IN $pendientes",
                [':id' => $idUsuario]
            ),
            'asistencias_equipo_hoy' => $this->scalar(
                "SELECT COUNT(DISTINCT a.id_usuario)
                 FROM asistencias a
                 INNER JOIN asignaciones_proyecto ap ON ap.id_usuario = a.id_usuario
                 INNER JOIN asignaciones_proyecto propio ON propio.id_proyecto = ap.id_proyecto
                 WHERE propio.id_usuario = :id AND a.fecha = CURDATE()",
                [':id' => $idUsuario]
            ),
        ];
    }

    /**
     * Proyectos activos de la organización (para el panel directivo).
     */
    public function proyectosActivos(int $limit = 6): array
    {
        $sql = "SELECT p.id_proyecto, p.nombre_proyecto, p.ubicacion_nombre, p.tipo_lugar,
                       p.estado_proyecto, p.fecha_inicio, p.fecha_fin_estimada,
                       (SELECT COUNT(*) FROM asignaciones_proyecto ap
                        WHERE ap.id_proyecto = p.id_proyecto) AS personas
                FROM proyectos p
                WHERE p.estado_proyecto = 'Activo'
                ORDER BY p.fecha_inicio DESC, p.id_proyecto DESC
                LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Proyectos del usuario con su rol de responsabilidad.
     */
    public function proyectosDeUsuario(int $idUsuario, int $limit = 5): array
    {
        $sql = "SELECT p.id_proyecto, p.nombre_proyecto, p.ubicacion_nombre, p.tipo_lugar,
                       p.estado_proyecto, p.fecha_inicio, p.fecha_fin_estimada,
                       ap.es_responsable
                FROM proyectos p
                INNER JOIN asignaciones_proyecto ap ON ap.id_proyecto = p.id_proyecto
                WHERE ap.id_usuario = :id
                ORDER BY (p.estado_proyecto = 'Activo') DESC, p.nombre_proyecto ASC
                LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Informes recientes del usuario.
     */
    public function informesDeUsuario(int $idUsuario, int $limit = 5): array
    {
        $sql = "SELECT i.id_informe, i.titulo_informe, i.estado_informe, i.fecha_informe,
                       i.fecha_creacion, p.nombre_proyecto
                FROM informes i
                LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
                WHERE i.id_usuario = :id
                ORDER BY i.fecha_creacion DESC, i.id_informe DESC
                LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Actividad reciente de toda la organización.
     */
    public function actividadReciente(int $limit = 6): array
    {
        $sql = "SELECT i.id_informe, i.titulo_informe, i.estado_informe, i.fecha_informe,
                       i.fecha_creacion, u.nombres, u.apellidos, p.nombre_proyecto
                FROM informes i
                INNER JOIN usuarios u ON u.id_usuario = i.id_usuario
                LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
                ORDER BY i.fecha_creacion DESC, i.id_informe DESC
                LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Colaboradores con asignaciones incompletas.
     */
    public function usuariosSinAsignacion(int $limit = 5): array
    {
        $sql = "SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, u.foto_perfil, r.nombre_rol,
                       (NOT EXISTS (SELECT 1 FROM usuarios_areas ua WHERE ua.id_usuario = u.id_usuario)) AS falta_area,
                       (NOT EXISTS (
                           SELECT 1 FROM usuarios_cargos uc
                           WHERE uc.id_usuario = u.id_usuario AND uc.estado_cargo = 'Activo'
                       )) AS falta_cargo,
                       (NOT EXISTS (
                           SELECT 1 FROM asignaciones_proyecto ap WHERE ap.id_usuario = u.id_usuario
                       )) AS falta_proyecto
                FROM usuarios u
                INNER JOIN roles r ON r.id_rol = u.id_rol
                WHERE r.nombre_rol <> 'Admin'
                  AND (
                      NOT EXISTS (SELECT 1 FROM usuarios_areas ua WHERE ua.id_usuario = u.id_usuario)
                      OR NOT EXISTS (
                          SELECT 1 FROM usuarios_cargos uc
                          WHERE uc.id_usuario = u.id_usuario AND uc.estado_cargo = 'Activo'
                      )
                      OR NOT EXISTS (SELECT 1 FROM asignaciones_proyecto ap WHERE ap.id_usuario = u.id_usuario)
                  )
                ORDER BY u.apellidos ASC, u.nombres ASC
                LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Etiqueta y tono de un estado de informe.
     */
    public static function estadoInforme(string $estado): array
    {
        return match ($estado) {
            'Aprobado' => ['Aprobado', 'chip--green'],
            'Observado' => ['Observado', 'chip--red'],
            'En Correccion' => ['En corrección', 'chip--amber'],
            'En Revision' => ['En revisión', 'chip--blue'],
            'Enviado' => ['Enviado', 'chip--violet'],
            'Archivado' => ['Archivado', 'chip--gray'],
            default => ['Borrador', 'chip--gray'],
        };
    }
}
