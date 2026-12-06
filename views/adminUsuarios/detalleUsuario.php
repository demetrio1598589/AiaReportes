<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../layout/pager.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Administrador_Oficina']);

$nombreCompleto = trim((string) $usuario['nombres'] . ' ' . (string) $usuario['apellidos']);
$rutaPerfil = 'adminUsuarios/detalleUsuario';
$urlPerfil = app_navigation_url($rutaPerfil, $perfilReturnRoute)
    . '&id=' . (int) $usuario['id_usuario'];
$nombreSeccion = [
    'informes' => 'Informes',
    'asistencias' => 'Asistencias',
    'notificaciones' => 'Notificaciones',
][$seccion] ?? '';

$urlSeccion = static function (string $ruta) use ($usuario, $perfilReturnRoute): string {
    return app_navigation_url($ruta, 'adminUsuarios/detalleUsuario')
        . '&id=' . (int) $usuario['id_usuario']
        . '&return_parent=' . rawurlencode($perfilReturnRoute);
};

$urlPagina = static function (int $numero) use (
    $rutaActual,
    $seccion,
    $usuario,
    $perfilReturnRoute
): string {
    $rutaPadre = $seccion === 'perfil' ? $perfilReturnRoute : 'adminUsuarios/detalleUsuario';
    $url = app_navigation_url($rutaActual, $rutaPadre)
        . '&id=' . (int) $usuario['id_usuario']
        . '&pagina=' . $numero;
    if ($seccion !== 'perfil') {
        $url .= '&return_parent=' . rawurlencode($perfilReturnRoute);
    }
    return $url;
};

