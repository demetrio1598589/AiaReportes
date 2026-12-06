<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/helpers/navigation.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Models\InformeModel;
use App\Models\InformeVersionModel;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Administrador_Oficina']);

$controller = new InformeController();
$informeModel = new InformeModel();
$id_viendo = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$informe = null;
$detalles = [];
$informesDiariosSemana = [];
$textosSemanal = null;
$versiones = [];
$archivoInforme = null;
$datosRevision = $controller->obtenerDatosRevision(null);
$obsResumen = $datosRevision['resumen'];
$historialEstados = [];
$idUsuarioActual = (int) ($_SESSION['user']['id_usuario'] ?? 0);

$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
$alcanceGlobal = in_array($rolActual, ['admin', 'gerente_general'], true);
$proyectoSolicitado = max(0, (int) ($_GET['proyecto'] ?? 0));
$usuarioSolicitado = max(0, (int) ($_GET['usuario'] ?? 0));
$proyectosFiltro = $alcanceGlobal
    ? (new \App\Models\ProyectoModel())->getActivos()
    : (new \App\Models\ProyectoModel())->getByUsuario($idUsuarioActual);
$idsProyectosFiltro = array_map('intval', array_column($proyectosFiltro, 'id_proyecto'));
$proyectoSeleccionado = $proyectoSolicitado;
$proyectoNoPermitido = $proyectoSeleccionado > 0
    && !in_array($proyectoSeleccionado, $idsProyectosFiltro, true);
$sinProyectosAsignados = !$alcanceGlobal && empty($idsProyectosFiltro);
$usuariosFiltro = $proyectoSeleccionado > 0 && !$proyectoNoPermitido
    ? $informeModel->obtenerUsuariosPorProyecto($proyectoSeleccionado)
    : [];
$idsUsuariosFiltro = array_map('intval', array_column($usuariosFiltro, 'id_usuario'));
$usuarioNoPermitido = $usuarioSolicitado > 0
    && ($proyectoSeleccionado <= 0 || !in_array($usuarioSolicitado, $idsUsuariosFiltro, true));
