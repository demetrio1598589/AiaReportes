<?php

namespace App\Models;

require_once __DIR__ . '/../../config/Database.php';

use Config\Database;
use PDO;
use RuntimeException;

/**
 * Construye y persiste snapshots de informes (P4).
 *
 * El snapshot reúne la cabecera, los textos, los objetivos, las actividades,
 * sus fotos y observaciones; los semanales también incluyen sus informes diarios.
 * La versión inicial de los informes existentes se genera con el backfill.
 */
class InformeVersionModel
{
    private $conn;

    public function __construct(?PDO $db = null)
    {
        date_default_timezone_set('America/Lima');
        $this->conn = $db ?: (new Database())->getConnection();
    }

    /**
     * Devuelve la estructura que se almacena en informe_versiones.contenido_json.
     */
    public function construirContenido(int $idInforme, array $observacionesAdicionales = []): array
    {
        $sql = "SELECT i.*, p.nombre_proyecto, a.nombre_area
                FROM informes i
                LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
                LEFT JOIN areas_empresa a ON a.id_area = i.id_area
                WHERE i.id_informe = :id
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idInforme]);
        $informe = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$informe) {
            throw new RuntimeException('No existe el informe ' . $idInforme . '.');
        }

        $stmt = $this->conn->prepare("SELECT * FROM informe_textos WHERE id_informe = :id ORDER BY id_texto ASC LIMIT 1");
        $stmt->execute([':id' => $idInforme]);
        $textos = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $objetivos = [];
        if (!empty($textos['id_texto'])) {
            $stmt = $this->conn->prepare("SELECT * FROM informe_objetivos WHERE id_texto = :id_texto ORDER BY id_objetivo ASC");
            $stmt->execute([':id_texto' => (int) $textos['id_texto']]);
            $objetivos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $objetivosGenerales = [];
        $objetivosEspecificos = [];
        foreach ($objetivos as $objetivo) {
            $descripcion = (string) ($objetivo['descripcion_objetivo'] ?? '');
            if (($objetivo['tipo_objetivo'] ?? '') === 'General') {
                $objetivosGenerales[] = $descripcion;
            } else {
                $objetivosEspecificos[] = $descripcion;
            }
        }

        $stmt = $this->conn->prepare("SELECT * FROM informe_detalles WHERE id_informe = :id ORDER BY orden ASC, id_detalle ASC");
        $stmt->execute([':id' => $idInforme]);
        $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmtFotos = $this->conn->prepare("SELECT ruta_archivo, comentario FROM informe_fotos WHERE id_detalle = :id_detalle ORDER BY id_foto ASC");
        $actividades = [];
        foreach ($detalles as $detalle) {
            $stmtFotos->execute([':id_detalle' => (int) $detalle['id_detalle']]);
            $fotos = [];
            foreach ($stmtFotos->fetchAll(PDO::FETCH_ASSOC) as $foto) {
                $fotos[] = [
                    'ruta' => (string) ($foto['ruta_archivo'] ?? ''),
                    'comentario' => $foto['comentario'] !== null ? (string) $foto['comentario'] : null,
                ];
            }

            $actividades[] = [
                'id_detalle' => (int) $detalle['id_detalle'],
                'titulo' => $detalle['titulo_actividad'] !== null ? (string) $detalle['titulo_actividad'] : null,
                'descripcion' => $detalle['descripcion_actividad'] !== null ? (string) $detalle['descripcion_actividad'] : null,
                'descripcion_es_html' => (int) ($detalle['descripcion_es_html'] ?? 0),
                'orden' => (int) ($detalle['orden'] ?? 1),
                'fotos' => $fotos,
            ];
        }

        $contenido = [
            'meta' => [
                'id_informe' => (int) $informe['id_informe'],
                'tipo_informe' => $informe['tipo_informe'] ?? null,
                'id_asistencia' => $informe['id_asistencia'] !== null ? (int) $informe['id_asistencia'] : null,
                'id_proyecto' => (int) $informe['id_proyecto'],
                'nombre_proyecto' => $informe['nombre_proyecto'] ?? null,
                'fecha_informe' => $informe['fecha_informe'] ?? null,
                'id_area' => $informe['id_area'] !== null ? (int) $informe['id_area'] : null,
                'nombre_area' => $informe['nombre_area'] ?? null,
                'estado_informe' => $informe['estado_informe'] ?? null,
                'origen_informe' => $informe['origen_informe'] ?? 'Normal',
                'version_actual' => (int) ($informe['version_actual'] ?? 0),
            ],
            'titulo' => $informe['titulo_informe'] !== null ? (string) $informe['titulo_informe'] : null,
            'contenido_html' => $informe['contenido_html'] !== null ? (string) $informe['contenido_html'] : null,
            'textos' => [
                'introduccion' => $textos['introduccion'] ?? null,
                'objetivos_generales' => $textos['objetivos_generales'] ?? null,
                'objetivos_especificos' => $textos['objetivos_especificos'] ?? null,
                'conclusiones' => $textos['conclusiones'] ?? null,
                'recomendaciones' => $textos['recomendaciones'] ?? null,
                'lecciones_aprendidas' => $textos['lecciones_aprendidas'] ?? null,
                'incluir_objetivos_especificos' => (int) ($textos['incluir_objetivos_especificos'] ?? 0),
                'incluir_conclusiones' => (int) ($textos['incluir_conclusiones'] ?? 0),
                'incluir_recomendaciones' => (int) ($textos['incluir_recomendaciones'] ?? 0),
                'incluir_lecciones_aprendidas' => (int) ($textos['incluir_lecciones_aprendidas'] ?? 0),
            ],
            'objetivos' => [
                'generales' => $objetivosGenerales,
                'especificos' => $objetivosEspecificos,
            ],
            'actividades' => $actividades,
        ];

        $contenido['revision'] = [
            'observaciones' => array_merge(
                $this->obtenerObservacionesSnapshot($idInforme),
                $observacionesAdicionales
            ),
        ];

        if (($informe['tipo_informe'] ?? '') === 'Semanal') {
            $domingo = (string) $informe['fecha_informe'];
            $lunes = date('Y-m-d', strtotime('monday this week', strtotime($domingo)));
            $stmtDiarios = $this->conn->prepare(
                "SELECT id_informe
                 FROM informes
                 WHERE id_usuario = :id_usuario
                   AND tipo_informe = 'Diario'
                   AND id_proyecto = :id_proyecto
                   AND fecha_informe BETWEEN :lunes AND :domingo
                 ORDER BY fecha_informe ASC, id_informe ASC"
            );
            $stmtDiarios->execute([
                ':id_usuario' => (int) $informe['id_usuario'],
                ':id_proyecto' => (int) $informe['id_proyecto'],
                ':lunes' => $lunes,
                ':domingo' => $domingo,
            ]);

            $contenido['informes_diarios'] = [];
            foreach ($stmtDiarios->fetchAll(PDO::FETCH_COLUMN) as $idDiario) {
                $contenido['informes_diarios'][] = $this->construirContenido((int) $idDiario);
            }
        }

        return $contenido;
    }

    /**
     * Incluye el historial de observaciones para que cada snapshot sea autocontenido.
     */
    private function obtenerObservacionesSnapshot(int $idInforme): array
    {
        $stmt = $this->conn->prepare(
            "SELECT o.id_observacion, o.id_version, v.numero_version, o.seccion,
                    o.id_detalle, o.observacion, o.prioridad, o.estado_observacion,
                    o.id_observacion_origen, o.id_version_subsanacion,
                    o.comentario_subsanacion,
                    o.fecha_registro, o.fecha_subsanacion,
                    oo.id_informe AS id_informe_origen,
                    ov.numero_version AS numero_version_origen,
                    sv.numero_version AS numero_version_subsanacion,
                    CONCAT_WS(' ', u.nombres, u.apellidos) AS revisor
             FROM informe_observaciones o
             JOIN informe_versiones v ON v.id_version = o.id_version
             LEFT JOIN informe_observaciones oo ON oo.id_observacion = o.id_observacion_origen
             LEFT JOIN informe_versiones ov ON ov.id_version = oo.id_version
             LEFT JOIN informe_versiones sv ON sv.id_version = o.id_version_subsanacion
             JOIN usuarios u ON u.id_usuario = o.id_revisor
             WHERE o.id_informe = :id_informe
             ORDER BY o.fecha_registro ASC, o.id_observacion ASC"
        );
        $stmt->execute([':id_informe' => $idInforme]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Serializa el snapshot de forma estable para almacenarlo y calcular su hash.
     */
    public function serializar(array $contenido): string
    {
        $json = json_encode(
            $contenido,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_PRETTY_PRINT
        );

        if ($json === false) {
            throw new RuntimeException('No se pudo serializar el contenido del informe.');
        }

        return $json;
    }

    public function calcularHash(string $contenidoJson): string
    {
        return hash('sha256', $contenidoJson);
    }

    public function siguienteNumero(int $idInforme): int
    {
        $stmt = $this->conn->prepare("SELECT COALESCE(MAX(numero_version), 0) + 1 FROM informe_versiones WHERE id_informe = :id");
        $stmt->execute([':id' => $idInforme]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Inserta una versión inmutable. No modifica la cabecera del informe.
     */
    public function insertarVersion(
        int $idInforme,
        int $numeroVersion,
        int $idAutor,
        string $tipoVersion,
        string $origen,
        string $estadoVersion,
        string $contenidoJson,
        string $hashContenido,
        ?string $comentarioCambio = null,
        ?int $idVersionOrigen = null,
        ?string $fechaCreacion = null
    ): int {
        $sql = "INSERT INTO informe_versiones
                    (id_informe, numero_version, id_autor, tipo_version, origen,
                     estado_version, contenido_json, hash_contenido, comentario_cambio,
                     id_version_origen, fecha_creacion)
                VALUES
                    (:id_informe, :numero_version, :id_autor, :tipo_version, :origen,
                     :estado_version, :contenido_json, :hash_contenido, :comentario_cambio,
                     :id_version_origen, COALESCE(:fecha_creacion, CURRENT_TIMESTAMP))";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id_informe' => $idInforme,
            ':numero_version' => $numeroVersion,
            ':id_autor' => $idAutor,
            ':tipo_version' => $tipoVersion,
            ':origen' => $origen,
            ':estado_version' => $estadoVersion,
            ':contenido_json' => $contenidoJson,
            ':hash_contenido' => $hashContenido,
            ':comentario_cambio' => $comentarioCambio,
            ':id_version_origen' => $idVersionOrigen,
            ':fecha_creacion' => $fechaCreacion,
        ]);

        return (int) $this->conn->lastInsertId();
    }

    /**
     * Adapta el estado del informe al enum permitido por la versión.
     */
    public static function estadoVersionParaInforme(?string $estadoInforme): string
    {
        $permitidos = ['Borrador', 'Enviado', 'En Revision', 'Observado', 'En Correccion', 'Aprobado'];
        if (in_array($estadoInforme, $permitidos, true)) {
            return $estadoInforme;
        }
        return $estadoInforme === 'Archivado' ? 'Aprobado' : 'Borrador';
    }

    public function registrarHistorialEstado(
        int $idInforme,
        ?string $estadoAnterior,
        string $estadoNuevo,
        int $idUsuario,
        ?string $motivo = null,
        ?string $fechaCambio = null
    ): int {
        $sql = "INSERT INTO informe_historial_estados
                    (id_informe, estado_anterior, estado_nuevo, id_usuario, motivo, fecha_cambio)
                VALUES
                    (:id_informe, :estado_anterior, :estado_nuevo, :id_usuario, :motivo,
                     COALESCE(:fecha_cambio, CURRENT_TIMESTAMP))";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id_informe' => $idInforme,
            ':estado_anterior' => $estadoAnterior,
            ':estado_nuevo' => $estadoNuevo,
            ':id_usuario' => $idUsuario,
            ':motivo' => $motivo,
            ':fecha_cambio' => $fechaCambio,
        ]);

        return (int) $this->conn->lastInsertId();
    }

    public function getConnection(): PDO
    {
        return $this->conn;
    }

    /**
     * Lista las versiones de un informe, de la más reciente a la más antigua.
     */
    public function listarVersiones(int $idInforme, int $limite = 10): array
    {
        $limite = max(1, min(100, $limite));
        $sql = "SELECT v.id_version, v.numero_version, v.tipo_version, v.origen,
                       v.estado_version, v.comentario_cambio, v.fecha_creacion,
                       v.id_version_origen, v.hash_contenido,
                       CONCAT_WS(' ', u.nombres, u.apellidos) AS autor
                FROM informe_versiones v
                JOIN usuarios u ON u.id_usuario = v.id_autor
                WHERE v.id_informe = :id
                ORDER BY v.numero_version DESC
                LIMIT " . $limite;
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idInforme]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Devuelve el id de la última versión registrada o null si no existe.
     */
    public function obtenerUltimaVersionId(int $idInforme): ?int
    {
        $stmt = $this->conn->prepare(
            "SELECT id_version FROM informe_versiones
             WHERE id_informe = :id
             ORDER BY numero_version DESC
             LIMIT 1"
        );
        $stmt->execute([':id' => $idInforme]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    /**
     * Devuelve una versión con su snapshot decodificado.
     */
    public function obtenerVersion(int $idVersion): ?array
    {
        $sql = "SELECT v.*, CONCAT_WS(' ', u.nombres, u.apellidos) AS autor
                FROM informe_versiones v
                JOIN usuarios u ON u.id_usuario = v.id_autor
                WHERE v.id_version = :id
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $idVersion]);
        $version = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$version) {
            return null;
        }

        $contenido = json_decode((string) $version['contenido_json'], true);
        $version['contenido'] = is_array($contenido) ? $contenido : [];

        return $version;
    }

    /**
     * Devuelve la versión de un informe por su número (v1, v2, ...).
     */
    public function obtenerVersionPorNumero(int $idInforme, int $numeroVersion): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id_version FROM informe_versiones
             WHERE id_informe = :id AND numero_version = :numero
             LIMIT 1"
        );
        $stmt->execute([':id' => $idInforme, ':numero' => $numeroVersion]);
        $idVersion = $stmt->fetchColumn();

        return $idVersion !== false ? $this->obtenerVersion((int) $idVersion) : null;
    }

    /**
     * Secciones legibles del snapshot para el comparador de versiones.
     *
     * @return array<int, array{seccion:string, valor:string}>
     */
    public function seccionesComparables(array $contenido): array
    {
        $texto = static function ($valor): string {
            $plano = html_entity_decode(strip_tags((string) $valor), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return trim((string) preg_replace('/\s+/u', ' ', $plano));
        };

        $textos = $contenido['textos'] ?? [];
        $objetivos = $contenido['objetivos'] ?? [];

        $objetivosGenerales = $texto($textos['objetivos_generales'] ?? '');
        if ($objetivosGenerales === '' && !empty($objetivos['generales'])) {
            $objetivosGenerales = implode(' · ', array_map($texto, (array) $objetivos['generales']));
        }

        $objetivosEspecificos = $texto($textos['objetivos_especificos'] ?? '');
        if ($objetivosEspecificos === '' && !empty($objetivos['especificos'])) {
            $objetivosEspecificos = implode(' · ', array_map($texto, (array) $objetivos['especificos']));
        }

        $secciones = [
            ['seccion' => 'Título', 'valor' => $texto($contenido['titulo'] ?? '')],
            ['seccion' => 'Contenido general', 'valor' => $texto($contenido['contenido_html'] ?? '')],
            ['seccion' => 'Introducción', 'valor' => $texto($textos['introduccion'] ?? '')],
            ['seccion' => 'Objetivos generales', 'valor' => $objetivosGenerales],
            ['seccion' => 'Objetivos específicos', 'valor' => $objetivosEspecificos],
            ['seccion' => 'Conclusiones', 'valor' => $texto($textos['conclusiones'] ?? '')],
            ['seccion' => 'Recomendaciones', 'valor' => $texto($textos['recomendaciones'] ?? '')],
            ['seccion' => 'Lecciones aprendidas', 'valor' => $texto($textos['lecciones_aprendidas'] ?? '')],
        ];

        $actividades = $contenido['actividades'] ?? [];
        if (is_array($actividades)) {
            foreach (array_values($actividades) as $indice => $actividad) {
                $titulo = $texto($actividad['titulo'] ?? '');
                $descripcion = $texto($actividad['descripcion'] ?? '');
                $fotos = count($actividad['fotos'] ?? []);
                $secciones[] = [
                    'seccion' => 'Actividad ' . ($indice + 1) . ($titulo !== '' ? ': ' . $titulo : ''),
                    'valor' => trim($descripcion . ($fotos > 0 ? ' [' . $fotos . ' foto(s)]' : '')),
                ];
            }
        }

        $observaciones = $contenido['revision']['observaciones'] ?? [];
        if (is_array($observaciones)) {
            foreach (array_values($observaciones) as $indice => $observacion) {
                $detalleObservacion = 'Sección: ' . $texto($observacion['seccion'] ?? 'General')
                    . ' · Prioridad: ' . $texto($observacion['prioridad'] ?? 'Media')
                    . ' · Estado: ' . $texto($observacion['estado_observacion'] ?? 'Pendiente')
                    . ' · ' . $texto($observacion['observacion'] ?? '');
                if (!empty($observacion['id_informe_origen'])) {
                    $detalleObservacion .= ' · Informe semanal #' . (int) $observacion['id_informe_origen'];
                }
                if (!empty($observacion['numero_version_subsanacion'])) {
                    $detalleObservacion .= ' · Subsanada en v' .
                        (int) $observacion['numero_version_subsanacion'];
                }
                $secciones[] = [
                    'seccion' => 'Observación ' . ($indice + 1),
                    'valor' => trim($detalleObservacion),
                ];
            }
        }

        $informesDiarios = $contenido['informes_diarios'] ?? [];
        if (is_array($informesDiarios)) {
            foreach ($informesDiarios as $informeDiario) {
                if (!is_array($informeDiario)) {
                    continue;
                }
                $metaDiario = $informeDiario['meta'] ?? [];
                $idDiario = (int) ($metaDiario['id_informe'] ?? 0);
                $fechaDiario = $texto($metaDiario['fecha_informe'] ?? '');
                $prefijo = 'Diario ' . $fechaDiario . ' (#' . $idDiario . ') · ';
                foreach ($this->seccionesComparables($informeDiario) as $seccionDiaria) {
                    $secciones[] = [
                        'seccion' => $prefijo . $seccionDiaria['seccion'],
                        'valor' => $seccionDiaria['valor'],
                    ];
                }
            }
        }

        return $secciones;
    }

    /**
     * Compara dos versiones y devuelve solo las secciones que cambiaron.
     *
     * @return array{
     *   anterior: array<string, mixed>,
     *   nueva: array<string, mixed>,
     *   secciones: array<int, array{seccion:string, antes:string, despues:string}>
     * }
     */
    public function compararVersiones(int $idVersionA, int $idVersionB): array
    {
        $versionA = $this->obtenerVersion($idVersionA);
        $versionB = $this->obtenerVersion($idVersionB);

        if (!$versionA || !$versionB) {
            throw new RuntimeException('No se encontraron las versiones para comparar.');
        }

        if ((int) $versionA['id_informe'] !== (int) $versionB['id_informe']) {
            throw new RuntimeException('Las versiones pertenecen a informes distintos.');
        }

        if ((int) $versionA['numero_version'] > (int) $versionB['numero_version']) {
            [$versionA, $versionB] = [$versionB, $versionA];
        }

        $seccionesA = $this->seccionesComparables($versionA['contenido']);
        $seccionesB = $this->seccionesComparables($versionB['contenido']);

        $mapaB = [];
        foreach ($seccionesB as $seccion) {
            $mapaB[$seccion['seccion']] = $seccion['valor'];
        }

        $cambios = [];
        $nombresA = [];
        foreach ($seccionesA as $seccion) {
            $nombresA[$seccion['seccion']] = true;
            $antes = $seccion['valor'];
            $despues = $mapaB[$seccion['seccion']] ?? '';
            if ($antes !== $despues) {
                $cambios[] = [
                    'seccion' => $seccion['seccion'],
                    'antes' => $antes,
                    'despues' => $despues,
                ];
            }
        }

        foreach ($seccionesB as $seccion) {
            if (isset($nombresA[$seccion['seccion']])) {
                continue;
            }
            if ($seccion['valor'] !== '') {
                $cambios[] = [
                    'seccion' => $seccion['seccion'],
                    'antes' => '',
                    'despues' => $seccion['valor'],
                ];
            }
        }

        return [
            'anterior' => $versionA,
            'nueva' => $versionB,
            'secciones' => $cambios,
        ];
    }
}
