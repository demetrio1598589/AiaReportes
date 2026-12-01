<?php
/**
 * Lista reutilizable de notificaciones.
 *
 * Variables esperadas:
 * - $notificaciones: filas de NotificacionModel::listarPorUsuario()
 * - $notifMensajeVacio: texto para el estado vacío
 */
$notifMensajeVacio = $notifMensajeVacio ?? 'No hay notificaciones para mostrar.';
$notifGruposPagina = [];
foreach ($notificaciones as $notificacionPagina) {
    $fechaPagina = (string) ($notificacionPagina['fecha_creacion'] ?? '');
    $marcaPagina = $fechaPagina !== '' ? strtotime($fechaPagina) : false;
    $diaPagina = $marcaPagina ? date('Y-m-d', $marcaPagina) : 'sin-fecha';
    $notifGruposPagina[$diaPagina][] = $notificacionPagina;
}
?>
<?php if (empty($notificaciones)): ?>
    <div class="notif-page-empty">
        <span aria-hidden="true">🔔</span>
        <p><?= htmlspecialchars($notifMensajeVacio, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php else: ?>
    <div class="notif-page-list">
        <?php foreach ($notifGruposPagina as $diaPagina => $grupoPagina): ?>
            <?php
            $hoyPagina = date('Y-m-d');
            $ayerPagina = date('Y-m-d', strtotime('-1 day'));
            $etiquetaDiaPagina = $diaPagina === $hoyPagina
                ? 'Hoy'
                : ($diaPagina === $ayerPagina
                    ? 'Ayer'
                    : ($diaPagina === 'sin-fecha'
                        ? 'Sin fecha'
                        : date('d/m/Y', strtotime($diaPagina))));
            ?>
            <section class="notif-day-group">
                <div class="notif-day-heading">
                    <span><?= htmlspecialchars($etiquetaDiaPagina, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="notif-day-count"><?= count($grupoPagina) ?> avisos</span>
                </div>
                <div class="notif-day-items">
                    <?php foreach ($grupoPagina as $notificacion): ?>
                        <?php
                        $tipo = (string) ($notificacion['tipo'] ?? 'sistema');
                        $origen = trim((string) ($notificacion['origen_nombre'] ?? ''));
                        $fecha = (string) ($notificacion['fecha_creacion'] ?? '');
                        $marca = $fecha !== '' ? strtotime($fecha) : false;
                        $noLeida = (int) ($notificacion['leida'] ?? 0) === 0;
                        $nuevaPestana = (int) ($notificacion['abrir_nueva_pestana'] ?? 0) === 1;
                        $asunto = trim((string) ($notificacion['asunto'] ?? ''));
                        ?>
                        <a class="notif-page-item<?= $noLeida ? ' unread' : '' ?>"
                            href="<?= BASE_PATH ?>index.php?uri=notificaciones/abrir&id=<?= (int) $notificacion['id_notificacion'] ?>"
                            <?= $nuevaPestana ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                            <span class="notif-page-icon"
                                aria-hidden="true"><?= \App\Controller\NotificacionController::iconoTipo($tipo) ?></span>
                            <span class="notif-page-body">
                                <span class="notif-page-top">
                                    <strong><?= htmlspecialchars($origen !== '' ? $origen : 'Sistema', ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="notif-chip"><?= htmlspecialchars(\App\Controller\NotificacionController::etiquetaTipo($tipo), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($noLeida): ?>
                                        <span class="notif-chip notif-chip-new">Nueva</span>
                                    <?php endif; ?>
                                </span>
                                <?php if ($asunto !== ''): ?>
                                    <span class="notif-page-asunto"><?= htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <span class="notif-page-text"><?= htmlspecialchars((string) ($notificacion['mensaje'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="notif-page-meta">
                                    <?= $marca ? date('d/m/Y H:i', $marca) : '' ?>
                                    <?php if (!empty($notificacion['origen_rol'])): ?>
                                        · <?= htmlspecialchars((string) $notificacion['origen_rol'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                </span>
                            </span>
                            <span class="notif-page-action" aria-hidden="true">Abrir →</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
