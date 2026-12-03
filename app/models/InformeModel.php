<?php
namespace App\Models;

use Config\Database;
use PDO;

class InformeModel
{
    private $conn;
    private $table = 'informes';

    public function __construct(?PDO $db = null)
    {
        date_default_timezone_set('America/Lima');
        $this->conn = $db ?: (new Database())->getConnection();
    }

    public function obtenerInformePorFecha($usuario_id, $fecha, ?int $idProyecto = null)
    {
        $sql = "SELECT * FROM informes 
                WHERE id_usuario = :id 
                AND fecha_informe = :fecha 
                AND tipo_informe = 'Diario'
                ";
        $params = ['id' => $usuario_id, 'fecha' => $fecha];
        if ($idProyecto !== null) {
            $sql .= " AND id_proyecto = :proyecto";
            $params['proyecto'] = $idProyecto;
        }
        $sql .= ' ORDER BY id_informe DESC LIMIT 1';

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crearInforme($usuario_id, $asistencia_id, $proyecto_id, $fecha = null)
    {
        $fecha = $fecha ?: date('Y-m-d');
        $sql = "INSERT INTO informes 
            (id_usuario, id_asistencia, id_proyecto, fecha_informe, estado_informe)
            VALUES (:usuario, :asistencia, :proyecto, :fecha, 'Borrador')";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'usuario' => $usuario_id,
            'asistencia' => $asistencia_id,
            'proyecto' => $proyecto_id,
            'fecha' => $fecha
        ]);

