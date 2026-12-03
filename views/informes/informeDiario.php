<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/helpers/report_project_context.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);
$usuario = $_SESSION['user'];
$id_usuario = $_SESSION['user']['id_usuario'];
$controller = new InformeController();
$contextoProyecto = app_resolver_proyecto_informe(
    (int) $id_usuario,
    (int) ($_GET['proyecto'] ?? $_POST['id_proyecto'] ?? 0)
);
if ($contextoProyecto['requiere_seleccion']) {
    header('Location: ' . BASE_PATH . 'index.php?uri=informes/gestionInformes');
    exit;
}
if (!$contextoProyecto['proyecto']) {
    http_response_code(403);
    exit(htmlspecialchars($contextoProyecto['error'], ENT_QUOTES, 'UTF-8'));
}
$proyectoContexto = $contextoProyecto['proyecto'];
$idProyectoContexto = (int) $proyectoContexto['id_proyecto'];
if (!app_puede_redactar_informe_en_proyecto($idProyectoContexto, (string) ($_SESSION['user_role'] ?? ''))) {
    http_response_code(403);
    exit('Gerencia y administración solo pueden redactar informes en la sede central.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->guardar($_POST, $_FILES);
}

$fecha_req = $_GET['fecha'] ?? null;
$data = $controller->gestionarInformeDiario($id_usuario, $fecha_req, $idProyectoContexto);

$debeMarcarAsistencia = (isset($data['error']) && $data['error'] === 'debe_marcar_asistencia');
$tieneInforme = !empty($data['id_informe']);
$tieneAsistencia = !empty($data['tiene_asistencia']);
$fechaVista = $data['fecha_informe'] ?? date('Y-m-d');
$origenInforme = $data['origen_informe'] ?? 'Normal';
$generadoSinAsistencia = $tieneInforme && (!empty($data['generado_sin_asistencia']) || $origenInforme === 'Sin Asistencia');
$esEditable = $tieneInforme && in_array(
    ($data['estado_informe'] ?? 'Borrador'),
    ['Borrador', 'En Correccion', 'Observado'],
    true
) && !$debeMarcarAsistencia && empty($data['edicion_bloqueada']);
$informes_semana = $data['informes_semana'] ?? [];

$diasGeneracion = InformeController::DIAS_GENERACION_SIN_ASISTENCIA;
$fechaMaximaGeneracion = date('Y-m-d');
$fechaMinimaGeneracion = date('Y-m-d', strtotime('-' . $diasGeneracion . ' days'));
$fechaEnRangoGeneracion = $fechaVista >= $fechaMinimaGeneracion && $fechaVista <= $fechaMaximaGeneracion;
$validacionRangoProyecto = (new \App\Models\ProyectoModel())->validarFechaInforme(
    $idProyectoContexto,
    $fechaVista
);
$fechaEnRangoProyecto = $validacionRangoProyecto['valido'];
$fechaInicioProyecto = (string) ($proyectoContexto['fecha_inicio'] ?? '');
$fechaFinProyecto = (string) ($proyectoContexto['fecha_fin_estimada'] ?? '');
$finProyectoIndeterminado = (int) ($proyectoContexto['fecha_fin_indeterminada'] ?? 0) === 1;
$proyectoPermiteInformes = ($proyectoContexto['estado_proyecto'] ?? '') !== 'Pausado'
    && !($finProyectoIndeterminado && ($proyectoContexto['estado_proyecto'] ?? '') === 'Finalizado');

$puedeGenerarSinAsistencia = !$tieneInforme && !$debeMarcarAsistencia
    && !$tieneAsistencia && $fechaEnRangoGeneracion && $fechaEnRangoProyecto;
$puedeGenerarDesdeAsistencia = !$tieneInforme && !$debeMarcarAsistencia
    && $tieneAsistencia && $fechaEnRangoGeneracion && $fechaEnRangoProyecto;
$fechaFueraDeRango = !$tieneInforme && !$debeMarcarAsistencia
    && (!$fechaEnRangoGeneracion || !$fechaEnRangoProyecto);

$proyectosGeneracion = [];
$proyectoPorDefecto = 0;
if ($puedeGenerarSinAsistencia) {
    $proyectoModel = new \App\Models\ProyectoModel();
    $proyectosAsignados = array_values(array_filter(
        $proyectoModel->getByUsuario((int) $id_usuario),
        static fn(array $proyecto): bool => ($proyecto['estado_proyecto'] ?? 'Activo') === 'Activo'
    ));

    // El proyecto más reciente del usuario se usa como opción preseleccionada.
    usort($proyectosAsignados, static function (array $a, array $b): int {
        return strcmp(
            (string) ($b['fecha_asignacion'] ?? ''),
            (string) ($a['fecha_asignacion'] ?? '')
        );
    });

    $proyectosGeneracion = array_values(array_filter(
        $proyectosAsignados,
        static function (array $proyecto) use ($idProyectoContexto): bool {
            return (int) $proyecto['id_proyecto'] === $idProyectoContexto;
        }
    ));

    $proyectoPreferido = (int) ((new \App\Models\AsistenciaModel())->obtenerProyectoActual((int) $id_usuario) ?? 0);
    foreach ($proyectosGeneracion as $proyecto) {
        if ((int) ($proyecto['id_proyecto'] ?? 0) === $proyectoPreferido) {
            $proyectoPorDefecto = $proyectoPreferido;
            break;
        }
    }
    if ($proyectoPorDefecto === 0 && !empty($proyectosGeneracion)) {
        $proyectoPorDefecto = (int) ($proyectosGeneracion[0]['id_proyecto'] ?? 0);
    }
}

$db = (new \Config\Database())->getConnection();
$es_sede_central = $idProyectoContexto === \App\Models\AsistenciaModel::SEDE_CENTRAL_PROYECTO_ID;

// Navegación por días: semana de la fecha consultada.
$diaSemanaVista = (int) date('N', strtotime($fechaVista));
$lunesVista = date('Y-m-d', strtotime('-' . ($diaSemanaVista - 1) . ' days', strtotime($fechaVista)));
$domingoVista = date('Y-m-d', strtotime('+6 days', strtotime($lunesVista)));
$semanaAnterior = date('Y-m-d', strtotime('-7 days', strtotime($lunesVista)));
$semanaSiguiente = date('Y-m-d', strtotime('+7 days', strtotime($lunesVista)));

// La navegación del informe diario retrocede como máximo 5 semanas desde la
// semana actual. Las fechas más antiguas se consultan desde el calendario.
$lunesSemanaActual = date('Y-m-d', strtotime('monday this week'));
$lunesLimiteRetroceso = date('Y-m-d', strtotime('-5 weeks', strtotime($lunesSemanaActual)));
$puedeIrSemanaAnterior = $semanaAnterior >= $lunesLimiteRetroceso;
$fechaMinimaNavegacion = min($fechaVista, $lunesLimiteRetroceso);

$stmtAsistSemana = $db->prepare(
    "SELECT fecha FROM asistencias WHERE id_usuario = ? AND id_proyecto = ? AND fecha BETWEEN ? AND ?"
);
$stmtAsistSemana->execute([$id_usuario, $idProyectoContexto, $lunesVista, $domingoVista]);
$asistenciasSemana = [];
foreach ($stmtAsistSemana->fetchAll(PDO::FETCH_ASSOC) as $filaAsist) {
    $asistenciasSemana[$filaAsist['fecha']] = true;
}

$stmtInfSemana = $db->prepare(
    "SELECT id_informe, fecha_informe, estado_informe, origen_informe
     FROM informes
     WHERE id_usuario = ? AND tipo_informe = 'Diario'
       AND id_proyecto = ? AND fecha_informe BETWEEN ? AND ?"
);
$stmtInfSemana->execute([$id_usuario, $idProyectoContexto, $lunesVista, $domingoVista]);
$informesSemanaMap = [];
foreach ($stmtInfSemana->fetchAll(PDO::FETCH_ASSOC) as $filaInf) {
    $informesSemanaMap[$filaInf['fecha_informe']] = $filaInf;
}

$diasSemanaVista = [];
for ($i = 0; $i < 7; $i++) {
    $fechaDia = date('Y-m-d', strtotime('+' . $i . ' days', strtotime($lunesVista)));
    $informeDia = $informesSemanaMap[$fechaDia] ?? null;
    $asistenciaDia = isset($asistenciasSemana[$fechaDia]);
    $esFuturo = $fechaDia > $fechaMaximaGeneracion;
    $fueraRango = $fechaDia < $fechaMinimaGeneracion;
    $fechaDiaEnRangoProyecto = $proyectoPermiteInformes
        && $fechaInicioProyecto !== ''
        && $fechaDia >= $fechaInicioProyecto
        && ($finProyectoIndeterminado || ($fechaFinProyecto !== '' && $fechaDia <= $fechaFinProyecto));

    if ($esFuturo) {
        $estadoDia = 'Futuro';
        $claseEstado = 'futuro';
    } elseif ($informeDia) {
        $estadoDia = (string) $informeDia['estado_informe'];
        $claseEstado = 'con-informe';
    } elseif (!$fechaDiaEnRangoProyecto) {
        $estadoDia = 'Fuera de proyecto';
        $claseEstado = 'fuera-rango';
    } elseif ($asistenciaDia) {
        $estadoDia = 'Crear informe';
        $claseEstado = 'pendiente';
    } elseif (!$fueraRango) {
        $estadoDia = 'Generar';
        $claseEstado = 'sin-asistencia';
    } else {
        $estadoDia = 'Fuera de rango';
        $claseEstado = 'fuera-rango';
    }

    $diasSemanaVista[] = [
        'fecha' => $fechaDia,
        'etiqueta' => FechaHelper::diaSemanaCorto($fechaDia),
        'numero' => (int) date('j', strtotime($fechaDia)),
        'informe' => $informeDia,
        'estado' => $estadoDia,
        'clase' => $claseEstado,
        'futuro' => $esFuturo,
        'actual' => $fechaDia === $fechaVista,
    ];
}

// La navegación por días es una columna más del informe, por eso se prepara antes.
ob_start();
?>
<div class="dia-nav">
    <div class="dia-nav-header">
        <h3><span>📅</span> Días de la semana</h3>
        <form method="GET" class="dia-nav-buscar">
            <input type="hidden" name="uri" value="informes/informeDiario">
            <input type="hidden" name="proyecto" value="<?= $idProyectoContexto ?>">
            <label for="dia-nav-fecha">Buscar otro día</label>
            <input type="date" id="dia-nav-fecha" name="fecha"
                value="<?= htmlspecialchars($fechaVista) ?>"
                min="<?= htmlspecialchars($fechaMinimaNavegacion) ?>"
                max="<?= htmlspecialchars($fechaMaximaGeneracion) ?>" required>
            <button type="submit">Ir</button>
        </form>
    </div>

    <div class="dia-tiles">
        <?php foreach ($diasSemanaVista as $dia): ?>
            <div class="dia-celda">
                <?php if ($dia['futuro']): ?>
                    <span class="dia-tile futuro" title="Fecha futura">
                        <span class="dia-nombre"><?= htmlspecialchars($dia['etiqueta']) ?></span>
                        <span class="dia-numero"><?= (int) $dia['numero'] ?></span>
                        <span class="dia-estado">—</span>
                    </span>
                <?php else: ?>
                    <a class="dia-tile <?= htmlspecialchars($dia['clase']) ?> <?= $dia['actual'] ? 'activo' : '' ?>"
                        href="<?= BASE_PATH ?>index.php?uri=informes/informeDiario&fecha=<?= $dia['fecha'] ?>&proyecto=<?= $idProyectoContexto ?>"
                        title="<?= htmlspecialchars($dia['etiqueta'] . ' ' . $dia['numero'] . ': ' . $dia['estado']) ?>">
                        <span class="dia-nombre"><?= htmlspecialchars($dia['etiqueta']) ?></span>
                        <span class="dia-numero"><?= (int) $dia['numero'] ?></span>
                        <span class="dia-estado"><?= htmlspecialchars($dia['estado']) ?></span>
                    </a>
                <?php endif; ?>
                <?php if ($es_sede_central && !empty($dia['informe'])): ?>
                    <a class="dia-editar"
                        href="<?= BASE_PATH ?>index.php?uri=informes/editarInformeDiarioDeLaSemana&id=<?= (int) $dia['informe']['id_informe'] ?>&proyecto=<?= $idProyectoContexto ?>"
                        title="Editar informe del día">
                        ✏️ Editar
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="dia-nav-semana">
        <?php if ($puedeIrSemanaAnterior): ?>
            <a href="<?= BASE_PATH ?>index.php?uri=informes/informeDiario&fecha=<?= $semanaAnterior ?>&proyecto=<?= $idProyectoContexto ?>">
                ‹ Semana anterior
            </a>
        <?php else: ?>
            <span>‹ Semana anterior</span>
        <?php endif; ?>
        <?php if ($semanaSiguiente <= $fechaMaximaGeneracion): ?>
            <a href="<?= BASE_PATH ?>index.php?uri=informes/informeDiario&fecha=<?= $semanaSiguiente ?>&proyecto=<?= $idProyectoContexto ?>">
                Semana siguiente ›
            </a>
        <?php else: ?>
            <span>Semana siguiente ›</span>
        <?php endif; ?>
    </div>
    <?php if (!$puedeIrSemanaAnterior): ?>
        <p class="dia-nav-aviso">
            Solo se navega hasta 5 semanas atrás. Para fechas anteriores use el
            <a href="<?= BASE_PATH ?>index.php?uri=informes/calendarioInformes&mes=<?= urlencode(date('Y-m', strtotime($lunesLimiteRetroceso))) ?>&proyecto=<?= $idProyectoContexto ?>">calendario de informes</a>.
        </p>
    <?php endif; ?>
</div>
<?php
$navDiasHtml = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Informe Diario</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        /* Estilos específicos para informe diario dentro de .content */
        .content .actividad-bloque {
            border: 1px solid #e5e7eb;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            background-color: #fff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            min-width: 0;
        }

        .content .actividad-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e5e7eb;
        }

        .content .actividad-header h4 {
            margin: 0;
            color: #374151;
        }

        .content .btn-crear {
            background: #fc7f00;
            color: #fff;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-bottom: 20px;
        }

        .content .btn-crear:hover {
            background: #e67300;
        }

        .content .btn-eliminar-act {
            background: #ef4444;
            color: #fff;
            border: none;
            padding: 4px 12px;
            border-radius: 6px;
            cursor: pointer;
        }

        .content .btn-eliminar-act:hover {
            background: #dc2626;
        }

        /* Campos de actividad */
        .content .actividad-campo {
            margin-bottom: 20px;
            min-width: 0;
        }

        .content .actividad-campo label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #374151;
        }

        .content .actividad-campo input,
        .content .actividad-campo textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }

        .content .actividad-campo input:focus,
        .content .actividad-campo textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .content .actividad-campo textarea {
            min-height: 100px;
            resize: vertical;
        }

        /* Grid de actividades responsive */
        .content .actividades-wrapper {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        @media (min-width: 900px) {
            .content .actividades-wrapper:has(.actividad-bloque:nth-child(2)) {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Fotos grid */
        .content .fotos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
            margin: 15px 0;
        }

        .content .foto-item {
            position: relative;
            background: #f9fafb;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            border: 1px solid #e5e7eb;
            transition: transform 0.2s;
            aspect-ratio: 4 / 3;
        }

        .content .foto-item:hover {
            transform: scale(1.02);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .content .foto-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .content .btn-eliminar-foto {
            position: absolute;
            top: 6px;
            right: 6px;
            background: rgba(239, 68, 68, 0.9);
            color: white;
            padding: 4px 8px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            border-radius: 4px;
            z-index: 10;
        }

        .content .btn-eliminar-foto:hover {
            background: #dc2626;
        }

        .content .upload-section {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }

        .content .upload-section label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .content .upload-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .content .upload-section input[type="file"] {
            flex: 1 1 200px;
            min-width: 0;
            padding: 8px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: #f9fafb;
        }

        .content .actividades-header {
            align-items: flex-start;
            gap: 16px;
        }

        .content .actividades-header .btn-crear {
            margin-bottom: 0;
            white-space: nowrap;
        }

        /* Botón para cámara web de laptop */
        .content .btn-webcam {
            background: #4f46e5;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .content .btn-webcam:hover {
            background: #4338ca;
        }

        .content .semana-btn {
            background: #3b82f6;
            color: #fff;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            margin-right: 8px;
            margin-bottom: 8px;
            display: inline-block;
            font-size: 13px;
        }

        .content .semana-btn:hover {
            background: #2563eb;
        }

        .content .btn-save,
        .content .btn-send {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-right: 10px;
        }

        .content .btn-save {
            background: #6b7280;
            color: white;
        }

        .content .btn-save:hover {
            background: #4b5563;
        }

        .content .btn-send {
            background: #fc7f00;
            color: white;
        }

        .content .btn-send:hover {
            background: #e67300;
        }

        .content .alert-info {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            padding: 12px;
            border-radius: 6px;
        }

        /* Checkbox personalizado */
        .content .form-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        /* Botón Asistencia */
        .content .btn-attendance {
            background: #10b981;
            color: #fff;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 10px;
            transition: background 0.3s;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .content .btn-attendance:hover {
            background: #059669;
        }

        .top-navigation-reports {
            background: #f9fafb;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .top-navigation-reports h3 {
            margin-top: 0;
            font-size: 1.1rem;
            color: #374151;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* P7 - Generación de informes sin asistencia */
        .sin-asistencia-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-left: 5px solid #f59e0b;
            border-radius: 12px;
            padding: 24px 26px;
            margin: 20px 0;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }

        .sin-asistencia-card h3 {
            margin: 0 0 8px;
            color: #92400e;
        }

        .sin-asistencia-card p {
            margin: 0 0 10px;
            color: #4b5563;
            line-height: 1.55;
        }

        .btn-generar-sin-asistencia {
            margin-top: 8px;
            background: #f59e0b;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px 20px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-generar-sin-asistencia:hover {
            background: #d97706;
        }

        .sin-asistencia-banner {
            margin: 16px 0;
            padding: 14px 18px;
            border-radius: 10px;
            border: 1px solid #fcd34d;
            background: #fffbeb;
            color: #92400e;
            font-size: 0.92rem;
            line-height: 1.5;
        }

        .generacion-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            z-index: 1200;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .generacion-modal.abierto {
            display: flex;
        }

        .generacion-modal-card {
            background: #fff;
            border-radius: 12px;
            padding: 26px 28px;
            width: min(520px, 100%);
            max-height: 90vh;
            overflow: auto;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
        }

        .generacion-modal-card h3 {
            margin: 0 0 6px;
            color: #1f2937;
        }

        .generacion-modal-card label {
            display: block;
            margin: 14px 0 6px;
            font-weight: 600;
            color: #374151;
            font-size: 0.9rem;
        }

        .generacion-modal-card input,
        .generacion-modal-card select,
        .generacion-modal-card textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.92rem;
            font-family: inherit;
        }

        .generacion-modal-card textarea {
            min-height: 88px;
            resize: vertical;
        }

        .generacion-modal-card .generacion-ayuda {
            display: block;
            margin-top: 6px;
            color: #64748b;
            font-size: 0.78rem;
        }

        .generacion-modal-acciones {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .generacion-modal-acciones .btn-cancelar {
            background: #e5e7eb;
            color: #374151;
            border: none;
            border-radius: 8px;
            padding: 11px 18px;
            font-weight: 600;
            cursor: pointer;
        }

        .generacion-modal-acciones .btn-confirmar {
            background: #f59e0b;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 11px 20px;
            font-weight: 700;
            cursor: pointer;
        }

        .generacion-modal-acciones .btn-confirmar:hover {
            background: #d97706;
        }

        /* P7 - Navegación por días de la semana */
        .dia-nav {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px 18px;
            margin: 18px 0 8px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }

        .dia-nav-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .dia-nav-header h3 {
            margin: 0;
            font-size: 1rem;
            color: #374151;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dia-nav-buscar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .dia-nav-buscar label {
            font-size: 0.82rem;
            color: #6b7280;
            font-weight: 600;
        }

        .dia-nav-buscar input[type="date"] {
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.88rem;
        }

        .dia-nav-buscar button {
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 9px 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .dia-nav-buscar button:hover {
            background: #1d4ed8;
        }

        .dia-tiles {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 8px;
        }

        .dia-celda {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .dia-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            padding: 10px 6px;
            border-radius: 10px;
            text-decoration: none;
            border: 1px solid #e5e7eb;
            background: #f8fafc;
            color: #334155;
            font-size: 0.75rem;
            line-height: 1.2;
            text-align: center;
            transition: border-color 0.15s, background 0.15s;
            box-sizing: border-box;
        }

        .dia-tile:hover {
            border-color: #93c5fd;
            background: #eff6ff;
        }

        .dia-tile .dia-nombre {
            text-transform: uppercase;
            letter-spacing: 0.03em;
            font-weight: 700;
            color: #64748b;
            font-size: 0.68rem;
        }

        .dia-tile .dia-numero {
            font-size: 1.1rem;
            font-weight: 800;
        }

        .dia-tile .dia-estado {
            font-size: 0.66rem;
            font-weight: 700;
        }

        .dia-tile.activo {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.18);
            background: #eff6ff;
        }

        .dia-tile.con-informe .dia-estado {
            color: #047857;
        }

        .dia-tile.pendiente {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .dia-tile.pendiente .dia-estado {
            color: #b45309;
        }

        .dia-tile.sin-asistencia {
            background: #fff7ed;
            border-color: #fdba74;
        }

        .dia-tile.sin-asistencia .dia-estado {
            color: #c2410c;
        }

        .dia-tile.futuro,
        .dia-tile.fuera-rango {
            opacity: 0.55;
        }

        .dia-tile.futuro:hover,
        .dia-tile.fuera-rango:hover {
            border-color: #e5e7eb;
            background: #f8fafc;
        }

        .dia-tile.futuro {
            cursor: default;
        }

        .dia-editar {
            font-size: 0.68rem;
            font-weight: 700;
            color: #b45309;
            text-decoration: none;
            text-align: center;
        }

        .dia-editar:hover {
            text-decoration: underline;
        }

        .dia-nav-semana {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }

        .dia-nav-semana a {
            font-size: 0.8rem;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
        }

        .dia-nav-semana a:hover {
            text-decoration: underline;
        }

        .dia-nav-semana span {
            font-size: 0.8rem;
            color: #cbd5e1;
        }

        .dia-nav-aviso {
            margin: 8px 0 0;
            font-size: 0.78rem;
            color: #64748b;
        }

        .dia-nav-aviso a {
            color: #2563eb;
            font-weight: 600;
        }

        /* Columna de estado: bloque de estado + acceso al informe semanal */
        .content .estado-bloque {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .content .btn-ir-semanal {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #fc7f00;
            color: #fff;
            font-weight: 700;
            font-size: 0.92rem;
            padding: 11px 16px;
            border-radius: 8px;
            text-decoration: none;
            transition: background 0.15s;
        }

        .content .btn-ir-semanal:hover {
            background: #e67300;
        }

        @media (max-width: 720px) {
            .dia-tiles {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        @media (max-width: 420px) {
            .dia-tiles {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130b">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content">
            <?php if ($debeMarcarAsistencia): ?>
                <div class="top-navigation-reports" style="margin-bottom: 20px;">
                    <div style="margin-bottom: 0;">
                        <a href="<?= BASE_PATH ?>index.php?uri=asistencia/marcarAsistencia"
                            class="btn-attendance">
                            <span>⏱️</span> Ir a marcar asistencia
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <h2>Informe Diario -
                <?= htmlspecialchars(FechaHelper::conDiaSemana($fechaVista)) ?>
                <a class="help-context-link"
                    href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=informe-diario"
                    title="Ver la guía del Informe Diario">? Ayuda</a>
            </h2>
            <p class="report-hub-project"><?= htmlspecialchars($proyectoContexto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></p>

            <?php if (!$tieneInforme): ?>
                <?= $navDiasHtml ?>
            <?php endif; ?>

            <?php if (isset($_GET['generacion_ok'])): ?>
                <div class="aia-alert aia-alert-success" style="margin:16px 0;">
                    <?= htmlspecialchars((string) $_GET['generacion_ok']) ?>
                </div>
            <?php elseif (isset($_GET['generacion_error'])): ?>
                <div class="aia-alert aia-alert-danger" style="margin:16px 0;">
                    <?= htmlspecialchars((string) $_GET['generacion_error']) ?>
                </div>
            <?php endif; ?>

            <?php if ($debeMarcarAsistencia): ?>
                <div class="alert alert-info"
                    style="margin: 20px 0; background: #fff7ed; border-color: #fdba74; color: #9a3412; display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 1.5rem;">⚠️</span>
                    <div>
                        <?php if ($diaSemanaVista >= 6): ?>
                            <strong>Fin de semana:</strong> si laboró hoy, marque su asistencia para habilitar el informe.
                            Si no trabajó, no es necesario generar el informe de este día.
                        <?php else: ?>
                            <strong>Atención:</strong> Debe marcar su asistencia de hoy para poder generar el informe.
                            <br>
                            <small>Si desea ver informes de otros días, selecciónelos en la lista de días.</small>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$fechaEnRangoProyecto && !$tieneInforme): ?>
                <div class="aia-alert aia-alert-info" style="margin:16px 0;">
                    <?= htmlspecialchars($validacionRangoProyecto['mensaje'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($tieneInforme): ?>
            <div class="revision-layout revision-layout-3">
                <div class="revision-nav"><?= $navDiasHtml ?></div>

                <div class="revision-main">
                    <?php if ($generadoSinAsistencia): ?>
                        <div class="sin-asistencia-banner">
                            <strong>Informe generado sin asistencia.</strong>
                            Este día no tiene marcación de asistencia.
                            <?php if (!empty($data['fecha_generacion'])): ?>
                                Generado el <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $data['fecha_generacion']))) ?>
                                <?php if (!empty($data['generador_nombre'])): ?>
                                    por <strong><?= htmlspecialchars((string) $data['generador_nombre']) ?></strong>
                                <?php endif; ?>.
                            <?php endif; ?>
                            <?php if (!empty($data['motivo_generacion'])): ?>
                                <br><span>Motivo: <?= htmlspecialchars((string) $data['motivo_generacion']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" enctype="multipart/form-data" id="form-informe">
                        <input type="hidden" name="informe_id" value="<?= htmlspecialchars($data['id_informe'] ?? '') ?>">
                        <input type="hidden" name="fecha_target" value="<?= htmlspecialchars($_GET['fecha'] ?? '') ?>">
                        <input type="hidden" name="id_proyecto" value="<?= $idProyectoContexto ?>">

                        <div class="informe-documento">
                            <?php require __DIR__ . '/_editorInformeDiario.php'; ?>
                        </div>

                        <hr style="margin:20px 0;">

                        <?php if ($esEditable): ?>
                            <div class="actions">
                                <input type="hidden" name="comentario_version" id="comentario_version" value="">
                                <button type="submit" name="accion" value="borrador" class="btn-save">Guardar Borrador</button>
                                <button type="submit" name="accion" value="guardar_version" class="btn-version">Guardar
                                    versión</button>
                                <button type="submit" name="accion" value="enviar" class="btn-send"
                                    onclick="return confirm('¿Desea enviar el informe? Ya no podrá editarlo.')"><?= in_array($data['estado_informe'] ?? '', ['Observado', 'En Correccion'], true)
                                        ? 'Enviar corrección'
                                        : 'Presentar Informe' ?></button>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info" style="margin-top:20px;">
                                <?php if (!empty($data['edicion_bloqueada'])): ?>
                                    El informe supera los 30 días y ya no se puede editar ni guardar. Un revisor puede archivarlo si quedó incompleto o sin corrección.
                                <?php else: ?>
                                    El informe ya ha sido enviado, aprobado o archivado y no puede ser modificado.
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </form>

                    <div class="version-modal" id="modal-version" role="dialog" aria-modal="true"
                        aria-labelledby="modal-version-titulo">
                        <div class="version-modal-card">
                            <h3 id="modal-version-titulo">Guardar versión</h3>
                            <p>Se creará un snapshot inmutable del contenido actual del informe. Las correcciones guardadas
                                también quedan registradas como versiones nuevas.</p>
                            <label for="comentario_version_modal">Comentario (opcional)</label>
                            <textarea id="comentario_version_modal" rows="3"
                                placeholder="Ej: Versión con las observaciones atendidas"></textarea>
                            <div class="version-modal-actions">
                                <button type="button" class="btn-version-cancel" id="modal-version-cancelar">Cancelar</button>
                                <button type="button" class="btn-version" id="modal-version-confirmar">Guardar versión</button>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($_GET['version_ok'])): ?>
                        <div class="aia-alert aia-alert-success" style="margin-top:16px;">
                            Versión v<?= (int) $_GET['version_ok'] ?> guardada correctamente.
                        </div>
                    <?php elseif (isset($_GET['error'])): ?>
                        <div class="aia-alert aia-alert-danger" style="margin-top:16px;">
                            <?= htmlspecialchars((string) $_GET['error']) ?>
                        </div>
                    <?php endif; ?>
                    <!-- Los avisos de revisión (revision_ok / revision_error) se muestran
                        dentro del panel de observaciones, arriba de la tarjeta. -->
                </div> <!-- .revision-main -->

                <aside class="revision-side">
                    <?php
                    $idInforme = (int) ($data['id_informe'] ?? 0);
                    $estadoTexto = strtoupper($data['estado_informe'] ?? 'BORRADOR');
                    ?>
                    <div class="estado-bloque">
                        <div class="estado-panel">
                            <span class="estado-panel-titulo">Estado del informe</span>
                            <span class="estado-panel-valor"><?= htmlspecialchars($estadoTexto) ?></span>
                        </div>

                        <a class="btn-ir-semanal"
                            href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= htmlspecialchars($fechaVista) ?>&proyecto=<?= $idProyectoContexto ?>"
                            title="Abrir el informe semanal de esta semana">
                            🗓️ Ir a informe semanal
                        </a>
                    </div>

                    <?php
                    // Debajo del estado, las observaciones de revisión.
                    $observaciones = $data['observaciones'] ?? [];
                    $obsResumen = $data['obs_resumen'] ?? [];
                    $versiones = $data['versiones'] ?? [];
                    $modoPanel = 'redactor';
                    $estadoInforme = $data['estado_informe'] ?? 'Borrador';
                    $puedeSubsanar = in_array($estadoInforme, ['Observado', 'En Correccion', 'En Revision'], true);
                    $puedeGestionar = false;
                    $destino = 'diario';
                    $fechaDestino = $data['fecha_informe'] ?? date('Y-m-d');
                    require __DIR__ . '/_observacionesInforme.php';

                    // Debajo, las versiones guardadas.
                    $versionActual = $data['version_actual'] ?? 1;
                    require __DIR__ . '/_versionesInforme.php';
                    ?>
                </aside> <!-- .revision-side -->
            </div> <!-- .revision-layout -->
            <?php endif; // $tieneInforme ?>

            <?php if ($puedeGenerarDesdeAsistencia): ?>
                <div class="sin-asistencia-card" style="border-left-color:#2563eb;">
                    <h3 style="color:#1d4ed8;">📄 Asistencia registrada sin informe</h3>
                    <p>
                        El <strong><?= htmlspecialchars(FechaHelper::conDiaSemana($fechaVista)) ?></strong> tiene asistencia
                        marcada, pero aún no existe el informe diario.
                    </p>
                    <p>
                        Los fines de semana el informe no se crea automáticamente. Genérelo solo si corresponde a una
                        jornada laboral de ese día.
                    </p>
                    <form method="POST" action="<?= BASE_PATH ?>index.php?uri=informes/generarDesdeAsistencia"
                        onsubmit="return confirm('¿Generar el informe diario de este día?');">
                        <input type="hidden" name="id_usuario" value="<?= (int) $id_usuario ?>">
                        <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaVista) ?>">
                        <input type="hidden" name="id_proyecto" value="<?= $idProyectoContexto ?>">
                        <button type="submit" class="btn-generar-sin-asistencia" style="background:#2563eb;">
                            Generar informe de este día
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($puedeGenerarSinAsistencia): ?>
                <div class="sin-asistencia-card">
                    <h3>📄 Sin informe para este día</h3>
                    <p>
                        No se registró asistencia ni existe un informe diario para el
                        <strong><?= htmlspecialchars(FechaHelper::conDiaSemana($fechaVista)) ?></strong>.
                    </p>
                    <p>
                        Si el colaborador realizó labores sin marcación, puede generar el informe indicando el proyecto
                        y el motivo. Quedará registrado quién lo generó y por qué.
                    </p>
                    <button type="button" class="btn-generar-sin-asistencia" id="btn-abrir-generacion">
                        Generar informe de este día
                    </button>
                </div>

                <div class="generacion-modal" id="modal-generacion" role="dialog" aria-modal="true"
                    aria-labelledby="modal-generacion-titulo">
                    <form class="generacion-modal-card" method="POST"
                        action="<?= BASE_PATH ?>index.php?uri=informes/generarSinAsistencia" id="form-generacion">
                        <h3 id="modal-generacion-titulo">Generar informe sin asistencia</h3>
                        <p style="margin:0; color:#6b7280; font-size:0.9rem;">
                            Se creará un informe en borrador para la fecha indicada. Luego podrá completar su contenido.
                        </p>

                        <input type="hidden" name="id_usuario" value="<?= (int) $id_usuario ?>">

                        <label for="generacion-fecha">Fecha del informe</label>
                        <input type="date" id="generacion-fecha" name="fecha"
                            value="<?= htmlspecialchars($fechaVista) ?>"
                            min="<?= htmlspecialchars($fechaMinimaGeneracion) ?>"
                            max="<?= htmlspecialchars($fechaMaximaGeneracion) ?>" required>

                        <label for="generacion-proyecto-buscar">Buscar proyecto</label>
                        <input type="search" id="generacion-proyecto-buscar"
                            placeholder="Escriba el nombre del proyecto u obra" autocomplete="off">
                        <small class="generacion-ayuda" id="generacion-proyecto-ayuda">
                            El proyecto del usuario aparece seleccionado por defecto.
                        </small>

                        <label for="generacion-proyecto">Proyecto / Obra</label>
                        <select id="generacion-proyecto" name="id_proyecto" required>
                            <option value="">Seleccione un proyecto...</option>
                            <?php foreach ($proyectosGeneracion as $proyecto): ?>
                                <option value="<?= (int) $proyecto['id_proyecto'] ?>"
                                    <?= (int) $proyecto['id_proyecto'] === $proyectoPorDefecto ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $proyecto['nombre_proyecto']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="generacion-motivo">Motivo o sustento</label>
                        <textarea id="generacion-motivo" name="motivo" minlength="10" maxlength="1000" required
                            placeholder="Ej: El colaborador realizó labores en obra sin registrar asistencia por falla del aplicativo."></textarea>
                        <small style="color:#6b7280; font-size:0.8rem;">
                            Mínimo 10 caracteres. El motivo queda registrado en la auditoría del informe.
                        </small>

                        <div class="generacion-modal-acciones">
                            <button type="button" class="btn-cancelar" id="generacion-cancelar">Cancelar</button>
                            <button type="submit" class="btn-confirmar">Generar informe</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($fechaFueraDeRango): ?>
                <div class="sin-asistencia-card" style="border-left-color:#dc2626;">
                    <h3 style="color:#991b1b;">📄 Sin informe para este día</h3>
                    <p>
                        La fecha <strong><?= htmlspecialchars(FechaHelper::conDiaSemana($fechaVista)) ?></strong>
                        no se puede usar para generar el informe.
                    </p>
                    <?php if (!$fechaEnRangoProyecto): ?>
                        <p><?= htmlspecialchars($validacionRangoProyecto['mensaje'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php else: ?>
                        <p>Solo se permiten informes de los últimos <strong><?= (int) $diasGeneracion ?> días</strong> y no se admiten fechas futuras.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        // ------------------------------------------------------------------
        // P7 - GENERACIÓN DE INFORMES DE DÍAS SIN ASISTENCIA
        // ------------------------------------------------------------------
        (function () {
            const btnAbrir = document.getElementById('btn-abrir-generacion');
            const modal = document.getElementById('modal-generacion');
            const form = document.getElementById('form-generacion');
            if (!btnAbrir || !modal || !form) return;

            const btnCancelar = document.getElementById('generacion-cancelar');
            const inputFecha = document.getElementById('generacion-fecha');
            const inputMotivo = document.getElementById('generacion-motivo');
            const inputBuscarProyecto = document.getElementById('generacion-proyecto-buscar');
            const selectProyecto = document.getElementById('generacion-proyecto');
            const ayudaProyecto = document.getElementById('generacion-proyecto-ayuda');
            const DIAS_MAXIMOS = <?= (int) $diasGeneracion ?>;

            if (inputBuscarProyecto && selectProyecto) {
                const opcionesProyecto = Array.from(selectProyecto.options);
                const normalizarTexto = function (texto) {
                    return String(texto || '')
                        .toLowerCase()
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '');
                };

                inputBuscarProyecto.addEventListener('input', function () {
                    const termino = normalizarTexto(inputBuscarProyecto.value.trim());
                    let visibles = 0;

                    opcionesProyecto.forEach(function (opcion) {
                        if (opcion.value === '') return;
                        const coincide = termino === '' ||
                            normalizarTexto(opcion.textContent).includes(termino);
                        opcion.hidden = !coincide;
                        if (coincide) visibles++;
                    });

                    if (visibles === 0) {
                        if (ayudaProyecto) ayudaProyecto.textContent = 'No se encontraron proyectos con ese nombre.';
                        return;
                    }

                    if (ayudaProyecto) {
                        ayudaProyecto.textContent = 'El proyecto del usuario aparece seleccionado por defecto.';
                    }

                    const seleccionActual = selectProyecto.selectedOptions[0];
                    if (!seleccionActual || seleccionActual.hidden) {
                        const primeraVisible = opcionesProyecto.find(function (opcion) {
                            return opcion.value !== '' && !opcion.hidden;
                        });
                        if (primeraVisible) selectProyecto.value = primeraVisible.value;
                    }
                });
            }

            function abrirModal() {
                modal.classList.add('abierto');
                if (inputMotivo) inputMotivo.focus();
            }

            function cerrarModal() {
                modal.classList.remove('abierto');
            }

            btnAbrir.addEventListener('click', abrirModal);
            if (btnCancelar) btnCancelar.addEventListener('click', cerrarModal);
            modal.addEventListener('click', function (event) {
                if (event.target === modal) cerrarModal();
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal.classList.contains('abierto')) cerrarModal();
            });

            form.addEventListener('submit', function (event) {
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);

                const valor = inputFecha ? inputFecha.value : '';
                const partes = valor.split('-').map(Number);
                const seleccion = new Date(partes[0], (partes[1] || 1) - 1, partes[2] || 1);

                if (!valor || isNaN(seleccion.getTime())) {
                    event.preventDefault();
                    alert('Indique una fecha válida para el informe.');
                    return;
                }
                if (seleccion > hoy) {
                    event.preventDefault();
                    alert('No se pueden generar informes con fechas futuras.');
                    return;
                }

                const minimo = new Date(hoy.getTime());
                minimo.setDate(minimo.getDate() - DIAS_MAXIMOS);
                if (seleccion < minimo) {
                    event.preventDefault();
                    alert('Solo se permite generar informes de los últimos ' + DIAS_MAXIMOS + ' días.');
                    return;
                }

                if (inputMotivo && inputMotivo.value.trim().length < 10) {
                    event.preventDefault();
                    alert('El motivo debe tener al menos 10 caracteres.');
                    inputMotivo.focus();
                    return;
                }

                if (!confirm('¿Generar el informe sin asistencia para esta fecha?')) {
                    event.preventDefault();
                }
            });
        })();
    </script>

    <?php if ($esEditable): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const form = document.getElementById('form-informe');
                if (!form) return;

                const btnVersion = form.querySelector('button[value="guardar_version"]');
                const modal = document.getElementById('modal-version');
                const modalTexto = document.getElementById('comentario_version_modal');
                const hiddenComentario = document.getElementById('comentario_version');
                let versionConfirmada = false;

                function abrirModalVersion() {
                    if (!modal) return;
                    modal.classList.add('is-open');
                    if (modalTexto) {
                        modalTexto.value = hiddenComentario ? hiddenComentario.value : '';
                        modalTexto.focus();
                    }
                }

                function cerrarModalVersion() {
                    if (modal) modal.classList.remove('is-open');
                }

                if (btnVersion) {
                    btnVersion.addEventListener('click', function (event) {
                        event.preventDefault();
                        abrirModalVersion();
                    });
                }

                const btnCancelar = document.getElementById('modal-version-cancelar');
                if (btnCancelar) btnCancelar.addEventListener('click', cerrarModalVersion);

                const btnConfirmar = document.getElementById('modal-version-confirmar');
                if (btnConfirmar) {
                    btnConfirmar.addEventListener('click', function () {
                        if (hiddenComentario) hiddenComentario.value = modalTexto ? modalTexto.value : '';
                        cerrarModalVersion();
                        versionConfirmada = true;
                        form.requestSubmit(btnVersion);
                    });
                }

                if (modal) {
                    modal.addEventListener('click', function (event) {
                        if (event.target === modal) cerrarModalVersion();
                    });
                }

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') cerrarModalVersion();
                });

                form.addEventListener('submit', function (event) {
                    if (window.tinymce) {
                        tinymce.triggerSave();
                    }

                    const submitter = event.submitter || document.activeElement;
                    if (submitter && submitter.value === 'guardar_version' && !versionConfirmada) {
                        event.preventDefault();
                        abrirModalVersion();
                        return;
                    }
                    versionConfirmada = false;
                });
            });
        </script>
    <?php endif; ?>
</body>

</html>
