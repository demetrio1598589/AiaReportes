<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!class_exists('App\Controller\InformeController')) {
    require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/../../autoload.php';
}

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario_sesion = $_SESSION['user'];
$controller = new InformeController();

$fecha_req = $_GET['fecha'] ?? null;
$idUsuarioSesion = (int) ($usuario_sesion['id_usuario'] ?? 0);
$id_usuario_ver = max(0, (int) ($_GET['id_usuario'] ?? $idUsuarioSesion));
$idInformeSolicitado = max(0, (int) ($_GET['id'] ?? 0));
$idProyectoImprimir = max(0, (int) ($_GET['proyecto'] ?? 0));
$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));

$db = (new \Config\Database())->getConnection();
$informeSemanalSolicitado = null;
if ($idInformeSolicitado > 0) {
    $stmtInforme = $db->prepare(
        "SELECT id_informe, id_usuario, id_proyecto, fecha_informe
         FROM informes
         WHERE id_informe = ? AND tipo_informe = 'Semanal'
         LIMIT 1"
    );
    $stmtInforme->execute([$idInformeSolicitado]);
    $informeSemanalSolicitado = $stmtInforme->fetch(\PDO::FETCH_ASSOC) ?: null;
    if (!$informeSemanalSolicitado) {
        http_response_code(404);
        exit('Informe semanal no encontrado.');
    }
    if ($idProyectoImprimir > 0 && $idProyectoImprimir !== (int) $informeSemanalSolicitado['id_proyecto']) {
        http_response_code(403);
        exit('El proyecto indicado no corresponde al informe solicitado.');
    }
    $idProyectoImprimir = (int) $informeSemanalSolicitado['id_proyecto'];

    $propietarioInforme = (int) $informeSemanalSolicitado['id_usuario'];
    if (isset($_GET['id_usuario']) && $id_usuario_ver !== $propietarioInforme) {
        http_response_code(403);
        exit('El informe solicitado no corresponde al usuario indicado.');
    }
    $id_usuario_ver = $propietarioInforme;
    $fecha_req = $informeSemanalSolicitado['fecha_informe'];
}

$proyectosUsuario = (new \App\Models\ProyectoModel())->getByUsuario($id_usuario_ver);
if ($idProyectoImprimir <= 0) {
    if (count($proyectosUsuario) === 1) {
        $idProyectoImprimir = (int) $proyectosUsuario[0]['id_proyecto'];
    } elseif (count($proyectosUsuario) > 1) {
        header('Location: ' . BASE_PATH . 'index.php?uri=informes/gestionInformes');
        exit;
    } else {
        http_response_code(403);
        exit('No hay un proyecto asignado para consultar el informe semanal.');
    }
}
$proyectoAsignado = false;
foreach ($proyectosUsuario as $proyectoUsuario) {
    if ((int) $proyectoUsuario['id_proyecto'] === $idProyectoImprimir) {
        $proyectoAsignado = true;
        break;
    }
}
if (!$proyectoAsignado) {
    http_response_code(403);
    exit('El proyecto indicado no está asignado al usuario del informe.');
}

$fechaReferencia = is_string($fecha_req) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_req)
    ? $fecha_req
    : date('Y-m-d');
$fecha_req = $fechaReferencia;
$lunesSemana = date('Y-m-d', strtotime('monday this week', strtotime($fechaReferencia)));
$domingoSemana = date('Y-m-d', strtotime('sunday this week', strtotime($fechaReferencia)));
$stmtSemanal = $db->prepare(
    "SELECT id_informe, id_proyecto
     FROM informes
     WHERE id_usuario = :id_usuario
       AND tipo_informe = 'Semanal'
       AND id_proyecto = :id_proyecto
       AND fecha_informe BETWEEN :lunes AND :domingo
     ORDER BY id_informe DESC
     LIMIT 1"
);
$stmtSemanal->execute([
    ':id_usuario' => $id_usuario_ver,
    ':id_proyecto' => $idProyectoImprimir,
    ':lunes' => $lunesSemana,
    ':domingo' => $domingoSemana,
]);
$informeSemanalAcceso = $informeSemanalSolicitado ?: ($stmtSemanal->fetch(\PDO::FETCH_ASSOC) ?: null);

