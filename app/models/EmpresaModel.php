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
        $sql = "SELECT * FROM cargos WHERE nombre_cargo LIKE :search ORDER BY nombre_cargo ASC LIMIT :limit OFFSET :offset";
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
        $sql = "SELECT * FROM areas_empresa WHERE nombre_area LIKE :search ORDER BY nombre_area ASC LIMIT :limit OFFSET :offset";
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
        return $stmt->execute([
            ':user' => $id_usuario,
            ':cargo' => $id_cargo,
            ':estado' => $usuarioEstadoCargo
        ]);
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
        if ($es_principal) {
            $stmt = $this->conn->prepare("UPDATE usuarios_areas SET es_principal = 0 WHERE id_usuario = ?");
            $stmt->execute([$id_usuario]);
        }

        $sql = "INSERT INTO usuarios_areas (id_usuario, id_area, es_principal) 
                VALUES (:user, :area, :principal) 
                ON DUPLICATE KEY UPDATE id_area = :area, es_principal = :principal";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':user' => $id_usuario,
            ':area' => $id_area,
            ':principal' => $es_principal
        ]);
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
}
