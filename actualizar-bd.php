<?php
/**
 * Actualizador web de la base de datos para hosting sin acceso por consola.
 *
 * Uso:
 *   1. Agregue UPDATE_KEY=<clave larga y aleatoria> al archivo .env del hosting.
 *   2. Suba este archivo a la raíz del proyecto y abra /actualizar-bd.php.
 *   3. Ingrese la clave, aplique las migraciones pendientes y ejecute los backfills.
 *   4. Elimine este archivo del hosting cuando termine.
 *
 * Requiere la carpeta migrations/ completa (001–015, MigrationRunner.php y los
 * backfills) y los archivos config/Env.php y config/Database.php.
 *
 * Opcionalmente, si aia_actualizacion.sql está en la raíz se usa para una
 * verificación completa; si no está, las migraciones 003 y 013 se completan
 * con la verificación integrada de MigrationRunner.
 */

declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate');

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
@set_time_limit(300);

require_once __DIR__ . '/config/Env.php';
\Config\Env::load(__DIR__ . '/.env');
require_once __DIR__ . '/config/Database.php';

define('AIA_MIGRATION_WEB', true);

require_once __DIR__ . '/migrations/MigrationRunner.php';
require_once __DIR__ . '/migrations/backfill_versiones_iniciales.php';
require_once __DIR__ . '/migrations/backfill_contenido_diario.php';
require_once __DIR__ . '/migrations/backfill_aprobar_diarios_semanal.php';

use Config\Database;

