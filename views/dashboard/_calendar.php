<?php
$calendarPrimerDia = $inicioCalendario;
$calendarFin = $finMes;
$calendarOffset = (int) date('N', strtotime($calendarPrimerDia)) - 1;
$calendarDias = (int) ((strtotime($calendarFin) - strtotime($calendarPrimerDia)) / 86400) + 1;
$calendarDiasSemanaFin = 7 - (int) date('N', strtotime($calendarFin));
$calendarDiasSemana = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
?>
<div class="executive-calendar-grid" role="grid" aria-label="Calendario <?= htmlspecialchars(date('m/Y', strtotime($mes . '-01')), ENT_QUOTES, 'UTF-8') ?><?= $incluyeSemanasPrevias ? ' con dos semanas completas anteriores' : '' ?>">
    <?php foreach ($calendarDiasSemana as $diaSemana): ?>
        <span class="executive-calendar-weekday" role="columnheader"><?= htmlspecialchars($diaSemana, ENT_QUOTES, 'UTF-8') ?></span>
    <?php endforeach; ?>

    <?php for ($espacio = 0; $espacio < $calendarOffset; $espacio++): ?>
        <span class="executive-calendar-empty" aria-hidden="true"></span>
    <?php endfor; ?>

    <?php for ($numeroDia = 0; $numeroDia < $calendarDias; $numeroDia++): ?>
        <?php
        $fechaDia = date('Y-m-d', strtotime($calendarPrimerDia . ' +' . $numeroDia . ' days'));
        $actividadDia = $resumenDias[$fechaDia] ?? ['semanales' => 0, 'asistencias' => 0, 'avisos' => 0];
        $esHoy = $fechaDia === $hoy;
        $esMesActual = substr($fechaDia, 0, 7) === $mes;
        $etiquetaDia = sprintf(
            '%s: %d informes semanales, %d asistencias, %d avisos',
            date('d/m/Y', strtotime($fechaDia)),
            $actividadDia['semanales'],
            $actividadDia['asistencias'],
            $actividadDia['avisos']
        );
        ?>
        <a class="executive-calendar-day<?= $esHoy ? ' is-today' : '' ?><?= !$esMesActual ? ' is-previous-month' : '' ?>"
            role="gridcell"
            href="<?= BASE_PATH ?>index.php?uri=dashboard/dia&amp;fecha=<?= urlencode($fechaDia) ?>&amp;mes=<?= urlencode($mes) ?>"
            aria-label="<?= htmlspecialchars($etiquetaDia, ENT_QUOTES, 'UTF-8') ?>"
            <?= $esHoy ? 'aria-current="date"' : '' ?>>
            <span class="executive-calendar-day__number"><?= (int) date('j', strtotime($fechaDia)) ?></span>
            <span class="executive-calendar-day__counts" aria-hidden="true">
                <?php if ($actividadDia['semanales'] > 0): ?><span class="calendar-count calendar-count--report"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><?= $actividadDia['semanales'] ?></span><?php endif; ?>
                <?php if ($actividadDia['asistencias'] > 0): ?><span class="calendar-count calendar-count--attendance"><i class="bi bi-fingerprint" aria-hidden="true"></i><?= $actividadDia['asistencias'] ?></span><?php endif; ?>
                <?php if ($actividadDia['avisos'] > 0): ?><span class="calendar-count calendar-count--notice"><i class="bi bi-bell" aria-hidden="true"></i><?= $actividadDia['avisos'] ?></span><?php endif; ?>
            </span>
        </a>
    <?php endfor; ?>
    <?php for ($espacio = 0; $espacio < $calendarDiasSemanaFin; $espacio++): ?>
        <span class="executive-calendar-empty" aria-hidden="true"></span>
    <?php endfor; ?>
</div>
