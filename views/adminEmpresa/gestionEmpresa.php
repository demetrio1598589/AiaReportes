<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\AsistenciaModel;
use App\Models\EmpresaModel;
use App\Models\ProyectoModel;
use App\Models\RolModel;

// La estructura empresarial está disponible para Administración y Gerencia General.
AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/'));
    exit;
}

$empresaModel = new EmpresaModel();
$proyectoModel = new ProyectoModel();
$horarioModel = new AsistenciaModel($empresaModel->getConnection());

$mensajesEmpresa = [
    'creado' => 'Registro creado correctamente.',
    'editado' => 'Cambios guardados correctamente.',
];
$claveMensajeEmpresa = is_string($_GET['msg'] ?? null) ? $_GET['msg'] : '';
$mensajeEmpresa = $mensajesEmpresa[$claveMensajeEmpresa] ?? null;
$mensajeTipo = 'success';
if (!empty($_SESSION['message'])) {
    $mensajeEmpresa = (string) $_SESSION['message'];
    $mensajeTipo = (string) ($_SESSION['message_type'] ?? 'success');
    unset($_SESSION['message'], $_SESSION['message_type']);
}

$totalCargos = count($empresaModel->getAllCargos());
$totalAreas = count($empresaModel->getAllAreas());
$totalRoles = count((new RolModel())->all());
$proyectos = array_values(array_filter(
    $proyectoModel->getAll(),
    static fn(array $proyecto): bool => (int) ($proyecto['id_proyecto'] ?? 0)
        !== ProyectoModel::CENTRAL_OFFICE_PROJECT_ID
));
$totalProyectos = count($proyectos);
$totalHorarios = $horarioModel->contarTiposHorario();
$proyectosActivos = 0;
foreach ($proyectos as $p) {
    if (($p['estado_proyecto'] ?? '') === 'Activo') {
        $proyectosActivos++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empresa - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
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
            <div class="panel-page">
                <?php if ($mensajeEmpresa !== null): ?>
                    <div class="panel-alert panel-alert--<?= htmlspecialchars($mensajeTipo, ENT_QUOTES, 'UTF-8') ?>" role="status">
                        <?= htmlspecialchars($mensajeEmpresa, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <header class="panel-head">
                    <div>
                        <p class="panel-eyebrow">Estructura de la organización</p>
                        <h1 class="panel-title">Empresa</h1>
                        <p class="panel-subtitle">
                            Define áreas, cargos, horarios y proyectos que sostienen la operación.
                        </p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminEmpresa/crudProyectos', 'adminEmpresa/gestionEmpresa') ?>">
                            <i class="bi bi-diagram-3" aria-hidden="true"></i> Ver proyectos
                        </a>
                        <a class="panel-btn panel-btn--primary" href="<?= app_navigation_url('adminEmpresa/crearCargo', 'adminEmpresa/gestionEmpresa') ?>">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo cargo
                        </a>
                    </div>
                </header>

                <section class="stat-grid" aria-label="Resumen de estructura">
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Áreas</p>
                            <p class="stat-value"><?= number_format($totalAreas) ?></p>
                            <p class="stat-hint">Unidades organizativas</p>
                        </div>
                        <span class="stat-icon tone-violet"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span>
                    </article>
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Cargos</p>
                            <p class="stat-value"><?= number_format($totalCargos) ?></p>
                            <p class="stat-hint">Puestos definidos</p>
                        </div>
                        <span class="stat-icon tone-orange"><i class="bi bi-briefcase-fill" aria-hidden="true"></i></span>
                    </article>
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Proyectos</p>
                            <p class="stat-value"><?= number_format($totalProyectos) ?></p>
                            <p class="stat-hint"><?= number_format($proyectosActivos) ?> activos</p>
                        </div>
                        <span class="stat-icon tone-blue"><i class="bi bi-diagram-3-fill" aria-hidden="true"></i></span>
                    </article>
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Roles del sistema</p>
                            <p class="stat-value"><?= number_format($totalRoles) ?></p>
                            <p class="stat-hint">Perfiles de acceso</p>
                        </div>
                        <span class="stat-icon tone-green"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
                    </article>
                </section>

                <section class="panel-section">
                    <div class="panel-section-head">
                        <div>
                            <h2>Módulos de estructura</h2>
                            <p>Administra cada componente de la empresa.</p>
                        </div>
                    </div>

                    <div class="module-grid">
                        <a class="module-card" href="<?= app_navigation_url('adminEmpresa/crudAreas', 'adminEmpresa/gestionEmpresa') ?>">
                            <span class="module-icon tone-violet"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Áreas</h3>
                            <p class="module-desc">Crea, edita y elimina las áreas y departamentos de la empresa.</p>
                            <span class="module-meta"><?= number_format($totalAreas) ?> áreas registradas</span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('adminEmpresa/crudCargos', 'adminEmpresa/gestionEmpresa') ?>">
                            <span class="module-icon tone-orange"><i class="bi bi-briefcase-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Cargos</h3>
                            <p class="module-desc">Define los puestos de trabajo y su descripción dentro de la organización.</p>
                            <span class="module-meta"><?= number_format($totalCargos) ?> cargos registrados</span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('adminEmpresa/crudHorarios', 'adminEmpresa/gestionEmpresa') ?>">
                            <span class="module-icon tone-green"><i class="bi bi-clock-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Horarios</h3>
                            <p class="module-desc">Configura turnos, horas esperadas y tolerancia para la asistencia.</p>
                            <span class="module-meta"><?= number_format($totalHorarios) ?> horarios registrados</span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('adminEmpresa/crudProyectos', 'adminEmpresa/gestionEmpresa') ?>">
                            <span class="module-icon tone-blue"><i class="bi bi-diagram-3-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Proyectos</h3>
                            <p class="module-desc">Configura obras, sedes, ubicaciones y perímetros de marcación.</p>
                            <span class="module-meta"><?= number_format($proyectosActivos) ?> activos de <?= number_format($totalProyectos) ?></span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>

                        <a class="module-card" href="<?= app_navigation_url('adminEmpresa/rolUsuarios', 'adminEmpresa/gestionEmpresa') ?>">
                            <span class="module-icon tone-green"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
                            <h3 class="module-title">Roles de usuarios</h3>
                            <p class="module-desc">Revisa los perfiles de acceso y sus permisos en el sistema.</p>
                            <span class="module-meta">Control de accesos</span>
                            <i class="bi bi-arrow-right module-arrow" aria-hidden="true"></i>
                        </a>
                    </div>
                </section>

                <section class="panel-card project-mini-crud" aria-label="Gestión rápida de proyectos">
                    <div class="panel-card__head">
                        <div>
                            <h2>Proyectos</h2>
                            <p>Consulta, crea o edita proyectos sin salir de la estructura de empresa.</p>
                        </div>
                        <a class="panel-btn panel-btn--primary panel-btn--sm"
                            href="<?= app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/gestionEmpresa') ?>">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo proyecto
                        </a>
                    </div>
                    <?php if (empty($proyectos)): ?>
                        <p class="daily-event-empty">Todavía no hay proyectos registrados.</p>
                    <?php else: ?>
                        <div class="panel-table-wrap">
                            <table class="panel-table">
                                <thead>
                                    <tr>
                                        <th>Proyecto</th>
                                        <th>Ubicación</th>
                                        <th>Estado</th>
                                        <th style="text-align:right;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($proyectos, 0, 8) as $proyecto): ?>
                                        <?php
                                        $idProyecto = (int) $proyecto['id_proyecto'];
                                        $urlDetalle = app_navigation_url('adminEmpresa/detalleProyecto', 'adminEmpresa/gestionEmpresa')
                                            . '&id=' . $idProyecto;
                                        $urlEdicion = app_navigation_url('adminEmpresa/agregarProyecto', 'adminEmpresa/gestionEmpresa')
                                            . '&id=' . $idProyecto;
                                        $estadoProyecto = (string) ($proyecto['estado_proyecto'] ?? '');
                                        $claseEstado = $estadoProyecto === 'Activo'
                                            ? 'chip--green'
                                            : ($estadoProyecto === 'Pausado' ? 'chip--amber' : 'chip--gray');
                                        ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars((string) $proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars((string) ($proyecto['ubicacion_nombre'] ?: 'Sin ubicación'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="chip <?= $claseEstado ?>"><?= htmlspecialchars($estadoProyecto, ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td>
                                                <div class="panel-actions-cell">
                                                    <a class="panel-icon-btn" href="<?= $urlDetalle ?>" aria-label="Administrar <?= htmlspecialchars((string) $proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>" title="Administrar proyecto">
                                                        <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                                    </a>
                                                    <a class="panel-icon-btn" href="<?= $urlEdicion ?>" aria-label="Editar <?= htmlspecialchars((string) $proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>" title="Editar proyecto">
                                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="project-mini-crud__footer">
                            <span class="panel-muted">
                                Mostrando <?= min(8, $totalProyectos) ?> de <?= number_format($totalProyectos) ?> proyectos
                            </span>
                            <a class="panel-link" href="<?= app_navigation_url('adminEmpresa/crudProyectos', 'adminEmpresa/gestionEmpresa') ?>">Abrir gestión completa</a>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
