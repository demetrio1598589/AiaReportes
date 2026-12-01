<?php

namespace App\Models;

require_once __DIR__ . '/../../config/Database.php';

use Config\Database;
use PDO;
use RuntimeException;

/**
 * Observaciones y revisiones formales de un informe (P6).
 *
 * Concentra la lógica del panel del revisor y del panel del redactor:
 * - creación de observaciones ligadas a una versión oficial de revisión;
 * - registro del estado de subsanación por parte del autor;
 * - cierre y reapertura por parte del revisor;
 * - aprobación bloqueada mientras existan observaciones abiertas.
 */
class InformeRevisionModel
{
    private const SECCIONES = [
        'General' => 'General',
        'Titulo' => 'Título',
        'Introduccion' => 'Introducción',
        'Objetivos' => 'Objetivos',
        'Actividades' => 'Actividades',
        'Conclusiones' => 'Conclusiones',
        'Recomendaciones' => 'Recomendaciones',
        'Lecciones' => 'Lecciones aprendidas',
        'Fotos' => 'Fotos',
        'Otro' => 'Otro',
    ];

    private const PRIORIDADES = ['Baja', 'Media', 'Alta'];

    /** Estados que impiden aprobar un informe. */
    private const ESTADOS_ABIERTOS = ['Pendiente', 'En Proceso'];

    private $conn;
    private $versionModel;

    public function __construct(?PDO $db = null)
    {
        date_default_timezone_set('America/Lima');
        $this->conn = $db ?: (new Database())->getConnection();
        $this->versionModel = new InformeVersionModel($this->conn);
    }

    public function getConnection(): PDO
    {
        return $this->conn;
    }

    /** @return array<string, string> */
    public static function secciones(): array
    {
        return self::SECCIONES;
    }

    /** @return array<int, string> */
    public static function prioridades(): array
    {
        return self::PRIORIDADES;
    }

