<?php
namespace App\Models;

require_once __DIR__ . '/../../Config/Database.php';
use Config\Database;
use PDO;

class UsuarioModel {
    private $conn;
    private $table = 'usuarios';

    public function __construct(?PDO $db = null) {
        if ($db) {
            $this->conn = $db;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    /**
     * Obtener todos los usuarios (sin paginación, usado en otros lugares)
     */
    public static function all(): array {
        $database = new Database();
        $conn = $database->getConnection();
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u
                LEFT JOIN roles r ON u.id_rol = r.id_rol
                ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos ASC, u.nombres ASC";
        $stmt = $conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Buscar usuario por ID (sin excluir Admin, para edición)
     */
    public static function findById(int $id) {
        $database = new Database();
        $conn = $database->getConnection();
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u
                LEFT JOIN roles r ON u.id_rol = r.id_rol
                WHERE u.id_usuario = :id LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Buscar usuario por DNI (único)
     */
    public function findByDNI(string $dni) {
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
                WHERE u.dni = :dni LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':dni', $dni, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Crear nuevo usuario
     */
    public function create(array $data) {
        $sql = "INSERT INTO {$this->table} 
                (nombres, apellidos, dni, id_rol, estado, password_hash, telefono, direccion, correo, foto_perfil) 
                VALUES (:nombres, :apellidos, :dni, :id_rol, :estado, :password_hash, :telefono, :direccion, :correo, :foto_perfil)";
        $stmt = $this->conn->prepare($sql);
        
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt->bindValue(':nombres', $data['nombres']);
        $stmt->bindValue(':apellidos', $data['apellidos']);
        $stmt->bindValue(':dni', $data['dni']);
        $stmt->bindValue(':id_rol', $data['id_rol'], PDO::PARAM_INT);
        $stmt->bindValue(':estado', $data['estado'] ?? 'Activo');
        $stmt->bindValue(':password_hash', $passwordHash);
        $stmt->bindValue(':telefono', $data['telefono'] ?? null);
        $stmt->bindValue(':direccion', $data['direccion'] ?? null);
        $stmt->bindValue(':correo', $data['correo'] ?? null);
        $stmt->bindValue(':foto_perfil', !empty($data['foto_perfil']) ? $data['foto_perfil'] : 'default_user.png');

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    /**
     * Actualizar usuario (si se envía password, se actualiza)
     */
    public function update(int $id, array $data): bool {
        $sql = "UPDATE {$this->table} 
                SET nombres = :nombres, apellidos = :apellidos, dni = :dni, 
                    id_rol = :id_rol, estado = :estado";
        if (!empty($data['password'])) {
            $sql .= ", password_hash = :password_hash";
        }
        $sql .= " WHERE id_usuario = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombres', $data['nombres']);
        $stmt->bindValue(':apellidos', $data['apellidos']);
        $stmt->bindValue(':dni', $data['dni']);
        $stmt->bindValue(':id_rol', $data['id_rol'], PDO::PARAM_INT);
        $stmt->bindValue(':estado', $data['estado']);
        if (!empty($data['password'])) {
            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt->bindValue(':password_hash', $passwordHash);
    }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Actualizar datos personales del usuario (Perfil)
     */
    public function modificarDatosPerfil(int $id, array $data): bool {
        $sql = "UPDATE {$this->table} 
                SET nombres = :nombres, 
                    apellidos = :apellidos, 
                    dni = :dni, 
                    genero = :genero, 
                    profesion = :profesion, 
                    telefono = :telefono, 
                    direccion = :direccion, 
                    correo = :correo 
                WHERE id_usuario = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombres', $data['nombres']);
        $stmt->bindValue(':apellidos', $data['apellidos']);
        $stmt->bindValue(':dni', $data['dni']);
        $stmt->bindValue(':genero', $data['genero'] ?? 'Sin asignar');
        $stmt->bindValue(':profesion', $data['profesion'] ?? null);
        $stmt->bindValue(':telefono', $data['telefono'] ?? null);
        $stmt->bindValue(':direccion', $data['direccion'] ?? null);
        $stmt->bindValue(':correo', $data['correo'] ?? null);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    /**
     * Eliminar usuario
     */
    public function delete(int $id): bool {
        $sql = "DELETE FROM {$this->table} WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Cambiar estado (Activo/Inactivo)
     */
    public function updateStatus(int $id, string $estado): bool {
        $sql = "UPDATE {$this->table} SET estado = :estado WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Obtener todos con rol (para vista de suspender)
     */
    public function getAllWithRoles(): array {
        $sql = "SELECT u.*, r.nombre_rol
                FROM usuarios u 
                LEFT JOIN roles r ON u.id_rol = r.id_rol
                ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos ASC, u.nombres ASC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ========== MÉTODOS ORIGINALES (para asignarArea.php) ==========
    // Devuelven el campo 'area_actual' (área principal del usuario)
    // NO MODIFICAR - YA EXISTEN

    /**
     * Buscar usuarios con paginación y filtro (incluye área principal)
     * Usado por asignarArea.php
     */
    public function buscarUsuarios(string $search = '', int $limit = 20, int $offset = 0): array {
        $sql = "SELECT u.*, r.nombre_rol,
                (SELECT a.nombre_area 
                 FROM usuarios_areas ua 
                 LEFT JOIN areas_empresa a ON ua.id_area = a.id_area 
                 WHERE ua.id_usuario = u.id_usuario AND ua.es_principal = 1 
                 LIMIT 1) as area_actual,
                (SELECT c.nombre_cargo 
                 FROM usuarios_cargos uc 
                 LEFT JOIN cargos c ON uc.id_cargo = c.id_cargo 
                 WHERE uc.id_usuario = u.id_usuario AND uc.estado_cargo = 'Activo' 
                 LIMIT 1) as cargo_actual
                FROM usuarios u 
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
                WHERE r.nombre_rol != 'Admin'";
        if (!empty($search)) {
            $sql .= " AND (u.dni LIKE :search 
                         OR CONCAT(u.nombres, ' ', u.apellidos) LIKE :search
                         OR CONCAT(u.apellidos, ' ', u.nombres) LIKE :search)";
        }
        $sql .= " ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos, u.nombres LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($sql);
        if (!empty($search)) {
            $like = "%$search%";
            $stmt->bindParam(':search', $like, PDO::PARAM_STR);
        }
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Contar total de usuarios con búsqueda (para asignarArea.php)
     */
    public function countBuscarUsuarios(string $search = ''): int {
        $sql = "SELECT COUNT(*) as total 
                FROM usuarios u 
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
                WHERE r.nombre_rol != 'Admin'";
        if (!empty($search)) {
            $sql .= " AND (u.dni LIKE :search 
                         OR u.nombres LIKE :search 
                         OR u.apellidos LIKE :search)";
        }
        $stmt = $this->conn->prepare($sql);
        if (!empty($search)) {
            $like = "%$search%";
            $stmt->bindParam(':search', $like, PDO::PARAM_STR);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) $row['total'];
    }

    // ========== NUEVOS MÉTODOS PARA CRUD USUARIOS (sin area_actual) ==========
    // No interfieren con los anteriores

    /**
     * Listar usuarios paginados (para CRUD de usuarios)
     * No incluye el campo area_actual
     */
    public function listarUsuariosPaginado(string $search = '', int $limit = 20, int $offset = 0): array {
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u 
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
WHERE r.nombre_rol != 'Admin'";
        if (!empty($search)) {
            $sql .= " AND (u.dni LIKE :search 
                   OR u.nombres LIKE :search 
                          OR u.apellidos LIKE :search)";
        }
        $sql .= " ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos, u.nombres LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($sql);
        if (!empty($search)) {
            $like = "%$search%";
            $stmt->bindParam(':search', $like, PDO::PARAM_STR);
        }
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Contar usuarios paginados (para CRUD de usuarios)
     */
    public function contarUsuariosPaginado(string $search = ''): int {
        $sql = "SELECT COUNT(*) as total 
                FROM usuarios u 
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
                WHERE r.nombre_rol != 'Admin'";
        if (!empty($search)) {
            $sql .= " AND (u.dni LIKE :search 
                         OR u.nombres LIKE :search 
                         OR u.apellidos LIKE :search)";
        }
        $stmt = $this->conn->prepare($sql);
        if (!empty($search)) {
            $like = "%$search%";
            $stmt->bindParam(':search', $like, PDO::PARAM_STR);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) $row['total'];
    }

    /**
     * NUEVO: Listar usuarios con cargo activo y área principal
     * Usado por crudUsuarios.php para una gestión completa
     */
    public function listarUsuariosPaginadoGestion(string $search = '', int $limit = 20, int $offset = 0): array {
        $sql = "SELECT u.*, r.nombre_rol,
                (SELECT c.nombre_cargo 
                 FROM usuarios_cargos uc 
                 LEFT JOIN cargos c ON uc.id_cargo = c.id_cargo 
                 WHERE uc.id_usuario = u.id_usuario AND uc.estado_cargo = 'Activo' 
                 LIMIT 1) as cargo_actual,
                (SELECT a.nombre_area 
                 FROM usuarios_areas ua 
                 LEFT JOIN areas_empresa a ON ua.id_area = a.id_area 
                 WHERE ua.id_usuario = u.id_usuario AND ua.es_principal = 1 
                 LIMIT 1) as area_actual
                FROM usuarios u 
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
                WHERE r.nombre_rol != 'Admin'";
        if (!empty($search)) {
            $sql .= " AND (u.dni LIKE :search 
                         OR u.nombres LIKE :search 
                         OR u.apellidos LIKE :search)";
        }
        $sql .= " ORDER BY CASE WHEN u.estado = 'Activo' THEN 0 ELSE 1 END, u.apellidos, u.nombres LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($sql);
        if (!empty($search)) {
            $like = "%$search%";
            $stmt->bindParam(':search', $like, PDO::PARAM_STR);
        }
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener usuario por ID (para vistas de perfil)
     */
    public function obtenerUsuarioPorId(int $id) {
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u
                LEFT JOIN roles r ON u.id_rol = r.id_rol
                WHERE u.id_usuario = :id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Actualizar foto de perfil del usuario
     */
    public function actualizarFotoPerfil(int $id, array $data): bool {
        $sql = "UPDATE {$this->table} SET foto_perfil = :foto_perfil WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':foto_perfil', $data['foto_perfil']);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Actualizar firma digital del usuario
     */
    public function actualizarFirmaDigital(int $id, array $data): bool {
        $sql = "UPDATE {$this->table} SET firma_digital = :firma_digital WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':firma_digital', $data['firma_digital']);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Actualizar contraseña del usuario
     */
    public function actualizarClaveUsuario(int $id, array $data): bool {
        $sql = "UPDATE {$this->table} SET password_hash = :password_hash WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt->bindValue(':password_hash', $passwordHash);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Buscar usuario por DNI (método en español)
     * Alternativa a findByDNI()
     */
    public function buscarPorDNI(string $dni) {
        $sql = "SELECT u.*, r.nombre_rol 
                FROM usuarios u
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
                WHERE u.dni = :dni LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':dni', $dni, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener el horario activo del usuario (solo nombre)
     */
    public function obtenerHorarioUsuario(int $id): ?string {
        $sql = "SELECT th.nombre 
                FROM usuarios_horarios uh
                LEFT JOIN tipos_horario th ON uh.id_tipo_horario = th.id_tipo_horario
                WHERE uh.id_usuario = :id AND uh.activo = TRUE
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['nombre'] : null;
    }

    /**
     * Obtener el área principal del usuario
     */
    public function obtenerAreaPrincipal(int $id): ?string {
        $sql = "SELECT ae.nombre_area 
                FROM usuarios_areas ua
                LEFT JOIN areas_empresa ae ON ua.id_area = ae.id_area
                WHERE ua.id_usuario = :id AND ua.es_principal = TRUE
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['nombre_area'] : null;
    }

    /**
     * Obtener todos los cargos del usuario (activos primero, luego inactivos)
     */
    public function obtenerCargosUsuario(int $id): array {
        $sql = "SELECT c.nombre_cargo, uc.estado_cargo
                FROM usuarios_cargos uc
                LEFT JOIN cargos c ON uc.id_cargo = c.id_cargo
                WHERE uc.id_usuario = :id
                ORDER BY uc.estado_cargo DESC, c.nombre_cargo ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
