<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);
require_once __DIR__ . '/../layout/pager.php';
$urlPagina = static function (int $numero) use ($busqueda): string {
    return app_navigation_url('adminUsuarios/historialMovimientosPersonal', 'adminUsuarios/gestionUsuarios')
        . '&pagina=' . $numero
        . '&busqueda=' . rawurlencode($busqueda);
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de movimientos de personal - AIA Reportes</title>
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
                    <h1 class="panel-title">Historial de Movimientos de Personal</h1>
                    <p class="panel-subtitle">Usuarios ordenados por su último movimiento registrado.</p>
                </div>
                <div class="panel-actions">
                    <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/historialAsignaciones', 'adminUsuarios/gestionUsuarios') ?>">
                        Todos los movimientos
                    </a>
                    <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/gestionUsuarios', 'adminUsuarios/gestionUsuarios') ?>">
                        Volver a usuarios
                    </a>
                </div>
            </header>

            <form method="GET" action="<?= BASE_PATH ?>index.php" class="panel-card movement-search">
                <input type="hidden" name="uri" value="adminUsuarios/historialMovimientosPersonal">
                <input type="hidden" name="return_to" value="adminUsuarios/gestionUsuarios">
                <div class="movement-search__row">
                    <div class="form-group">
                        <label for="busqueda">Buscar usuario por nombre o DNI</label>
                        <input id="busqueda" name="busqueda" type="search" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <button class="panel-btn panel-btn--primary" type="submit">
                        <i class="bi bi-search" aria-hidden="true"></i> Buscar
                    </button>
                </div>
            </form>

            <section class="panel-card">
                <div class="panel-table-wrap movement-table-wrap">
                    <table class="panel-table movement-table">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Rol y estado</th>
                                <th>Alta en sistema</th>
                                <th>Último movimiento</th>
                                <th>Fecha</th>
                                <th>Trazabilidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$usuarios): ?>
                                <tr><td colspan="6">No hay usuarios que coincidan con la búsqueda.</td></tr>
                            <?php else: ?>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <?php
                                    $movimiento = !empty($usuario['fecha_evento'])
                                        ? $usuario['accion'] . ' · ' . $usuario['tipo_asignacion']
                                        : 'Sin movimientos registrados';
                                    $detalle = array_filter([
                                        $usuario['referencia_anterior_nombre'] ?? null,
                                        $usuario['referencia_nueva_nombre'] ?? null,
                                    ]);
                                    ?>
                                    <tr>
                                        <td>
                                            <a class="panel-link" href="<?= app_navigation_url('adminUsuarios/detalleUsuario', 'adminUsuarios/historialMovimientosPersonal') ?>&amp;id=<?= (int) $usuario['id_usuario'] ?>">
                                                <?= htmlspecialchars($usuario['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars(str_replace('_', ' ', $usuario['nombre_rol']), ENT_QUOTES, 'UTF-8') ?>
                                            · <?= htmlspecialchars($usuario['estado'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td><?= htmlspecialchars((string) ($usuario['fecha_registro'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?= htmlspecialchars($movimiento, ENT_QUOTES, 'UTF-8') ?>
                                            <?php if ($detalle): ?>
                                                <br><small><?= htmlspecialchars(implode(' → ', $detalle), ENT_QUOTES, 'UTF-8') ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($usuario['actor_nombre'])): ?>
                                                <br><small>Registrado por <?= htmlspecialchars($usuario['actor_nombre'], ENT_QUOTES, 'UTF-8') ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars((string) ($usuario['fecha_evento'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <a class="panel-btn panel-btn--ghost"
                                                href="<?= app_navigation_url('adminUsuarios/detalleUsuario', 'adminUsuarios/historialMovimientosPersonal') ?>&amp;id=<?= (int) $usuario['id_usuario'] ?>">
                                                Ver perfil
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <footer class="panel-footer">
                    <?= panelCount($desde, $hasta, $total, 'usuarios') ?>
                    <?= panelPager($pagina, $totalPaginas, $urlPagina) ?>
                </footer>
            </section>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