    public function obtenerInforme(int $idInforme): ?array
    {
        $sql = "SELECT i.id_informe, i.id_usuario, i.id_proyecto, i.estado_informe, i.titulo_informe,
                       i.tipo_informe, i.fecha_informe, i.version_actual, i.id_revisor_actual,
                       CONCAT_WS(' ', u.nombres, u.apellidos) AS autor
                FROM informes i
                JOIN usuarios u ON u.id_usuario = i.id_usuario
                WHERE i.id_informe = :id
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idInforme]);
        $informe = $stmt->fetch(PDO::FETCH_ASSOC);

        return $informe ?: null;
    }

    /**
     * Lista las observaciones de un informe con los datos de revisor y subsanador.
     *
     * @param array<int, string>|null $estados
     */
    public function listarObservaciones(int $idInforme, ?array $estados = null, ?int $idVersion = null): array
    {
        $sql = "SELECT o.*, v.numero_version, v.tipo_version,
                       sv.numero_version AS numero_version_subsanacion,
                       oo.id_informe AS id_informe_origen,
                       ov.numero_version AS numero_version_origen,
                       CONCAT_WS(' ', r.nombres, r.apellidos) AS revisor,
                       CONCAT_WS(' ', s.nombres, s.apellidos) AS subsanador
                FROM informe_observaciones o
                JOIN informe_versiones v ON v.id_version = o.id_version
                LEFT JOIN informe_versiones sv ON sv.id_version = o.id_version_subsanacion
                LEFT JOIN informe_observaciones oo ON oo.id_observacion = o.id_observacion_origen
                LEFT JOIN informe_versiones ov ON ov.id_version = oo.id_version
                JOIN usuarios r ON r.id_usuario = o.id_revisor
                LEFT JOIN usuarios s ON s.id_usuario = o.id_usuario_subsana
                WHERE o.id_informe = :id";

        $params = [':id' => $idInforme];

        if ($estados !== null && !empty($estados)) {
            $marcadores = [];
            foreach (array_values($estados) as $i => $estado) {
                $marcadores[] = ':e' . $i;
                $params[':e' . $i] = $estado;
            }
            $sql .= " AND o.estado_observacion IN (" . implode(', ', $marcadores) . ")";
        }

        if ($idVersion !== null) {
            $sql .= " AND o.id_version = :id_version";
            $params[':id_version'] = $idVersion;
        }

        $sql .= " ORDER BY FIELD(o.estado_observacion, 'Pendiente', 'En Proceso', 'Subsanado', 'Cerrada', 'Rechazada'),
                           FIELD(o.prioridad, 'Alta', 'Media', 'Baja'),
                           o.fecha_registro DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerObservacion(int $idObservacion): ?array
    {
        $sql = "SELECT o.*, i.id_usuario AS id_autor_informe, i.estado_informe, i.tipo_informe,
                       i.fecha_informe
                FROM informe_observaciones o
                JOIN informes i ON i.id_informe = o.id_informe
                WHERE o.id_observacion = :id
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idObservacion]);
        $observacion = $stmt->fetch(PDO::FETCH_ASSOC);

        return $observacion ?: null;
    }

    public function resumenObservaciones(int $idInforme): array
    {
        $sql = "SELECT
                    COUNT(*) AS total,
                    COALESCE(SUM(estado_observacion = 'Pendiente'), 0) AS pendientes,
                    COALESCE(SUM(estado_observacion = 'En Proceso'), 0) AS en_proceso,
                    COALESCE(SUM(estado_observacion = 'Subsanado'), 0) AS subsanadas,
                    COALESCE(SUM(estado_observacion = 'Cerrada'), 0) AS cerradas,
                    COALESCE(SUM(estado_observacion = 'Rechazada'), 0) AS rechazadas,
                    COALESCE(SUM(estado_observacion IN ('Pendiente', 'En Proceso')), 0) AS abiertas
                FROM informe_observaciones
                WHERE id_informe = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idInforme]);
        $resumen = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $resultado = [
            'total' => 0,
            'pendientes' => 0,
            'en_proceso' => 0,
            'subsanadas' => 0,
            'cerradas' => 0,
            'rechazadas' => 0,
            'abiertas' => 0,
            'porcentaje_cumplimiento' => 0,
        ];

        foreach ($resultado as $clave => $valor) {
            if (isset($resumen[$clave])) {
                $resultado[$clave] = (int) $resumen[$clave];
            }
        }

        if ($resultado['total'] > 0) {
            $resultado['porcentaje_cumplimiento'] = (int) round(
                (($resultado['subsanadas'] + $resultado['cerradas']) / $resultado['total']) * 100
            );
        }

        return $resultado;
    }

    public function contarAbiertas(int $idInforme): int
    {
        $sql = "SELECT COUNT(*) FROM informe_observaciones
                WHERE id_informe = :id
                  AND estado_observacion IN ('Pendiente', 'En Proceso')";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idInforme]);

        return (int) $stmt->fetchColumn();
    }

    public function registrarEvento(int $idObservacion, int $idUsuario, string $accion, ?string $detalle = null): int
    {
        $acciones = ['Creada', 'Actualizada', 'Marcada_Subsanada', 'Reabierta', 'Cerrada', 'Comentario'];
        if (!in_array($accion, $acciones, true)) {
            throw new RuntimeException('Acción de observación no válida.');
        }

        $sql = "INSERT INTO informe_observacion_eventos (id_observacion, id_usuario, accion, detalle)
                VALUES (:id_observacion, :id_usuario, :accion, :detalle)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id_observacion' => $idObservacion,
            ':id_usuario' => $idUsuario,
            ':accion' => $accion,
            ':detalle' => $detalle,
        ]);

        return (int) $this->conn->lastInsertId();
    }

    public function crearObservacion(
        int $idInforme,
        int $idVersion,
        int $idRevisor,
        string $seccion,
        ?int $idDetalle,
        string $observacion,
        string $prioridad = 'Media',
        ?int $idObservacionOrigen = null
    ): int {
        $seccion = isset(self::SECCIONES[$seccion]) ? $seccion : 'General';
        $prioridad = in_array($prioridad, self::PRIORIDADES, true) ? $prioridad : 'Media';
        $observacion = trim($observacion);

        if ($observacion === '') {
            throw new RuntimeException('La observación no puede estar vacía.');
        }

        $sql = "INSERT INTO informe_observaciones
                    (id_informe, id_version, id_revisor, seccion, id_detalle,
                     observacion, prioridad, estado_observacion, id_observacion_origen)
                VALUES
                    (:id_informe, :id_version, :id_revisor, :seccion, :id_detalle,
                     :observacion, :prioridad, 'Pendiente', :id_observacion_origen)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id_informe' => $idInforme,
            ':id_version' => $idVersion,
            ':id_revisor' => $idRevisor,
            ':seccion' => $seccion,
            ':id_detalle' => $idDetalle,
            ':observacion' => $observacion,
            ':prioridad' => $prioridad,
            ':id_observacion_origen' => $idObservacionOrigen,
        ]);

        $idObservacion = (int) $this->conn->lastInsertId();
        $detalleEvento = $idObservacionOrigen !== null
            ? 'Observación derivada de la observación semanal #' . $idObservacionOrigen . '.'
            : 'Observación registrada por el revisor.';
        $this->registrarEvento($idObservacion, $idRevisor, 'Creada', $detalleEvento);

        return $idObservacion;
    }

    /**
     * Guarda la revisión oficial: crea una versión Revision con el contenido
     * actual, liga las observaciones a esa versión y marca el informe como Observado.
     *
     * @param array<int, array{seccion?:string, prioridad?:string, id_detalle?:mixed, observacion?:string}> $observaciones
     * @return array{id_version:int, numero:int, hash:string, observaciones:int, diarios_afectados:int}
     */
    public function registrarRevision(
        int $idInforme,
        int $idRevisor,
        array $observaciones,
        ?string $comentario = null
    ): array {
        $informe = $this->obtenerInforme($idInforme);
        if (!$informe) {
            throw new RuntimeException('El informe no existe.');
        }

        $normalizadas = [];
        foreach ($observaciones as $item) {
            $texto = trim((string) ($item['observacion'] ?? ''));
            if ($texto === '') {
                continue;
            }

            $seccion = (string) ($item['seccion'] ?? 'General');
            $prioridad = (string) ($item['prioridad'] ?? 'Media');
            $idDetalle = !empty($item['id_detalle']) ? (int) $item['id_detalle'] : null;

            $normalizadas[] = [
                'seccion' => isset(self::SECCIONES[$seccion]) ? $seccion : 'General',
                'prioridad' => in_array($prioridad, self::PRIORIDADES, true) ? $prioridad : 'Media',
                'id_detalle' => $idDetalle,
                'observacion' => $texto,
            ];
        }

        if (empty($normalizadas)) {
            throw new RuntimeException('Registre al menos una observación para guardar la revisión.');
        }

        $estadoAnterior = (string) $informe['estado_informe'];
        if (!in_array($estadoAnterior, ['Enviado', 'En Revision', 'Observado', 'En Correccion'], true)) {
            throw new RuntimeException('El informe no se encuentra en una etapa de revisión.');
        }

        $this->conn->beginTransaction();
        try {
            $numero = $this->versionModel->siguienteNumero($idInforme);
            $contenido = $this->versionModel->construirContenido($idInforme, $normalizadas);
            if (isset($contenido['meta']) && is_array($contenido['meta'])) {
                $contenido['meta']['estado_informe'] = 'Observado';
                $contenido['meta']['version_actual'] = $numero;
            }
            $json = $this->versionModel->serializar($contenido);
            $hash = $this->versionModel->calcularHash($json);
            $idVersionOrigen = $this->versionModel->obtenerUltimaVersionId($idInforme);
            $comentarioLimpio = $comentario !== null ? trim($comentario) : '';

            $idVersion = $this->versionModel->insertarVersion(
                $idInforme,
                $numero,
                $idRevisor,
                'Revision',
                'Revisor',
                'Observado',
                $json,
                $hash,
                $comentarioLimpio !== '' ? $comentarioLimpio : 'Revisión con observaciones.',
                $idVersionOrigen
            );

            $idsObservaciones = [];
            foreach ($normalizadas as $item) {
                $idsObservaciones[] = $this->crearObservacion(
                    $idInforme,
                    $idVersion,
                    $idRevisor,
                    $item['seccion'],
                    $item['id_detalle'],
                    $item['observacion'],
                    $item['prioridad']
                );
            }

            $this->actualizarCabeceraRevision($idInforme, $idVersion, $numero, $hash, $idRevisor, 'Observado');
            $this->versionModel->registrarHistorialEstado(
                $idInforme,
                $estadoAnterior !== 'Observado' ? $estadoAnterior : null,
                'Observado',
                $idRevisor,
                'Revisión guardada con ' . count($normalizadas) . ' observación(es).'
            );

            $diariosAfectados = 0;
            if ((string) ($informe['tipo_informe'] ?? '') === 'Semanal') {
                $diariosAfectados = $this->observarDiariosDeSemanal(
                    $informe,
                    $idRevisor,
                    $normalizadas,
                    $idsObservaciones
                );

                $contenido = $this->versionModel->construirContenido($idInforme);
                $contenido['meta']['estado_informe'] = 'Observado';
                $contenido['meta']['version_actual'] = $numero;
                $json = $this->versionModel->serializar($contenido);
                $hash = $this->versionModel->calcularHash($json);

                $stmtActualizarVersion = $this->conn->prepare(
                    "UPDATE informe_versiones
                     SET contenido_json = :contenido_json, hash_contenido = :hash_contenido
                     WHERE id_version = :id_version"
                );
                $stmtActualizarVersion->execute([
                    ':contenido_json' => $json,
                    ':hash_contenido' => $hash,
                    ':id_version' => $idVersion,
                ]);
                if ($stmtActualizarVersion->rowCount() !== 1) {
                    throw new RuntimeException('No se pudo completar el snapshot semanal con sus informes diarios.');
                }
                $this->actualizarCabeceraRevision(
                    $idInforme,
                    $idVersion,
                    $numero,
                    $hash,
                    $idRevisor,
                    'Observado'
                );
            }

            $this->conn->commit();

            return [
                'id_version' => $idVersion,
                'numero' => $numero,
                'hash' => $hash,
                'observaciones' => count($normalizadas),
                'diarios_afectados' => $diariosAfectados,
            ];
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Propaga la revisión semanal a los informes diarios que componen esa semana.
     *
     * @param array<int, array{seccion:string, prioridad:string, id_detalle:?int, observacion:string}> $observaciones
     * @param array<int, int> $idsObservaciones
     */
    private function observarDiariosDeSemanal(
        array $semanal,
        int $idRevisor,
        array $observaciones,
        array $idsObservaciones
    ): int {
        $domingo = (string) $semanal['fecha_informe'];
        $lunes = date('Y-m-d', strtotime('monday this week', strtotime($domingo)));
        $stmt = $this->conn->prepare(
            "SELECT id_informe, estado_informe
             FROM informes
             WHERE id_usuario = :id_usuario
               AND tipo_informe = 'Diario'
               AND id_proyecto = :id_proyecto
               AND fecha_informe BETWEEN :lunes AND :domingo
             ORDER BY fecha_informe ASC, id_informe ASC"
        );
        $stmt->execute([
            ':id_usuario' => (int) $semanal['id_usuario'],
            ':id_proyecto' => (int) $semanal['id_proyecto'],
            ':lunes' => $lunes,
            ':domingo' => $domingo,
        ]);
        $diarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($diarios as $diario) {
            $idDiario = (int) $diario['id_informe'];
            $numero = $this->versionModel->siguienteNumero($idDiario);
            $observacionesDiario = [];
            foreach ($observaciones as $indice => $observacion) {
                $observacionesDiario[] = [
                    'seccion' => 'General',
                    'prioridad' => $observacion['prioridad'],
                    'id_detalle' => null,
                    'observacion' => 'Observación del informe semanal #' .
                        (int) $semanal['id_informe'] . ': ' . $observacion['observacion'],
                    'id_observacion_origen' => $idsObservaciones[$indice],
                ];
            }

            $contenido = $this->versionModel->construirContenido($idDiario, $observacionesDiario);
            if (isset($contenido['meta']) && is_array($contenido['meta'])) {
                $contenido['meta']['estado_informe'] = 'Observado';
                $contenido['meta']['version_actual'] = $numero;
            }
            $json = $this->versionModel->serializar($contenido);
            $hash = $this->versionModel->calcularHash($json);
            $idVersionOrigen = $this->versionModel->obtenerUltimaVersionId($idDiario);
            $idVersion = $this->versionModel->insertarVersion(
                $idDiario,
                $numero,
                $idRevisor,
                'Revision',
                'Revisor',
                'Observado',
                $json,
                $hash,
                'Afectado por la revisión del informe semanal #' . (int) $semanal['id_informe'] . '.',
                $idVersionOrigen
            );

            foreach ($observacionesDiario as $observacion) {
                $this->crearObservacion(
                    $idDiario,
                    $idVersion,
                    $idRevisor,
                    $observacion['seccion'],
                    $observacion['id_detalle'],
                    $observacion['observacion'],
                    $observacion['prioridad'],
                    $observacion['id_observacion_origen']
                );
            }

            $this->actualizarCabeceraRevision($idDiario, $idVersion, $numero, $hash, $idRevisor, 'Observado');
            $this->versionModel->registrarHistorialEstado(
                $idDiario,
                (string) $diario['estado_informe'] !== 'Observado'
                    ? (string) $diario['estado_informe']
                    : null,
                'Observado',
                $idRevisor,
                'Informe diario afectado por observaciones del semanal #' . (int) $semanal['id_informe'] . '.'
            );
        }

        return count($diarios);
    }

    /**
     * El redactor marca una observación como subsanada. No crea versión.
     */
    public function marcarSubsanada(int $idObservacion, int $idUsuario, ?string $comentario = null): void
    {
        $observacion = $this->obtenerObservacion($idObservacion);
        if (!$observacion) {
            throw new RuntimeException('La observación no existe.');
        }

        if (!in_array($observacion['estado_observacion'], ['Pendiente', 'En Proceso'], true)) {
            throw new RuntimeException('Solo se pueden subsanar observaciones pendientes o en proceso.');
        }

        $stmtVersion = $this->conn->prepare(
            "SELECT id_version, tipo_version, id_autor
             FROM informe_versiones
             WHERE id_informe = :id_informe
             ORDER BY numero_version DESC
             LIMIT 1"
        );
        $stmtVersion->execute([':id_informe' => (int) $observacion['id_informe']]);
        $versionActual = $stmtVersion->fetch(PDO::FETCH_ASSOC);
        if (
            !$versionActual
            || (int) $versionActual['id_version'] === (int) $observacion['id_version']
            || $versionActual['tipo_version'] !== 'Correccion'
            || (int) $versionActual['id_autor'] !== (int) $observacion['id_autor_informe']
        ) {
            throw new RuntimeException('Guarde una nueva versión corregida del informe antes de marcar la observación como subsanada.');
        }

        $comentarioLimpio = $comentario !== null ? trim($comentario) : '';

        $iniciaTransaccion = !$this->conn->inTransaction();
        if ($iniciaTransaccion) {
            $this->conn->beginTransaction();
        }
        try {
            $sql = "UPDATE informe_observaciones
                    SET estado_observacion = 'Subsanado',
                        id_usuario_subsana = :id_usuario,
                        id_version_subsanacion = :id_version_subsanacion,
                        comentario_subsanacion = :comentario,
                        fecha_subsanacion = NOW()
                    WHERE id_observacion = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $idUsuario,
                ':id_version_subsanacion' => (int) $versionActual['id_version'],
                ':comentario' => $comentarioLimpio !== '' ? $comentarioLimpio : null,
                ':id' => $idObservacion,
            ]);

            $this->registrarEvento(
                $idObservacion,
                $idUsuario,
                'Marcada_Subsanada',
                $comentarioLimpio !== '' ? $comentarioLimpio : 'El autor marcó la observación como subsanada.'
            );
            $this->sincronizarAbiertas((int) $observacion['id_informe']);
            if ($iniciaTransaccion) {
                $this->conn->commit();
            }
        } catch (\Throwable $e) {
            if ($iniciaTransaccion && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function cerrarObservacion(int $idObservacion, int $idUsuario, ?string $comentario = null): void
    {
        $observacion = $this->obtenerObservacion($idObservacion);
        if (!$observacion) {
            throw new RuntimeException('La observación no existe.');
        }

        if ($observacion['estado_observacion'] === 'Cerrada') {
            throw new RuntimeException('La observación ya está cerrada.');
        }

        $comentarioLimpio = $comentario !== null ? trim($comentario) : '';

        $sql = "UPDATE informe_observaciones
                SET estado_observacion = 'Cerrada'
                WHERE id_observacion = :id";
        $this->conn->prepare($sql)->execute([':id' => $idObservacion]);

        $this->registrarEvento(
            $idObservacion,
            $idUsuario,
            'Cerrada',
            $comentarioLimpio !== '' ? $comentarioLimpio : 'El revisor cerró la observación.'
        );
        $this->sincronizarAbiertas((int) $observacion['id_informe']);
    }

    public function reabrirObservacion(int $idObservacion, int $idUsuario, ?string $comentario = null): void
    {
        $observacion = $this->obtenerObservacion($idObservacion);
        if (!$observacion) {
            throw new RuntimeException('La observación no existe.');
        }

        if (in_array($observacion['estado_observacion'], ['Pendiente', 'En Proceso'], true)) {
            throw new RuntimeException('La observación ya está abierta.');
        }

        $comentarioLimpio = $comentario !== null ? trim($comentario) : '';

        $sql = "UPDATE informe_observaciones
                SET estado_observacion = 'Pendiente',
                    fecha_subsanacion = NULL
                WHERE id_observacion = :id";
        $this->conn->prepare($sql)->execute([':id' => $idObservacion]);

        $this->registrarEvento(
            $idObservacion,
            $idUsuario,
            'Reabierta',
            $comentarioLimpio !== '' ? $comentarioLimpio : 'El revisor reabrió la observación.'
        );

        $idInforme = (int) $observacion['id_informe'];
        $this->sincronizarAbiertas($idInforme);

        // Un informe con observaciones reabiertas vuelve al estado Observado.
        $this->conn->prepare(
            "UPDATE informes SET estado_informe = 'Observado'
             WHERE id_informe = :id AND estado_informe IN ('En Revision', 'En Correccion')"
        )->execute([':id' => $idInforme]);
    }

    /**
     * Cantidad de informes diarios de la semana de un informe semanal que aún
     * no están aprobados. Devuelve 0 si el informe no es semanal (la condición
     * de aprobación semanal se cumple de forma vacua).
     *
     * La fecha del semanal es el domingo de la semana; los diarios comparten
     * el mismo usuario y caen entre el lunes y ese domingo.
     */
    public function diariosPendientesDeSemanal(int $idInforme): int
    {
        $informe = $this->obtenerInforme($idInforme);
        if (!$informe || (string) ($informe['tipo_informe'] ?? '') !== 'Semanal') {
            return 0;
        }

        $domingo = (string) $informe['fecha_informe'];
        $lunes = date('Y-m-d', strtotime('monday this week', strtotime($domingo)));

        $sql = "SELECT COUNT(*) FROM informes
                WHERE id_usuario = :id_usuario
                  AND tipo_informe = 'Diario'
                  AND id_proyecto = :id_proyecto
                  AND fecha_informe BETWEEN :lunes AND :domingo
                  AND estado_informe <> 'Aprobado'";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id_usuario' => (int) $informe['id_usuario'],
            ':id_proyecto' => (int) $informe['id_proyecto'],
            ':lunes' => $lunes,
            ':domingo' => $domingo,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Aprueba el informe y deja una versión final de aprobación.
     *
     * Un semanal no se aprueba mientras él o alguno de sus diarios tenga
     * observaciones Pendiente o En Proceso. Al aprobarlo se cierran las
     * observaciones subsanadas y se aprueban los diarios de esa semana.
     *
     * @return array{id_version:int, numero:int, hash:string, observaciones_cerradas:int, diarios_aprobados:int}
     */
    public function aprobar(int $idInforme, int $idRevisor, ?string $comentario = null): array
    {
        $informe = $this->obtenerInforme($idInforme);
        if (!$informe) {
            throw new RuntimeException('El informe no existe.');
        }

        $esSemanal = (string) ($informe['tipo_informe'] ?? '') === 'Semanal';

        $estadoAnterior = (string) $informe['estado_informe'];
        if (!in_array($estadoAnterior, ['Enviado', 'En Revision', 'Observado', 'En Correccion'], true)) {
            throw new RuntimeException('El informe no se encuentra en una etapa de aprobación.');
        }

        $abiertas = $this->contarAbiertas($idInforme);
        if ($esSemanal) {
            $domingo = (string) $informe['fecha_informe'];
            $lunes = date('Y-m-d', strtotime('monday this week', strtotime($domingo)));
            $stmtDiarios = $this->conn->prepare(
                "SELECT id_informe
                 FROM informes
                 WHERE id_usuario = :id_usuario
                   AND tipo_informe = 'Diario'
                   AND id_proyecto = :id_proyecto
                   AND fecha_informe BETWEEN :lunes AND :domingo"
            );
            $stmtDiarios->execute([
                ':id_usuario' => (int) $informe['id_usuario'],
                ':id_proyecto' => (int) $informe['id_proyecto'],
                ':lunes' => $lunes,
                ':domingo' => $domingo,
            ]);
            foreach ($stmtDiarios->fetchAll(PDO::FETCH_COLUMN) as $idDiario) {
                $abiertas += $this->contarAbiertas((int) $idDiario);
            }
        }
        if ($abiertas > 0) {
            throw new RuntimeException(
                'No se puede aprobar: el informe y sus diarios tienen ' .
                $abiertas . ' observación(es) pendiente(s) o en proceso.'
            );
        }

        $this->conn->beginTransaction();
        try {
            $observacionesCerradas = 0;
            $diariosAprobados = 0;

            // Las observaciones subsanadas quedan cerradas al aprobar el semanal.
            if ($esSemanal) {
                $observacionesCerradas = $this->cerrarObservacionesDeAprobacion($idInforme, $idRevisor);
            }

            $contenido = $this->versionModel->construirContenido($idInforme);
            $json = $this->versionModel->serializar($contenido);
            $hash = $this->versionModel->calcularHash($json);
            $numero = $this->versionModel->siguienteNumero($idInforme);
            $idVersionOrigen = $this->versionModel->obtenerUltimaVersionId($idInforme);
            $comentarioLimpio = $comentario !== null ? trim($comentario) : '';

            $idVersion = $this->versionModel->insertarVersion(
                $idInforme,
                $numero,
                $idRevisor,
                'Aprobacion',
                'Revisor',
                'Aprobado',
                $json,
                $hash,
                $comentarioLimpio !== '' ? $comentarioLimpio : 'Informe aprobado.',
                $idVersionOrigen
            );

            $this->actualizarCabeceraRevision($idInforme, $idVersion, $numero, $hash, $idRevisor, 'Aprobado');
            $this->versionModel->registrarHistorialEstado(
                $idInforme,
                $estadoAnterior,
                'Aprobado',
                $idRevisor,
                $comentarioLimpio !== '' ? $comentarioLimpio : 'Informe aprobado por el revisor.'
            );

            // El semanal es primordial: arrastra a la aprobación de sus diarios.
            if ($esSemanal) {
                $diariosAprobados = $this->aprobarDiariosDeSemanal($informe, $idRevisor);
            }

            $this->conn->commit();

            return [
                'id_version' => $idVersion,
                'numero' => $numero,
                'hash' => $hash,
                'observaciones_cerradas' => $observacionesCerradas,
                'diarios_aprobados' => $diariosAprobados,
            ];
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cierra las observaciones del informe que no estén cerradas, dejando
     * constancia del evento. Lo usa la aprobación del informe semanal.
     */
    private function cerrarObservacionesDeAprobacion(int $idInforme, int $idRevisor): int
    {
        $stmt = $this->conn->prepare(
            "SELECT id_observacion FROM informe_observaciones
             WHERE id_informe = :id AND estado_observacion <> 'Cerrada'"
        );
        $stmt->execute([':id' => $idInforme]);
        $pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($pendientes)) {
            return 0;
        }

        $update = $this->conn->prepare(
            "UPDATE informe_observaciones SET estado_observacion = 'Cerrada' WHERE id_observacion = :id"
        );
        foreach ($pendientes as $obs) {
            $update->execute([':id' => (int) $obs['id_observacion']]);
            $this->registrarEvento(
                (int) $obs['id_observacion'],
                $idRevisor,
                'Cerrada',
                'Cerrada automáticamente al aprobar el informe semanal.'
            );
        }

        $this->sincronizarAbiertas($idInforme);

        return count($pendientes);
    }

    /**
     * Aprueba los informes diarios de la semana del semanal (mismo usuario,
     * lunes a domingo) y deja constancia en el historial de cada diario.
     *
     * @param array<string, mixed> $semanal fila del informe semanal
     */
    private function aprobarDiariosDeSemanal(array $semanal, int $idRevisor): int
    {
        $domingo = (string) $semanal['fecha_informe'];
        $lunes = date('Y-m-d', strtotime('monday this week', strtotime($domingo)));

        $stmt = $this->conn->prepare(
            "SELECT id_informe, estado_informe FROM informes
             WHERE id_usuario = :id_usuario
               AND tipo_informe = 'Diario'
               AND id_proyecto = :id_proyecto
               AND fecha_informe BETWEEN :lunes AND :domingo
               AND estado_informe <> 'Aprobado'"
        );
        $stmt->execute([
            ':id_usuario' => (int) $semanal['id_usuario'],
            ':id_proyecto' => (int) $semanal['id_proyecto'],
            ':lunes' => $lunes,
            ':domingo' => $domingo,
        ]);
        $diarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($diarios)) {
            return 0;
        }

        $update = $this->conn->prepare(
            "UPDATE informes
             SET estado_informe = 'Aprobado',
                 fecha_aprobacion = COALESCE(fecha_aprobacion, NOW())
             WHERE id_informe = :id"
        );
        foreach ($diarios as $diario) {
            $idDiario = (int) $diario['id_informe'];
            $update->execute([':id' => $idDiario]);
            $this->versionModel->registrarHistorialEstado(
                $idDiario,
                (string) $diario['estado_informe'],
                'Aprobado',
                $idRevisor,
                'Aprobado automáticamente al aprobar el informe semanal de la semana.'
            );
        }

        return count($diarios);
    }

    public function historialEstados(int $idInforme, int $limite = 50): array
    {
        $limite = max(1, min(200, $limite));
        $sql = "SELECT h.*, CONCAT_WS(' ', u.nombres, u.apellidos) AS usuario
                FROM informe_historial_estados h
                JOIN usuarios u ON u.id_usuario = h.id_usuario
                WHERE h.id_informe = :id
                ORDER BY h.fecha_cambio DESC, h.id_historial DESC
                LIMIT " . $limite;
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idInforme]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function historialObservaciones(int $idInforme, int $limite = 200): array
    {
        $limite = max(1, min(500, $limite));
        $sql = "SELECT e.*, CONCAT_WS(' ', u.nombres, u.apellidos) AS usuario,
                       o.seccion, o.observacion
                FROM informe_observacion_eventos e
                JOIN informe_observaciones o ON o.id_observacion = e.id_observacion
                JOIN usuarios u ON u.id_usuario = e.id_usuario
                WHERE o.id_informe = :id
                ORDER BY e.fecha_evento DESC, e.id_evento DESC
                LIMIT " . $limite;
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idInforme]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function actualizarCabeceraRevision(
        int $idInforme,
        int $idVersion,
        int $numero,
        string $hash,
        int $idRevisor,
        string $estado
    ): void {
        $abiertas = $this->contarAbiertas($idInforme);

        $sql = "UPDATE informes
                SET version_actual = :numero,
                    hash_contenido = :hash,
                    id_revisor_actual = :id_revisor,
                    fecha_ultima_revision = NOW(),
                    observaciones_abiertas = :abiertas,
                    estado_informe = :estado" .
                ($estado === 'Aprobado' ? ", fecha_aprobacion = NOW()" : "") .
                " WHERE id_informe = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':numero' => $numero,
            ':hash' => $hash,
            ':id_revisor' => $idRevisor,
            ':abiertas' => $abiertas,
            ':estado' => $estado,
            ':id' => $idInforme,
        ]);
    }

    private function sincronizarAbiertas(int $idInforme): void
    {
        $abiertas = $this->contarAbiertas($idInforme);
        $this->conn->prepare(
            "UPDATE informes SET observaciones_abiertas = :abiertas WHERE id_informe = :id"
        )->execute([':abiertas' => $abiertas, ':id' => $idInforme]);
    }
}
