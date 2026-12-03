<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);
$returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/crudProyectos');
$totalPages = (int) ceil($total / $limit);
$offset = ($page - 1) * $limit;
$desde = $total > 0 ? $offset + 1 : 0;
$hasta = min($offset + $limit, $total);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proyectos finalizados - AiaReportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/empresa-admin.css?v=20261201">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/footer.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
</head>
<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="title">
                <h2>Proyectos finalizados</h2>
                <p>Consulte el equipo y la trazabilidad de informes de proyectos cerrados.</p>
            </div>

            <div class="project-admin-toolbar">
                <a class="project-admin-back" href="<?= app_navigation_url('adminEmpresa/crudProyectos', $returnRoute) ?>">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a proyectos activos
                </a>
                <form action="index.php" method="GET" class="project-admin-search">
                    <input type="hidden" name="uri" value="adminEmpresa/proyectosFinalizados">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="search" name="search" class="search-input"
                        placeholder="Buscar proyecto o ubicación"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn-primary" aria-label="Buscar proyectos finalizados">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            <div class="project-admin-grid">
                <?php if (empty($data)): ?>
                    <p class="project-admin-empty">No hay proyectos finalizados que coincidan con la búsqueda.</p>
                <?php else: ?>
                    <?php foreach ($data as $proyecto): ?>
                        <?php
                        $projectUrl = app_navigation_url('adminEmpresa/detalleProyecto', 'adminEmpresa/proyectosFinalizados')
                            . '&id=' . (int) $proyecto['id_proyecto'];
                        ?>
                        <article class="project-admin-card project-admin-card--completed">
                            <a class="project-admin-card__main" href="<?= $projectUrl ?>">
                                <span class="project-admin-card__topline">
                                    <span class="project-admin-status project-admin-status--finalizado">Finalizado</span>
                                    <i class="bi bi-arrow-up-right project-admin-card__arrow" aria-hidden="true"></i>
                                </span>
                                <h3><?= htmlspecialchars($proyecto['nombre_proyecto'] ?? '') ?></h3>
                                <p class="project-admin-card__location">
                                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                    <?= htmlspecialchars($proyecto['ubicacion_nombre'] ?: 'Ubicación no especificada') ?>
                                </p>
                                <p class="project-admin-card__lead">
                                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                                    <?= !empty($proyecto['jefe_proyecto'])
                                        ? 'Jefe: ' . htmlspecialchars($proyecto['jefe_proyecto'])
                                        : 'Jefatura no registrada' ?>
                                </p>
                                <div class="project-admin-card__metrics">
                                    <span><strong><?= (int) ($proyecto['personas_asignadas'] ?? 0) ?></strong> equipo</span>
                                    <span><strong><?= (int) ($proyecto['informes_total'] ?? 0) ?></strong> informes semanales</span>
                                    <span><strong><?= (int) ($proyecto['informes_pendientes'] ?? 0) ?></strong> pendientes semanales</span>
                                </div>
                                <span class="project-admin-card__dates">
                                    Fin: <?= htmlspecialchars($proyecto['fecha_fin_estimada'] ?? '-') ?>
                                </span>
                            </a>
                            <div class="project-admin-card__actions">
                                <a href="<?= $projectUrl ?>">Ver detalle e historial</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination project-admin-pagination" aria-label="Paginación de proyectos finalizados">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="<?= app_navigation_url('adminEmpresa/proyectosFinalizados', $returnRoute) ?>&amp;search=<?= urlencode($search) ?>&amp;page=<?= $i ?>"
                            class="page-link <?= $page === $i ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
            <p class="project-admin-summary">
                Mostrando <strong><?= $desde ?></strong> a <strong><?= $hasta ?></strong> de
                <strong><?= (int) $total ?></strong> proyectos finalizados.
            </p>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
