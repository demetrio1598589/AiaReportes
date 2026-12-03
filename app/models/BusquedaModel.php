<?php

namespace App\Models;

use Config\Database;
use PDO;

class BusquedaModel
{
    private $conn;

    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->conn = $db;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    public function tiposDisponibles(string $rol): array
    {
        $tipos = [
            'todo' => 'Todo',
            'informes' => 'Informes',
            'justificaciones' => 'Justificaciones',
            'notificaciones' => 'Notificaciones',
        ];

        if (\in_array($rol, ['admin', 'gerente_general', 'administrador_oficina'], true)) {
            $tipos['usuarios'] = 'Usuarios';
        }
        if (\in_array($rol, ['admin', 'gerente_general'], true)) {
            $tipos['proyectos'] = 'Proyectos';
        }

        return $tipos;
    }

    public function buscar(
        string $consulta,
        string $tipo,
        int $idUsuario,
        string $rol,
        int $limite,
        int $offset,
        ?int $idProyectoActual
    ): array {
        $tiposDisponibles = $this->tiposDisponibles($rol);
        $tipos = $tipo === 'todo'
            ? array_values(array_filter(array_keys($tiposDisponibles), static function (string $valor): bool {
                return $valor !== 'todo';
            }))
            : [$tipo];
        $resultados = [];

        foreach ($tipos as $tipoResultado) {
            switch ($tipoResultado) {
                case 'informes':
                    $resultados[$tipoResultado] = $this->buscarInformes(
                        $consulta,
                        $idUsuario,
                        $rol,
                        $limite,
                        $offset
                    );
                    break;
                case 'justificaciones':
                    $resultados[$tipoResultado] = $this->buscarJustificaciones(
                        $consulta,
                        $idUsuario,
                        $rol,
                        $limite,
                        $offset,
                        $idProyectoActual
                    );
                    break;
                case 'notificaciones':
                    $resultados[$tipoResultado] = $this->buscarNotificaciones(
                        $consulta,
                        $idUsuario,
                        $limite,
                        $offset
                    );
                    break;
                case 'usuarios':
                    $resultados[$tipoResultado] = $this->buscarUsuarios($consulta, $limite, $offset);
                    break;
                case 'proyectos':
                    $resultados[$tipoResultado] = $this->buscarProyectos($consulta, $limite, $offset);
                    break;
            }
        }

        return $resultados;
    }

    private function buscarInformes(string $consulta, int $idUsuario, string $rol, int $limite, int $offset): array
    {
        $rolesGlobales = ['admin', 'gerente_general'];
        $rolesRevisores = ['administrador_oficina', 'jefe_proyectos', 'residente_obra'];
        $params = [
            ':term_titulo' => '%' . $consulta . '%',
            ':term_contenido' => '%' . $consulta . '%',
            ':term_proyecto' => '%' . $consulta . '%',
            ':term_autor' => '%' . $consulta . '%',
            ':term_tipo' => '%' . $consulta . '%',
            ':term_estado' => '%' . $consulta . '%',
            ':report_owner' => $idUsuario,
        ];

        if (\in_array($rol, $rolesGlobales, true)) {
            $scope = "(i.id_usuario = :report_owner OR p.estado_proyecto = 'Activo')";
        } elseif (\in_array($rol, $rolesRevisores, true)) {
            $scope = "(
                i.id_usuario = :report_owner
                OR (
                    p.estado_proyecto = 'Activo'
                    AND EXISTS (
                        SELECT 1
                        FROM asignaciones_proyecto ap
                        JOIN usuarios revisor ON revisor.id_usuario = ap.id_usuario
                            AND revisor.estado = 'Activo'
                        JOIN roles rol_revisor ON rol_revisor.id_rol = revisor.id_rol
                        WHERE ap.id_usuario = :report_reviewer
                          AND ap.id_proyecto = i.id_proyecto
                          AND (
                              rol_revisor.nombre_rol IN ('Jefe_Proyectos', 'Administrador_Oficina')
                              OR (
                                  rol_revisor.nombre_rol = 'Residente_Obra'
                                  AND ap.es_responsable = 1
                              )
                          )
                    )
                )
            )";
            $params[':report_reviewer'] = $idUsuario;
        } else {
            $scope = 'i.id_usuario = :report_owner';
        }

        $from = 'FROM informes i
                 JOIN usuarios u ON u.id_usuario = i.id_usuario
                 JOIN proyectos p ON p.id_proyecto = i.id_proyecto';
        $where = '(' . $scope . ')
                  AND (
                      i.titulo_informe LIKE :term_titulo
                      OR i.contenido_html LIKE :term_contenido
                      OR p.nombre_proyecto LIKE :term_proyecto
                      OR CONCAT_WS(" ", u.nombres, u.apellidos) LIKE :term_autor
                      OR i.tipo_informe LIKE :term_tipo
                      OR i.estado_informe LIKE :term_estado
                  )';
        $rows = $this->paginar(
            'SELECT i.id_informe, i.id_usuario, i.titulo_informe, i.tipo_informe,
                    i.estado_informe, i.fecha_informe, i.contenido_html,
                    p.nombre_proyecto, u.nombres, u.apellidos',
            $from,
            $where,
            $params,
            'i.fecha_informe DESC, i.id_informe DESC',
            $limite,
            $offset
        );

