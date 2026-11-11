<?php
/**
 * Panel de versiones del informe (P5).
 * Espera: $versiones (array) y $versionActual (int).
 */
$versiones = $versiones ?? [];
$versionActual = (int) ($versionActual ?? 0);
?>
<div class="versiones-panel">
    <div class="versiones-panel-header">
        <h3>Versiones guardadas</h3>
        <span class="version-badge">Versión actual: v<?= max(1, $versionActual) ?></span>
    </div>

    <?php if (empty($versiones)): ?>
        <p class="versiones-empty">Todavía no hay versiones registradas. Use <strong>Guardar versión</strong> para crear un
            snapshot del contenido actual.</p>
    <?php else: ?>
        <div class="versiones-lista">
            <?php foreach ($versiones as $version): ?>
                <div class="version-item">
                    <span class="version-numero">v<?= (int) $version['numero_version'] ?></span>
                    <div class="version-detalle">
                        <strong><?= htmlspecialchars((string) $version['tipo_version']) ?></strong>
                        <span class="version-meta">
                            <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $version['fecha_creacion']))) ?>
                            · <?= htmlspecialchars((string) $version['autor']) ?>
                        </span>
                        <?php if (!empty($version['comentario_cambio'])): ?>
                            <p class="version-comentario"><?= htmlspecialchars((string) $version['comentario_cambio']) ?></p>
                        <?php endif; ?>
                    </div>
                    <span class="version-estado"><?= htmlspecialchars((string) $version['estado_version']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
