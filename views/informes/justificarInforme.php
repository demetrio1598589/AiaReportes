<?php
/**
 * Página retirada: cada informe se genera desde su propio flujo
 * (informe diario con o sin asistencia). Se conserva la ruta para no romper
 * enlaces antiguos y se redirige al informe diario.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base = defined('BASE_PATH') ? BASE_PATH : '/';
header('Location: ' . $base . 'index.php?uri=informes/informeDiario');
exit;
