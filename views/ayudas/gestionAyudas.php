<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;

// Verificar sesión y rol para esta página
AuthMiddleware::checkRole([
    'Admin',
    'Gerente_General',
    'Jefe_Proyectos',
    'Residente_Obra',
    'Supervisor_Campo',
    'Administrador_Oficina',
    'Empleado',
    'Practicante',
]);

$usuario = $_SESSION['user'] ?? null;

if (!$usuario) {
    header("Location: /login");
    exit;
}

$basePath = defined('BASE_PATH') ? BASE_PATH : '/';
$urlAyuda = $basePath . 'index.php?uri=ayudas/gestionAyudas';
$urlModulo = static fn(string $uri): string => $basePath . 'index.php?uri=' . $uri;
$urlManualPdf = $basePath . 'public/documentos/capacitacion.pdf';
$urlManualDocx = $basePath . 'docs/capacitacion.docx';

$rolActual = strtolower((string) ($usuario['nombre_rol'] ?? ($_SESSION['user_role'] ?? 'empleado')));
$rutaDashboard = in_array($rolActual, ['admin', 'gerente_general'], true)
    ? 'dashboard/superAdmin'
    : ($rolActual === 'administrador_oficina' ? 'dashboard/admin' : 'dashboard/empleado');
$etiquetasRol = [
    'admin' => 'Administrador del sistema',
    'gerente_general' => 'Gerente General',
    'jefe_proyectos' => 'Jefe de Proyectos',
    'residente_obra' => 'Residente de Obra',
    'supervisor_campo' => 'Supervisor de Campo',
    'administrador_oficina' => 'Administrador de Oficina',
    'empleado' => 'Empleado',
    'practicante' => 'Practicante',
];
$nombreRol = $etiquetasRol[$rolActual] ?? ucfirst(str_replace('_', ' ', $rolActual));

$rolesRevision = ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'administrador_oficina'];
$rolesAdministracion = ['admin', 'gerente_general', 'administrador_oficina'];
$puedeRevisar = in_array($rolActual, $rolesRevision, true);
$puedeAdministrarUsuarios = in_array($rolActual, $rolesAdministracion, true);
$puedeGestionarEmpresa = $rolActual === 'gerente_general';

$secciones = [
    'inicio' => [
        'titulo' => 'Inicio',
        'icono' => 'bi-house-door',
        'descripcion' => 'Qué ofrece esta ayuda y cómo navegar.',
    ],
    'dashboard' => [
        'titulo' => 'Dashboard',
        'icono' => 'bi-grid-1x2',
        'descripcion' => 'Resumen del trabajo y accesos según el rol.',
    ],
    'perfil' => [
        'titulo' => 'Mi perfil',
        'icono' => 'bi-person-badge',
        'descripcion' => 'Datos personales, asignaciones y seguridad.',
    ],
    'asistencia' => [
        'titulo' => 'Marcar Asistencia',
        'icono' => 'bi-calendar-check',
        'descripcion' => 'Sede central, proyectos, geolocalización y emergencia.',
    ],
    'justificaciones' => [
        'titulo' => 'Justificaciones',
        'icono' => 'bi-file-earmark-text',
        'descripcion' => 'Tardanzas, faltas y evidencias.',
    ],
    'informe-diario' => [
        'titulo' => 'Informe Diario',
        'icono' => 'bi-journal-text',
        'descripcion' => 'Navegador por días, guardado y envío.',
    ],
    'informe-semanal' => [
        'titulo' => 'Informe Semanal',
        'icono' => 'bi-calendar-week',
        'descripcion' => 'Secciones, borrador y envío a revisión.',
    ],
    'generacion' => [
        'titulo' => 'Días sin informe',
        'icono' => 'bi-file-earmark-plus',
        'descripcion' => 'Generar informes sin asistencia o en fin de semana.',
    ],
    'historial' => [
        'titulo' => 'Historial y reportes',
        'icono' => 'bi-clock-history',
        'descripcion' => 'Consultar, filtrar y abrir informes.',
    ],
    'versiones' => [
        'titulo' => 'Versiones',
        'icono' => 'bi-layers',
        'descripcion' => 'Snapshots, comparación y trazabilidad.',
    ],
    'notificaciones' => [
        'titulo' => 'Notificaciones',
        'icono' => 'bi-bell',
        'descripcion' => 'Recordatorios, avisos recientes e historial.',
    ],
];

if ($puedeRevisar) {
    $secciones['revision'] = [
        'titulo' => 'Revisión y observaciones',
        'icono' => 'bi-clipboard-check',
        'descripcion' => 'Observar, subsanar y aprobar informes.',
    ];
}

if ($puedeAdministrarUsuarios) {
    $secciones['usuarios'] = [
        'titulo' => 'Usuarios y asignaciones',
        'icono' => 'bi-people',
        'descripcion' => 'Altas, estados, áreas, cargos y proyectos asignados.',
    ];
}

if ($puedeGestionarEmpresa) {
    $secciones['empresa'] = [
        'titulo' => 'Empresa',
        'icono' => 'bi-buildings',
        'descripcion' => 'Áreas, cargos y proyectos de la organización.',
    ];
}

$secciones['faq'] = [
    'titulo' => 'Preguntas Frecuentes',
    'icono' => 'bi-question-circle',
    'descripcion' => 'Respuestas rápidas a dudas habituales.',
];

