<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';

use App\Middleware\AuthMiddleware;
use App\Controller\InformeController;
use App\Utils\FechaHelper;

AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Supervisor_Campo', 'Administrador_Oficina', 'Empleado', 'Practicante']);

$usuario = $_SESSION['user'];
$controller = new InformeController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->guardarSemanal($_POST);
}

$fecha_req = $_GET['fecha'] ?? null;
$data = $controller->gestionarInformeSemanal($usuario['id_usuario'], $fecha_req);

$informe = $data['informe'];
$esEditable = $data['es_editable'];
$tituloEfectivo = trim((string) ($data['titulo'] ?? '')) !== ''
    ? (string) $data['titulo']
    : (string) ($data['titulo_sugerido'] ?? 'INFORME SEMANAL');

// Formatear fechas para el título
$fechaInicio = FechaHelper::formatoCortoConDia($data['rango']['inicio']);
$fechaFin = FechaHelper::formatoCortoConDia($data['rango']['fin']);
$semanasNav = $data['semanas'] ?? [];
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Informe Semanal | AIA Ingenieros</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css?v=20261116c">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css">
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

        .semana-nav-links span {
            font-size: 0.8rem;
            color: #cbd5e1;
        }

        /* Título al inicio del informe */
        .titulo-informe-seccion .form-control {
            font-weight: 700;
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

                <div class="semana-nav">
                    <div class="semana-nav-header">
                        <h3><span>📅</span> Semanas del periodo de edición <small>(4 semanas · 30 días)</small></h3>
                        <form method="GET" class="semana-nav-buscar">
                            <input type="hidden" name="uri" value="informes/informeSemanal">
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
                                href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= htmlspecialchars($semana['inicio']) ?>"
                                title="Semana <?= (int) $semana['numero'] ?>: <?= htmlspecialchars($semana['estado']) ?>">
                                <span class="semana-etiqueta">Sem <?= (int) $semana['numero'] ?></span>
                                <span class="semana-rango"><?= htmlspecialchars($semana['rango']) ?></span>
                                <span class="semana-estado"><?= htmlspecialchars($semana['estado']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="semana-nav-links">
                        <a href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= htmlspecialchars($data['semanas_anterior']) ?>">
                            ‹ 4 semanas anteriores
                        </a>
                        <?php if (!empty($data['semanas_siguiente'])): ?>
                            <a href="<?= BASE_PATH ?>index.php?uri=informes/informeSemanal&fecha=<?= htmlspecialchars($data['semanas_siguiente']) ?>">
                                4 semanas siguientes ›
                            </a>
                        <?php else: ?>
                            <span>4 semanas siguientes ›</span>
                        <?php endif; ?>
                    </div>
                </div>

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

                <div class="revision-layout">
                    <div class="revision-main">
                <form action="" method="POST" id="mainForm">
                    <input type="hidden" name="id_informe" value="<?= $informe['id_informe'] ?? '' ?>">
                    <input type="hidden" name="fecha_target" value="<?= htmlspecialchars($_GET['fecha'] ?? '') ?>">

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
                                        placeholder="INFORME SEMANAL XX - SUPERVISIÓN DE PROYECTO XX"
                                        value="<?= htmlspecialchars($tituloEfectivo) ?>">
                                <?php else: ?>
                                    <div class="titulo-final"><?= htmlspecialchars($tituloEfectivo) ?></div>
                                <?php endif; ?>
                            </div>

                            <?php
                            $secciones = $data['secciones'] ?? [];
                            $incluir = $data['incluir'] ?? [];
                            $seccionesOpcionales = [
                                'objetivos_especificos' => [
                                    'titulo' => 'Objetivos específicos',
                                    'ayuda' => 'Detalle los objetivos específicos que se propusieron para esta semana.',
                                ],
                                'conclusiones' => [
                                    'titulo' => 'Conclusiones',
                                    'ayuda' => 'Resuma los resultados y logros obtenidos durante la semana.',
                                ],
                                'recomendaciones' => [
                                    'titulo' => 'Recomendaciones',
                                    'ayuda' => 'Registre las recomendaciones que considere necesarias.',
                                ],
                                'lecciones_aprendidas' => [
                                    'titulo' => 'Lecciones aprendidas',
                                    'ayuda' => 'Anote las lecciones y aprendizajes obtenidos.',
                                ],
                            ];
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

                            <!-- Secciones opcionales con check de inclusión -->
                            <?php foreach ($seccionesOpcionales as $clave => $meta): ?>
                                <?php
                                $incluida = !empty($incluir[$clave]);
                                if (!$esEditable && !$incluida) {
                                    continue;
                                }
                                ?>
                                <div class="section-container seccion-editor <?= $incluida ? '' : 'seccion-no-incluida' ?>"
                                    data-seccion="<?= $clave ?>">
                                    <div class="section-header">
                                        <span class="section-title"><?= htmlspecialchars($meta['titulo']) ?></span>
                                        <?php if ($esEditable): ?>
                                            <label class="seccion-check">
                                                <input type="checkbox" name="incluir_<?= $clave ?>" value="1"
                                                    <?= $incluida ? 'checked' : '' ?>>
                                                Incluir en el informe
                                            </label>
                                        <?php else: ?>
                                            <span class="seccion-fija">Incluida</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="informe-editor-help"><?= htmlspecialchars($meta['ayuda']) ?></p>
                                    <?php if ($esEditable): ?>
                                        <textarea class="section-editor" name="<?= $clave ?>_html" id="<?= $clave ?>_html"
                                            rows="6"><?= htmlspecialchars($secciones[$clave] ?? '') ?></textarea>
                                    <?php else: ?>
                                        <div class="informe-html"><?= $secciones[$clave] ?? '' ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <!-- Actividades de referencia (se generan desde los informes diarios) -->
                            <div class="section-container">
                                <div class="section-header">
                                    <span class="section-title">Actividades registradas en los informes diarios</span>
                                </div>
                                <p class="informe-editor-help" style="margin: 0 20px 12px;">
                                    Esta sección se genera automáticamente desde los informes diarios y es solo de referencia.
                                </p>
                                <div class="content-area">
                                    <?php if (empty($data['actividades'])): ?>
                                        <div style="background: #fff5f5; border: 1px solid #feb2b2; color: #c53030; padding: 15px; border-radius: 8px; font-size: 0.9rem;">
                                            <strong>Nota:</strong> No se han detectado actividades en los informes diarios de esta semana. 
                                            Por favor, asegúrese de completar sus informes diarios para que aparezcan aquí.
                                        </div>
                                    <?php else:
                                        $grouped = [];
                                        foreach ($data['actividades'] as $a) { $grouped[$a['fecha_informe']][] = $a; }
                                        
                                        foreach ($grouped as $fecha => $items):
                                            $nombre_dia = FechaHelper::diaSemanaMayusculas($fecha);
                                        ?>
                                        <div class="dia-card">
                                            <div class="dia-card-header">
                                                <span><?= htmlspecialchars($nombre_dia) ?> - <?= htmlspecialchars(FechaHelper::fechaCorta($fecha)) ?></span>
                                            </div>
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
                                                                $f = trim($f); if(empty($f)) continue;
                                                                $r = (defined('BASE_PATH') ? BASE_PATH : '') . 'public/Uploads/informes/' . $f;
                                                            ?>
                                                                <img src="<?= $r ?>" class="foto-thumb" onclick="openLightbox('<?= $r ?>')" loading="lazy">
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <?php endforeach; endif; ?>
                                </div>
                            </div>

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

                                <a href="?uri=informes/informeSemanalImprimir&fecha=<?= $data['rango']['inicio'] ?>" target="_blank" class="btn-pill btn-primary" style="text-decoration: none;">
                                    🖨️ Vista Previa
                                </a>

                                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                                    <label style="font-size: 0.85rem; color: #4a5568; font-weight: 600;">
                                        <input type="checkbox" onchange="document.getElementById('btn_send').disabled = !this.checked">
                                        Confirmar datos correctos
                                    </label>
                                    <button type="submit" id="btn_send" name="estado" value="Enviado" class="btn-pill btn-orange" disabled>
                                        🚀 Entregar Informe
                                    </button>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; align-items: center; gap: 15px; color: #2b6cb0;">
                                    <span style="font-size: 1.5rem;">ℹ️</span>
                                    <span style="font-weight: 600;">Este informe ya fue entregado y está en modo lectura.</span>
                                </div>
                                <a href="?uri=informes/informeSemanalImprimir&id=<?= $informe['id_informe'] ?>" target="_blank" class="btn-pill btn-orange" style="text-decoration: none;">
                                    📄 Ver PDF / Copia
                                </a>
                            <?php endif; ?>
                        </div>
                    </div> <!-- End unified-card -->
                </form>

                <?php if (isset($_GET['version_ok'])): ?>
                    <div class="aia-alert aia-alert-success" style="margin-top:16px;">
                        Versión v<?= (int) $_GET['version_ok'] ?> guardada correctamente.
                    </div>
                <?php elseif (isset($_GET['error'])): ?>
                    <div class="aia-alert aia-alert-danger" style="margin-top:16px;">
                        <?= htmlspecialchars((string) $_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['revision_ok'])): ?>
                    <div class="aia-alert aia-alert-success" style="margin-top:16px;">
                        <?= htmlspecialchars((string) $_GET['revision_ok']) ?>
                    </div>
                <?php elseif (isset($_GET['revision_error'])): ?>
                    <div class="aia-alert aia-alert-danger" style="margin-top:16px;">
                        <?= htmlspecialchars((string) $_GET['revision_error']) ?>
                    </div>
                <?php endif; ?>
                    </div> <!-- .revision-main -->

                    <aside class="revision-side">
                        <div class="estado-panel">
                            <span class="estado-panel-titulo">Estado del informe</span>
                            <span class="estado-panel-valor">
                                <?= htmlspecialchars(strtoupper((string) ($data['informe']['estado_informe'] ?? 'Borrador'))) ?>
                            </span>
                        </div>

                        <?php
                        $idInforme = (int) ($data['informe']['id_informe'] ?? 0);
                        $observaciones = $data['observaciones'] ?? [];
                        $obsResumen = $data['obs_resumen'] ?? [];
                        $modoPanel = 'redactor';
                        $estadoInforme = $data['informe']['estado_informe'] ?? 'Borrador';
                        $puedeSubsanar = in_array($estadoInforme, ['Observado', 'En Correccion', 'En Revision'], true);
                        $puedeGestionar = false;
                        $destino = 'semanal';
                        $fechaDestino = $data['rango']['inicio'] ?? date('Y-m-d');
                        require __DIR__ . '/_observacionesInforme.php';
                        ?>

                        <?php
                        $versiones = $data['versiones'] ?? [];
                        $versionActual = $data['version_actual'] ?? 1;
                        require __DIR__ . '/_versionesInforme.php';
                        ?>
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
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (window.tinymce) {
                    tinymce.init({
                        selector: 'textarea.section-editor',
                        license_key: 'gpl',
                        height: 320,
                        menubar: false,
                        toolbar_mode: 'sliding',
                        branding: false,
                        promotion: false,
                        plugins: 'lists link table image code fullscreen autolink',
                        toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | alignleft aligncenter alignright | link table image | removeformat code fullscreen',
                        block_formats: 'Párrafo=p; Título 2=h2; Título 3=h3; Título 4=h4',
                        content_style: 'body { font-family: "Segoe UI", Arial, sans-serif; font-size: 15px; color: #1f2937; line-height: 1.6; } h2 { color: #111827; margin: 18px 0 8px; } ul { padding-left: 22px; } table { border-collapse: collapse; width: 100%; } td, th { border: 1px solid #cbd5e1; padding: 6px; } img { max-width: 100%; height: auto; }',
                        paste_data_images: false,
                        convert_urls: false,
                        setup: function (editor) {
                            editor.on('change', function () {
                                editor.save();
                            });
                        }
                    });
                }

                document.querySelectorAll('.seccion-check input[type="checkbox"]').forEach(function (chk) {
                    chk.addEventListener('change', function () {
                        const contenedor = chk.closest('.seccion-editor');
                        if (contenedor) {
                            contenedor.classList.toggle('seccion-no-incluida', !chk.checked);
                        }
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
