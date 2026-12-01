<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);
$usuario = $trazabilidad['usuario'];
$asignaciones = $trazabilidad['asignaciones_actuales'];
$eventos = $trazabilidad['eventos'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trazabilidad de <?= htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos'], ENT_QUOTES, 'UTF-8') ?> - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/footer.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
</head>
<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <header class="panel-head">
                <div>
                    <p class="panel-eyebrow">Trazabilidad del personal</p>
                    <h1 class="panel-title">
                        <?= htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos'], ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <p class="panel-subtitle">
                        <?= htmlspecialchars(str_replace('_', ' ', $usuario['nombre_rol']), ENT_QUOTES, 'UTF-8') ?>
                        · <?= htmlspecialchars($usuario['estado'], ENT_QUOTES, 'UTF-8') ?>
                        · Alta en sistema: <?= htmlspecialchars((string) ($usuario['fecha_registro'] ?? 'No registrada'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
                <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/historialMovimientosPersonal', 'adminUsuarios/gestionUsuarios') ?>">
                    Volver al personal
                </a>
            </header>

            <section class="panel-section">
                <div class="panel-section-head">
                    <div>
                        <h2>Asignaciones actuales</h2>
                        <p>Estado vigente de las asociaciones del usuario.</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <strong>Áreas</strong>
                        <?php if ($asignaciones['areas']): ?>
                            <ul>
                                <?php foreach ($asignaciones['areas'] as $area): ?>
                                    <li>
                                        <?= htmlspecialchars($area['nombre_area'], ENT_QUOTES, 'UTF-8') ?>
                                        <?= (int) $area['es_principal'] === 1 ? ' · Principal' : '' ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>Sin áreas asignadas.</p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <strong>Cargos</strong>
                        <?php if ($asignaciones['cargos']): ?>
                            <ul>
                                <?php foreach ($asignaciones['cargos'] as $cargo): ?>
                                    <li>
                                        <?= htmlspecialchars($cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= htmlspecialchars($cargo['estado_cargo'], ENT_QUOTES, 'UTF-8') ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>Sin cargos registrados.</p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <strong>Proyectos</strong>
                        <?php if ($asignaciones['proyectos']): ?>
                            <ul>
                                <?php foreach ($asignaciones['proyectos'] as $proyecto): ?>
                                    <li>
                                        <?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                                        · desde <?= htmlspecialchars((string) ($proyecto['fecha_asignacion'] ?? 'fecha no registrada'), ENT_QUOTES, 'UTF-8') ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>Sin proyectos asignados.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <div class="aviso aviso-info" role="note">
                La fecha de alta proviene del registro del usuario; no hay una fecha laboral separada. La trazabilidad
                muestra los movimientos disponibles; los cambios anteriores no registrados no pueden reconstruirse.
            </div>

            <section class="panel-section">
                <div class="panel-section-head">
                    <div>
                        <h2>Historial completo</h2>
                        <p>Incorporación, cambios de rol, área, cargo y proyecto, con fecha y responsable.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Movimiento</th>
                                <th>Anterior</th>
                                <th>Nuevo</th>
                                <th>Registrado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><?= htmlspecialchars((string) ($usuario['fecha_registro'] ?? 'No registrada'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>Alta en sistema</td>
                                <td>Alta de usuario</td>
                                <td>—</td>
                                <td>Cuenta creada</td>
                                <td>No registrado</td>
                            </tr>
                            <?php foreach ($eventos as $evento): ?>
                                <?php
                                $tipo = [
                                    'Area' => 'Área',
                                    'Cargo' => 'Cargo',
                                    'Proyecto' => 'Proyecto',
                                    'Rol' => 'Rol',
                                ][$evento['tipo_asignacion']] ?? $evento['tipo_asignacion'];
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($evento['fecha_evento'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($evento['accion'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($evento['referencia_anterior_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($evento['referencia_nueva_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($evento['actor_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$eventos): ?>
                                <tr><td colspan="6">No hay otros movimientos registrados para este usuario.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
