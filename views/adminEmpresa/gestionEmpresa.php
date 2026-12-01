<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\EmpresaModel;
use App\Models\ProyectoModel;
use App\Models\RolModel;

// Verificar sesión y rol: la estructura empresarial la administra el gerente.
AuthMiddleware::checkRole(['Gerente_General']);

$usuario = $_SESSION['user'] ?? null;
if (!$usuario) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/'));
    exit;
}

$empresaModel = new EmpresaModel();
$proyectoModel = new ProyectoModel();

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
$proyectos = $proyectoModel->getAll();
$totalProyectos = count($proyectos);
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
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=20261117">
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
                            Define las áreas, cargos y proyectos que sostienen la operación. Esta sección está reservada a la Gerencia General.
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
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
