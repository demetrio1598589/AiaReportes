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
$controller = new InformeController();
$contextoProyecto = app_resolver_proyecto_informe(
    (int) $usuario['id_usuario'],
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
$idProyectoContexto = (int) $contextoProyecto['proyecto']['id_proyecto'];
if (!app_puede_redactar_informe_en_proyecto($idProyectoContexto, (string) ($_SESSION['user_role'] ?? ''))) {
    http_response_code(403);
    exit('Gerencia y administración solo pueden redactar informes en la sede central.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->guardarSemanal($_POST);
}

$fecha_req = $_GET['fecha'] ?? null;
$ventana_req = $_GET['ventana'] ?? null;
$data = $controller->gestionarInformeSemanal($usuario['id_usuario'], $fecha_req, $ventana_req, $idProyectoContexto);

$informe = $data['informe'];
$esEditable = $data['es_editable'];
$esPracticante = strtolower((string) ($usuario['nombre_rol'] ?? ($_SESSION['user_role'] ?? ''))) === 'practicante';
$tituloGuardado = trim((string) ($data['titulo'] ?? ''));

// Formatear fechas para el título
$fechaInicio = FechaHelper::formatoCortoConDia($data['rango']['inicio']);
$fechaFin = FechaHelper::formatoCortoConDia($data['rango']['fin']);
$semanasNav = $data['semanas'] ?? [];
$lunesActualNav = date('Y-m-d', strtotime('monday this week', strtotime(date('Y-m-d'))));
$tieneInforme = !empty($informe);
$tieneDiarios = !empty($data['informes_diarios']);
$fechaDiarioDestino = $data['rango']['inicio'];
if ($tieneDiarios) {
    $fechaDiarioDestino = $data['informes_diarios'][count($data['informes_diarios']) - 1]['fecha_informe'];
} elseif ($data['rango']['inicio'] <= date('Y-m-d') && $data['rango']['fin'] >= date('Y-m-d')) {
    $fechaDiarioDestino = date('Y-m-d');
}
$urlInformeDiario = BASE_PATH . 'index.php?uri=informes/informeDiario&fecha=' . urlencode($fechaDiarioDestino)
    . '&proyecto=' . $idProyectoContexto;

// La navegación por semanas es una columna más del informe, por eso se prepara antes.
ob_start();
?>
<div class="semana-nav">
    <div class="semana-nav-header">
        <h3><span>📅</span> Semanas con informes
            <small>(<?= count($semanasNav) ?> <?= count($semanasNav) === 1 ? 'semana' : 'semanas' ?>)</small></h3>
        <form method="GET" class="semana-nav-buscar">
            <input type="hidden" name="uri" value="informes/informeSemanal">
            <input type="hidden" name="proyecto" value="<?= $idProyectoContexto ?>">
            <label for="semana-nav-fecha">Buscar otra semana</label>
            <input type="date" id="semana-nav-fecha" name="fecha"
                value="<?= htmlspecialchars($data['rango']['inicio']) ?>" max="<?= date('Y-m-d') ?>"
                required>
            <button type="submit">Ir</button>
        </form>
    </div>

    <div class="semana-tiles">
        <?php foreach ($semanasNav as $semana): ?>
            <a class="semana-tile <?= htmlspecialchars($semana['clase']) ?> <?= $semana['actual'] ? 'activo' : '' ?>"
                href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= htmlspecialchars($semana['inicio']) ?>&ventana=<?= htmlspecialchars($data['ventana']) ?>&proyecto=<?= $idProyectoContexto ?>"
                title="Semana <?= (int) $semana['numero'] ?>: <?= htmlspecialchars($semana['estado']) ?>">
                <span class="semana-etiqueta">Sem <?= (int) $semana['numero'] ?></span>
                <span class="semana-rango"><?= htmlspecialchars($semana['rango']) ?></span>
                <span class="semana-estado"><?= htmlspecialchars($semana['estado']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="semana-nav-links">
        <?php if (!empty($data['semanas_anterior'])): ?>
            <a href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= htmlspecialchars($data['fecha_anterior']) ?>&ventana=<?= htmlspecialchars($data['semanas_anterior']) ?>&proyecto=<?= $idProyectoContexto ?>">
                ‹ 4 semanas anteriores
            </a>
        <?php else: ?>
            <span>‹ 4 semanas anteriores</span>
        <?php endif; ?>

        <?php if ($data['rango']['inicio'] !== $lunesActualNav): ?>
            <a class="semana-nav-hoy"
                href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= date('Y-m-d') ?>&proyecto=<?= $idProyectoContexto ?>"
                title="Volver a la semana actual">
                ↺ Semana actual
            </a>
        <?php endif; ?>

        <?php if (!empty($data['semanas_siguiente'])): ?>
            <a href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= htmlspecialchars($data['fecha_siguiente']) ?>&ventana=<?= htmlspecialchars($data['semanas_siguiente']) ?>&proyecto=<?= $idProyectoContexto ?>">
                4 semanas siguientes ›
            </a>
        <?php else: ?>
            <span>4 semanas siguientes ›</span>
        <?php endif; ?>
    </div>
</div>
<?php
$navSemanasHtml = ob_get_clean();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Informe Semanal | AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        :root {
            --primary-blue: #0056b3;
            --accent-orange: #fc7f00;
            --bg-gray: #f4f7f6;
            --text-dark: #2d3748;
            --text-muted: #718096;
            --border-color: #e2e8f0;
        }

        .card-informe-wrapper {
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 0;
        }

        .unified-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .report-header-banner {
            background: linear-gradient(135deg, #0056b3 0%, #003d7a 100%);
            color: white;
            padding: 32px 30px;
            text-align: center;
        }

        .report-header-banner .banner-proyecto {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            overflow-wrap: anywhere;
        }

        .report-header-banner .period {
            margin-top: 8px;
            font-size: 1.05rem;
            opacity: 0.9;
        }

        .form-body {
            padding: 40px;
        }

        .section-container {
            margin-bottom: 40px;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 30px;
        }

        .section-container:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--primary-blue);
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title::before {
            content: "";
            display: inline-block;
            width: 4px;
            height: 24px;
            background: var(--primary-blue);
            border-radius: 2px;
        }

        .toggle-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            padding: 6px 12px;
            background: #f8fafc;
            border-radius: 20px;
            border: 1px solid #cbd5e0;
            transition: all 0.2s;
        }

        .toggle-label:hover {
            background: #edf2f7;
        }

        .toggle-label input {
            cursor: pointer;
        }

        .content-area {
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .hidden-section {
            display: none;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
            background: #fcfcfc;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0, 86, 179, 0.1);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        /* Dynamic Points List */
        .points-list {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }

        .point-item {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }

        .point-input {
            flex: 1;
        }

        .btn-remove {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.2s;
        }

        .btn-remove:hover {
            background: #fecaca;
        }

        .btn-add {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px dashed #bbf7d0;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 5px;
        }

        .btn-add:hover {
            background: #dcfce7;
        }

        /* Secciones del editor semanal */
        .seccion-fija {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #16a34a;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            padding: 5px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .seccion-check {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
            background: #f8fafc;
            border: 1px solid #cbd5e0;
            padding: 6px 12px;
            border-radius: 20px;
            cursor: pointer;
            white-space: nowrap;
        }

        .seccion-check input {
            cursor: pointer;
        }

        .seccion-editor {
            transition: opacity 0.2s ease, background 0.2s ease;
        }

        .seccion-no-incluida {
            opacity: 0.55;
            background: #f8fafc;
            border-radius: 8px;
            padding-left: 14px;
            padding-right: 14px;
        }

        .seccion-no-incluida .section-title {
            color: #94a3b8;
        }

        /* Secciones colapsables (recomendaciones y lecciones) */
        .seccion-colapsable .section-title {
            color: #64748b;
        }

        .seccion-colapsable.seccion-incluida .section-title {
            color: var(--primary-blue);
        }

        .seccion-cuerpo {
            overflow: hidden;
        }

        .seccion-colapsada .seccion-cuerpo {
            max-height: 0;
            opacity: 0;
            pointer-events: none;
        }

        .seccion-info {
            font-size: 0.78rem;
            font-weight: 700;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 5px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .dia-aviso {
            background: #fff5f5;
            border: 1px solid #feb2b2;
            color: #c53030;
            padding: 15px;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .dia-contenido {
            padding: 20px;
        }

        .dia-vacio {
            padding: 16px 20px;
            color: #64748b;
            font-size: 0.9rem;
        }

        .dia-estado {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #1d4ed8;
            background: #dbeafe;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .titulo-final {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--text-dark);
            padding: 14px 16px;
            border: 1px dashed #cbd5e0;
            border-radius: 8px;
            background: #fff;
        }

        /* Activities Section */
        .dia-card {
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .dia-card-header {
            background: #f8fafc;
            padding: 12px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            color: #4a5568;
        }

        .actividades-grid {
            padding: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .actividad-item {
            border-left: 4px solid var(--accent-orange);
            background: #fff;
            padding: 15px;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
        }

        .actividad-item h4 {
            margin: 0 0 10px 0;
            color: var(--text-dark);
            font-size: 1rem;
        }

        .actividad-item p {
            margin: 0;
            font-size: 0.95rem;
            line-height: 1.5;
            color: #4a5568;
        }

        .fotos-strip {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .foto-thumb {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #ddd;
            cursor: pointer;
            flex-shrink: 0;
        }

        /* Actions Footer */
        .card-actions {
            background: #f8fafc;
            padding: 30px 40px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid var(--border-color);
        }

        .btn-pill {
            padding: 12px 24px;
            border-radius: 30px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: none;
            font-size: 0.95rem;
        }

        .btn-draft {
            background: #e2e8f0;
            color: #475569;
        }

        .btn-draft:hover { background: #cbd5e0; }

        .btn-primary {
            background: var(--primary-blue);
            color: white;
        }

        .btn-primary:hover { background: #004494; }

        .btn-orange {
            background: var(--accent-orange);
            color: white;
        }

        .btn-orange:hover { background: #e67300; }

        .btn-orange:disabled {
            background: #fdba74;
            cursor: not-allowed;
        }

        /* Navegador de semanas: 4 semanas = 30 días de edición */
        .semana-nav {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px 18px;
            margin: 18px 0 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }

        .semana-nav-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .semana-nav-header h3 {
            margin: 0;
            font-size: 1rem;
            color: #374151;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .semana-nav-header h3 small {
            font-size: 0.78rem;
            font-weight: 600;
            color: #6b7280;
        }

        .semana-nav-buscar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .semana-nav-buscar label {
            font-size: 0.82rem;
            color: #6b7280;
            font-weight: 600;
        }

        .semana-nav-buscar input[type="date"] {
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.88rem;
        }

        .semana-nav-buscar button {
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 9px 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .semana-nav-buscar button:hover {
            background: #1d4ed8;
        }

        .semana-tiles {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .semana-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            padding: 12px 8px;
            border-radius: 10px;
            text-decoration: none;
            border: 1px solid #e5e7eb;
            background: #f8fafc;
            color: #334155;
            text-align: center;
            transition: border-color 0.15s, background 0.15s;
        }

        .semana-tile:hover {
            border-color: #93c5fd;
            background: #eff6ff;
        }

        .semana-tile .semana-etiqueta {
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748b;
        }

        .semana-tile .semana-rango {
            font-size: 0.9rem;
            font-weight: 700;
        }

        .semana-tile .semana-estado {
            font-size: 0.7rem;
            font-weight: 700;
        }

        .semana-tile.activo {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.18);
            background: #eff6ff;
        }

        .semana-tile.con-informe .semana-estado {
            color: #047857;
        }

        .semana-tile.sin-informe {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .semana-tile.sin-informe .semana-estado {
            color: #b45309;
        }

        .semana-tile.por-generar {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .semana-tile.por-generar .semana-estado {
            color: #b45309;
        }

        .semana-tile.sin-actividad {
            background: #f1f5f9;
            border-color: #e2e8f0;
        }

        .semana-tile.sin-actividad .semana-estado {
            color: #94a3b8;
        }

        .semana-nav-links {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }

        .semana-nav-links a {
            font-size: 0.8rem;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
        }

        .semana-nav-links a:hover {
            text-decoration: underline;
        }

        .semana-nav-links a.semana-nav-hoy {
            color: #047857;
        }

        .semana-nav-links span {
            font-size: 0.8rem;
            color: #cbd5e1;
        }

        /* Título al inicio del informe */
        .titulo-informe-seccion .form-control {
            font-weight: 700;
        }

        /* Acceso al informe diario desde el panel lateral */
        .btn-ir-diario {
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
            margin-top: 10px;
            transition: background 0.15s;
        }

        .btn-ir-diario:hover {
            background: #e67300;
        }

        /* Estado vacío: semana sin informe o sin actividad */
        .estado-vacio {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 10px;
            padding: 42px 28px;
        }

        .estado-vacio .estado-vacio-icono {
            font-size: 2.4rem;
            line-height: 1;
        }

        .estado-vacio h3 {
            margin: 0;
            font-size: 1.2rem;
            color: var(--text-dark);
        }

        .estado-vacio p {
            margin: 0;
            max-width: 560px;
            color: var(--text-muted);
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .estado-vacio .btn-pill {
            margin-top: 8px;
        }

        .estado-vacio-lista {
            list-style: none;
            padding: 0;
            margin: 6px 0 0;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
        }

        .estado-vacio-lista li {
            font-size: 0.8rem;
            font-weight: 700;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            padding: 5px 12px;
        }

        @media (max-width: 1100px) {
            .semana-tiles {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .form-body {
                padding: 24px 18px;
            }

            .report-header-banner {
                padding: 28px 18px;
            }

            .report-header-banner .banner-proyecto {
                font-size: 1.2rem;
            }

            .card-actions {
                padding: 20px 18px;
            }
        }

        @media (max-width: 420px) {
            .semana-tiles {
                grid-template-columns: 1fr;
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
            <div class="card-informe-wrapper">
                <h2>Informe Semanal - <?= htmlspecialchars($fechaInicio) ?> al <?= htmlspecialchars($fechaFin) ?>
                    <a class="help-context-link"
                        href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=informe-semanal"
                        title="Ver la guía del Informe Semanal">? Ayuda</a>
                </h2>
                <p class="report-hub-project"><?= htmlspecialchars($data['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></p>

                <?php if (isset($_GET['success'])): ?>
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
                        ✓ <?= $_GET['success'] === 'saved' ? 'Borrador guardado correctamente.' : 'Informe entregado con éxito.' ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div style="background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
                        ⚠ Error al guardar: <?= htmlspecialchars($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <div class="revision-layout revision-layout-3">
                    <div class="revision-nav"><?= $navSemanasHtml ?></div>

                    <div class="revision-main">
                <?php if ($tieneInforme): ?>
                <form action="" method="POST" id="mainForm">
                    <input type="hidden" name="id_informe" value="<?= $informe['id_informe'] ?? '' ?>">
                    <input type="hidden" name="fecha_target" value="<?= htmlspecialchars($_GET['fecha'] ?? $data['rango']['inicio']) ?>">
                    <input type="hidden" name="ventana" value="<?= htmlspecialchars($data['ventana'] ?? '') ?>">
                    <input type="hidden" name="id_proyecto" value="<?= $idProyectoContexto ?>">

                    <div class="unified-card">
                        <div class="report-header-banner">
                            <?php if (!empty($data['proyecto']['nombre'])): ?>
                                <div class="banner-proyecto">Proyecto: <?= htmlspecialchars($data['proyecto']['nombre']) ?></div>
                            <?php endif; ?>
                            <div class="period">Periodo: <?= $fechaInicio ?> al <?= $fechaFin ?></div>
                        </div>

                        <div class="form-body">
                            <!-- Título al inicio del informe -->
                            <div class="section-container seccion-editor titulo-informe-seccion">
                                <div class="section-header">
                                    <span class="section-title">Título del informe</span>
                                    <span class="seccion-fija">Se muestra al inicio</span>
                                </div>
                                <?php if ($esEditable): ?>
                                    <input type="text" name="titulo_informe" id="titulo_informe" class="form-control"
                                        placeholder="<?= htmlspecialchars((string) ($data['titulo_sugerido'] ?? 'INFORME SEMANAL XX - SUPERVISIÓN DE PROYECTO XX')) ?>"
                                        value="<?= htmlspecialchars($tituloGuardado) ?>">
                                <?php elseif ($tituloGuardado !== ''): ?>
                                    <div class="titulo-final"><?= htmlspecialchars($tituloGuardado) ?></div>
                                <?php else: ?>
                                    <div class="titulo-final" style="color: #94a3b8; font-weight: 500;">Sin título definido</div>
                                <?php endif; ?>
                            </div>

                            <?php
                            $secciones = $data['secciones'] ?? [];
                            $incluir = $data['incluir'] ?? [];
                            $informesDiarios = $data['informes_diarios'] ?? [];
                            $actividadesPorFecha = [];
                            foreach (($data['actividades'] ?? []) as $actividad) {
                                $actividadesPorFecha[$actividad['fecha_informe']][] = $actividad;
                            }

                            // Los objetivos específicos solo se conservan en informes
                            // anteriores a la implementación del nuevo orden.
                            $objetivosEspecificosLegacy = trim((string) ($secciones['objetivos_especificos'] ?? '')) !== ''
                                || (!empty($informe) && !empty($incluir['objetivos_especificos']));

                            $conclusionesTexto = trim((string) ($secciones['conclusiones'] ?? ''));
                            $mostrarConclusiones = $esEditable || $conclusionesTexto !== '' || !empty($incluir['conclusiones']);

                            $incluirRecomendaciones = !empty($incluir['recomendaciones']);
                            $textoRecomendaciones = trim((string) ($secciones['recomendaciones'] ?? ''));
                            $mostrarRecomendaciones = $esEditable || $incluirRecomendaciones || $textoRecomendaciones !== '';

                            $incluirLecciones = !empty($incluir['lecciones_aprendidas']);
                            $textoLecciones = trim((string) ($secciones['lecciones_aprendidas'] ?? ''));
                            ?>

                            <!-- Introducción (siempre incluida) -->
                            <div class="section-container seccion-editor">
                                <div class="section-header">
                                    <span class="section-title">Introducción</span>
                                    <span class="seccion-fija">Siempre incluida</span>
                                </div>
                                <p class="informe-editor-help">Presente de forma general el trabajo realizado durante la semana.</p>
                                <?php if ($esEditable): ?>
                                    <textarea class="section-editor" name="introduccion_html" id="introduccion_html"
                                        rows="6"><?= htmlspecialchars($secciones['introduccion'] ?? '') ?></textarea>
                                <?php else: ?>
                                    <div class="informe-html"><?= $secciones['introduccion'] ?? '' ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Objetivos generales (siempre incluidos) -->
                            <div class="section-container seccion-editor">
                                <div class="section-header">
                                    <span class="section-title">Objetivos generales</span>
                                    <span class="seccion-fija">Siempre incluidos</span>
                                </div>
                                <p class="informe-editor-help">Describa el objetivo general del periodo. Puede usar listas para varios puntos.</p>
                                <?php if ($esEditable): ?>
                                    <textarea class="section-editor" name="objetivos_generales_html" id="objetivos_generales_html"
                                        rows="6"><?= htmlspecialchars($secciones['objetivos_generales'] ?? '') ?></textarea>
                                <?php else: ?>
                                    <div class="informe-html"><?= $secciones['objetivos_generales'] ?? '' ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Objetivos específicos: solo informes anteriores -->
                            <?php if ($objetivosEspecificosLegacy): ?>
                                <div class="section-container seccion-editor" data-seccion="objetivos_especificos">
                                    <div class="section-header">
                                        <span class="section-title">Objetivos específicos</span>
                                        <span class="seccion-fija">Sección anterior</span>
                                    </div>
                                    <p class="informe-editor-help">
                                        Esta sección se conserva solo en informes anteriores a la implementación. Ya no se
                                        solicita en los informes nuevos.
                                    </p>
                                    <?php if ($esEditable): ?>
                                        <input type="hidden" name="incluir_objetivos_especificos"
                                            value="<?= !empty($incluir['objetivos_especificos']) ? '1' : '' ?>">
                                        <textarea class="section-editor" name="objetivos_especificos_html"
                                            id="objetivos_especificos_html"
                                            rows="6"><?= htmlspecialchars($secciones['objetivos_especificos'] ?? '') ?></textarea>
                                    <?php else: ?>
                                        <div class="informe-html"><?= $secciones['objetivos_especificos'] ?? '' ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Informes diarios de la semana, separados por día -->
                            <div class="section-container seccion-informes-diarios">
                                <div class="section-header">
                                    <span class="section-title">Informes diarios de la semana</span>
                                    <span class="seccion-info">
                                        <?= count($informesDiarios) ?> día<?= count($informesDiarios) === 1 ? '' : 's' ?>
                                    </span>
                                </div>
                                <p class="informe-editor-help">
                                    Se cargan automáticamente desde sus informes diarios, separados por día de la semana.
                                </p>

                                <?php if (empty($informesDiarios)): ?>
                                    <div class="dia-aviso">
                                        <strong>Nota:</strong> No se han registrado informes diarios en esta semana. Complete
                                        sus informes diarios para que aparezcan aquí.
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($informesDiarios as $diario): ?>
                                        <?php
                                        $fechaDiario = $diario['fecha_informe'];
                                        $items = $actividadesPorFecha[$fechaDiario] ?? [];
                                        $contenidoDiario = trim((string) ($diario['contenido_html'] ?? ''));
                                        ?>
                                        <div class="dia-card">
                                            <div class="dia-card-header">
                                                <span>
                                                    <?= htmlspecialchars(FechaHelper::diaSemanaMayusculas($fechaDiario)) ?> -
                                                    <?= htmlspecialchars(FechaHelper::fechaCorta($fechaDiario)) ?>
                                                </span>
                                                <span class="dia-estado">
                                                    <?= htmlspecialchars((string) ($diario['estado_informe'] ?? 'Borrador')) ?>
                                                </span>
                                            </div>

                                            <?php if ($contenidoDiario !== ''): ?>
                                                <div class="dia-contenido informe-html"><?= $contenidoDiario ?></div>
                                            <?php elseif (!empty($items)): ?>
                                                <div class="actividades-grid">
                                                    <?php $countAct = 1; foreach ($items as $it): ?>
                                                        <div class="actividad-item">
                                                            <h4><?= $countAct++ ?>. <?= htmlspecialchars($it['titulo_actividad']) ?></h4>
                                                            <?php if (!empty($it['descripcion_es_html'])): ?>
                                                                <div class="informe-html"><?= $it['descripcion_actividad'] ?></div>
                                                            <?php else: ?>
                                                                <p><?= nl2br(htmlspecialchars($it['descripcion_actividad'])) ?></p>
                                                            <?php endif; ?>
                                                            <?php if (!empty($it['fotos'])): ?>
                                                                <div class="fotos-strip">
                                                                    <?php
                                                                    $fotos_arr = explode(',', $it['fotos']);
                                                                    foreach ($fotos_arr as $f):
                                                                        $f = trim($f);
                                                                        if (empty($f)) continue;
                                                                        $r = (defined('BASE_PATH') ? BASE_PATH : '') . 'public/Uploads/informes/' . $f;
                                                                    ?>
                                                                        <img src="<?= $r ?>" class="foto-thumb" onclick="openLightbox('<?= $r ?>')" loading="lazy">
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="dia-vacio">Sin contenido registrado en este informe diario.</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <!-- Conclusiones (siempre incluidas) -->
                            <?php if ($mostrarConclusiones): ?>
                                <div class="section-container seccion-editor" data-seccion="conclusiones">
                                    <div class="section-header">
                                        <span class="section-title">Conclusiones</span>
                                        <span class="seccion-fija">Siempre incluida</span>
                                    </div>
                                    <p class="informe-editor-help">Resuma los resultados y logros obtenidos durante la semana.</p>
                                    <?php if ($esEditable): ?>
                                        <textarea class="section-editor" name="conclusiones_html" id="conclusiones_html"
                                            rows="6"><?= htmlspecialchars($secciones['conclusiones'] ?? '') ?></textarea>
                                    <?php else: ?>
                                        <div class="informe-html"><?= $secciones['conclusiones'] ?? '' ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Recomendaciones (colapsada; el check habilita y expande) -->
                            <?php if ($mostrarRecomendaciones): ?>
                                <div class="section-container seccion-editor seccion-colapsable <?= ($esEditable && !$incluirRecomendaciones) ? 'seccion-colapsada' : '' ?> <?= $incluirRecomendaciones ? 'seccion-incluida' : '' ?>"
                                    data-seccion="recomendaciones">
                                    <div class="section-header">
                                        <span class="section-title">Recomendaciones</span>
                                        <?php if ($esEditable): ?>
                                            <label class="seccion-check">
                                                <input type="checkbox" name="incluir_recomendaciones" value="1"
                                                    <?= $incluirRecomendaciones ? 'checked' : '' ?>>
                                                Incluir en el informe
                                            </label>
                                        <?php else: ?>
                                            <span class="seccion-fija">Incluida</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="seccion-cuerpo">
                                        <p class="informe-editor-help">Registre las recomendaciones que considere necesarias.</p>
                                        <?php if ($esEditable): ?>
                                            <textarea class="section-editor" name="recomendaciones_html" id="recomendaciones_html"
                                                rows="6"><?= htmlspecialchars($secciones['recomendaciones'] ?? '') ?></textarea>
                                        <?php else: ?>
                                            <div class="informe-html"><?= $secciones['recomendaciones'] ?? '' ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Lecciones aprendidas: solo practicantes -->
                            <?php if ($esPracticante): ?>
                                <?php $mostrarLecciones = $esEditable || $incluirLecciones || $textoLecciones !== ''; ?>
                                <?php if ($mostrarLecciones): ?>
                                    <div class="section-container seccion-editor seccion-colapsable <?= ($esEditable && !$incluirLecciones) ? 'seccion-colapsada' : '' ?> <?= $incluirLecciones ? 'seccion-incluida' : '' ?>"
                                        data-seccion="lecciones_aprendidas">
                                        <div class="section-header">
                                            <span class="section-title">Lecciones aprendidas</span>
                                            <?php if ($esEditable): ?>
                                                <label class="seccion-check">
                                                    <input type="checkbox" name="incluir_lecciones_aprendidas" value="1"
                                                        <?= $incluirLecciones ? 'checked' : '' ?>>
                                                    Incluir en el informe
                                                </label>
                                            <?php else: ?>
                                                <span class="seccion-fija">Incluida</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="seccion-cuerpo">
                                            <p class="informe-editor-help">Anote las lecciones y aprendizajes obtenidos.</p>
                                            <?php if ($esEditable): ?>
                                                <textarea class="section-editor" name="lecciones_aprendidas_html"
                                                    id="lecciones_aprendidas_html"
                                                    rows="6"><?= htmlspecialchars($secciones['lecciones_aprendidas'] ?? '') ?></textarea>
                                            <?php else: ?>
                                                <div class="informe-html"><?= $secciones['lecciones_aprendidas'] ?? '' ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php elseif ($esEditable && $textoLecciones !== ''): ?>
                                <!-- Un usuario que no es practicante no edita lecciones: se conservan si ya existían. -->
                                <input type="hidden" name="lecciones_aprendidas_html"
                                    value="<?= htmlspecialchars($secciones['lecciones_aprendidas'] ?? '') ?>">
                                <?php if ($incluirLecciones): ?>
                                    <input type="hidden" name="incluir_lecciones_aprendidas" value="1">
                                <?php endif; ?>
                            <?php endif; ?>

                        </div> <!-- End form-body -->

                        <div class="card-actions">
                            <?php if ($esEditable): ?>
                                <input type="hidden" name="comentario_version" id="comentario_version" value="">
                                <button type="submit" name="estado" value="Borrador" class="btn-pill btn-draft">
                                    💾 Guardar Borrador
                                </button>
                                <button type="submit" name="accion" value="guardar_version" id="btn-guardar-version"
                                    class="btn-pill btn-version">
                                    🗂️ Guardar versión
                                </button>

                                <a href="?uri=informes/informeSemanalImprimir&fecha=<?= $data['rango']['inicio'] ?>&proyecto=<?= $idProyectoContexto ?>" target="_blank" class="btn-pill btn-primary" style="text-decoration: none;">
                                    🖨️ Vista Previa
                                </a>

                                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                                    <label style="font-size: 0.85rem; color: #4a5568; font-weight: 600;">
                                        <input type="checkbox" onchange="document.getElementById('btn_send').disabled = !this.checked">
                                        Confirmar datos correctos
                                    </label>
                                    <button type="submit" id="btn_send" name="estado" value="Enviado" class="btn-pill btn-orange" disabled>
                                        🚀 <?= in_array($data['informe']['estado_informe'] ?? '', ['Observado', 'En Correccion'], true)
                                            ? 'Enviar corrección'
                                            : 'Entregar Informe' ?>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; align-items: center; gap: 15px; color: #2b6cb0;">
                                    <span style="font-size: 1.5rem;">ℹ️</span>
                                    <span style="font-weight: 600;">
                                        <?php if (!empty($data['edicion_bloqueada'])): ?>
                                            Este informe supera los 30 días y ya no se puede editar ni guardar.
                                        <?php else: ?>
                                            Este informe ya fue entregado o archivado y está en modo lectura.
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <a href="?uri=informes/informeSemanalImprimir&id=<?= $informe['id_informe'] ?>" target="_blank" class="btn-pill btn-orange" style="text-decoration: none;">
                                    📄 Ver PDF / Copia
                                </a>
                            <?php endif; ?>
                        </div>
                    </div> <!-- End unified-card -->
                </form>
                <?php else: ?>
                    <div class="unified-card">
                        <div class="report-header-banner">
                            <?php if (!empty($data['proyecto']['nombre'])): ?>
                                <div class="banner-proyecto">Proyecto: <?= htmlspecialchars($data['proyecto']['nombre']) ?></div>
                            <?php endif; ?>
                            <div class="period">Periodo: <?= $fechaInicio ?> al <?= $fechaFin ?></div>
                        </div>

                        <div class="form-body">
                            <?php if (!empty($data['puede_crear'])): ?>
                                <div class="estado-vacio">
                                    <span class="estado-vacio-icono">🗓️</span>
                                    <h3>Esta semana aún no tiene informe semanal</h3>
                                    <p>
                                        Se encontraron <?= count($data['informes_diarios']) ?>
                                        informe<?= count($data['informes_diarios']) === 1 ? '' : 's' ?> diario<?= count($data['informes_diarios']) === 1 ? '' : 's' ?>
                                        en esta semana. Crea el informe semanal para consolidarlos; luego podrás completar
                                        la introducción, los objetivos, las conclusiones y las demás secciones.
                                    </p>
                                    <ul class="estado-vacio-lista">
                                        <?php foreach ($data['informes_diarios'] as $diario): ?>
                                            <li><?= htmlspecialchars(FechaHelper::diaSemanaMayusculas($diario['fecha_informe'])) ?>
                                                <?= htmlspecialchars(FechaHelper::fechaCorta($diario['fecha_informe'])) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <form action="" method="POST">
                                        <input type="hidden" name="id_informe" value="">
                                        <input type="hidden" name="fecha_target" value="<?= htmlspecialchars($data['rango']['inicio']) ?>">
                                        <input type="hidden" name="ventana" value="<?= htmlspecialchars($data['ventana'] ?? '') ?>">
                                        <input type="hidden" name="id_proyecto" value="<?= $idProyectoContexto ?>">
                                        <input type="hidden" name="estado" value="Borrador">
                                        <button type="submit" name="accion" value="crear" class="btn-pill btn-primary">
                                            ➕ Crear informe semanal
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="estado-vacio">
                                    <span class="estado-vacio-icono">ℹ️</span>
                                    <h3>No corresponde generar un informe semanal</h3>
                                    <p>
                                        <?= htmlspecialchars(
                                            (string) ($data['error_generacion'] ?: 'No hay informes diarios registrados en esta semana.'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>
                                    <a href="<?= $urlInformeDiario ?>" class="btn-pill btn-primary" style="text-decoration: none;">
                                        📝 Ir a informe diario
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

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
                        <div class="estado-bloque">
                            <div class="estado-panel">
                                <span class="estado-panel-titulo">Estado del informe</span>
                                <span class="estado-panel-valor">
                                    <?= htmlspecialchars(strtoupper((string) ($data['informe']['estado_informe'] ?? 'Sin informe'))) ?>
                                </span>
                            </div>

                            <a class="btn-ir-diario" href="<?= $urlInformeDiario ?>"
                                title="Abrir el informe diario de esta semana">
                                📝 Ir a informe diario
                            </a>
                        </div>

                        <?php if ($tieneInforme): ?>
                            <?php
                            $idInforme = (int) ($data['informe']['id_informe'] ?? 0);
                            $observaciones = $data['observaciones'] ?? [];
                            $obsResumen = $data['obs_resumen'] ?? [];
                            $versiones = $data['versiones'] ?? [];
                            $modoPanel = 'redactor';
                            $estadoInforme = $data['informe']['estado_informe'] ?? 'Borrador';
                            $puedeSubsanar = in_array($estadoInforme, ['Observado', 'En Correccion', 'En Revision'], true);
                            $puedeGestionar = false;
                            $destino = 'semanal';
                            $fechaDestino = $data['rango']['inicio'] ?? date('Y-m-d');
                            require __DIR__ . '/_observacionesInforme.php';
                            ?>

                            <?php
                            $versionActual = $data['version_actual'] ?? 1;
                            require __DIR__ . '/_versionesInforme.php';
                            ?>
                        <?php endif; ?>
                    </aside> <!-- .revision-side -->
                </div> <!-- .revision-layout -->
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <div class="version-modal" id="modal-version" role="dialog" aria-modal="true"
        aria-labelledby="modal-version-titulo">
        <div class="version-modal-card">
            <h3 id="modal-version-titulo">Guardar versión</h3>
            <p>Se creará un snapshot inmutable del contenido actual del informe. El guardado normal no crea
                versiones.</p>
            <label for="comentario_version_modal">Comentario (opcional)</label>
            <textarea id="comentario_version_modal" rows="3"
                placeholder="Ej: Versión con las observaciones atendidas"></textarea>
            <div class="version-modal-actions">
                <button type="button" class="btn-version-cancel" id="modal-version-cancelar">Cancelar</button>
                <button type="button" class="btn-version" id="modal-version-confirmar">Guardar versión</button>
            </div>
        </div>
    </div>

    <div id="lb" class="lightbox-modal" onclick="this.style.display='none'">
        <img id="lb_img" style="max-width: 90%; max-height: 90%; border-radius: 8px;">
    </div>

    <script>
        function toggleBox(id, chk) {
            const box = document.getElementById(id);
            if (chk.checked) {
                box.classList.remove('hidden-section');
            } else {
                box.classList.add('hidden-section');
            }
        }

        function addPoint(listId, nameAttr) {
            const list = document.getElementById(listId);
            const li = document.createElement('li');
            li.className = 'point-item';
            li.innerHTML = `
                <input type="text" name="${nameAttr}" class="form-control point-input" placeholder="Escriba un punto específico...">
                <button type="button" class="btn-remove" onclick="removePoint(this)">×</button>
            `;
            list.appendChild(li);
        }

        function removePoint(btn) {
            btn.parentElement.remove();
        }

        function openLightbox(src) {
            const lb = document.getElementById('lb');
            const img = document.getElementById('lb_img');
            img.src = src;
            lb.style.display = 'flex';
            lb.style.alignItems = 'center';
            lb.style.justifyContent = 'center';
            lb.style.position = 'fixed';
            lb.style.top = '0'; lb.style.left = '0';
            lb.style.width = '100%'; lb.style.height = '100%';
            lb.style.background = 'rgba(0,0,0,0.9)';
            lb.style.zIndex = '9999';
        }
    </script>

    <?php if ($esEditable): ?>
        <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/vendor/tinymce/tinymce.min.js"></script>
        <script src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/editor-enlaces.js?v=20261118"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const TINYMCE_ES = '<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/vendor/tinymce/langs/es.js';
                const URL_SUBIDA = '<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>index.php?uri=informes/subirImagenEditor';

                if (window.tinymce) {
                    tinymce.init({
                        selector: 'textarea.section-editor',
                        license_key: 'gpl',
                        language: 'es',
                        language_url: TINYMCE_ES,
                        height: 360,
                        min_height: 260,
                        menubar: false,
                        toolbar_mode: 'sliding',
                        branding: false,
                        promotion: false,
                        plugins: 'lists link table image code fullscreen autolink',
                        toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | alignleft aligncenter alignright | insertarEnlace table image | removeformat code fullscreen',
                        link_title: false,
                        link_default_target: '_blank',
                        block_formats: 'Párrafo=p; Título 3=h3; Título 4=h4',
                        content_style: 'body { font-family: "Segoe UI", Arial, sans-serif; font-size: 15px; color: #1f2937; line-height: 1.65; } h3 { margin-top: 1.3em; } table { border-collapse: collapse; width: 100%; } td, th { border: 1px solid #cbd5e1; padding: 6px; } img { max-width: 100%; height: auto; border-radius: 6px; } figure { margin: 14px 0; } figcaption { color: #64748b; font-size: 0.9em; }',
                        paste_data_images: true,
                        automatic_uploads: true,
                        images_upload_url: URL_SUBIDA,
                        images_upload_credentials: true,
                        convert_urls: false,
                        setup: function (editor) {
                            if (window.AiaEditorEnlaces) {
                                window.AiaEditorEnlaces.registrarBoton(editor);
                                editor.addShortcut('Meta+K', 'Insertar o editar enlace', function () {
                                    window.AiaEditorEnlaces.abrirDialogo(editor);
                                });
                            }

                            editor.on('change', function () {
                                editor.save();
                            });
                        }
                    });
                }

                document.querySelectorAll('.seccion-check input[type="checkbox"]').forEach(function (chk) {
                    chk.addEventListener('change', function () {
                        const contenedor = chk.closest('.seccion-editor');
                        if (!contenedor) return;
                        contenedor.classList.toggle('seccion-no-incluida', !chk.checked);
                        contenedor.classList.toggle('seccion-incluida', chk.checked);
                        contenedor.classList.toggle('seccion-colapsada', !chk.checked);
                    });
                });

                const form = document.getElementById('mainForm');
                if (!form) return;

                const btnVersion = document.getElementById('btn-guardar-version');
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