$seccionSolicitada = (string) ($_GET['seccion'] ?? 'inicio');
$seccionInicial = isset($secciones[$seccionSolicitada]) ? $seccionSolicitada : 'inicio';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Centro de Ayuda - AiaReportes</title>
    <link rel="stylesheet" href="<?= $basePath ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= $basePath ?>public/css/header.css">
    <link rel="stylesheet" href="<?= $basePath ?>public/css/footer.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script defer src="<?= $basePath ?>public/js/header.js"></script>
    <script defer src="<?= $basePath ?>public/js/footer.js"></script>
    <script defer src="<?= $basePath ?>public/js/menu.js"></script>
    <style>
        :root {
            --primary-blue: var(--color-azul);
            --light-blue: var(--panel-bg, #f5f7fb);
            --accent-blue: var(--color-naranja);
            --text-dark: var(--panel-ink, #131c33);
            --text-muted: var(--panel-soft, #5d6a85);
            --border-color: var(--panel-line, #e6eaf2);
            --shadow-sm: var(--panel-shadow, 0 1px 2px rgba(15, 23, 42, 0.05));
            --shadow-md: var(--panel-shadow-hover, 0 4px 12px rgba(15, 23, 42, 0.12));
        }

        .visually-hidden {
            position: absolute !important;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .help-hero {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            flex-wrap: wrap;
            margin-bottom: 0;
        }

        .help-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--panel-accent);
            margin-bottom: 6px;
        }

        .help-hero h1 {
            margin: 0;
            font-weight: 800;
            color: var(--panel-ink);
            font-size: clamp(1.35rem, 1.1rem + 0.9vw, 1.85rem);
            letter-spacing: -0.025em;
            line-height: 1.15;
        }

        .help-hero p {
            margin: 8px 0 0;
            color: var(--text-muted);
            max-width: 720px;
            line-height: 1.55;
        }

        .help-role {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 220px;
            padding: 14px 18px;
            border: 1px solid var(--border-color);
            border-radius: var(--panel-radius);
            background: #fff;
            box-shadow: var(--panel-shadow);
        }

        .help-role-label {
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .help-role strong {
            font-size: 0.95rem;
            color: var(--text-dark);
        }

        .help-role small {
            font-size: 0.78rem;
            color: var(--text-muted);
            line-height: 1.35;
        }

        .help-toolbar {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 0;
        }

        .help-search {
            position: relative;
            flex: 1 1 320px;
            max-width: 520px;
        }

        .help-search input {
            width: 100%;
            padding: 12px 40px;
            border: 1px solid var(--border-color);
            border-radius: var(--panel-radius-sm);
            background: #fff;
            color: var(--text-dark);
            font-size: 0.95rem;
            font-family: inherit;
        }

        .help-search input:focus {
            outline: 2px solid rgba(3, 0, 131, 0.16);
            border-color: var(--color-azul);
        }

        .help-search > i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }

        .help-search-clear {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            border: 0;
            border-radius: 50%;
            background: #eef2f7;
            color: var(--text-muted);
            font-size: 1.1rem;
            line-height: 1;
            cursor: pointer;
        }

        .help-search-clear:hover {
            background: #e2e8f0;
            color: var(--text-dark);
        }

        .help-search-results {
            position: absolute;
            z-index: 30;
            top: calc(100% + 8px);
            left: 0;
            right: 0;
            max-height: 380px;
            overflow-y: auto;
            padding: 8px;
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: var(--shadow-md);
        }

        .help-result {
            display: block;
            width: 100%;
            padding: 10px 12px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            text-align: left;
            font-family: inherit;
            cursor: pointer;
        }

        .help-result:hover,
        .help-result:focus-visible {
            background: var(--panel-bg);
            outline: none;
        }

        .help-result-title {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .help-result-section {
            display: block;
            margin-top: 2px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--accent-blue);
        }

        .help-result-snippet {
            display: block;
            margin-top: 3px;
            font-size: 0.82rem;
            line-height: 1.4;
            color: var(--text-muted);
        }

        .help-search-empty {
            padding: 14px;
            color: var(--text-muted);
            font-size: 0.88rem;
            line-height: 1.45;
        }

        .help-toolbar-hint {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            flex: 1 1 260px;
            padding: 10px 14px;
            border: 1px dashed var(--border-color);
            border-radius: 10px;
            background: #f8fafc;
            color: var(--text-muted);
            font-size: 0.82rem;
            line-height: 1.45;
        }

        .manual-panel {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin: 0;
            padding: 18px 20px;
            border: 1px solid var(--panel-line);
            border-radius: var(--panel-radius);
            background: linear-gradient(120deg, #fff1df, #fff);
        }

        .manual-panel h2 {
            margin: 0;
            color: var(--panel-ink);
            font-size: 1.05rem;
        }

        .manual-panel p {
            margin: 5px 0 0;
            color: var(--text-muted);
            font-size: 0.88rem;
            line-height: 1.45;
        }

        .manual-panel-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            flex-shrink: 0;
        }

        .manual-panel-actions .help-module-link {
            margin-top: 0;
        }

        .help-container {
            display: flex;
            gap: 24px;
            margin-top: 0;
            min-width: 0;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Navegación lateral */
        .help-sidebar {
            width: 300px;
            flex-shrink: 0;
            position: sticky;
            top: 100px;
            height: fit-content;
            padding: 20px;
            border: 1px solid var(--border-color);
            border-radius: var(--panel-radius);
            background: #fff;
            box-shadow: var(--panel-shadow);
        }

        .sidebar-title {
            padding-left: 10px;
            margin: 20px 0 10px;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .sidebar-title:first-child {
            margin-top: 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            margin-bottom: 4px;
            border-radius: var(--panel-radius-sm);
            color: var(--text-dark);
            text-decoration: none;
            font-size: 0.92rem;
            font-weight: 500;
            line-height: 1.3;
            transition: background 0.2s, color 0.2s;
        }

        .nav-link:hover {
            background: var(--light-blue);
            color: var(--primary-blue);
        }

        .nav-link.active {
            background: var(--primary-blue);
            color: #fff;
            box-shadow: inset 3px 0 0 var(--panel-accent);
        }

        .nav-link i {
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        /* Contenido principal */
        .help-main {
            flex: 1;
            min-width: 0;
            padding: 32px;
            border: 1px solid var(--border-color);
            border-radius: var(--panel-radius);
            background: #fff;
            box-shadow: var(--panel-shadow);
            overflow-wrap: anywhere;
        }

        .help-section {
            display: none;
            margin-bottom: 10px;
        }

        .help-section.active {
            display: block;
        }

        .help-section h2 {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0 0 20px;
            color: var(--panel-ink);
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .help-section h2 i {
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .help-section > p {
            color: var(--text-muted);
            line-height: 1.6;
        }

        .help-section ul,
        .help-section ol {
            margin: 10px 0 0 20px;
            padding: 0;
        }

        .help-section li {
            margin-bottom: 7px;
            color: var(--text-muted);
            line-height: 1.55;
        }

        .guide-card {
            margin-bottom: 22px;
            padding: 20px;
            border-left: 4px solid var(--panel-accent);
            border-radius: 0 var(--panel-radius-sm) var(--panel-radius-sm) 0;
            background: var(--panel-bg);
        }

        .guide-card h3 {
            margin: 0 0 8px;
            font-size: 1.08rem;
            color: var(--text-dark);
            line-height: 1.35;
        }

        .guide-card h3 i {
            color: var(--accent-blue);
            margin-right: 4px;
        }

        .guide-card p {
            margin: 0;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .guide-card p + p,
        .guide-card p + ul,
        .guide-card ul + p {
            margin-top: 10px;
        }

        .guide-card a {
            color: var(--accent-blue);
            font-weight: 600;
        }

        .guide-card.info {
            border-left-color: #0ea5e9;
            background: #f0f9ff;
        }

        .guide-card.warn {
            border-left-color: #f59e0b;
            background: #fffbeb;
        }

        .guide-card.warn h3,
        .guide-card.warn p,
        .guide-card.warn li {
            color: #92400e;
        }

        .guide-card.success {
            border-left-color: #16a34a;
            background: #f0fdf4;
        }

        .guide-card.success h3,
        .guide-card.success p,
        .guide-card.success li {
            color: #166534;
        }

        .guide-step {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px dashed var(--border-color);
        }

        .guide-step:last-of-type {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .step-number {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--panel-blue);
            color: #fff;
            font-weight: 700;
        }

        .step-content {
            min-width: 0;
        }

        .step-content h3 {
            margin: 0;
            font-size: 1rem;
            color: var(--text-dark);
            line-height: 1.35;
        }

        .step-content p {
            margin: 5px 0 0;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .help-module-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 14px;
            padding: 9px 16px;
            border-radius: var(--panel-radius-sm);
            background: var(--panel-blue);
            color: #fff !important;
            font-size: 0.86rem;
            font-weight: 700;
            text-decoration: none;
        }

        .help-module-link:hover {
            background: var(--panel-navy-3);
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
            gap: 12px;
            margin-top: 20px;
        }

        .quick-link {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--border-color);
            border-radius: var(--panel-radius-sm);
            background: #fff;
            text-align: left;
            font-family: inherit;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s, transform 0.2s;
        }

        .quick-link:hover {
            border-color: var(--panel-blue);
            background: var(--panel-bg);
            transform: translateY(-1px);
        }

        .quick-link i {
            margin-top: 2px;
            font-size: 1.15rem;
            color: var(--primary-blue);
            flex-shrink: 0;
        }

        .quick-link strong {
            display: block;
            font-size: 0.9rem;
            color: var(--text-dark);
            line-height: 1.3;
        }

        .quick-link small {
            display: block;
            margin-top: 3px;
            font-size: 0.78rem;
            color: var(--text-muted);
            line-height: 1.35;
        }

        /* Preguntas frecuentes */
        .faq-item {
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            border-radius: var(--panel-radius-sm);
            overflow: hidden;
        }

        .faq-question {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 18px 22px;
            border: none;
            background: #fff;
            text-align: left;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-dark);
            cursor: pointer;
            transition: background 0.2s;
        }

        .faq-question:hover {
            background: var(--panel-bg);
        }

        .faq-question i {
            flex-shrink: 0;
        }

        .faq-answer {
            max-height: 0;
            padding: 0 22px;
            overflow: hidden;
            background: #fcfdfe;
            transition: all 0.3s ease-in-out;
        }

        .faq-answer.open {
            max-height: 900px;
            padding: 18px 22px;
            border-top: 1px solid var(--border-color);
        }

        .faq-answer p {
            margin: 0;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .faq-answer p + p,
        .faq-answer p + ul {
            margin-top: 8px;
        }

        /* Barra informativa */
        .info-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .info-card {
            padding: 18px 14px;
            border-radius: 12px;
            background: var(--panel-bg);
            text-align: center;
        }

        .info-card i {
            display: block;
            margin-bottom: 8px;
            font-size: 1.4rem;
            color: var(--primary-blue);
        }

        .info-card h4 {
            margin: 0;
            font-size: 0.88rem;
            color: var(--text-dark);
            line-height: 1.35;
        }

        @media (max-width: 992px) {
            .help-container {
                flex-direction: column;
                gap: 20px;
            }

            .help-sidebar {
                width: 100%;
                position: static;
            }

            .help-search {
                max-width: none;
            }

            .help-main {
                padding: 28px 24px;
            }

            .help-sidebar nav {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 6px;
            }

            .help-sidebar .nav-link {
                margin-bottom: 0;
                padding: 9px 10px;
                font-size: 0.85rem;
            }
        }

        @media (max-width: 640px) {
            .help-hero h1 {
                font-size: 1.55rem;
            }

            .help-role {
                width: 100%;
                min-width: 0;
            }

            .help-toolbar {
                gap: 12px;
            }

            .help-search,
            .help-toolbar-hint {
                flex: 1 1 100%;
            }

            .manual-panel {
                align-items: flex-start;
                flex-direction: column;
            }

            .manual-panel-actions {
                width: 100%;
            }

            .manual-panel-actions .help-module-link {
                justify-content: center;
                flex: 1 1 100%;
            }

            .help-search-results {
                position: static;
                max-height: none;
                margin-top: 8px;
            }

            .help-main {
                padding: 22px 16px;
            }

            .help-section h2 {
                font-size: 1.25rem;
                gap: 8px;
            }

            .guide-card {
                padding: 16px;
            }

            .guide-step {
                gap: 12px;
                margin-bottom: 16px;
                padding-bottom: 16px;
            }

            .step-number {
                width: 28px;
                height: 28px;
                font-size: 0.85rem;
            }

            .faq-question {
                padding: 15px 16px;
                font-size: 0.9rem;
            }

            .faq-answer.open {
                padding: 15px 16px;
            }

            .info-bar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .help-sidebar nav {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .help-sidebar .nav-link {
                align-items: flex-start;
                font-size: 0.82rem;
                line-height: 1.3;
            }

            .help-sidebar .nav-link i {
                margin-top: 1px;
            }
        }

        @media (max-width: 400px) {
            .info-bar {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= $basePath ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="panel-page help-page">
            <div class="help-hero">
                <div>
                    <span class="help-eyebrow"><i class="bi bi-life-preserver"></i> Centro de Ayuda</span>
                    <h1>Guías de uso de AiaReportes</h1>
                    <p>
                        Consulte cómo usar el dashboard, el perfil, la asistencia y los informes por proyecto.
                        Las guías de administración y revisión se muestran según su rol.
                    </p>
                </div>
                <div class="help-role">
                    <span class="help-role-label">Sesión actual</span>
                    <strong><?= htmlspecialchars($nombreRol) ?></strong>
                    <small>
                        <?= $puedeGestionarEmpresa
                            ? 'Acceso a guías de empresa, usuarios, revisión y uso general.'
                            : ($puedeAdministrarUsuarios
                                ? 'Acceso a guías de usuarios, revisión y uso general.'
                            : ($puedeRevisar
                                ? 'Acceso a guías de revisión y uso general.'
                                : 'Acceso a las guías de su trabajo diario.')) ?>
                    </small>
                </div>
            </div>

            <div class="help-toolbar">
                <div class="help-search" id="helpSearchWrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <label for="helpSearch" class="visually-hidden">Buscar en el Centro de Ayuda</label>
                    <input type="search" id="helpSearch" placeholder="Buscar en la ayuda: informe, versión, fin de semana…"
                        autocomplete="off" aria-controls="helpSearchResults" aria-expanded="false">
                    <button type="button" class="help-search-clear" id="helpSearchClear" hidden
                        aria-label="Limpiar búsqueda">×</button>
                    <div class="help-search-results" id="helpSearchResults" role="listbox" hidden></div>
                </div>
                <div class="help-toolbar-hint">
                    <i class="bi bi-lightbulb" aria-hidden="true"></i>
                    <span>Los módulos incluyen un enlace <strong>? Ayuda</strong> que abre directamente la guía
                        relacionada.</span>
                </div>
            </div>

            <section class="manual-panel" aria-label="Manual de autocapacitación para redactores">
                <div>
                    <h2><i class="bi bi-journal-bookmark"></i> Manual de autocapacitación para redactores</h2>
                    <p>Guía independiente para preparar, enviar y corregir informes. El Centro de Ayuda sigue disponible
                        para consultar las guías de todos los módulos.</p>
                </div>
                <div class="manual-panel-actions">
                    <a class="help-module-link" href="<?= htmlspecialchars($urlManualPdf, ENT_QUOTES, 'UTF-8') ?>"
                        target="_blank" rel="noopener">
                        <i class="bi bi-file-earmark-pdf"></i> Abrir manual (PDF)
                    </a>
                </div>
            </section>

            <div class="help-container">
                <!-- Navegación lateral -->
                <aside class="help-sidebar" aria-label="Guías del Centro de Ayuda">
                    <div class="sidebar-title">Guías de Usuario</div>
                    <nav>
                        <?php $separadorSoporte = false; ?>
                        <?php foreach ($secciones as $idSeccion => $seccion): ?>
                            <?php if ($idSeccion === 'faq' && !$separadorSoporte): ?>
                                <?php $separadorSoporte = true; ?>
                                <div class="sidebar-title">Soporte</div>
                            <?php endif; ?>
                            <a href="<?= htmlspecialchars($urlAyuda . '&seccion=' . $idSeccion) ?>"
                                class="nav-link <?= $idSeccion === $seccionInicial ? 'active' : '' ?>"
                                data-section="<?= htmlspecialchars($idSeccion) ?>"
                                <?= $idSeccion === $seccionInicial ? 'aria-current="true"' : '' ?>>
                                <i class="bi <?= htmlspecialchars($seccion['icono']) ?>" aria-hidden="true"></i>
                                <span><?= htmlspecialchars($seccion['titulo']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </aside>

                <!-- Área de contenido -->
                <div class="help-main">

                    <!-- SECCIÓN: INICIO -->
                    <section id="inicio" class="help-section <?= $seccionInicial === 'inicio' ? 'active' : '' ?>">
                        <h2><i class="bi bi-rocket-takeoff"></i> Bienvenido al Sistema AIA</h2>
                        <div class="info-bar">
                            <div class="info-card">
                                <i class="bi bi-geo-fill"></i>
                                <h4>Asistencia con geolocalización</h4>
                            </div>
                            <div class="info-card">
                                <i class="bi bi-journal-check"></i>
                                <h4>Informes diarios y semanales</h4>
                            </div>
                            <div class="info-card">
                                <i class="bi bi-shield-check"></i>
                                <h4>Revisión trazable</h4>
                            </div>
                            <div class="info-card">
                                <i class="bi bi-phone"></i>
                                <h4>Acceso móvil</h4>
                            </div>
                        </div>

                        <div class="guide-card">
                            <h3><i class="bi bi-signpost-split"></i> Cómo usar esta ayuda</h3>
                            <p>Elija una guía en el menú lateral o use el buscador para encontrar una palabra clave.
                                También puede entrar desde el enlace <strong>? Ayuda</strong> de cada módulo: la guía se
                                abrirá en la sección correspondiente.</p>
                            <ul>
                                <li><strong>Dashboard y perfil:</strong> resumen según el rol, datos personales,
                                    asignaciones y seguridad.</li>
                                <li><strong>Asistencia:</strong> registro en sede central o proyecto, geolocalización,
                                    alternativa de emergencia, tardanzas y justificaciones.</li>
                                <li><strong>Informes:</strong> informe diario, informe semanal, días sin asistencia y
                                    trazabilidad por proyecto.</li>
                                <li><strong>Revisión y versiones:</strong> observaciones, subsanación, aprobación,
                                    snapshots y comparación.</li>
                                <li><strong>Notificaciones:</strong> recordatorios, actividad reciente e historial.</li>
                                <?php if ($puedeAdministrarUsuarios): ?>
                                    <li><strong>Usuarios:</strong> estado de cuentas, áreas, cargos y asignaciones.</li>
                                <?php endif; ?>
                                <?php if ($puedeGestionarEmpresa): ?>
                                    <li><strong>Empresa:</strong> estructura y proyectos, reservado a Gerencia General.</li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <div class="guide-card info">
                            <h3><i class="bi bi-calendar3"></i> Regla de fin de semana</h3>
                            <p>La entrada se registra automáticamente al iniciar sesión desde la <strong>sede
                                    central</strong>. En los proyectos, cada colaborador debe marcar su asistencia.
                                La creación automática de informes por asistencia ocurre de lunes a viernes; sábado
                                y domingo, si laboró, marque manualmente y genere el informe solo si corresponde.</p>
                        </div>

                        <div class="guide-card">
                            <h3><i class="bi bi-signpost"></i> Navegación entre vistas</h3>
                            <p>Use la ruta superior para volver al módulo o a la lista correspondiente. Los botones
                                <strong>Cancelar</strong> y <strong>Volver</strong> conservan la navegación dentro del
                                módulo; evite salir de una sección usando una URL distinta.</p>
                        </div>

                        <h3 style="margin: 24px 0 0; color: var(--text-dark); font-size: 1rem;">Accesos rápidos</h3>
                        <div class="quick-links">
                            <?php foreach ($secciones as $idSeccion => $seccion): ?>
                                <?php if ($idSeccion === 'inicio'): ?>
                                    <?php continue; ?>
                                <?php endif; ?>
                                <button type="button" class="quick-link" data-section="<?= htmlspecialchars($idSeccion) ?>">
                                    <i class="bi <?= htmlspecialchars($seccion['icono']) ?>" aria-hidden="true"></i>
                                    <span>
                                        <strong><?= htmlspecialchars($seccion['titulo']) ?></strong>
                                        <small><?= htmlspecialchars($seccion['descripcion']) ?></small>
                                    </span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <!-- SECCIÓN: DASHBOARD -->
                    <section id="dashboard" class="help-section <?= $seccionInicial === 'dashboard' ? 'active' : '' ?>">
                        <h2><i class="bi bi-grid-1x2"></i> Dashboard según su rol</h2>
                        <p>El dashboard resume la información y las acciones que corresponden a su trabajo. Los módulos
                            disponibles dependen del rol y de los proyectos asignados.</p>

                        <div class="guide-card info">
                            <h3><i class="bi bi-person-workspace"></i> Qué muestra cada panel</h3>
                            <ul>
                                <?php if (in_array($rolActual, ['admin', 'gerente_general'], true)): ?>
                                    <li><strong>Administrador y Gerente General:</strong> panorama global de personal,
                                        asistencia, informes, actividad y proyectos.</li>
                                <?php elseif ($rolActual === 'administrador_oficina'): ?>
                                    <li><strong>Administrador de Oficina:</strong> asignaciones de personal, pendientes
                                        administrativos y actividad reciente.</li>
                                <?php elseif (in_array($rolActual, ['jefe_proyectos', 'residente_obra', 'supervisor_campo'], true)): ?>
                                    <li><strong>Jefaturas de proyecto:</strong> resumen personal y actividad del equipo
                                        en los proyectos a su cargo.</li>
                                <?php else: ?>
                                    <li><strong>Colaboradores:</strong> asistencia, informes y proyectos propios.</li>
                                <?php endif; ?>
                            </ul>
                            <p>Use las tarjetas y accesos rápidos para ir a la tarea pendiente. Si falta un proyecto o
                                una opción, confirme primero su rol y sus asignaciones con administración.</p>
                        </div>

                        <a class="help-module-link" href="<?= $urlModulo($rutaDashboard) ?>">
                            <i class="bi bi-box-arrow-up-right"></i> Ir al Dashboard
                        </a>
                    </section>

                    <!-- SECCIÓN: PERFIL -->
                    <section id="perfil" class="help-section <?= $seccionInicial === 'perfil' ? 'active' : '' ?>">
                        <h2><i class="bi bi-person-badge"></i> Mi perfil</h2>
                        <p>El perfil reúne sus datos personales, rol, estado, horario, área, cargos y todos los
                            proyectos asignados.</p>

                        <div class="guide-card">
                            <h3><i class="bi bi-pencil-square"></i> Mantenga sus datos al día</h3>
                            <p>Entre a <strong>Mi perfil</strong> para revisar la información y use <strong>Editar
                                    datos</strong> para actualizar los campos permitidos. Los datos de asignación
                                (rol, área, cargo, horario y proyectos) los administra el personal autorizado.</p>
                        </div>

                        <div class="guide-card info">
                            <h3><i class="bi bi-shield-lock"></i> Acceso y elementos del perfil</h3>
                            <p>Desde los accesos rápidos puede cambiar su contraseña y gestionar la foto o firma digital
                                cuando estas opciones estén disponibles para su cuenta. Si su perfil muestra un área,
                                cargo o proyecto incorrecto, solicite la corrección a administración.</p>
                        </div>

                        <a class="help-module-link" href="<?= $urlModulo('perfil/perfilUsuario') ?>">
                            <i class="bi bi-box-arrow-up-right"></i> Ir a Mi perfil
                        </a>
                    </section>

                    <!-- SECCIÓN: ASISTENCIA -->
                    <section id="asistencia" class="help-section <?= $seccionInicial === 'asistencia' ? 'active' : '' ?>">
                        <h2><i class="bi bi-calendar-check"></i> Cómo Marcar Asistencia</h2>

                        <div class="guide-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h3>Acceda al módulo</h3>
                                <p>Desde el menú lateral entre a <strong>Asistencia</strong> y elija la tarjeta
                                    <strong>Marcar Asistencia</strong>.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h3>Marque desde su proyecto</h3>
                                <p>Si trabaja en un proyecto, permita la ubicación y obténgala antes de registrar la
                                    entrada o salida. El sistema compara su posición con los proyectos activos que
                                    tiene asignados.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h3>Registre entrada o salida</h3>
                                <p>Marque la <strong>entrada</strong> al iniciar la jornada y la <strong>salida</strong>
                                    al finalizar. El estado (Puntual o Tardanza) se calcula con el horario asignado.</p>
                            </div>
                        </div>

                        <div class="guide-card warn">
                            <h3><i class="bi bi-exclamation-triangle"></i> Ubicación no disponible</h3>
                            <p>Si el sistema indica que está fuera de la zona, verifique que el GPS esté activo y en
                                alta precisión, y que se encuentre dentro del área configurada de un proyecto asignado.
                                La marcación de emergencia no sustituye la geolocalización cuando el sistema confirma
                                que está fuera de la zona permitida.</p>
                        </div>

                        <div class="guide-card info">
                            <h3><i class="bi bi-geo-alt"></i> Sede central, múltiples proyectos y emergencia</h3>
                            <p><strong>Sede central:</strong> la entrada se registra al iniciar sesión. <strong>En
                                    proyectos:</strong> marque entrada y salida con ubicación; si tiene varios
                                proyectos, basta con estar dentro del radio de cualquiera de sus proyectos activos y el
                                sistema identifica el proyecto coincidente.</p>
                            <p>Use <strong>Registrar y notificar</strong> solo si no puede obtener geolocalización o
                                las coordenadas del proyecto no están disponibles. Seleccione el proyecto asignado e
                                indique un motivo de 10 a 500 caracteres. La marcación se registra y se avisa a
                                Gerencia General y a los responsables activos del proyecto. Si no hay responsables
                                disponibles, contacte a administración.</p>
                            <p><strong>Fin de semana:</strong> no hay registro de entrada ni informe automático. Si
                                laboró, marque manualmente y genere el informe correspondiente; si no laboró, no genere
                                registros.</p>
                        </div>

                        <a class="help-module-link" href="<?= $urlModulo('asistencia/marcarAsistencia') ?>">
                            <i class="bi bi-box-arrow-up-right"></i> Ir a Marcar Asistencia
                        </a>
                    </section>

                    <!-- SECCIÓN: JUSTIFICACIONES -->
                    <section id="justificaciones"
                        class="help-section <?= $seccionInicial === 'justificaciones' ? 'active' : '' ?>">
                        <h2><i class="bi bi-file-earmark-text"></i> Gestión de Justificaciones</h2>
                        <p>Si tuvo una tardanza o falta, puede justificarla adjuntando una evidencia válida.</p>

                        <div class="guide-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h3>Ingrese a Justificar Asistencia</h3>
                                <p>Abra el módulo <strong>Asistencia</strong> y seleccione la opción de justificaciones
                                    disponible para su rol.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h3>Seleccione el registro</h3>
                                <p>Verá la lista de asistencias pendientes de justificar. Elija la fecha que desea
                                    regularizar.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h3>Adjunte la evidencia</h3>
                                <p>Explique el motivo y adjunte un archivo válido (PDF, JPG o PNG): certificado médico,
                                    constancia, foto del incidente, entre otros.</p>
                            </div>
                        </div>

                        <div class="guide-card success">
                            <h3><i class="bi bi-check2-circle"></i> Seguimiento</h3>
                            <p>La justificación queda en estado <strong>Pendiente</strong> hasta que el responsable la
                                evalúe. Al aprobarse, la asistencia cambia a <strong>Justificada</strong>; si se rechaza,
                                se mantiene el estado original y puede volver a sustentarla.</p>
                        </div>
                    </section>

                    <!-- SECCIÓN: INFORME DIARIO -->
                    <section id="informe-diario"
                        class="help-section <?= $seccionInicial === 'informe-diario' ? 'active' : '' ?>">
                        <h2><i class="bi bi-journal-text"></i> Informe Diario</h2>
                        <p>El informe diario registra las actividades de una fecha. Se organiza en secciones y se envía
                            a revisión cuando está completo.</p>

                        <div class="guide-card info">
                            <h3><i class="bi bi-folder2"></i> Proyecto y rango de fechas</h3>
                            <p>Cada informe pertenece a un proyecto y una fecha. Si tiene varios proyectos asignados,
                                confirme que está trabajando en el proyecto correcto antes de crear o editar el informe.
                                Solo se generan informes dentro del periodo vigente del proyecto; la generación
                                retroactiva está limitada a los últimos 30 días.</p>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h3>Abra el informe del día</h3>
                                <p>Entre a <strong>Informes → Informe Diario</strong>. El bloque <strong>Días de la
                                        semana</strong> muestra los siete días con su estado: con informe, borrador,
                                    <strong>Generar</strong>, fuera de rango o futuro.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h3>Navegue entre días y semanas</h3>
                                <p>Haga clic en un día para abrirlo, use las flechas para cambiar de semana o el
                                    buscador de fecha para ir a un día concreto. Los días sin informe muestran la opción
                                    <strong>Generar</strong> cuando están dentro del rango permitido.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h3>Complete las secciones</h3>
                                <p>Registre las actividades realizadas, los avances y las evidencias que correspondan.
                                    El título y el contenido pueden ajustarse antes del envío.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">4</div>
                            <div class="step-content">
                                <h3>Guarde y envíe</h3>
                                <p><strong>Guardar borrador</strong> conserva los cambios sin crear una versión.
                                    Durante una corrección, guardar el borrador conserva además una nueva versión.
                                    <strong>Enviar a revisión</strong> registra la versión enviada y la deriva al
                                    revisor. Si registra observaciones, el informe pasa a <strong>Observado</strong> o
                                    <strong>En Corrección</strong> para que pueda subsanarlo.</p>
                            </div>
                        </div>

                        <div class="guide-card warn">
                            <h3><i class="bi bi-calendar3"></i> Fin de semana</h3>
                            <p>El informe diario no se crea automáticamente en sábado ni domingo. Si laboró, primero
                                marque su asistencia manual y luego use la tarjeta <strong>Asistencia registrada sin
                                    informe</strong> para generarlo. Si no laboró, no genere el informe de ese día.</p>
                        </div>

                        <div class="guide-card info">
                            <h3><i class="bi bi-tags"></i> Origen del informe</h3>
                            <ul>
                                <li><strong>Normal:</strong> creado a partir de la asistencia del día.</li>
                                <li><strong>Sin Asistencia:</strong> generado con fecha, proyecto y motivo porque no
                                    hubo marcación.</li>
                                <li><strong>Retroactivo:</strong> registros incorporados para regularizar fechas
                                    anteriores.</li>
                            </ul>
                        </div>

                        <div class="guide-card">
                            <h3><i class="bi bi-plus-circle"></i> Días sin informe</h3>
                            <p>Si el día no tiene asistencia ni informe, puede generarlo desde la tarjeta
                                correspondiente. El proceso se detalla en la guía <strong>Días sin informe</strong>.</p>
                            <p><a href="<?= htmlspecialchars($urlAyuda . '&seccion=generacion') ?>"
                                    data-section="generacion">Ver guía de generación de informes →</a></p>
                        </div>

                        <a class="help-module-link" href="<?= $urlModulo('informes/informeDiario') ?>">
                            <i class="bi bi-box-arrow-up-right"></i> Ir a Informe Diario
                        </a>
                    </section>

                    <!-- SECCIÓN: INFORME SEMANAL -->
                    <section id="informe-semanal"
                        class="help-section <?= $seccionInicial === 'informe-semanal' ? 'active' : '' ?>">
                        <h2><i class="bi bi-calendar-week"></i> Informe Semanal</h2>
                        <p>El informe semanal consolida las actividades de la semana en secciones editables. Se envía
                            al mismo flujo de revisión que el informe diario.</p>

                        <div class="guide-card info">
                            <h3><i class="bi bi-diagram-3"></i> Una semana por proyecto</h3>
                            <p>El informe semanal se genera para un proyecto y una semana específicos. Si participa en
                                varios proyectos, elija el proyecto correspondiente y complete su informe por separado.
                                El periodo debe estar dentro de las fechas vigentes del proyecto; no se crea un informe
                                nuevo para un proyecto que terminó antes de esa semana.</p>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h3>Elija la semana</h3>
                                <p>Ingrese a <strong>Informes</strong> y abra el informe semanal. Verifique el periodo
                                    indicado en el encabezado antes de empezar.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h3>Complete las secciones</h3>
                                <p>El editor permite trabajar introducción, objetivos, actividades diarias, conclusiones
                                    y recomendaciones. Use el formato disponible para listas, tablas y resaltados.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h3>Guarde el borrador</h3>
                                <p><strong>Guardar Borrador</strong> conserva el contenido. Si el informe está observado,
                                    cada borrador de corrección queda registrado como una versión inmutable. Puede volver
                                    a editarlo mientras no haya sido enviado.</p>
                            </div>
                        </div>

                        <div class="guide-step">
                            <div class="step-number">4</div>
                            <div class="step-content">
                                <h3>Guarde una versión y envíe</h3>
                                <p><strong>Guardar versión</strong> crea un snapshot inmutable con el contenido actual.
                                    <strong>Enviar</strong> deriva el informe a revisión y guarda la versión enviada.
                                    Los cambios de corrección también generan nuevas versiones.</p>
                            </div>
                        </div>

                        <div class="guide-card info">
                            <h3><i class="bi bi-layers"></i> Versiones del informe</h3>
                            <p>Cada versión conserva el contenido, el autor, la fecha y el tipo de versión. Puede
                                consultarlas y comparar una versión con otra desde el panel <strong>Versiones
                                    guardadas</strong>. Las versiones no se modifican ni se eliminan.</p>
                            <p><a href="<?= htmlspecialchars($urlAyuda . '&seccion=versiones') ?>"
                                    data-section="versiones">Ver guía de versiones →</a></p>
                        </div>

                        <div class="guide-card warn">
                            <h3><i class="bi bi-pencil-square"></i> Correcciones</h3>
                            <p>Cuando el revisor registra observaciones, el informe queda <strong>Observado</strong> o
                                <strong>En Corrección</strong>. Corrija lo indicado y guarde el borrador: cada guardado
                                de corrección queda como una versión inmutable. Al volver a enviarlo se registra otra
                                versión enviada. Las versiones anteriores se mantienen intactas.</p>
                        </div>

                        <a class="help-module-link" href="<?= $urlModulo('informes/informeSemanal') ?>">
                            <i class="bi bi-box-arrow-up-right"></i> Ir a Informe Semanal
                        </a>
                    </section>

                    <!-- SECCIÓN: GENERACIÓN -->
                    <section id="generacion" class="help-section <?= $seccionInicial === 'generacion' ? 'active' : '' ?>">
                        <h2><i class="bi bi-file-earmark-plus"></i> Días sin informe</h2>
                        <p>Existen dos situaciones distintas: un día con asistencia pero sin informe y un día sin
                            asistencia. Cada una tiene su propio botón y validaciones.</p>

                        <div class="guide-card info">
                            <h3><i class="bi bi-person-check"></i> Con asistencia, sin informe</h3>
                            <p>Ocurre, por ejemplo, en sábado o domingo cuando el colaborador marcó asistencia manual.
                                En <strong>Informe Diario</strong> aparecerá la tarjeta <strong>Asistencia registrada
                                    sin informe</strong> con el botón <strong>Generar informe de este día</strong>. El
                                informe se crea con esa asistencia, proyecto y origen <strong>Normal</strong>; no pide
                                motivo.</p>
                        </div>

                        <div class="guide-card">
                            <h3><i class="bi bi-file-earmark-plus"></i> Sin asistencia ni informe</h3>
                            <p>Si el colaborador realizó labores sin marcar asistencia, puede generar el informe desde
                                la tarjeta <strong>Sin informe para este día</strong>. El formulario solicita:</p>
                            <ul>
                                <li>Fecha del informe (no futura y dentro de los últimos 30 días).</li>
                                <li>Proyecto al que corresponde el trabajo.</li>
                                <li>Motivo de la generación, con una descripción suficiente.</li>
                            </ul>
                            <p>El sistema registra el origen <strong>Sin Asistencia</strong>, el usuario que lo generó y
                                la fecha de generación.</p>
                        </div>

                        <div class="guide-card warn">
                            <h3><i class="bi bi-shield-exclamation"></i> Validaciones</h3>
                            <ul>
                                <li>No se permiten fechas futuras.</li>
                                <li>Solo se permite generar informes de los últimos 30 días.</li>
                                <li>La fecha debe pertenecer al periodo vigente del proyecto seleccionado.</li>
                                <li>No se puede duplicar el informe diario de una misma fecha.</li>
                                <li>El motivo es obligatorio y debe describir la situación.</li>
                                <li>Un administrador puede generar para otro usuario; un colaborador solo para sí mismo.</li>
                            </ul>
                        </div>

                        <div class="guide-card success">
                            <h3><i class="bi bi-clock-history"></i> Después de generar</h3>
                            <p>El informe queda en <strong>Borrador</strong> con el origen correspondiente. Complete el
                                contenido y envíelo a revisión como cualquier otro informe. El origen y el generador se
                                muestran en el historial maestro.</p>
                        </div>

                        <a class="help-module-link" href="<?= $urlModulo('informes/informeDiario') ?>">
                            <i class="bi bi-box-arrow-up-right"></i> Ir a Informe Diario
                        </a>
                    </section>

                    <!-- SECCIÓN: HISTORIAL -->
                    <section id="historial" class="help-section <?= $seccionInicial === 'historial' ? 'active' : '' ?>">
                        <h2><i class="bi bi-clock-history"></i> Historial y reportes</h2>
                        <p>El sistema conserva el historial y la trazabilidad de los informes. La información visible
                            depende del rol y del alcance de proyectos asignados.</p>

                        <div class="guide-card">
                            <h3><i class="bi bi-person"></i> Mis informes</h3>
                            <p>En <strong>Mis Informes</strong> encontrará sus reportes diarios y semanales
                                con su estado. Los informes diarios se abren en el visor del día; los semanales en su
                                vista de consulta o impresión.</p>
                        </div>

                        <div class="guide-card warn">
                            <h3><i class="bi bi-calendar-x"></i> Límite de edición</h3>
                            <p>Los informes se pueden generar o corregir solo dentro de los rangos permitidos. Las
                                fechas retroactivas están limitadas a 30 días; los informes más antiguos se conservan
                                para consulta, pero no se editan fuera de ese plazo.</p>
                        </div>

                        <div class="guide-card">
                            <h3><i class="bi bi-table"></i> Historial maestro</h3>
                            <p>El historial permite buscar por colaborador, proyecto, tipo de informe, origen y rango de
                                fechas. La columna <strong>Origen</strong> distingue Normal, Sin Asistencia y Retroactivo,
                                e indica quién generó el informe cuando corresponde.</p>
                            <ul>
                                <li>Filtre por <strong>Todos, Diarios o Semanales</strong> para acotar la lista.</li>
                                <li>Use el buscador para localizar por nombre o DNI.</li>
                                <li>Abra un informe para revisarlo, imprimirlo o consultar sus versiones.</li>
                            </ul>
                        </div>

                        <?php if ($puedeRevisar): ?>
                            <div class="guide-card info">
                                <h3><i class="bi bi-folder2-open"></i> Trazabilidad por proyecto</h3>
                                <p>En <strong>Informes por proyecto</strong> verá tarjetas de los proyectos que puede
                                    consultar; Gerencia General tiene alcance global y los demás revisores ven sus
                                    proyectos asignados. Abra una tarjeta para filtrar los informes semanales de ese
                                    proyecto y seguir sus estados y versiones.</p>
                                <a href="<?= $urlModulo('informes/informesPorProyecto') ?>">Abrir Informes por proyecto →</a>
                            </div>
                        <?php endif; ?>

                        <div class="guide-card info">
                            <h3><i class="bi bi-info-circle"></i> Estados del informe</h3>
                            <p><strong>Borrador:</strong> en edición. <strong>Enviado:</strong> pendiente de revisión.
                                <strong>En Revisión:</strong> siendo evaluado. <strong>Observado:</strong> requiere
                                subsanación. <strong>En Corrección:</strong> el autor está corrigiendo.
                                <strong>Aprobado:</strong> validado y con versión final. <strong>Archivado:</strong>
                                conservado para consulta.</p>
                        </div>

                        <a class="help-module-link" href="<?= $urlModulo($puedeRevisar ? 'informes/informesPorProyecto' : 'informes/misInformes') ?>">
                            <i class="bi bi-box-arrow-up-right"></i>
                            <?= $puedeRevisar ? 'Ir a Informes por proyecto' : 'Ir a Mis Informes' ?>
                        </a>
                    </section>

                    <!-- SECCIÓN: VERSIONES -->
                    <section id="versiones" class="help-section <?= $seccionInicial === 'versiones' ? 'active' : '' ?>">
                        <h2><i class="bi bi-layers"></i> Versiones del informe</h2>
                        <p>Las versiones son fotografías inmutables del contenido. Permiten saber qué se presentó, quién
                            lo cambió y en qué momento.</p>

                        <div class="guide-card">
                            <h3><i class="bi bi-camera"></i> ¿Cuándo se crea una versión?</h3>
                            <ul>
                                <li><strong>Guardar versión:</strong> crea un snapshot manual con el contenido actual y
                                    un comentario opcional.</li>
                                <li><strong>Aprobación:</strong> registra la versión final del informe aprobado.</li>
                                <li><strong>Envío del informe:</strong> conserva una versión enviada.</li>
                                <li><strong>Correcciones:</strong> cada borrador guardado y cada nueva entrega se
                                    conservan como versiones nuevas; las versiones anteriores permanecen inmutables.</li>
                            </ul>
                        </div>

                        <div class="guide-card info">
                            <h3><i class="bi bi-columns-gap"></i> Consulta y comparación</h3>
                            <p>El panel <strong>Versiones guardadas</strong> lista cada versión con número, tipo, autor
                                y fecha. Puede consultar versiones anteriores en modo de solo lectura y comparar dos
                                versiones elegidas; por defecto se compara la última observación con la última
                                versión enviada. Lo retirado aparece en rojo y lo agregado en verde.</p>
                        </div>

                        <?php if ($puedeRevisar): ?>
                            <div class="guide-card success">
                                <h3><i class="bi bi-clipboard-check"></i> Para revisores</h3>
                                <p>Durante la revisión, consulte las versiones para verificar qué cambió entre envíos.
                                    La aprobación solo se habilita cuando no quedan observaciones abiertas. Al aprobar,
                                    se conserva la versión final como evidencia del contenido validado.</p>
                            </div>
                        <?php endif; ?>

                        <a class="help-module-link" href="<?= $urlModulo($puedeRevisar ? 'informes/historialInformes' : 'informes/misInformes') ?>">
                            <i class="bi bi-box-arrow-up-right"></i> Consultar informes y versiones
                        </a>
                    </section>

                    <!-- SECCIÓN: NOTIFICACIONES -->
                    <section id="notificaciones" class="help-section <?= $seccionInicial === 'notificaciones' ? 'active' : '' ?>">
                        <h2><i class="bi bi-bell"></i> Notificaciones y recordatorios</h2>
                        <p>Las notificaciones avisan sobre revisiones, observaciones, asistencia y mensajes. Abra el
                            aviso para ir al registro relacionado y marque como leídas las notificaciones atendidas.</p>

                        <div class="guide-card">
                            <h3><i class="bi bi-inbox"></i> Recientes e historial personal</h3>
                            <ul>
                                <li><strong>Actividad reciente:</strong> muestra las notificaciones de los últimos
                                    siete días.</li>
                                <li><strong>Mis notificaciones:</strong> conserva el historial personal completo y
                                    permite recorrerlo por páginas.</li>
                                <li>El menú de avisos recientes no muestra notificaciones de más de 30 días; siguen
                                    disponibles en el historial personal y no se eliminan por dejar de ser recientes.</li>
                                <?php if (in_array($rolActual, ['admin', 'gerente_general'], true)): ?>
                                    <li><strong>Historial de notificaciones:</strong> permite consultar el historial
                                        global del sistema.</li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <div class="guide-card info">
                            <h3><i class="bi bi-calendar2-check"></i> Recordatorios de informes</h3>
                            <ul>
                                <li>Los informes semanales por revisar son normales durante los días 1 a 3; del día 4
                                    al 6 pasan a urgencia media y al llegar a la semana siguiente son muy urgentes.</li>
                                <li>Cuando tres o más informes llegan al día 4 sin revisión, se envía una notificación
                                    agrupada con los informes que requieren atención. Los pendientes muy urgentes
                                    generan un recordatorio diario.</li>
                                <li>El envío del informe semanal recibe un recordatorio el día 4 y avisos diarios al
                                    superar el día 7. Los informes diarios no generan este recordatorio de envío.</li>
                                <li>Las observaciones tienen tres días hábiles para subsanarse; el día 4 se recuerda y,
                                    desde el día 7, se recuerda diariamente.</li>
                                <li>Los recordatorios de informes de un destinatario se agrupan en una notificación
                                    diaria cuando coinciden el mismo día.</li>
                            </ul>
                        </div>

                        <a class="help-module-link" href="<?= $urlModulo('notificaciones/gestionNotificaciones') ?>">
                            <i class="bi bi-box-arrow-up-right"></i> Ir a Notificaciones
                        </a>
                    </section>

                    <?php if ($puedeRevisar): ?>
                        <!-- SECCIÓN: REVISIÓN -->
                        <section id="revision" class="help-section <?= $seccionInicial === 'revision' ? 'active' : '' ?>">
                            <h2><i class="bi bi-clipboard-check"></i> Revisión y observaciones</h2>
                            <p>El revisor evalúa los informes enviados, registra observaciones por sección y aprueba
                                cuando todo está conforme.</p>

                            <div class="guide-step">
                                <div class="step-number">1</div>
                                <div class="step-content">
                                    <h3>Filtre la bandeja</h3>
                                    <p>En <strong>Revisar Informes</strong> use las pestañas <strong>Todos,
                                            Diarios, Semanales</strong> y el buscador para ubicar el informe. En
                                        pantallas grandes la tarjeta de revisión aparece a la derecha; en pantallas
                                        pequeñas se muestra debajo del contenido.</p>
                                </div>
                            </div>

                            <div class="guide-step">
                                <div class="step-number">2</div>
                                <div class="step-content">
                                    <h3>Revise el contenido</h3>
                                    <p>Abra el visor del informe y contraste las secciones con las evidencias. Puede
                                        consultar las versiones para ver la evolución del documento.</p>
                                </div>
                            </div>

                            <div class="guide-step">
                                <div class="step-number">3</div>
                                <div class="step-content">
                                    <h3>Registre observaciones</h3>
                                    <p>Agregue una o varias observaciones indicando la <strong>sección</strong>, la
                                        <strong>prioridad</strong> y una descripción precisa. Al guardarlas, se conserva
                                        una nueva versión observada y el autor debe corregir sobre la versión siguiente.
                                        Si se observa un informe semanal, también se versionan y observan los informes
                                        diarios asociados a ese usuario, proyecto y semana.</p>
                                </div>
                            </div>

                            <div class="guide-step">
                                <div class="step-number">4</div>
                                <div class="step-content">
                                    <h3>Cierre observaciones y apruebe</h3>
                                    <p>Cuando el autor subsana, el revisor puede <strong>cerrar</strong> cada observación
                                        atendida o <strong>reabrirla</strong> si aún no está resuelta. El botón
                                        <strong>Aprobar Informe</strong> se habilita solo cuando no quedan observaciones
                                        abiertas.</p>
                                </div>
                            </div>

                            <div class="guide-card warn">
                                <h3><i class="bi bi-exclamation-octagon"></i> Aprobación bloqueada</h3>
                                <p>Si el botón de aprobación está deshabilitado, revise la lista de observaciones: debe
                                    cerrar o resolver todas las pendientes antes de aprobar. La aprobación registra la
                                    versión final del informe.</p>
                            </div>

                            <div class="guide-card info">
                                <h3><i class="bi bi-arrow-repeat"></i> Comunicación con el autor</h3>
                                <p>El autor ve las observaciones en el editor del informe y puede responderlas o
                                    subsanarlas. Mantenga las indicaciones claras y vinculadas a la sección correcta
                                    para agilizar la corrección.</p>
                            </div>

                            <div class="guide-card warn">
                                <h3><i class="bi bi-hourglass-split"></i> Prioridad de revisión</h3>
                                <p>Los informes semanales se consideran normales durante los días 1 a 3 desde el envío,
                                    de urgencia media entre los días 4 y 6, y muy urgentes al llegar a la semana
                                    siguiente o al cumplir 7 días. La bandeja presenta tarjetas por proyecto y ordena
                                    primero los que necesitan más atención; Gerencia General puede ver todos los
                                    proyectos y los demás revisores los que tienen asignados.</p>
                            </div>

                            <a class="help-module-link" href="<?= $urlModulo('informes/validarInforme') ?>">
                                <i class="bi bi-box-arrow-up-right"></i> Ir a Revisar Informes
                            </a>
                        </section>
                    <?php endif; ?>

                    <?php if ($puedeAdministrarUsuarios): ?>
                        <!-- SECCIÓN: USUARIOS -->
                        <section id="usuarios" class="help-section <?= $seccionInicial === 'usuarios' ? 'active' : '' ?>">
                            <h2><i class="bi bi-people"></i> Usuarios y asignaciones</h2>
                            <p>La gestión de usuarios está disponible para los roles administrativos autorizados.
                                Desde la lista se puede buscar colaboradores y resolver sus asignaciones habituales.</p>

                            <div class="guide-card">
                                <h3><i class="bi bi-person-plus"></i> Alta y actualización</h3>
                                <ul>
                                    <li>Complete nombres, apellidos, DNI (8 dígitos), correo válido y único, rol, área,
                                        horario, uno o varios proyectos y contraseña inicial. El celular es opcional; si se registra,
                                        debe contener 9 dígitos. El cargo también es opcional.</li>
                                    <li>Verifique el estado <strong>Activo</strong>; un usuario inactivo no puede marcar
                                        asistencia.</li>
                                    <li>Si se crea un proyecto desde el alta rápida, Gerencia General debe completar
                                        sus coordenadas y radio antes de habilitar la marcación GPS.</li>
                                    <li>Los roles de revisión acceden a su bandeja; Empresa está reservada a Gerencia
                                        General.</li>
                                </ul>
                            </div>

                            <div class="guide-card">
                                <h3><i class="bi bi-building"></i> Asignaciones de proyecto</h3>
                                <ul>
                                    <li>Asigne uno o más proyectos existentes desde las acciones de gestión de
                                        usuarios.</li>
                                    <li>La asistencia y los informes se vinculan al proyecto en el que se realizó el
                                        trabajo.</li>
                                    <li>Gerencia General mantiene las coordenadas, radios y fechas de vigencia desde
                                        Empresa.</li>
                                </ul>
                            </div>

                            <div class="guide-card info">
                                <h3><i class="bi bi-diagram-3"></i> Una persona, varios proyectos</h3>
                                <p>La asignación admite varios proyectos activos por colaborador. Use la asignación
                                    rápida para agregar o retirar proyectos; las coordenadas, radios y fechas de
                                    vigencia del proyecto se mantienen desde Empresa, accesible solo a Gerencia
                                    General.</p>
                                <p>Si necesita corregir las asignaciones de área o cargo, use las acciones directas
                                    de la lista de usuarios para evitar cambiar de módulo sin contexto.</p>
                            </div>

                            <div class="guide-card warn">
                                <h3><i class="bi bi-person-slash"></i> Suspender una cuenta</h3>
                                <p>Suspender una cuenta conserva el historial del colaborador. Antes de desactivar un
                                    usuario, revise que no tenga informes en revisión. Los cambios
                                    de rol afectan el acceso a la revisión y a la administración; documente el motivo del
                                    cambio.</p>
                            </div>

                            <div class="guide-card">
                                <h3><i class="bi bi-list-ol"></i> Listas y páginas</h3>
                                <p>Use el buscador y los filtros para encontrar al colaborador. En los listados
                                    paginados, el texto <strong>Mostrando 40 a 60 de 137</strong> indica el rango
                                    visible y el total; utilice los controles de página para continuar.</p>
                            </div>

                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <a class="help-module-link" href="<?= $urlModulo('adminUsuarios/gestionUsuarios') ?>">
                                    <i class="bi bi-people"></i> Gestionar usuarios
                                </a>
                                <a class="help-module-link" href="<?= $urlModulo('adminUsuarios/suspenderUsuarios') ?>">
                                    <i class="bi bi-person-slash"></i> Suspensiones
                                </a>
                                <a class="help-module-link" href="<?= $urlModulo('adminUsuarios/AsignacionHorario') ?>">
                                    <i class="bi bi-calendar2-week"></i> Proyectos y horarios
                                </a>
                            </div>
                        </section>
                    <?php endif; ?>

                    <?php if ($puedeGestionarEmpresa): ?>
                        <!-- SECCIÓN: EMPRESA -->
                        <section id="empresa" class="help-section <?= $seccionInicial === 'empresa' ? 'active' : '' ?>">
                            <h2><i class="bi bi-buildings"></i> Empresa</h2>
                            <p>La estructura de la empresa está reservada a <strong>Gerencia General</strong>. Desde
                                aquí se mantienen las áreas, cargos, roles y proyectos que utiliza la operación.</p>

                            <div class="guide-card">
                                <h3><i class="bi bi-diagram-3"></i> Áreas y cargos</h3>
                                <p>Revise y mantenga los nombres y estados de las áreas y cargos antes de asignarlos
                                    a los usuarios. Los cambios en la estructura afectan las opciones disponibles en
                                    las asignaciones de personal.</p>
                            </div>

                            <div class="guide-card info">
                                <h3><i class="bi bi-geo-alt"></i> Proyectos y vigencia</h3>
                                <p>En cada proyecto mantenga actualizadas las fechas de inicio y fin, su estado, las
                                    coordenadas y el radio de marcación. Las coordenadas se usan para validar
                                    asistencia; las fechas vigentes determinan cuándo se pueden generar informes.
                                    Marque correctamente los proyectos concluidos para evitar nuevos informes fuera
                                    de su periodo.</p>
                            </div>

                            <div class="guide-card">
                                <h3><i class="bi bi-list-ol"></i> Listados paginados</h3>
                                <p>Los listados de áreas, cargos y proyectos muestran el rango visible y el total
                                    (por ejemplo, <strong>40 a 60 de 137</strong>). Use la búsqueda y la paginación
                                    para recorrer resultados sin perder el contexto.</p>
                            </div>

                            <a class="help-module-link" href="<?= $urlModulo('adminEmpresa/gestionEmpresa') ?>">
                                <i class="bi bi-box-arrow-up-right"></i> Gestionar empresa
                            </a>
                        </section>
                    <?php endif; ?>

                    <!-- SECCIÓN: FAQ -->
                    <section id="faq" class="help-section <?= $seccionInicial === 'faq' ? 'active' : '' ?>">
                        <h2><i class="bi bi-question-circle"></i> Preguntas Frecuentes</h2>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Qué hago si olvidé marcar mi salida?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>Comuníquese con su supervisor o con el administrador de oficina para que registren la
                                    corrección manual. Si corresponde, también puede justificar la incidencia desde el
                                    módulo de justificaciones.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                El sistema dice que estoy fuera de zona pero estoy en obra.
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>Puede deberse a interferencias del GPS. Salga a un espacio abierto, active la
                                    ubicación en modo de alta precisión, refresque la página e intente nuevamente. Si
                                    persiste, solicite al administrador que verifique las coordenadas y el radio del
                                    proyecto.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Cómo sé si mi justificación fue aprobada?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>En el módulo de justificaciones verá el estado <strong>Pendiente</strong>,
                                    <strong>Aprobado</strong> o <strong>Rechazado</strong>. Al aprobarse, la asistencia
                                    cambia automáticamente a <strong>Justificada</strong>.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Por qué no se creó mi informe de hoy?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>Verifique si hoy es sábado o domingo: esos días no hay creación automática. Si laboró,
                                    marque su asistencia manual y luego genere el informe desde la tarjeta
                                    <strong>Asistencia registrada sin informe</strong>. Si es un día hábil, confirme que
                                    su asistencia esté marcada; si no lo está, use <strong>Generar informe de este
                                        día</strong> con el motivo correspondiente.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Cuál es la diferencia entre guardar y guardar versión?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p><strong>Guardar</strong> conserva los cambios. Durante una corrección, el borrador se
                                    registra como una versión nueva. <strong>Guardar versión</strong> crea un snapshot
                                    inmutable del contenido actual, con autor, fecha y comentario opcional, que luego
                                    puede consultarse y compararse.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Puedo editar un informe ya aprobado?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>No. Un informe aprobado conserva su versión final y no se edita directamente. Si
                                    necesita una corrección, debe seguir el flujo de revisión con el revisor para dejar
                                    trazabilidad del cambio.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Por qué no puedo aprobar un informe?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>La aprobación se bloquea mientras existan observaciones abiertas. Cierre las
                                    observaciones atendidas o reabra las que aún requieran corrección. Cuando todas estén
                                    cerradas, el botón <strong>Aprobar Informe</strong> se habilitará.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Dónde consulto mis informes anteriores?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>En <strong>Informes → Mis Informes</strong> para el historial personal, o en
                                    <strong>Historial Maestro</strong> si su rol tiene acceso a la consulta de todo el
                                    personal. Puede filtrar por tipo, proyecto, origen y fechas.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Puedo estar asignado a varios proyectos?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>Sí. La asistencia se valida contra cualquiera de sus proyectos activos y el
                                    informe debe corresponder al proyecto donde realizó el trabajo. Si falta una
                                    asignación, contacte a un administrador de usuarios.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Qué hago si no puedo obtener mi ubicación?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>Active la ubicación precisa y vuelva a intentarlo. Si el navegador no logra
                                    obtenerla, use la marcación de emergencia, elija el proyecto asignado y describa
                                    el motivo con 10 a 500 caracteres. Se registrará la marcación y se avisará a los
                                    responsables. Esta opción no sirve para saltar una validación que confirma que
                                    está fuera del radio del proyecto.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Por qué no puedo generar un informe de una semana anterior?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>La generación debe estar dentro de las fechas vigentes del proyecto y, para
                                    regularizar fechas pasadas, dentro del límite de 30 días. Si el proyecto terminó
                                    antes de esa semana, no se permite crear un informe nuevo para ese periodo.</p>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button class="faq-question" type="button">
                                ¿Dónde están las notificaciones de más de 30 días?
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="faq-answer">
                                <p>Ya no aparecen en la lista de avisos recientes, pero siguen en
                                    <strong>Mis notificaciones</strong>, que conserva el historial personal completo.</p>
                            </div>
                        </div>

                        <div class="guide-card info" style="margin-top: 24px;">
                            <h3><i class="bi bi-headset"></i> ¿No encuentra la respuesta?</h3>
                            <p>Comuníquese con el administrador del sistema o con su jefe inmediato. Indique el módulo,
                                    la fecha y el mensaje exacto que aparece para facilitar el soporte.</p>
                        </div>
                    </section>

                </div>
            </div>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        (function () {
            const secciones = Array.from(document.querySelectorAll('.help-section'));
            const enlacesSeccion = Array.from(document.querySelectorAll('[data-section]'));
            const buscador = document.getElementById('helpSearch');
            const resultados = document.getElementById('helpSearchResults');
            const limpiar = document.getElementById('helpSearchClear');
            const contenedorBusqueda = document.getElementById('helpSearchWrap');

            const normalizar = (texto) => (texto || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');

            function mostrarSeccion(id, actualizarUrl) {
                if (!document.getElementById(id)) {
                    return;
                }

                secciones.forEach((seccion) => {
                    seccion.classList.toggle('active', seccion.id === id);
                });

                enlacesSeccion.forEach((enlace) => {
                    const activo = enlace.dataset.section === id;
                    enlace.classList.toggle('active', activo);
                    if (activo) {
                        enlace.setAttribute('aria-current', 'true');
                    } else {
                        enlace.removeAttribute('aria-current');
                    }
                });

                if (actualizarUrl) {
                    const url = window.location.pathname + '?uri=ayudas/gestionAyudas&seccion=' + encodeURIComponent(id);
                    window.history.replaceState(null, '', url);
                }

                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            window.showSection = (id) => mostrarSeccion(id, true);

            enlacesSeccion.forEach((enlace) => {
                enlace.addEventListener('click', (evento) => {
                    evento.preventDefault();
                    mostrarSeccion(enlace.dataset.section, true);
                });
            });

            const parametros = new URLSearchParams(window.location.search);
            const solicitada = (window.location.hash || '').replace('#', '') || parametros.get('seccion');
            if (solicitada && document.getElementById(solicitada)) {
                mostrarSeccion(solicitada, false);
            }

            function ocultarResultados() {
                resultados.hidden = true;
                resultados.innerHTML = '';
                buscador.setAttribute('aria-expanded', 'false');
            }

            function limpiarBuscador(enfocar) {
                buscador.value = '';
                limpiar.hidden = true;
                ocultarResultados();
                if (enfocar) {
                    buscador.focus();
                }
            }

            function tituloBloque(bloque, seccion) {
                const propio = bloque.querySelector('.faq-question, h3, h4');
                if (propio) {
                    return propio.textContent.replace(/\s+/g, ' ').trim();
                }
                const tituloSeccion = seccion.querySelector('h2');
                return tituloSeccion ? tituloSeccion.textContent.replace(/\s+/g, ' ').trim() : 'Contenido';
            }

            function crearResultado(seccion, bloque, consulta) {
                const tituloSeccion = (seccion.querySelector('h2')?.textContent || 'Ayuda')
                    .replace(/\s+/g, ' ').trim();
                const texto = (bloque.textContent || '').replace(/\s+/g, ' ').trim();
                const primerToken = normalizar(consulta).split(/\s+/).filter((token) => token.length >= 2)[0] || '';
                const posicion = primerToken !== '' ? normalizar(texto).indexOf(primerToken) : -1;
                let fragmento = texto;

                if (posicion > 0) {
                    const indice = texto.toLowerCase().indexOf(primerToken);
                    const inicio = Math.max(0, (indice >= 0 ? indice : 0) - 50);
                    fragmento = (inicio > 0 ? '…' : '') + texto.slice(inicio, inicio + 150)
                        + (texto.length > inicio + 150 ? '…' : '');
                } else if (texto.length > 160) {
                    fragmento = texto.slice(0, 160) + '…';
                }

                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'help-result';
                boton.setAttribute('role', 'option');

                const titulo = document.createElement('span');
                titulo.className = 'help-result-title';
                titulo.textContent = tituloBloque(bloque, seccion);

                const seccionTexto = document.createElement('span');
                seccionTexto.className = 'help-result-section';
                seccionTexto.textContent = tituloSeccion;

                const resumen = document.createElement('span');
                resumen.className = 'help-result-snippet';
                resumen.textContent = fragmento;

                boton.append(titulo, seccionTexto, resumen);

                boton.addEventListener('click', () => {
                    mostrarSeccion(seccion.id, true);

                    if (bloque.classList.contains('faq-item')) {
                        const respuesta = bloque.querySelector('.faq-answer');
                        if (respuesta && !respuesta.classList.contains('open')) {
                            bloque.querySelector('.faq-question')?.click();
                        }
                    }

                    limpiarBuscador(false);
                    setTimeout(() => {
                        bloque.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 120);
                });

                return boton;
            }

            function ejecutarBusqueda() {
                const consulta = buscador.value.trim();
                limpiar.hidden = consulta === '';
                resultados.innerHTML = '';

                if (normalizar(consulta).length < 2) {
                    ocultarResultados();
                    return;
                }

                const encontrados = [];
                const tokens = normalizar(consulta).split(/\s+/).filter((token) => token.length >= 2);
                secciones.forEach((seccion) => {
                    seccion.querySelectorAll('.guide-card, .guide-step, .faq-item, .info-card')
                        .forEach((bloque) => {
                            const contenido = normalizar(bloque.textContent);
                            if (tokens.length > 0 && tokens.every((token) => contenido.includes(token))) {
                                encontrados.push({ seccion, bloque });
                            }
                        });
                });

                if (encontrados.length === 0) {
                    const vacio = document.createElement('div');
                    vacio.className = 'help-search-empty';
                    vacio.textContent = 'No se encontraron resultados para “' + consulta
                        + '”. Pruebe con otra palabra o revise las preguntas frecuentes.';
                    resultados.appendChild(vacio);
                } else {
                    encontrados.slice(0, 10).forEach((item) => {
                        resultados.appendChild(crearResultado(item.seccion, item.bloque, consulta));
                    });

                    if (encontrados.length > 10) {
                        const resto = document.createElement('div');
                        resto.className = 'help-search-empty';
                        resto.textContent = 'Mostrando 10 de ' + encontrados.length
                            + ' resultados. Escriba una palabra más específica para acotar la búsqueda.';
                        resultados.appendChild(resto);
                    }
                }

                resultados.hidden = false;
                buscador.setAttribute('aria-expanded', 'true');
            }

            buscador.addEventListener('input', ejecutarBusqueda);
            buscador.addEventListener('focus', () => {
                if (buscador.value.trim().length >= 2) {
                    ejecutarBusqueda();
                }
            });
            buscador.addEventListener('keydown', (evento) => {
                if (evento.key === 'Escape') {
                    limpiarBuscador(true);
                }
            });
            limpiar.addEventListener('click', () => limpiarBuscador(true));

            document.addEventListener('click', (evento) => {
                if (!contenedorBusqueda.contains(evento.target)) {
                    ocultarResultados();
                }
            });

            // Acordeón de preguntas frecuentes
            document.querySelectorAll('.faq-question').forEach((boton) => {
                boton.addEventListener('click', () => {
                    const respuesta = boton.nextElementSibling;
                    const icono = boton.querySelector('i');
                    const abierta = respuesta.classList.contains('open');

                    document.querySelectorAll('.faq-answer').forEach((otra) => {
                        if (otra !== respuesta && otra.classList.contains('open')) {
                            otra.classList.remove('open');
                            const otroIcono = otra.previousElementSibling?.querySelector('i');
                            if (otroIcono) {
                                otroIcono.classList.remove('bi-chevron-up');
                                otroIcono.classList.add('bi-chevron-down');
                            }
                        }
                    });

                    respuesta.classList.toggle('open', !abierta);
                    if (icono) {
                        icono.classList.toggle('bi-chevron-up', !abierta);
                        icono.classList.toggle('bi-chevron-down', abierta);
                    }
                });
            });
        })();
    </script>
</body>

</html>
