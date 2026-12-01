<?php

namespace App\Utils;

use App\Models\NotificacionModel;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;
use Throwable;

final class ReportReminderService
{
    private PDO $db;
    private NotificacionModel $notificaciones;

    public function __construct(?PDO $db = null)
    {
        $this->notificaciones = new NotificacionModel($db);
        $this->db = $this->notificaciones->getConnection();
    }

    /**
     * @return array{generadas: int, omitido: bool}
     */
    public function ejecutar(?DateTimeImmutable $ahora = null): array
    {
        $ahora = ($ahora ?? new DateTimeImmutable('now', new DateTimeZone('America/Lima')))
            ->setTimezone(new DateTimeZone('America/Lima'));
        $hoy = $ahora->format('Y-m-d');

        if (!ReportReminderRules::esDiaLaborable($hoy)) {
            return ['generadas' => 0, 'omitido' => true];
        }

        $candidatos = [];
        $this->agregarRecordatoriosRevision($hoy, $candidatos);
        $this->agregarRecordatoriosEnvio($hoy, $candidatos);
        $this->agregarRecordatoriosObservaciones($hoy, $candidatos);

        $generadas = 0;
        foreach ($candidatos as $idUsuario => $eventos) {
            $generadas += $this->crearNotificacionesUsuario((int) $idUsuario, $eventos, $hoy);
        }

        return ['generadas' => $generadas, 'omitido' => false];
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $candidatos
     */
    private function agregarRecordatoriosRevision(string $hoy, array &$candidatos): void
    {
        $destinatarios = $this->destinatariosRevision();
        if (empty($destinatarios['globales']) && empty($destinatarios['proyectos'])) {
            return;
        }

        $sql = "SELECT i.id_informe, i.id_usuario, i.id_proyecto, i.fecha_informe,
                       i.titulo_informe, p.nombre_proyecto,
                       COALESCE(envios.fecha_envio, i.fecha_envio, i.fecha_informe) AS fecha_base
                FROM informes i
                JOIN usuarios autor ON autor.id_usuario = i.id_usuario AND autor.estado = 'Activo'
                LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
                LEFT JOIN (
                    SELECT id_informe, MAX(fecha_cambio) AS fecha_envio
                    FROM informe_historial_estados
                    WHERE estado_nuevo = 'Enviado'
                    GROUP BY id_informe
                ) envios ON envios.id_informe = i.id_informe
                WHERE i.tipo_informe = 'Semanal'
                  AND i.estado_informe IN ('Enviado', 'En Revision')
                ORDER BY fecha_base ASC, i.id_informe ASC";
        $informes = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $pendientesPorRevisor = [];

        foreach ($informes as $informe) {
            $fechaBase = (string) ($informe['fecha_base'] ?? '');
            $fase = ReportReminderRules::faseRevision($fechaBase, $hoy);
            if ($fase === null) {
                continue;
            }

            $idProyecto = (int) ($informe['id_proyecto'] ?? 0);
            $idAutor = (int) $informe['id_usuario'];
            $idInforme = (int) $informe['id_informe'];
            $idRevisores = $destinatarios['globales'];
            foreach ($destinatarios['proyectos'][$idProyecto] ?? [] as $idRevisor) {
                $idRevisores[$idRevisor] = $idRevisor;
            }

            foreach ($idRevisores as $idRevisor) {
                if ($idRevisor === $idAutor) {
                    continue;
                }
                $pendientesPorRevisor[$idRevisor][$idInforme] = [
                    'informe' => $informe,
                    'fase' => $fase,
                ];
            }
        }

        foreach ($pendientesPorRevisor as $idRevisor => $pendientes) {
            $cantidadDiaCuatro = count(array_filter(
                $pendientes,
                static function (array $pendiente): bool {
                    return $pendiente['fase'] === 'dia4';
                }
            ));

            foreach ($pendientes as $idInforme => $pendiente) {
                $informe = $pendiente['informe'];
                $fase = $pendiente['fase'];
                $idProyecto = (int) ($informe['id_proyecto'] ?? 0);
                $proyecto = trim((string) ($informe['nombre_proyecto'] ?? ''));
                $fechaInforme = (string) ($informe['fecha_informe'] ?? '');
                $titulo = trim((string) ($informe['titulo_informe'] ?? ''));
                $nombre = $titulo !== '' ? $titulo : 'Informe semanal';
                $contexto = $proyecto !== '' ? ' · ' . $proyecto : '';
                $contexto .= $fechaInforme !== '' ? ' · semana al ' . date('d/m/Y', strtotime($fechaInforme)) : '';

                if ($fase === 'dia4' && $cantidadDiaCuatro >= 3) {
                    $this->agregarCandidato(
                        $candidatos,
                        (int) $idRevisor,
                        'revision:dia4:' . $idInforme,
                        'Revisar informe semanal pendiente: ' . $nombre . $contexto,
                        $idInforme,
                        $idProyecto,
                        true
                    );
                }

                if ($fase === 'diario') {
                    $this->agregarCandidato(
                        $candidatos,
                        (int) $idRevisor,
                        'revision:diaria:' . $idInforme . ':' . $hoy,
                        'Revisión muy urgente del informe semanal: ' . $nombre . $contexto,
                        $idInforme,
                        $idProyecto,
                        true
                    );
                }
            }
        }
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $candidatos
     */
    private function agregarRecordatoriosEnvio(string $hoy, array &$candidatos): void
    {
        $sql = "SELECT semanas.id_usuario, semanas.semana_fin, dProyecto.id_proyecto,
                       p.nombre_proyecto
                FROM (
                    SELECT d.id_usuario,
                           YEARWEEK(d.fecha_informe, 1) AS semana_numero,
                           MAX(DATE_ADD(d.fecha_informe, INTERVAL (6 - WEEKDAY(d.fecha_informe)) DAY)) AS semana_fin
                    FROM informes d
                    WHERE d.tipo_informe = 'Diario'
                    GROUP BY d.id_usuario, YEARWEEK(d.fecha_informe, 1)
                ) semanas
                JOIN usuarios u ON u.id_usuario = semanas.id_usuario AND u.estado = 'Activo'
                LEFT JOIN informes dProyecto ON dProyecto.id_informe = (
                    SELECT d2.id_informe
                    FROM informes d2
                    WHERE d2.id_usuario = semanas.id_usuario
                      AND d2.tipo_informe = 'Diario'
                      AND YEARWEEK(d2.fecha_informe, 1) = semanas.semana_numero
                    ORDER BY d2.fecha_informe DESC, d2.id_informe DESC
                    LIMIT 1
                )
                LEFT JOIN proyectos p ON p.id_proyecto = dProyecto.id_proyecto
                WHERE DATEDIFF(:hoy, semanas.semana_fin) >= 4
                  AND NOT EXISTS (
                      SELECT 1
                      FROM informes semanal
                      WHERE semanal.id_usuario = semanas.id_usuario
                        AND semanal.tipo_informe = 'Semanal'
                        AND YEARWEEK(semanal.fecha_informe, 1) = semanas.semana_numero
                        AND semanal.estado_informe <> 'Borrador'
                  )
                ORDER BY semanas.semana_fin ASC, semanas.id_usuario ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':hoy' => $hoy]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $semanaFin = (string) $fila['semana_fin'];
            $fase = ReportReminderRules::faseEnvioSemanal($semanaFin, $hoy);
            if ($fase === null) {
                continue;
            }

            $idUsuario = (int) $fila['id_usuario'];
            $idProyecto = (int) ($fila['id_proyecto'] ?? 0);
            $proyecto = trim((string) ($fila['nombre_proyecto'] ?? ''));
            $contexto = $proyecto !== '' ? ' · ' . $proyecto : '';
            $texto = $fase === 'diario'
                ? 'Enviar el informe semanal vencido de la semana al ' . date('d/m/Y', strtotime($semanaFin)) . $contexto
                : 'Recordatorio: enviar el informe semanal de la semana al ' . date('d/m/Y', strtotime($semanaFin)) . $contexto;
            $clave = 'envio:' . $fase . ':' . $idUsuario . ':' . $semanaFin;
            if ($fase === 'diario') {
                $clave .= ':' . $hoy;
            }

            $lunes = (new DateTimeImmutable($semanaFin, new DateTimeZone('America/Lima')))
                ->modify('-6 days')
                ->format('Y-m-d');
            $enlace = 'index.php?uri=informes/informeSemanal&fecha=' . $lunes;
            $this->agregarCandidato($candidatos, $idUsuario, $clave, $texto, 0, $idProyecto, false, $enlace);
        }
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $candidatos
     */
    private function agregarRecordatoriosObservaciones(string $hoy, array &$candidatos): void
    {
        $sql = "SELECT o.id_observacion, o.fecha_registro, i.id_informe, i.id_usuario,
                       i.id_proyecto, i.fecha_informe, i.tipo_informe, i.titulo_informe,
                       p.nombre_proyecto
                FROM informe_observaciones o
                JOIN informes i ON i.id_informe = o.id_informe
                JOIN usuarios u ON u.id_usuario = i.id_usuario AND u.estado = 'Activo'
                LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
                WHERE o.estado_observacion IN ('Pendiente', 'En Proceso')
                  AND o.id_observacion_origen IS NULL
                  AND i.estado_informe IN ('Observado', 'En Correccion')
                ORDER BY o.fecha_registro ASC, o.id_observacion ASC";
        $observaciones = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $porInforme = [];

        foreach ($observaciones as $observacion) {
            $fase = ReportReminderRules::faseObservacion((string) $observacion['fecha_registro'], $hoy);
            if ($fase === null) {
                continue;
            }

            $idUsuario = (int) $observacion['id_usuario'];
            $idInforme = (int) $observacion['id_informe'];
            $idObservacion = (int) $observacion['id_observacion'];
            $clave = 'observacion:' . $fase . ':' . $idObservacion;
            if ($fase === 'diario') {
                $clave .= ':' . $hoy;
            }

            $grupoKey = $idUsuario . ':' . $idInforme . ':' . $fase;
            $porInforme[$grupoKey]['id_usuario'] = $idUsuario;
            $porInforme[$grupoKey]['informe'] = $observacion;
            $porInforme[$grupoKey]['fase'] = $fase;
            $porInforme[$grupoKey]['claves'][] = $clave;
        }

        foreach ($porInforme as $grupo) {
            $informe = $grupo['informe'];
            $proyecto = trim((string) ($informe['nombre_proyecto'] ?? ''));
            $titulo = trim((string) ($informe['titulo_informe'] ?? ''));
            $nombre = $titulo !== '' ? $titulo : 'Informe ' . strtolower((string) $informe['tipo_informe']);
            $contexto = $proyecto !== '' ? ' · ' . $proyecto : '';
            $contexto .= !empty($informe['fecha_informe'])
                ? ' · ' . date('d/m/Y', strtotime((string) $informe['fecha_informe']))
                : '';
            $cantidad = count($grupo['claves']);
            if (($informe['tipo_informe'] ?? '') === 'Semanal') {
                $fechaDestino = (string) $informe['fecha_informe'];
                $lunesDestino = date('Y-m-d', strtotime('monday this week', strtotime($fechaDestino)));
                $enlace = 'index.php?uri=informes/informeSemanal&fecha=' . $lunesDestino;
            } else {
                $enlace = 'index.php?uri=informes/verInformeDiario&id=' . (int) $informe['id_informe'];
            }

            $this->agregarCandidato(
                $candidatos,
                (int) $grupo['id_usuario'],
                $grupo['claves'],
                'Subsanar ' . $cantidad . ' observación(es) pendiente(s) del ' . $nombre . $contexto,
                (int) $informe['id_informe'],
                (int) ($informe['id_proyecto'] ?? 0),
                false,
                $enlace
            );
        }
    }

    /**
     * @return array{globales: array<int, int>, proyectos: array<int, array<int, int>>}
     */
    private function destinatariosRevision(): array
    {
        $sql = "SELECT DISTINCT u.id_usuario, r.nombre_rol, ap.id_proyecto
                FROM usuarios u
                JOIN roles r ON r.id_rol = u.id_rol
                LEFT JOIN asignaciones_proyecto ap ON ap.id_usuario = u.id_usuario
                WHERE u.estado = 'Activo'
                  AND (
                    r.nombre_rol IN ('Admin', 'Gerente_General')
                    OR r.nombre_rol IN ('Jefe_Proyectos', 'Residente_Obra', 'Administrador_Oficina')
                  )";
        $filas = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $globales = [];
        $proyectos = [];

        foreach ($filas as $fila) {
            $idUsuario = (int) $fila['id_usuario'];
            if (in_array($fila['nombre_rol'], ['Admin', 'Gerente_General'], true)) {
                $globales[$idUsuario] = $idUsuario;
                continue;
            }

            $idProyecto = (int) ($fila['id_proyecto'] ?? 0);
            if ($idProyecto > 0) {
                $proyectos[$idProyecto][$idUsuario] = $idUsuario;
            }
        }

        return [
            'globales' => $globales,
            'proyectos' => $proyectos,
        ];
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $candidatos
     * @param string|array<int, string> $claves
     */
    private function agregarCandidato(
        array &$candidatos,
        int $idUsuario,
        $claves,
        string $texto,
        int $idInforme,
        int $idProyecto,
        bool $esRevision,
        ?string $enlace = null
    ): void {
        $clavesUnicas = array_values(array_unique(array_filter(
            array_map('strval', (array) $claves),
            static function (string $clave): bool {
                return trim($clave) !== '';
            }
        )));
        if (empty($clavesUnicas)) {
            return;
        }

        $candidatos[$idUsuario][] = [
            'claves' => $clavesUnicas,
            'texto' => $texto,
            'id_informe' => $idInforme,
            'id_proyecto' => $idProyecto,
            'revision' => $esRevision,
            'enlace' => $enlace ?: ($esRevision
                ? 'index.php?uri=informes/validarInforme&id=' . $idInforme
                : 'index.php?uri=informes/misInformes'),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $eventos
     */
    private function crearNotificacionesUsuario(int $idUsuario, array $eventos, string $hoy): int
    {
        $eventosUnicos = [];
        foreach ($eventos as $evento) {
            $claveGrupo = implode('|', $evento['claves']);
            $eventosUnicos[$claveGrupo] = $evento;
        }
        if (empty($eventosUnicos)) {
            return 0;
        }

        $this->db->beginTransaction();
        try {
            $registrarEvento = $this->db->prepare(
                'INSERT IGNORE INTO notificacion_recordatorio_log
                    (id_destinatario, clave_evento, id_notificacion, fecha_procesamiento)
                 VALUES (:destinatario, :clave, NULL, :fecha)'
            );
            $actualizarEvento = $this->db->prepare(
                'UPDATE notificacion_recordatorio_log
                 SET id_notificacion = :notificacion
                 WHERE id_destinatario = :destinatario AND clave_evento = :clave'
            );

            $eventosNuevos = [];
            foreach ($eventosUnicos as $evento) {
                $clavesNuevas = [];
                foreach ($evento['claves'] as $claveEvento) {
                    $registrarEvento->execute([
                        ':destinatario' => $idUsuario,
                        ':clave' => $claveEvento,
                        ':fecha' => $hoy,
                    ]);
                    if ($registrarEvento->rowCount() === 1) {
                        $clavesNuevas[] = $claveEvento;
                    }
                }
                if (empty($clavesNuevas)) {
                    continue;
                }

                $eventosNuevos[] = [
                    'evento' => $evento,
                    'claves' => $clavesNuevas,
                ];
            }

            if (empty($eventosNuevos)) {
                $this->db->rollBack();
                return 0;
            }

            $informes = [];
            $proyectos = [];
            $tipos = [];
            $mensajes = [];
            foreach ($eventosNuevos as $item) {
                $evento = $item['evento'];
                if ((int) $evento['id_informe'] > 0) {
                    $informes[(int) $evento['id_informe']] = (int) $evento['id_informe'];
                }
                if ((int) $evento['id_proyecto'] > 0) {
                    $proyectos[(int) $evento['id_proyecto']] = (int) $evento['id_proyecto'];
                }
                $tipo = !empty($evento['revision'])
                    ? 'revision'
                    : (str_starts_with((string) $evento['claves'][0], 'observacion:')
                        ? 'observacion'
                        : 'envio');
                $tipos[$tipo] = $tipo;
                $mensajes[] = '- ' . (string) $evento['texto'];
            }

            $asuntos = [
                'revision' => 'Revisión de informes pendientes',
                'observacion' => 'Observaciones pendientes de subsanar',
                'envio' => 'Informes semanales pendientes de envío',
            ];
            $asunto = count($tipos) === 1
                ? ($asuntos[array_key_first($tipos)] ?? 'Recordatorios de informes')
                : 'Recordatorios de informes';
            $enlace = count($tipos) === 1 && isset($tipos['revision'])
                ? 'index.php?uri=informes/validarInforme'
                : (count($tipos) === 1
                    ? 'index.php?uri=informes/misInformes'
                    : 'index.php?uri=informes/gestionInformes');

            $idNotificacion = $this->notificaciones->crear([
                'id_destinatario' => $idUsuario,
                'id_informe' => count($informes) === 1 ? reset($informes) : null,
                'id_proyecto' => count($proyectos) === 1 ? reset($proyectos) : null,
                'tipo' => 'recordatorio',
                'categoria' => 'Recordatorio',
                'asunto' => $asunto,
                'mensaje' => implode("\n", $mensajes),
                'enlace' => $enlace,
            ]);
            foreach ($eventosNuevos as $item) {
                foreach ($item['claves'] as $claveEvento) {
                    $actualizarEvento->execute([
                        ':notificacion' => $idNotificacion,
                        ':destinatario' => $idUsuario,
                        ':clave' => $claveEvento,
                    ]);
                    if ($actualizarEvento->rowCount() !== 1) {
                        throw new RuntimeException('No se pudo vincular el recordatorio con su notificación.');
                    }
                }
            }

            $this->db->commit();
            return 1;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
