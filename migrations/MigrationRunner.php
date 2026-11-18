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

    /**
     * Ejecuta un archivo SQL completo sin registrar migraciones.
     *
     * Se usa para reconciliar una base parcialmente actualizada con
     * `aia_actualizacion.sql`, que verifica por sí mismo qué objetos y
     * registros faltan antes de aplicar cada bloque.
     *
     * @return int Número de sentencias ejecutadas.
     */
    public function runSqlFile(string $path): int
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('No se encontró el archivo SQL: ' . basename($path));
        }

        $statements = $this->split((string) file_get_contents($path));
        if (!$statements) {
            throw new RuntimeException('El archivo SQL no contiene sentencias: ' . basename($path));
        }

        if ($this->dryRun) {
            $this->log('[dry-run] Ejecutaría ' . count($statements) . ' sentencias de ' . basename($path) . ".\n");
            return 0;
        }

        $executed = 0;
        foreach ($statements as $index => $statement) {
            try {
                $this->db->exec($statement);
                $executed++;
            } catch (Throwable $e) {
                throw new RuntimeException(
                    'falló la sentencia #' . ($index + 1) . ' de ' . basename($path) . ': ' . $e->getMessage()
                    . "\nSentencia: " . $this->shorten($statement),
                    0,
                    $e
                );
            }
        }

        return $executed;
    }

    /**
     * Completa las migraciones cuyos objetos ya existen aunque no figuren en
     * `schema_migrations` (por ejemplo, por actualizaciones manuales).
     *
     * Solo actúa sobre las migraciones no idempotentes: verifica el estado
     * real del esquema, crea únicamente lo que falte y registra la migración.
     * No usa procedimientos almacenados, así que funciona donde el usuario de
     * la base no puede crear rutinas.
     *
     * @return array<int, array{archivo: string, detalle: string}>
     */
    public function repairAlreadyApplied(): array
    {
        $applied = $this->applied();
        $resultados = [];

        foreach ($this->files() as $file) {
            if (isset($applied[$file])) {
                continue;
            }

            try {
                $detalle = null;
                if (str_starts_with($file, '003_')) {
                    $detalle = $this->completeMigration003($file);
                } elseif (str_starts_with($file, '013_')) {
                    $detalle = $this->completeMigration013($file);
                }

                if ($detalle !== null) {
                    $resultados[] = ['archivo' => $file, 'detalle' => $detalle];
                }
            } catch (Throwable $e) {
                $resultados[] = [
                    'archivo' => $file,
                    'detalle' => 'no se pudo completar: ' . $e->getMessage(),
                ];
            }
        }

        return $resultados;
    }

    private function completeMigration003(string $file): ?string
    {
        if (!$this->hasColumn('informes', 'id_revisor_actual') || !$this->hasColumn('informes', 'id_area')) {
            return 'omitida: faltan las columnas id_revisor_actual o id_area.';
        }

        $creadas = [];
        if (!$this->hasConstraint('fk_informes_revisor')) {
            $this->db->exec(
                "ALTER TABLE informes
                   ADD CONSTRAINT fk_informes_revisor
                     FOREIGN KEY (id_revisor_actual) REFERENCES usuarios(id_usuario)
                     ON DELETE SET NULL ON UPDATE CASCADE"
            );
            $creadas[] = 'fk_informes_revisor';
        }
        if (!$this->hasConstraint('fk_informes_area')) {
            $this->db->exec(
                "ALTER TABLE informes
                   ADD CONSTRAINT fk_informes_area
                     FOREIGN KEY (id_area) REFERENCES areas_empresa(id_area)
                     ON DELETE SET NULL ON UPDATE CASCADE"
            );
            $creadas[] = 'fk_informes_area';
        }

        $this->record($file, $this->checksum($this->path($file)));

        return $creadas === []
            ? 'registrada: las claves foráneas ya existían.'
            : 'registrada: se crearon ' . implode(', ', $creadas) . '.';
    }

    private function completeMigration013(string $file): ?string
    {
        if (!$this->hasColumn('informes', 'motivo_generacion')) {
            return 'omitida: falta la columna motivo_generacion.';
        }

        $creadas = [];
        foreach (['id_usuario_generador', 'fecha_generacion'] as $columna) {
            if (!$this->hasColumn('informes', $columna)) {
                $creadas[] = $columna;
            }
        }

        $this->db->exec(
            "ALTER TABLE informes
               ADD COLUMN IF NOT EXISTS id_usuario_generador INT NULL AFTER motivo_generacion,
               ADD COLUMN IF NOT EXISTS fecha_generacion DATETIME NULL AFTER id_usuario_generador"
        );

        if (!$this->hasConstraint('fk_informes_generador')) {
            $this->db->exec(
                "ALTER TABLE informes
                   ADD CONSTRAINT fk_informes_generador
                     FOREIGN KEY (id_usuario_generador) REFERENCES usuarios(id_usuario)
                     ON DELETE SET NULL ON UPDATE CASCADE"
            );
            $creadas[] = 'fk_informes_generador';
        }
        if (!$this->hasIndex('informes', 'idx_informes_origen_fecha')) {
            $this->db->exec(
                "ALTER TABLE informes
                   ADD INDEX idx_informes_origen_fecha (origen_informe, fecha_informe)"
            );
            $creadas[] = 'idx_informes_origen_fecha';
        }

        $this->record($file, $this->checksum($this->path($file)));

        return $creadas === []
            ? 'registrada: las columnas, el índice y la clave foránea ya existían.'
            : 'registrada: se crearon ' . implode(', ', $creadas) . '.';
    }

    private function hasColumn(string $table, string $column): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla AND COLUMN_NAME = :columna"
        );
        $stmt->execute([':tabla' => $table, ':columna' => $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function hasIndex(string $table, string $index): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla AND INDEX_NAME = :indice"
        );
        $stmt->execute([':tabla' => $table, ':indice' => $index]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function hasConstraint(string $constraint): bool
    {
        // InnoDB exige nombres de clave foránea únicos por base; se comprueba
        // en todo el esquema para no chocar con una restricción homónima.
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
              WHERE CONSTRAINT_SCHEMA = DATABASE()
                AND CONSTRAINT_NAME = :restriccion
                AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        );
        $stmt->execute([':restriccion' => $constraint]);
        return (int) $stmt->fetchColumn() > 0;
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
            "INSERT INTO schema_migrations (migracion, checksum) VALUES (:migracion, :checksum)
             ON DUPLICATE KEY UPDATE checksum = VALUES(checksum)"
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

            // Directiva DELIMITER al inicio de una línea (puede venir precedida
            // de espacios o saltos de línea acumulados en el buffer).
            if (trim($buffer) === '' && preg_match('/^DELIMITER\s+(\S+)/i', substr($sql, $i), $match)) {
                $delimiter = $match[1];
                $buffer = '';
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
