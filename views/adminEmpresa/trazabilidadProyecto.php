<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos']);
$rutasPermitidas = app_navigation_allowed_return_routes()['adminEmpresa'] ?? [];
$rutaAbuelo = trim((string) ($_GET['return_parent'] ?? 'adminEmpresa/crudProyectos'), '/');
if (!in_array($rutaAbuelo, $rutasPermitidas, true)) {
    $rutaAbuelo = 'adminEmpresa/crudProyectos';
}
$esSedeCentral = (int) $proyecto['id_proyecto'] === \App\Models\ProyectoModel::CENTRAL_OFFICE_PROJECT_ID;
$etiquetasRoles = [
    'Gerente_General' => 'Gerencia General',
    'Administrador_Oficina' => 'Administración de Oficina',
    'Jefe_Proyectos' => 'Jefes de Proyecto',
    'Residente_Obra' => 'Residentes de Obra',
    'Supervisor_Campo' => 'Supervisores de Campo',
    'Empleado' => 'Empleados',
    'Practicante' => 'Practicantes',
];
$retornoProyecto = app_navigation_url('adminEmpresa/detalleProyecto', $rutaAbuelo)
    . '&id=' . (int) $proyecto['id_proyecto'];
$etiquetasTipo = [
    'Area' => 'Área',
    'Cargo' => 'Cargo',
    'Proyecto' => 'Proyecto',
    'Rol' => 'Rol',
];
$etiquetasAccion = [
    'Asignado' => 'Asignación',
    'Liberado' => 'Retiro',
    'Reasignado' => 'Reasignación',
];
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
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/empresa-admin.css?v=20261203">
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
                    <p class="panel-eyebrow">Proyectos</p>
                    <h1 class="panel-title">Trazabilidad del personal</h1>
                    <p class="panel-subtitle">
                        <?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                        · <?= htmlspecialchars($proyecto['estado_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
                <a class="panel-btn panel-btn--ghost" href="<?= htmlspecialchars($retornoProyecto, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al proyecto
                </a>
            </header>

            <p class="project-trace-intro">
                Cada persona muestra primero su movimiento más reciente. Los cambios internos solo aparecen mientras
                estuvo asignada a este proyecto.
            </p>

            <?php if (!$personas): ?>
                <section class="project-trace-empty">
                    <span class="project-trace-empty__icon" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
                    <h2>Sin movimientos registrados</h2>
                    <p>No hay asignaciones ni cambios de personal para mostrar en este proyecto.</p>
                </section>
            <?php else: ?>
                <div class="project-trace-people">
                    <?php $rolAnterior = null; ?>
                    <?php foreach ($personas as $persona): ?>
                        <?php
                        $nombreRol = (string) ($persona['nombre_rol'] ?? '');
                        $esGerente = $esSedeCentral && $nombreRol === 'Gerente_General';
                        $etiquetaRol = $etiquetasRoles[$nombreRol] ?? str_replace('_', ' ', $nombreRol);
                        if ($esSedeCentral && $nombreRol !== $rolAnterior):
                            $rolAnterior = $nombreRol;
                        ?>
                            <h2 class="project-trace-role-heading">
                                <?= htmlspecialchars($etiquetaRol, ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($esGerente): ?>
                                    <span class="project-central-role-heading__primary">Principales</span>
                                <?php endif; ?>
                            </h2>
                        <?php endif; ?>
                        <section class="project-trace-person <?= $esGerente ? 'project-trace-person--primary' : '' ?>"
                            aria-label="Historial de <?= htmlspecialchars($persona['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            <header class="project-trace-person__head">
                                <div>
                                    <h2><?= htmlspecialchars($persona['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
                                    <p>
                                        <?= $nombreRol !== ''
                                            ? htmlspecialchars(str_replace('_', ' ', $nombreRol), ENT_QUOTES, 'UTF-8') . ' · '
                                            : '' ?>
                                        <?= (int) $persona['cambios_internos'] ?> cambios internos registrados
                                    </p>
                                    <?php if ($esGerente): ?>
                                        <span class="project-role-badge project-role-badge--lead">Gerencia principal</span>
                                    <?php endif; ?>
                                </div>
                                <span class="project-trace-status <?= $persona['vigente'] ? 'project-trace-status--current' : 'project-trace-status--past' ?>">
                                    <?= $persona['vigente'] ? 'Asignación vigente' : 'Asignación finalizada' ?>
                                </span>
                            </header>

                            <?php if (empty($persona['eventos'])): ?>
                                <p class="project-trace-no-events">No hay movimientos con fecha disponible.</p>
                            <?php else: ?>
                                <ol class="project-trace-timeline">
                                    <?php foreach ($persona['eventos'] as $evento): ?>
                                        <?php
                                        $tipo = $etiquetasTipo[$evento['tipo_asignacion']] ?? $evento['tipo_asignacion'];
                                        $accion = $etiquetasAccion[$evento['accion']] ?? $evento['accion'];
                                        $movimiento = $evento['tipo_movimiento'] ?? 'Cambio interno';
                                        if ($movimiento === 'Cambio interno') {
                                            $tituloMovimiento = 'Cambio de ' . $tipo;
                                        } elseif ($movimiento === 'Asignación al proyecto') {
                                            $tituloMovimiento = 'Ingreso al proyecto';
                                        } elseif (strpos($movimiento, 'Asignación vigente') === 0) {
                                            $tituloMovimiento = $movimiento;
                                        } else {
                                            $tituloMovimiento = $movimiento;
                                        }
                                        $fechaEvento = (string) ($evento['fecha_evento'] ?? '');
                                        $fechaTimestamp = $fechaEvento !== '' ? strtotime($fechaEvento) : false;
                                        $fechaLegible = $fechaTimestamp !== false
                                            ? date('d/m/Y · H:i', $fechaTimestamp)
                                            : 'Fecha no registrada';
                                        $valorAnterior = $evento['referencia_anterior_nombre'] ?? null;
                                        $valorNuevo = $evento['referencia_nueva_nombre'] ?? null;
                                        ?>
                                        <li class="project-trace-event">
                                            <span class="project-trace-event__marker" aria-hidden="true"></span>
                                            <article class="project-trace-event__card">
                                                <div class="project-trace-event__top">
                                                    <div>
                                                        <h3><?= htmlspecialchars($tituloMovimiento, ENT_QUOTES, 'UTF-8') ?></h3>
                                                        <p><?= htmlspecialchars($fechaLegible, ENT_QUOTES, 'UTF-8') ?></p>
                                                    </div>
                                                    <span class="project-trace-event__type">
                                                        <?= htmlspecialchars($tipo . ' · ' . $accion, ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                </div>
                                                <dl class="project-trace-change">
                                                    <div>
                                                        <dt>Antes</dt>
                                                        <dd><?= htmlspecialchars((string) ($valorAnterior ?: ($evento['tipo_asignacion'] === 'Proyecto' ? 'Sin proyecto asignado' : 'No registrado')), ENT_QUOTES, 'UTF-8') ?></dd>
                                                    </div>
                                                    <div>
                                                        <dt>Después</dt>
                                                        <dd><?= htmlspecialchars((string) ($valorNuevo ?: ($evento['tipo_asignacion'] === 'Proyecto' ? 'Sin asignación' : 'No registrado')), ENT_QUOTES, 'UTF-8') ?></dd>
                                                    </div>
                                                </dl>
                                                <p class="project-trace-event__actor">
                                                    <i class="bi bi-person-check" aria-hidden="true"></i>
                                                    Registrado por <strong><?= htmlspecialchars($evento['actor_nombre'] ?: 'Sistema', ENT_QUOTES, 'UTF-8') ?></strong>
                                                </p>
                                            </article>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