if ($id_usuario_ver !== $idUsuarioSesion) {
    if (!$informeSemanalAcceso) {
        http_response_code(403);
        exit('No tiene permisos para consultar este informe semanal.');
    }

    if (!in_array($rolActual, ['admin', 'gerente_general', 'administrador_oficina'], true)) {
        $idProyectoInforme = (int) ($informeSemanalAcceso['id_proyecto'] ?? 0);
        $accesoProyecto = false;
        if ($rolActual === 'jefe_proyectos') {
            $stmtAcceso = $db->prepare(
                'SELECT 1 FROM asignaciones_proyecto
                 WHERE id_usuario = :id_usuario AND id_proyecto = :id_proyecto
                 LIMIT 1'
            );
            $stmtAcceso->execute([
                ':id_usuario' => $idUsuarioSesion,
                ':id_proyecto' => $idProyectoInforme,
            ]);
            $accesoProyecto = (bool) $stmtAcceso->fetchColumn();
        } elseif ($rolActual === 'residente_obra') {
            $proyectoActual = (int) ((new \App\Models\AsistenciaModel())->obtenerProyectoActual($idUsuarioSesion) ?? 0);
            $accesoProyecto = $proyectoActual > 0 && $proyectoActual === $idProyectoInforme;
        }

        if (!$accesoProyecto) {
            http_response_code(403);
            exit('No tiene permisos para consultar informes de este proyecto.');
        }
    }
}

