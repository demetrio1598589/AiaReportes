<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$usuario = $_SESSION['user'] ?? null;
$proyectos = $proyectos ?? [];
$returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');

// Mensajes de sesión
$message = $_SESSION['message'] ?? null;
$message_type = $_SESSION['message_type'] ?? null;
unset($_SESSION['message'], $_SESSION['message_type']);

// Determinar path para recursos (CSS, JS, Imágenes)
$appPath = (defined('BASE_PATH') ? BASE_PATH : '');

// Paginación y búsqueda
$search = $_GET['search'] ?? '';
$page = max(1, (int) ($proyectos['page'] ?? $_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$total_proyectos = $proyectos['total'] ?? 0;
$total_finalizados = (int) ($proyectos['finalizados'] ?? 0);
$proyectos = $proyectos['data'] ?? [];
$total_pages = ceil($total_proyectos / $limit);
$desde = $total_proyectos > 0 ? $offset + 1 : 0;
$hasta = min($offset + $limit, $total_proyectos);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Gestión de Proyectos - Sistema de Asistencia</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/proyectos.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/empresa-admin.css?v=20261201">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/proyectos.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/assignment-preview.js?v=20261201"></script>
    <script>
        window.BASE_PATH = <?= json_encode((defined('BASE_PATH') ? BASE_PATH : '/') . 'index.php?uri=adminEmpresa') ?>;
        window.APP_RETURN_TO = <?= json_encode($returnRoute, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    </script>
    
    <style>
        /* Estilos adicionales para garantizar responsividad */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 1rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px; /* Evita que las columnas se compriman demasiado */
        }

        .data-table th,
        .data-table td {
            padding: 12px 8px;
            word-break: break-word;
            overflow-wrap: anywhere; /* Garantiza que rompa en cualquier punto si es un texto largo sin espacios */
            vertical-align: middle;
            max-width: 250px; /* Evita que columnas con texto infinito sobresalgan del viewport */
            white-space: normal;
        }

        .actions {
            white-space: nowrap;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn-icon {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            padding: 6px;
            transition: transform 0.2s;
        }

        .btn-icon:hover {
            transform: scale(1.1);
        }

        /* Paginate */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .page-link {
            padding: 8px 14px;
            border-radius: 6px;
            background: white;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #333;
            transition: all 0.2s;
        }
        .page-link.active {
            background: #1e293b;
            color: white;
            border-color: #1e293b;
        }
        .page-link:hover:not(.active) {
            background: #f1f5f9;
        }

        /* Ajustes para móviles */
        @media (max-width: 768px) {
            .container {
                padding: 0 10px;
            }

            .title h2 {
                font-size: 1.5rem;
            }

            .data-table th,
            .data-table td {
                padding: 8px 6px;
                font-size: 0.85rem;
            }

            .btn-primary {
                display: block;
                width: 100%;
                text-align: center;
                margin-top: 10px;
                box-sizing: border-box;
            }

            .table-container > div[style*="display: flex"] {
                flex-direction: column;
                align-items: stretch !important;
            }

            .table-container h3 {
                margin-bottom: 10px;
                text-align: center;
            }

            .alert {
                font-size: 0.9rem;
                padding: 10px;
            }
        }

        @media (max-width: 480px) {
            .data-table th,
            .data-table td {
                font-size: 0.75rem;
                padding: 6px 4px;
            }

            .btn-icon {
                font-size: 1rem;
                padding: 4px;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Gestión de Proyectos</h2>
                <p>Administre los proyectos y sus ubicaciones geográficas</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>" id="sys-alert">
                    <?= htmlspecialchars($message) ?>
                </div>
                <script>
                    setTimeout(() => {
                        const alert = document.getElementById('sys-alert');
                        if (alert) {
                            alert.style.transition = 'opacity 0.5s';
                            alert.style.opacity = '0';
                            setTimeout(() => alert.style.display = 'none', 500);
                        }
                    }, 1000);
                </script>
            <?php endif; ?>

            <section class="project-admin-toolbar" aria-label="Filtros de proyectos">
                <form action="index.php" method="GET" class="project-admin-search">
                    <input type="hidden" name="uri" value="adminEmpresa/crudProyectos">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="search" name="search" class="search-input"
                        placeholder="Buscar proyecto o ubicación"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn-primary" aria-label="Buscar proyectos">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                    <?php if ($search !== ''): ?>
                        <a class="project-admin-clear" href="<?= app_navigation_url('adminEmpresa/crudProyectos', $returnRoute) ?>">
                            Limpiar
                        </a>
                    <?php endif; ?>
                </form>
                <a href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/crudProyectos') ?>"
                    class="btn-primary project-admin-create">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    Nuevo proyecto
                </a>
            </section>

            <div class="project-admin-grid">
                <?php if (empty($proyectos)): ?>
                    <p class="project-admin-empty">No hay proyectos activos o pausados que coincidan con la búsqueda.</p>
                <?php else: ?>
                    <?php foreach ($proyectos as $proyecto): ?>
                        <?php
                        $projectUrl = app_navigation_url('adminEmpresa/detalleProyecto', 'adminEmpresa/crudProyectos')
                            . '&id=' . (int) $proyecto['id_proyecto'];
                        $statusClass = strtolower(str_replace(' ', '-', trim($proyecto['estado_proyecto'] ?? '')));
                        ?>
                        <article class="project-admin-card">
                            <a class="project-admin-card__main" href="<?= $projectUrl ?>">
                                <span class="project-admin-card__topline">
                                    <span class="project-admin-status project-admin-status--<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($proyecto['estado_proyecto'] ?? '') ?>
                                    </span>
                                    <i class="bi bi-arrow-up-right project-admin-card__arrow" aria-hidden="true"></i>
                                </span>
                                <h3><?= htmlspecialchars($proyecto['nombre_proyecto'] ?? '') ?></h3>
                                <p class="project-admin-card__location">
                                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                    <?= htmlspecialchars($proyecto['ubicacion_nombre'] ?: 'Ubicación no especificada') ?>
                                </p>
                                <p class="project-admin-card__lead<?= empty($proyecto['jefe_proyecto']) ? ' project-admin-card__lead--missing' : '' ?>">
                                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                                    <?= !empty($proyecto['jefe_proyecto'])
                                        ? 'Jefe: ' . htmlspecialchars($proyecto['jefe_proyecto'])
                                        : 'Sin jefe: asígnelo antes de incorporar personal' ?>
                                </p>
                                <div class="project-admin-card__metrics">
                                    <span><strong><?= (int) ($proyecto['personas_asignadas'] ?? 0) ?></strong> equipo</span>
                                    <span><strong><?= (int) ($proyecto['asistencias_hoy'] ?? 0) ?></strong> asistencias hoy</span>
                                    <span><strong><?= (int) ($proyecto['informes_total'] ?? 0) ?></strong> informes</span>
                                </div>
                                <span class="project-admin-card__dates">
                                    <?= htmlspecialchars($proyecto['fecha_inicio'] ?? '-') ?>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    <?= !empty($proyecto['fecha_fin_indeterminada'])
                                        ? 'Sin fecha de fin'
                                        : htmlspecialchars($proyecto['fecha_fin_estimada'] ?? '-') ?>
                                </span>
                            </a>
                            <div class="project-admin-card__actions">
                                <a href="<?= $projectUrl ?>">Administrar proyecto</a>
                                <a href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/crudProyectos') ?>&amp;id=<?= (int) $proyecto['id_proyecto'] ?>"
                                    aria-label="Editar <?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="bi bi-pencil" aria-hidden="true"></i> Editar
                                </a>
                                <a href="<?= app_navigation_url('adminEmpresa/proyectos/delete/' . (int) $proyecto['id_proyecto'], 'adminEmpresa/crudProyectos') ?>"
                                    onclick="return confirm(<?= htmlspecialchars(json_encode('¿Eliminar el proyecto ' . $proyecto['nombre_proyecto'] . '?'), ENT_QUOTES, 'UTF-8') ?>)">
                                    <i class="bi bi-trash" aria-hidden="true"></i> Eliminar
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

                <a class="project-admin-archive-card"
                    href="<?= app_navigation_url('adminEmpresa/proyectosFinalizados', 'adminEmpresa/crudProyectos') ?>">
                    <span class="project-admin-archive-card__icon"><i class="bi bi-archive" aria-hidden="true"></i></span>
                    <span>
                        <strong>Proyectos finalizados</strong>
                        <small><?= $total_finalizados ?> proyectos · consultar historial</small>
                    </span>
                    <i class="bi bi-arrow-right project-admin-card__arrow" aria-hidden="true"></i>
                </a>
            </div>

            <?php if ($total_pages > 1): ?>
                <nav class="pagination project-admin-pagination" aria-label="Paginación de proyectos">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="<?= app_navigation_url('adminEmpresa/crudProyectos', $returnRoute) ?>&amp;search=<?= urlencode($search) ?>&amp;page=<?= $i ?>"
                            class="page-link <?= $page === $i ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
            <p class="project-admin-summary">
                Mostrando <strong><?= $desde ?></strong> a <strong><?= $hasta ?></strong> de
                <strong><?= $total_proyectos ?></strong> proyectos activos o pausados.
            </p>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/assignmentPreviewDialog.php'; ?>
    <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="<?= app_navigation_url('adminEmpresa/crudProyectos', $returnRoute) ?>&amp;search=<?= urlencode($search) ?>&amp;page=<?= $i ?>" class="page-link <?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
    <p style="width:min(98%,1700px);margin:0 auto 24px;color:#64748b;font-size:.85rem;">
        Mostrando <strong><?= $desde ?></strong> a <strong><?= $hasta ?></strong> de <strong><?= $total_proyectos ?></strong> proyectos
    </p>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>