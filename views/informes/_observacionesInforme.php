<?php
/**
 * Panel reutilizable de observaciones (P6).
 *
 * Espera:
 * - $observaciones (array)
 * - $obsResumen (array)
 * - $idInforme (int)
 * - $estadoInforme (string)
 * - $modoPanel ('redactor'|'revisor')
 * - $puedeSubsanar (bool)
 * - $puedeGestionar (bool)
 * - $destino ('diario'|'semanal'|'ver_diario'|'revisor')
 * - $fechaDestino (string, opcional)
 * - $mostrarVacio (bool, opcional)
 */
$observaciones = $observaciones ?? [];
$obsResumen = $obsResumen ?? [];
$idInforme = (int) ($idInforme ?? 0);
$estadoInforme = (string) ($estadoInforme ?? '');
$modoPanel = $modoPanel ?? 'redactor';
$puedeSubsanar = $puedeSubsanar ?? false;
$puedeGestionar = $puedeGestionar ?? false;
$destino = $destino ?? 'revisor';
$fechaDestino = $fechaDestino ?? '';
$mostrarVacio = $mostrarVacio ?? true;
$versiones = $versiones ?? [];
$ultimaVersion = $versiones[0] ?? [];
$puedeSubsanar = $puedeSubsanar
    && (string) ($ultimaVersion['tipo_version'] ?? '') === 'Correccion';

$totalObs = (int) ($obsResumen['total'] ?? 0);
$abiertas = (int) ($obsResumen['abiertas'] ?? 0);
$subsanadas = (int) ($obsResumen['subsanadas'] ?? 0);
$cerradas = (int) ($obsResumen['cerradas'] ?? 0);
$cumplimiento = (int) ($obsResumen['porcentaje_cumplimiento'] ?? 0);

$secciones = \App\Models\InformeRevisionModel::secciones();
$accionUrl = BASE_PATH . 'index.php?uri=informes/procesarObservacion';
$rutaRetornoObservacion = $rutaRetorno ?? 'informes/validarInforme';
$parametrosContextoObservacion = $parametrosContextoRetorno ?? [];

