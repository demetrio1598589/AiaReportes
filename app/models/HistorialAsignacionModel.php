<?php

namespace App\Models;

use PDO;

class HistorialAsignacionModel
{
    private PDO $conn;

    private const REFERENCIAS = [
        'Area' => ['tabla' => 'areas_empresa', 'id' => 'id_area', 'nombre' => 'nombre_area'],
        'Cargo' => ['tabla' => 'cargos', 'id' => 'id_cargo', 'nombre' => 'nombre_cargo'],
        'Proyecto' => ['tabla' => 'proyectos', 'id' => 'id_proyecto', 'nombre' => 'nombre_proyecto'],
        'Rol' => ['tabla' => 'roles', 'id' => 'id_rol', 'nombre' => 'nombre_rol'],
    ];

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    public function registrarCambio(
        int $idUsuario,
        string $tipo,
        ?int $referenciaAnterior,
        ?int $referenciaNueva
    ): void {
        if (!isset(self::REFERENCIAS[$tipo])) {
            throw new \InvalidArgumentException('Tipo de asignación de historial no válido.');
        }
        if ($referenciaAnterior === $referenciaNueva) {
            return;
        }

        $stmt = $this->conn->prepare(
            "SELECT CONCAT_WS(' ', nombres, apellidos)
             FROM usuarios WHERE id_usuario = :id_usuario"
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        $nombreUsuario = trim((string) $stmt->fetchColumn());
        if ($nombreUsuario === '') {
            $nombreUsuario = 'Usuario #' . $idUsuario;
        }

        [$idActor, $nombreActor] = $this->obtenerActor();
        $accion = $referenciaAnterior === null
            ? 'Asignado'
            : ($referenciaNueva === null ? 'Liberado' : 'Reasignado');

        $stmt = $this->conn->prepare(
            'INSERT INTO historial_asignaciones_personal
                (id_usuario, usuario_nombre, tipo_asignacion, accion,
                 id_referencia_anterior, referencia_anterior_nombre,
                 id_referencia_nueva, referencia_nueva_nombre,
                 id_actor, actor_nombre)
             VALUES
                (:id_usuario, :usuario_nombre, :tipo, :accion,
                 :id_anterior, :nombre_anterior, :id_nuevo, :nombre_nuevo,
                 :id_actor, :actor_nombre)'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':usuario_nombre' => $nombreUsuario,
            ':tipo' => $tipo,
            ':accion' => $accion,
            ':id_anterior' => $referenciaAnterior,
            ':nombre_anterior' => $this->nombreReferencia($tipo, $referenciaAnterior),
            ':id_nuevo' => $referenciaNueva,
            ':nombre_nuevo' => $this->nombreReferencia($tipo, $referenciaNueva),
            ':id_actor' => $idActor,
            ':actor_nombre' => $nombreActor,
        ]);
    }

    public function listar(
        string $tipo = '',
        string $busqueda = '',
        int $limite = 50,
        int $offset = 0
    ): array {
        [$where, $params] = $this->filtros($tipo, $busqueda);
        $stmt = $this->conn->prepare(
            'SELECT id_historial, id_usuario, usuario_nombre, tipo_asignacion, accion,
                    referencia_anterior_nombre, referencia_nueva_nombre,
                    actor_nombre, fecha_evento
             FROM historial_asignaciones_personal'
            . $where
            . ' ORDER BY fecha_evento DESC, id_historial DESC
                LIMIT :limite OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contar(string $tipo = '', string $busqueda = ''): int
    {
        [$where, $params] = $this->filtros($tipo, $busqueda);
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) FROM historial_asignaciones_personal' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function filtros(string $tipo, string $busqueda): array
    {
        $conditions = [];
        $params = [];

        if (isset(self::REFERENCIAS[$tipo])) {
            $conditions[] = 'tipo_asignacion = :tipo';
            $params[':tipo'] = $tipo;
        }
        if ($busqueda !== '') {
            $conditions[] = '(usuario_nombre LIKE :busqueda_usuario
                OR actor_nombre LIKE :busqueda_actor
                OR referencia_anterior_nombre LIKE :busqueda_anterior
                OR referencia_nueva_nombre LIKE :busqueda_nueva)';
            $valorBusqueda = '%' . $busqueda . '%';
            $params[':busqueda_usuario'] = $valorBusqueda;
            $params[':busqueda_actor'] = $valorBusqueda;
            $params[':busqueda_anterior'] = $valorBusqueda;
            $params[':busqueda_nueva'] = $valorBusqueda;
        }

        return [$conditions ? ' WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    private function nombreReferencia(string $tipo, ?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        $referencia = self::REFERENCIAS[$tipo];
        $stmt = $this->conn->prepare(
            'SELECT ' . $referencia['nombre']
            . ' FROM ' . $referencia['tabla']
            . ' WHERE ' . $referencia['id'] . ' = :id'
        );
        $stmt->execute([':id' => $id]);
        $nombre = $stmt->fetchColumn();
        return $nombre === false ? 'Registro #' . $id : (string) $nombre;
    }

    private function obtenerActor(): array
    {
        $session = $_SESSION ?? [];
        $usuario = \is_array($session['user'] ?? null) ? $session['user'] : [];
        $idActor = (int) ($session['id_usuario'] ?? $usuario['id_usuario'] ?? 0);
        $nombreActor = trim((string) ($usuario['nombres'] ?? '') . ' ' . (string) ($usuario['apellidos'] ?? ''));

        if ($idActor > 0 && $nombreActor === '') {
            $stmt = $this->conn->prepare(
                "SELECT CONCAT_WS(' ', nombres, apellidos)
                 FROM usuarios WHERE id_usuario = :id_usuario"
            );
            $stmt->execute([':id_usuario' => $idActor]);
            $nombreActor = trim((string) $stmt->fetchColumn());
        }

        return [$idActor > 0 ? $idActor : null, $nombreActor !== '' ? $nombreActor : 'Sistema'];
    }
}
