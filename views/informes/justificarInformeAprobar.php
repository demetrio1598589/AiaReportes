<?php
/**
 * Página reemplazada por la lista de informes generados.
 * Se conserva la ruta para no romper enlaces antiguos.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base = defined('BASE_PATH') ? BASE_PATH : '/';
header('Location: ' . $base . 'index.php?uri=informes/generados');
exit;
