<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Administrador_Oficina']);
$controller = new InformeController();
$informeModel = new \App\Models\InformeModel();

$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
$modoProyecto = (string) ($_GET['modo'] ?? '') === 'proyecto' || $rolActual === 'jefe_proyectos';
if ($modoProyecto && !in_array($rolActual, ['admin', 'gerente_general', 'jefe_proyectos', 'administrador_oficina'], true)) {
    http_response_code(403);
    exit('No tiene permisos para consultar informes por proyecto.');
}

$alcanceGlobal = in_array($rolActual, ['admin', 'gerente_general'], true);
$proyectosFiltro = $alcanceGlobal
    ? (new \App\Models\ProyectoModel())->getAll()
    : (new \App\Models\ProyectoModel())->getByUsuario((int) ($_SESSION['user']['id_usuario'] ?? 0));
$idsProyectosPermitidos = array_values(array_unique(array_map(
    static function (array $proyecto): int {
        return (int) $proyecto['id_proyecto'];
    },
    $proyectosFiltro
)));
$proyectoSolicitado = (int) ($_GET['proyecto'] ?? 0);
$proyectoNoPermitido = $proyectoSolicitado > 0
    && !in_array($proyectoSolicitado, $idsProyectosPermitidos, true);
$proyectoNoSeleccionado = $modoProyecto && $proyectoSolicitado <= 0;
$usuarioSolicitado = (int) ($_GET['usuario'] ?? 0);
$usuariosFiltro = $proyectoSolicitado > 0 && !$proyectoNoPermitido
    ? $informeModel->obtenerUsuariosPorProyecto($proyectoSolicitado)
    : [];
$idsUsuariosProyecto = array_map('intval', array_column($usuariosFiltro, 'id_usuario'));
$usuarioNoPermitido = $usuarioSolicitado > 0
    && ($proyectoSolicitado <= 0 || !in_array($usuarioSolicitado, $idsUsuariosProyecto, true));

$tipoSolicitado = $modoProyecto
    ? 'Semanal'
    : (array_key_exists('tipo', $_GET) ? (string) ($_GET['tipo'] ?? '') : 'Semanal');
if (!in_array($tipoSolicitado, ['', 'Diario', 'Semanal', 'Mensual'], true)) {
    $tipoSolicitado = 'Semanal';
}

$filtros = [
    'search' => $_GET['search'] ?? null,
    'tipo_informe' => $tipoSolicitado !== '' ? $tipoSolicitado : null,
    'id_proyecto' => $modoProyecto
        ? ($proyectoNoPermitido || $proyectoNoSeleccionado ? -1 : $proyectoSolicitado)
        : ($_GET['proyecto'] ?? null),
    'origen' => $_GET['origen'] ?? null,
    'fecha_desde' => $_GET['desde'] ?? null,
    'fecha_hasta' => $_GET['hasta'] ?? null
];
$filtros['id_usuario'] = $usuarioNoPermitido || $usuarioSolicitado <= 0 ? null : $usuarioSolicitado;

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;

$res = ($proyectoNoPermitido || $proyectoNoSeleccionado || $usuarioNoPermitido)
    ? ['data' => [], 'total' => 0, 'limit' => 20]
    : $controller->obtenerHistorial($filtros, $page, $modoProyecto ? 0 : 200);

$informes = $res['data'];
$total_records = $res['total'];
$limit = $res['limit'];
$total_pages = ceil($total_records / $limit);
$desdeRegistro = $total_records > 0 ? (($page - 1) * $limit + 1) : 0;
$hastaRegistro = min($page * $limit, $total_records);
$resumenesSemanales = $modoProyecto && $proyectoNoSeleccionado
    ? $informeModel->obtenerResumenSemanalesPorProyecto($idsProyectosPermitidos)
    : [];
