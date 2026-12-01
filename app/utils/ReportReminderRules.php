<?php

namespace App\Utils;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class ReportReminderRules
{
    private const TIMEZONE = 'America/Lima';

    public static function esDiaLaborable(string $fecha): bool
    {
        return (int) self::fecha($fecha)->format('N') <= 5;
    }

    public static function diasCalendario(string $inicio, string $hoy): int
    {
        $diferencia = self::fecha($inicio)->diff(self::fecha($hoy));

        return max(0, (int) $diferencia->format('%r%a'));
    }

    public static function diasHabiles(string $inicio, string $hoy): int
    {
        $fechaInicio = self::fecha($inicio);
        $fechaFin = self::fecha($hoy);
        $dias = (int) $fechaInicio->diff($fechaFin)->format('%r%a');

        if ($dias <= 0) {
            return 0;
        }

        $semanasCompletas = intdiv($dias, 7);
        $restantes = $dias % 7;
        $habiles = $semanasCompletas * 5;
        $inicioRestantes = $fechaInicio->modify('+' . ($semanasCompletas * 7) . ' days');

        for ($dia = 1; $dia <= $restantes; $dia++) {
            if ((int) $inicioRestantes->modify('+' . $dia . ' days')->format('N') <= 5) {
                $habiles++;
            }
        }

        return $habiles;
    }

    public static function urgenciaRevision(string $fechaEnvio, string $hoy): string
    {
        $fechaBase = self::fecha($fechaEnvio);
        $fechaActual = self::fecha($hoy);
        $dias = self::diasCalendario($fechaEnvio, $hoy);
        $inicioSemanaEnvio = $fechaBase->modify('monday this week');
        $inicioSemanaActual = $fechaActual->modify('monday this week');

        if ($inicioSemanaActual > $inicioSemanaEnvio || $dias >= 7) {
            return 'muy_urgente';
        }

        if ($dias >= 4) {
            return 'medio';
        }

        return 'normal';
    }

    public static function faseRevision(string $fechaEnvio, string $hoy): ?string
    {
        $dias = self::diasCalendario($fechaEnvio, $hoy);

        if ($dias >= 7) {
            return 'diario';
        }

        return $dias >= 4 ? 'dia4' : null;
    }

    public static function faseEnvioSemanal(string $finSemana, string $hoy): ?string
    {
        $dias = self::diasCalendario($finSemana, $hoy);

        if ($dias >= 8) {
            return 'diario';
        }

        return $dias >= 4 ? 'dia4' : null;
    }

    public static function faseObservacion(string $fechaRegistro, string $hoy): ?string
    {
        $dias = self::diasHabiles($fechaRegistro, $hoy);

        if ($dias >= 7) {
            return 'diario';
        }

        return $dias >= 4 ? 'dia4' : null;
    }

    private static function fecha(string $valor): DateTimeImmutable
    {
        $valor = trim($valor);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $valor, $partes)
            || !checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            throw new InvalidArgumentException('La fecha del recordatorio no es válida.');
        }

        try {
            return (new DateTimeImmutable($valor, new DateTimeZone(self::TIMEZONE)))->setTime(0, 0);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('La fecha del recordatorio no es válida.', 0, $e);
        }
    }
}