        return $this->conn->lastInsertId();
    }

    public function actualizarInforme($id, $datos)
    {
        // El título es opcional: solo se actualiza si el formulario lo envía.
        if (array_key_exists('titulo', $datos)) {
            $sql = "UPDATE informes 
                    SET titulo_informe = :titulo,
                        estado_informe = :estado
                    WHERE id_informe = :id";

            return $this->conn->prepare($sql)->execute([
                'titulo' => $datos['titulo'],
                'estado' => $datos['estado'],
                'id' => $id
            ]);
        }

        $sql = "UPDATE informes SET estado_informe = :estado WHERE id_informe = :id";
        return $this->conn->prepare($sql)->execute([
            'estado' => $datos['estado'],
            'id' => $id
        ]);
    }

    /**
     * Guarda el contenido HTML ya sanitizado del editor WYSIWYG.
     * Un guardado normal no crea versiones ni modifica el hash de la última versión.
     */
    public function actualizarContenidoHtml($id, $html)
    {
        $sql = "UPDATE informes
                SET contenido_html = :html,
                    contenido_actualizado_en = NOW()
                WHERE id_informe = :id";
        return $this->conn->prepare($sql)->execute([
            'html' => $html,
            'id' => $id
        ]);
    }

    // --- DETALLES DE INFORME ---

    public function obtenerDetalles($informe_id)
    {
        $sql = "SELECT * FROM informe_detalles WHERE id_informe = :id ORDER BY orden ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $informe_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function guardarDetalle($id_informe, $titulo, $descripcion, $orden, $descripcionEsHtml = 0)
    {
        $sql = "INSERT INTO informe_detalles
                    (id_informe, titulo_actividad, descripcion_actividad, descripcion_es_html, orden)
                VALUES (:informe, :titulo, :descripcion, :descripcion_html, :orden)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'informe' => $id_informe,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'descripcion_html' => $descripcionEsHtml ? 1 : 0,
            'orden' => $orden
        ]);
        return $this->conn->lastInsertId();
    }

    public function actualizarDetalle($id_detalle, $titulo, $descripcion, $orden, $descripcionEsHtml = 0)
    {
        $sql = "UPDATE informe_detalles 
                SET titulo_actividad = :titulo, descripcion_actividad = :descripcion,
                    descripcion_es_html = :descripcion_html, orden = :orden 
                WHERE id_detalle = :id";
        return $this->conn->prepare($sql)->execute([
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'descripcion_html' => $descripcionEsHtml ? 1 : 0,
            'orden' => $orden,
            'id' => $id_detalle
        ]);
    }

    public function eliminarDetallesNoPresentes($id_informe, $ids_presentes)
    {
        // 1. Identificar qué detalles se van a borrar
        if (empty($ids_presentes)) {
            $sqlIdentificar = "SELECT id_detalle FROM informe_detalles WHERE id_informe = ?";
            $stmt = $this->conn->prepare($sqlIdentificar);
            $stmt->execute([$id_informe]);
        } else {
            $in = str_repeat('?,', count($ids_presentes) - 1) . '?';
            $sqlIdentificar = "SELECT id_detalle FROM informe_detalles WHERE id_informe = ? AND id_detalle NOT IN ($in)";
            $params = array_merge([$id_informe], $ids_presentes);
            $stmt = $this->conn->prepare($sqlIdentificar);
            $stmt->execute($params);
        }

        $detallesABorrar = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Por cada detalle a borrar, eliminar sus fotos físicamente
        foreach ($detallesABorrar as $det) {
            $fotos = $this->obtenerFotosPorDetalle($det['id_detalle']);
            foreach ($fotos as $foto) {
                $this->eliminarFoto($foto['id_foto']); // Este método ya borra el archivo físico
            }
        }

        // 3. Ahora sí, borrar los detalles de la BD
        if (empty($ids_presentes)) {
            $sql = "DELETE FROM informe_detalles WHERE id_informe = ?";
            return $this->conn->prepare($sql)->execute([$id_informe]);
        } else {
            $sql = "DELETE FROM informe_detalles WHERE id_informe = ? AND id_detalle NOT IN ($in)";
            return $this->conn->prepare($sql)->execute($params);
        }
    }

    // --- FOTOS DE INFORME ---

    public function guardarFoto($id_detalle, $ruta, $comentario)
    {
        $sql = "INSERT INTO informe_fotos 
                (id_detalle, ruta_archivo, comentario) 
                VALUES (?, ?, ?)";
        return $this->conn->prepare($sql)->execute([$id_detalle, $ruta, $comentario]);
    }

    public function eliminarFoto($id_foto)
    {
        // Primero obtener la ruta del archivo
        $sql = "SELECT ruta_archivo FROM informe_fotos WHERE id_foto = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id_foto]);
        $foto = $stmt->fetch(PDO::FETCH_ASSOC);

        // Eliminar el archivo físico si existe
        if ($foto && !empty($foto['ruta_archivo'])) {
            $ruta_completa = __DIR__ . "/../../public/Uploads/informes/" . $foto['ruta_archivo'];
            if (file_exists($ruta_completa)) {
                unlink($ruta_completa);
            }
        }

        // Eliminar el registro de la base de datos
        $sql = "DELETE FROM informe_fotos WHERE id_foto = ?";
        return $this->conn->prepare($sql)->execute([$id_foto]);
    }

    public function actualizarComentarioFoto($id_foto, $comentario)
    {
        $sql = "UPDATE informe_fotos SET comentario = ? WHERE id_foto = ?";
        return $this->conn->prepare($sql)->execute([$comentario, $id_foto]);
    }

    public function obtenerFotosPorDetalle($id_detalle)
    {
        $sql = "SELECT * FROM informe_fotos WHERE id_detalle = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id_detalle]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerInformesSemana($usuario_id, ?int $idProyecto = null)
    {
        $sql = "SELECT id_informe, fecha_informe, estado_informe 
                FROM informes 
                WHERE id_usuario = :id 
                AND (tipo_informe = 'Diario' OR tipo_informe IS NULL)
                AND YEARWEEK(fecha_informe, 1) = YEARWEEK(CURDATE(), 1)";
        $params = ['id' => $usuario_id];
        if ($idProyecto !== null) {
            $sql .= ' AND id_proyecto = :proyecto';
            $params['proyecto'] = $idProyecto;
        }
        $sql .= ' ORDER BY fecha_informe ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crearInformeRetroactivo($usuario_id, $asistencia_id, $proyecto_id, $fecha)
    {
        $sql = "INSERT INTO informes 
            (id_usuario, id_asistencia, id_proyecto, fecha_informe, estado_informe)
            VALUES (:usuario, :asistencia, :proyecto, :fecha, 'Borrador')";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'usuario' => $usuario_id,
            'asistencia' => $asistencia_id,
            'proyecto' => $proyecto_id,
            'fecha' => $fecha
        ]);

        return $this->conn->lastInsertId();
    }

    /**
     * Devuelve el id de asistencia del usuario en la fecha indicada, o null.
     */
    public function obtenerAsistenciaPorFecha($usuario_id, $fecha, ?int $idProyecto = null)
    {
        $sql = "SELECT id_asistencia FROM asistencias WHERE id_usuario = ? AND fecha = ?";
        $params = [$usuario_id, $fecha];
        if ($idProyecto !== null) {
            $sql .= ' AND id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    /**
     * Devuelve la asistencia del usuario en la fecha indicada con su proyecto,
     * o null si no existe.
     */
    public function obtenerDatosAsistenciaPorFecha($usuario_id, $fecha, ?int $idProyecto = null)
    {
        $sql = "SELECT id_asistencia, id_proyecto FROM asistencias
                WHERE id_usuario = ? AND fecha = ?";
        $params = [$usuario_id, $fecha];
        if ($idProyecto !== null) {
            $sql .= ' AND id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    /**
     * Devuelve el id del informe diario del usuario en la fecha indicada, o null.
     */
    public function obtenerInformeDiarioId($usuario_id, $fecha, ?int $idProyecto = null)
    {
        $sql = "SELECT id_informe FROM informes
                WHERE id_usuario = ? AND fecha_informe = ? AND tipo_informe = 'Diario'";
        $params = [$usuario_id, $fecha];
        if ($idProyecto !== null) {
            $sql .= ' AND id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $sql .= ' ORDER BY id_informe DESC LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    /**
     * Crea el informe diario de un día sin asistencia y registra la auditoría
     * de quién lo generó y por qué.
     */
    public function crearInformeSinAsistencia($usuario_id, $proyecto_id, $fecha, $motivo, $id_generador)
    {
        $sql = "INSERT INTO informes
                    (id_usuario, id_asistencia, id_proyecto, fecha_informe, estado_informe,
                     origen_informe, generado_sin_asistencia, motivo_generacion,
                     id_usuario_generador, fecha_generacion)
                VALUES
                    (:usuario, NULL, :proyecto, :fecha, 'Borrador',
                     'Sin Asistencia', 1, :motivo, :generador, NOW())";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'usuario' => $usuario_id,
            'proyecto' => $proyecto_id,
            'fecha' => $fecha,
            'motivo' => $motivo,
            'generador' => $id_generador,
        ]);

        return (int) $this->conn->lastInsertId();
    }

    public function existeProyecto($id_proyecto)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM proyectos WHERE id_proyecto = ? LIMIT 1");
        $stmt->execute([$id_proyecto]);

        return (bool) $stmt->fetchColumn();
    }

    public function existeUsuario($id_usuario)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM usuarios WHERE id_usuario = ? LIMIT 1");
        $stmt->execute([$id_usuario]);

        return (bool) $stmt->fetchColumn();
    }


    public function obtenerAsistenciasEInformes($usuario_id)
    {
        // Obtenemos todas las asistencias y sus informes asociados (si existen)
        $sql = "SELECT a.id_asistencia, a.fecha, a.id_proyecto, i.id_informe, i.estado_informe, i.titulo_informe 
                FROM asistencias a
                LEFT JOIN informes i ON a.id_asistencia = i.id_asistencia
                WHERE a.id_usuario = :id
                ORDER BY a.fecha DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $usuario_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crearJustificacion($informe_id, $usuario_id, $motivo, $ruta_archivo = null)
    {
        $sql = "INSERT INTO justificaciones_informes (id_informe, id_usuario, motivo, evidencia_ruta) 
                VALUES (:informe, :usuario, :motivo, :ruta)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'informe' => $informe_id,
            'usuario' => $usuario_id,
            'motivo' => $motivo,
            'ruta' => $ruta_archivo
        ]);
    }

    public function obtenerDetallesSemana($usuario_id)
    {
        // Busca informes diarios del lunes al domingo de la semana actual
        $sql = "SELECT i.fecha_informe, id.titulo_actividad, id.descripcion_actividad 
                FROM informes i
                JOIN informe_detalles id ON i.id_informe = id.id_informe
                WHERE i.id_usuario = :id 
                AND i.tipo_informe = 'Diario'
                AND YEARWEEK(i.fecha_informe, 1) = YEARWEEK(CURDATE(), 1)
                ORDER BY i.fecha_informe ASC, id.orden ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $usuario_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerTextoInforme($id_informe)
    {
        $sql = "SELECT * FROM informe_textos WHERE id_informe = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id_informe]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function guardarTextoInforme($id_informe, $data)
    {
        $sql = "INSERT INTO informe_textos (id_informe, introduccion, conclusiones, recomendaciones) 
                VALUES (:id, :intro, :concl, :recom)
                ON DUPLICATE KEY UPDATE 
                introduccion = :intro, conclusiones = :concl, recomendaciones = :recom";
        return $this->conn->prepare($sql)->execute([
            'id' => $id_informe,
            'intro' => $data['introduccion'],
            'concl' => $data['conclusiones'],
            'recom' => $data['recomendaciones']
        ]);
    }
    // --- ESTADOS Y VALIDACION DE INFORMES ---

    /**
     * Resumen semanal por proyecto, incluyendo la prioridad de la cola de revisión.
     *
     * @param array<int, int|string> $proyectoIds
     * @return array<int, array<string, mixed>>
     */
    public function obtenerResumenSemanalesPorProyecto(array $proyectoIds, ?string $hoy = null): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $proyectoIds),
            static function (int $id): bool {
                return $id > 0;
            }
        )));
        if (empty($ids)) {
            return [];
        }

        $marcadores = [];
        $params = [];
        foreach ($ids as $indice => $idProyecto) {
            $marcador = ':proyecto_' . $indice;
            $marcadores[] = $marcador;
            $params[$marcador] = $idProyecto;
        }

        $hoy = $hoy ?: date('Y-m-d');
        $fechaEnvio = 'DATE(COALESCE(envios.fecha_envio, i.fecha_envio, i.fecha_informe))';
        $pendienteRevision = "i.estado_informe IN ('Enviado', 'En Revision')";
        $sql = "SELECT i.id_proyecto,
                       COUNT(*) AS total,
                       SUM(i.estado_informe = 'Borrador') AS borradores,
                       SUM(i.estado_informe IN ('Enviado', 'En Revision')) AS en_revision,
                       SUM(i.estado_informe = 'Observado') AS observados,
                       SUM(i.estado_informe = 'En Correccion') AS en_correccion,
                       SUM(i.estado_informe = 'Aprobado') AS aprobados,
                       SUM(i.estado_informe = 'Archivado') AS archivados,
                       SUM(CASE WHEN {$pendienteRevision}
                                  AND (YEARWEEK(:hoy_muy_semana, 3) > YEARWEEK({$fechaEnvio}, 3)
                                       OR DATEDIFF(:hoy_muy_dias, {$fechaEnvio}) >= 7)
                                THEN 1 ELSE 0 END) AS muy_urgentes,
                       SUM(CASE WHEN {$pendienteRevision}
                                  AND YEARWEEK(:hoy_medio_semana, 3) <= YEARWEEK({$fechaEnvio}, 3)
                                  AND DATEDIFF(:hoy_medio_dias, {$fechaEnvio}) >= 4
                                THEN 1 ELSE 0 END) AS urgencia_media,
                       SUM(CASE WHEN {$pendienteRevision}
                                  AND YEARWEEK(:hoy_normal_semana, 3) <= YEARWEEK({$fechaEnvio}, 3)
                                  AND DATEDIFF(:hoy_normal_dias, {$fechaEnvio}) < 4
                                THEN 1 ELSE 0 END) AS normales,
                       MIN(CASE WHEN {$pendienteRevision} THEN {$fechaEnvio} ELSE NULL END) AS fecha_pendiente_mas_antigua
                FROM informes i
                LEFT JOIN (
                    SELECT id_informe, MAX(fecha_cambio) AS fecha_envio
                    FROM informe_historial_estados
                    WHERE estado_nuevo = 'Enviado'
                    GROUP BY id_informe
                ) envios ON envios.id_informe = i.id_informe
                WHERE i.tipo_informe = 'Semanal'
                  AND i.id_proyecto IN (" . implode(', ', $marcadores) . ")
                GROUP BY i.id_proyecto
                ORDER BY i.id_proyecto";

        foreach (['hoy_muy_semana', 'hoy_muy_dias', 'hoy_medio_semana', 'hoy_medio_dias', 'hoy_normal_semana', 'hoy_normal_dias'] as $parametroFecha) {
            $params[':' . $parametroFecha] = $hoy;
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $resumenes = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $resumen) {
            $resumenes[(int) $resumen['id_proyecto']] = $resumen;
        }

        return $resumenes;
    }

    public function obtenerInformesPorEstado($estados, $proyecto_id = null, $search = null, $limit = 20, $offset = 0, $tipo = null, $usuario_id = null)
    {
        $in = is_array($estados) ? implode("','", $estados) : $estados;
        $sql = "SELECT i.*, u.nombres, u.apellidos, u.dni, p.nombre_proyecto,
                       COALESCE(envios.fecha_envio, i.fecha_envio, i.fecha_informe) AS fecha_envio_revision
                FROM informes i
                JOIN usuarios u ON i.id_usuario = u.id_usuario
                JOIN proyectos p ON i.id_proyecto = p.id_proyecto
                LEFT JOIN (
                    SELECT id_informe, MAX(fecha_cambio) AS fecha_envio
                    FROM informe_historial_estados
                    WHERE estado_nuevo = 'Enviado'
                    GROUP BY id_informe
                ) envios ON envios.id_informe = i.id_informe
                WHERE i.estado_informe IN ('$in')";

        $params = [];
        if (is_array($proyecto_id)) {
            $proyectoIds = array_values(array_unique(array_filter(
                array_map('intval', $proyecto_id),
                static function (int $id): bool {
                    return $id > 0;
                }
            )));
            if (empty($proyectoIds)) {
                return [];
            }

            $marcadores = [];
            foreach ($proyectoIds as $indice => $idProyecto) {
                $marcador = ':proyecto_id_' . $indice;
                $marcadores[] = $marcador;
                $params[$marcador] = $idProyecto;
            }
            $sql .= ' AND i.id_proyecto IN (' . implode(', ', $marcadores) . ')';
        } elseif ($proyecto_id) {
            $sql .= " AND i.id_proyecto = :proyecto_id";
            $params['proyecto_id'] = $proyecto_id;
        }

        if ($search) {
            $sql .= " AND (u.nombres LIKE :search OR u.apellidos LIKE :search OR u.dni LIKE :search)";
            $params['search'] = "%$search%";
        }

        if ($usuario_id) {
            $sql .= " AND i.id_usuario = :id_usuario";
            $params['id_usuario'] = (int) $usuario_id;
        }

        if ($tipo === 'Diario' || $tipo === 'Semanal') {
            $sql .= " AND i.tipo_informe = :tipo";
            $params['tipo'] = $tipo;
        }

        if ($tipo === 'Semanal') {
            $sql .= " ORDER BY
                        CASE
                            WHEN YEARWEEK(CURDATE(), 3) > YEARWEEK(DATE(fecha_envio_revision), 3)
                                 OR DATEDIFF(CURDATE(), DATE(fecha_envio_revision)) >= 7 THEN 0
                            WHEN DATEDIFF(CURDATE(), DATE(fecha_envio_revision)) >= 4 THEN 1
                            ELSE 2
                        END ASC,
                        fecha_envio_revision ASC,
                        i.fecha_informe DESC";
        } else {
            $sql .= " ORDER BY i.fecha_informe DESC";
        }
        $sql .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarInformesPorEstado($estados, $proyecto_id = null, $search = null, $tipo = null, $usuario_id = null)
    {
        $in = is_array($estados) ? implode("','", $estados) : $estados;
        $sql = "SELECT COUNT(*)
                FROM informes i
                JOIN usuarios u ON i.id_usuario = u.id_usuario
                WHERE i.estado_informe IN ('$in')";

        $params = [];
        if (is_array($proyecto_id)) {
            $proyectoIds = array_values(array_unique(array_filter(
                array_map('intval', $proyecto_id),
                static function (int $id): bool {
                    return $id > 0;
                }
            )));
            if (empty($proyectoIds)) {
                return 0;
            }

            $marcadores = [];
            foreach ($proyectoIds as $indice => $idProyecto) {
                $marcador = ':proyecto_id_' . $indice;
                $marcadores[] = $marcador;
                $params[$marcador] = $idProyecto;
            }
            $sql .= ' AND i.id_proyecto IN (' . implode(', ', $marcadores) . ')';
        } elseif ($proyecto_id) {
            $sql .= " AND i.id_proyecto = :proyecto_id";
            $params['proyecto_id'] = $proyecto_id;
        }

        if ($search) {
            $sql .= " AND (u.nombres LIKE :search OR u.apellidos LIKE :search OR u.dni LIKE :search)";
            $params['search'] = "%$search%";
        }

        if ($usuario_id) {
            $sql .= " AND i.id_usuario = :id_usuario";
            $params['id_usuario'] = (int) $usuario_id;
        }

        if ($tipo === 'Diario' || $tipo === 'Semanal') {
            $sql .= " AND i.tipo_informe = :tipo";
            $params['tipo'] = $tipo;
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public function cambiarEstadoInforme($id_informe, $estado)
    {
        $sql = "UPDATE informes SET estado_informe = :estado WHERE id_informe = :id";
        return $this->conn->prepare($sql)->execute(['estado' => $estado, 'id' => $id_informe]);
    }

    public function obtenerEstadoInforme($id_informe)
    {
        $stmt = $this->conn->prepare("SELECT estado_informe FROM informes WHERE id_informe = :id LIMIT 1");
        $stmt->execute(['id' => $id_informe]);
        $estado = $stmt->fetchColumn();
        return $estado !== false ? (string) $estado : null;
    }

    // --- CORRECCIONES ---

    /**
     * Informes diarios que requieren trabajo del autor.
     *
     * Incluye dos grupos:
     * - correccion: informes revisados por un revisor (Observado) o devueltos
     *   (En Correccion), además de los diarios de una semana observada.
     * - faltante: días con asistencia y sin informe diario.
     */
    public function obtenerDiariosFaltantesOCorrecion($usuario_id)
    {
        $sql = "
            SELECT i.fecha_informe AS fecha_target,
                   CASE
                       WHEN i.estado_informe = 'Observado' THEN 'Revisado con observaciones'
                       WHEN i.estado_informe = 'En Correccion' THEN 'Devuelto para corrección'
                       ELSE 'Semanal observado'
                   END AS motivo,
                   i.id_proyecto, i.id_asistencia, i.id_informe,
                   i.estado_informe AS estado, 'Diario' AS tipo,
                   GREATEST(
                       (SELECT COUNT(*) FROM informe_observaciones o
                         WHERE o.id_informe = i.id_informe
                           AND o.estado_observacion IN ('Pendiente', 'En Proceso')),
                       COALESCE(sem.observaciones_abiertas, 0)
                   ) AS observaciones_abiertas,
                   COALESCE(
                       (SELECT o.observacion FROM informe_observaciones o
                         WHERE o.id_informe = i.id_informe
                           AND o.estado_observacion IN ('Pendiente', 'En Proceso')
                         ORDER BY o.id_observacion DESC LIMIT 1),
                       (SELECT o.observacion FROM informe_observaciones o
                         WHERE o.id_informe = sem.id_informe
                           AND o.estado_observacion IN ('Pendiente', 'En Proceso')
                         ORDER BY o.id_observacion DESC LIMIT 1)
                   ) AS ultima_observacion,
                   COALESCE(i.fecha_ultima_revision, sem.fecha_ultima_revision) AS fecha_revision,
                   'correccion' AS categoria
            FROM informes i
            LEFT JOIN informes sem ON sem.id_informe = (
                SELECT MAX(s.id_informe) FROM informes s
                WHERE s.id_usuario = i.id_usuario
                  AND s.tipo_informe = 'Semanal'
                  AND YEARWEEK(s.fecha_informe, 1) = YEARWEEK(i.fecha_informe, 1)
            )
            WHERE i.id_usuario = :id
              AND i.tipo_informe = 'Diario'
              AND (
                  i.estado_informe IN ('En Correccion', 'Observado')
                  OR i.observaciones_abiertas > 0
                  OR (sem.id_informe IS NOT NULL
                      AND (sem.estado_informe IN ('En Correccion', 'Observado')
                           OR sem.observaciones_abiertas > 0))
              )

            UNION ALL

            SELECT a.fecha AS fecha_target, 'Faltante' AS motivo, a.id_proyecto, a.id_asistencia,
                   NULL AS id_informe, 'Falta Crear' AS estado, 'Diario' AS tipo,
                   0 AS observaciones_abiertas, NULL AS ultima_observacion,
                   NULL AS fecha_revision, 'faltante' AS categoria
            FROM asistencias a
            LEFT JOIN informes i ON a.fecha = i.fecha_informe
                  AND i.id_usuario = a.id_usuario AND i.tipo_informe = 'Diario'
            WHERE a.id_usuario = :id AND i.id_informe IS NULL
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $usuario_id]);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->ordenarCorrecciones($filas);
    }

    public function obtenerSemanalesFaltantesOCorrecion($usuario_id)
    {
        $sql = "
            SELECT i.fecha_informe AS fecha_target,
                   CASE
                       WHEN i.estado_informe = 'Observado' THEN 'Revisado con observaciones'
                       WHEN i.estado_informe = 'En Correccion' THEN 'Devuelto para corrección'
                       ELSE 'Requiere corrección'
                   END AS motivo,
                   i.id_informe, i.estado_informe AS estado, 'Semanal' AS tipo,
                   GREATEST(i.observaciones_abiertas, (
                       SELECT COUNT(*) FROM informe_observaciones o
                        WHERE o.id_informe = i.id_informe
                          AND o.estado_observacion IN ('Pendiente', 'En Proceso')
                   )) AS observaciones_abiertas,
                   (SELECT o.observacion FROM informe_observaciones o
                     WHERE o.id_informe = i.id_informe
                       AND o.estado_observacion IN ('Pendiente', 'En Proceso')
                     ORDER BY o.id_observacion DESC LIMIT 1) AS ultima_observacion,
                   i.fecha_ultima_revision AS fecha_revision,
                   'correccion' AS categoria
            FROM informes i
            WHERE i.id_usuario = :id
              AND i.tipo_informe = 'Semanal'
              AND (i.estado_informe IN ('En Correccion', 'Observado') OR i.observaciones_abiertas > 0)

            UNION ALL

            SELECT DISTINCT DATE_ADD(i_dia.fecha_informe, INTERVAL (6 - WEEKDAY(i_dia.fecha_informe)) DAY) AS fecha_target,
                   'Faltante' AS motivo, NULL AS id_informe, 'Falta Crear' AS estado, 'Semanal' AS tipo,
                   0 AS observaciones_abiertas, NULL AS ultima_observacion,
                   NULL AS fecha_revision, 'faltante' AS categoria
            FROM informes i_dia
            LEFT JOIN informes i_sem ON i_sem.id_usuario = i_dia.id_usuario
                  AND i_sem.tipo_informe = 'Semanal'
                  AND YEARWEEK(i_sem.fecha_informe, 1) = YEARWEEK(i_dia.fecha_informe, 1)
            WHERE i_dia.id_usuario = :id
                  AND i_dia.tipo_informe = 'Diario'
                  AND i_sem.id_informe IS NULL
                  AND YEARWEEK(i_dia.fecha_informe, 1) < YEARWEEK(CURDATE(), 1)
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $usuario_id]);

        return $this->ordenarCorrecciones($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Ordena las correcciones: primero lo revisado que requiere corrección y
     * luego los faltantes, ambos de la fecha más reciente a la más antigua.
     */
    private function ordenarCorrecciones(array $filas): array
    {
        usort($filas, static function ($a, $b) {
            $categoriaA = ($a['categoria'] ?? '') === 'correccion' ? 0 : 1;
            $categoriaB = ($b['categoria'] ?? '') === 'correccion' ? 0 : 1;

            if ($categoriaA !== $categoriaB) {
                return $categoriaA <=> $categoriaB;
            }

            return strtotime((string) $b['fecha_target']) - strtotime((string) $a['fecha_target']);
        });

        return $filas;
    }

    /**
     * Informes generados por el sistema para otro usuario o a partir de una
     * justificación: quién los generó, para qué día/semana y con qué motivo.
     */
    public function obtenerInformesGenerados($proyectoId = null, $filtros = [], $limit = 20, $offset = 0)
    {
        $sql = "SELECT i.id_informe, i.id_usuario, i.tipo_informe, i.fecha_informe,
                       i.estado_informe, i.origen_informe, i.generado_sin_asistencia,
                       i.motivo_generacion, i.fecha_generacion, i.id_proyecto,
                       p.nombre_proyecto,
                       CONCAT_WS(' ', u.nombres, u.apellidos) AS autor, u.dni,
                       CONCAT_WS(' ', g.nombres, g.apellidos) AS generador,
                       ji.motivo AS motivo_justificacion,
                       ji.estado_aprobacion, ji.fecha_solicitud
                FROM informes i
                JOIN usuarios u ON u.id_usuario = i.id_usuario
                LEFT JOIN usuarios g ON g.id_usuario = i.id_usuario_generador
                LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
                LEFT JOIN justificaciones_informes ji ON ji.id_informe = i.id_informe";

        $params = [];
        $sql .= $this->condicionesInformesGenerados($proyectoId, $filtros, $params);
        $sql .= " ORDER BY COALESCE(i.fecha_generacion, ji.fecha_solicitud, i.fecha_informe) DESC
                  LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarInformesGenerados($proyectoId = null, $filtros = [])
    {
        $sql = "SELECT COUNT(DISTINCT i.id_informe)
                FROM informes i
                LEFT JOIN justificaciones_informes ji ON ji.id_informe = i.id_informe";

        $params = [];
        $sql .= $this->condicionesInformesGenerados($proyectoId, $filtros, $params);

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Condiciones compartidas por el listado y el conteo de informes generados.
     */
    private function condicionesInformesGenerados($proyectoId, array $filtros, array &$params): string
    {
        $sql = " WHERE (i.generado_sin_asistencia = 1
                        OR i.origen_informe = 'Sin Asistencia'
                        OR ji.id_justificacion IS NOT NULL)";

        if (is_array($proyectoId)) {
            $proyectoIds = array_values(array_unique(array_filter(
                array_map('intval', $proyectoId),
                static function (int $id): bool {
                    return $id > 0;
                }
            )));
            if (empty($proyectoIds)) {
                return $sql . ' AND 1 = 0';
            }

            $marcadores = [];
            foreach ($proyectoIds as $indice => $idProyecto) {
                $marcador = ':id_proyecto_' . $indice;
                $marcadores[] = $marcador;
                $params[$marcador] = $idProyecto;
            }
            $sql .= ' AND i.id_proyecto IN (' . implode(', ', $marcadores) . ')';
        } elseif ($proyectoId) {
            $sql .= " AND i.id_proyecto = :id_proyecto";
            $params['id_proyecto'] = (int) $proyectoId;
        }

        if (!empty($filtros['id_usuario'])) {
            $sql .= " AND i.id_usuario = :id_usuario";
            $params['id_usuario'] = (int) $filtros['id_usuario'];
        }

        if (!empty($filtros['tipo_informe'])) {
            $sql .= " AND i.tipo_informe = :tipo_informe";
            $params['tipo_informe'] = $filtros['tipo_informe'];
        }

        if (!empty($filtros['fecha_desde'])) {
            $sql .= " AND i.fecha_informe >= :fecha_desde";
            $params['fecha_desde'] = $filtros['fecha_desde'];
        }

        if (!empty($filtros['fecha_hasta'])) {
            $sql .= " AND i.fecha_informe <= :fecha_hasta";
            $params['fecha_hasta'] = $filtros['fecha_hasta'];
        }

        return $sql;
    }

    /**
     * Usuarios con informes registrados en un proyecto.
     *
     * @return array<int,array<string,mixed>>
     */
    public function obtenerUsuariosPorProyecto(int $idProyecto): array
    {
        if ($idProyecto <= 0) {
            return [];
        }

        $sql = "SELECT DISTINCT u.id_usuario, u.nombres, u.apellidos, u.dni
                FROM informes i
                JOIN usuarios u ON u.id_usuario = i.id_usuario
                WHERE i.id_proyecto = :id_proyecto
                ORDER BY u.apellidos, u.nombres, u.id_usuario";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id_proyecto' => $idProyecto]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Datos del calendario mensual de un usuario: informes diarios,
     * semanales y asistencias del rango consultado.
     *
     * @return array{diarios:array<int,array<string,mixed>>,semanales:array<int,array<string,mixed>>,asistencias:array<int,string>}
     */
    public function obtenerDatosCalendario($usuario_id, $desde, $hasta, ?int $idProyecto = null): array
    {
        $sqlDiarios = "SELECT id_informe, fecha_informe, estado_informe, titulo_informe,
                              origen_informe, observaciones_abiertas
                       FROM informes
                       WHERE id_usuario = :id AND tipo_informe = 'Diario'
                         AND fecha_informe BETWEEN :desde AND :hasta";
        $paramsCalendario = ['id' => $usuario_id, 'desde' => $desde, 'hasta' => $hasta];
        if ($idProyecto !== null) {
            $sqlDiarios .= ' AND id_proyecto = :proyecto';
            $paramsCalendario['proyecto'] = $idProyecto;
        }
        $sqlDiarios .= ' ORDER BY fecha_informe';
        $stmt = $this->conn->prepare($sqlDiarios);
        $stmt->execute($paramsCalendario);
        $diarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sqlSemanales = "SELECT id_informe, fecha_informe, estado_informe, titulo_informe,
                                observaciones_abiertas
                         FROM informes
                         WHERE id_usuario = :id AND tipo_informe = 'Semanal'
                           AND fecha_informe BETWEEN :desde AND :hasta";
        if ($idProyecto !== null) {
            $sqlSemanales .= ' AND id_proyecto = :proyecto';
        }
        $sqlSemanales .= ' ORDER BY fecha_informe';
        $stmt = $this->conn->prepare($sqlSemanales);
        $stmt->execute($paramsCalendario);
        $semanales = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sqlAsistencias = "SELECT fecha
                           FROM asistencias
                           WHERE id_usuario = :id AND fecha BETWEEN :desde AND :hasta";
        if ($idProyecto !== null) {
            $sqlAsistencias .= ' AND id_proyecto = :proyecto';
        }
        $sqlAsistencias .= ' ORDER BY fecha';
        $stmt = $this->conn->prepare($sqlAsistencias);
        $stmt->execute($paramsCalendario);
        $asistencias = array_map(static function ($fila) {
            return (string) $fila['fecha'];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));

        return [
            'diarios' => $diarios,
            'semanales' => $semanales,
            'asistencias' => $asistencias,
        ];
    }

    public function obtenerHistorial($filtros = [], $limit = 20, $offset = 0)
    {
        $sql = "SELECT i.*, u.nombres, u.apellidos, u.dni, p.nombre_proyecto,
                       CONCAT_WS(' ', g.nombres, g.apellidos) AS generador
                FROM informes i
                JOIN usuarios u ON i.id_usuario = u.id_usuario
                JOIN proyectos p ON i.id_proyecto = p.id_proyecto
                LEFT JOIN usuarios g ON g.id_usuario = i.id_usuario_generador
                WHERE 1 = 1";

        $params = [];

        if (!empty($filtros['id_usuario'])) {
            $sql .= " AND i.id_usuario = :id_usuario";
            $params['id_usuario'] = $filtros['id_usuario'];
        }

        if (!empty($filtros['search'])) {
            $sql .= " AND (u.nombres LIKE :search OR u.apellidos LIKE :search OR u.dni LIKE :search)";
            $params['search'] = "%" . $filtros['search'] . "%";
        }

        if (!empty($filtros['tipo_informe'])) {
            $sql .= " AND i.tipo_informe = :tipo_informe";
            $params['tipo_informe'] = $filtros['tipo_informe'];
        }

        if (is_array($filtros['id_proyecto'] ?? null)) {
            $idsProyecto = array_values(array_unique(array_filter(
                array_map('intval', $filtros['id_proyecto']),
                static function (int $id): bool {
                    return $id > 0;
                }
            )));
            if (empty($idsProyecto)) {
                $sql .= ' AND 1 = 0';
            } else {
                $placeholders = [];
                foreach ($idsProyecto as $indice => $idProyecto) {
                    $marcador = ':id_proyecto_' . $indice;
                    $placeholders[] = $marcador;
                    $params[$marcador] = $idProyecto;
                }
                $sql .= ' AND i.id_proyecto IN (' . implode(', ', $placeholders) . ')';
            }
        } elseif (!empty($filtros['id_proyecto'])) {
            $sql .= " AND i.id_proyecto = :id_proyecto";
            $params['id_proyecto'] = $filtros['id_proyecto'];
        }

        if (!empty($filtros['origen'])) {
            $sql .= " AND i.origen_informe = :origen";
            $params['origen'] = $filtros['origen'];
        }

        if (!empty($filtros['fecha_desde'])) {
            $sql .= " AND i.fecha_informe >= :fecha_desde";
            $params['fecha_desde'] = $filtros['fecha_desde'];
        }

        if (!empty($filtros['fecha_hasta'])) {
            $sql .= " AND i.fecha_informe <= :fecha_hasta";
            $params['fecha_hasta'] = $filtros['fecha_hasta'];
        }

        $sql .= " ORDER BY i.fecha_informe DESC, i.id_informe DESC LIMIT "
            . (int) $limit . " OFFSET " . (int) $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarHistorial($filtros = [])
    {
        $sql = "SELECT COUNT(*)
                FROM informes i
                JOIN usuarios u ON i.id_usuario = u.id_usuario
                WHERE 1 = 1";

        $params = [];

        if (!empty($filtros['id_usuario'])) {
            $sql .= " AND i.id_usuario = :id_usuario";
            $params['id_usuario'] = $filtros['id_usuario'];
        }

        if (!empty($filtros['search'])) {
            $sql .= " AND (u.nombres LIKE :search OR u.apellidos LIKE :search OR u.dni LIKE :search)";
            $params['search'] = "%" . $filtros['search'] . "%";
        }

        if (!empty($filtros['tipo_informe'])) {
            $sql .= " AND i.tipo_informe = :tipo_informe";
            $params['tipo_informe'] = $filtros['tipo_informe'];
        }

        if (is_array($filtros['id_proyecto'] ?? null)) {
            $idsProyecto = array_values(array_unique(array_filter(
                array_map('intval', $filtros['id_proyecto']),
                static function (int $id): bool {
                    return $id > 0;
                }
            )));
            if (empty($idsProyecto)) {
                $sql .= ' AND 1 = 0';
            } else {
                $placeholders = [];
                foreach ($idsProyecto as $indice => $idProyecto) {
                    $marcador = ':id_proyecto_' . $indice;
                    $placeholders[] = $marcador;
                    $params[$marcador] = $idProyecto;
                }
                $sql .= ' AND i.id_proyecto IN (' . implode(', ', $placeholders) . ')';
            }
        } elseif (!empty($filtros['id_proyecto'])) {
            $sql .= " AND i.id_proyecto = :id_proyecto";
            $params['id_proyecto'] = $filtros['id_proyecto'];
        }

        if (!empty($filtros['origen'])) {
            $sql .= " AND i.origen_informe = :origen";
            $params['origen'] = $filtros['origen'];
        }

        if (!empty($filtros['fecha_desde'])) {
            $sql .= " AND i.fecha_informe >= :fecha_desde";
            $params['fecha_desde'] = $filtros['fecha_desde'];
        }

        if (!empty($filtros['fecha_hasta'])) {
            $sql .= " AND i.fecha_informe <= :fecha_hasta";
            $params['fecha_hasta'] = $filtros['fecha_hasta'];
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function obtenerSemanalPorRango($usuario_id, $lunes, $domingo, ?int $idProyecto = null)
    {
        $sql = "SELECT i.*, p.nombre_proyecto FROM informes i
                LEFT JOIN proyectos p ON i.id_proyecto = p.id_proyecto
                WHERE i.id_usuario = ? AND i.tipo_informe = 'Semanal'
                  AND (i.semana_inicio = ?
                       OR (i.semana_inicio IS NULL AND i.fecha_informe BETWEEN ? AND ?))";
        $params = [$usuario_id, $lunes, $lunes, $domingo];
        if ($idProyecto !== null) {
            $sql .= ' AND i.id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $sql .= ' ORDER BY i.id_informe DESC LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerTextosSemanal($id_informe)
    {
        $stmt = $this->conn->prepare("SELECT * FROM informe_textos WHERE id_informe = ?");
        $stmt->execute([$id_informe]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function gestionarTextosSemanal($id_informe, $data)
    {
        $stmt = $this->conn->prepare("SELECT id_texto FROM informe_textos WHERE id_informe = ?");
        $stmt->execute([$id_informe]);
        $texto = $stmt->fetch();

        $params = [
            'intro' => $data['introduccion'] ?? '',
            'concl' => $data['conclusiones'] ?? '',
            'recom' => $data['recomendaciones'] ?? null,
            'lecc' => $data['lecciones_aprendidas'] ?? null,
            'obj_gen' => $data['objetivos_generales_resumen'] ?? null,
            'obj_esp' => $data['objetivos_especificos_resumen'] ?? null,
            'id_inf' => $id_informe
        ];

        if ($texto) {
            $sql = "UPDATE informe_textos SET introduccion = :intro, conclusiones = :concl, 
                    recomendaciones = :recom, lecciones_aprendidas = :lecc, 
                    objetivos_generales = :obj_gen, objetivos_especificos = :obj_esp
                    WHERE id_informe = :id_inf";
            $this->conn->prepare($sql)->execute($params);
            return $texto['id_texto'];
        } else {
            $sql = "INSERT INTO informe_textos (id_informe, introduccion, conclusiones, recomendaciones, 
                    lecciones_aprendidas, objetivos_generales, objetivos_especificos) 
                    VALUES (:id_inf, :intro, :concl, :recom, :lecc, :obj_gen, :obj_esp)";
            $this->conn->prepare($sql)->execute($params);
            return $this->conn->lastInsertId();
        }
    }

    public function obtenerObjetivosSemanal($id_texto)
    {
        $stmt = $this->conn->prepare("SELECT * FROM informe_objetivos WHERE id_texto = ? ORDER BY id_objetivo ASC");
        $stmt->execute([$id_texto]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Guarda las secciones del editor semanal junto con las marcas de inclusión.
     * Cada sección se almacena como HTML ya sanitizado.
     *
     * @param array<string, string> $secciones
     * @param array<string, bool> $incluir
     */
    public function guardarSeccionesSemanal($id_informe, array $secciones, array $incluir)
    {
        $stmt = $this->conn->prepare("SELECT id_texto FROM informe_textos WHERE id_informe = ?");
        $stmt->execute([$id_informe]);
        $texto = $stmt->fetch();

        $params = [
            'intro' => $secciones['introduccion'] ?? '',
            'obj_gen' => $secciones['objetivos_generales'] ?? '',
            'obj_esp' => $secciones['objetivos_especificos'] ?? '',
            'concl' => $secciones['conclusiones'] ?? '',
            'recom' => $secciones['recomendaciones'] ?? '',
            'lecc' => $secciones['lecciones_aprendidas'] ?? '',
            'inc_obj_esp' => !empty($incluir['objetivos_especificos']) ? 1 : 0,
            'inc_concl' => !empty($incluir['conclusiones']) ? 1 : 0,
            'inc_recom' => !empty($incluir['recomendaciones']) ? 1 : 0,
            'inc_lecc' => !empty($incluir['lecciones_aprendidas']) ? 1 : 0,
            'id_inf' => $id_informe,
        ];

        if ($texto) {
            $sql = "UPDATE informe_textos SET
                        introduccion = :intro,
                        objetivos_generales = :obj_gen,
                        objetivos_especificos = :obj_esp,
                        conclusiones = :concl,
                        recomendaciones = :recom,
                        lecciones_aprendidas = :lecc,
                        incluir_objetivos_especificos = :inc_obj_esp,
                        incluir_conclusiones = :inc_concl,
                        incluir_recomendaciones = :inc_recom,
                        incluir_lecciones_aprendidas = :inc_lecc
                    WHERE id_informe = :id_inf";
            $this->conn->prepare($sql)->execute($params);
            return $texto['id_texto'];
        }

        $sql = "INSERT INTO informe_textos
                    (id_informe, introduccion, objetivos_generales, objetivos_especificos,
                     conclusiones, recomendaciones, lecciones_aprendidas,
                     incluir_objetivos_especificos, incluir_conclusiones,
                     incluir_recomendaciones, incluir_lecciones_aprendidas)
                VALUES
                    (:id_inf, :intro, :obj_gen, :obj_esp, :concl, :recom, :lecc,
                     :inc_obj_esp, :inc_concl, :inc_recom, :inc_lecc)";
        $this->conn->prepare($sql)->execute($params);
        return $this->conn->lastInsertId();
    }

    public function gestionarObjetivosSemanal($id_texto, $objetivos)
    {
        $this->conn->prepare("DELETE FROM informe_objetivos WHERE id_texto = ?")->execute([$id_texto]);

        if (!empty($objetivos)) {
            $sql = "INSERT INTO informe_objetivos (id_texto, descripcion_objetivo, tipo_objetivo) VALUES (?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            foreach ($objetivos as $obj) {
                if (!empty($obj['desc'])) {
                    $stmt->execute([$id_texto, $obj['desc'], $obj['tipo']]);
                }
            }
        }
    }

    public function obtenerActividadesSemanales($usuario_id, $lunes, $domingo, ?int $idProyecto = null)
    {
        $sql = "SELECT id.id_detalle, i.fecha_informe, i.titulo_informe, id.titulo_actividad, id.descripcion_actividad,
                id.descripcion_es_html,
                (SELECT GROUP_CONCAT(ruta_archivo) FROM informe_fotos WHERE id_detalle = id.id_detalle) as fotos
                FROM informes i
                JOIN informe_detalles id ON i.id_informe = id.id_informe
                WHERE i.id_usuario = ? AND i.tipo_informe = 'Diario'
                AND i.fecha_informe BETWEEN ? AND ?";
        $params = [$usuario_id, $lunes, $domingo];
        if ($idProyecto !== null) {
            $sql .= ' AND i.id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $sql .= ' ORDER BY i.fecha_informe ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Informes diarios de la semana (documento unificado).
     * Incluye el HTML del editor para mostrarlo en el informe semanal.
     */
    public function obtenerInformesDiariosSemana($usuario_id, $lunes, $domingo, ?int $idProyecto = null)
    {
        $sql = "SELECT id_informe, fecha_informe, estado_informe, titulo_informe, contenido_html
                FROM informes
                WHERE id_usuario = ? AND tipo_informe = 'Diario'
                AND fecha_informe BETWEEN ? AND ?";
        $params = [$usuario_id, $lunes, $domingo];
        if ($idProyecto !== null) {
            $sql .= ' AND id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $sql .= ' ORDER BY fecha_informe ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Cantidad de informes diarios registrados en una semana.
     */
    public function contarInformesDiariosSemana($usuario_id, $lunes, $domingo, ?int $idProyecto = null)
    {
        $sql = "SELECT COUNT(*) FROM informes
                WHERE id_usuario = ? AND tipo_informe = 'Diario'
                AND fecha_informe BETWEEN ? AND ?";
        $params = [$usuario_id, $lunes, $domingo];
        if ($idProyecto !== null) {
            $sql .= ' AND id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Fecha del primer informe (diario o semanal) del usuario.
     * Sirve para mostrar las semanas solo desde el inicio de su actividad.
     */
    public function obtenerPrimeraActividad($usuario_id, ?int $idProyecto = null)
    {
        $sql = "SELECT MIN(fecha_informe) FROM informes WHERE id_usuario = ?";
        $params = [$usuario_id];
        if ($idProyecto !== null) {
            $sql .= ' AND id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $fecha = $stmt->fetchColumn();
        return $fecha ?: null;
    }

    /**
     * Lunes de las semanas que tienen actividad (informe semanal o algún diario).
     * Se devuelven de la más reciente a la más antigua.
     */
    public function obtenerSemanasConActividad($usuario_id, $desde, $hasta, ?int $idProyecto = null)
    {
        $sql = "SELECT DISTINCT DATE_SUB(fecha_informe, INTERVAL WEEKDAY(fecha_informe) DAY) AS semana
                FROM informes
                WHERE id_usuario = ? AND tipo_informe IN ('Diario', 'Semanal')
                AND fecha_informe BETWEEN ? AND ?";
        $params = [$usuario_id, $desde, $hasta];
        if ($idProyecto !== null) {
            $sql .= ' AND id_proyecto = ?';
            $params[] = $idProyecto;
        }
        $sql .= ' ORDER BY semana DESC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return array_map(static function ($fila) {
            return (string) $fila['semana'];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getConnection()
    {
        return $this->conn;
    }

    public function obtenerInformesParaJustificar($usuario_id)
    {
        // 1. Diarios de los últimos 8 días
        $sqlDiarios = "
            SELECT 
                a.id_asistencia, a.fecha, a.id_proyecto, 
                i.id_informe, i.estado_informe, i.titulo_informe, 'Diario' as tipo_display
            FROM asistencias a
            LEFT JOIN informes i ON a.id_asistencia = i.id_asistencia
            LEFT JOIN justificaciones_informes j ON i.id_informe = j.id_informe
            WHERE a.id_usuario = :id 
            AND a.fecha >= DATE_SUB(CURDATE(), INTERVAL 8 DAY)
            AND (j.id_justificacion IS NULL OR j.estado_aprobacion = 'Rechazado')
            ORDER BY a.fecha DESC
        ";

        $stmt1 = $this->conn->prepare($sqlDiarios);
        $stmt1->execute(['id' => $usuario_id]);
        $diarios = $stmt1->fetchAll(PDO::FETCH_ASSOC);

        // 2. Último semanal
        $sqlSemanal = "
            SELECT 
                NULL as id_asistencia, i.fecha_informe as fecha, i.id_proyecto, 
                i.id_informe, i.estado_informe, i.titulo_informe, 'Semanal' as tipo_display
            FROM informes i
            LEFT JOIN justificaciones_informes j ON i.id_informe = j.id_informe
            WHERE i.id_usuario = :id 
            AND i.tipo_informe = 'Semanal'
            AND (j.id_justificacion IS NULL OR j.estado_aprobacion = 'Rechazado')
            ORDER BY i.fecha_informe DESC
            LIMIT 1
        ";

        $stmt2 = $this->conn->prepare($sqlSemanal);
        $stmt2->execute(['id' => $usuario_id]);
        $semanal = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        return array_merge($diarios, $semanal);
    }

    public function obtenerJustificacionesPendientes($proyectoId = null)
    {
        $sql = "
            SELECT 
                ji.*, 
                u.nombres, u.apellidos, u.dni,
                i.fecha_informe, i.tipo_informe, i.id_asistencia, i.id_proyecto,
                p.nombre_proyecto
            FROM justificaciones_informes ji
            JOIN usuarios u ON ji.id_usuario = u.id_usuario
            JOIN informes i ON ji.id_informe = i.id_informe
            JOIN proyectos p ON i.id_proyecto = p.id_proyecto
            WHERE ji.estado_aprobacion = 'Pendiente'";
        $params = [];
        if ($proyectoId) {
            $sql .= " AND i.id_proyecto = :proyecto_id";
            $params['proyecto_id'] = (int) $proyectoId;
        }
        $sql .= " ORDER BY ji.fecha_solicitud ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Proyecto del informe asociado a una justificación.
     */
    public function obtenerProyectoDeJustificacion($idJustificacion)
    {
        $sql = "SELECT i.id_proyecto
                FROM justificaciones_informes ji
                JOIN informes i ON i.id_informe = ji.id_informe
                WHERE ji.id_justificacion = ? LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([(int) $idJustificacion]);
        $valor = $stmt->fetchColumn();
        return $valor !== false ? (int) $valor : 0;
    }

    public function evaluarJustificacionInforme($id_justificacion, $estado, $id_revisor, $comentario = '')
    {
        $this->conn->beginTransaction();
        try {
            $sql = "UPDATE justificaciones_informes 
                    SET estado_aprobacion = :estado, 
                        revisado_por = :revisor, 
                        comentario_admin = :comentario
                    WHERE id_justificacion = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                'estado' => $estado,
                'revisor' => $id_revisor,
                'comentario' => $comentario,
                'id' => $id_justificacion
            ]);

            if ($estado === 'Aprobado') {
                $sqlGetInf = "SELECT id_informe FROM justificaciones_informes WHERE id_justificacion = ?";
                $stmtInf = $this->conn->prepare($sqlGetInf);
                $stmtInf->execute([$id_justificacion]);
                $res = $stmtInf->fetch(PDO::FETCH_ASSOC);
                
                if ($res) {
                    $this->cambiarEstadoInforme($res['id_informe'], 'En Correccion');
                }
            }

            $this->conn->commit();
            return true;
        } catch (\Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }
}
