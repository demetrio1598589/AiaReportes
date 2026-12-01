<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../autoload.php';

try {
    $resultado = (new \App\Utils\ReportReminderService())->ejecutar();
    if ($resultado['omitido']) {
        fwrite(STDOUT, "Recordatorios omitidos: hoy no es día laborable.\n");
        exit(0);
    }

    fwrite(STDOUT, 'Notificaciones de recordatorio creadas: ' . $resultado['generadas'] . PHP_EOL);
} catch (Throwable $e) {
    fwrite(STDERR, 'No se pudieron generar los recordatorios: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
