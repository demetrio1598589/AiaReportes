<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);
$retornoProyecto = app_navigation_url('adminEmpresa/detalleProyecto', 'adminEmpresa/crudProyectos')
    . '&id=' . (int) $proyecto['id_proyecto'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trazabilidad de personal · <?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/empresa-admin.css?v=20261201">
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
                    <p class="panel-eyebrow">Empresa · Proyectos</p>
                    <h1 class="panel-title">Trazabilidad del personal</h1>
                    <p class="panel-subtitle">
                        <?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                        · <?= htmlspecialchars($proyecto['estado_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
                <a class="panel-btn panel-btn--ghost" href="<?= $retornoProyecto ?>">Volver al proyecto</a>
            </header>

            <div class="aviso aviso-info" role="note">
                Se muestran asignaciones y retiros registrados, además de cambios de área, cargo o rol ocurridos
                durante la asignación al proyecto. Para asignaciones actuales sin evento histórico se usa la fecha
                disponible en el registro vigente; los retiros anteriores que no se registraron no pueden reconstruirse.
            </div>

            <?php if (!$personas): ?>
                <section class="panel-section">
                    <p>No hay movimientos de personal registrados para este proyecto.</p>
                </section>
            <?php else: ?>
                <?php foreach ($personas as $persona): ?>
                    <section class="panel-section">
                        <div class="panel-section-head">
                            <div>
                                <h2><?= htmlspecialchars($persona['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <p>
                                    <?= $persona['nombre_rol']
                                        ? htmlspecialchars(str_replace('_', ' ', $persona['nombre_rol']), ENT_QUOTES, 'UTF-8') . ' · '
                                        : '' ?>
                                    <?= $persona['vigente'] ? 'Vigente en el proyecto' : 'Sin asignación vigente' ?>
                                    · <?= (int) $persona['cambios_internos'] ?> cambio(s) interno(s)
                                </p>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Movimiento</th>
                                        <th>Tipo</th>
                                        <th>Anterior</th>
                                        <th>Nuevo</th>
                                        <th>Registrado por</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($persona['eventos'] as $evento): ?>
                                        <?php
                                        $tipo = [
                                            'Area' => 'Área',
                                            'Cargo' => 'Cargo',
                                            'Proyecto' => 'Proyecto',
                                            'Rol' => 'Rol',
                                        ][$evento['tipo_asignacion']] ?? $evento['tipo_asignacion'];
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) ($evento['fecha_evento'] ?? 'Fecha no registrada'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($evento['tipo_movimiento'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($tipo . ' · ' . $evento['accion'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($evento['referencia_anterior_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($evento['referencia_nueva_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($evento['actor_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