if (PHP_SAPI === 'cli') {
    fwrite(STDERR, "Este actualizador es para uso web. Use migrations/migration.php por consola.\n");
    exit(1);
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_name('aia_update');
session_start();

/** Escapa texto para HTML. */
function aia_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Detecta errores de columnas, índices o claves foráneas que ya existen. */
function aia_objetos_duplicados(string $texto): bool
{
    return preg_match(
        '/errno: 121|Duplicate key|Duplicate foreign key|Duplicate column|already exists|ya existe/i',
        $texto
    ) === 1;
}

$claveEsperada = trim((string) (\Config\Env::get('UPDATE_KEY') ?? ''));
$autenticado = !empty($_SESSION['aia_update_ok']);
$error = '';
$mensaje = '';
$logs = [];
$statusRows = [];
$pending = 0;
$dbName = '';
$dbVersion = '';
$accion = (string) ($_POST['accion'] ?? '');

if (empty($_SESSION['aia_update_csrf'])) {
    $_SESSION['aia_update_csrf'] = bin2hex(random_bytes(32));
}
$csrf = (string) $_SESSION['aia_update_csrf'];

// --- Autenticación por clave ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salir'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
    header('Location: ' . strtok($_SERVER['REQUEST_URI'] ?? 'actualizar-bd.php', '?'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$autenticado && $claveEsperada !== '') {
    $claveRecibida = (string) ($_POST['clave'] ?? '');
    if (hash_equals($claveEsperada, $claveRecibida)) {
        session_regenerate_id(true);
        $_SESSION['aia_update_ok'] = true;
        $autenticado = true;
        $mensaje = 'Clave correcta. Ya puede actualizar la base de datos.';
    } else {
        usleep(500000);
        $error = 'La clave no es correcta.';
    }
}

// --- Conexión y acciones ---
$db = null;
if ($autenticado && $claveEsperada !== '') {
    try {
        $db = (new Database())->getConnection();
        $dbName = (string) $db->query('SELECT DATABASE()')->fetchColumn();
        $dbVersion = (string) $db->query('SELECT VERSION()')->fetchColumn();
    } catch (Throwable $e) {
        $error = $e->getMessage();
        $db = null;
    }
}

if ($db instanceof PDO) {
    $forzar = $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['forzar'] ?? '') === '1';
    $runner = new MigrationRunner(
        $db,
        __DIR__ . '/migrations',
        $forzar,
        false,
        static function (string $line) use (&$logs): void {
            $logs[] = $line;
        },
        static function (string $line) use (&$logs): void {
            $logs[] = 'ERROR: ' . $line;
        }
    );

    $reconciliar = static function () use ($runner, &$logs): int {
        $rutaConsolidado = __DIR__ . '/aia_actualizacion.sql';

        if (is_file($rutaConsolidado)) {
            try {
                $logs[] = "Ejecutando aia_actualizacion.sql (verifica objetos antes de crearlos)...\n";
                $sentencias = $runner->runSqlFile($rutaConsolidado);
                $logs[] = "aia_actualizacion.sql: {$sentencias} sentencias ejecutadas.\n";
            } catch (Throwable $e) {
                $logs[] = 'No se pudo aplicar aia_actualizacion.sql: ' . $e->getMessage() . "\n";
                $logs[] = "Se continúa con la verificación integrada de 003 y 013.\n";
            }
        } else {
            $logs[] = "aia_actualizacion.sql no está en la raíz: se usa la verificación integrada de 003 y 013.\n";
        }

        try {
            $resultados = $runner->repairAlreadyApplied();
            if ($resultados === []) {
                $logs[] = "Verificación integrada: no había migraciones que completar.\n";
            }
            foreach ($resultados as $resultado) {
                $logs[] = $resultado['archivo'] . ': ' . $resultado['detalle'] . "\n";
            }
        } catch (Throwable $e) {
            $logs[] = 'Verificación integrada: ' . $e->getMessage() . "\n";
        }

        return $runner->run();
    };

    try {
        $runner->ensureTable();

        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && $autenticado
            && in_array($accion, ['aplicar', 'datos', 'todo', 'reconciliar'], true)) {
            if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
                $error = 'Token de seguridad inválido. Recargue la página e intente de nuevo.';
            } else {
                $codigo = 0;

                if ($accion === 'reconciliar') {
                    $codigo = $reconciliar();
                    if ($codigo === 0) {
                        $mensaje = 'Verificación completada. Las migraciones cuyos objetos ya existían quedaron registradas.';
                    } else {
                        $error = 'La verificación terminó, pero queda una migración pendiente que requiere revisión.';
                    }
                }

                if ($accion === 'aplicar' || $accion === 'todo') {
                    $codigo = $runner->run();
                    if ($codigo !== 0 && aia_objetos_duplicados(implode('', $logs))) {
                        $logs[] = "Se detectaron objetos ya existentes. Ejecutando verificación y completado automático...\n";
                        $codigo = $reconciliar();
                    }
                    if ($codigo === 0) {
                        $mensaje = 'Migraciones revisadas correctamente.';
                    } else {
                        $error = 'Una migración falló. Revise el detalle en el registro.';
                    }
                }

                if ($codigo === 0 && ($accion === 'datos' || $accion === 'todo')) {
                    if ($runner->pendingCount() > 0) {
                        $error = 'Todavía hay migraciones pendientes. Aplíquelas antes de ejecutar los backfills.';
                    } else {
                        try {
                            $logs[] = "Ejecutando backfill de versiones iniciales...\n";
                            $versiones = aiaBackfillVersionesIniciales($db);
                            $logs[] = $versiones['creadas'] === 0
                                ? "Backfill P4: no había informes pendientes.\n"
                                : "Backfill P4: {$versiones['creadas']} versiones creadas, {$versiones['historiales']} estados registrados.\n";

                            $logs[] = "Ejecutando backfill de contenido diario...\n";
                            $contenido = aiaBackfillContenidoDiario($db);
                            $logs[] = "Backfill de contenido: {$contenido['procesados']} informes actualizados, {$contenido['omitidos']} omitidos.\n";

                            $logs[] = "Ejecutando backfill de aprobación de diarios...\n";
                            $aprobacion = aiaBackfillAprobarDiarios($db);
                            $logs[] = $aprobacion['aprobados'] === 0
                                ? "Backfill de aprobación: no había diarios pendientes.\n"
                                : "Backfill de aprobación: {$aprobacion['aprobados']} diarios aprobados, {$aprobacion['historiales']} historiales registrados.\n";

                            $mensaje = trim($mensaje . ' Backfills de datos ejecutados correctamente.');
                        } catch (Throwable $e) {
                            $error = 'Falló un backfill de datos: ' . $e->getMessage();
                        }
                    }
                }
            }
        }

        $statusRows = $runner->statusRows();
        $pending = $runner->pendingCount();
    } catch (Throwable $e) {
        $error = 'No se pudo preparar el actualizador: ' . $e->getMessage();
    }
}

