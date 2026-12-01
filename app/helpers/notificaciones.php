<?php

namespace App\Helpers;

/**
 * Limita el texto visible sin descartar el mensaje completo para la vista previa.
 *
 * @return array{texto: string, truncado: bool}
 */
function app_notificacion_resumen_mensaje(string $mensaje, int $maxPalabras = 18): array
{
    $mensaje = trim($mensaje);
    if ($mensaje === '') {
        return ['texto' => '', 'truncado' => false];
    }

    $palabras = preg_split('/\s+/u', $mensaje, -1, PREG_SPLIT_NO_EMPTY);
    if ($palabras === false) {
        $palabras = preg_split('/\s+/', $mensaje, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    $maxPalabras = max(1, $maxPalabras);
    if (count($palabras) <= $maxPalabras) {
        return ['texto' => $mensaje, 'truncado' => false];
    }

    return [
        'texto' => implode(' ', array_slice($palabras, 0, $maxPalabras)) . '…',
        'truncado' => true,
    ];
}
