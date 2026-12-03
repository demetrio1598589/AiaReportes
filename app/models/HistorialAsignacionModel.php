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
        int $limite = 20,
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

    public function listarUsuariosConUltimoMovimiento(
        string $busqueda = '',
        int $limite = 20,
        int $offset = 0
    ): array {
        [$where, $params] = $this->filtroUsuarios($busqueda);
        $stmt = $this->conn->prepare(
            "SELECT u.id_usuario, CONCAT_WS(' ', u.nombres, u.apellidos) AS usuario_nombre,
                    u.estado, u.fecha_registro, r.nombre_rol,
                    h.tipo_asignacion, h.accion, h.referencia_anterior_nombre,
                    h.referencia_nueva_nombre, h.actor_nombre, h.fecha_evento
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             LEFT JOIN historial_asignaciones_personal h
                ON h.id_historial = (
                    SELECT h2.id_historial
                    FROM historial_asignaciones_personal h2
                    WHERE h2.id_usuario = u.id_usuario
                    ORDER BY h2.fecha_evento DESC, h2.id_historial DESC
                    LIMIT 1
                )"
            . $where
            . ' ORDER BY COALESCE(h.fecha_evento, u.fecha_registro) DESC,
                       u.apellidos, u.nombres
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

    public function contarUsuariosConUltimoMovimiento(string $busqueda = ''): int
    {
        [$where, $params] = $this->filtroUsuarios($busqueda);
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) FROM usuarios u' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function obtenerTrazabilidadUsuario(
        int $idUsuario,
        int $limite = 20,
        int $offset = 0
    ): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT u.id_usuario, u.nombres, u.apellidos, u.estado, u.fecha_registro,
                    r.nombre_rol
             FROM usuarios u
             JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.id_usuario = :id_usuario"
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario) {
            return null;
        }

        $stmt = $this->conn->prepare(
            'SELECT a.id_area, a.nombre_area, ua.es_principal
             FROM usuarios_areas ua
             JOIN areas_empresa a ON a.id_area = ua.id_area
             WHERE ua.id_usuario = :id_usuario
             ORDER BY ua.es_principal DESC, a.nombre_area'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->conn->prepare(
            "SELECT c.id_cargo, c.nombre_cargo, uc.estado_cargo
             FROM usuarios_cargos uc
             JOIN cargos c ON c.id_cargo = uc.id_cargo
             WHERE uc.id_usuario = :id_usuario AND uc.estado_cargo = 'Activo'
             ORDER BY c.nombre_cargo"
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        $cargos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->conn->prepare(
            'SELECT p.id_proyecto, p.nombre_proyecto, ap.fecha_asignacion, ap.es_responsable
             FROM asignaciones_proyecto ap
             JOIN proyectos p ON p.id_proyecto = ap.id_proyecto
             WHERE ap.id_usuario = :id_usuario
             ORDER BY ap.fecha_asignacion DESC, p.nombre_proyecto'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        $proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->conn->prepare(
            'SELECT id_historial, tipo_asignacion, accion,
                    referencia_anterior_nombre, referencia_nueva_nombre,
                    actor_nombre, fecha_evento
             FROM historial_asignaciones_personal
             WHERE id_usuario = :id_usuario
             ORDER BY fecha_evento DESC, id_historial DESC
             LIMIT :limite OFFSET :offset'
        );
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':limite', max(1, min(20, $limite)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return [
            'usuario' => $usuario,
            'asignaciones_actuales' => [
                'areas' => $areas,
                'cargos' => $cargos,
                'proyectos' => $proyectos,
            ],
            'eventos' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    public function contarEventosUsuario(int $idUsuario): int
    {
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*)
             FROM historial_asignaciones_personal
             WHERE id_usuario = :id_usuario'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        return (int) $stmt->fetchColumn();
    }

    public function obtenerTrazabilidadProyecto(int $idProyecto): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT id_proyecto, nombre_proyecto, estado_proyecto
             FROM proyectos WHERE id_proyecto = :id_proyecto'
        );
        $stmt->execute([':id_proyecto' => $idProyecto]);
        $proyecto = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$proyecto) {
            return null;
        }

        $stmt = $this->conn->prepare(
            "SELECT ap.id_usuario, ap.fecha_asignacion,
                    CONCAT_WS(' ', u.nombres, u.apellidos) AS usuario_nombre,
                    u.estado AS estado_usuario, r.nombre_rol
             FROM asignaciones_proyecto ap
             JOIN usuarios u ON u.id_usuario = ap.id_usuario
             JOIN roles r ON r.id_rol = u.id_rol
             WHERE ap.id_proyecto = :id_proyecto"
        );
        $stmt->execute([':id_proyecto' => $idProyecto]);
        $asignacionesActuales = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $asignacion) {
            $asignacionesActuales[(int) $asignacion['id_usuario']] = $asignacion;
        }

        $stmt = $this->conn->prepare(
            "SELECT DISTINCT id_usuario
             FROM historial_asignaciones_personal
             WHERE tipo_asignacion = 'Proyecto'
               AND (id_referencia_anterior = :id_anterior
                    OR id_referencia_nueva = :id_nueva)"
        );
        $stmt->execute([
            ':id_anterior' => $idProyecto,
            ':id_nueva' => $idProyecto,
        ]);
        $idsUsuarios = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $idsUsuarios = array_values(array_unique(array_merge(
            $idsUsuarios,
            array_keys($asignacionesActuales)
        )));

        if (!$idsUsuarios) {
            return ['proyecto' => $proyecto, 'personas' => []];
        }

        $marcadores = implode(',', array_fill(0, \count($idsUsuarios), '?'));
        $stmt = $this->conn->prepare(
            "SELECT id_historial, id_usuario, usuario_nombre, tipo_asignacion, accion,
                    id_referencia_anterior, referencia_anterior_nombre,
                    id_referencia_nueva, referencia_nueva_nombre,
                    actor_nombre, fecha_evento
             FROM historial_asignaciones_personal
             WHERE id_usuario IN ($marcadores)
             ORDER BY id_usuario, fecha_evento, id_historial"
        );
        $stmt->execute($idsUsuarios);
        $historialPorUsuario = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $evento) {
            $id = (int) $evento['id_usuario'];
            $historialPorUsuario[$id][] = $evento;
        }

        $personas = [];
        foreach ($idsUsuarios as $idUsuario) {
            $asignacionActual = $asignacionesActuales[$idUsuario] ?? null;
            $historial = $historialPorUsuario[$idUsuario] ?? [];
            $nombre = $asignacionActual['usuario_nombre'] ?? '';
            if ($nombre === '' && $historial) {
                $nombre = (string) $historial[0]['usuario_nombre'];
            }

            $eventosProyecto = array_values(array_filter(
                $historial,
                static fn(array $evento): bool => $evento['tipo_asignacion'] === 'Proyecto'
                    && (
                        (int) ($evento['id_referencia_anterior'] ?? 0) === $idProyecto
                        || (int) ($evento['id_referencia_nueva'] ?? 0) === $idProyecto
                    )
            ));

            $fechaAsignacionActual = (string) ($asignacionActual['fecha_asignacion'] ?? '');
            $ultimoEventoProyecto = $eventosProyecto ? $eventosProyecto[\count($eventosProyecto) - 1] : null;
            $agregarAsignacionActual = $asignacionActual !== null
                && (
                    $ultimoEventoProyecto === null
                    || (
                        $fechaAsignacionActual !== ''
                        && $fechaAsignacionActual > (string) $ultimoEventoProyecto['fecha_evento']
                    )
                );

            if ($agregarAsignacionActual) {
                $historial[] = [
                    'id_historial' => 0,
                    'id_usuario' => $idUsuario,
                    'usuario_nombre' => $nombre,
                    'tipo_asignacion' => 'Proyecto',
                    'accion' => 'Asignado',
                    'id_referencia_anterior' => null,
                    'referencia_anterior_nombre' => null,
                    'id_referencia_nueva' => $idProyecto,
                    'referencia_nueva_nombre' => $proyecto['nombre_proyecto'],
                    'actor_nombre' => 'Registro de asignación vigente',
                    'fecha_evento' => $fechaAsignacionActual !== '' ? $fechaAsignacionActual : null,
                    'es_registro_actual' => true,
                ];
            }

            usort($historial, static function (array $a, array $b): int {
                return strcmp((string) ($a['fecha_evento'] ?? ''), (string) ($b['fecha_evento'] ?? ''))
                    ?: ((int) $a['id_historial'] <=> (int) $b['id_historial']);
            });

            $estaAsignado = false;
            $eventosVisibles = [];
            $ultimoIngreso = null;
            $ultimoRetiro = null;
            $cambiosInternos = 0;
            foreach ($historial as $evento) {
                if ($evento['tipo_asignacion'] === 'Proyecto') {
                    $idAnterior = $evento['id_referencia_anterior'] === null
                        ? null
                        : (int) $evento['id_referencia_anterior'];
                    $idNuevo = $evento['id_referencia_nueva'] === null
                        ? null
                        : (int) $evento['id_referencia_nueva'];

                    if ($idNuevo === $idProyecto) {
                        $fechaDesconocida = !empty($evento['es_registro_actual'])
                            && empty($evento['fecha_evento']);
                        $estaAsignado = !$fechaDesconocida;
                        $ultimoIngreso = $evento['fecha_evento'];
                        $evento['tipo_movimiento'] = $fechaDesconocida
                            ? 'Asignación vigente (fecha no registrada)'
                            : 'Asignación al proyecto';
                    } elseif ($idAnterior === $idProyecto) {
                        $estaAsignado = false;
                        $ultimoRetiro = $evento['fecha_evento'];
                        $evento['tipo_movimiento'] = 'Retiro del proyecto';
                    } else {
                        continue;
                    }
                    $eventosVisibles[] = $evento;
                    continue;
                }

                if ($estaAsignado && \in_array($evento['tipo_asignacion'], ['Area', 'Cargo', 'Rol'], true)) {
                    $evento['tipo_movimiento'] = 'Cambio interno';
                    $eventosVisibles[] = $evento;
                    $cambiosInternos++;
                }
            }

            if (!$eventosVisibles && $asignacionActual === null) {
                continue;
            }

            usort($eventosVisibles, static function (array $a, array $b): int {
                return strcmp((string) ($b['fecha_evento'] ?? ''), (string) ($a['fecha_evento'] ?? ''))
                    ?: ((int) $b['id_historial'] <=> (int) $a['id_historial']);
            });

            $personas[] = [
                'id_usuario' => $idUsuario,
                'usuario_nombre' => $nombre,
                'nombre_rol' => $asignacionActual['nombre_rol'] ?? null,
                'estado_usuario' => $asignacionActual['estado_usuario'] ?? null,
                'vigente' => $asignacionActual !== null,
                'fecha_ultimo_ingreso' => $ultimoIngreso,
                'fecha_ultimo_retiro' => $ultimoRetiro,
                'cambios_internos' => $cambiosInternos,
                'eventos' => $eventosVisibles,
            ];
        }

        usort($personas, static function (array $a, array $b): int {
            $fechaA = (string) ($a['eventos'][0]['fecha_evento'] ?? '');
            $fechaB = (string) ($b['eventos'][0]['fecha_evento'] ?? '');
            return strcmp($fechaB, $fechaA)
                ?: strcasecmp((string) $a['usuario_nombre'], (string) $b['usuario_nombre']);
        });

        return ['proyecto' => $proyecto, 'personas' => $personas];
    }

    private function filtroUsuarios(string $busqueda): array
    {
        if ($busqueda === '') {
            return ['', []];
        }

        $valor = '%' . $busqueda . '%';
        return [
            ' WHERE CONCAT_WS(\' \', u.nombres, u.apellidos) LIKE :busqueda_nombre
                    OR u.dni LIKE :busqueda_dni',
            [
                ':busqueda_nombre' => $valor,
                ':busqueda_dni' => $valor,
            ],
        ];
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