$stmtU = $db->prepare("SELECT u.*, r.nombre_rol, 
    (SELECT nombre_cargo FROM cargos c JOIN usuarios_cargos uc ON c.id_cargo = uc.id_cargo WHERE uc.id_usuario = u.id_usuario LIMIT 1) as cargo,
    (SELECT ae.nombre_area FROM areas_empresa ae JOIN usuarios_areas ua ON ae.id_area = ua.id_area WHERE ua.id_usuario = u.id_usuario AND ua.es_principal = 1 LIMIT 1) as area_nombre 
    FROM usuarios u JOIN roles r ON u.id_rol = r.id_rol WHERE u.id_usuario = ?");
$stmtU->execute([$id_usuario_ver]);
$usuario = $stmtU->fetch(\PDO::FETCH_ASSOC);

if (!$usuario) {
    http_response_code(404);
    exit('Usuario del informe no encontrado.');
}

$data = $controller->gestionarInformeSemanal($id_usuario_ver, $fecha_req, null, $idProyectoImprimir);

$informe = $data['informe'];
$textos = $data['textos'];

// Secciones del editor semanal: introducción y objetivos generales siempre;
// el resto se incluye según la marca guardada por el autor.
$secciones = $data['secciones'] ?? [];
$incluir = $data['incluir'] ?? [];
$tituloInforme = trim((string) ($data['titulo'] ?? ''));

// CONFIGURACIÓN DE TEXTOS EDITABLES
$nombreProyectoPersonalizado = "AIA INGENIEROS S.A.C.";
$areaDepartamentoPersonalizada = "OPERACIONES";

// Corrección de índices de usuario según AuthController
$nombreCompleto = strtoupper(($usuario['nombres'] ?? '') . ' ' . ($usuario['apellidos'] ?? ''));
$esPracticante = strtolower((string) ($usuario['nombre_rol'] ?? '')) === 'practicante';

// Formatear fechas
$fechaInicio = FechaHelper::formatoCortoConDia($data['rango']['inicio']);
$fechaFin = FechaHelper::formatoCortoConDia($data['rango']['fin']);
?>


<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Imprimir Informe Semanal - AIA Ingenieros</title>
    <style>
        /* ESTILOS GENERALES */
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f0f0f0;
        }

        .page {
            width: 210mm;
            /* Reducimos ligeramente para evitar que el navegador crea que no cabe */
            min-height: 290mm;
            padding: 15mm 20mm;
            margin: 10mm auto;
            background: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            position: relative;
            box-sizing: border-box;
        }

        .page:not(:last-of-type) {
            page-break-after: always;
        }

        /* Eliminar salto de página en el último elemento para evitar página en blanco */
        .page:last-of-type {
            page-break-after: auto !important;
            margin-bottom: 0;
        }

        @media print {

            /* Reset total para eliminar páginas en blanco al inicio */
            html,
            body {
                background: none;
                margin: 0 !important;
                padding: 0 !important;
            }

            .page {
                margin: 0 !important;
                box-shadow: none;
                width: 100%;
                /* Importante: evitar que la página crezca más del papel */
                min-height: 100vh;
            }

            .no-print,
            .no-print-zone,
            .floating-buttons {
                display: none !important;
            }

            @page {
                size: auto;
                /* Ponemos margen 0 para eliminar el link/url del pie de página */
                margin: 0;
            }
        }

        /* Carátula */
        .cover-page {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            height: 240mm;
            /* Bajamos de 250mm a 240mm */
        }

        .logo-empresa {
            width: 350px;
            margin-top: 50px;
        }

        .titulo-principal {
            font-size: 28pt;
            font-weight: bold;
            margin-top: 50px;
            text-transform: uppercase;
            border-bottom: 2px solid #000;
        }

        .subtitulo {
            font-size: 18pt;
            margin-top: 20px;
            color: #444;
        }

        .info-presentacion {
            margin-top: auto;
            margin-bottom: 50px;
            font-size: 14pt;
            line-height: 2;
        }

        .info-presentacion strong {
            display: block;
            font-size: 16pt;
        }

        /* Contenido */
        h2 {
            color: #030083;
            border-bottom: 1px solid #030083;
            padding-bottom: 5px;
            text-transform: uppercase;
            font-size: 14pt;
            margin-top: 25px;
        }

        .section-content {
            margin-bottom: 30px;
            text-align: justify;
            line-height: 1.6;
        }

        .informe-html-print h2 {
            text-transform: uppercase;
            font-size: 14pt;
            margin-top: 25px;
        }

        .informe-html-print ul,
        .informe-html-print ol {
            padding-left: 24px;
        }

        .informe-html-print table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }

        .informe-html-print th,
        .informe-html-print td {
            border: 1px solid #999;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }

        .informe-html-print img {
            max-width: 100%;
            height: auto;
        }

        .dia-item {
            border: 1px solid #ccc;
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 5px;
            page-break-inside: avoid;
        }

        .dia-header {
            font-weight: bold;
            background: #f8f9fa;
            padding: 8px;
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid #ddd;
            text-transform: uppercase;
        }

        .actividad-box {
            margin-top: 10px;
            padding-left: 10px;
            border-left: 4px solid #ff8c00;
            margin-bottom: 10px;
        }

        .foto-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 10px;
        }

        .foto-print {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border: 1px solid #ddd;
        }

        .signature-area {
            margin-top: 100px;
            display: flex;
            justify-content: center;
            page-break-inside: avoid;
        }

        .signature-container {
            position: relative;
            width: 300px;
            text-align: center;
        }

        .signature-image-wrapper {
            height: 100px;
            /* Espacio reservado para la firma */
            display: flex;
            align-items: flex-end;
            /* La firma "descansa" sobre la línea */
            justify-content: center;
            margin-bottom: 5px;
        }

        .signature-image-wrapper img {
            max-width: 300px;
            max-height: 100px;
            object-fit: contain;
            /* Filtro opcional para asegurar que se vea bien en blanco y negro si es escaneada */
            mix-blend-mode: multiply;
        }

        .signature-line {
            border-top: 1px solid #000;
            padding-top: 10px;
            font-weight: bold;
            line-height: 1.4;
            font-size: 11pt;
        }

        .no-print-zone {
            background: #fff3e6;
            padding: 15px;
            text-align: center;
            border-bottom: 2px solid #fc7f00;
        }

        .btn-pdf {
            background-color: #fc7f00;
            color: white;
            border: none;
            padding: 10px 25px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <div class="no-print-zone">
        <button onclick="window.print();" class="btn-pdf">
            GUARDAR COMO PDF / IMPRIMIR
        </button>
        <p style="margin-top: 10px; font-size: 12px; color: #666;">
            <b>Nota:</b> Para un acabado profesional, desactive "Encabezados y pies de página" en las opciones de
            impresión del navegador.
        </p>
    </div>

    <div class="page">
        <div class="cover-page">
            <div>
                <div class="titulo-principal">
                    INFORME DE <?= $esPracticante ? 'PRÁCTICAS PRE-PROFESIONALES' : 'TRABAJO SEMANAL' ?>
                </div>
                <img src="<?= rtrim(defined('BASE_PATH') ? BASE_PATH : '/', '/') ?>/public/img/logo.png" alt="AIA Ingenieros"
                    class="logo-empresa">
                <div class="subtitulo">
                    <?= htmlspecialchars($informe['nombre_proyecto'] ?? $nombreProyectoPersonalizado) ?>
                </div>
            </div>

            <div class="info-presentacion">
                <span>Área / Departamento:</span>
                <strong>
                    <?= strtoupper($usuario['area_nombre'] ?? $usuario['cargo'] ?? $areaDepartamentoPersonalizada) ?>
                </strong>
                <span>Presentado por:</span>
                <strong><?= $nombreCompleto ?></strong>
                <br>
                <span>Periodo: <?= $fechaInicio ?> al <?= $fechaFin ?></span>
            </div>

            <div style="font-size: 14pt; font-weight: bold; margin-bottom: 20px;">
                PUNO - PERÚ <br>
                <?= date('Y') ?>
            </div>
        </div>
    </div>

    <?php
    $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];
    $s_idx = 0;

    $secciones = $data['secciones'] ?? [];
    $incluir = $data['incluir'] ?? [];

    $seccionOpcional = function (string $titulo, string $contenido) use (&$s_idx, $roman) {
        $numero = $roman[$s_idx++] ?? '';
        echo '<h2>' . ($numero !== '' ? $numero . '. ' : '') . htmlspecialchars($titulo) . '</h2>';
        echo '<div class="section-content informe-html-print">'
            . ($contenido !== '' ? $contenido : '<p>Sin contenido.</p>')
            . '</div>';
    };
    ?>

    <div class="page">
        <?php if ($tituloInforme !== ''): ?>
            <h2>Título del Informe</h2>
            <div class="section-content" style="font-weight: bold; font-size: 1.2em;">
                <?= htmlspecialchars($tituloInforme) ?>
            </div>
        <?php endif; ?>

        <h2><?= $roman[$s_idx++] ?>. Introducción</h2>
        <div class="section-content informe-html-print">
            <?= ($secciones['introduccion'] ?? '') !== '' ? $secciones['introduccion'] : '<p>Sin introducción.</p>' ?>
        </div>

        <h2><?= $roman[$s_idx++] ?>. Objetivos Generales</h2>
        <div class="section-content informe-html-print">
            <?= ($secciones['objetivos_generales'] ?? '') !== '' ? $secciones['objetivos_generales'] : '<p>Sin objetivos generales.</p>' ?>
        </div>

        <?php if (!empty($incluir['objetivos_especificos'])): ?>
            <?php $seccionOpcional('Objetivos Específicos', $secciones['objetivos_especificos'] ?? ''); ?>
        <?php endif; ?>

        <h2><?= $roman[$s_idx++] ?>. Informes Diarios de la Semana</h2>
        <?php
        $informesDiariosPrint = $data['informes_diarios'] ?? [];
        $actividadesPorDia = [];
        foreach (($data['actividades'] ?? []) as $act) {
            $actividadesPorDia[$act['fecha_informe']][] = $act;
        }
        $fechasImpresas = [];
        ?>

        <?php if (empty($informesDiariosPrint) && empty($actividadesPorDia)): ?>
            <p>No se registraron informes diarios en este periodo.</p>
        <?php endif; ?>

        <?php foreach ($informesDiariosPrint as $diario): ?>
            <?php
            $fechaDiario = $diario['fecha_informe'];
            $fechasImpresas[$fechaDiario] = true;
            $itemsDia = $actividadesPorDia[$fechaDiario] ?? [];
            $contenidoDiario = trim((string) ($diario['contenido_html'] ?? ''));
            ?>
            <div class="dia-item">
                <div class="dia-header">
                    <span>
                        <?= htmlspecialchars(FechaHelper::diaSemanaMayusculas($fechaDiario)) ?> -
                        <?= htmlspecialchars(FechaHelper::fechaCorta($fechaDiario)) ?>
                    </span>
                    <span><?= htmlspecialchars((string) ($diario['estado_informe'] ?? 'Borrador')) ?></span>
                </div>

                <?php if ($contenidoDiario !== ''): ?>
                    <div class="informe-html-print" style="margin-top: 10px;"><?= $contenidoDiario ?></div>
                <?php elseif (!empty($itemsDia)): ?>
                    <?php $countAct = 1; foreach ($itemsDia as $it): ?>
                        <div class="actividad-box">
                            <strong><?= $countAct++ ?>. <?= htmlspecialchars($it['titulo_actividad']) ?>:</strong>
                            <?php if (!empty($it['descripcion_es_html'])): ?>
                                <div class="informe-html-print" style="margin: 5px 0;"><?= $it['descripcion_actividad'] ?></div>
                            <?php else: ?>
                                <p style="margin: 5px 0;"><?= nl2br(htmlspecialchars($it['descripcion_actividad'])) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="margin: 8px 0 0;">Sin contenido registrado en este informe diario.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php foreach ($actividadesPorDia as $fecha => $items): ?>
            <?php if (!empty($fechasImpresas[$fecha])) continue; ?>
            <div class="dia-item">
                <div class="dia-header">
                    <span><?= htmlspecialchars(FechaHelper::diaSemanaMayusculas($fecha)) ?> - <?= htmlspecialchars(FechaHelper::fechaCorta($fecha)) ?></span>
                    <span><?= htmlspecialchars($items[0]['titulo_informe'] ?? 'INFORME DIARIO') ?></span>
                </div>
                <?php $countAct = 1; foreach ($items as $it): ?>
                    <div class="actividad-box">
                        <strong><?= $countAct++ ?>. <?= htmlspecialchars($it['titulo_actividad']) ?>:</strong>
                        <?php if (!empty($it['descripcion_es_html'])): ?>
                            <div class="informe-html-print" style="margin: 5px 0;"><?= $it['descripcion_actividad'] ?></div>
                        <?php else: ?>
                            <p style="margin: 5px 0;"><?= nl2br(htmlspecialchars($it['descripcion_actividad'])) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($it['fotos'])):
                            $fotos_raw = explode(',', $it['fotos']);
                            $fotos_validas = [];
                            foreach ($fotos_raw as $f) {
                                $f = trim($f);
                                if (!empty($f)) $fotos_validas[] = $f;
                            }
                            $fotos_mostrar = array_slice($fotos_validas, 0, 2);
                            $num_fotos = count($fotos_mostrar);
                        ?>
                            <div class="foto-grid" <?= $num_fotos === 1 ? 'style="grid-template-columns: 1fr;"' : '' ?>>
                                <?php foreach ($fotos_mostrar as $f): ?>
                                    <img src="<?= (defined('BASE_PATH') ? BASE_PATH : '') ?>public/Uploads/informes/<?= $f ?>"
                                        class="foto-print" <?= $num_fotos === 1 ? 'style="height: 300px;"' : '' ?>>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="page">
        <?php
        $conclusionesPrint = trim((string) ($secciones['conclusiones'] ?? ''));
        if (($data['es_editable'] ?? false) || $conclusionesPrint !== '' || !empty($incluir['conclusiones'])):
            $seccionOpcional('Conclusiones', $secciones['conclusiones'] ?? '');
        endif;
        ?>

        <?php if (!empty($incluir['recomendaciones'])): ?>
            <?php $seccionOpcional('Recomendaciones', $secciones['recomendaciones'] ?? ''); ?>
        <?php endif; ?>

        <?php if ($esPracticante && !empty($incluir['lecciones_aprendidas'])): ?>
            <?php $seccionOpcional('Lecciones Aprendidas', $secciones['lecciones_aprendidas'] ?? ''); ?>
        <?php endif; ?>

        <div class="signature-area">
            <div class="signature-container">
                <div class="signature-image-wrapper">
                    <?php if (!empty($usuario['firma_digital'])): ?>
                        <img src="<?= (defined('BASE_PATH') ? BASE_PATH : '') ?>public/Uploads/firmas/<?= $usuario['firma_digital'] ?>"
                            alt="Firma Digital">
                    <?php else: ?>
                        &nbsp;
                    <?php endif; ?>
                </div>

                <div class="signature-line">
                    <?= $nombreCompleto ?><br>
                    DNI: <?= htmlspecialchars($usuario['dni'] ?? '_________') ?><br>
                    <span style="font-weight: normal; font-size: 10pt;">Responsable del Informe</span>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
