<?php
/**
 * Ejecutor de migraciones de AiaReportes.
 *
 * Uso (siempre por consola):
 *   php migrations/migration.php              Aplica las migraciones SQL pendientes y ejecuta el backfill de datos.
 *   php migrations/migration.php --status     Muestra el estado de cada migración.
 *   php migrations/migration.php --dry-run    Muestra lo que se ejecutaría sin tocar la base.
 *   php migrations/migration.php --baseline   Marca las migraciones existentes como aplicadas sin ejecutarlas.
 *   php migrations/migration.php --force      Continúa aunque el checksum de una migración aplicada haya cambiado.
 *   php migrations/migration.php --no-data    No ejecuta los scripts de datos (backfill).
 *
 * Las migraciones SQL se registran en la tabla `schema_migrations`, de modo que
 * solo se ejecutan una vez por base de datos.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo puede ejecutarse por consola.\n");
}

require_once __DIR__ . '/../config/Database.php';

final class MigrationRunner
{
    private PDO $db;
    private string $dir;
    private bool $force;
    private bool $dryRun;

    public function __construct(PDO $db, string $dir, bool $force = false, bool $dryRun = false)
    {
        $this->db = $db;
        $this->dir = rtrim($dir, DIRECTORY_SEPARATOR);
        $this->force = $force;
        $this->dryRun = $dryRun;
    }

    public function ensureTable(): void
    {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS `schema_migrations` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `migracion` VARCHAR(255) NOT NULL,
                `checksum` CHAR(64) NOT NULL,
                `fecha_aplicacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_schema_migrations_migracion` (`migracion`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /**
     * @return array<string, array{checksum: string, fecha: string}>
     */
    public function applied(): array
    {
        $rows = $this->db->query(
            "SELECT migracion, checksum, fecha_aplicacion FROM schema_migrations ORDER BY migracion"
        )->fetchAll(PDO::FETCH_ASSOC);

        $applied = [];
        foreach ($rows as $row) {
            $applied[$row['migracion']] = [
                'checksum' => $row['checksum'],
                'fecha' => $row['fecha_aplicacion'],
            ];
        }
        return $applied;
    }

    /**
     * @return string[] Nombres de archivo .sql ordenados.
     */
    public function files(): array
    {
        $files = glob($this->dir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        $names = array_map('basename', $files);
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);
        return $names;
    }

    public function status(): void
    {
        $applied = $this->applied();
        $files = $this->files();

        if (!$files) {
            echo "No hay archivos de migración en {$this->dir}.\n";
            return;
        }

        printf("%-58s %-12s %s\n", 'MIGRACIÓN', 'ESTADO', 'DETALLE');
        echo str_repeat('-', 100) . "\n";

        foreach ($files as $file) {
            $checksum = $this->checksum($this->path($file));
            if (!isset($applied[$file])) {
                printf("%-58s %-12s %s\n", $file, 'PENDIENTE', '-');
                continue;
            }

            $detail = 'aplicada ' . $applied[$file]['fecha'];
            if ($applied[$file]['checksum'] !== $checksum) {
                $detail .= ' | CHECKSUM CAMBIADO';
            }
            printf("%-58s %-12s %s\n", $file, 'APLICADA', $detail);
        }
    }

    public function baseline(): int
    {
        $applied = $this->applied();
        $pending = 0;

        foreach ($this->files() as $file) {
            if (isset($applied[$file])) {
                continue;
            }
            $pending++;
            $checksum = $this->checksum($this->path($file));
            if ($this->dryRun) {
                echo "[dry-run] Marcaría como aplicada: {$file}\n";
                continue;
            }
            $this->record($file, $checksum);
            echo "Marcada como aplicada (sin ejecutar): {$file}\n";
        }

        if ($pending === 0) {
            echo "No hay migraciones pendientes para marcar.\n";
        }

        return 0;
    }

    public function run(): int
    {
        $applied = $this->applied();
        $files = $this->files();
        $executed = 0;
        $skipped = 0;

        foreach ($files as $file) {
            $path = $this->path($file);
            $checksum = $this->checksum($path);

            if (isset($applied[$file])) {
                $skipped++;
                if ($applied[$file]['checksum'] !== $checksum) {
                    $message = "El checksum de {$file} cambió después de aplicarse.";
                    if (!$this->force) {
                        fwrite(STDERR, "ERROR: {$message} Use --force para continuar.\n");
                        return 1;
                    }
                    fwrite(STDERR, "ADVERTENCIA: {$message} Se continúa por --force.\n");
                }
                continue;
            }

            if ($this->dryRun) {
                echo "[dry-run] Ejecutaría: {$file}\n";
                $executed++;
                continue;
            }

            echo "Aplicando {$file} ... ";
            try {
                $statements = $this->split((string) file_get_contents($path));
                foreach ($statements as $index => $statement) {
                    try {
                        $this->db->exec($statement);
                    } catch (Throwable $e) {
                        throw new RuntimeException(
                            "falló la sentencia #" . ($index + 1) . ": " . $e->getMessage()
                            . "\nSentencia: " . $this->shorten($statement),
                            0,
                            $e
                        );
                    }
                }
                $this->record($file, $checksum);
                echo "OK\n";
                $executed++;
            } catch (Throwable $e) {
                echo "ERROR\n";
                fwrite(STDERR, "Migración {$file}: " . $e->getMessage() . "\n");
                return 1;
            }
        }

        echo "\nMigraciones ejecutadas: {$executed}. Ya aplicadas: {$skipped}.\n";

        return 0;
    }

    public function runDataScripts(): int
    {
        $scripts = glob($this->dir . DIRECTORY_SEPARATOR . '*.php') ?: [];
        $scripts = array_values(array_filter(
            $scripts,
            static fn(string $path): bool => basename($path) !== basename(__FILE__)
        ));
        sort($scripts, SORT_NATURAL | SORT_FLAG_CASE);

        if (!$scripts) {
            return 0;
        }

        $php = PHP_BINARY !== '' ? PHP_BINARY : 'php';
        foreach ($scripts as $script) {
            $name = basename($script);
            if ($this->dryRun) {
                echo "[dry-run] Ejecutaría script de datos: {$name}\n";
                continue;
            }

            echo "Ejecutando script de datos {$name} ...\n";
            $command = escapeshellarg($php) . ' ' . escapeshellarg($script);
            $code = 0;
            passthru($command, $code);
            if ($code !== 0) {
                fwrite(STDERR, "El script {$name} terminó con código {$code}.\n");
                return 1;
            }
        }

        return 0;
    }

    private function path(string $file): string
    {
        return $this->dir . DIRECTORY_SEPARATOR . $file;
    }

    private function checksum(string $path): string
    {
        $hash = hash_file('sha256', $path);
        if ($hash === false) {
            throw new RuntimeException("No se pudo calcular el checksum de {$path}.");
        }
        return $hash;
    }

    private function record(string $file, string $checksum): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO schema_migrations (migracion, checksum) VALUES (:migracion, :checksum)"
        );
        $stmt->execute([':migracion' => $file, ':checksum' => $checksum]);
    }

    private function shorten(string $sql, int $max = 220): string
    {
        $sql = preg_replace('/\s+/', ' ', trim($sql)) ?? $sql;
        return strlen($sql) > $max ? substr($sql, 0, $max) . '...' : $sql;
    }

    /**
     * Divide un archivo SQL en sentencias, respetando cadenas, identificadores
     * y comentarios. Soporta la directiva DELIMITER por si se usa en el futuro.
     *
     * @return string[]
     */
    private function split(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $delimiter = ';';
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            // Comentarios de línea: -- (seguido de espacio/control) o #
            if (!$inSingle && !$inDouble && !$inBacktick && !$inBlockComment) {
                if (!$inLineComment && $char === '-' && $next === '-'
                    && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if (!$inLineComment && $char === '#') {
                    $inLineComment = true;
                    continue;
                }
                if (!$inLineComment && $char === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
            }

            if ($inLineComment) {
                if ($char === "\n") {
                    $inLineComment = false;
                    $buffer .= "\n";
                }
                continue;
            }

            if ($inBlockComment) {
                if ($char === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            if ($inSingle) {
                $buffer .= $char;
                if ($char === '\\' && $next !== '') {
                    $buffer .= $next;
                    $i++;
                } elseif ($char === "'") {
                    if ($next === "'") {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inSingle = false;
                    }
                }
                continue;
            }

            if ($inDouble) {
                $buffer .= $char;
                if ($char === '\\' && $next !== '') {
                    $buffer .= $next;
                    $i++;
                } elseif ($char === '"') {
                    if ($next === '"') {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inDouble = false;
                    }
                }
                continue;
            }

            if ($inBacktick) {
                $buffer .= $char;
                if ($char === '`') {
                    if ($next === '`') {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inBacktick = false;
                    }
                }
                continue;
            }

            if ($char === "'") {
                $inSingle = true;
                $buffer .= $char;
                continue;
            }
            if ($char === '"') {
                $inDouble = true;
                $buffer .= $char;
                continue;
            }
            if ($char === '`') {
                $inBacktick = true;
                $buffer .= $char;
                continue;
            }

            // Directiva DELIMITER al inicio de una línea.
            if ($buffer === '' && preg_match('/^DELIMITER\s+(\S+)/i', substr($sql, $i), $match)) {
                $delimiter = $match[1];
                $i += strlen($match[0]) - 1;
                continue;
            }

            if ($delimiter !== ';' && substr($sql, $i, strlen($delimiter)) === $delimiter) {
                $this->pushStatement($statements, $buffer);
                $buffer = '';
                $i += strlen($delimiter) - 1;
                continue;
            }

            if ($delimiter === ';' && $char === ';') {
                $this->pushStatement($statements, $buffer);
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        $this->pushStatement($statements, $buffer);
        return $statements;
    }

    /**
     * @param string[] $statements
     */
    private function pushStatement(array &$statements, string $statement): void
    {
        $statement = trim($statement);
        if ($statement !== '') {
            $statements[] = $statement;
        }
    }
}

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