$errorPermiso = '';
$mostrarTarjetasProyectos = false;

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

    if ($informe && !in_array((int) $informe['id_proyecto'], $idsProyectosFiltro, true)) {
        $errorPermiso = $alcanceGlobal
            ? 'Solo puede revisar informes de proyectos activos.'
            : 'Solo puede revisar informes de proyectos que tiene asignados.';
        $informe = null;
    }

    if ($informe) {
        $model = new InformeModel($db);
        $stmtArchivo = $db->prepare(
            'SELECT a.*, CONCAT_WS(" ", u.nombres, u.apellidos) AS revisor_archivo
             FROM informe_archivos a
             JOIN usuarios u ON u.id_usuario = a.id_usuario_archiva
             WHERE a.id_informe = ?
             LIMIT 1'
        );
        $stmtArchivo->execute([$id_viendo]);
        $archivoInforme = $stmtArchivo->fetch(\PDO::FETCH_ASSOC) ?: null;

        $sqlD = "SELECT * FROM informe_detalles WHERE id_informe = ? ORDER BY orden ASC, id_detalle ASC";
        $stmtD = $db->prepare($sqlD);
        $stmtD->execute([$id_viendo]);
        foreach ($stmtD->fetchAll(\PDO::FETCH_ASSOC) as $d) {
            $d['fotos'] = $model->obtenerFotosPorDetalle($d['id_detalle']);
            $detalles[] = $d;
        }

        if (($informe['tipo_informe'] ?? '') === 'Semanal') {
            $lunes = date('Y-m-d', strtotime('monday this week', strtotime((string) $informe['fecha_informe'])));
            $informesDiariosSemana = $model->obtenerInformesDiariosSemana(
                (int) $informe['id_usuario'],
                $lunes,
                (string) $informe['fecha_informe'],
                (int) $informe['id_proyecto']
            );
            foreach ($informesDiariosSemana as &$informeDiario) {
                $informeDiario['detalles'] = $model->obtenerDetalles((int) $informeDiario['id_informe']);
                foreach ($informeDiario['detalles'] as &$detalleDiario) {
                    $detalleDiario['fotos'] = $model->obtenerFotosPorDetalle((int) $detalleDiario['id_detalle']);
                }
                unset($detalleDiario);
            }
            unset($informeDiario);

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
    $tipoFiltro = 'Semanal';
    $tipoEfectivo = 'Semanal';
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    if ($page < 1)
        $page = 1;

    $mostrarTarjetasProyectos = $proyectoSolicitado <= 0;
    if ($mostrarTarjetasProyectos) {
        $res = [
            'data' => [],
            'total' => 0,
            'limit' => 20,
            'sin_proyecto' => $sinProyectosAsignados,
        ];
    } else {
        $res = $controller->obtenerValidaciones(
            $_SESSION['user_role'] ?? '',
            $search,
            $page,
            $tipoFiltro,
            $proyectoSolicitado,
            $usuarioSolicitado
        );
    }
    $informes = $res['data'];
    $total_records = $res['total'];
    $limit = $res['limit'];
    $total_pages = max(1, (int) ceil($total_records / $limit));
    $desdeRegistro = $total_records > 0 ? (($page - 1) * $limit + 1) : 0;
    $hastaRegistro = min($page * $limit, $total_records);
    $proyectoNoPermitido = !empty($res['proyecto_no_permitido']);
    $usuarioNoPermitido = !empty($res['usuario_no_permitido']);
    $usuarioRequiereProyecto = !empty($res['usuario_requiere_proyecto']);
}

$resumenesRevision = $mostrarTarjetasProyectos
    ? $informeModel->obtenerResumenSemanalesPorProyecto($idsProyectosFiltro)
    : [];
$tarjetasRevision = [];
foreach ($proyectosFiltro as $proyectoFiltro) {
    $idProyectoTarjeta = (int) $proyectoFiltro['id_proyecto'];
    $resumenTarjeta = $resumenesRevision[$idProyectoTarjeta] ?? [
        'total' => 0,
        'en_revision' => 0,
        'muy_urgentes' => 0,
        'urgencia_media' => 0,
        'normales' => 0,
        'fecha_pendiente_mas_antigua' => null,
    ];
    $tarjetasRevision[] = [
        'proyecto' => $proyectoFiltro,
        'resumen' => $resumenTarjeta,
    ];
}
usort($tarjetasRevision, static function (array $a, array $b): int {
    $resumenA = $a['resumen'];
    $resumenB = $b['resumen'];
    foreach (['muy_urgentes', 'urgencia_media', 'en_revision'] as $campo) {
        $comparacion = (int) $resumenB[$campo] <=> (int) $resumenA[$campo];
        if ($comparacion !== 0) {
            return $comparacion;
        }
    }

    $fechaA = (string) ($resumenA['fecha_pendiente_mas_antigua'] ?? '');
    $fechaB = (string) ($resumenB['fecha_pendiente_mas_antigua'] ?? '');
    if ($fechaA !== $fechaB) {
        if ($fechaA === '') {
            return 1;
        }
        if ($fechaB === '') {
            return -1;
        }
        return strcmp($fechaA, $fechaB);
    }

    return strcasecmp((string) $a['proyecto']['nombre_proyecto'], (string) $b['proyecto']['nombre_proyecto']);
});

$estadoInforme = (string) ($informe['estado_informe'] ?? '');
$puedeRevisar = in_array($estadoInforme, ['Enviado', 'En Revision', 'Observado', 'En Correccion'], true);
$obsTotal = (int) ($obsResumen['total'] ?? 0);
$obsAbiertas = (int) ($obsResumen['abiertas'] ?? 0);
$obsSubsanadas = (int) ($obsResumen['subsanadas'] ?? 0);
$obsCerradas = (int) ($obsResumen['cerradas'] ?? 0);
$puedeArchivar = $informe
    && in_array($rolActual, ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'administrador_oficina'], true)
    && !in_array($estadoInforme, ['Aprobado', 'Archivado'], true)
    && (string) $informe['fecha_informe'] < date('Y-m-d', strtotime('-' . InformeController::DIAS_GENERACION_SIN_ASISTENCIA . ' days'));