$mostrarCampo = static function ($valor): string {
    $texto = trim((string) ($valor ?? ''));
    return $texto !== ''
        ? htmlspecialchars($texto, ENT_QUOTES, 'UTF-8')
        : 'No registrado';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($nombreSeccion !== '' ? $nombreSeccion . ' - ' . $nombreCompleto : 'Detalle - ' . $nombreCompleto, ENT_QUOTES, 'UTF-8') ?> - AIA Reportes</title>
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
            <div class="panel-page">
                <header class="panel-head">
                    <div>
                        <p class="panel-eyebrow">Gestión de personas</p>
                        <h1 class="panel-title">
                            <?= $nombreSeccion !== ''
                                ? htmlspecialchars($nombreSeccion . ' de ' . $nombreCompleto, ENT_QUOTES, 'UTF-8')
                                : htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>
                        </h1>
                        <p class="panel-subtitle">
                            <?= htmlspecialchars(str_replace('_', ' ', (string) ($usuario['nombre_rol'] ?? 'Sin rol')), ENT_QUOTES, 'UTF-8') ?>
                            · <?= htmlspecialchars((string) ($usuario['estado'] ?? 'Estado desconocido'), ENT_QUOTES, 'UTF-8') ?>
                            · DNI <?= htmlspecialchars((string) ($usuario['dni'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="panel-actions">
                        <?php if (
                            in_array(strtolower((string) ($_SESSION['user_role'] ?? '')), ['admin', 'gerente_general', 'administrador_oficina'], true)
                            && strcasecmp((string) ($usuario['nombre_rol'] ?? ''), 'Admin') !== 0
                        ): ?>
                            <a class="panel-btn panel-btn--primary"
                                href="<?= app_navigation_url('adminUsuarios/altaUsuario', $perfilReturnRoute) ?>&amp;id=<?= (int) $usuario['id_usuario'] ?>">
                                <i class="bi bi-pencil" aria-hidden="true"></i> Editar usuario
                            </a>
                        <?php endif; ?>
                        <?php if ($seccion !== 'perfil'): ?>
                            <a class="panel-btn panel-btn--ghost" href="<?= htmlspecialchars($urlPerfil, ENT_QUOTES, 'UTF-8') ?>">
                                <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al perfil
                            </a>
                        <?php endif; ?>
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url($perfilReturnRoute) ?>">
                            Volver al listado
                        </a>
                    </div>
                </header>

                <?php if ($seccion === 'perfil'): ?>
                    <section class="panel-card">
                        <div class="panel-card__head">
                            <div>
                                <h2>Datos del usuario</h2>
                                <p>Información de cuenta y contacto registrada en el sistema.</p>
                            </div>
                            <?php if (in_array(strtolower((string) ($_SESSION['user_role'] ?? '')), ['admin', 'gerente_general', 'administrador_oficina'], true)): ?>
                                <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/trazabilidadUsuario', 'adminUsuarios/detalleUsuario') ?>&amp;id=<?= (int) $usuario['id_usuario'] ?>&amp;return_parent=<?= rawurlencode($perfilReturnRoute) ?>">
                                    <i class="bi bi-clock-history" aria-hidden="true"></i> Trazabilidad
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="panel-card__body">
                            <dl class="user-profile-grid">
                                <div class="user-profile-field">
                                    <dt>DNI</dt>
                                    <dd><?= $mostrarCampo($usuario['dni'] ?? null) ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Correo</dt>
                                    <dd><?= $mostrarCampo($usuario['correo'] ?? null) ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Teléfono</dt>
                                    <dd><?= $mostrarCampo($usuario['telefono'] ?? null) ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Dirección</dt>
                                    <dd><?= $mostrarCampo($usuario['direccion'] ?? null) ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Profesión</dt>
                                    <dd><?= $mostrarCampo($usuario['profesion'] ?? null) ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Género</dt>
                                    <dd><?= $mostrarCampo($usuario['genero'] ?? null) ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Fecha de alta</dt>
                                    <dd><?= $mostrarCampo($usuario['fecha_registro'] ?? null) ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Estado de cuenta</dt>
                                    <dd><?= $mostrarCampo($usuario['estado'] ?? null) ?></dd>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <section class="panel-card">
                        <div class="panel-card__head">
                            <div>
                                <h2>Asignaciones actuales</h2>
                                <p>Áreas, cargos, proyectos y horario relacionados con este usuario.</p>
                            </div>
                        </div>
                        <div class="panel-card__body">
                            <div class="user-assignment-grid">
                                <article class="user-assignment-card">
                                    <h3><i class="bi bi-grid-1x2" aria-hidden="true"></i> Áreas</h3>
                                    <?php if (!empty($usuario['areas'])): ?>
                                        <ul>
                                            <?php foreach ($usuario['areas'] as $area): ?>
                                                <li>
                                                    <?= htmlspecialchars((string) $area['nombre_area'], ENT_QUOTES, 'UTF-8') ?>
                                                    <?= (int) $area['es_principal'] === 1 ? ' · Principal' : '' ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p>Sin áreas asignadas.</p>
                                    <?php endif; ?>
                                </article>
                                <article class="user-assignment-card">
                                    <h3><i class="bi bi-briefcase" aria-hidden="true"></i> Cargos</h3>
                                    <?php if (!empty($usuario['cargos'])): ?>
                                        <ul>
                                            <?php foreach ($usuario['cargos'] as $cargo): ?>
                                                <li>
                                                    <?= htmlspecialchars((string) $cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?>
                                                    · <?= htmlspecialchars((string) $cargo['estado_cargo'], ENT_QUOTES, 'UTF-8') ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p>Sin cargos registrados.</p>
                                    <?php endif; ?>
                                </article>
                                <article class="user-assignment-card">
                                    <h3><i class="bi bi-diagram-3" aria-hidden="true"></i> Proyectos</h3>
                                    <?php if (!empty($usuario['proyectos'])): ?>
                                        <ul>
                                            <?php foreach ($usuario['proyectos'] as $proyecto): ?>
                                                <li><?= htmlspecialchars((string) $proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p>Sin proyectos asignados.</p>
                                    <?php endif; ?>
                                </article>
                                <article class="user-assignment-card">
                                    <h3><i class="bi bi-calendar2-week" aria-hidden="true"></i> Horario</h3>
                                    <?php if (!empty($usuario['horario_activo'])): ?>
                                        <p><?= htmlspecialchars((string) $usuario['horario_activo']['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php else: ?>
                                        <p>Sin horario activo.</p>
                                    <?php endif; ?>
                                </article>
                            </div>
                        </div>
                    </section>

                    <section class="panel-section">
                        <div class="panel-section-head">
                            <div>
                                <h2>Consultas del usuario</h2>
                                <p>Abre cada historial para revisar sus registros más recientes; cada lista muestra 20 por página.</p>
                            </div>
                        </div>
                        <div class="user-activity-grid">
                            <a class="user-activity-card" href="<?= htmlspecialchars($urlSeccion('adminUsuarios/detalleUsuario/informes'), ENT_QUOTES, 'UTF-8') ?>">
                                <span class="module-icon tone-blue"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                                <span><strong>Informes</strong><small>Revisar informes asociados.</small></span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                            <a class="user-activity-card" href="<?= htmlspecialchars($urlSeccion('adminUsuarios/detalleUsuario/asistencias'), ENT_QUOTES, 'UTF-8') ?>">
                                <span class="module-icon tone-green"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                                <span><strong>Asistencias</strong><small>Consultar marcaciones registradas.</small></span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                            <?php if ($puedeVerNotificaciones): ?>
                                <a class="user-activity-card" href="<?= htmlspecialchars($urlSeccion('adminUsuarios/detalleUsuario/notificaciones'), ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="module-icon tone-violet"><i class="bi bi-bell" aria-hidden="true"></i></span>
                                    <span><strong>Notificaciones</strong><small>Ver avisos dirigidos al usuario.</small></span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php else: ?>
                    <section class="panel-card">
                        <div class="panel-card__head">
                            <div>
                                <h2><?= htmlspecialchars($nombreSeccion, ENT_QUOTES, 'UTF-8') ?></h2>
                                <p>Registros más recientes del usuario, ordenados por fecha. Máximo 20 por página.</p>
                            </div>
                        </div>
                        <div class="panel-table-wrap movement-table-wrap">
                            <table class="panel-table movement-table">
                                <?php if ($seccion === 'informes'): ?>
                                    <thead><tr><th>Fecha</th><th>Tipo</th><th>Proyecto</th><th>Estado</th><th>Detalle</th></tr></thead>
                                    <tbody>
                                        <?php if (!$registros): ?>
                                            <tr><td colspan="5"><div class="panel-empty"><strong>Sin informes</strong><span>No hay informes disponibles dentro de tu alcance.</span></div></td></tr>
                                        <?php else: ?>
                                            <?php foreach ($registros as $informe): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars((string) ($informe['fecha_informe'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($informe['tipo_informe'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($informe['nombre_proyecto'] ?? 'General'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($informe['estado_informe'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td>
                                                        <?php
                                                        $urlInforme = BASE_PATH . 'index.php?' . http_build_query([
                                                            'uri' => 'informes/validarInforme',
                                                            'id' => (int) $informe['id_informe'],
                                                            'return_to' => 'informes/informesPorProyecto',
                                                            'modo' => 'proyecto',
                                                            'proyecto' => (int) $informe['id_proyecto'],
                                                            'usuario' => (int) $usuario['id_usuario'],
                                                        ]);
                                                        ?>
                                                        <a class="panel-link" href="<?= htmlspecialchars($urlInforme, ENT_QUOTES, 'UTF-8') ?>">Ver informe</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                <?php elseif ($seccion === 'asistencias'): ?>
                                    <thead><tr><th>Fecha</th><th>Entrada</th><th>Salida</th><th>Estado</th><th>Proyecto</th></tr></thead>
                                    <tbody>
                                        <?php if (!$registros): ?>
                                            <tr><td colspan="5"><div class="panel-empty"><strong>Sin asistencias</strong><span>No hay asistencias disponibles dentro de tu alcance.</span></div></td></tr>
                                        <?php else: ?>
                                            <?php foreach ($registros as $asistencia): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars((string) ($asistencia['fecha'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($asistencia['hora_entrada'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($asistencia['hora_salida'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($asistencia['estado_asistencia'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($asistencia['nombre_proyecto'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                <?php else: ?>
                                    <thead><tr><th>Fecha</th><th>Tipo</th><th>Asunto</th><th>Mensaje</th><th>Proyecto</th></tr></thead>
                                    <tbody>
                                        <?php if (!$registros): ?>
                                            <tr><td colspan="5"><div class="panel-empty"><strong>Sin notificaciones</strong><span>No hay notificaciones disponibles para este usuario.</span></div></td></tr>
                                        <?php else: ?>
                                            <?php foreach ($registros as $notificacion): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars((string) ($notificacion['fecha_creacion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars(\App\Controller\NotificacionController::etiquetaTipo((string) ($notificacion['tipo'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($notificacion['asunto'] ?? 'Sin asunto'), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($notificacion['mensaje'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td><?= htmlspecialchars((string) ($notificacion['nombre_proyecto'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                <?php endif; ?>
                            </table>
                        </div>
                        <footer class="panel-footer">
                            <?= panelCount($desde, $hasta, $total, 'registros') ?>
                            <?= panelPager($pagina, $totalPaginas, $urlPagina) ?>
                        </footer>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
