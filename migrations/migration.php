<?php
/**
 * Ejecutor de migraciones de AiaReportes (consola).
 *
 * Uso:
 *   php migrations/migration.php              Aplica las migraciones SQL pendientes y ejecuta el backfill de datos.
 *   php migrations/migration.php --status     Muestra el estado de cada migración.
 *   php migrations/migration.php --dry-run    Muestra lo que se ejecutaría sin tocar la base.
 *   php migrations/migration.php --baseline   Marca las migraciones existentes como aplicadas sin ejecutarlas.
 *   php migrations/migration.php --force      Continúa aunque el checksum de una migración aplicada haya cambiado.
 *   php migrations/migration.php --no-data    No ejecuta los scripts de datos (backfill).
 *
 * Las migraciones SQL se registran en la tabla `schema_migrations`, de modo que
 * solo se ejecutan una vez por base de datos. La misma lógica se reutiliza en
 * `actualizar-bd.php` para hosting sin acceso por consola.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo puede ejecutarse por consola.\n");
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/MigrationRunner.php';

$options = $argv ?? [];
$flags = array_flip(array_map(
    static fn(string $arg): string => ltrim($arg, '-'),
    array_slice($options, 1)
));

if (isset($flags['help']) || isset($flags['h'])) {
    echo <<<TEXT
Ejecutor de migraciones de AiaReportes

Uso:
  php migrations/migration.php              Aplica migraciones pendientes y ejecuta el backfill.
  php migrations/migration.php --status     Muestra el estado de las migraciones.
  php migrations/migration.php --dry-run    Simula la ejecución sin cambios.
  php migrations/migration.php --baseline   Marca las migraciones existentes como aplicadas.
  php migrations/migration.php --force      Ignora cambios de checksum.
  php migrations/migration.php --no-data    Omite los scripts de datos.

TEXT;
    exit(0);
}

try {
    $db = (new Config\Database())->getConnection();
    if (!$db instanceof PDO) {
        fwrite(STDERR, "No se pudo conectar a la base de datos.\n");
        exit(1);
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Error de conexión: " . $e->getMessage() . "\n");
    exit(1);
}

$runner = new MigrationRunner(
    $db,
    __DIR__,
    isset($flags['force']),
    isset($flags['dry-run'])
);

try {
    $runner->ensureTable();

    if (isset($flags['status'])) {
        $runner->status();
        exit(0);
    }

    if (isset($flags['baseline'])) {
        exit($runner->baseline());
    }

    $code = $runner->run();
    if ($code !== 0) {
        exit($code);
    }

    if (!isset($flags['no-data'])) {
        $code = $runner->runDataScripts();
        if ($code !== 0) {
            exit($code);
        }
    }

    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}