$claseEstado = static function (string $estado): string {
    switch ($estado) {
        case 'Pendiente':
            return 'obs-estado-pendiente';
        case 'En Proceso':
            return 'obs-estado-proceso';
        case 'Subsanado':
            return 'obs-estado-subsanado';
        case 'Cerrada':
            return 'obs-estado-cerrada';
        default:
            return 'obs-estado-rechazada';
    }
};
?>
<?php if ($modoPanel !== 'revisor' && (isset($_GET['revision_ok']) || isset($_GET['revision_error']))): ?>
    <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/alertas-autocierre.js"></script>
    <?php if (isset($_GET['revision_ok'])): ?>
        <div class="aia-alert aia-alert-success" style="margin-bottom:16px;">
            <?= htmlspecialchars((string) $_GET['revision_ok']) ?>
        </div>
    <?php else: ?>
        <div class="aia-alert aia-alert-danger" style="margin-bottom:16px;">
            <?= htmlspecialchars((string) $_GET['revision_error']) ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<section class="observaciones-panel" id="observaciones">
    <div class="observaciones-header">
        <div>
            <h3>Observaciones de revisión</h3>
            <p class="observaciones-help">
                <?php if ($modoPanel === 'revisor'): ?>
                    Registre observaciones por sección. Al guardar la revisión se crea una versión observada inmutable;
                    el autor continuará la corrección en una nueva versión.
                <?php elseif (in_array($estadoInforme, ['Observado', 'En Correccion', 'En Revision'], true) && !$puedeSubsanar): ?>
                    Guarde primero una nueva versión de corrección. Después podrá marcar las observaciones atendidas;
                    cada subsanación quedará vinculada a esa versión.
                <?php else: ?>
                    Revise las observaciones del revisor. Al corregir, marque cada observación como subsanada.
                <?php endif; ?>
            </p>
        </div>
        <div class="observaciones-resumen">
            <span class="obs-chip obs-chip-total">Total: <?= $totalObs ?></span>
            <span class="obs-chip obs-chip-abiertas">Abiertas: <?= $abiertas ?></span>
            <span class="obs-chip obs-chip-subsanadas">Subsanadas: <?= $subsanadas ?></span>
            <span class="obs-chip obs-chip-cerradas">Cerradas: <?= $cerradas ?></span>
        </div>
    </div>

    <?php if ($totalObs > 0): ?>
        <div class="obs-progreso" aria-label="Cumplimiento de observaciones">
            <div class="obs-progreso-barra">
                <span style="width: <?= max(0, min(100, $cumplimiento)) ?>%;"></span>
            </div>
            <small><?= $cumplimiento ?>% de observaciones atendidas (subsanadas o cerradas).</small>
        </div>
    <?php endif; ?>

    <?php if (empty($observaciones)): ?>
        <?php if ($mostrarVacio): ?>
            <p class="observaciones-vacio">No hay observaciones registradas para este informe.</p>
        <?php endif; ?>
    <?php else: ?>
        <div class="observaciones-lista">
            <?php foreach ($observaciones as $obs): ?>
                <?php
                $estadoObs = (string) ($obs['estado_observacion'] ?? 'Pendiente');
                $seccionObs = $secciones[$obs['seccion'] ?? 'General'] ?? (string) ($obs['seccion'] ?? 'General');
                $prioridad = (string) ($obs['prioridad'] ?? 'Media');
                ?>
                <article class="obs-item <?= $claseEstado($estadoObs) ?>">
                    <div class="obs-item-header">
                        <div class="obs-item-badges">
                            <span class="obs-badge obs-badge-seccion"><?= htmlspecialchars($seccionObs) ?></span>
                            <span class="obs-badge obs-badge-prioridad obs-prioridad-<?= strtolower($prioridad) ?>">
                                Prioridad <?= htmlspecialchars($prioridad) ?>
                            </span>
                            <span class="obs-badge obs-badge-estado"><?= htmlspecialchars($estadoObs) ?></span>
                            <span class="obs-badge obs-badge-version">v<?= (int) ($obs['numero_version'] ?? 0) ?></span>
                        </div>
                        <small class="obs-fecha">
                            <?= htmlspecialchars((string) ($obs['fecha_registro'] ?? '')) ?>
                        </small>
                    </div>

                    <p class="obs-texto"><?= nl2br(htmlspecialchars((string) ($obs['observacion'] ?? ''))) ?></p>

                    <div class="obs-meta">
                        Revisor: <strong><?= htmlspecialchars((string) ($obs['revisor'] ?? '—')) ?></strong>
                    </div>
                    <?php if (!empty($obs['id_observacion_origen'])): ?>
                        <div class="obs-meta">
                            Derivada de observación del informe semanal
                            #<?= (int) ($obs['id_informe_origen'] ?? 0) ?>
                            · versión v<?= (int) ($obs['numero_version_origen'] ?? 0) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($obs['comentario_subsanacion']) || !empty($obs['fecha_subsanacion'])): ?>
                        <div class="obs-subsanacion">
                            <strong>Subsanación:</strong>
                            <?= nl2br(htmlspecialchars((string) ($obs['comentario_subsanacion'] ?? 'Sin comentario.'))) ?>
                            <?php if (!empty($obs['subsanador'])): ?>
                                <span class="obs-subsanacion-meta">
                                    · <?= htmlspecialchars((string) $obs['subsanador']) ?>
                                    <?php if (!empty($obs['fecha_subsanacion'])): ?>
                                        · <?= htmlspecialchars((string) $obs['fecha_subsanacion']) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($obs['numero_version_subsanacion'])): ?>
                                        · versión corregida v<?= (int) $obs['numero_version_subsanacion'] ?>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($puedeSubsanar && in_array($estadoObs, ['Pendiente', 'En Proceso'], true)): ?>
                        <form method="POST" action="<?= $accionUrl ?>" class="obs-accion-form">
                            <input type="hidden" name="id_observacion" value="<?= (int) $obs['id_observacion'] ?>">
                            <input type="hidden" name="accion" value="subsanar">
                            <input type="hidden" name="destino" value="<?= htmlspecialchars($destino) ?>">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($rutaRetornoObservacion, ENT_QUOTES, 'UTF-8') ?>">
                            <?php foreach ($parametrosContextoObservacion as $claveContexto => $valorContexto): ?>
                                <input type="hidden" name="return_params[<?= htmlspecialchars($claveContexto, ENT_QUOTES, 'UTF-8') ?>]"
                                    value="<?= htmlspecialchars((string) $valorContexto, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endforeach; ?>
                            <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaDestino) ?>">
                            <input type="text" name="comentario" placeholder="Comentario de subsanación (opcional)">
                            <button type="submit" class="btn-obs btn-obs-subsanar"
                                onclick="return confirm('¿Marcar esta observación como subsanada?')">
                                ✓ Marcar como subsanado
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($puedeGestionar && $estadoObs !== 'Cerrada'): ?>
                        <form method="POST" action="<?= $accionUrl ?>" class="obs-accion-form">
                            <input type="hidden" name="id_observacion" value="<?= (int) $obs['id_observacion'] ?>">
                            <input type="hidden" name="accion" value="cerrar">
                            <input type="hidden" name="destino" value="<?= htmlspecialchars($destino) ?>">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($rutaRetornoObservacion, ENT_QUOTES, 'UTF-8') ?>">
                            <?php foreach ($parametrosContextoObservacion as $claveContexto => $valorContexto): ?>
                                <input type="hidden" name="return_params[<?= htmlspecialchars($claveContexto, ENT_QUOTES, 'UTF-8') ?>]"
                                    value="<?= htmlspecialchars((string) $valorContexto, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endforeach; ?>
                            <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaDestino) ?>">
                            <input type="text" name="comentario" placeholder="Comentario de cierre (opcional)">
                            <button type="submit" class="btn-obs btn-obs-cerrar"
                                onclick="return confirm('¿Cerrar esta observación?')">
                                Cerrar observación
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($puedeGestionar && $estadoObs === 'Cerrada'): ?>
                        <form method="POST" action="<?= $accionUrl ?>" class="obs-accion-form">
                            <input type="hidden" name="id_observacion" value="<?= (int) $obs['id_observacion'] ?>">
                            <input type="hidden" name="accion" value="reabrir">
                            <input type="hidden" name="destino" value="<?= htmlspecialchars($destino) ?>">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($rutaRetornoObservacion, ENT_QUOTES, 'UTF-8') ?>">
                            <?php foreach ($parametrosContextoObservacion as $claveContexto => $valorContexto): ?>
                                <input type="hidden" name="return_params[<?= htmlspecialchars($claveContexto, ENT_QUOTES, 'UTF-8') ?>]"
                                    value="<?= htmlspecialchars((string) $valorContexto, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endforeach; ?>
                            <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaDestino) ?>">
                            <input type="text" name="comentario" placeholder="Motivo de reapertura (opcional)">
                            <button type="submit" class="btn-obs btn-obs-reabrir"
                                onclick="return confirm('¿Reabrir esta observación?')">
                                Reabrir observación
                            </button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
