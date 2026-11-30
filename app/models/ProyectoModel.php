<?php

namespace App\Models;

require_once __DIR__ . '/../../config/Database.php';
use Config\Database;
use PDO;

class ProyectoModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Obtener todos los proyectos
    public function getAll() {
        $sql = "SELECT * FROM proyectos ORDER BY id_proyecto DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    // Obtener proyectos con paginación y búsqueda
    public function getAllPaginado($search = '', $limit = 20, $offset = 0) {
        $sql = "SELECT * FROM proyectos";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " WHERE nombre_proyecto LIKE :search OR ubicacion_nombre LIKE :search";
            $params[':search'] = "%{$search}%";
        }
        
        $sql .= " ORDER BY id_proyecto DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        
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
        $sql = "SELECT COUNT(*) FROM proyectos";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " WHERE nombre_proyecto LIKE :search OR ubicacion_nombre LIKE :search";
            $params[':search'] = "%{$search}%";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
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
        $sql = "INSERT INTO proyectos (nombre_proyecto, ubicacion_nombre, latitud_centro, longitud_centro, radio_permitido_metros, tipo_lugar, estado_proyecto, fecha_inicio, fecha_fin_estimada) 
                VALUES (:nombre_proyecto, :ubicacion_nombre, :latitud_centro, :longitud_centro, :radio_permitido_metros, :tipo_lugar, :estado_proyecto, :fecha_inicio, :fecha_fin_estimada)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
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
                     radio_permitido_metros, tipo_lugar, estado_proyecto)
                VALUES (:nombre, :ubicacion, 0, 0, 100, :tipo_lugar, 'Activo')";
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
    
    // Actualizar proyecto
    public function update($id, $data) {
        $sql = "UPDATE proyectos SET 
                nombre_proyecto = :nombre_proyecto,
                ubicacion_nombre = :ubicacion_nombre,
                latitud_centro = :latitud_centro,
                longitud_centro = :longitud_centro,
                radio_permitido_metros = :radio_permitido_metros,
                tipo_lugar = :tipo_lugar,
                estado_proyecto = :estado_proyecto,
                fecha_inicio = :fecha_inicio,
                fecha_fin_estimada = :fecha_fin_estimada
                WHERE id_proyecto = :id";
        $stmt = $this->db->prepare($sql);
        $data[':id'] = $id;
        return $stmt->execute($data);
    }
    
    // Eliminar proyecto
    public function delete($id) {
        $sql = "DELETE FROM proyectos WHERE id_proyecto = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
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

    public function obtenerProyectosActivos()
    {
        $query = "SELECT id_proyecto, nombre_proyecto FROM proyectos WHERE estado_proyecto = 'Activo' ORDER BY nombre_proyecto ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function asignarProyectoAUsuario($id_usuario, $id_proyecto)
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("DELETE FROM asignaciones_proyecto WHERE id_usuario = :id_usuario");
            if (!$stmt->execute([':id_usuario' => $id_usuario])) {
                throw new \RuntimeException('No se pudo retirar la asignación de proyecto anterior.');
            }

            $query = "INSERT INTO asignaciones_proyecto (id_proyecto, id_usuario, es_responsable)
                      VALUES (:id_proyecto, :id_usuario, 0)";
            $stmt = $this->db->prepare($query);
            if (!$stmt->execute([
                ':id_proyecto' => $id_proyecto,
                ':id_usuario' => $id_usuario
            ])) {
                throw new \RuntimeException('No se pudo guardar la nueva asignación de proyecto.');
            }

            if (!$this->db->commit()) {
                throw new \RuntimeException('No se pudo confirmar la reasignación de proyecto.');
            }
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

}
?>