$uriHistorial = $modoProyecto ? 'informes/informesPorProyecto' : 'informes/historialInformes';
$rutaHistorial = BASE_PATH . 'index.php?uri=' . $uriHistorial;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title><?= $modoProyecto ? 'Informes por proyecto' : 'Historial General de Informes' ?> - AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .filter-container {
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            border: 1px solid #e2e8f0;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-weight: 600;
            color: #4a5568;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px 12px;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.2s;
        }

        .filter-group input:focus {
            border-color: #4f46e5;
            outline: none;
        }

        .list-container {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 15px 12px;
            border-bottom: 1px solid #edf2f7;
            text-align: left;
        }

        th {
            background-color: #f7fafc;
            color: #4a5568;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
        }

        tr:hover {
            background-color: #f8fafc;
        }

        .btn-search {
            background: #1e293b;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.2s;
        }

        .btn-search:hover {
            background: #0f172a;
        }

        .btn-view {
            padding: 8px 14px;
            background: #4f46e5;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-view:hover {
            background: #4338ca;
        }

        .pagination {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 25px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 14px;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            color: #4a5568;
            border-radius: 6px;
            font-size: 14px;
        }

        .pagination .active {
            background: #4f46e5;
            color: #fff;
            border-color: #4f46e5;
        }

        .tipo-badge {
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-semanal {
            background: #e0f2fe;
            color: #0369a1;
        }

        .badge-mensual {
            background: #fef3c7;
            color: #92400e;
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130c">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <div class="title">
                <h2>
                    <?= $modoProyecto ? 'Informes por proyecto' : 'Historial Maestro de Informes' ?>
                    <a class="help-context-link"
                        href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=historial"
                        title="Ver la guía de historial y reportes">? Ayuda</a>
                </h2>
                <p>
                    <?= $modoProyecto
                        ? 'Consulta los informes semanales, sus estados y versiones dentro de cada proyecto.'
                        : 'Administración y consulta de reportes de todo el personal. Por defecto se muestran los informes semanales.' ?>
                </p>
            </div>

            <?php if ($modoProyecto && !$alcanceGlobal): ?>
                <div class="aia-alert aia-alert-info">
                    Solo se muestran proyectos que tiene asignados.
                </div>
            <?php endif; ?>

            <?php if ($modoProyecto && $proyectoNoSeleccionado): ?>
                <?php if (empty($proyectosFiltro)): ?>
                    <div class="report-empty-state">
                        <i class="bi bi-folder2-open" aria-hidden="true"></i>
                        <p><?= $alcanceGlobal ? 'No hay proyectos disponibles para consultar.' : 'No tiene proyectos asignados para consultar.' ?></p>
                    </div>
                <?php else: ?>
                    <div class="report-project-grid" aria-label="Proyectos con informes semanales">
                        <?php foreach ($proyectosFiltro as $proyecto): ?>
                            <?php
                            $idProyectoCard = (int) $proyecto['id_proyecto'];
                            $resumenProyecto = $resumenesSemanales[$idProyectoCard] ?? [
                                'total' => 0,
                                'en_revision' => 0,
                                'observados' => 0,
                                'en_correccion' => 0,
                                'aprobados' => 0,
                            ];
                            $urlProyectoCard = $rutaHistorial . '&proyecto=' . $idProyectoCard;
                            ?>
                            <a class="report-project-card" href="<?= htmlspecialchars($urlProyectoCard, ENT_QUOTES, 'UTF-8') ?>">
                                <span class="report-project-card-top">
                                    <span class="report-project-icon" aria-hidden="true"><i class="bi bi-folder2"></i></span>
                                    <span class="report-project-total">
                                        <strong><?= (int) $resumenProyecto['total'] ?></strong>
                                        <small>semanales</small>
                                    </span>
                                </span>
                                <span class="report-project-name"><?= htmlspecialchars((string) $proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="report-project-stats">
                                    <span><strong><?= (int) $resumenProyecto['en_revision'] ?></strong> en revisión</span>
                                    <span><strong><?= (int) $resumenProyecto['observados'] + (int) $resumenProyecto['en_correccion'] ?></strong> observados</span>
                                    <span><strong><?= (int) $resumenProyecto['aprobados'] ?></strong> aprobados</span>
                                </span>
                                <span class="report-project-link">Abrir trazabilidad <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
            <?php if ($modoProyecto && $proyectoSolicitado > 0): ?>
                <a class="btn-filter-clear report-project-back" href="<?= htmlspecialchars($rutaHistorial, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Todos los proyectos
                </a>
            <?php endif; ?>
            <!-- Filtros -->
            <div class="filter-container">
                <form method="GET" class="filter-form">
                    <input type="hidden" name="uri" value="<?= htmlspecialchars($uriHistorial) ?>">
                    <?php if ($modoProyecto): ?>
                        <input type="hidden" name="modo" value="proyecto">
                    <?php endif; ?>

                    <div class="filter-group">
                        <label for="buscar-colaborador">Colaborador (Nombre o DNI)</label>
                        <input id="buscar-colaborador" type="text" name="search" value="<?= htmlspecialchars($filtros['search'] ?? '') ?>"
                            placeholder="DNI o Nombre...">
                    </div>

                    <?php if ($modoProyecto): ?>
                        <input type="hidden" name="tipo" value="Semanal">
                    <?php else: ?>
                    <div class="filter-group">
                        <label for="filtro-tipo">Tipo</label>
                        <select id="filtro-tipo" name="tipo">
                            <option value="">Todos los tipos</option>
                            <option value="Diario" <?= $filtros['tipo_informe'] === 'Diario' ? 'selected' : '' ?>>Diario
                            </option>
                            <option value="Semanal" <?= $filtros['tipo_informe'] === 'Semanal' ? 'selected' : '' ?>>Semanal
                            </option>
                            <option value="Mensual" <?= $filtros['tipo_informe'] === 'Mensual' ? 'selected' : '' ?>>Mensual
                            </option>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="filter-group">
                        <label for="filtro-proyecto">Proyecto</label>
                        <select id="filtro-proyecto" name="proyecto"
                            onchange="this.form.elements.usuario.value=''; this.form.submit()">
                            <option value="">
                                <?= $modoProyecto ? 'Seleccione un proyecto' : 'Todos los proyectos' ?>
                            </option>
                            <?php foreach ($proyectosFiltro as $proyecto): ?>
                                <option value="<?= (int) $proyecto['id_proyecto'] ?>"
                                    <?= $proyectoSolicitado === (int) $proyecto['id_proyecto'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $proyecto['nombre_proyecto']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="filtro-usuario">Usuario del proyecto</label>
                        <select id="filtro-usuario" name="usuario"
                            <?= $proyectoSolicitado <= 0 || $proyectoNoPermitido ? 'disabled' : '' ?>>
                            <option value=""><?= $proyectoSolicitado > 0 ? 'Todos los usuarios' : 'Seleccione un proyecto primero' ?></option>
                            <?php foreach ($usuariosFiltro as $usuarioFiltro): ?>
                                <?php $idUsuarioFiltro = (int) $usuarioFiltro['id_usuario']; ?>
                                <option value="<?= $idUsuarioFiltro ?>"
                                    <?= $usuarioSolicitado === $idUsuarioFiltro ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(trim($usuarioFiltro['nombres'] . ' ' . $usuarioFiltro['apellidos'])) ?>
                                    · DNI <?= htmlspecialchars((string) $usuarioFiltro['dni']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Los usuarios disponibles pertenecen al proyecto seleccionado.</small>
                    </div>

                    <div class="filter-group">
                        <label for="filtro-origen">Origen</label>
                        <select id="filtro-origen" name="origen">
                            <option value="">Todos los orígenes</option>
                            <option value="Normal" <?= $filtros['origen'] === 'Normal' ? 'selected' : '' ?>>Normal</option>
                            <option value="Retroactivo" <?= $filtros['origen'] === 'Retroactivo' ? 'selected' : '' ?>>
                                Retroactivo</option>
                            <option value="Sin Asistencia" <?= $filtros['origen'] === 'Sin Asistencia' ? 'selected' : '' ?>>
                                Sin asistencia</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="filtro-desde">Desde</label>
                        <input id="filtro-desde" type="date" name="desde" value="<?= htmlspecialchars($filtros['fecha_desde'] ?? '') ?>">
                    </div>

                    <div class="filter-group">
                        <label for="filtro-hasta">Hasta</label>
                        <input id="filtro-hasta" type="date" name="hasta" value="<?= htmlspecialchars($filtros['fecha_hasta'] ?? '') ?>">
                    </div>

                    <button type="submit" class="btn-search">Filtrar resultados</button>
                    <a href="<?= htmlspecialchars($rutaHistorial) ?>"
                        style="text-align: center; color: #e53e3e; text-decoration: none; font-size: 12px; font-weight: 600;">Limpiar
                        Filtros</a>
                </form>
            </div>

            <div class="list-container">
                <?php if (empty($informes)): ?>
                    <div class="report-empty-state">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <?php if ($proyectoNoPermitido): ?>
                            <p>El proyecto solicitado no está disponible para su usuario.</p>
                        <?php elseif ($usuarioNoPermitido): ?>
                            <p>El usuario seleccionado no pertenece al proyecto o no se eligió un proyecto.</p>
                        <?php elseif ($modoProyecto && $rolActual === 'jefe_proyectos' && empty($proyectosFiltro)): ?>
                            <p>No tiene proyectos asignados para consultar.</p>
                        <?php elseif ($proyectoNoSeleccionado): ?>
                            <p>Seleccione un proyecto para consultar su trazabilidad completa.</p>
                        <?php else: ?>
                            <p>No se encontraron resultados para los criterios seleccionados.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="tabla-responsive tabla-responsive--wide">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Colaborador</th>
                                <th>Reporte</th>
                                <th>Título / Proyecto</th>
                                <th>Estado</th>
                                <th>Origen</th>
                                <?php if ($modoProyecto): ?>
                                    <th>Versión</th>
                                <?php endif; ?>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($informes as $inf): ?>
                                <tr>
                                    <td style="font-weight: 500;"><?= htmlspecialchars(FechaHelper::formatoCortoConDia($inf['fecha_informe'])) ?></td>
                                    <td>
                                        <div style="font-weight: 700; color: #2d3748;">
                                            <?= htmlspecialchars($inf['nombres'] . ' ' . $inf['apellidos']) ?>
                                        </div>
                                        <div style="font-size: 11px; color: #718096;">DNI: <?= htmlspecialchars($inf['dni']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="tipo-badge badge-<?= strtolower($inf['tipo_informe']) ?>">
                                            <?= $inf['tipo_informe'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-size: 13px; font-weight: 600; color: #4a5568;">
                                            <?= htmlspecialchars($inf['titulo_informe'] ?? 'Sin título') ?>
                                        </div>
                                        <div style="font-size: 11px; color: #a0aec0;">
                                            <?= htmlspecialchars($inf['nombre_proyecto'] ?? 'General') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span
                                            style="font-size: 12px; font-weight: 700; color: <?= $inf['estado_informe'] === 'Aprobado' ? '#059669' : ($inf['estado_informe'] === 'En Correccion' ? '#dc2626' : '#4b5563') ?>;">
                                            <?= htmlspecialchars($inf['estado_informe']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php $origen = $inf['origen_informe'] ?? 'Normal'; ?>
                                        <?php if ($origen === 'Sin Asistencia'): ?>
                                            <span
                                                style="display:inline-block; padding:3px 8px; border-radius:999px; background:#fef3c7; color:#92400e; font-size:11px; font-weight:700;">
                                                Sin asistencia
                                            </span>
                                            <?php if (!empty($inf['generador'])): ?>
                                                <div style="font-size:11px; color:#a0aec0; margin-top:3px;">
                                                    Generó: <?= htmlspecialchars((string) $inf['generador']) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="font-size:12px; color:#4b5563;"><?= htmlspecialchars($origen) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($modoProyecto): ?>
                                        <td>v<?= max(0, (int) ($inf['version_actual'] ?? 0)) ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <?php
                                        $parametrosDetalle = [
                                            'uri' => 'informes/validarInforme',
                                            'id' => (int) $inf['id_informe'],
                                            'return_to' => $uriHistorial,
                                            'page' => $page,
                                        ];
                                        foreach (['modo', 'search', 'tipo', 'proyecto', 'usuario', 'origen', 'desde', 'hasta'] as $parametroDetalle) {
                                            if (isset($_GET[$parametroDetalle]) && is_scalar($_GET[$parametroDetalle])) {
                                                $parametrosDetalle[$parametroDetalle] = (string) $_GET[$parametroDetalle];
                                            }
                                        }
                                        $urlDetalle = BASE_PATH . 'index.php?' . http_build_query($parametrosDetalle);
                                        ?>
                                        <?php if ($modoProyecto): ?>
                                            <a href="<?= htmlspecialchars($urlDetalle, ENT_QUOTES, 'UTF-8') ?>"
                                                class="btn-view">
                                                <i class="bi bi-arrow-up-right" aria-hidden="true"></i> Trazabilidad
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= htmlspecialchars($urlDetalle, ENT_QUOTES, 'UTF-8') ?>"
                                                class="btn-view">
                                                <i class="bi bi-eye" aria-hidden="true"></i> Ver trazabilidad
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php
                            $params = $_GET;
                            unset($params['page']);
                            $q = http_build_query($params);

                            if ($page > 1): ?>
                                <a href="?<?= $q ?>&page=<?= $page - 1 ?>">Anterior</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?<?= $q ?>&page=<?= $i ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="?<?= $q ?>&page=<?= $page + 1 ?>">Siguiente</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <p class="total-registros">
                        Mostrando <?= $desdeRegistro ?>–<?= $hastaRegistro ?> de <?= $total_records ?> informes<?= $modoProyecto ? '' : ' (límite visual 200)' ?>
                    </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
