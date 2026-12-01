<?php
namespace App\Models;

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/EmpresaModel.php';
require_once __DIR__ . '/AsistenciaModel.php';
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
            $idUsuario = (int) $this->conn->lastInsertId();
            (new HistorialAsignacionModel($this->conn))->registrarCambio(
                $idUsuario,
                'Rol',
                null,
                (int) $data['id_rol']
            );
            return $idUsuario;
        }
        return false;
    }

    /**
     * Actualizar usuario (si se envía password, se actualiza)
     */
    public function update(int $id, array $data): bool {
        $stmtRol = $this->conn->prepare('SELECT id_rol FROM usuarios WHERE id_usuario = :id');
        $stmtRol->execute([':id' => $id]);
        $rolAnterior = $stmtRol->fetchColumn();
        if ($rolAnterior === false) {
            return false;
        }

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
    $ok = $stmt->execute();
    if ($ok && (int) $rolAnterior !== (int) $data['id_rol']) {
        (new HistorialAsignacionModel($this->conn))->registrarCambio(
            $id,
            'Rol',
            (int) $rolAnterior,
            (int) $data['id_rol']
        );
    }
    return $ok;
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
     * Indica si el usuario tiene informes. Desde P4 las versiones de informe
     * son inmutables, por lo que un usuario con informes no debe eliminarse:
     * debe archivarse para conservar la trazabilidad.
     */
    public function tieneInformes(int $id): bool {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM informes WHERE id_usuario = :id");
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Cambiar el estado de acceso del usuario.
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
    public function contarUsuariosPaginado(string $search = '', string $pendiente = ''): int {
        $sql = "SELECT COUNT(*) as total 
                FROM usuarios u 
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
                WHERE r.nombre_rol != 'Admin'";
        $sql .= $this->condicionPendienteAsignacion($pendiente);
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
    public function listarUsuariosPaginadoGestion(
        string $search = '',
        int $limit = 20,
        int $offset = 0,
        string $pendiente = ''
    ): array {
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
                 LIMIT 1) as area_actual,
                (SELECT p.nombre_proyecto
                 FROM asignaciones_proyecto ap
                 INNER JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
                 WHERE ap.id_usuario = u.id_usuario
                 ORDER BY ap.fecha_asignacion DESC, ap.id_asignacion DESC
                 LIMIT 1) as proyecto_actual
                FROM usuarios u 
                LEFT JOIN roles r ON u.id_rol = r.id_rol 
                WHERE r.nombre_rol != 'Admin'";
        $sql .= $this->condicionPendienteAsignacion($pendiente);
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

    private function condicionPendienteAsignacion(string $pendiente): string
    {
        return match ($pendiente) {
            'area' => " AND NOT EXISTS (
                SELECT 1 FROM usuarios_areas ua WHERE ua.id_usuario = u.id_usuario
            )",
            'cargo' => " AND NOT EXISTS (
                SELECT 1 FROM usuarios_cargos uc
                WHERE uc.id_usuario = u.id_usuario AND uc.estado_cargo = 'Activo'
            )",
            'proyecto' => " AND NOT EXISTS (
                SELECT 1 FROM asignaciones_proyecto ap WHERE ap.id_usuario = u.id_usuario
            )",
            default => '',
        };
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

    // ==================================================================
    // ALTA Y EDICIÓN INTEGRAL (P3)
    // ==================================================================

    public function getConnection(): PDO
    {
        return $this->conn;
    }

    public function actualizarAsignacionRapida(
        int $idUsuario,
        string $tipo,
        int $idAsignacion = 0,
        int $esPrincipal = 1
    ): void {
        $this->conn->beginTransaction();

        try {
            $rol = $this->obtenerNombreRolUsuario($idUsuario);
            if ($rol === null || $rol === 'Admin') {
                throw new \RuntimeException('Colaborador no válido.');
            }

            if ($tipo === 'area') {
                if ($idAsignacion > 0) {
                    (new EmpresaModel($this->conn))->asignarUsuarioAAreaTx(
                        $idUsuario,
                        $idAsignacion,
                        $esPrincipal
                    );
                } else {
                    $stmt = $this->conn->prepare(
                        'SELECT id_area FROM usuarios_areas WHERE id_usuario = :id'
                    );
                    $stmt->execute([':id' => $idUsuario]);
                    $historial = new HistorialAsignacionModel($this->conn);
                    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $idArea) {
                        $historial->registrarCambio(
                            $idUsuario,
                            'Area',
                            (int) $idArea,
                            null
                        );
                    }
                    $stmt = $this->conn->prepare('DELETE FROM usuarios_areas WHERE id_usuario = :id');
                    $stmt->execute([':id' => $idUsuario]);
                }
            } elseif ($tipo === 'cargo') {
                if ($idAsignacion > 0) {
                    (new EmpresaModel($this->conn))->asignarUsuarioACargoTx($idUsuario, $idAsignacion, 'Activo');
                } else {
                    $stmtActual = $this->conn->prepare(
                        "SELECT id_cargo FROM usuarios_cargos
                         WHERE id_usuario = :id AND estado_cargo = 'Activo'"
                    );
                    $stmtActual->execute([':id' => $idUsuario]);
                    $cargoActual = $stmtActual->fetchColumn();
                    $stmt = $this->conn->prepare(
                        "UPDATE usuarios_cargos SET estado_cargo = 'Inactivo'
                         WHERE id_usuario = :id AND estado_cargo = 'Activo'"
                    );
                    $stmt->execute([':id' => $idUsuario]);
                    if ($cargoActual !== false) {
                        (new HistorialAsignacionModel($this->conn))->registrarCambio(
                            $idUsuario,
                            'Cargo',
                            (int) $cargoActual,
                            null
                        );
                    }
                }
            } elseif ($tipo === 'proyecto') {
                $stmt = $this->conn->prepare(
                    'SELECT id_proyecto FROM asignaciones_proyecto WHERE id_usuario = :id'
                );
                $stmt->execute([':id' => $idUsuario]);
                $actuales = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

                $retirar = array_values(array_diff($actuales, $idAsignacion > 0 ? [$idAsignacion] : []));
                $this->validarRetiroProyectosJefe($idUsuario, $rol, $retirar);

                if ($retirar) {
                    $historial = new HistorialAsignacionModel($this->conn);
                    foreach ($retirar as $idProyecto) {
                        $historial->registrarCambio(
                            $idUsuario,
                            'Proyecto',
                            (int) $idProyecto,
                            null
                        );
                    }
                    $marcadores = implode(',', array_fill(0, count($retirar), '?'));
                    $stmt = $this->conn->prepare(
                        "DELETE FROM asignaciones_proyecto
                         WHERE id_usuario = ? AND id_proyecto IN ($marcadores)"
                    );
                    $stmt->execute(array_merge([$idUsuario], $retirar));
                }

                if ($idAsignacion > 0) {
                    (new \App\Models\ProyectoModel($this->conn))
                        ->asignarProyectoAUsuarioTx($idUsuario, $idAsignacion);
                }
            } else {
                throw new \InvalidArgumentException('Tipo de asignación no válido.');
            }

            $this->conn->commit();
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Devuelve el usuario con todas sus asociaciones para el formulario integral.
     */
    public function obtenerIntegral(int $id): ?array
    {
        $usuario = $this->obtenerUsuarioPorId($id);
        if (!$usuario) {
            return null;
        }

        // Nunca devolver credenciales al formulario.
        unset($usuario['password_hash']);

        $stmt = $this->conn->prepare(
            "SELECT uc.id_cargo, c.nombre_cargo, uc.estado_cargo
             FROM usuarios_cargos uc
             INNER JOIN cargos c ON c.id_cargo = uc.id_cargo
             WHERE uc.id_usuario = :id
             ORDER BY CASE WHEN uc.estado_cargo = 'Activo' THEN 0 ELSE 1 END, c.nombre_cargo ASC"
        );
        $stmt->execute([':id' => $id]);
        $cargos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->conn->prepare(
            "SELECT ua.id_area, a.nombre_area, ua.es_principal
             FROM usuarios_areas ua
             INNER JOIN areas_empresa a ON a.id_area = ua.id_area
             WHERE ua.id_usuario = :id
             ORDER BY ua.es_principal DESC, a.nombre_area ASC"
        );
        $stmt->execute([':id' => $id]);
        $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->conn->prepare(
            "SELECT uh.id_usuario_horario, uh.id_tipo_horario, th.nombre,
                    uh.fecha_inicio, uh.fecha_fin, uh.activo
             FROM usuarios_horarios uh
             INNER JOIN tipos_horario th ON th.id_tipo_horario = uh.id_tipo_horario
             WHERE uh.id_usuario = :id
             ORDER BY uh.activo DESC, uh.fecha_inicio DESC"
        );
        $stmt->execute([':id' => $id]);
        $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->conn->prepare(
            "SELECT ap.id_proyecto, p.nombre_proyecto, ap.es_responsable
             FROM asignaciones_proyecto ap
             INNER JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
             WHERE ap.id_usuario = :id
             ORDER BY ap.fecha_asignacion DESC, ap.id_asignacion DESC"
        );
        $stmt->execute([':id' => $id]);
        $proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $usuario['cargos'] = $cargos;
        $usuario['cargo_activo'] = null;
        foreach ($cargos as $cargo) {
            if ($cargo['estado_cargo'] === 'Activo') {
                $usuario['cargo_activo'] = $cargo;
                break;
            }
        }

        $usuario['areas'] = $areas;
        $usuario['area_principal'] = null;
        $usuario['areas_secundarias'] = [];
        foreach ($areas as $area) {
            if ((int) $area['es_principal'] === 1 && $usuario['area_principal'] === null) {
                $usuario['area_principal'] = $area;
            } else {
                $usuario['areas_secundarias'][] = $area;
            }
        }

        $usuario['horarios'] = $horarios;
        $usuario['horario_activo'] = null;
        foreach ($horarios as $horario) {
            if ((int) $horario['activo'] === 1) {
                $usuario['horario_activo'] = $horario;
                break;
            }
        }

        $usuario['proyectos'] = $proyectos;
        $usuario['proyecto_actual'] = $proyectos[0] ?? null;

        return $usuario;
    }

    /**
     * Crea el usuario y todas sus asociaciones en una sola transacción.
     *
     * @throws \Throwable Si falla cualquier paso (rollback completo).
     */
    public function crearConAsignaciones(array $data): int
    {
        $this->conn->beginTransaction();

        try {
            $idUsuario = $this->insertarUsuarioCompleto($data);
            $this->aplicarAsignaciones($idUsuario, $data, true);
            $this->conn->commit();
            return $idUsuario;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Actualiza datos y asociaciones del usuario en una sola transacción.
     * La selección completa de proyectos sincroniza sus asignaciones vigentes.
     *
     * @throws \Throwable Si falla cualquier paso (rollback completo).
     */
    public function actualizarConAsignaciones(int $id, array $data): bool
    {
        $this->conn->beginTransaction();

        try {
            $rolAnterior = $this->obtenerNombreRolUsuario($id);
            $this->actualizarUsuarioCompleto($id, $data);
            $this->aplicarAsignaciones($id, $data, false, $rolAnterior);
            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function insertarUsuarioCompleto(array $data): int
    {
        $sql = "INSERT INTO {$this->table}
                (nombres, apellidos, genero, dni, id_rol, estado, password_hash,
                 telefono, direccion, correo, profesion, foto_perfil)
                VALUES
                (:nombres, :apellidos, :genero, :dni, :id_rol, :estado, :password_hash,
                 :telefono, :direccion, :correo, :profesion, :foto_perfil)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombres', $data['nombres']);
        $stmt->bindValue(':apellidos', $data['apellidos']);
        $stmt->bindValue(':genero', $data['genero'] ?? 'Sin asignar');
        $stmt->bindValue(':dni', $data['dni']);
        $stmt->bindValue(':id_rol', (int) $data['id_rol'], PDO::PARAM_INT);
        $stmt->bindValue(':estado', $data['estado'] ?? 'Activo');
        $stmt->bindValue(':password_hash', password_hash($data['password'], PASSWORD_DEFAULT));
        $stmt->bindValue(':telefono', ($data['telefono'] ?? '') ?: null);
        $stmt->bindValue(':direccion', ($data['direccion'] ?? '') ?: null);
        $stmt->bindValue(':correo', ($data['correo'] ?? '') ?: null);
        $stmt->bindValue(':profesion', ($data['profesion'] ?? '') ?: null);
        $stmt->bindValue(':foto_perfil', ($data['foto_perfil'] ?? '') ?: 'default_user.png');
        $stmt->execute();

        $idUsuario = (int) $this->conn->lastInsertId();
        (new HistorialAsignacionModel($this->conn))->registrarCambio(
            $idUsuario,
            'Rol',
            null,
            (int) $data['id_rol']
        );
        return $idUsuario;
    }

    private function actualizarUsuarioCompleto(int $id, array $data): void
    {
        $stmtRol = $this->conn->prepare('SELECT id_rol FROM usuarios WHERE id_usuario = :id');
        $stmtRol->execute([':id' => $id]);
        $rolAnterior = $stmtRol->fetchColumn();
        if ($rolAnterior === false) {
            throw new \RuntimeException('El usuario que intenta actualizar no existe.');
        }

        $sql = "UPDATE {$this->table}
                SET nombres = :nombres,
                    apellidos = :apellidos,
                    genero = :genero,
                    dni = :dni,
                    id_rol = :id_rol,
                    estado = :estado,
                    telefono = :telefono,
                    direccion = :direccion,
                    correo = :correo,
                    profesion = :profesion,
                    foto_perfil = :foto_perfil";

        if (!empty($data['password'])) {
            $sql .= ", password_hash = :password_hash";
        }

        $sql .= " WHERE id_usuario = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombres', $data['nombres']);
        $stmt->bindValue(':apellidos', $data['apellidos']);
        $stmt->bindValue(':genero', $data['genero'] ?? 'Sin asignar');
        $stmt->bindValue(':dni', $data['dni']);
        $stmt->bindValue(':id_rol', (int) $data['id_rol'], PDO::PARAM_INT);
        $stmt->bindValue(':estado', $data['estado'] ?? 'Activo');
        $stmt->bindValue(':telefono', ($data['telefono'] ?? '') ?: null);
        $stmt->bindValue(':direccion', ($data['direccion'] ?? '') ?: null);
        $stmt->bindValue(':correo', ($data['correo'] ?? '') ?: null);
        $stmt->bindValue(':profesion', ($data['profesion'] ?? '') ?: null);
        $stmt->bindValue(':foto_perfil', ($data['foto_perfil'] ?? '') ?: 'default_user.png');

        if (!empty($data['password'])) {
            $stmt->bindValue(':password_hash', password_hash($data['password'], PASSWORD_DEFAULT));
        }

        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $idRolNuevo = (int) $data['id_rol'];
        if ((int) $rolAnterior !== $idRolNuevo) {
            (new HistorialAsignacionModel($this->conn))->registrarCambio(
                $id,
                'Rol',
                (int) $rolAnterior,
                $idRolNuevo
            );
        }
    }

    private function aplicarAsignaciones(
        int $idUsuario,
        array $data,
        bool $esNuevo,
        ?string $rolAnterior = null
    ): void
    {
        $empresa = new EmpresaModel($this->conn);
        $asistencia = new AsistenciaModel($this->conn);

        // --- Cargo ---
        $idCargo = (int) ($data['id_cargo'] ?? 0);
        if ($idCargo > 0) {
            $empresa->asignarUsuarioACargoTx($idUsuario, $idCargo, 'Activo');
        } elseif (!$esNuevo) {
            $stmtActual = $this->conn->prepare(
                "SELECT id_cargo FROM usuarios_cargos
                 WHERE id_usuario = :id AND estado_cargo = 'Activo'"
            );
            $stmtActual->execute([':id' => $idUsuario]);
            $cargoAnterior = $stmtActual->fetchColumn();
            $stmt = $this->conn->prepare(
                "UPDATE usuarios_cargos SET estado_cargo = 'Inactivo'
                 WHERE id_usuario = :id AND estado_cargo = 'Activo'"
            );
            $stmt->execute([':id' => $idUsuario]);
            if ($cargoAnterior !== false) {
                (new HistorialAsignacionModel($this->conn))->registrarCambio(
                    $idUsuario,
                    'Cargo',
                    (int) $cargoAnterior,
                    null
                );
            }
        }

        // --- Área principal ---
        $idArea = (int) ($data['id_area'] ?? 0);
        if ($idArea > 0) {
            $empresa->asignarUsuarioAAreaTx($idUsuario, $idArea, 1);
        } elseif (!$esNuevo) {
            $stmtActual = $this->conn->prepare(
                'SELECT id_area FROM usuarios_areas
                 WHERE id_usuario = :id AND es_principal = 1'
            );
            $stmtActual->execute([':id' => $idUsuario]);
            $areaAnterior = $stmtActual->fetchColumn();
            $stmt = $this->conn->prepare("UPDATE usuarios_areas SET es_principal = 0 WHERE id_usuario = :id");
            $stmt->execute([':id' => $idUsuario]);
            if ($areaAnterior !== false) {
                (new HistorialAsignacionModel($this->conn))->registrarCambio(
                    $idUsuario,
                    'Area',
                    (int) $areaAnterior,
                    null
                );
            }
        }

        // --- Áreas secundarias ---
        $secundarias = array_map('intval', (array) ($data['areas_secundarias'] ?? []));
        $secundarias = array_values(array_unique(array_filter($secundarias)));
        if ($idArea > 0) {
            $secundarias = array_values(array_diff($secundarias, [$idArea]));
        }

        if (!$esNuevo) {
            $sqlRetiradas = 'SELECT id_area FROM usuarios_areas
                             WHERE id_usuario = :id AND es_principal = 0';
            $paramsRetiradas = [':id' => $idUsuario];
            if (!empty($secundarias)) {
                $marcadoresRetiradas = [];
                foreach ($secundarias as $index => $area) {
                    $key = ':area_' . $index;
                    $marcadoresRetiradas[] = $key;
                    $paramsRetiradas[$key] = $area;
                }
                $sqlRetiradas .= ' AND id_area NOT IN (' . implode(', ', $marcadoresRetiradas) . ')';
            }
            $stmtRetiradas = $this->conn->prepare($sqlRetiradas);
            $stmtRetiradas->execute($paramsRetiradas);
            $historial = new HistorialAsignacionModel($this->conn);
            foreach ($stmtRetiradas->fetchAll(PDO::FETCH_COLUMN) as $idArea) {
                $historial->registrarCambio($idUsuario, 'Area', (int) $idArea, null);
            }

            $sql = "DELETE FROM usuarios_areas WHERE id_usuario = :id AND es_principal = 0";
            $params = [':id' => $idUsuario];
            if (!empty($secundarias)) {
                $placeholders = [];
                foreach ($secundarias as $index => $area) {
                    $key = ':area_' . $index;
                    $placeholders[] = $key;
                    $params[$key] = $area;
                }
                $sql .= " AND id_area NOT IN (" . implode(', ', $placeholders) . ")";
            }
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
        }

        foreach ($secundarias as $areaSecundaria) {
            $empresa->asignarUsuarioAAreaTx($idUsuario, $areaSecundaria, 0);
        }

        // --- Horario ---
        $idHorario = (int) ($data['id_horario'] ?? 0);
        $aplicarHorario = true;
        if (!$esNuevo && $idHorario > 0) {
            $stmt = $this->conn->prepare(
                "SELECT id_tipo_horario FROM usuarios_horarios
                 WHERE id_usuario = :id AND activo = 1
                 ORDER BY fecha_inicio DESC LIMIT 1"
            );
            $stmt->execute([':id' => $idUsuario]);
            $horarioActual = (int) $stmt->fetchColumn();
            if ($horarioActual === $idHorario) {
                $aplicarHorario = false;
            }
        }

        if ($aplicarHorario) {
            if ($idHorario > 0) {
                $asistencia->asignarHorarioProyectoTx($idUsuario, $idHorario, null);
            } elseif (!$esNuevo) {
                $stmt = $this->conn->prepare(
                    "UPDATE usuarios_horarios SET activo = 0, fecha_fin = CURDATE()
                     WHERE id_usuario = :id AND activo = 1"
                );
                $stmt->execute([':id' => $idUsuario]);
            }
        }

        // --- Proyectos ---
        if (array_key_exists('id_proyectos', $data) || array_key_exists('id_proyecto', $data)) {
            $seleccionados = array_key_exists('id_proyectos', $data)
                ? (array) $data['id_proyectos']
                : [(int) ($data['id_proyecto'] ?? 0)];
            $seleccionados = array_values(array_unique(array_filter(
                array_map('intval', $seleccionados),
                static function (int $id): bool {
                    return $id > 0;
                }
            )));

            $stmt = $this->conn->prepare(
                'SELECT id_proyecto FROM asignaciones_proyecto WHERE id_usuario = :id'
            );
            $stmt->execute([':id' => $idUsuario]);
            $actuales = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

            $retirar = array_diff($actuales, $seleccionados);
            $proyectoModel = new \App\Models\ProyectoModel($this->conn);
            foreach ($seleccionados as $idProyecto) {
                $proyectoModel->asignarProyectoAUsuarioTx($idUsuario, $idProyecto);
            }

            $this->validarRetiroProyectosJefe($idUsuario, $rolAnterior, $retirar);

            if ($retirar) {
                $historial = new HistorialAsignacionModel($this->conn);
                foreach ($retirar as $idProyecto) {
                    $historial->registrarCambio(
                        $idUsuario,
                        'Proyecto',
                        (int) $idProyecto,
                        null
                    );
                }
                $marcadores = implode(',', array_fill(0, count($retirar), '?'));
                $stmt = $this->conn->prepare(
                    "DELETE FROM asignaciones_proyecto
                     WHERE id_usuario = ? AND id_proyecto IN ($marcadores)"
                );
                $stmt->execute(array_merge([$idUsuario], array_values($retirar)));
            }
        }
    }

    private function obtenerNombreRolUsuario(int $idUsuario): ?string
    {
        $stmt = $this->conn->prepare(
            'SELECT r.nombre_rol
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.id_usuario = :id_usuario'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        $rol = $stmt->fetchColumn();
        return $rol === false ? null : (string) $rol;
    }

    private function validarRetiroProyectosJefe(int $idUsuario, ?string $rol, array $proyectos): void
    {
        if ($rol !== 'Jefe_Proyectos' || !$proyectos) {
            return;
        }

        $stmtEstadoProyecto = $this->conn->prepare(
            'SELECT estado_proyecto FROM proyectos WHERE id_proyecto = :id_proyecto'
        );
        $stmtOtroJefe = $this->conn->prepare(
            "SELECT 1
             FROM asignaciones_proyecto ap
             JOIN usuarios u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
             JOIN roles r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
             WHERE ap.id_proyecto = :id_proyecto
               AND ap.id_usuario <> :id_usuario
             LIMIT 1"
        );

        foreach ($proyectos as $idProyecto) {
            $idProyecto = (int) $idProyecto;
            if ($idProyecto === \App\Models\ProyectoModel::CENTRAL_OFFICE_PROJECT_ID) {
                continue;
            }

            $stmtEstadoProyecto->execute([':id_proyecto' => $idProyecto]);
            if ($stmtEstadoProyecto->fetchColumn() === 'Finalizado') {
                continue;
            }

            $stmtOtroJefe->execute([
                ':id_proyecto' => $idProyecto,
                ':id_usuario' => $idUsuario,
            ]);
            if (!$stmtOtroJefe->fetchColumn()) {
                throw new \RuntimeException(
                    'Asigne primero un nuevo Jefe de Proyecto antes de retirar al responsable actual.'
                );
            }
        }
    }
}
?>
