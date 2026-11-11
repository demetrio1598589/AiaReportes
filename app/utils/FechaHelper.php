<?php
namespace App\Utils;

use DateTimeImmutable;
use DateTimeZone;
use Exception;

/**
 * Formato de fechas en español para la interfaz.
 *
 * Los valores almacenados y los filtros siguen usando YYYY-MM-DD.
 * Este helper es solo de presentación.
 */
class FechaHelper
{
    private const DIAS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    private const DIAS_CORTOS = [
        1 => 'Lun',
        2 => 'Mar',
        3 => 'Mié',
        4 => 'Jue',
        5 => 'Vie',
        6 => 'Sáb',
        7 => 'Dom',
    ];

    private const MESES = [
        1 => 'enero',
        2 => 'febrero',
        3 => 'marzo',
        4 => 'abril',
        5 => 'mayo',
        6 => 'junio',
        7 => 'julio',
        8 => 'agosto',
        9 => 'septiembre',
        10 => 'octubre',
        11 => 'noviembre',
        12 => 'diciembre',
    ];

    /**
     * Devuelve una fecha larga con día de la semana.
     * Ejemplo: Martes 10 de noviembre de 2026.
     */
    public static function conDiaSemana(?string $fecha): string
    {
        $dt = self::parse($fecha);
        if (!$dt) {
            return $fecha !== null ? $fecha : '';
        }

        return sprintf(
            '%s %d de %s de %s',
            self::DIAS[(int) $dt->format('N')],
            (int) $dt->format('j'),
            self::MESES[(int) $dt->format('n')],
            $dt->format('Y')
        );
    }

    /**
     * Devuelve el nombre del día de la semana.
     * Ejemplo: Martes.
     */
    public static function diaSemana(?string $fecha): string
    {
        $dt = self::parse($fecha);
        return $dt ? self::DIAS[(int) $dt->format('N')] : '';
    }

    /**
     * Devuelve el día de la semana en mayúsculas.
     * Ejemplo: MARTES.
     */
    public static function diaSemanaMayusculas(?string $fecha): string
    {
        return mb_strtoupper(self::diaSemana($fecha), 'UTF-8');
    }

    /**
     * Devuelve el día de la semana abreviado.
     * Ejemplo: Mar.
     */
    public static function diaSemanaCorto(?string $fecha): string
    {
        $dt = self::parse($fecha);
        return $dt ? self::DIAS_CORTOS[(int) $dt->format('N')] : '';
    }

    /**
     * Devuelve día de la semana abreviado con día y mes.
     * Ejemplo: Mar 10/11.
     */
    public static function formatoDiaMesConDia(?string $fecha): string
    {
        $dt = self::parse($fecha);
        if (!$dt) {
            return $fecha !== null ? $fecha : '';
        }

        return sprintf(
            "%s\u{00A0}%s",
            self::DIAS_CORTOS[(int) $dt->format('N')],
            $dt->format('d/m')
        );
    }

    /**
     * Devuelve una fecha corta con día de la semana.
     * Ejemplo: Mar 10/11/2026.
     */
    public static function formatoCortoConDia(?string $fecha): string
    {
        $dt = self::parse($fecha);
        if (!$dt) {
            return $fecha !== null ? $fecha : '';
        }

        return sprintf(
            "%s\u{00A0}%s",
            self::DIAS_CORTOS[(int) $dt->format('N')],
            $dt->format('d/m/Y')
        );
    }

    /**
     * Devuelve una fecha media con día de la semana y mes abreviado.
     * Ejemplo: Mar 10 nov 2026.
     */
    public static function formatoMedioConDia(?string $fecha): string
    {
        $dt = self::parse($fecha);
        if (!$dt) {
            return $fecha !== null ? $fecha : '';
        }

        $mes = self::MESES[(int) $dt->format('n')];
        return sprintf(
            '%s %d %s %s',
            self::DIAS_CORTOS[(int) $dt->format('N')],
            (int) $dt->format('j'),
            mb_substr($mes, 0, 3, 'UTF-8'),
            $dt->format('Y')
        );
    }

    /**
     * Devuelve solo la fecha en formato dd/mm/aaaa.
     * Se usa cuando el día de la semana ya se muestra por separado.
     */
    public static function fechaCorta(?string $fecha): string
    {
        $dt = self::parse($fecha);
        return $dt ? $dt->format('d/m/Y') : '';
    }

    /**
     * Normaliza una fecha a YYYY-MM-DD para filtros o atributos datetime.
     */
    public static function fechaISO(?string $fecha): string
    {
        $dt = self::parse($fecha);
        return $dt ? $dt->format('Y-m-d') : '';
    }

    /**
     * Devuelve la fecha y hora con día de la semana.
     * Ejemplo: Martes 10 de noviembre de 2026, 14:35.
     */
    public static function fechaHoraConDia(?string $fechaHora): string
    {
        $dt = self::parse($fechaHora);
        if (!$dt) {
            return $fechaHora !== null ? $fechaHora : '';
        }

        return self::conDiaSemana($dt->format('Y-m-d')) . ', ' . $dt->format('H:i');
    }

    private static function parse(?string $fecha): ?DateTimeImmutable
    {
        if ($fecha === null) {
            return null;
        }

        $fecha = trim($fecha);
        if ($fecha === '') {
            return null;
        }

        $zona = new DateTimeZone('America/Lima');
        $tieneHora = preg_match('/\d{1,2}:\d{2}/', $fecha) === 1;

        // Intentar primero el formato de fecha puro para evitar desplazamientos.
        if (!$tieneHora) {
            $soloFecha = DateTimeImmutable::createFromFormat('!Y-m-d', substr($fecha, 0, 10), $zona);
            $errores = DateTimeImmutable::getLastErrors();

            if (
                $soloFecha !== false
                && ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0))
            ) {
                return $soloFecha;
            }
        }

        try {
            return new DateTimeImmutable($fecha, $zona);
        } catch (Exception $e) {
            return null;
        }
    }
}
