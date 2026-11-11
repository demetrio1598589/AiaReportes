<?php
namespace App\Models;
require_once __DIR__ . '/../../config/Database.php';

use Config\Database;
use PDO;

class SessionModel {
    private $conn;
    private $table = 'sessiones';

    public function __construct(?PDO $db = null) {
        if ($db) {
            $this->conn = $db;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function crearSesion(array $data): bool {
        $sql = "INSERT INTO {$this->table}
                (id_usuario, token_sesion, ip_acceso, dispositivo_info, ultima_actividad)
                VALUES (:id_usuario, :token_sesion, :ip_acceso, :dispositivo_info, NOW())";
        
        $stmt = $this->conn->prepare($sql);
        
        $stmt->bindValue(':id_usuario', $data['id_usuario'], PDO::PARAM_INT);
        $stmt->bindValue(':token_sesion', $data['token_sesion']);
        $stmt->bindValue(':ip_acceso', $data['ip_acceso'] ?? '127.0.0.1');
        $stmt->bindValue(':dispositivo_info', $data['dispositivo_info'] ?? 'CLI');
        
        return $stmt->execute();
    }

    public function getSesionesActivas(int $id_usuario): array {
        $sql = "SELECT * FROM {$this->table} 
                WHERE id_usuario = :id_usuario";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function eliminarSesionMasAntigua(int $id_usuario): bool {
        $sql = "DELETE FROM {$this->table} 
                WHERE id_usuario = :id_usuario 
                ORDER BY ultima_actividad ASC 
                LIMIT 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function cerrarSesionPorToken(int $id_usuario, string $token): bool {
        $sql = "DELETE FROM {$this->table} 
                WHERE id_usuario = :id_usuario AND token_sesion = :token_sesion";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->bindParam(':token_sesion', $token);
        
        return $stmt->execute();
    }

    public function verificarToken(int $id_usuario, string $token): bool {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}
                WHERE id_usuario = :id_usuario AND token_sesion = :token_sesion";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->bindParam(':token_sesion', $token);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            // Actualizar última actividad
            $this->actualizarUltimaActividad($id_usuario, $token);
            return true;
        }
        
        return false;
    }

    private function actualizarUltimaActividad(int $id_usuario, string $token): bool {
        $sql = "UPDATE {$this->table} 
                SET ultima_actividad = NOW() 
                WHERE id_usuario = :id_usuario AND token_sesion = :token_sesion";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->bindParam(':token_sesion', $token);
        
        return $stmt->execute();
    }

    public function cerrarTodasSesiones(int $id_usuario): bool {
        $sql = "DELETE FROM {$this->table} WHERE id_usuario = :id_usuario";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        return $stmt->execute();
    }
}

