<?php
/**
 * Backfill P4: crea la versión inicial de cada informe existente.
 *
 * - Idempotente: solo procesa informes sin versiones.
 * - Usa una única transacción para no dejar informes a medias.
 * - Registra también el estado inicial en informe_historial_estados.
 *
 * Uso:
 *   C:\xampp\php\php.exe migrations\backfill_versiones_iniciales.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse por consola.');
}

require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../app/models/InformeVersionModel.php';

use App\Models\InformeVersionModel;
use Config\Database;

$db = (new Database())->getConnection();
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
    echo "Backfill P4: no hay informes pendientes de versión inicial.\n";
    exit(0);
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
    fwrite(STDERR, "Backfill P4 falló: " . $e->getMessage() . "\n");
    exit(1);
}

echo "Backfill P4 completado.\n";
echo "Versiones iniciales creadas: {$creadas}\n";
echo "Estados iniciales registrados: {$historiales}\n";
