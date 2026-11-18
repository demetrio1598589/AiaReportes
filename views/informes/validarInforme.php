<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Models\InformeModel;
use App\Models\InformeVersionModel;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Administrador_Oficina']);

$controller = new InformeController();
$id_viendo = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$informe = null;
$detalles = [];
$actividadesSemana = [];
$textosSemanal = null;
$versiones = [];
$datosRevision = $controller->obtenerDatosRevision(null);
$obsResumen = $datosRevision['resumen'];
$historialEstados = [];
$idUsuarioActual = (int) ($_SESSION['user']['id_usuario'] ?? 0);

$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
$esResidenteObra = $rolActual === 'residente_obra';
$proyectoResidente = $esResidenteObra ? (int) ($controller->proyectoActualDelUsuario($idUsuarioActual) ?? 0) : 0;
$errorPermiso = '';

if ($id_viendo > 0) {
    $db = (new \Config\Database())->getConnection();
    $sql = "SELECT i.*, u.nombres, u.apellidos, u.dni, p.nombre_proyecto
            FROM informes i
            JOIN usuarios u ON i.id_usuario = u.id_usuario
            LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
            WHERE i.id_informe = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id_viendo]);
    $informe = $stmt->fetch(\PDO::FETCH_ASSOC);

    // El residente de obra solo puede revisar informes de su proyecto asignado.
    if ($informe && $esResidenteObra) {
        if ($proyectoResidente <= 0 || (int) $informe['id_proyecto'] !== $proyectoResidente) {
            $errorPermiso = 'No tiene permisos para revisar informes de otro proyecto.';
            $informe = null;
        }
    }

    if ($informe) {
        $model = new InformeModel($db);

        $sqlD = "SELECT * FROM informe_detalles WHERE id_informe = ? ORDER BY orden ASC, id_detalle ASC";
        $stmtD = $db->prepare($sqlD);
        $stmtD->execute([$id_viendo]);
        foreach ($stmtD->fetchAll(\PDO::FETCH_ASSOC) as $d) {
            $d['fotos'] = $model->obtenerFotosPorDetalle($d['id_detalle']);
            $detalles[] = $d;
        }

        if (($informe['tipo_informe'] ?? '') === 'Semanal') {
            $lunes = date('Y-m-d', strtotime('monday this week', strtotime((string) $informe['fecha_informe'])));
            $actividadesSemana = $model->obtenerActividadesSemanales(
                (int) $informe['id_usuario'],
                $lunes,
                (string) $informe['fecha_informe']
            );

            $stmtT = $db->prepare("SELECT * FROM informe_textos WHERE id_informe = ? LIMIT 1");
            $stmtT->execute([$id_viendo]);
            $textosSemanal = $stmtT->fetch(\PDO::FETCH_ASSOC) ?: null;
        }

        $versionModel = new InformeVersionModel($db);
        $versiones = $versionModel->listarVersiones($id_viendo, 50);

        $datosRevision = $controller->obtenerDatosRevision($id_viendo);
        $obsResumen = $datosRevision['resumen'];
        $historialEstados = $datosRevision['historial_estados'];
    }
} else {
    $search = $_GET['search'] ?? null;
    // Por defecto el listado abre filtrado por semanales. "Todos" y "Diario"
    // se seleccionan de forma explícita.
    $tipoParam = (string) ($_GET['tipo'] ?? 'Semanal');
    if ($tipoParam === 'Todos') {
        $tipoFiltro = null;
    } elseif (in_array($tipoParam, ['Diario', 'Semanal'], true)) {
        $tipoFiltro = $tipoParam;
    } else {
        $tipoFiltro = 'Semanal';
    }
    $tipoEfectivo = $tipoFiltro ?? 'Todos';
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    if ($page < 1)
        $page = 1;

    $res = $controller->obtenerValidaciones($_SESSION['user_role'] ?? '', $search, $page, $tipoFiltro);
    $informes = $res['data'];
    $total_records = $res['total'];
    $limit = $res['limit'];
    $total_pages = (int) ceil($total_records / $limit);
    $sinProyectoResidente = !empty($res['sin_proyecto']);
}

