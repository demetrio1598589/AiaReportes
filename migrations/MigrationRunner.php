<?php
/**
 * Ejecutor de migraciones reutilizable por consola y por web.
 *
 * Mantiene el registro en `schema_migrations`, calcula el checksum SHA-256 de
 * cada archivo y divide los .sql en sentencias respetando cadenas, comentarios
 * y la directiva DELIMITER.
 */

declare(strict_types=1);

final class MigrationRunner
{
    private PDO $db;
    private string $dir;
    private bool $force;
    private bool $dryRun;

    /** @var callable(string): void */
    private $logger;

    /** @var callable(string): void */
    private $errorLogger;

    /**
     * @param callable(string): void|null $logger      Recibe cada mensaje de progreso.
     * @param callable(string): void|null $errorLogger Recibe cada error.
     */
    public function __construct(
        PDO $db,
        string $dir,
        bool $force = false,
        bool $dryRun = false,
        ?callable $logger = null,
        ?callable $errorLogger = null
    ) {
        $this->db = $db;
        $this->dir = rtrim($dir, DIRECTORY_SEPARATOR);
        $this->force = $force;
        $this->dryRun = $dryRun;
        $this->logger = $logger ?? static function (string $message): void {
            echo $message;
        };
        $this->errorLogger = $errorLogger ?? static function (string $message): void {
            if (defined('STDERR')) {
                fwrite(STDERR, $message);
                return;
            }
            error_log(trim($message));
        };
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

    /**
     * Estado de cada migración, listo para pintar en consola o en HTML.
     *
     * @return array<int, array{archivo: string, estado: string, detalle: string, checksum_cambiado: bool}>
     */
    public function statusRows(): array
    {
        $applied = $this->applied();
        $rows = [];

        foreach ($this->files() as $file) {
            $checksum = $this->checksum($this->path($file));
            if (!isset($applied[$file])) {
                $rows[] = [
                    'archivo' => $file,
                    'estado' => 'PENDIENTE',
                    'detalle' => 'Se aplicará en la próxima actualización.',
                    'checksum_cambiado' => false,
                ];
                continue;
            }

            $checksumCambiado = $applied[$file]['checksum'] !== $checksum;
            $rows[] = [
                'archivo' => $file,
                'estado' => 'APLICADA',
                'detalle' => 'Aplicada el ' . $applied[$file]['fecha']
                    . ($checksumCambiado ? ' · CHECKSUM CAMBIADO' : ''),
                'checksum_cambiado' => $checksumCambiado,
            ];
        }

        return $rows;
    }

    public function pendingCount(): int
    {
        $pending = 0;
        foreach ($this->statusRows() as $row) {
            if ($row['estado'] === 'PENDIENTE') {
                $pending++;
            }
        }
        return $pending;
    }

    public function status(): void
    {
        $rows = $this->statusRows();
        if (!$rows) {
            $this->log("No hay archivos de migración en {$this->dir}.\n");
            return;
        }

        $this->log(sprintf("%-58s %-12s %s\n", 'MIGRACIÓN', 'ESTADO', 'DETALLE'));
        $this->log(str_repeat('-', 100) . "\n");

        foreach ($rows as $row) {
            $this->log(sprintf(
                "%-58s %-12s %s\n",
                $row['archivo'],
                $row['estado'],
                $row['detalle']
            ));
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
                $this->log("[dry-run] Marcaría como aplicada: {$file}\n");
                continue;
            }
            $this->record($file, $checksum);
            $this->log("Marcada como aplicada (sin ejecutar): {$file}\n");
        }

        if ($pending === 0) {
            $this->log("No hay migraciones pendientes para marcar.\n");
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
                        $this->error("ERROR: {$message} Use --force para continuar.\n");
                        return 1;
                    }
                    $this->error("ADVERTENCIA: {$message} Se continúa por --force.\n");
                }
                continue;
            }

            if ($this->dryRun) {
                $this->log("[dry-run] Ejecutaría: {$file}\n");
                $executed++;
                continue;
            }

            $this->log("Aplicando {$file} ... ");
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
                $this->log("OK\n");
                $executed++;
            } catch (Throwable $e) {
                $this->log("ERROR\n");
                $this->error("Migración {$file}: " . $e->getMessage() . "\n");
                return 1;
            }
        }

        $this->log("\nMigraciones ejecutadas: {$executed}. Ya aplicadas: {$skipped}.\n");

        return 0;
    }

    public function runDataScripts(): int
    {
        $scripts = glob($this->dir . DIRECTORY_SEPARATOR . '*.php') ?: [];
        $scripts = array_values(array_filter(
            $scripts,
            static fn(string $path): bool => !in_array(
                basename($path),
                ['migration.php', 'MigrationRunner.php'],
                true
            )
        ));
        sort($scripts, SORT_NATURAL | SORT_FLAG_CASE);

        if (!$scripts) {
            return 0;
        }

        $php = PHP_BINARY !== '' ? PHP_BINARY : 'php';
        foreach ($scripts as $script) {
            $name = basename($script);
            if ($this->dryRun) {
                $this->log("[dry-run] Ejecutaría script de datos: {$name}\n");
                continue;
            }

            $this->log("Ejecutando script de datos {$name} ...\n");
            $command = escapeshellarg($php) . ' ' . escapeshellarg($script);
            $code = 0;
            passthru($command, $code);
            if ($code !== 0) {
                $this->error("El script {$name} terminó con código {$code}.\n");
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

    private function log(string $message): void
    {
        ($this->logger)($message);
    }

    private function error(string $message): void
    {
        ($this->errorLogger)($message);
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