$accionRevisionInicial = $puedeArchivar
    ? 'archivar'
    : ($puedeRevisar ? 'aprobar' : '');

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
    <title>Revisar Informes</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261202a">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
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
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261202a">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <?php if (!$id_viendo): ?>
                <div class="title">
                <h2>Revisión de Informes
                    <a class="help-context-link"
                        href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=revision"
                        title="Ver la guía de revisión de informes">? Ayuda</a>
                </h2>
                <p>Revisa informes pendientes con el alcance definido para tu rol.</p>
                </div>

                <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/alertas-autocierre.js"
                    onload="aiaAutoCerrarAlertas()"></script>

                <?php if (isset($_GET['revision_ok'])): ?>
                    <div class="aia-alert aia-alert-success"><?= htmlspecialchars((string) $_GET['revision_ok']) ?></div>
                <?php elseif (isset($_GET['revision_error'])): ?>
                    <div class="aia-alert aia-alert-danger"><?= htmlspecialchars((string) $_GET['revision_error']) ?></div>
                <?php endif; ?>

                <?php if ($sinProyectosAsignados): ?>
                    <div class="aia-alert aia-alert-info">No tiene proyectos asignados para revisar informes.</div>
                <?php elseif (!$alcanceGlobal): ?>
                    <div class="aia-alert aia-alert-info">La revisión está limitada a sus proyectos asignados.</div>
                <?php endif; ?>
                <?php if ($proyectoNoPermitido): ?>
                    <div class="aia-alert aia-alert-danger">El proyecto solicitado no está disponible para su usuario.</div>
                <?php elseif ($usuarioNoPermitido): ?>
                    <div class="aia-alert aia-alert-danger">El usuario seleccionado no pertenece al proyecto indicado.</div>
                <?php elseif (!empty($usuarioRequiereProyecto)): ?>
                    <div class="aia-alert aia-alert-info">Seleccione un proyecto antes de filtrar por usuario.</div>
                <?php endif; ?>

                <?php if ($mostrarTarjetasProyectos): ?>
                    <?php if (empty($tarjetasRevision)): ?>
                        <div class="report-empty-state">
                            <i class="bi bi-folder2-open" aria-hidden="true"></i>
                            <p>No hay proyectos disponibles para revisar.</p>
                        </div>
                    <?php else: ?>
                        <div class="report-project-grid report-project-grid--review" aria-label="Proyectos ordenados por urgencia de revisión">
                            <?php foreach ($tarjetasRevision as $tarjeta): ?>
                                <?php
                                $proyectoTarjeta = $tarjeta['proyecto'];
                                $resumenTarjeta = $tarjeta['resumen'];
                                $idProyectoTarjeta = (int) $proyectoTarjeta['id_proyecto'];
                                $muyUrgentes = (int) $resumenTarjeta['muy_urgentes'];
                                $urgenciaMedia = (int) $resumenTarjeta['urgencia_media'];
                                $normales = (int) $resumenTarjeta['normales'];
                                $pendientes = (int) $resumenTarjeta['en_revision'];
                                $nivelTarjeta = $muyUrgentes > 0
                                    ? 'very'
                                    : ($urgenciaMedia > 0 ? 'medium' : 'normal');
                                $urlTarjeta = BASE_PATH . 'index.php?' . http_build_query([
                                    'uri' => 'informes/validarInforme',
                                    'proyecto' => $idProyectoTarjeta,
                                    'tipo' => 'Semanal',
                                ]);
                                ?>
                                <a class="report-project-card report-project-card--review urgency-<?= $nivelTarjeta ?>"
                                    href="<?= htmlspecialchars($urlTarjeta, ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="report-project-card-top">
                                        <span class="report-project-icon" aria-hidden="true"><i class="bi bi-clipboard2-check"></i></span>
                                        <span class="report-project-total">
                                            <strong><?= $pendientes ?></strong>
                                            <small>por revisar</small>
                                        </span>
                                    </span>
                                    <span class="report-project-name"><?= htmlspecialchars((string) $proyectoTarjeta['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="report-project-urgencies">
                                        <span class="urgency-count urgency-count--very"><strong><?= $muyUrgentes ?></strong> muy urgente</span>
                                        <span class="urgency-count urgency-count--medium"><strong><?= $urgenciaMedia ?></strong> medio</span>
                                        <span class="urgency-count urgency-count--normal"><strong><?= $normales ?></strong> normal</span>
                                    </span>
                                    <span class="report-project-link">Atender informes <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                <a class="btn-filter-clear report-project-back"
                    href="<?= BASE_PATH ?>index.php?uri=informes/validarInforme">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Todos los proyectos
                </a>
                <form method="GET" action="<?= BASE_PATH ?>index.php" class="report-filter-form">
                    <input type="hidden" name="uri" value="informes/validarInforme">
                    <input type="hidden" name="tipo" value="Semanal">
                    <div class="report-filter-field">
                        <label for="filtro-revision-proyecto">Proyecto</label>
                        <select id="filtro-revision-proyecto" name="proyecto"
                            onchange="this.form.elements.usuario.value=''; this.form.submit()">
                            <option value="0"><?= $alcanceGlobal ? 'Todos los proyectos' : 'Todos mis proyectos' ?></option>
                            <?php foreach ($proyectosFiltro as $proyectoFiltro): ?>
                                <?php $idProyectoFiltro = (int) $proyectoFiltro['id_proyecto']; ?>
                                <option value="<?= $idProyectoFiltro ?>"
                                    <?= $proyectoSolicitado === $idProyectoFiltro ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $proyectoFiltro['nombre_proyecto']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="report-filter-field">
                        <label for="filtro-revision-usuario">Usuario del proyecto</label>
                        <select id="filtro-revision-usuario" name="usuario"
                            <?= $proyectoSeleccionado <= 0 || $proyectoNoPermitido ? 'disabled' : '' ?>>
                            <option value=""><?= $proyectoSeleccionado > 0 ? 'Todos los usuarios' : 'Seleccione un proyecto primero' ?></option>
                            <?php foreach ($usuariosFiltro as $usuarioFiltro): ?>
                                <?php $idUsuarioFiltro = (int) $usuarioFiltro['id_usuario']; ?>
                                <option value="<?= $idUsuarioFiltro ?>"
                                    <?= $usuarioSolicitado === $idUsuarioFiltro ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(trim($usuarioFiltro['nombres'] . ' ' . $usuarioFiltro['apellidos'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="report-filter-field report-filter-field--search">
                        <label for="buscar-revision">Buscar colaborador</label>
                        <input id="buscar-revision" type="search" name="search"
                            placeholder="Nombre, apellidos o DNI" value="<?= htmlspecialchars($search ?? '') ?>">
                    </div>
                    <button type="submit" class="btn-search"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrar</button>
                    <a href="<?= BASE_PATH ?>index.php?uri=informes/validarInforme" class="btn-filter-clear">Limpiar</a>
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
                                    <th>Urgencia</th>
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
                                            <?php if (
                                                ($inf['tipo_informe'] ?? '') === 'Semanal'
                                                && in_array(($inf['estado_informe'] ?? ''), ['Enviado', 'En Revision'], true)
                                            ): ?>
                                                <?php
                                                $urgenciaInforme = \App\Utils\ReportReminderRules::urgenciaRevision(
                                                    (string) ($inf['fecha_envio_revision'] ?? $inf['fecha_informe']),
                                                    date('Y-m-d')
                                                );
                                                $etiquetasUrgencia = [
                                                    'normal' => 'Normal',
                                                    'medio' => 'Medio',
                                                    'muy_urgente' => 'Muy urgente',
                                                ];
                                                $claseUrgenciaInforme = [
                                                    'normal' => 'normal',
                                                    'medio' => 'medium',
                                                    'muy_urgente' => 'very',
                                                ][$urgenciaInforme];
                                                ?>
                                                <span class="urgency-count urgency-count--<?= $claseUrgenciaInforme ?>">
                                                    <?= htmlspecialchars($etiquetasUrgencia[$urgenciaInforme], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="urgency-none">—</span>
                                            <?php endif; ?>
                                        </td>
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
                                            <?php
                                            $parametrosDetalle = [
                                                'uri' => 'informes/validarInforme',
                                                'id' => (int) $inf['id_informe'],
                                                'return_to' => 'informes/validarInforme',
                                                'tipo' => $tipoEfectivo,
                                                'proyecto' => $proyectoSolicitado,
                                                'usuario' => $usuarioSolicitado,
                                                'page' => $page,
                                            ];
                                            if ($search) {
                                                $parametrosDetalle['search'] = $search;
                                            }
                                            ?>
                                            <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars(http_build_query($parametrosDetalle), ENT_QUOTES, 'UTF-8') ?>"
                                                class="btn-view">Revisar</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>

                        <p class="total-registros">
                            Mostrando <?= $desdeRegistro ?>–<?= $hastaRegistro ?> de <?= $total_records ?> informes pendientes
                        </p>
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php
                                $parametrosPagina = [
                                    'uri' => 'informes/validarInforme',
                                    'tipo' => $tipoEfectivo,
                                    'proyecto' => $proyectoSolicitado,
                                    'usuario' => $usuarioSolicitado,
                                ];
                                if ($search) {
                                    $parametrosPagina['search'] = $search;
                                }
                                $queryPagina = http_build_query($parametrosPagina);

                                if ($page > 1): ?>
                                    <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars($queryPagina, ENT_QUOTES, 'UTF-8') ?>&amp;page=<?= $page - 1 ?>">« Anterior</a>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="active"><?= $i ?></span>
                                    <?php else: ?>
                                        <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars($queryPagina, ENT_QUOTES, 'UTF-8') ?>&amp;page=<?= $i ?>"><?= $i ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars($queryPagina, ENT_QUOTES, 'UTF-8') ?>&amp;page=<?= $page + 1 ?>">Siguiente »</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <?php
                $rutaRetorno = app_navigation_return_route('informes', 'informes/validarInforme');
                $parametrosRetorno = ['uri' => $rutaRetorno];
                foreach (['modo', 'search', 'tipo', 'proyecto', 'usuario', 'origen', 'desde', 'hasta', 'fecha_desde', 'fecha_hasta', 'page'] as $parametroRetorno) {
                    if (isset($_GET[$parametroRetorno]) && is_scalar($_GET[$parametroRetorno])) {
                        $parametrosRetorno[$parametroRetorno] = (string) $_GET[$parametroRetorno];
                    }
                }
                $urlRetorno = BASE_PATH . 'index.php?' . http_build_query($parametrosRetorno);
                $parametrosContextoRetorno = [];
                foreach (['modo', 'search', 'tipo', 'proyecto', 'usuario', 'origen', 'desde', 'hasta', 'fecha_desde', 'fecha_hasta', 'page'] as $parametroContexto) {
                    if (isset($_GET[$parametroContexto]) && is_scalar($_GET[$parametroContexto])) {
                        $parametrosContextoRetorno[$parametroContexto] = (string) $_GET[$parametroContexto];
                    }
                }
                ?>
                <a href="<?= htmlspecialchars($urlRetorno, ENT_QUOTES, 'UTF-8') ?>" class="back-link">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a la lista
                </a>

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

                        <?php if ($archivoInforme): ?>
                            <div class="aia-alert aia-alert-info" style="margin:16px 0;">
                                Archivado el <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $archivoInforme['fecha_archivo']))) ?>
                                por <?= htmlspecialchars((string) $archivoInforme['revisor_archivo']) ?>.
                                Motivo: <strong><?= htmlspecialchars((string) $archivoInforme['motivo']) ?></strong>
                                (estado anterior: <?= htmlspecialchars((string) $archivoInforme['estado_anterior']) ?>).
                                <?php if (!empty($archivoInforme['comentario'])): ?>
                                    <br><?= nl2br(htmlspecialchars((string) $archivoInforme['comentario'])) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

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

                        <?php if (!empty($informesDiariosSemana)): ?>
                            <h3>Informes diarios de la semana</h3>
                            <?php foreach ($informesDiariosSemana as $indiceDiario => $informeDiario): ?>
                                <section class="actividad-bloque">
                                    <h4 style="margin-top:0; color:#374151;">
                                        <?= (int) $indiceDiario + 1 ?>.
                                        <?= htmlspecialchars(FechaHelper::formatoCortoConDia((string) $informeDiario['fecha_informe'])) ?>
                                    </h4>
                                    <p><strong>Título:</strong> <?= htmlspecialchars((string) ($informeDiario['titulo_informe'] ?? 'Sin título')) ?>
                                        · <strong>Estado:</strong> <?= htmlspecialchars((string) ($informeDiario['estado_informe'] ?? 'Sin estado')) ?>
                                    </p>
                                    <?php if (!empty($informeDiario['contenido_html'])): ?>
                                        <div class="informe-html"><?= $informeDiario['contenido_html'] ?></div>
                                    <?php endif; ?>
                                    <?php foreach ($informeDiario['detalles'] as $indiceActividad => $detalleDiario): ?>
                                        <div class="actividad-bloque">
                                            <strong><?= (int) $indiceActividad + 1 ?>. <?= htmlspecialchars((string) ($detalleDiario['titulo_actividad'] ?? 'Actividad')) ?></strong>
                                            <?php if (!empty($detalleDiario['descripcion_es_html'])): ?>
                                                <div class="informe-html"><?= $detalleDiario['descripcion_actividad'] ?></div>
                                            <?php else: ?>
                                                <p style="white-space: pre-wrap;"><?= htmlspecialchars((string) ($detalleDiario['descripcion_actividad'] ?? '')) ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($detalleDiario['fotos'])): ?>
                                                <div class="fotos-grid">
                                                    <?php foreach ($detalleDiario['fotos'] as $foto): ?>
                                                        <?php $ruta = (defined('BASE_PATH') ? BASE_PATH : '') . 'public/Uploads/informes/' . rawurlencode((string) $foto['ruta_archivo']); ?>
                                                        <img src="<?= htmlspecialchars($ruta, ENT_QUOTES, 'UTF-8') ?>" loading="lazy" onclick="window.open(this.src)">
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (empty($informeDiario['contenido_html']) && empty($informeDiario['detalles'])): ?>
                                        <p>Este informe diario no tiene contenido registrado.</p>
                                    <?php endif; ?>
                                </section>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (empty($informe['contenido_html']) && empty($detalles) && empty($informesDiariosSemana)): ?>
                            <p>No hay contenido registrado en este informe.</p>
                        <?php endif; ?>
                    </div> <!-- .revision-main -->

                    <aside class="revision-side">
                        <section class="observaciones-panel review-observation-summary" aria-labelledby="review-observation-summary-title">
                            <div class="review-observation-summary__header">
                                <h3 id="review-observation-summary-title">Resumen de observaciones</h3>
                                <p>Estado actual de las observaciones registradas para este informe.</p>
                            </div>
                            <div class="observaciones-resumen review-observation-summary__stats">
                                <span class="obs-chip obs-chip-total">Total: <?= $obsTotal ?></span>
                                <span class="obs-chip obs-chip-abiertas">Abiertas: <?= $obsAbiertas ?></span>
                                <span class="obs-chip obs-chip-subsanadas">Subsanadas: <?= $obsSubsanadas ?></span>
                                <span class="obs-chip obs-chip-cerradas">Cerradas: <?= $obsCerradas ?></span>
                            </div>
                        </section>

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

                        <?php if ($puedeRevisar || $puedeArchivar): ?>
                            <section class="review-actions-card" aria-labelledby="review-actions-title">
                                <header class="review-actions-card__header">
                                    <h3 id="review-actions-title">Acciones del informe</h3>
                                    <p>Selecciona la acción que corresponde al resultado de la revisión.</p>
                                </header>

                                <div class="review-file-nav" role="tablist" aria-label="Acciones de revisión">
                                    <?php if ($puedeRevisar): ?>
                                        <button type="button" class="review-file-nav__tab review-file-nav__tab--aprobar" role="tab"
                                            id="review-tab-aprobar" aria-controls="review-panel-aprobar"
                                            aria-selected="<?= $accionRevisionInicial === 'aprobar' ? 'true' : 'false' ?>"
                                            tabindex="<?= $accionRevisionInicial === 'aprobar' ? '0' : '-1' ?>"
                                            data-review-tab="aprobar">Aprobar</button>
                                        <button type="button" class="review-file-nav__tab review-file-nav__tab--observar" role="tab"
                                            id="review-tab-observar" aria-controls="review-panel-observar"
                                            aria-selected="<?= $accionRevisionInicial === 'observar' ? 'true' : 'false' ?>"
                                            tabindex="<?= $accionRevisionInicial === 'observar' ? '0' : '-1' ?>"
                                            data-review-tab="observar">Observar</button>
                                    <?php endif; ?>
                                    <?php if ($puedeArchivar): ?>
                                        <button type="button" class="review-file-nav__tab review-file-nav__tab--archivar" role="tab"
                                            id="review-tab-archivar" aria-controls="review-panel-archivar"
                                            aria-selected="<?= $accionRevisionInicial === 'archivar' ? 'true' : 'false' ?>"
                                            tabindex="<?= $accionRevisionInicial === 'archivar' ? '0' : '-1' ?>"
                                            data-review-tab="archivar">Archivar</button>
                                    <?php endif; ?>
                                </div>

                                <div class="review-action-panels">
                                    <?php if ($puedeRevisar): ?>
                                        <section class="review-action-panel" id="review-panel-aprobar" role="tabpanel"
                                            aria-labelledby="review-tab-aprobar" data-review-panel="aprobar"
                                            <?= $accionRevisionInicial === 'aprobar' ? '' : 'hidden' ?>>
                                            <h4>Aprobar informe</h4>
                                            <p class="review-action-panel__description">Confirma que el informe cumple con los requisitos de revisión.</p>
                                            <div class="validation-actions">
                                                <form method="POST" action="<?= BASE_PATH ?>index.php?uri=informes/aprobarInforme">
                                                    <input type="hidden" name="id_informe" value="<?= $idInforme ?>">
                                                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($rutaRetorno, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php foreach ($parametrosContextoRetorno as $claveContexto => $valorContexto): ?>
                                                        <input type="hidden" name="return_params[<?= htmlspecialchars($claveContexto, ENT_QUOTES, 'UTF-8') ?>]"
                                                            value="<?= htmlspecialchars($valorContexto, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php endforeach; ?>
                                                    <label for="comentario_aprobacion"><strong>Comentario de aprobación</strong></label>
                                                    <textarea id="comentario_aprobacion" name="comentario_aprobacion" rows="3"
                                                        placeholder="Comentario de aprobación (opcional)"></textarea>
                                                    <button type="submit" class="btn-aprobar" <?= $puedeAprobar ? '' : 'disabled' ?>
                                                        onclick="return confirm('<?= $esInformeSemanal
                                                            ? '¿Aprobar el informe semanal? Se cerrarán sus observaciones y se aprobarán los diarios de la semana.'
                                                            : '¿Aprobar el informe y registrar la versión final?' ?>')">
                                                        Aprobar informe
                                                    </button>
                                                    <?php if ($esInformeSemanal): ?>
                                                        <small>
                                                            Al aprobar el semanal se cerrarán las observaciones abiertas<?= $obsAbiertas > 0 ? " ({$obsAbiertas})" : '' ?>
                                                            y se aprobarán los informes diarios de la semana<?= $diariosPendientesSemanal > 0 ? " ({$diariosPendientesSemanal})" : '' ?>.
                                                        </small>
                                                    <?php elseif (!$puedeAprobar): ?>
                                                        <small class="review-action-panel__warning">
                                                            La aprobación está bloqueada: existen <?= $obsAbiertas ?> observación(es)
                                                            Pendiente(s) o En Proceso.
                                                        </small>
                                                    <?php endif; ?>
                                                </form>
                                            </div>
                                        </section>

                                        <section class="review-action-panel" id="review-panel-observar" role="tabpanel"
                                            aria-labelledby="review-tab-observar" data-review-panel="observar" hidden>
                                            <h4>Observar informe</h4>
                                            <p class="review-action-panel__description">Registra las correcciones necesarias. Al guardar se crea una nueva versión oficial observada.</p>
                                            <div class="obs-nueva-caja">
                                                <form method="POST"
                                                    action="<?= BASE_PATH ?>index.php?uri=informes/procesarRevision"
                                                    id="form-revision">
                                                    <input type="hidden" name="id_informe" value="<?= $idInforme ?>">
                                                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($rutaRetorno, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php foreach ($parametrosContextoRetorno as $claveContexto => $valorContexto): ?>
                                                        <input type="hidden" name="return_params[<?= htmlspecialchars($claveContexto, ENT_QUOTES, 'UTF-8') ?>]"
                                                            value="<?= htmlspecialchars($valorContexto, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php endforeach; ?>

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
                                                            Guardar observación y crear versión
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </section>
                                    <?php endif; ?>

                                    <?php if ($puedeArchivar): ?>
                                        <section class="review-action-panel" id="review-panel-archivar" role="tabpanel"
                                            aria-labelledby="review-tab-archivar" data-review-panel="archivar"
                                            <?= $accionRevisionInicial === 'archivar' ? '' : 'hidden' ?>>
                                            <h4>Archivar informe vencido</h4>
                                            <p class="review-action-panel__description">El archivo conserva el informe y su historial; no elimina contenido ni versiones.</p>
                                            <form method="POST" action="<?= BASE_PATH ?>index.php?uri=informes/archivarInforme">
                                                <input type="hidden" name="id_informe" value="<?= (int) $informe['id_informe'] ?>">
                                                <input type="hidden" name="return_to" value="<?= htmlspecialchars($rutaRetorno, ENT_QUOTES, 'UTF-8') ?>">
                                                <?php foreach ($parametrosContextoRetorno as $claveContexto => $valorContexto): ?>
                                                    <input type="hidden" name="return_params[<?= htmlspecialchars($claveContexto, ENT_QUOTES, 'UTF-8') ?>]"
                                                        value="<?= htmlspecialchars($valorContexto, ENT_QUOTES, 'UTF-8') ?>">
                                                <?php endforeach; ?>
                                                <label for="motivo_archivo"><strong>Motivo</strong></label>
                                                <select id="motivo_archivo" name="motivo_archivo" required>
                                                    <option value="">Seleccione un motivo...</option>
                                                    <option value="Incompleto">Incompleto</option>
                                                    <option value="Sin correccion">Sin corrección</option>
                                                </select>
                                                <label for="comentario_archivo"><strong>Constancia (opcional)</strong></label>
                                                <textarea id="comentario_archivo" name="comentario_archivo" rows="3" maxlength="2000"
                                                    placeholder="Detalle breve del motivo del archivo"></textarea>
                                                <button type="submit" class="btn-aprobar"
                                                    onclick="return confirm('¿Archivar este informe? La acción quedará en el historial y no podrá editarse.')">
                                                    Archivar informe
                                                </button>
                                            </form>
                                        </section>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endif; ?>

                        <section class="versiones-panel revision-status-history">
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
                        </section>
                    </aside>
                    </div> <!-- .revision-layout -->

                    <?php
                    $versionActual = (int) ($informe['version_actual'] ?? 1);
                    $rutaRegresoVersiones = 'informes/validarInforme';
                    require __DIR__ . '/_versionesInforme.php';
                    ?>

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

                        (function () {
                            const tabs = Array.from(document.querySelectorAll('[data-review-tab]'));
                            const panels = Array.from(document.querySelectorAll('[data-review-panel]'));
                            if (!tabs.length) return;

                            function activarPestana(tab) {
                                const seleccionada = tab.dataset.reviewTab;
                                tabs.forEach((item) => {
                                    const activa = item === tab;
                                    item.setAttribute('aria-selected', activa ? 'true' : 'false');
                                    item.tabIndex = activa ? 0 : -1;
                                });
                                panels.forEach((panel) => {
                                    panel.hidden = panel.dataset.reviewPanel !== seleccionada;
                                    panel.tabIndex = 0;
                                });
                            }

                            tabs.forEach((tab, index) => {
                                tab.addEventListener('click', () => activarPestana(tab));
                                tab.addEventListener('keydown', (event) => {
                                    let siguiente = index;
                                    if (event.key === 'ArrowRight') siguiente = (index + 1) % tabs.length;
                                    else if (event.key === 'ArrowLeft') siguiente = (index - 1 + tabs.length) % tabs.length;
                                    else if (event.key === 'Home') siguiente = 0;
                                    else if (event.key === 'End') siguiente = tabs.length - 1;
                                    else return;

                                    event.preventDefault();
                                    tabs[siguiente].focus();
                                    activarPestana(tabs[siguiente]);
                                });
                            });

                            activarPestana(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0]);
                        })();
                    </script>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
