<?php
namespace App\Models;

require_once __DIR__ . '/../../Config/Database.php';
use Config\Database;
use PDO;

class RolModel {
    private $conn;
    private $table = 'roles';

    public function __construct(?PDO $db = null) {
        if ($db) {
            $this->conn = $db;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    /**
     * Obtener todos los roles
     */
    public static function all(): array {
        $database = new Database();
        $conn = $database->getConnection();
        $sql = "SELECT * FROM roles WHERE id_rol != 1 ORDER BY id_rol ASC";
        $stmt = $conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Buscar un rol por su ID
     */
    public static function findById(int $id) {
        $database = new Database();
        $conn = $database->getConnection();
        $sql = "SELECT * FROM roles WHERE id_rol = :id LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Crear un nuevo rol
     */
    public function create(array $data) {
        $sql = "INSERT INTO {$this->table} (nombre_rol, descripcion_rol) VALUES (:nombre_rol, :descripcion_rol)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombre_rol', $data['nombre_rol']);
        $stmt->bindValue(':descripcion_rol', $data['descripcion_rol']); // Nuevo campo

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    /**
     * Actualizar un rol existente
     */
    public function update(int $id, array $data): bool {
        $sql = "UPDATE {$this->table} SET nombre_rol = :nombre_rol, descripcion_rol = :descripcion_rol WHERE id_rol = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombre_rol', $data['nombre_rol']);
        $stmt->bindValue(':descripcion_rol', $data['descripcion_rol']); // Nuevo campo
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Eliminar un rol
     */
    public function delete(int $id): bool {
        // Nota: Esto fallará si hay usuarios asignados a este rol (Restricción de llave foránea)
        $sql = "DELETE FROM {$this->table} WHERE id_rol = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
