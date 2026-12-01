<?php
/**
 * Panel de versiones del informe (P5/P6).
 * Espera: $versiones (array), $versionActual (int) y opcionalmente $idInforme (int).
 */
$versiones = $versiones ?? [];
$versionActual = (int) ($versionActual ?? 0);
$idInforme = (int) ($idInforme ?? 0);
$mostrarAcciones = $mostrarAcciones ?? true;
$rutaRegresoVersiones = $rutaRegresoVersiones ?? 'informes/misInformes';
$totalVersiones = count($versiones);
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
            <?php foreach ($versiones as $indice => $version): ?>
                <?php
                $idVersion = (int) ($version['id_version'] ?? 0);
                $versionAnterior = $versiones[$indice + 1] ?? null;
                $idComparar = (int) ($version['id_version_origen'] ?? ($versionAnterior['id_version'] ?? 0));
                $enlaceVer = BASE_PATH . 'index.php?' . http_build_query([
                    'uri' => 'informes/versionesInforme',
                    'id_informe' => $idInforme,
                    'id_version' => $idVersion,
                    'return_to' => $rutaRegresoVersiones,
                ]);
                $enlaceComparar = $idComparar > 0
                    ? $enlaceVer . '&comparar=' . $idComparar
                    : '';
                ?>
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
                        <?php if ($mostrarAcciones && $idInforme > 0 && $idVersion > 0): ?>
                            <div class="version-acciones">
                                <a href="<?= $enlaceVer ?>">Consultar</a>
                                <?php if ($enlaceComparar !== ''): ?>
                                    <a href="<?= $enlaceComparar ?>">Comparar con v<?= (int) ($versionAnterior['numero_version'] ?? 0) ?></a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <span class="version-estado"><?= htmlspecialchars((string) $version['estado_version']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($idInforme > 0 && $totalVersiones > 0): ?>
        <p class="versiones-empty">
            Las versiones anteriores son de solo lectura. Consúltelas para recuperar información; las correcciones se
            guardan como nuevas versiones y no alteran las anteriores.
        </p>
    <?php endif; ?>
    <?php if ($idInforme > 0 && $totalVersiones > 0): ?>
        <div class="versiones-panel-footer">
            <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars(http_build_query([
                'uri' => 'informes/versionesInforme',
                'id_informe' => $idInforme,
                'return_to' => $rutaRegresoVersiones,
            ]), ENT_QUOTES, 'UTF-8') ?>">
                Ver historial completo y comparador →
            </a>
        </div>
    <?php endif; ?>
</div>
