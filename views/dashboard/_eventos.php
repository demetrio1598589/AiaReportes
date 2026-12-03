<?php foreach ($eventos as $evento): ?>
    <?php
    $tipoEvento = (string) $evento['tipo'];
    $iconoEvento = match ($tipoEvento) {
        'informe' => 'bi-file-earmark-text',
        'asistencia' => 'bi-fingerprint',
        default => 'bi-bell',
    };
    $tonoEvento = match ($tipoEvento) {
        'informe' => 'tone-orange',
        'asistencia' => 'tone-cyan',
        default => 'tone-violet',
    };
    $tipoEtiqueta = match ($tipoEvento) {
        'informe' => 'Informe semanal',
        'asistencia' => 'Asistencia',
        default => 'Aviso',
    };
    ?>
    <article class="daily-event-item">
        <span class="daily-event-item__icon <?= $tonoEvento ?>"><i class="bi <?= $iconoEvento ?>" aria-hidden="true"></i></span>
        <div class="daily-event-item__content">
            <strong><?= htmlspecialchars((string) $evento['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span>
                <?= htmlspecialchars($tipoEtiqueta, ENT_QUOTES, 'UTF-8') ?>
                · <?= date('H:i', strtotime((string) $evento['fecha_evento'])) ?>
                <?php if (!empty($evento['persona'])): ?>
                    · <?= htmlspecialchars((string) $evento['persona'], ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
                <?php if (!empty($evento['nombre_proyecto'])): ?>
                    · <?= htmlspecialchars((string) $evento['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </span>
            <?php if (!empty($evento['mensaje'])): ?>
                <small><?= htmlspecialchars((string) $evento['mensaje'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>
        <div class="daily-event-item__aside">
            <?php if ($tipoEvento === 'informe'): ?>
                <?php [$estado, $clase] = \App\Models\DashboardModel::estadoInforme((string) $evento['estado']); ?>
                <span class="chip <?= $clase ?>"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span>
                <a class="panel-link" href="<?= BASE_PATH ?>index.php?uri=informes/validarInforme&amp;id=<?= (int) $evento['id_evento'] ?>">Abrir informe</a>
            <?php else: ?>
                <span class="chip chip--gray"><?= htmlspecialchars((string) $evento['estado'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