$estadoInforme = (string) ($informe['estado_informe'] ?? '');
$puedeRevisar = in_array($estadoInforme, ['Enviado', 'En Revision', 'Observado', 'En Correccion'], true);
$obsAbiertas = (int) ($obsResumen['abiertas'] ?? 0);

// El semanal es el hito primordial: al aprobarse cierra sus observaciones y
// aprueba sus diarios, por eso no se bloquea por esos contadores. Un diario sí
// exige tener las observaciones cerradas antes de aprobarse.
$esInformeSemanal = (bool) ($informe && (string) ($informe['tipo_informe'] ?? '') === 'Semanal');
$diariosPendientesSemanal = 0;
if ($esInformeSemanal) {
    $revisionModelDetalle = new \App\Models\InformeRevisionModel((new \Config\Database())->getConnection());
    $diariosPendientesSemanal = $revisionModelDetalle->diariosPendientesDeSemanal((int) $informe['id_informe']);
}

$puedeAprobar = $esInformeSemanal ? $puedeRevisar : ($puedeRevisar && $obsAbiertas === 0);

$seccionesObservacion = \App\Models\InformeRevisionModel::secciones();
$prioridadesObservacion = \App\Models\InformeRevisionModel::prioridades();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Validar Informes</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261116c">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .list-container {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .btn-view {
            padding: 6px 12px;
            background: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }

        .btn-view:hover {
            background: #0056b3;
        }

        .report-view {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .report-header {
            border-bottom: 2px solid #0056b3;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .report-header h2 {
            margin: 0 0 10px 0;
            color: #333;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
        }

        .actividad-bloque {
            border: 1px solid #e0e0e0;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #10b981;
        }

        .fotos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .fotos-grid img {
            width: 100%;
            aspect-ratio: 4/3;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #ccc;
            cursor: pointer;
        }

        .validation-actions {
            margin-top: 24px;
            padding: 18px 20px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .validation-actions h3 {
            width: 100%;
            margin: 0 0 4px;
            font-size: 1.05rem;
            color: #1e3a8a;
        }

        .btn-aprobar {
            background: #10b981;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }

        .btn-aprobar:hover {
            background: #059669;
        }

        .btn-aprobar:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .btn-rechazar {
            background: #ef4444;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }

        .btn-rechazar:hover {
            background: #dc2626;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 15px;
            color: #555;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .pagination {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #007bff;
            border-radius: 4px;
            font-size: 14px;
        }

        .pagination a:hover {
            background: #f8f9fa;
        }

        .pagination .active {
            background: #007bff;
            color: #fff;
            border-color: #007bff;
        }

        .search-container {
            display: flex;
            gap: 10px;
            margin-bottom: 12px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .filter-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }

        .filter-tab {
            padding: 7px 16px;
            border-radius: 999px;
            border: 1px solid #d1d5db;
            background: #fff;
            color: #374151;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            transition: background 0.15s, color 0.15s, border-color 0.15s;
        }

        .filter-tab:hover {
            background: #f3f4f6;
        }

        .filter-tab.activo {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #fff;
        }

        .filter-tab .filter-count {
            opacity: 0.8;
            font-weight: 700;
        }

        .search-container input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 15px;
        }

        .btn-search {
            padding: 10px 20px;
            background: #4b5563;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-search:hover {
            background: #374151;
        }

        .obs-contador {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            background: #e0f2fe;
            color: #0369a1;
        }

        .obs-contador.abiertas {
            background: #fef3c7;
            color: #92400e;
        }

        .obs-nueva-caja {
            border: 1px solid #dbeafe;
            background: #f8fbff;
            border-radius: 10px;
            padding: 20px;
            margin-top: 24px;
        }

        .obs-nueva-caja h3 {
            margin-top: 0;
            color: #1e3a8a;
        }

        .obs-fila {
            display: grid;
            grid-template-columns: 180px 130px 1fr auto;
            gap: 10px;
            align-items: start;
            padding: 12px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #fff;
            margin-bottom: 10px;
        }

        .obs-fila select,
        .obs-fila textarea,
        .obs-fila input {
            width: 100%;
            box-sizing: border-box;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.92rem;
        }

        .obs-fila textarea {
            min-height: 60px;
            resize: vertical;
        }

        .obs-fila .obs-quitar {
            background: #fee2e2;
            color: #991b1b;
            border: none;
            border-radius: 6px;
            padding: 8px 10px;
            cursor: pointer;
            font-weight: 700;
        }

        .obs-form-acciones {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 12px;
        }

        .btn-obs-add {
            background: #e0f2fe;
            color: #075985;
            border: 1px solid #bae6fd;
            border-radius: 6px;
            padding: 9px 14px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-obs-save {
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 11px 20px;
            cursor: pointer;
            font-weight: 700;
        }

        .btn-obs-save:hover {
            background: #1d4ed8;
        }

        .historial-lista {
            list-style: none;
            margin: 0;
            padding: 0;
            border-left: 3px solid #dbeafe;
        }

        .historial-lista li {
            position: relative;
            padding: 8px 0 14px 20px;
        }

        .historial-lista li::before {
            content: "";
            position: absolute;
            left: -7px;
            top: 12px;
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background: #2563eb;
            border: 2px solid #fff;
        }

        .historial-fecha {
            display: block;
            color: #6b7280;
            font-size: 0.82rem;
        }

        /* Revisión: contenido a la izquierda, tarjeta de revisión a la derecha */
        .revision-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 390px;
            gap: 20px;
            align-items: start;
        }

        .revision-main {
            min-width: 0;
        }

        .revision-side {
            display: flex;
            flex-direction: column;
            gap: 16px;
            min-width: 0;
        }

        .revision-side .observaciones-panel,
        .revision-side .obs-nueva-caja,
        .revision-side .validation-actions {
            margin-top: 0;
            flex-shrink: 0;
        }

        .revision-side .obs-fila {
            grid-template-columns: 1fr;
        }

        .revision-side .validation-actions {
            padding-top: 16px;
        }

        /* Textarea de aprobación: mismo tratamiento que el comentario general. */
        .validation-actions label {
            display: block;
            margin-bottom: 6px;
            color: #334155;
        }

        .validation-actions textarea {
            display: block;
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            resize: vertical;
            font: inherit;
        }

        /* Check que despliega las filas de observaciones específicas. */
        .obs-desplegar {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 10px 0;
            font-weight: 600;
            color: #1e3a8a;
            cursor: pointer;
        }

        @media (max-width: 1100px) {
            .revision-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .obs-fila {
                grid-template-columns: 1fr;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <?php if (!$id_viendo): ?>
                <h2>Validación de Informes
                    <a class="help-context-link"
                        href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=revision"
                        title="Ver la guía de revisión de informes">? Ayuda</a>
                </h2>

                <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/alertas-autocierre.js"
                    onload="aiaAutoCerrarAlertas()"></script>

                <?php if (isset($_GET['revision_ok'])): ?>
                    <div class="aia-alert aia-alert-success"><?= htmlspecialchars((string) $_GET['revision_ok']) ?></div>
                <?php elseif (isset($_GET['revision_error'])): ?>
                    <div class="aia-alert aia-alert-danger"><?= htmlspecialchars((string) $_GET['revision_error']) ?></div>
                <?php endif; ?>

                <?php if ($esResidenteObra): ?>
                    <?php if (!empty($sinProyectoResidente)): ?>
                        <div class="aia-alert aia-alert-danger">
                            No tiene un proyecto asignado. Solicite su asignación para poder validar informes.
                        </div>
                    <?php else: ?>
                        <div class="aia-alert aia-alert-info">
                            Como residente de obra solo verá los informes de su proyecto asignado.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php
                $filtroBase = BASE_PATH . 'index.php?uri=informes/validarInforme';
                $sufijoBusqueda = $search ? '&search=' . urlencode($search) : '';
                ?>
                <div class="filter-tabs" role="tablist" aria-label="Filtrar informes por tipo">
                    <a class="filter-tab <?= $tipoFiltro === null ? 'activo' : '' ?>"
                        href="<?= $filtroBase . '&tipo=Todos' . $sufijoBusqueda ?>" role="tab"
                        aria-selected="<?= $tipoFiltro === null ? 'true' : 'false' ?>">Todos</a>
                    <a class="filter-tab <?= $tipoFiltro === 'Diario' ? 'activo' : '' ?>"
                        href="<?= $filtroBase . '&tipo=Diario' . $sufijoBusqueda ?>" role="tab"
                        aria-selected="<?= $tipoFiltro === 'Diario' ? 'true' : 'false' ?>">Diarios</a>
                    <a class="filter-tab <?= $tipoFiltro === 'Semanal' ? 'activo' : '' ?>"
                        href="<?= $filtroBase . '&tipo=Semanal' . $sufijoBusqueda ?>" role="tab"
                        aria-selected="<?= $tipoFiltro === 'Semanal' ? 'true' : 'false' ?>">Semanales</a>
                </div>

                <form method="GET" class="search-container">
                    <input type="hidden" name="uri" value="informes/validarInforme">
                    <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipoEfectivo) ?>">
                    <input type="text" name="search" placeholder="Buscar por nombre, apellidos o DNI..."
                        value="<?= htmlspecialchars($search ?? '') ?>">
                    <button type="submit" class="btn-search">🔍 Buscar</button>
                    <?php if ($search): ?>
                        <a href="<?= $filtroBase . ($tipoFiltro ? '&tipo=' . urlencode($tipoFiltro) : '') ?>"
                            style="padding: 10px; text-decoration:none; color:#ef4444;">✖
                            Limpiar</a>
                    <?php endif; ?>
                </form>

                <div class="list-container">
                    <?php if (empty($informes)): ?>
                        <p>No se encontraron informes pendientes de validación.</p>
                    <?php else: ?>
                        <div class="tabla-responsive tabla-responsive--wide">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Tipo</th>
                                    <th>Título</th>
                                    <th>Estado</th>
                                    <th>Observaciones</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($informes as $inf): ?>
                                    <?php $resumenFila = $inf['obs_resumen'] ?? ['abiertas' => 0, 'total' => 0]; ?>
                                    <tr>
                                        <td><?= htmlspecialchars(FechaHelper::formatoCortoConDia($inf['fecha_informe'])) ?></td>
                                        <td><?= htmlspecialchars($inf['nombres'] . ' ' . $inf['apellidos']) ?> (DNI:
                                            <?= htmlspecialchars($inf['dni']) ?>)
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($inf['tipo_informe']) ?>
                                            <?php if (($inf['origen_informe'] ?? 'Normal') === 'Sin Asistencia'): ?>
                                                <div
                                                    style="margin-top:4px; display:inline-block; padding:2px 8px; border-radius:999px; background:#fef3c7; color:#92400e; font-size:10px; font-weight:700;">
                                                    Sin asistencia
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($inf['titulo_informe']) ?></td>
                                        <td><strong><?= htmlspecialchars($inf['estado_informe']) ?></strong></td>
                                        <td>
                                            <?php if ((int) ($resumenFila['total'] ?? 0) > 0): ?>
                                                <span class="obs-contador <?= (int) $resumenFila['abiertas'] > 0 ? 'abiertas' : '' ?>">
                                                    <?= (int) $resumenFila['abiertas'] ?> abiertas /
                                                    <?= (int) $resumenFila['total'] ?> total
                                                </span>
                                            <?php else: ?>
                                                <span style="color:#9ca3af;">Sin observaciones</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="?uri=informes/validarInforme&id=<?= $inf['id_informe'] ?>"
                                                class="btn-view">Revisar</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>

                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php
                                $query_search = $search ? "&search=" . urlencode($search) : "";
                                // Se conserva siempre el filtro activo (incluido "Todos"),
                                // si no la paginación volvería al valor por defecto.
                                $query_search .= "&tipo=" . urlencode($tipoEfectivo);

                                if ($page > 1): ?>
                                    <a href="?uri=informes/validarInforme&page=<?= $page - 1 ?><?= $query_search ?>">« Anterior</a>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="active"><?= $i ?></span>
                                    <?php else: ?>
                                        <a href="?uri=informes/validarInforme&page=<?= $i ?><?= $query_search ?>"><?= $i ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <a href="?uri=informes/validarInforme&page=<?= $page + 1 ?><?= $query_search ?>">Siguiente »</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <a href="?uri=informes/validarInforme" class="back-link">← Volver a la lista</a>

                <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/alertas-autocierre.js"
                    onload="aiaAutoCerrarAlertas()"></script>

                <?php if (isset($_GET['revision_ok'])): ?>
                    <div class="aia-alert aia-alert-success"><?= htmlspecialchars((string) $_GET['revision_ok']) ?></div>
                <?php elseif (isset($_GET['revision_error'])): ?>
                    <div class="aia-alert aia-alert-danger"><?= htmlspecialchars((string) $_GET['revision_error']) ?></div>
                <?php endif; ?>

                <?php if (!$informe): ?>
                    <p><?= $errorPermiso !== '' ? htmlspecialchars($errorPermiso) : 'Informe no encontrado.' ?></p>
                <?php else: ?>
                    <div class="revision-layout">
                    <div class="report-view revision-main">
                        <div class="report-header">
                            <h2>Visor de Informe <?= htmlspecialchars($informe['tipo_informe']) ?>
                                <a class="help-context-link"
                                    href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=revision"
                                    title="Ver la guía de revisión de informes">? Ayuda</a>
                            </h2>
                            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                <span
                                    style="display:inline-block; padding:4px 8px; background:#e0f2fe; color:#0369a1; border-radius:4px; font-weight:bold;">
                                    Estado: <?= htmlspecialchars($estadoInforme) ?>
                                </span>
                                <span class="version-badge">Versión actual: v<?= max(1, (int) ($informe['version_actual'] ?? 1)) ?></span>
                                <?php if ($obsAbiertas > 0): ?>
                                    <span class="obs-contador abiertas"><?= $obsAbiertas ?> observación(es) abierta(s)</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="info-grid">
                            <div><strong>Usuario:</strong>
                                <?= htmlspecialchars($informe['nombres'] . ' ' . $informe['apellidos']) ?> (DNI:
                                <?= htmlspecialchars($informe['dni']) ?>)
                            </div>
                            <div><strong>Fecha de Informe:</strong>
                                <?= htmlspecialchars(FechaHelper::conDiaSemana($informe['fecha_informe'])) ?>
                            </div>
                            <div><strong>Título:</strong> <?= htmlspecialchars((string) $informe['titulo_informe']) ?></div>
                            <div><strong>Proyecto:</strong>
                                <?= htmlspecialchars((string) ($informe['nombre_proyecto'] ?? '—')) ?>
                            </div>
                        </div>

                        <h3>Contenido del informe</h3>
                        <?php if (!empty($informe['contenido_html'])): ?>
                            <div class="informe-html"><?= $informe['contenido_html'] ?></div>
                        <?php elseif ($textosSemanal): ?>
                            <?php
                            $seccionesTexto = [
                                'introduccion' => 'Introducción',
                                'objetivos_generales' => 'Objetivos generales',
                                'objetivos_especificos' => 'Objetivos específicos',
                                'conclusiones' => 'Conclusiones',
                                'recomendaciones' => 'Recomendaciones',
                                'lecciones_aprendidas' => 'Lecciones aprendidas',
                            ];
                            ?>
                            <?php foreach ($seccionesTexto as $clave => $etiqueta): ?>
                                <?php if (!empty($textosSemanal[$clave])): ?>
                                    <h4><?= htmlspecialchars($etiqueta) ?></h4>
                                    <div class="informe-html"><?= $textosSemanal[$clave] ?></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (empty($informe['contenido_html']) && !empty($detalles)): ?>
                            <h3>Actividades del informe</h3>
                            <?php foreach ($detalles as $idx => $d): ?>
                                <div class="actividad-bloque">
                                    <h4 style="margin-top:0; color:#374151;">
                                        <?= ($idx + 1) . ". " . htmlspecialchars((string) $d['titulo_actividad']) ?>
                                    </h4>
                                    <?php if (!empty($d['descripcion_es_html'])): ?>
                                        <div class="informe-html"><?= $d['descripcion_actividad'] ?></div>
                                    <?php else: ?>
                                        <p style="white-space: pre-wrap; color:#555;"><?= htmlspecialchars((string) $d['descripcion_actividad']) ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($d['fotos'])): ?>
                                        <div class="fotos-grid">
                                            <?php foreach ($d['fotos'] as $f):
                                                $ruta = (defined('BASE_PATH') ? BASE_PATH : '') . 'public/Uploads/informes/' . $f['ruta_archivo'];
                                                ?>
                                                <img src="<?= $ruta ?>" loading="lazy" onclick="window.open(this.src)">
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($actividadesSemana)): ?>
                            <h3>Actividades de los informes diarios de la semana</h3>
                            <?php
                            $agrupadas = [];
                            foreach ($actividadesSemana as $actividad) {
                                $agrupadas[$actividad['fecha_informe']][] = $actividad;
                            }
                            ?>
                            <?php foreach ($agrupadas as $fecha => $items): ?>
                                <h4><?= htmlspecialchars(FechaHelper::conDiaSemana($fecha)) ?></h4>
                                <?php foreach ($items as $indice => $item): ?>
                                    <div class="actividad-bloque">
                                        <strong><?= ($indice + 1) ?>. <?= htmlspecialchars((string) $item['titulo_actividad']) ?></strong>
                                        <?php if (!empty($item['descripcion_es_html'])): ?>
                                            <div class="informe-html"><?= $item['descripcion_actividad'] ?></div>
                                        <?php else: ?>
                                            <p style="white-space: pre-wrap;"><?= htmlspecialchars((string) $item['descripcion_actividad']) ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($item['fotos'])): ?>
                                            <div class="fotos-grid">
                                                <?php foreach (explode(',', (string) $item['fotos']) as $foto):
                                                    $foto = trim($foto);
                                                    if ($foto === '') continue;
                                                    $ruta = (defined('BASE_PATH') ? BASE_PATH : '') . 'public/Uploads/informes/' . $foto;
                                                    ?>
                                                    <img src="<?= $ruta ?>" loading="lazy" onclick="window.open(this.src)">
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (empty($informe['contenido_html']) && empty($detalles) && empty($actividadesSemana)): ?>
                            <p>No hay contenido registrado en este informe.</p>
                        <?php endif; ?>
                    </div> <!-- .revision-main -->

                    <aside class="revision-side">

                        <?php
                        $observaciones = $datosRevision['observaciones'];
                        $modoPanel = 'revisor';
                        $idInforme = (int) $informe['id_informe'];
                        $puedeSubsanar = false;
                        $puedeGestionar = true;
                        $destino = 'revisor';
                        $fechaDestino = '';
                        require __DIR__ . '/_observacionesInforme.php';
                        ?>

                        <?php if ($puedeRevisar): ?>
                            <div class="obs-nueva-caja">
                                <h3>Nueva revisión</h3>
                                <p class="observaciones-help">Registre una o varias observaciones por sección. Al guardar se
                                    crea una versión oficial <strong>Revision</strong> y el informe pasa a
                                    <strong>Observado</strong>.</p>

                                <form method="POST"
                                    action="<?= BASE_PATH ?>index.php?uri=informes/procesarRevision"
                                    id="form-revision">
                                    <input type="hidden" name="id_informe" value="<?= $idInforme ?>">

                                    <div class="obs-fila" style="grid-template-columns: 1fr;">
                                        <div>
                                            <label for="comentario_revision"><strong>Comentario general</strong></label>
                                            <textarea id="comentario_revision" name="comentario_revision" rows="3"
                                                placeholder="Resumen de la revisión (opcional). Se registrará como observación General."></textarea>
                                        </div>
                                    </div>

                                    <label class="obs-desplegar">
                                        <input type="checkbox" id="chk-especificar" onchange="desplegarEspecificar(this)">
                                        Especificar por sección y prioridad
                                    </label>

                                    <div id="obs-filas" hidden>
                                        <div class="obs-fila">
                                            <select name="observaciones[0][seccion]">
                                                <?php foreach ($seccionesObservacion as $valor => $etiqueta): ?>
                                                    <option value="<?= htmlspecialchars($valor) ?>"><?= htmlspecialchars($etiqueta) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select name="observaciones[0][prioridad]">
                                                <?php foreach ($prioridadesObservacion as $prioridad): ?>
                                                    <option value="<?= $prioridad ?>" <?= $prioridad === 'Media' ? 'selected' : '' ?>>
                                                        <?= $prioridad ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <textarea name="observaciones[0][observacion]"
                                                placeholder="Describa la observación con precisión..."></textarea>
                                            <button type="button" class="obs-quitar"
                                                onclick="quitarFilaObservacion(this)">✕</button>
                                        </div>
                                    </div>

                                    <div class="obs-form-acciones">
                                        <button type="button" class="btn-obs-add" onclick="agregarFilaObservacion()">
                                            + Añadir otra observación
                                        </button>
                                        <button type="submit" class="btn-obs-save"
                                            onclick="return confirm('¿Guardar la revisión y crear la versión oficial?')">
                                            Guardar revisión y crear versión
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>

                        <div class="validation-actions">
                            <h3>Aprobación del informe</h3>
                            <?php if ($puedeRevisar): ?>
                                <form method="POST" action="<?= BASE_PATH ?>index.php?uri=informes/aprobarInforme"
                                    style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; justify-content:center; width:100%;">
                                    <input type="hidden" name="id_informe" value="<?= $idInforme ?>">
                                    <div style="width:100%;">
                                        <label for="comentario_aprobacion"><strong>Comentario de aprobación</strong></label>
                                        <textarea id="comentario_aprobacion" name="comentario_aprobacion" rows="3"
                                            placeholder="Comentario de aprobación (opcional)"></textarea>
                                    </div>
                                    <button type="submit" class="btn-aprobar" <?= $puedeAprobar ? '' : 'disabled' ?>
                                        onclick="return confirm('<?= $esInformeSemanal
                                            ? '¿Aprobar el informe semanal? Se cerrarán sus observaciones y se aprobarán los diarios de la semana.'
                                            : '¿Aprobar el informe y registrar la versión final?' ?>')">
                                        Aprobar Informe
                                    </button>
                                    <?php if ($esInformeSemanal): ?>
                                        <small style="width:100%; text-align:center; color:#475569;">
                                            Al aprobar el semanal se cerrarán las observaciones abiertas<?= $obsAbiertas > 0 ? " ({$obsAbiertas})" : '' ?>
                                            y se aprobarán los informes diarios de la semana<?= $diariosPendientesSemanal > 0 ? " ({$diariosPendientesSemanal})" : '' ?>.
                                        </small>
                                    <?php elseif (!$puedeAprobar): ?>
                                        <small style="width:100%; text-align:center; color:#b45309; font-weight:600;">
                                            La aprobación está bloqueada: existen <?= $obsAbiertas ?> observación(es)
                                            Pendiente(s) o En Proceso.
                                        </small>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <div
                                    style="padding:15px; background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; border-radius:6px; text-align:center;">
                                    Este informe ya no requiere validación (Estado Actual: <?= htmlspecialchars($estadoInforme) ?>)
                                </div>
                            <?php endif; ?>
                        </div>
                    </aside>
                    </div> <!-- .revision-layout -->

                    <?php
                    $versionActual = (int) ($informe['version_actual'] ?? 1);
                    require __DIR__ . '/_versionesInforme.php';
                    ?>

                    <div class="versiones-panel" style="margin-top:24px;">
                        <div class="versiones-panel-header">
                            <h3>Historial de estados</h3>
                        </div>
                        <?php if (empty($historialEstados)): ?>
                            <p class="versiones-empty">Todavía no hay cambios de estado registrados.</p>
                        <?php else: ?>
                            <ul class="historial-lista">
                                <?php foreach ($historialEstados as $evento): ?>
                                    <li>
                                        <strong><?= htmlspecialchars((string) $evento['estado_nuevo']) ?></strong>
                                        <?php if (!empty($evento['estado_anterior'])): ?>
                                            <span style="color:#6b7280;">(antes:
                                                <?= htmlspecialchars((string) $evento['estado_anterior']) ?>)</span>
                                        <?php endif; ?>
                                        <span class="historial-fecha">
                                            <?= htmlspecialchars((string) $evento['fecha_cambio']) ?>
                                            · <?= htmlspecialchars((string) $evento['usuario']) ?>
                                        </span>
                                        <?php if (!empty($evento['motivo'])): ?>
                                            <div style="color:#4b5563; font-size:0.9rem;">
                                                <?= htmlspecialchars((string) $evento['motivo']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <script>
                        let contadorObservaciones = 1;

                        function desplegarEspecificar(checkbox) {
                            const filas = document.getElementById('obs-filas');
                            if (filas) filas.hidden = !checkbox.checked;
                        }

                        // Si el revisor ya agregó filas, se muestra el área desplegada.
                        (function () {
                            const filas = document.getElementById('obs-filas');
                            const chk = document.getElementById('chk-especificar');
                            if (filas && chk && filas.querySelectorAll('.obs-fila').length > 1) {
                                chk.checked = true;
                                filas.hidden = false;
                            }
                        })();

                        function agregarFilaObservacion() {
                            const contenedor = document.getElementById('obs-filas');
                            if (!contenedor) return;

                            const chk = document.getElementById('chk-especificar');
                            if (chk && !chk.checked) {
                                chk.checked = true;
                                contenedor.hidden = false;
                            }

                            const fila = document.createElement('div');
                            fila.className = 'obs-fila';
                            fila.innerHTML = `
                                <select name="observaciones[${contadorObservaciones}][seccion]">
                                    <?php foreach ($seccionesObservacion as $valor => $etiqueta): ?>
                                        <option value="<?= htmlspecialchars($valor, ENT_QUOTES) ?>"><?= htmlspecialchars($etiqueta, ENT_QUOTES) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="observaciones[${contadorObservaciones}][prioridad]">
                                    <?php foreach ($prioridadesObservacion as $prioridad): ?>
                                        <option value="<?= $prioridad ?>" ${<?= json_encode($prioridad === 'Media') ?> ? 'selected' : ''}> <?= $prioridad ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <textarea name="observaciones[${contadorObservaciones}][observacion]" placeholder="Describa la observación con precisión..."></textarea>
                                <button type="button" class="obs-quitar" onclick="quitarFilaObservacion(this)">✕</button>
                            `;
                            contenedor.appendChild(fila);
                            contadorObservaciones++;
                        }

                        function quitarFilaObservacion(boton) {
                            const filas = document.querySelectorAll('#obs-filas .obs-fila');
                            if (filas.length <= 1) {
                                return;
                            }
                            boton.closest('.obs-fila').remove();
                        }
                    </script>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
