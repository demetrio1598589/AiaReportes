<?php
/**
 * Backfill: aprueba los informes diarios de cada informe semanal ya aprobado.
 *
 * Regla de negocio asociada: un informe semanal no puede aprobarse si quedan
 * diarios de su semana sin aprobar. Este script reconcila los datos previos a
 * esa regla: si un semanal ya está Aprobado, sus diarios (mismo usuario, misma
 * semana) pasan también a Aprobado.
 *
 * - Idempotente: solo afecta diarios con estado distinto de 'Aprobado'.
 * - Usa la fecha del semanal (el domingo) para delimitar la semana: los diarios
 *   caen entre domingo-6 (lunes) y ese domingo.
 * - Registra el cambio en el historial de estados cuando es posible.
 *
 * Uso por consola:
 *   C:\xampp\php\php.exe migrations\backfill_aprobar_diarios_semanal.php
 *
 * También puede invocarse desde `actualizar-bd.php` mediante
 * `aiaBackfillAprobarDiarios($db)`.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && !defined('AIA_MIGRATION_WEB')) {
    http_response_code(403);
    exit('Este script solo puede ejecutarse por consola o desde actualizar-bd.php.');
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../autoload.php';

use App\Models\InformeVersionModel;
use Config\Database;

/**
 * @return array{aprobados: int, historiales: int}
 */
function aiaBackfillAprobarDiarios(PDO $db): array
{
    // Diarios sin aprobar cuyo semanal de la misma semana ya fue aprobado.
    $sql = "SELECT d.id_informe, d.id_usuario, d.estado_informe AS estado_anterior,
                   s.id_informe AS id_semanal, s.id_revisor_actual, s.fecha_aprobacion
            FROM informes d
            JOIN informes s
              ON s.tipo_informe = 'Semanal'
             AND s.estado_informe = 'Aprobado'
             AND s.id_usuario = d.id_usuario
             AND s.id_proyecto = d.id_proyecto
             AND d.fecha_informe BETWEEN DATE_SUB(s.fecha_informe, INTERVAL 6 DAY) AND s.fecha_informe
            WHERE d.tipo_informe = 'Diario'
              AND d.estado_informe <> 'Aprobado'
            ORDER BY d.id_informe ASC";

    $diarios = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    if (!$diarios) {
        return ['aprobados' => 0, 'historiales' => 0];
    }

    $modelo = new InformeVersionModel($db);

    $db->beginTransaction();
    $aprobados = 0;
    $historiales = 0;

    try {
        $stmtActualizar = $db->prepare(
            "UPDATE informes
             SET estado_informe = 'Aprobado',
                 fecha_aprobacion = COALESCE(fecha_aprobacion, NOW())
             WHERE id_informe = :id"
        );

        foreach ($diarios as $diario) {
            $idInforme = (int) $diario['id_informe'];
            $estadoAnterior = (string) $diario['estado_anterior'];

            $stmtActualizar->execute([':id' => $idInforme]);
            $aprobados++;

            // El responsable del cambio es el revisor del semanal; si no consta,
            // se usa el autor del diario (siempre es un usuario válido).
            $idUsuarioHistorial = (int) ($diario['id_revisor_actual'] ?: $diario['id_usuario']);
            $fechaCambio = $diario['fecha_aprobacion'] ?: null;

            try {
                $modelo->registrarHistorialEstado(
                    $idInforme,
                    $estadoAnterior,
                    'Aprobado',
                    $idUsuarioHistorial,
                    'Aprobación automática: el informe semanal de su semana fue aprobado.',
                    $fechaCambio
                );
                $historiales++;
            } catch (Throwable $e) {
                // La trazabilidad no debe detener la reconciliación de datos.
            }
        }

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw new RuntimeException('Backfill de aprobación de diarios falló: ' . $e->getMessage(), 0, $e);
    }

    return ['aprobados' => $aprobados, 'historiales' => $historiales];
}

// Ejecución directa por consola.
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $db = (new Database())->getConnection();
        $resultado = aiaBackfillAprobarDiarios($db);
        if ($resultado['aprobados'] === 0) {
            echo "Backfill de aprobación de diarios: no hay diarios pendientes de aprobación.\n";
        } else {
            echo "Backfill de aprobación de diarios completado.\n";
            echo "Diarios aprobados: {$resultado['aprobados']}\n";
            echo "Historiales registrados: {$resultado['historiales']}\n";
        }
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
}
