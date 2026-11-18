<?php
/**
 * Backfill P4: crea la versión inicial de cada informe existente.
 *
 * - Idempotente: solo procesa informes sin versiones.
 * - Usa una única transacción para no dejar informes a medias.
 * - Registra también el estado inicial en informe_historial_estados.
 *
 * Uso por consola:
 *   C:\xampp\php\php.exe migrations\backfill_versiones_iniciales.php
 *
 * También puede invocarse desde `actualizar-bd.php` mediante
 * `aiaBackfillVersionesIniciales($db)`.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && !defined('AIA_MIGRATION_WEB')) {
    http_response_code(403);
    exit('Este script solo puede ejecutarse por consola o desde actualizar-bd.php.');
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../app/models/InformeVersionModel.php';

use App\Models\InformeVersionModel;
use Config\Database;

/**
 * @return array{creadas: int, historiales: int}
 */
function aiaBackfillVersionesIniciales(PDO $db): array
{
    $modelo = new InformeVersionModel($db);

    $sql = "SELECT i.id_informe, i.id_usuario, i.estado_informe, i.version_actual,
                   i.fecha_creacion
            FROM informes i
            WHERE NOT EXISTS (
                SELECT 1 FROM informe_versiones v WHERE v.id_informe = i.id_informe
            )
            ORDER BY i.id_informe ASC";
    $informes = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    if (!$informes) {
        return ['creadas' => 0, 'historiales' => 0];
    }

    $creadas = 0;
    $historiales = 0;

    $db->beginTransaction();
    try {
        $stmtHistorial = $db->prepare("SELECT COUNT(*) FROM informe_historial_estados WHERE id_informe = :id");
        $stmtActualizar = $db->prepare(
            "UPDATE informes
             SET version_actual = :numero, hash_contenido = :hash
             WHERE id_informe = :id"
        );

        foreach ($informes as $informe) {
            $idInforme = (int) $informe['id_informe'];
            $idAutor = (int) $informe['id_usuario'];
            $numeroVersion = max(1, (int) $informe['version_actual']);
            $estadoInforme = (string) $informe['estado_informe'];
            $fechaCreacion = $informe['fecha_creacion'] ?: null;

            $contenido = $modelo->construirContenido($idInforme);
            $json = $modelo->serializar($contenido);
            $hash = $modelo->calcularHash($json);

            $modelo->insertarVersion(
                $idInforme,
                $numeroVersion,
                $idAutor,
                'Sistema',
                'Sistema',
                InformeVersionModel::estadoVersionParaInforme($estadoInforme),
                $json,
                $hash,
                'Versión inicial generada durante la migración P4.',
                null,
                $fechaCreacion
            );

            $stmtActualizar->execute([
                ':numero' => $numeroVersion,
                ':hash' => $hash,
                ':id' => $idInforme,
            ]);

            $stmtHistorial->execute([':id' => $idInforme]);
            if ((int) $stmtHistorial->fetchColumn() === 0) {
                $modelo->registrarHistorialEstado(
                    $idInforme,
                    null,
                    $estadoInforme,
                    $idAutor,
                    'Estado conservado durante la migración P4.',
                    $fechaCreacion
                );
                $historiales++;
            }

            $creadas++;
        }

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw new RuntimeException('Backfill P4 falló: ' . $e->getMessage(), 0, $e);
    }

    return ['creadas' => $creadas, 'historiales' => $historiales];
}

// Ejecución directa por consola.
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $db = (new Database())->getConnection();
        $resultado = aiaBackfillVersionesIniciales($db);
        if ($resultado['creadas'] === 0) {
            echo "Backfill P4: no hay informes pendientes de versión inicial.\n";
        } else {
            echo "Backfill P4 completado.\n";
            echo "Versiones iniciales creadas: {$resultado['creadas']}\n";
            echo "Estados iniciales registrados: {$resultado['historiales']}\n";
        }
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
}