        foreach ($rows['items'] as &$row) {
            $esPropietario = (int) $row['id_usuario'] === $idUsuario;
            $tipoInforme = (string) ($row['tipo_informe'] ?? '');
            $row = [
                'titulo' => trim((string) ($row['titulo_informe'] ?? '')) ?: 'Informe ' . strtolower($tipoInforme),
                'resumen' => (string) ($row['contenido_html'] ?? ''),
                'meta' => trim($tipoInforme . ' · ' . (string) $row['estado_informe'] . ' · ' . (string) $row['nombre_proyecto']),
                'fecha' => $row['fecha_informe'] ?? '',
                'ruta' => $esPropietario
                    ? ($tipoInforme === 'Semanal' ? 'informes/informeSemanalImprimir' : 'informes/verInformeDiario')
                    : 'informes/validarInforme',
                'parametros' => ['id' => (int) $row['id_informe']],
            ];
        }
        unset($row);

        return $rows;
    }

    private function buscarJustificaciones(
        string $consulta,
        int $idUsuario,
        string $rol,
        int $limite,
        int $offset,
        ?int $idProyectoActual
    ): array {
        $rolesGlobales = ['admin', 'gerente_general'];
        $rolesCampo = ['jefe_proyectos', 'residente_obra', 'supervisor_campo'];
        $rolesEvaluadores = array_merge($rolesGlobales, ['administrador_oficina'], $rolesCampo);
        $params = [
            ':term_motivo' => '%' . $consulta . '%',
            ':term_nombre' => '%' . $consulta . '%',
            ':term_documento' => '%' . $consulta . '%',
            ':term_proyecto' => '%' . $consulta . '%',
        ];

        if (\in_array($rol, $rolesGlobales, true)) {
            $scope = 'j.id_usuario <> :just_excluded';
            $params[':just_excluded'] = $idUsuario;
        } elseif ($rol === 'administrador_oficina') {
            $scope = '1 = 1';
        } elseif (\in_array($rol, $rolesCampo, true) && $idProyectoActual !== null && $idProyectoActual > 0) {
            $scope = "(
                j.id_usuario = :just_owner
                OR (j.id_usuario <> :just_excluded AND a.id_proyecto = :just_project)
            )";
            $params[':just_owner'] = $idUsuario;
            $params[':just_excluded'] = $idUsuario;
            $params[':just_project'] = $idProyectoActual;
        } elseif (\in_array($rol, $rolesCampo, true)) {
            $scope = 'j.id_usuario = :just_owner';
            $params[':just_owner'] = $idUsuario;
        } else {
            $scope = 'j.id_usuario = :just_owner';
            $params[':just_owner'] = $idUsuario;
        }

        if (!\in_array($rol, $rolesEvaluadores, true)) {
            $scope = 'j.id_usuario = :just_owner';
            $params[':just_owner'] = $idUsuario;
        }

        $from = 'FROM justificaciones_asistencia j
                 JOIN asistencias a ON a.id_asistencia = j.id_asistencia
                 JOIN usuarios u ON u.id_usuario = j.id_usuario
                 LEFT JOIN proyectos p ON p.id_proyecto = a.id_proyecto';
        $where = '(' . $scope . ')
                  AND (
                      j.motivo LIKE :term_motivo
                      OR CONCAT_WS(" ", u.nombres, u.apellidos) LIKE :term_nombre
                      OR u.dni LIKE :term_documento
                      OR p.nombre_proyecto LIKE :term_proyecto
                  )';
        $rows = $this->paginar(
            'SELECT j.id_justificacion, j.id_usuario, j.motivo, j.estado_aprobacion,
                    j.fecha_solicitud, a.fecha AS fecha_falta, a.estado_asistencia AS estado_falta,
                    u.nombres, u.apellidos, p.nombre_proyecto',
            $from,
            $where,
            $params,
            'j.fecha_solicitud DESC, j.id_justificacion DESC',
            $limite,
            $offset
        );

        foreach ($rows['items'] as &$row) {
            $esPropietario = (int) $row['id_usuario'] === $idUsuario;
            $estado = (string) ($row['estado_aprobacion'] ?? '');
            $statusFiltro = $estado === 'Pendiente'
                ? 'Pendientes'
                : ($estado === 'Pospuesto' ? 'En Revisión' : 'Finalizados');
            $parametros = [
                'modo' => $esPropietario ? 'mis' : 'aprobaciones',
            ];
            if (!$esPropietario) {
                $parametros['status'] = $statusFiltro;
            }
            $row = [
                'titulo' => 'Justificación de ' . trim((string) $row['nombres'] . ' ' . (string) $row['apellidos']),
                'resumen' => (string) $row['motivo'],
                'meta' => trim(
                    (string) $row['estado_falta'] . ' · ' . $estado
                    . (!empty($row['nombre_proyecto']) ? ' · ' . $row['nombre_proyecto'] : '')
                ),
                'fecha' => $row['fecha_solicitud'] ?? '',
                'ruta' => 'asistencia/justificarAsistencia',
                'parametros' => $parametros,
                'ancla' => 'justificacion-' . (int) $row['id_justificacion'],
            ];
        }
        unset($row);

        return $rows;
    }

    private function buscarNotificaciones(string $consulta, int $idUsuario, int $limite, int $offset): array
    {
        $from = 'FROM notificacion_informe n';
        $where = 'n.id_destinatario = :notification_user
                  AND (
                      n.asunto LIKE :term_asunto
                      OR n.mensaje LIKE :term_mensaje
                      OR n.tipo LIKE :term_tipo
                  )';
        $rows = $this->paginar(
            "SELECT n.id_notificacion, n.asunto, n.mensaje, n.tipo, n.fecha_creacion",
            $from,
            $where,
            [
                ':notification_user' => $idUsuario,
                ':term_asunto' => '%' . $consulta . '%',
                ':term_mensaje' => '%' . $consulta . '%',
                ':term_tipo' => '%' . $consulta . '%',
            ],
            'n.fecha_creacion DESC, n.id_notificacion DESC',
            $limite,
            $offset
        );

        foreach ($rows['items'] as &$row) {
            $row = [
                'titulo' => trim((string) ($row['asunto'] ?? '')) ?: 'Notificación del sistema',
                'resumen' => (string) ($row['mensaje'] ?? ''),
                'meta' => (string) ($row['tipo'] ?? 'Sistema'),
                'fecha' => $row['fecha_creacion'] ?? '',
                'ruta' => 'notificaciones/abrir',
                'parametros' => ['id' => (int) $row['id_notificacion']],
            ];
        }
        unset($row);

        return $rows;
    }

    private function buscarUsuarios(string $consulta, int $limite, int $offset): array
    {
        $from = 'FROM usuarios u
                 LEFT JOIN roles r ON r.id_rol = u.id_rol';
        $where = "r.nombre_rol <> 'Admin'
                  AND (
                      u.dni LIKE :term_dni
                      OR u.nombres LIKE :term_nombres
                      OR u.apellidos LIKE :term_apellidos
                  )";
        $rows = $this->paginar(
            'SELECT u.id_usuario, u.nombres, u.apellidos, u.dni, u.estado, r.nombre_rol',
            $from,
            $where,
            [
                ':term_dni' => '%' . $consulta . '%',
                ':term_nombres' => '%' . $consulta . '%',
                ':term_apellidos' => '%' . $consulta . '%',
            ],
            'u.apellidos ASC, u.nombres ASC',
            $limite,
            $offset
        );

        foreach ($rows['items'] as &$row) {
            $row = [
                'titulo' => trim((string) $row['nombres'] . ' ' . (string) $row['apellidos']),
                'resumen' => 'DNI: ' . (string) $row['dni'],
                'meta' => trim((string) ($row['nombre_rol'] ?? 'Colaborador') . ' · ' . (string) $row['estado']),
                'fecha' => '',
                'ruta' => 'adminUsuarios/detalleUsuario',
                'parametros' => ['id' => (int) $row['id_usuario']],
            ];
        }
        unset($row);

        return $rows;
    }

    private function buscarProyectos(string $consulta, int $limite, int $offset): array
    {
        $from = 'FROM proyectos p';
        $where = '(p.nombre_proyecto LIKE :term_nombre
                   OR p.ubicacion_nombre LIKE :term_ubicacion
                   OR p.estado_proyecto LIKE :term_estado)';
        $rows = $this->paginar(
            'SELECT p.id_proyecto, p.nombre_proyecto, p.ubicacion_nombre, p.estado_proyecto',
            $from,
            $where,
            [
                ':term_nombre' => '%' . $consulta . '%',
                ':term_ubicacion' => '%' . $consulta . '%',
                ':term_estado' => '%' . $consulta . '%',
            ],
            'p.nombre_proyecto ASC',
            $limite,
            $offset
        );

        foreach ($rows['items'] as &$row) {
            $row = [
                'titulo' => (string) $row['nombre_proyecto'],
                'resumen' => (string) ($row['ubicacion_nombre'] ?? ''),
                'meta' => (string) ($row['estado_proyecto'] ?? ''),
                'fecha' => '',
                'ruta' => 'adminEmpresa/detalleProyecto',
                'parametros' => ['id' => (int) $row['id_proyecto']],
            ];
        }
        unset($row);

        return $rows;
    }

    private function paginar(
        string $select,
        string $from,
        string $where,
        array $params,
        string $orden,
        int $limite,
        int $offset
    ): array {
        $limite = max(1, min(20, $limite));
        $offset = max(0, $offset);

        $stmtTotal = $this->conn->prepare('SELECT COUNT(*) ' . $from . ' WHERE ' . $where);
        $stmtTotal->execute($params);
        $total = (int) $stmtTotal->fetchColumn();

        $stmt = $this->conn->prepare(
            $select . ' ' . $from . ' WHERE ' . $where . ' ORDER BY ' . $orden
            . ' LIMIT ' . $limite . ' OFFSET ' . $offset
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }
}
