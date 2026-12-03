<?php
namespace App\Models;

use Config\Database;
use PDO;

class EmpresaModel
{
    private $conn;

    public function __construct(?PDO $db = null)
    {
        if ($db) {
            $this->conn = $db;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    // --- CARGOS ---

    public function getAllCargos()
    {
        $sql = "SELECT * FROM cargos ORDER BY nombre_cargo ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCargoById($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM cargos WHERE id_cargo = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createCargo($nombre, $descripcion)
    {
        $sql = "INSERT INTO cargos (nombre_cargo, descripcion_cargo) VALUES (:nombre, :descripcion)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion]);
    }

    public function updateCargo($id, $nombre, $descripcion)
    {
        $sql = "UPDATE cargos SET nombre_cargo = :nombre, descripcion_cargo = :descripcion WHERE id_cargo = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion, ':id' => $id]);
    }

    public function deleteCargo($id)
    {
        $sql = "DELETE FROM cargos WHERE id_cargo = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    public function searchCargos($search = '', $limit = 20, $offset = 0)
    {
        $sql = "SELECT c.*,
                       (SELECT COUNT(DISTINCT uc.id_usuario)
                        FROM usuarios_cargos uc
                        JOIN usuarios u ON u.id_usuario = uc.id_usuario AND u.estado = 'Activo'
                        WHERE uc.id_cargo = c.id_cargo AND uc.estado_cargo = 'Activo') AS cantidad_usuarios
                FROM cargos c
                WHERE c.nombre_cargo LIKE :search
                ORDER BY c.nombre_cargo ASC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countCargos($search = '')
    {
        $sql = "SELECT COUNT(*) FROM cargos WHERE nombre_cargo LIKE :search";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':search' => '%' . $search . '%']);
        return $stmt->fetchColumn();
    }

    public function esCargoEnUso($id)
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM usuarios_cargos WHERE id_cargo = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn() > 0;
    }

    // --- AREAS ---

    public function getAllAreas()
    {
        $sql = "SELECT * FROM areas_empresa ORDER BY nombre_area ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAreaById($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM areas_empresa WHERE id_area = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createArea($nombre, $descripcion)
    {
        $sql = "INSERT INTO areas_empresa (nombre_area, descripcion_area_empresa) VALUES (:nombre, :descripcion)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion]);
    }

    public function updateArea($id, $nombre, $descripcion)
    {
        $sql = "UPDATE areas_empresa SET nombre_area = :nombre, descripcion_area_empresa = :descripcion WHERE id_area = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion, ':id' => $id]);
    }

    public function deleteArea($id)
    {
        $sql = "DELETE FROM areas_empresa WHERE id_area = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    public function searchAreas($search = '', $limit = 20, $offset = 0)
    {
        $sql = "SELECT a.*,
                       (SELECT COUNT(DISTINCT ua.id_usuario)
                        FROM usuarios_areas ua
                        JOIN usuarios u ON u.id_usuario = ua.id_usuario AND u.estado = 'Activo'
                        WHERE ua.id_area = a.id_area) AS cantidad_usuarios
                FROM areas_empresa a
                WHERE a.nombre_area LIKE :search
                ORDER BY a.nombre_area ASC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAreas($search = '')
    {
        $sql = "SELECT COUNT(*) FROM areas_empresa WHERE nombre_area LIKE :search";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':search' => '%' . $search . '%']);
        return $stmt->fetchColumn();
    }

    public function esAreaEnUso($id)
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM usuarios_areas WHERE id_area = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn() > 0;
    }

    // --- ASIGNACIONES ---

    public function getConnection(): PDO
    {
        return $this->conn;
    }

    /**
     * Asignación de cargo con transacción propia (compatibilidad con vistas existentes).
     */
    public function asignarUsuarioACargo($id_usuario, $id_cargo, $usuarioEstadoCargo = 'Activo')
    {
        try {
            $this->conn->beginTransaction();
            $this->asignarUsuarioACargoTx($id_usuario, $id_cargo, $usuarioEstadoCargo);
            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('Error en asignarUsuarioACargo: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Asignación de cargo sin transacción interna.
     * Debe invocarse dentro de una transacción orquestada por el llamador.
     */
    public function asignarUsuarioACargoTx($id_usuario, $id_cargo, $usuarioEstadoCargo = 'Activo'): bool
    {
        $idUsuario = (int) $id_usuario;
        $idCargo = (int) $id_cargo;
        $cargoAnterior = null;
        if ($usuarioEstadoCargo === 'Activo') {
            $stmtActual = $this->conn->prepare(
                "SELECT id_cargo FROM usuarios_cargos
                 WHERE id_usuario = :user AND estado_cargo = 'Activo'
                 ORDER BY id_usuario_cargo DESC LIMIT 1"
            );
            $stmtActual->execute([':user' => $idUsuario]);
            $valorActual = $stmtActual->fetchColumn();
            $cargoAnterior = $valorActual === false ? null : (int) $valorActual;
        }

        // Si el nuevo estado es 'Activo', ponemos en 'Inactivo' cualquier otro cargo del usuario.
        if ($usuarioEstadoCargo === 'Activo') {
            $stmtDeactivate = $this->conn->prepare(
                "UPDATE usuarios_cargos SET estado_cargo = 'Inactivo' WHERE id_usuario = :user"
            );
            $stmtDeactivate->execute([':user' => $id_usuario]);
        }

        $sql = "INSERT INTO usuarios_cargos (id_usuario, id_cargo, estado_cargo) 
                VALUES (:user, :cargo, :estado) 
                ON DUPLICATE KEY UPDATE id_cargo = :cargo, estado_cargo = :estado";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([
            ':user' => $idUsuario,
            ':cargo' => $idCargo,
            ':estado' => $usuarioEstadoCargo
        ]);
        if ($ok && $usuarioEstadoCargo === 'Activo') {
            (new HistorialAsignacionModel($this->conn))->registrarCambio(
                $idUsuario,
                'Cargo',
                $cargoAnterior,
                $idCargo
            );
        }
        return $ok;
    }

    /**
     * Asignación de área con transacción propia (compatibilidad con vistas existentes).
     */
    public function asignarUsuarioAArea($id_usuario, $id_area, $es_principal = 1)
    {
        try {
            $this->conn->beginTransaction();
            $this->asignarUsuarioAAreaTx($id_usuario, $id_area, $es_principal);
            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('Error en asignarUsuarioAArea: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Asignación de área sin transacción interna.
     * Debe invocarse dentro de una transacción orquestada por el llamador.
     */
    public function asignarUsuarioAAreaTx($id_usuario, $id_area, $es_principal = 0): bool
    {
        $idUsuario = (int) $id_usuario;
        $idArea = (int) $id_area;
        $areaAnterior = null;
        $stmtActual = $this->conn->prepare(
            'SELECT id_area FROM usuarios_areas
             WHERE id_usuario = :user AND es_principal = 1
             LIMIT 1'
        );
        $stmtActual->execute([':user' => $idUsuario]);
        $valorActual = $stmtActual->fetchColumn();
        if ($valorActual !== false) {
            $areaAnterior = (int) $valorActual;
        }
        $stmtExistente = $this->conn->prepare(
            'SELECT 1 FROM usuarios_areas WHERE id_usuario = :user AND id_area = :area'
        );
        $stmtExistente->execute([':user' => $idUsuario, ':area' => $idArea]);
        $yaAsignada = (bool) $stmtExistente->fetchColumn();

        if ($es_principal) {
            $stmt = $this->conn->prepare("UPDATE usuarios_areas SET es_principal = 0 WHERE id_usuario = ?");
            $stmt->execute([$idUsuario]);
        }

        $sql = "INSERT INTO usuarios_areas (id_usuario, id_area, es_principal) 
                VALUES (:user, :area, :principal) 
                ON DUPLICATE KEY UPDATE id_area = :area, es_principal = :principal";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([
            ':user' => $idUsuario,
            ':area' => $idArea,
            ':principal' => $es_principal
        ]);
        if ($ok && $es_principal && $areaAnterior !== $idArea) {
            (new HistorialAsignacionModel($this->conn))->registrarCambio(
                $idUsuario,
                'Area',
                $areaAnterior,
                $idArea
            );
        } elseif ($ok && !$es_principal && !$yaAsignada) {
            (new HistorialAsignacionModel($this->conn))->registrarCambio(
                $idUsuario,
                'Area',
                null,
                $idArea
            );
        }
        return $ok;
    }

    // --- CATÁLOGOS RÁPIDOS (alta unificada de usuario) ---

    public function buscarCargoPorNombre(string $nombre): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM cargos WHERE LOWER(TRIM(nombre_cargo)) = LOWER(TRIM(?)) LIMIT 1"
        );
        $stmt->execute([$nombre]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function crearCargoYDevolverId(string $nombre, ?string $descripcion): int
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO cargos (nombre_cargo, descripcion_cargo) VALUES (:nombre, :descripcion)"
        );
        $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion]);
        return (int) $this->conn->lastInsertId();
    }

