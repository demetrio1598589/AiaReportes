<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Gerente_General']);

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
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/proyectos.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/proyectos.js"></script>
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

            <!-- Tabla de Proyectos -->
            <div class="table-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                    <h3 style="margin: 0; min-width: 150px;">Lista de Proyectos</h3>
                    
                    <div class="search-container" style="flex:1; max-width: 400px; min-width: 200px;">
                        <form action="index.php" method="GET" style="display: flex; gap: 10px; width: 100%;">
                            <input type="hidden" name="uri" value="adminEmpresa/crudProyectos">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="text" name="search" class="search-input" 
                                   style="padding: 8px; border: 1px solid #ccc; border-radius: 4px; flex: 1;"
                                   placeholder="Buscar por Nombre o Lugar..." 
                                   value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn-primary" style="padding: 8px 15px; border: none; cursor: pointer;">🔍</button>
                            <?php if (!empty($search)): ?>
                                <button type="button" class="btn-primary" style="background:#6c757d; padding: 8px 15px; border: none; cursor: pointer;" onclick="window.location.href='<?= app_navigation_url('adminEmpresa/crudProyectos', $returnRoute) ?>'">✖</button>
                            <?php endif; ?>
                        </form>
                    </div>

                    <a href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/crudProyectos') ?>" class="btn-primary"
                        style="text-decoration: none; padding: 10px 15px; display: inline-flex; align-items: center; justify-content: center; gap: 5px;">
                        ➕ Nuevo Proyecto
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="background: #030083; color: #fff;">#</th>
                                <th style="background: #030083; color: #fff;">Nombre del Proyecto</th>
                                <th style="background: #030083; color: #fff;">Dirección</th>
                                <th style="background: #030083; color: #fff;">Tipo</th>
                                <th style="background: #030083; color: #fff;">Radio (m)</th>
                                <th style="background: #030083; color: #fff;">Estado</th>
                                <th style="background: #030083; color: #fff;">Fecha Inicio</th>
                                <th style="background: #030083; color: #fff;">Fecha Fin</th>
                                <th style="background: #030083; color: #fff;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($proyectos)): ?>
                                <tr>
                                    <td colspan="9" class="text-center">No hay proyectos registrados</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($proyectos as $idx => $proyecto): ?>
                                    <tr>
                                        <td><?= $offset + $idx + 1 ?></td>
                                        <td><?= htmlspecialchars($proyecto['nombre_proyecto']) ?></td>
                                        <td><?= htmlspecialchars($proyecto['ubicacion_nombre']) ?></td>
                                        <td><?= htmlspecialchars($proyecto['tipo_lugar']) ?></td>
                                        <td><?= htmlspecialchars($proyecto['radio_permitido_metros']) ?></td>
                                        <td>
                                            <span class="badge badge-<?= strtolower(str_replace(' ', '', trim($proyecto['estado_proyecto'] ?? ''))) ?>">
                                                <?= htmlspecialchars(trim($proyecto['estado_proyecto'] ?? '')) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($proyecto['fecha_inicio'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($proyecto['fecha_fin_estimada'] ?? '-') ?></td>
                                        <td class="actions">
                                            <button
                                                onclick="window.location.href='<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/crudProyectos') ?>&id=<?= (int) $proyecto['id_proyecto'] ?>'"
                                                class="btn-icon btn-edit" title="Editar">
                                                ✏️
                                            </button>
                                            <button
                                                onclick="confirmDelete(<?= $proyecto['id_proyecto'] ?>, '<?= htmlspecialchars($proyecto['nombre_proyecto']) ?>')"
                                                class="btn-icon btn-delete" title="Eliminar">
                                                🗑️
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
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