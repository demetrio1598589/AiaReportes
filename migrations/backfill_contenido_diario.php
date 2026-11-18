<?php
/**
 * Backfill P5 (revisión): construye `contenido_html` para los informes diarios
 * que todavía guardan su contenido en `informe_detalles` e `informe_fotos`.
 *
 * - Idempotente: solo procesa informes diarios con `contenido_html` vacío.
 * - Conserva `informe_detalles` e `informe_fotos` como legado y para las
 *   versiones ya emitidas.
 * - No toca los informes semanales, que mantienen su editor por secciones.
 *
 * Uso por consola:
 *   C:\xampp\php\php.exe migrations\backfill_contenido_diario.php
 *
 * También puede invocarse desde `actualizar-bd.php` mediante
 * `aiaBackfillContenidoDiario($db)`.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && !defined('AIA_MIGRATION_WEB')) {
    http_response_code(403);
    exit('Este script solo puede ejecutarse por consola o desde actualizar-bd.php.');
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../autoload.php';

use App\Utils\HtmlSanitizer;
use Config\Database;

/**
 * @return array{procesados: int, omitidos: int}
 */
function aiaBackfillContenidoDiario(PDO $db): array
{
    $tieneColumnaActualizado = false;
    $stmtCol = $db->query("SHOW COLUMNS FROM informes LIKE 'contenido_actualizado_en'");
    if ($stmtCol && $stmtCol->fetch(PDO::FETCH_ASSOC)) {
        $tieneColumnaActualizado = true;
    }

    $sqlInformes = "SELECT i.id_informe, i.fecha_creacion
                    FROM informes i
                    WHERE i.tipo_informe = 'Diario'
                      AND (i.contenido_html IS NULL OR TRIM(i.contenido_html) = '')
                      AND EXISTS (
                          SELECT 1 FROM informe_detalles d WHERE d.id_informe = i.id_informe
                      )
                    ORDER BY i.id_informe ASC";
    $informes = $db->query($sqlInformes)->fetchAll(PDO::FETCH_ASSOC);

    if (!$informes) {
        return ['procesados' => 0, 'omitidos' => 0];
    }

    $stmtDetalles = $db->prepare(
        "SELECT * FROM informe_detalles WHERE id_informe = ? ORDER BY orden ASC, id_detalle ASC"
    );
    $stmtFotos = $db->prepare(
        "SELECT ruta_archivo, comentario FROM informe_fotos WHERE id_detalle = ? ORDER BY id_foto ASC"
    );

    $sqlUpdate = "UPDATE informes
                  SET contenido_html = :html"
        . ($tieneColumnaActualizado
            ? ", contenido_actualizado_en = COALESCE(contenido_actualizado_en, :actualizado)"
            : '')
        . " WHERE id_informe = :id
            AND (contenido_html IS NULL OR TRIM(contenido_html) = '')";
    $stmtUpdate = $db->prepare($sqlUpdate);

    $procesados = 0;
    $omitidos = 0;

    $db->beginTransaction();
    try {
        foreach ($informes as $informe) {
            $idInforme = (int) $informe['id_informe'];

            $stmtDetalles->execute([$idInforme]);
            $detalles = $stmtDetalles->fetchAll(PDO::FETCH_ASSOC);

            if (!$detalles) {
                $omitidos++;
                continue;
            }

            $bloques = [];
            $numero = 1;

            foreach ($detalles as $detalle) {
                $titulo = trim((string) ($detalle['titulo_actividad'] ?? ''));
                $etiqueta = $titulo !== '' ? $titulo : 'Actividad ' . $numero;
                $bloques[] = '<h3>' . $numero . '. ' . htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') . '</h3>';

                $descripcion = (string) ($detalle['descripcion_actividad'] ?? '');
                if (!empty($detalle['descripcion_es_html'])) {
                    $descripcionHtml = HtmlSanitizer::limpiar($descripcion);
                } else {
                    $descripcionHtml = $descripcion !== ''
                        ? '<p>' . nl2br(htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8'), false) . '</p>'
                        : '';
                }
                if ($descripcionHtml !== '') {
                    $bloques[] = $descripcionHtml;
                }

                $stmtFotos->execute([(int) $detalle['id_detalle']]);
                foreach ($stmtFotos->fetchAll(PDO::FETCH_ASSOC) as $foto) {
                    $ruta = trim((string) ($foto['ruta_archivo'] ?? ''));
                    if ($ruta === '') {
                        continue;
                    }

                    $alt = $titulo !== '' ? $titulo : 'Foto del informe';
                    $comentario = trim((string) ($foto['comentario'] ?? ''));
                    $figura = '<figure>'
                        . '<img src="public/Uploads/informes/' . htmlspecialchars($ruta, ENT_QUOTES, 'UTF-8') . '"'
                        . ' alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '" loading="lazy">';
                    if ($comentario !== '') {
                        $figura .= '<figcaption>' . htmlspecialchars($comentario, ENT_QUOTES, 'UTF-8') . '</figcaption>';
                    }
                    $figura .= '</figure>';
                    $bloques[] = $figura;
                }

                $numero++;
            }

            $html = HtmlSanitizer::limpiar(implode("\n", $bloques));
            if ($html === '') {
                $omitidos++;
                continue;
            }

            $parametros = [':html' => $html, ':id' => $idInforme];
            if ($tieneColumnaActualizado) {
                $parametros[':actualizado'] = $informe['fecha_creacion'] ?: date('Y-m-d H:i:s');
            }
            $stmtUpdate->execute($parametros);

            if ($stmtUpdate->rowCount() > 0) {
                $procesados++;
            } else {
                $omitidos++;
            }
        }

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw new RuntimeException('Backfill interrumpido: ' . $e->getMessage(), 0, $e);
    }

    return ['procesados' => $procesados, 'omitidos' => $omitidos];
}

// Ejecución directa por consola.
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $db = (new Database())->getConnection();
        $resultado = aiaBackfillContenidoDiario($db);
        echo "Backfill de contenido diario finalizado.\n";
        echo "Informes actualizados: {$resultado['procesados']}. Omitidos: {$resultado['omitidos']}.\n";
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
}
