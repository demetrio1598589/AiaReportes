<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);
require_once __DIR__ . '/../layout/pager.php';
$urlPagina = static function (int $numero) use ($tipo, $busqueda): string {
    return app_navigation_url('adminUsuarios/historialAsignaciones', 'adminUsuarios/gestionUsuarios')
        . '&pagina=' . $numero
        . '&tipo=' . rawurlencode($tipo)
        . '&busqueda=' . rawurlencode($busqueda);
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de asignaciones - AIA Reportes</title>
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
                    <h1 class="panel-title">Historial de asignaciones</h1>
                    <p class="panel-subtitle">Registro de asignaciones, reasignaciones y liberaciones.</p>
                </div>
                <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/gestionUsuarios', 'adminUsuarios/gestionUsuarios') ?>">
                    Volver a usuarios
                </a>
            </header>

            <form method="GET" action="<?= BASE_PATH ?>index.php" class="panel-section">
                <input type="hidden" name="uri" value="adminUsuarios/historialAsignaciones">
                <div class="form-row">
                    <div class="form-group">
                        <label for="tipo">Tipo de asignación</label>
                        <select id="tipo" name="tipo">
                            <option value="">Todos</option>
                            <?php foreach (['Area' => 'Área', 'Cargo' => 'Cargo', 'Proyecto' => 'Proyecto', 'Rol' => 'Rol'] as $valor => $etiqueta): ?>
                                <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>" <?= $tipo === $valor ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="busqueda">Buscar persona, actor o asignación</label>
                        <input id="busqueda" name="busqueda" type="search" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <button class="panel-btn panel-btn--primary" type="submit">Filtrar</button>
            </form>

            <section class="panel-card">
                <div class="panel-table-wrap movement-table-wrap">
                    <table class="panel-table movement-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Persona</th>
                                <th>Tipo</th>
                                <th>Acción</th>
                                <th>Anterior</th>
                                <th>Nuevo</th>
                                <th>Registrado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$registros): ?>
                                <tr><td colspan="7">No hay registros para los filtros seleccionados.</td></tr>
                            <?php else: ?>
                                <?php foreach ($registros as $registro): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($registro['fecha_evento'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <a class="panel-link" href="<?= app_navigation_url('adminUsuarios/detalleUsuario', 'adminUsuarios/historialAsignaciones') ?>&amp;id=<?= (int) $registro['id_usuario'] ?>">
                                                <?= htmlspecialchars($registro['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars($registro['tipo_asignacion'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($registro['accion'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($registro['referencia_anterior_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($registro['referencia_nueva_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($registro['actor_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <footer class="panel-footer">
                    <?= panelCount($desde, $hasta, $total, 'movimientos') ?>
                    <?= panelPager($pagina, $totalPaginas, $urlPagina) ?>
                </footer>
            </section>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