    public function buscarAreaPorNombre(string $nombre): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM areas_empresa WHERE LOWER(TRIM(nombre_area)) = LOWER(TRIM(?)) LIMIT 1"
        );
        $stmt->execute([$nombre]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function crearAreaYDevolverId(string $nombre, ?string $descripcion): int
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO areas_empresa (nombre_area, descripcion_area_empresa) VALUES (:nombre, :descripcion)"
        );
        $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion]);
        return (int) $this->conn->lastInsertId();
    }

    public function getUsuariosConCargos()
    {
        $sql = "SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, c.nombre_cargo 
                FROM usuarios u 
                LEFT JOIN usuarios_cargos uc ON u.id_usuario = uc.id_usuario 
                LEFT JOIN cargos c ON uc.id_cargo = c.id_cargo 
                ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.nombres ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUsuariosConAreas()
    {
        $sql = "SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, ae.nombre_area 
                FROM usuarios u 
                LEFT JOIN usuarios_areas ua ON u.id_usuario = ua.id_usuario 
                LEFT JOIN areas_empresa ae ON ua.id_area = ae.id_area 
                ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.nombres ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function usuariosPorAsignacion(string $tipo, int $id): array
    {
        $asignaciones = [
            'area' => [
                'tabla' => 'usuarios_areas',
                'columna' => 'id_area',
                'filtro' => '',
                'responsable' => '0',
            ],
            'cargo' => [
                'tabla' => 'usuarios_cargos',
                'columna' => 'id_cargo',
                'filtro' => " AND x.estado_cargo = 'Activo'",
                'responsable' => '0',
            ],
            'proyecto' => [
                'tabla' => 'asignaciones_proyecto',
                'columna' => 'id_proyecto',
                'filtro' => '',
                'responsable' => 'x.es_responsable',
            ],
        ];

        if (!isset($asignaciones[$tipo]) || $id <= 0) {
            return [];
        }

        $asignacion = $asignaciones[$tipo];
        $sql = "SELECT DISTINCT u.id_usuario, u.nombres, u.apellidos, u.dni, u.estado,
                       r.nombre_rol, c.nombre_cargo, ae.nombre_area,
                       COALESCE(cargos.cargos_asignados, '') AS cargos_asignados,
                       COALESCE(cargos.cantidad_cargos, 0) AS cantidad_cargos,
                       COALESCE(areas.areas_asignadas, '') AS areas_asignadas,
                       COALESCE(areas.cantidad_areas, 0) AS cantidad_areas,
                       {$asignacion['responsable']} AS es_responsable,
                       p.id_proyecto, p.nombre_proyecto, p.estado_proyecto
                FROM {$asignacion['tabla']} x
                INNER JOIN usuarios u ON u.id_usuario = x.id_usuario
                LEFT JOIN roles r ON r.id_rol = u.id_rol
                LEFT JOIN usuarios_cargos uc
                       ON uc.id_usuario = u.id_usuario AND uc.estado_cargo = 'Activo'
                LEFT JOIN cargos c ON c.id_cargo = uc.id_cargo
                LEFT JOIN usuarios_areas ua
                       ON ua.id_usuario = u.id_usuario AND ua.es_principal = 1
                LEFT JOIN areas_empresa ae ON ae.id_area = ua.id_area
                LEFT JOIN (
                    SELECT uc2.id_usuario,
                           GROUP_CONCAT(DISTINCT c2.nombre_cargo ORDER BY c2.nombre_cargo SEPARATOR ', ') AS cargos_asignados,
                           COUNT(DISTINCT c2.id_cargo) AS cantidad_cargos
                    FROM usuarios_cargos uc2
                    JOIN cargos c2 ON c2.id_cargo = uc2.id_cargo
                    WHERE uc2.estado_cargo = 'Activo'
                    GROUP BY uc2.id_usuario
                ) cargos ON cargos.id_usuario = u.id_usuario
                LEFT JOIN (
                    SELECT ua2.id_usuario,
                           GROUP_CONCAT(DISTINCT a2.nombre_area ORDER BY a2.nombre_area SEPARATOR ', ') AS areas_asignadas,
                           COUNT(DISTINCT a2.id_area) AS cantidad_areas
                    FROM usuarios_areas ua2
                    JOIN areas_empresa a2 ON a2.id_area = ua2.id_area
                    GROUP BY ua2.id_usuario
                ) areas ON areas.id_usuario = u.id_usuario
                LEFT JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
                LEFT JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
                WHERE x.{$asignacion['columna']} = :id{$asignacion['filtro']}
                ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END,
                         u.apellidos ASC, u.nombres ASC, p.nombre_proyecto ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