$total = count($statusRows);
$aplicadas = $total - $pending;
$logTexto = implode('', $logs);
$archivoActual = basename(__FILE__);
$consolidadoDisponible = is_file(__DIR__ . '/aia_actualizacion.sql');
$sugerirReconciliacion = $error !== '' && aia_objetos_duplicados($logTexto);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Actualizar base de datos - AiaReportes</title>
    <style>
        :root {
            color-scheme: light;
            --azul: #1f4e9c;
            --azul-claro: #e8eefb;
            --texto: #1f2937;
            --suave: #64748b;
            --borde: #d7deea;
            --fondo: #f4f7fc;
            --verde: #15803d;
            --verde-fondo: #e8f7ee;
            --ambar: #b45309;
            --ambar-fondo: #fff5e5;
            --rojo: #b91c1c;
            --rojo-fondo: #fdecec;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px 16px 48px;
            background: var(--fondo);
            color: var(--texto);
            font-family: "Segoe UI", system-ui, -apple-system, Arial, sans-serif;
            line-height: 1.5;
        }

        .contenedor { max-width: 1040px; margin: 0 auto; }

        .cabecera {
            background: linear-gradient(135deg, #123a78, var(--azul));
            color: #fff;
            border-radius: 14px;
            padding: 22px 24px;
            box-shadow: 0 10px 26px rgba(15, 35, 80, .22);
        }

        .cabecera h1 { margin: 0 0 6px; font-size: 1.45rem; }
        .cabecera p { margin: 0; opacity: .88; font-size: .92rem; }

        .panel {
            margin-top: 18px;
            background: #fff;
            border: 1px solid var(--borde);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(15, 35, 80, .05);
        }

        .panel h2 { margin: 0 0 12px; font-size: 1.1rem; color: var(--azul); }

        .aviso {
            border-radius: 10px;
            padding: 12px 14px;
            margin: 0 0 16px;
            font-size: .92rem;
            border: 1px solid transparent;
        }

        .aviso-info { background: var(--azul-claro); border-color: #c4d5f4; color: #183b6e; }
        .aviso-ok { background: var(--verde-fondo); border-color: #b6e3c6; color: var(--verde); }
        .aviso-error { background: var(--rojo-fondo); border-color: #f3c1c1; color: var(--rojo); }
        .aviso-alerta { background: var(--ambar-fondo); border-color: #f3d8ab; color: var(--ambar); }

        .datos-conexion {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 24px;
            font-size: .9rem;
            color: var(--suave);
            margin-top: 12px;
        }

        .datos-conexion strong { color: var(--texto); }

        .resumen {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .resumen .dato {
            border: 1px solid var(--borde);
            border-radius: 10px;
            padding: 12px 14px;
            background: #fbfcff;
        }

        .resumen .dato span { display: block; font-size: .78rem; color: var(--suave); text-transform: uppercase; letter-spacing: .04em; }
        .resumen .dato strong { font-size: 1.35rem; color: var(--azul); }

        table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        th, td { padding: 9px 10px; border-bottom: 1px solid #e8edf5; text-align: left; vertical-align: top; }
        th { background: #f8faff; color: var(--suave); font-size: .76rem; text-transform: uppercase; letter-spacing: .04em; }
        tr:last-child td { border-bottom: 0; }

        .estado { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: .74rem; font-weight: 700; }
        .estado-aplicada { background: var(--verde-fondo); color: var(--verde); }
        .estado-pendiente { background: var(--ambar-fondo); color: var(--ambar); }

        .acciones { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }

        button {
            appearance: none;
            border: 1px solid transparent;
            border-radius: 9px;
            padding: 10px 16px;
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
        }

        button:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(15, 35, 80, .14); }
        button:disabled { opacity: .45; cursor: not-allowed; }

        .btn-primario { background: var(--azul); color: #fff; }
        .btn-secundario { background: #fff; color: var(--azul); border-color: #b9cdf0; }
        .btn-peligro { background: #fff; color: var(--rojo); border-color: #e7b4b4; }

        .registro {
            margin-top: 16px;
            background: #0f172a;
            color: #dbeafe;
            border-radius: 10px;
            padding: 14px 16px;
            font-family: Consolas, "Courier New", monospace;
            font-size: .82rem;
            line-height: 1.55;
            white-space: pre-wrap;
            word-break: break-word;
            overflow-x: auto;
        }

        .pie { margin-top: 18px; font-size: .82rem; color: var(--suave); }

        .form-clave { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; }

        .campo { display: flex; flex-direction: column; gap: 6px; min-width: min(100%, 320px); }
        .campo label { font-size: .82rem; color: var(--suave); font-weight: 600; }
        .campo input {
            padding: 10px 12px;
            border: 1px solid var(--borde);
            border-radius: 9px;
            font-size: .95rem;
            outline: none;
        }
        .campo input:focus { border-color: var(--azul); box-shadow: 0 0 0 3px rgba(31, 78, 156, .14); }

        code { background: #eef2f9; padding: 1px 5px; border-radius: 5px; font-size: .86em; }

        @media (max-width: 640px) {
            body { padding: 14px 10px 32px; }
            .cabecera, .panel { padding: 16px; }
            th, td { padding: 8px 6px; }
            .acciones button { width: 100%; }
        }
    </style>
</head>
<body>
<div class="contenedor">
    <header class="cabecera">
        <h1>Actualizar base de datos</h1>
        <p>AiaReportes · migraciones y datos para hosting sin acceso por consola</p>
    </header>

    <?php if ($claveEsperada === ''): ?>
        <section class="panel">
            <h2>Falta configurar la clave</h2>
            <div class="aviso aviso-alerta">
                No se encontró <code>UPDATE_KEY</code> en el archivo <code>.env</code>. Por seguridad, el
                actualizador permanece bloqueado hasta que defina una clave.
            </div>
            <p>Agregue una línea como esta al <code>.env</code> del hosting (use una clave larga y aleatoria):</p>
            <div class="registro">UPDATE_KEY=una-clave-larga-y-dificil-de-adivinar</div>
            <p class="pie">Después recargue esta página. Al terminar, elimine <code><?= aia_h($archivoActual) ?></code> del hosting.</p>
        </section>
    <?php elseif (!$autenticado): ?>
        <section class="panel">
            <h2>Acceso restringido</h2>
            <p>Ingrese la clave definida en <code>UPDATE_KEY</code> dentro del archivo <code>.env</code>.</p>
            <p style="margin-top:-6px;font-size:.86rem;color:var(--suave);">
                Use una conexión HTTPS: la clave se envía en el formulario.
            </p>
            <?php if ($error !== ''): ?>
                <div class="aviso aviso-error"><?= aia_h($error) ?></div>
            <?php endif; ?>
            <form method="post" class="form-clave" autocomplete="off">
                <div class="campo">
                    <label for="clave">Clave de actualización</label>
                    <input type="password" id="clave" name="clave" required autofocus>
                </div>
                <button type="submit" class="btn-primario">Entrar</button>
            </form>
            <div class="aviso aviso-info" style="margin-top:18px;margin-bottom:0;">
                Haga un respaldo de la base de datos antes de aplicar cambios. Este archivo debe eliminarse
                del hosting después de la actualización.
            </div>
        </section>
    <?php else: ?>
        <section class="panel">
            <div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:center;">
                <div>
                    <h2 style="margin-bottom:4px;">Estado de la base de datos</h2>
                    <div class="datos-conexion">
                        <span>Base: <strong><?= aia_h($dbName) ?></strong></span>
                        <span>Servidor: <strong><?= aia_h($dbVersion) ?></strong></span>
                    </div>
                </div>
                <form method="post" onsubmit="return confirm('¿Cerrar la sesión del actualizador?');">
                    <button type="submit" name="salir" value="1" class="btn-peligro">Salir</button>
                </form>
            </div>

            <?php if ($error !== ''): ?>
                <div class="aviso aviso-error" style="margin-top:16px;"><?= aia_h($error) ?></div>
            <?php endif; ?>
            <?php if ($mensaje !== ''): ?>
                <div class="aviso aviso-ok" style="margin-top:16px;"><?= aia_h($mensaje) ?></div>
            <?php endif; ?>

            <?php if ($total === 0): ?>
                <div class="aviso aviso-alerta" style="margin-top:16px;">
                    No se encontraron archivos <code>.sql</code> en la carpeta <code>migrations/</code>.
                    Verifique que la carpeta se haya subido completa.
                </div>
            <?php else: ?>
                <div class="resumen" style="margin-top:18px;">
                    <div class="dato"><span>Total</span><strong><?= $total ?></strong></div>
                    <div class="dato"><span>Aplicadas</span><strong><?= $aplicadas ?></strong></div>
                    <div class="dato"><span>Pendientes</span><strong><?= $pending ?></strong></div>
                </div>

                <?php if ($pending === 0): ?>
                    <div class="aviso aviso-ok">Todas las migraciones están aplicadas.</div>
                <?php else: ?>
                    <div class="aviso aviso-alerta">
                        Hay <?= $pending ?> migración(es) pendiente(s). Haga un respaldo antes de continuar.
                    </div>
                <?php endif; ?>

                <?php if ($sugerirReconciliacion): ?>
                    <div class="aviso aviso-alerta">
                        <strong>La migración falló porque el objeto ya existe.</strong>
                        Es habitual cuando parte de las actualizaciones se aplicó manualmente: la tabla
                        <code>schema_migrations</code> no lo registra, pero la columna, el índice o la clave foránea
                        ya están creados. El actualizador intenta completarlo automáticamente; si el aviso persiste,
                        pulse <strong>Verificar y completar 001–015</strong>.
                    </div>
                <?php endif; ?>

                <?php if (!$consolidadoDisponible): ?>
                    <div class="aviso aviso-info">
                        No se encontró <code>aia_actualizacion.sql</code> en la raíz del proyecto. La verificación
                        usará el modo integrado, que revisa las claves foráneas y columnas de las migraciones 003
                        y 013. Para comprobar las 15 migraciones con el script completo, súbalo junto a este archivo.
                    </div>
                <?php endif; ?>

                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Migración</th>
                                <th>Estado</th>
                                <th>Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($statusRows as $row): ?>
                            <tr>
                                <td><code><?= aia_h($row['archivo']) ?></code></td>
                                <td>
                                    <span class="estado <?= $row['estado'] === 'APLICADA' ? 'estado-aplicada' : 'estado-pendiente' ?>">
                                        <?= aia_h($row['estado']) ?>
                                    </span>
                                </td>
                                <td><?= aia_h($row['detalle']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form method="post" class="acciones"
                    onsubmit="return confirm('Se modificarán datos de la base. ¿Desea continuar?');">
                    <input type="hidden" name="csrf" value="<?= aia_h($csrf) ?>">
                    <button type="submit" name="accion" value="aplicar" class="btn-primario"
                        <?= $pending === 0 ? 'disabled' : '' ?>>
                        Aplicar migraciones pendientes
                    </button>
                    <button type="submit" name="accion" value="todo" class="btn-secundario">
                        Aplicar todo (migraciones + backfills)
                    </button>
                    <button type="submit" name="accion" value="datos" class="btn-secundario"
                        <?= $pending > 0 ? 'disabled' : '' ?>>
                        Ejecutar solo backfills de datos
                    </button>
                    <button type="submit" name="accion" value="reconciliar" class="btn-secundario">
                        Verificar y completar 001–015
                    </button>
                    <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;color:var(--suave);width:100%;">
                        <input type="checkbox" name="forzar" value="1" style="width:auto;">
                        Forzar si el checksum de una migración ya aplicada cambió (solo si está seguro)
                    </label>
                </form>

                <p class="pie" style="margin-top:10px;">
                    <strong>Verificar y completar 001–015</strong> comprueba columnas, índices y claves foráneas
                    antes de crearlas, registra las migraciones que ya estaban aplicadas manualmente y después
                    aplica lo que siga pendiente. Funciona aunque no se haya subido <code>aia_actualizacion.sql</code>:
                    en ese caso usa la verificación integrada de 003 y 013. Además, se ejecuta sola cuando una
                    migración falla por un objeto duplicado.
                </p>

                <?php if ($logTexto !== ''): ?>
                    <h2 style="margin-top:20px;">Registro de la ejecución</h2>
                    <pre class="registro"><?= aia_h($logTexto) ?></pre>
                <?php endif; ?>
            <?php endif; ?>

            <div class="aviso aviso-info" style="margin-top:18px;margin-bottom:0;">
                <strong>Importante:</strong> elimine <code><?= aia_h($archivoActual) ?></code> del hosting
                cuando termine. La clave <code>UPDATE_KEY</code> también puede quitarse del <code>.env</code>.
            </div>
        </section>

        <p class="pie">
            Los backfills son idempotentes: si una ejecución se interrumpe, puede repetirla sin duplicar datos.
            Si el hosting corta la ejecución por tiempo, aplique primero las migraciones y luego ejecute los
            backfills por separado.
        </p>
    <?php endif; ?>
</div>
</body>
</html>
