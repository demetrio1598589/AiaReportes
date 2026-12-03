<?php
/**
 * Vista unificada de alta y edición integral de usuario (P3).
 * Recibe del controlador:
 * - $usuario: null en alta, arreglo con asociaciones en edición.
 * - $roles, $cargos, $areas, $horarios, $proyectos.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', '/');
}

$esEdicion = !empty($usuario);
$idEdicion = $esEdicion ? (int) $usuario['id_usuario'] : 0;
$returnRoute = app_navigation_return_route('adminUsuarios', 'adminUsuarios/gestionUsuarios');

$texto = static function (array $origen, string $clave, string $defecto = ''): string {
    return htmlspecialchars((string) ($origen[$clave] ?? $defecto), ENT_QUOTES, 'UTF-8');
};

$cargoActualId = (int) ($usuario['cargo_activo']['id_cargo'] ?? 0);
$areaActualId = (int) ($usuario['area_principal']['id_area'] ?? 0);
$horarioActualId = (int) ($usuario['horario_activo']['id_tipo_horario'] ?? 0);
$proyectosActualesIds = array_map(
    static fn(array $proyecto): int => (int) $proyecto['id_proyecto'],
    $usuario['proyectos'] ?? []
);
$areasSecundariasIds = array_map(
    static fn(array $area): int => (int) $area['id_area'],
    $usuario['areas_secundarias'] ?? []
);

$fotoActual = trim((string) ($usuario['foto_perfil'] ?? 'default_user.png'));
$fotoUrl = BASE_PATH . 'public/img/user-icon.png';
if ($fotoActual !== '' && $fotoActual !== 'default_user.png' && $fotoActual !== 'user-icon.png') {
    $rutaFisica = dirname(__DIR__, 2) . '/public/Uploads/perfiles/' . $fotoActual;
    if (is_file($rutaFisica)) {
        $fotoUrl = BASE_PATH . 'public/Uploads/perfiles/' . rawurlencode($fotoActual);
    }
}

$endpoint = $esEdicion
    ? BASE_PATH . 'index.php?uri=adminUsuarios/procesarEdicionIntegral'
    : BASE_PATH . 'index.php?uri=adminUsuarios/procesarAltaIntegral';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esEdicion ? 'Editar usuario' : 'Alta integral de usuario' ?> - AiaReportes</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/footer.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
    <script>
        window.BASE_PATH = '<?= BASE_PATH ?>';
    </script>
    <style>
        .ua-page {
            display: grid;
            gap: var(--aia-space-5);
            min-width: 0;
        }

        .ua-layout,
        .ua-form-column,
        .ua-section {
            min-width: 0;
        }

        .ua-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 320px;
            gap: var(--aia-space-5);
            align-items: start;
        }

        .ua-form-column {
            display: grid;
            gap: var(--aia-space-5);
            min-width: 0;
        }

        .ua-section {
            background: var(--aia-surface);
            border: 1px solid var(--aia-border);
            border-radius: var(--aia-radius-lg);
            box-shadow: var(--aia-shadow-xs);
            padding: var(--aia-space-6);
        }

        .ua-section-head {
            display: flex;
            align-items: flex-start;
            gap: var(--aia-space-3);
            margin-bottom: var(--aia-space-5);
        }

        .ua-section-icon {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            border-radius: var(--aia-radius-md);
            background: var(--aia-primary-100);
            color: var(--aia-primary);
            font-size: 1.2rem;
        }

        .ua-section-head h3 {
            margin: 0;
            font-size: 1.05rem;
            color: var(--aia-text);
        }

        .ua-section-head p {
            margin: 2px 0 0;
            color: var(--aia-muted);
            font-size: var(--aia-text-sm);
        }

        .ua-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: var(--aia-space-4);
        }

        .ua-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .ua-field--full {
            grid-column: 1 / -1;
        }

        .ua-field label {
            font-size: var(--aia-text-sm);
            font-weight: 600;
            color: var(--aia-text-soft);
        }

        .ua-field label .req {
            color: var(--aia-danger);
        }

        .ua-field input,
        .ua-field select,
        .ua-field textarea {
            width: 100%;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid var(--aia-border-strong);
            border-radius: var(--aia-radius-sm);
            background: var(--aia-surface);
            color: var(--aia-text);
            font: inherit;
            font-size: var(--aia-text-sm);
            transition: border-color var(--aia-transition), box-shadow var(--aia-transition);
        }

        .ua-field textarea {
            min-height: 84px;
            resize: vertical;
        }

        .ua-field input:focus,
        .ua-field select:focus,
        .ua-field textarea:focus {
            outline: none;
            border-color: var(--aia-primary-500);
            box-shadow: 0 0 0 3px rgba(26, 73, 135, 0.14);
        }

        .ua-field .is-invalid {
            border-color: var(--aia-danger);
            box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.12);
        }

        @keyframes ua-invalid-flash {
            0%, 100% {
                border-color: var(--aia-danger);
                background-color: #fff;
                box-shadow: 0 0 0 0 rgba(185, 28, 28, 0.08);
            }

            50% {
                border-color: #b91c1c;
                background-color: #fee2e2;
                box-shadow: 0 0 0 4px rgba(185, 28, 28, 0.18);
            }
        }

        .ua-field.ua-field-invalid label {
            color: var(--aia-danger);
        }

        .ua-field.ua-field-invalid input,
        .ua-field.ua-field-invalid select,
        .ua-field.ua-field-invalid textarea {
            animation: ua-invalid-flash 700ms ease-in-out 4;
        }

        @media (prefers-reduced-motion: reduce) {
            .ua-field.ua-field-invalid input,
            .ua-field.ua-field-invalid select,
            .ua-field.ua-field-invalid textarea {
                animation: none;
                background-color: #fee2e2;
            }
        }

        .ua-field-error {
            min-height: 1em;
            color: var(--aia-danger);
            font-size: var(--aia-text-xs);
        }

        .ua-help {
            color: var(--aia-muted);
            font-size: var(--aia-text-xs);
        }

        .ua-select-row {
            display: flex;
            gap: var(--aia-space-2);
            align-items: stretch;
        }

        .ua-select-row select {
            flex: 1;
            min-width: 0;
        }

        .ua-btn-add {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 0 12px;
            min-height: 44px;
            border: 1px dashed var(--aia-primary-500);
            border-radius: var(--aia-radius-sm);
            background: var(--aia-primary-100);
            color: var(--aia-primary);
            font-weight: 700;
            font-size: var(--aia-text-xs);
            cursor: pointer;
            transition: background var(--aia-transition), color var(--aia-transition);
        }

        .ua-btn-add:hover {
            background: var(--aia-primary);
            color: #fff;
        }

        .ua-pass-row {
            display: flex;
            align-items: stretch;
            gap: var(--aia-space-2);
            flex-wrap: wrap;
        }

        .ua-pass-row input {
            flex: 1 1 180px;
            min-width: 0;
        }

        .ua-btn-soft {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 0 14px;
            border: 1px solid var(--aia-border-strong);
            border-radius: var(--aia-radius-sm);
            background: var(--aia-surface);
            color: var(--aia-primary);
            font: inherit;
            font-size: var(--aia-text-xs);
            font-weight: 700;
            cursor: pointer;
            transition: background var(--aia-transition), color var(--aia-transition),
                transform var(--aia-transition), box-shadow var(--aia-transition);
        }

        .ua-btn-soft:hover:not(:disabled) {
            background: var(--aia-primary-100);
        }

        .ua-btn-soft:active:not(:disabled) {
            transform: translateY(1px) scale(0.98);
        }

        .ua-btn-soft:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .ua-btn-soft.is-copied {
            background: var(--aia-success-soft);
            border-color: #86efac;
            color: var(--aia-success);
        }

        .ua-pass-preview {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin: 0;
            padding: 8px 12px;
            border: 1px dashed var(--aia-primary-500);
            border-radius: var(--aia-radius-sm);
            background: var(--aia-primary-100);
            color: var(--aia-text-soft);
            font-size: var(--aia-text-xs);
        }

        .ua-pass-preview[hidden] {
            display: none;
        }

        .ua-pass-preview code {
            padding: 2px 10px;
            border-radius: var(--aia-radius-sm);
            background: #fff;
            color: var(--aia-primary);
            font-family: "Consolas", "Menlo", monospace;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            overflow-wrap: anywhere;
        }

        .ua-optional {
            border: 1px dashed var(--aia-border-strong);
            border-radius: var(--aia-radius-sm);
            background: var(--aia-surface-muted);
        }

        .ua-optional > summary {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 11px 12px;
            color: var(--aia-text-soft);
            font-size: var(--aia-text-sm);
            font-weight: 700;
            cursor: pointer;
            list-style: none;
            user-select: none;
        }

        .ua-optional > summary::-webkit-details-marker {
            display: none;
        }

        .ua-optional > summary::before {
            content: "▸";
            display: inline-block;
            color: var(--aia-primary);
            transition: transform var(--aia-transition);
        }

        .ua-optional[open] > summary::before {
            transform: rotate(90deg);
        }

        .ua-optional-body {
            display: grid;
            gap: var(--aia-space-2);
            padding: 0 12px 12px;
        }

        .ua-optional-body .ua-check-grid {
            background: var(--aia-surface);
        }

        .ua-check-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: var(--aia-space-2);
            padding: var(--aia-space-3);
            border: 1px solid var(--aia-border);
            border-radius: var(--aia-radius-sm);
            background: var(--aia-surface-muted);
            max-height: 190px;
            overflow: auto;
        }

        .ua-check {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: var(--aia-text-sm);
            color: var(--aia-text-soft);
        }

        .ua-check input {
            width: 16px;
            height: 16px;
            accent-color: var(--aia-primary);
        }

        .ua-check input:disabled + span {
            color: var(--aia-muted);
            text-decoration: line-through;
        }

        .ua-photo-row {
            display: flex;
            align-items: center;
            gap: var(--aia-space-4);
            flex-wrap: wrap;
        }

        .ua-photo {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--aia-primary-100);
            background: var(--aia-surface-muted);
        }

        .ua-photo-info {
            flex: 1 1 200px;
            min-width: 0;
        }

        .ua-photo-info input[type="file"] {
            width: 100%;
            max-width: 100%;
            padding: 8px;
            background: var(--aia-surface-muted);
        }

        .ua-summary {
            position: sticky;
            top: calc(var(--aia-header-height) + var(--aia-space-4));
            background: var(--aia-surface);
            border: 1px solid var(--aia-border);
            border-radius: var(--aia-radius-lg);
            box-shadow: var(--aia-shadow-sm);
            padding: var(--aia-space-5);
        }

        .ua-summary h3 {
            margin: 0 0 var(--aia-space-4);
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .ua-summary-list {
            display: grid;
            gap: 10px;
            margin: 0;
        }

        .ua-summary-item {
            display: grid;
            gap: 2px;
            padding-bottom: 10px;
            border-bottom: 1px dashed var(--aia-border);
        }

        .ua-summary-item:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .ua-summary-item dt {
            color: var(--aia-muted);
            font-size: var(--aia-text-xs);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .ua-summary-item dd {
            margin: 0;
            color: var(--aia-text);
            font-size: var(--aia-text-sm);
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .ua-status-dot {
            display: inline-block;
            width: 9px;
            height: 9px;
            margin-right: 7px;
            border-radius: 50%;
            background: #dc2626;
            vertical-align: 1px;
        }

        .ua-status-dot[hidden] {
            display: none;
        }

        .ua-summary-actions {
            display: grid;
            gap: var(--aia-space-2);
            margin-top: var(--aia-space-5);
        }

        .ua-history-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: var(--aia-space-4);
        }

        .ua-history-block {
            border: 1px solid var(--aia-border);
            border-radius: var(--aia-radius-sm);
            padding: var(--aia-space-3);
            background: var(--aia-surface-muted);
            min-width: 0;
        }

        .ua-history-block h4 {
            margin: 0 0 var(--aia-space-2);
            font-size: var(--aia-text-sm);
            color: var(--aia-text-soft);
        }

        .ua-history-list {
            margin: 0;
            padding: 0;
            list-style: none;
            display: grid;
            gap: 6px;
        }

        .ua-history-list li {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            font-size: var(--aia-text-xs);
            color: var(--aia-text-soft);
            overflow-wrap: anywhere;
        }

        .ua-badge {
            flex: 0 0 auto;
            padding: 1px 7px;
            border-radius: var(--aia-radius-pill);
            font-size: 0.68rem;
            font-weight: 700;
            background: var(--aia-border);
            color: var(--aia-text-soft);
        }

        .ua-badge--active {
            background: var(--aia-success-soft);
            color: var(--aia-success);
        }

        .ua-empty {
            color: var(--aia-muted);
            font-size: var(--aia-text-xs);
            font-style: italic;
        }

        .ua-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 10px 18px;
            border-radius: var(--aia-radius-sm);
            border: 1px solid transparent;
            font: inherit;
            font-weight: 700;
            font-size: var(--aia-text-sm);
            text-decoration: none;
            cursor: pointer;
            transition: filter var(--aia-transition), background var(--aia-transition),
                transform var(--aia-transition), box-shadow var(--aia-transition);
        }

        .ua-btn:active:not(:disabled) {
            transform: translateY(2px) scale(0.985);
            box-shadow: inset 0 3px 8px rgba(15, 23, 42, 0.18);
            filter: brightness(0.96);
        }

        #btnGuardarIntegral:active:not(:disabled) {
            animation: ua-press 180ms ease;
        }

        @keyframes ua-press {
            0% {
                transform: scale(1);
            }
            55% {
                transform: scale(0.96);
            }
            100% {
                transform: translateY(2px) scale(0.985);
            }
        }

        .ua-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .ua-btn--primary {
            background: var(--aia-primary);
            color: #fff;
        }

        .ua-btn--primary:hover:not(:disabled) {
            filter: brightness(1.12);
        }

        .ua-btn--ghost {
            background: var(--aia-surface);
            border-color: var(--aia-border-strong);
            color: var(--aia-text-soft);
        }

        .ua-btn--ghost:hover {
            background: var(--aia-surface-muted);
        }

        .ua-alert {
            padding: 12px 16px;
            border-radius: var(--aia-radius-sm);
            font-size: var(--aia-text-sm);
            font-weight: 600;
            border: 1px solid transparent;
        }

        .ua-alert-success {
            background: var(--aia-success-soft);
            color: var(--aia-success);
            border-color: #bbf7d0;
        }

        .ua-alert-error {
            background: var(--aia-danger-soft);
            color: var(--aia-danger);
            border-color: #fecaca;
        }

        .ua-alert-info {
            background: var(--aia-info-soft);
            color: var(--aia-info);
            border-color: #bae6fd;
        }

        .ua-dialog {
            width: min(480px, calc(100vw - 32px));
            border: 0;
            border-radius: var(--aia-radius-lg);
            box-shadow: var(--aia-shadow-lg);
            padding: 0;
            color: var(--aia-text);
        }

        .ua-dialog::backdrop {
            background: rgba(15, 23, 42, 0.55);
        }

        .ua-dialog form {
            padding: var(--aia-space-6);
            display: grid;
            gap: var(--aia-space-4);
        }

        .ua-dialog h3 {
            margin: 0;
            font-size: 1.1rem;
        }

        .ua-dialog [hidden] {
            display: none !important;
        }

        .ua-dialog p {
            margin: 0;
            color: var(--aia-muted);
            font-size: var(--aia-text-sm);
        }

        .ua-dialog-actions {
            display: flex;
            justify-content: flex-end;
            gap: var(--aia-space-2);
            margin-top: var(--aia-space-2);
        }

        .ua-inline-error {
            color: var(--aia-danger);
            font-size: var(--aia-text-sm);
            min-height: 1em;
        }

        @media (max-width: 1100px) {
            .ua-layout {
                grid-template-columns: 1fr;
            }

            .ua-summary {
                position: static;
            }

            .ua-summary-actions {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 720px) {
            .ua-section {
                padding: var(--aia-space-4);
            }

            .ua-grid {
                grid-template-columns: 1fr;
            }

            .ua-summary-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>
                    <i class="bi <?= $esEdicion ? 'bi-person-gear' : 'bi-person-plus-fill' ?>"></i>
                    <?= $esEdicion ? 'Editar usuario' : 'Registrar nuevo usuario' ?>
                </h2>
                <p>
                    <?= $esEdicion
                        ? 'Datos y asociaciones precargados. Corrija solo lo necesario y guarde en una sola operación.'
                        : 'Complete los datos personales, la cuenta y las asignaciones laborales en una sola pantalla.' ?>
                </p>
            </div>

            <div class="ua-page">
                <div id="alertaIntegral" class="ua-alert" role="alert" hidden></div>

                <form id="form-integral" class="ua-layout" method="post" enctype="multipart/form-data"
                    data-endpoint="<?= $endpoint ?>" data-edicion="<?= $esEdicion ? '1' : '0' ?>" novalidate>
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($esEdicion): ?>
                        <input type="hidden" name="id_usuario" value="<?= $idEdicion ?>">
                    <?php endif; ?>
                    <input type="hidden" name="foto_actual" value="<?= $texto($usuario ?? [], 'foto_perfil', 'default_user.png') ?>">

                    <div class="ua-form-column">
                        <section class="ua-section">
                            <div class="ua-section-head">
                                <span class="ua-section-icon"><i class="bi bi-person-vcard"></i></span>
                                <div>
                                    <h3>Datos personales</h3>
                                    <p>Información de identificación y contacto del colaborador.</p>
                                </div>
                            </div>

                            <div class="ua-grid">
                                <div class="ua-field">
                                    <label for="nombres">Nombres <span class="req">*</span></label>
                                    <input type="text" id="nombres" name="nombres" maxlength="100" required
                                        autocomplete="given-name" value="<?= $texto($usuario ?? [], 'nombres') ?>">
                                    <span class="ua-field-error" data-error-for="nombres"></span>
                                </div>

                                <div class="ua-field">
                                    <label for="apellidos">Apellidos <span class="req">*</span></label>
                                    <input type="text" id="apellidos" name="apellidos" maxlength="100" required
                                        autocomplete="family-name" value="<?= $texto($usuario ?? [], 'apellidos') ?>">
                                    <span class="ua-field-error" data-error-for="apellidos"></span>
                                </div>

                                <div class="ua-field">
                                    <label for="dni">DNI <span class="req">*</span></label>
                                    <input type="text" id="dni" name="dni" maxlength="8" inputmode="numeric"
                                        pattern="\d{8}" required value="<?= $texto($usuario ?? [], 'dni') ?>">
                                    <span class="ua-field-error" data-error-for="dni"></span>
                                </div>

                                <div class="ua-field">
                                    <label for="telefono">Celular</label>
                                    <input type="text" id="telefono" name="telefono" maxlength="9" inputmode="numeric"
                                        pattern="\d{9}"
                                        value="<?= $texto($usuario ?? [], 'telefono') ?>">
                                    <span class="ua-field-error" data-error-for="telefono"></span>
                                </div>

                                <div class="ua-field ua-field--full">
                                    <label for="correo">Correo electrónico <span class="req">*</span></label>
                                    <input type="email" id="correo" name="correo" maxlength="150" required
                                        autocomplete="email" value="<?= $texto($usuario ?? [], 'correo') ?>">
                                    <span class="ua-field-error" data-error-for="correo"></span>
                                </div>

                                <div class="ua-field">
                                    <label for="genero">Género</label>
                                    <?php $generoActual = $usuario['genero'] ?? 'Sin asignar'; ?>
                                    <select id="genero" name="genero">
                                        <?php foreach (['Sin asignar', 'Masculino', 'Femenino', 'Otro'] as $genero): ?>
                                            <option value="<?= $genero ?>" <?= $generoActual === $genero ? 'selected' : '' ?>>
                                                <?= $genero ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="ua-field">
                                    <label for="profesion">Profesión</label>
                                    <input type="text" id="profesion" name="profesion" maxlength="100"
                                        value="<?= $texto($usuario ?? [], 'profesion') ?>">
                                </div>

                                <div class="ua-field ua-field--full">
                                    <label for="direccion">Dirección</label>
                                    <input type="text" id="direccion" name="direccion" maxlength="255"
                                        autocomplete="street-address" value="<?= $texto($usuario ?? [], 'direccion') ?>">
                                </div>

                                <div class="ua-field ua-field--full">
                                    <label for="foto">Fotografía (opcional)</label>
                                    <div class="ua-photo-row">
                                        <img id="fotoPreview" class="ua-photo" src="<?= $fotoUrl ?>" alt="Vista previa de fotografía">
                                        <div class="ua-photo-info">
                                            <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/*">
                                            <p class="ua-help">JPG, PNG o WEBP. Tamaño máximo 2 MB.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="ua-section">
                            <div class="ua-section-head">
                                <span class="ua-section-icon"><i class="bi bi-shield-lock"></i></span>
                                <div>
                                    <h3>Cuenta y acceso</h3>
                                    <p>Rol, estado y credenciales iniciales del usuario.</p>
                                </div>
                            </div>

                            <div class="ua-grid">
                                <div class="ua-field">
                                    <label for="id_rol">Rol <span class="req">*</span></label>
                                    <select id="id_rol" name="id_rol" required>
                                        <option value="">Seleccione un rol...</option>
                                        <?php foreach ($roles as $rol): ?>
                                            <?php if (($rol['nombre_rol'] ?? '') === 'Admin') { continue; } ?>
                                            <option value="<?= (int) $rol['id_rol'] ?>"
                                                <?= (int) ($usuario['id_rol'] ?? 0) === (int) $rol['id_rol'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($rol['nombre_rol'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="ua-field-error" data-error-for="id_rol"></span>
                                </div>

                                <div class="ua-field">
                                    <label for="estado">Estado</label>
                                    <?php $estadoActual = $usuario['estado'] ?? 'Activo'; ?>
                                    <select id="estado" name="estado">
                                        <?php foreach (['Activo', 'Inactivo', 'Suspendido', 'Archivado'] as $estado): ?>
                                            <option value="<?= $estado ?>" <?= $estadoActual === $estado ? 'selected' : '' ?>>
                                                <?= $estado ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="ua-field">
                                    <label for="password">
                                        <?= $esEdicion ? 'Nueva contraseña' : 'Contraseña inicial' ?>
                                        <?php if (!$esEdicion): ?><span class="req">*</span><?php endif; ?>
                                    </label>
                                    <div class="ua-pass-row">
                                        <input type="password" id="password" name="password" minlength="6"
                                            <?= !$esEdicion ? 'required' : '' ?>
                                            maxlength="72" autocomplete="new-password"
                                            placeholder="<?= $esEdicion ? 'Dejar vacío para conservar la actual' : 'Mínimo 6 caracteres' ?>">
                                        <button type="button" class="ua-btn-soft" id="btnGenerarPassword"
                                            title="Generar una contraseña segura de 8 caracteres">
                                            <i class="bi bi-shuffle"></i> Generar
                                        </button>
                                        <button type="button" class="ua-btn-soft" id="btnCopiarPassword"
                                            title="Copiar la contraseña generada" disabled>
                                            <i class="bi bi-clipboard"></i> Copiar
                                        </button>
                                    </div>
                                    <p class="ua-pass-preview" id="passwordGeneradaPreview" hidden>
                                        <span>Contraseña generada:</span>
                                        <code id="passwordGeneradaTexto"></code>
                                    </p>
                                    <p class="ua-help">
                                        “Generar” crea una contraseña segura de 8 caracteres y completa ambos campos.
                                        Puede generar otra o copiarla para compartirla.
                                    </p>
                                    <span class="ua-field-error" data-error-for="password"></span>
                                </div>

                                <div class="ua-field">
                                    <label for="password_confirm">Confirmar contraseña</label>
                                    <input type="password" id="password_confirm" name="password_confirm" minlength="6"
                                        maxlength="72" autocomplete="new-password"
                                        placeholder="<?= $esEdicion ? 'Repita solo si va a cambiarla' : 'Repita la contraseña' ?>">
                                    <span class="ua-field-error" data-error-for="password_confirm"></span>
                                </div>
                            </div>
                        </section>

                        <section class="ua-section">
                            <div class="ua-section-head">
                                <span class="ua-section-icon"><i class="bi bi-diagram-3"></i></span>
                                <div>
                                    <h3>Asignación laboral</h3>
                                    <p>Cargo, área, horario y proyecto. Puede crear un catálogo faltante sin salir de esta vista.</p>
                                </div>
                            </div>

                            <div class="ua-grid">
                                <div class="ua-field">
                                    <label for="id_cargo">Cargo</label>
                                    <div class="ua-select-row">
                                        <select id="id_cargo" name="id_cargo">
                                            <option value="">Sin cargo asignado</option>
                                            <?php foreach ($cargos as $cargo): ?>
                                                <option value="<?= (int) $cargo['id_cargo'] ?>"
                                                    <?= $cargoActualId === (int) $cargo['id_cargo'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="ua-btn-add" data-catalogo="cargo" title="Crear nuevo cargo">
                                            <i class="bi bi-plus-lg"></i> Nuevo
                                        </button>
                                    </div>
                                </div>

                                <div class="ua-field">
                                    <label for="id_area">Área principal <span class="req">*</span></label>
                                    <div class="ua-select-row">
                                        <select id="id_area" name="id_area" required>
                                            <option value="">Sin área principal</option>
                                            <?php foreach ($areas as $area): ?>
                                                <option value="<?= (int) $area['id_area'] ?>"
                                                    <?= $areaActualId === (int) $area['id_area'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($area['nombre_area'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="ua-btn-add" data-catalogo="area" title="Crear nueva área">
                                            <i class="bi bi-plus-lg"></i> Nuevo
                                        </button>
                                    </div>
                                    <span class="ua-field-error" data-error-for="id_area"></span>
                                </div>

                                <div class="ua-field ua-field--full">
                                    <details class="ua-optional" id="areasSecundariasDetalle"
                                        <?= !empty($areasSecundariasIds) ? 'open' : '' ?>>
                                        <summary>
                                            Áreas secundarias (opcional)
                                        </summary>
                                        <div class="ua-optional-body">
                                            <div class="ua-check-grid" id="areasSecundarias">
                                                <?php foreach ($areas as $area): ?>
                                                    <?php $areaId = (int) $area['id_area']; ?>
                                                    <label class="ua-check">
                                                        <input type="checkbox" name="areas_secundarias[]" value="<?= $areaId ?>"
                                                            <?= in_array($areaId, $areasSecundariasIds, true) ? 'checked' : '' ?>
                                                            <?= $areaActualId === $areaId ? 'disabled' : '' ?>>
                                                        <span><?= htmlspecialchars($area['nombre_area'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <p class="ua-help">Expanda esta sección solo si el colaborador pertenece a más de un área. El área principal no se puede repetir como secundaria.</p>
                                        </div>
                                    </details>
                                </div>

                                <div class="ua-field">
                                    <label for="id_horario">Horario <span class="req">*</span></label>
                                    <div class="ua-select-row">
                                        <select id="id_horario" name="id_horario" required>
                                            <option value="">Sin horario asignado</option>
                                            <?php foreach ($horarios as $horario): ?>
                                                <option value="<?= (int) $horario['id_tipo_horario'] ?>"
                                                    <?= $horarioActualId === (int) $horario['id_tipo_horario'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($horario['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                    <?php if (!empty($horario['hora_entrada_esperada'])): ?>
                                                        (<?= substr($horario['hora_entrada_esperada'], 0, 5) ?> -
                                                        <?= substr($horario['hora_salida_esperada'] ?? '', 0, 5) ?>)
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="ua-btn-add" data-catalogo="horario" title="Crear nuevo horario">
                                            <i class="bi bi-plus-lg"></i> Nuevo
                                        </button>
                                    </div>
                                    <span class="ua-field-error" data-error-for="id_horario"></span>
                                </div>

                                <div class="ua-field">
                                    <label for="id_proyecto">Proyectos <span class="req">*</span></label>
                                    <div class="ua-select-row">
                                        <select id="id_proyecto" name="id_proyectos[]" multiple size="4" required
                                            aria-describedby="ayuda-proyectos">
                                            <?php foreach ($proyectos as $proyecto): ?>
                                                <option value="<?= (int) $proyecto['id_proyecto'] ?>"
                                                    <?= in_array((int) $proyecto['id_proyecto'], $proyectosActualesIds, true) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="ua-btn-add" data-catalogo="proyecto" title="Crear nuevo proyecto">
                                            <i class="bi bi-plus-lg"></i> Nuevo
                                        </button>
                                    </div>
                                    <span class="ua-help" id="ayuda-proyectos">Seleccione uno o varios proyectos. Use Ctrl o Cmd para elegir varios.</span>
                                    <span class="ua-field-error" data-error-for="id_proyectos"></span>
                                </div>
                            </div>
                        </section>

                        <?php if ($esEdicion): ?>
                            <section class="ua-section">
                                <div class="ua-section-head">
                                    <span class="ua-section-icon"><i class="bi bi-clock-history"></i></span>
                                    <div>
                                        <h3>Historial de asociaciones</h3>
                                        <p>Registros vigentes y anteriores del colaborador. No se eliminan al cambiar una asignación.</p>
                                    </div>
                                </div>

                                <div class="ua-history-grid">
                                    <div class="ua-history-block">
                                        <h4>Cargos</h4>
                                        <?php if (!empty($usuario['cargos'])): ?>
                                            <ul class="ua-history-list">
                                                <?php foreach ($usuario['cargos'] as $cargo): ?>
                                                    <li>
                                                        <span><?= htmlspecialchars($cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="ua-badge <?= $cargo['estado_cargo'] === 'Activo' ? 'ua-badge--active' : '' ?>">
                                                            <?= htmlspecialchars($cargo['estado_cargo'], ENT_QUOTES, 'UTF-8') ?>
                                                        </span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            <p class="ua-empty">Sin cargos registrados.</p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="ua-history-block">
                                        <h4>Horarios</h4>
                                        <?php if (!empty($usuario['horarios'])): ?>
                                            <ul class="ua-history-list">
                                                <?php foreach ($usuario['horarios'] as $horario): ?>
                                                    <li>
                                                        <span>
                                                            <?= htmlspecialchars($horario['nombre'], ENT_QUOTES, 'UTF-8') ?><br>
                                                            <small>
                                                                <?= htmlspecialchars((string) $horario['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?>
                                                                &rarr;
                                                                <?= !empty($horario['fecha_fin'])
                                                                    ? htmlspecialchars((string) $horario['fecha_fin'], ENT_QUOTES, 'UTF-8')
                                                                    : 'vigente' ?>
                                                            </small>
                                                        </span>
                                                        <span class="ua-badge <?= (int) $horario['activo'] === 1 ? 'ua-badge--active' : '' ?>">
                                                            <?= (int) $horario['activo'] === 1 ? 'Activo' : 'Histórico' ?>
                                                        </span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            <p class="ua-empty">Sin horarios registrados.</p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="ua-history-block">
                                        <h4>Áreas</h4>
                                        <?php if (!empty($usuario['areas'])): ?>
                                            <ul class="ua-history-list">
                                                <?php foreach ($usuario['areas'] as $area): ?>
                                                    <li>
                                                        <span><?= htmlspecialchars($area['nombre_area'], ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="ua-badge <?= (int) $area['es_principal'] === 1 ? 'ua-badge--active' : '' ?>">
                                                            <?= (int) $area['es_principal'] === 1 ? 'Principal' : 'Secundaria' ?>
                                                        </span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            <p class="ua-empty">Sin áreas registradas.</p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="ua-history-block">
                                        <h4>Proyectos</h4>
                                        <?php if (!empty($usuario['proyectos'])): ?>
                                            <ul class="ua-history-list">
                                                <?php foreach ($usuario['proyectos'] as $proyecto): ?>
                                                    <li>
                                                        <span><?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></span>
                                                        <?php if ((int) $proyecto['es_responsable'] === 1): ?>
                                                            <span class="ua-badge ua-badge--active">Responsable</span>
                                                        <?php endif; ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            <p class="ua-empty">Sin proyectos registrados.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </section>
                        <?php endif; ?>
                    </div>

                    <aside class="ua-summary" aria-label="Resumen del usuario">
                        <h3><i class="bi bi-clipboard-check"></i> Resumen</h3>
                        <dl class="ua-summary-list">
                            <div class="ua-summary-item">
                                <dt>Nombre completo</dt>
                                <dd id="resumenNombre"><?= $esEdicion
                                    ? $texto($usuario, 'nombres') . ' ' . $texto($usuario, 'apellidos')
                                    : 'Sin completar' ?></dd>
                            </div>
                            <div class="ua-summary-item">
                                <dt>DNI</dt>
                                <dd id="resumenDni"><?= $texto($usuario ?? [], 'dni', 'Sin completar') ?></dd>
                            </div>
                            <div class="ua-summary-item">
                                <dt>Rol</dt>
                                <dd id="resumenRol">Sin seleccionar</dd>
                            </div>
                            <div class="ua-summary-item">
                                <dt>Área principal</dt>
                                <dd id="resumenArea">Sin área</dd>
                            </div>
                            <div class="ua-summary-item">
                                <dt>Horario</dt>
                                <dd id="resumenHorario">Sin horario</dd>
                            </div>
                            <div class="ua-summary-item">
                                <dt>Proyecto</dt>
                                <dd id="resumenProyecto">Sin proyecto</dd>
                            </div>
                            <div class="ua-summary-item">
                                <dt>Estado</dt>
                                <dd><span id="resumenEstadoPunto" class="ua-status-dot" aria-hidden="true" hidden></span><span id="resumenEstado">Activo</span></dd>
                            </div>
                        </dl>

                        <div class="ua-summary-actions">
                            <button type="submit" class="ua-btn ua-btn--primary" id="btnGuardarIntegral">
                                <i class="bi bi-check2-circle"></i>
                                <?= $esEdicion ? 'Guardar cambios' : 'Registrar usuario y asignaciones' ?>
                            </button>
                            <a class="ua-btn ua-btn--ghost"
                                href="<?= app_navigation_return_url('adminUsuarios', 'adminUsuarios/gestionUsuarios') ?>">
                                Cancelar
                            </a>
                        </div>
                        <p class="ua-help" style="margin: var(--aia-space-3) 0 0;">
                            El alta y sus asignaciones se guardan en una sola operación. Si algo falla, no se guarda nada.
                        </p>
                    </aside>
                </form>
            </div>
        </main>
    </div>

    <dialog id="catalogoDialog" class="ua-dialog" aria-labelledby="catalogoTitulo">
        <form id="catalogoForm" method="dialog">
            <input type="hidden" name="tipo" id="catalogoTipo">
            <div>
                <h3 id="catalogoTitulo">Nuevo registro</h3>
                <p id="catalogoAyuda">Complete los datos del catálogo.</p>
            </div>

            <div class="ua-field">
                <label for="catalogoNombre">Nombre <span class="req">*</span></label>
                <input type="text" id="catalogoNombre" name="nombre" maxlength="100" required>
            </div>

            <div class="ua-field" id="catalogoDescripcionField">
                <label for="catalogoDescripcion">Descripción</label>
                <textarea id="catalogoDescripcion" name="descripcion" maxlength="500"></textarea>
            </div>

            <div id="catalogoProyectoFields" hidden>
                <div class="ua-grid">
                    <div class="ua-field ua-field--full">
                        <label for="catalogoUbicacion">Ubicación</label>
                        <input type="text" id="catalogoUbicacion" name="ubicacion" maxlength="255"
                            placeholder="Ciudad, sede o referencia del proyecto">
                    </div>
                    <div class="ua-field ua-field--full">
                        <label for="catalogoTipoLugar">Tipo de lugar <span class="req">*</span></label>
                        <select id="catalogoTipoLugar" name="tipo_lugar">
                            <option value="Obra">Obra</option>
                            <option value="Oficina">Oficina</option>
                            <option value="Remoto">Remoto</option>
                        </select>
                    </div>
                </div>
                <p class="ua-help" style="margin-top: var(--aia-space-2);">
                    Las coordenadas se registran en 0; puede ajustarlas después desde la gestión de proyectos.
                </p>
            </div>

            <div id="catalogoHorarioFields" hidden>
                <div class="ua-grid">
                    <div class="ua-field">
                        <label for="catalogoEntrada">Hora de entrada <span class="req">*</span></label>
                        <input type="time" id="catalogoEntrada" name="hora_entrada">
                    </div>
                    <div class="ua-field">
                        <label for="catalogoSalida">Hora de salida <span class="req">*</span></label>
                        <input type="time" id="catalogoSalida" name="hora_salida">
                    </div>
                    <div class="ua-field ua-field--full">
                        <label for="catalogoTolerancia">Tolerancia (minutos)</label>
                        <input type="number" id="catalogoTolerancia" name="tolerancia" min="0" max="120" value="15">
                    </div>
                </div>
            </div>

            <div class="ua-inline-error" id="catalogoError" role="alert"></div>

            <div class="ua-dialog-actions">
                <button type="button" class="ua-btn ua-btn--ghost" id="catalogoCancelar">Cancelar</button>
                <button type="submit" class="ua-btn ua-btn--primary" id="catalogoGuardar">
                    <i class="bi bi-plus-circle"></i> Crear y seleccionar
                </button>
            </div>
        </form>
    </dialog>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        (function () {
            'use strict';

            const BASE = window.BASE_PATH;
            const form = document.getElementById('form-integral');
            const alerta = document.getElementById('alertaIntegral');
            const botonGuardar = document.getElementById('btnGuardarIntegral');
            const esEdicion = form.dataset.edicion === '1';

            const selectCargo = document.getElementById('id_cargo');
            const selectArea = document.getElementById('id_area');
            const selectHorario = document.getElementById('id_horario');
            const selectProyecto = document.getElementById('id_proyecto');
            const selectRol = document.getElementById('id_rol');
            const selectEstado = document.getElementById('estado');
            const inputNombres = document.getElementById('nombres');
            const inputApellidos = document.getElementById('apellidos');
            const inputDni = document.getElementById('dni');
            const inputCorreo = document.getElementById('correo');
            const inputTelefono = document.getElementById('telefono');
            const inputPassword = document.getElementById('password');
            const inputPasswordConfirm = document.getElementById('password_confirm');
            const inputFoto = document.getElementById('foto');
            const fotoPreview = document.getElementById('fotoPreview');

            const catalogoDialog = document.getElementById('catalogoDialog');
            const catalogoForm = document.getElementById('catalogoForm');
            const catalogoTipo = document.getElementById('catalogoTipo');
            const catalogoTitulo = document.getElementById('catalogoTitulo');
            const catalogoAyuda = document.getElementById('catalogoAyuda');
            const catalogoNombre = document.getElementById('catalogoNombre');
            const catalogoDescripcion = document.getElementById('catalogoDescripcion');
            const catalogoHorarioFields = document.getElementById('catalogoHorarioFields');
            const catalogoEntrada = document.getElementById('catalogoEntrada');
            const catalogoSalida = document.getElementById('catalogoSalida');
            const catalogoTolerancia = document.getElementById('catalogoTolerancia');
            const catalogoDescripcionField = document.getElementById('catalogoDescripcionField');
            const catalogoProyectoFields = document.getElementById('catalogoProyectoFields');
            const catalogoUbicacion = document.getElementById('catalogoUbicacion');
            const catalogoTipoLugar = document.getElementById('catalogoTipoLugar');
            const catalogoError = document.getElementById('catalogoError');
            const catalogoGuardar = document.getElementById('catalogoGuardar');

            const btnGenerarPassword = document.getElementById('btnGenerarPassword');
            const btnCopiarPassword = document.getElementById('btnCopiarPassword');
            const passwordGeneradaPreview = document.getElementById('passwordGeneradaPreview');
            const passwordGeneradaTexto = document.getElementById('passwordGeneradaTexto');
            const areasSecundariasDetalle = document.getElementById('areasSecundariasDetalle');

            const textosCatalogo = {
                area: {
                    titulo: 'Nueva área',
                    ayuda: 'Se creará el área y quedará seleccionada como área principal.'
                },
                cargo: {
                    titulo: 'Nuevo cargo',
                    ayuda: 'Se creará el cargo y quedará seleccionado en el formulario.'
                },
                horario: {
                    titulo: 'Nuevo horario',
                    ayuda: 'Defina el nombre y el rango horario del nuevo turno.'
                },
                proyecto: {
                    titulo: 'Nuevo proyecto',
                    ayuda: 'Registre el nombre, la ubicación y el tipo de lugar. Quedará seleccionado al guardar.'
                }
            };

            function mostrarAlerta(tipo, mensaje) {
                alerta.hidden = false;
                alerta.className = 'ua-alert ua-alert-' + tipo;
                alerta.textContent = mensaje;
                alerta.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            function limpiarErrores() {
                form.querySelectorAll('.is-invalid').forEach(function (el) {
                    el.classList.remove('is-invalid');
                });
                form.querySelectorAll('.ua-field-invalid').forEach(function (el) {
                    el.classList.remove('ua-field-invalid');
                });
                form.querySelectorAll('[data-error-for]').forEach(function (el) {
                    el.textContent = '';
                });
            }

            function pintarErrores(errores) {
                limpiarErrores();
                Object.keys(errores || {}).forEach(function (campo) {
                    const input = form.querySelector('[name="' + campo + '"]');
                    const error = form.querySelector('[data-error-for="' + campo + '"]');
                    if (input) {
                        input.classList.add('is-invalid');
                        const field = input.closest('.ua-field');
                        if (field) {
                            field.classList.add('ua-field-invalid');
                        }
                    }
                    if (error) {
                        error.textContent = errores[campo];
                    }
                });
            }

            function textoSeleccionado(select, vacio) {
                if (!select || !select.value) {
                    return vacio;
                }
                if (select.multiple) {
                    const seleccionados = Array.from(select.selectedOptions)
                        .map(function (opcion) { return opcion.textContent.trim(); });
                    return seleccionados.length ? seleccionados.join(', ') : vacio;
                }
                const opcion = select.options[select.selectedIndex];
                return opcion ? opcion.textContent.trim() : vacio;
            }

            function actualizarResumen() {
                const nombre = [inputNombres.value.trim(), inputApellidos.value.trim()].filter(Boolean).join(' ');
                document.getElementById('resumenNombre').textContent =
                    nombre || 'Sin completar';
                document.getElementById('resumenDni').textContent = inputDni.value.trim() || 'Sin completar';
                document.getElementById('resumenRol').textContent = textoSeleccionado(selectRol, 'Sin seleccionar');
                document.getElementById('resumenArea').textContent = textoSeleccionado(selectArea, 'Sin área');
                document.getElementById('resumenHorario').textContent = textoSeleccionado(selectHorario, 'Sin horario');
                document.getElementById('resumenProyecto').textContent = textoSeleccionado(selectProyecto, 'Sin proyecto');
                const estado = selectEstado.value || 'Activo';
                document.getElementById('resumenEstado').textContent = estado;
                document.getElementById('resumenEstadoPunto').hidden = estado === 'Activo';
            }

            function sincronizarAreasSecundarias() {
                const principal = selectArea.value;
                document.querySelectorAll('#areasSecundarias input[type="checkbox"]').forEach(function (check) {
                    const coincide = check.value === principal;
                    if (coincide) {
                        check.checked = false;
                    }
                    check.disabled = coincide;
                });
            }

            function agregarAreaSecundaria(id, nombre) {
                const contenedor = document.getElementById('areasSecundarias');
                if (contenedor.querySelector('input[value="' + id + '"]')) {
                    return;
                }
                const label = document.createElement('label');
                label.className = 'ua-check';
                const check = document.createElement('input');
                check.type = 'checkbox';
                check.name = 'areas_secundarias[]';
                check.value = String(id);
                const span = document.createElement('span');
                span.textContent = nombre;
                label.appendChild(check);
                label.appendChild(span);
                contenedor.appendChild(label);
                if (areasSecundariasDetalle) {
                    areasSecundariasDetalle.open = true;
                }
            }

            function abrirCatalogo(tipo) {
                const config = textosCatalogo[tipo];
                if (!config) {
                    return;
                }
                catalogoForm.reset();
                catalogoTipo.value = tipo;
                catalogoTitulo.textContent = config.titulo;
                catalogoAyuda.textContent = config.ayuda;
                catalogoHorarioFields.hidden = tipo !== 'horario';
                catalogoProyectoFields.hidden = tipo !== 'proyecto';
                catalogoDescripcionField.hidden = tipo === 'proyecto';
                catalogoError.textContent = '';
                catalogoTolerancia.value = '15';
                catalogoTipoLugar.value = 'Obra';
                catalogoDialog.showModal();
                window.setTimeout(function () {
                    catalogoNombre.focus();
                }, 60);
            }

            function agregarOpcion(select, id, nombre) {
                const valor = String(id);
                let opcion = Array.prototype.find.call(select.options, function (item) {
                    return item.value === valor;
                });
                if (!opcion) {
                    opcion = document.createElement('option');
                    opcion.value = valor;
                    opcion.textContent = nombre;
                    select.appendChild(opcion);
                }
                if (select.multiple) {
                    opcion.selected = true;
                } else {
                    select.value = valor;
                }
            }

            document.querySelectorAll('[data-catalogo]').forEach(function (boton) {
                boton.addEventListener('click', function () {
                    abrirCatalogo(boton.dataset.catalogo);
                });
            });

            document.getElementById('catalogoCancelar').addEventListener('click', function () {
                catalogoDialog.close();
            });

            catalogoDialog.addEventListener('click', function (event) {
                if (event.target === catalogoDialog) {
                    catalogoDialog.close();
                }
            });

            catalogoForm.addEventListener('submit', async function (event) {
                event.preventDefault();

                if (catalogoNombre.value.trim() === '') {
                    catalogoError.textContent = 'El nombre es obligatorio.';
                    return;
                }
                if (catalogoTipo.value === 'horario' &&
                    (!catalogoEntrada.value || !catalogoSalida.value)) {
                    catalogoError.textContent = 'Indique la hora de entrada y de salida.';
                    return;
                }

                catalogoGuardar.disabled = true;
                catalogoError.textContent = '';

                try {
                    const respuesta = await fetch(BASE + 'index.php?uri=adminUsuarios/crearCatalogoRapido', {
                        method: 'POST',
                        body: new FormData(catalogoForm)
                    });
                    const data = await respuesta.json();

                    if (!data.success) {
                        catalogoError.textContent = data.mensaje || 'No se pudo crear el registro.';
                        return;
                    }

                    if (catalogoTipo.value === 'area') {
                        agregarOpcion(selectArea, data.id, data.nombre);
                        agregarAreaSecundaria(data.id, data.nombre);
                    } else if (catalogoTipo.value === 'cargo') {
                        agregarOpcion(selectCargo, data.id, data.nombre);
                    } else if (catalogoTipo.value === 'horario') {
                        agregarOpcion(selectHorario, data.id, data.nombre);
                    } else if (catalogoTipo.value === 'proyecto') {
                        agregarOpcion(selectProyecto, data.id, data.nombre);
                    }

                    sincronizarAreasSecundarias();
                    actualizarResumen();
                    catalogoDialog.close();
                    mostrarAlerta('success', data.mensaje || 'Registro creado correctamente.');
                } catch (error) {
                    catalogoError.textContent = 'No se pudo conectar con el servidor.';
                } finally {
                    catalogoGuardar.disabled = false;
                }
            });

            inputFoto.addEventListener('change', function () {
                const archivo = inputFoto.files && inputFoto.files[0];
                if (!archivo) {
                    return;
                }
                fotoPreview.src = URL.createObjectURL(archivo);
            });

            /* Generador de contraseña segura de 8 caracteres */
            const PASSWORD_LENGTH = 8;
            let passwordGeneradaActual = '';

            function enteroSeguro(max) {
                if (!window.crypto || typeof window.crypto.getRandomValues !== 'function') {
                    return Math.floor(Math.random() * max);
                }
                const limite = Math.floor(4294967296 / max) * max;
                const buffer = new Uint32Array(1);
                let valor = 0;
                do {
                    window.crypto.getRandomValues(buffer);
                    valor = buffer[0];
                } while (valor >= limite);
                return valor % max;
            }

            function crearPasswordSegura(longitud) {
                const grupos = [
                    'ABCDEFGHJKLMNPQRSTUVWXYZ',
                    'abcdefghijkmnopqrstuvwxyz',
                    '23456789',
                    '!@#$%&*?'
                ];
                const todos = grupos.join('');
                const valores = grupos.map(function (grupo) {
                    return grupo.charAt(enteroSeguro(grupo.length));
                });
                while (valores.length < longitud) {
                    valores.push(todos.charAt(enteroSeguro(todos.length)));
                }
                for (let i = valores.length - 1; i > 0; i--) {
                    const j = enteroSeguro(i + 1);
                    const temporal = valores[i];
                    valores[i] = valores[j];
                    valores[j] = temporal;
                }
                return valores.join('');
            }

            function generarPassword() {
                const password = crearPasswordSegura(PASSWORD_LENGTH);
                passwordGeneradaActual = password;
                inputPassword.value = password;
                inputPasswordConfirm.value = password;
                inputPassword.type = 'text';
                inputPasswordConfirm.type = 'text';
                passwordGeneradaTexto.textContent = password;
                passwordGeneradaPreview.hidden = false;
                btnCopiarPassword.disabled = false;
                btnGenerarPassword.innerHTML = '<i class="bi bi-arrow-repeat"></i> Generar nueva';
                inputPassword.dispatchEvent(new Event('input', { bubbles: true }));
                inputPasswordConfirm.dispatchEvent(new Event('input', { bubbles: true }));
            }

            async function copiarPassword() {
                const valor = inputPassword.value;
                if (!valor) {
                    return;
                }

                let copiado = false;
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(valor);
                        copiado = true;
                    }
                } catch (error) {
                    copiado = false;
                }

                if (!copiado) {
                    inputPassword.type = 'text';
                    inputPassword.select();
                    try {
                        copiado = document.execCommand('copy');
                    } catch (error) {
                        copiado = false;
                    }
                    inputPassword.setSelectionRange(valor.length, valor.length);
                }

                if (!copiado) {
                    mostrarAlerta('error', 'No se pudo copiar automáticamente. Seleccione la contraseña y cópiela manualmente.');
                    return;
                }

                const contenidoOriginal = btnCopiarPassword.innerHTML;
                btnCopiarPassword.classList.add('is-copied');
                btnCopiarPassword.innerHTML = '<i class="bi bi-check2"></i> Copiado';
                window.setTimeout(function () {
                    btnCopiarPassword.classList.remove('is-copied');
                    btnCopiarPassword.innerHTML = contenidoOriginal;
                }, 1800);
            }

            btnGenerarPassword.addEventListener('click', generarPassword);
            btnCopiarPassword.addEventListener('click', copiarPassword);

            inputPassword.addEventListener('input', function () {
                if (inputPassword.value !== passwordGeneradaActual) {
                    passwordGeneradaActual = '';
                    passwordGeneradaPreview.hidden = true;
                    btnGenerarPassword.innerHTML = '<i class="bi bi-shuffle"></i> Generar';
                }
                btnCopiarPassword.disabled = inputPassword.value === '';
            });

            [inputNombres, inputApellidos, inputDni, inputCorreo, inputTelefono, selectRol, selectCargo, selectArea, selectHorario,
                selectProyecto, selectEstado].forEach(function (elemento) {
                elemento.addEventListener('input', actualizarResumen);
                elemento.addEventListener('change', actualizarResumen);
            });

            [inputDni, inputTelefono].forEach(function (input) {
                input.addEventListener('input', function () {
                    const maxDigitos = input === inputDni ? 8 : 9;
                    input.value = input.value.replace(/\D/g, '').slice(0, maxDigitos);
                });
            });

            selectArea.addEventListener('change', function () {
                sincronizarAreasSecundarias();
                actualizarResumen();
            });

            function validarCliente() {
                const errores = {};
                const dni = inputDni.value.trim();
                const correo = inputCorreo.value.trim();
                const telefono = inputTelefono.value.trim();
                const password = inputPassword.value;
                const confirmacion = inputPasswordConfirm.value;

                if (inputNombres.value.trim() === '') {
                    errores.nombres = 'Los nombres son obligatorios.';
                }
                if (inputApellidos.value.trim() === '') {
                    errores.apellidos = 'Los apellidos son obligatorios.';
                }
                if (!/^\d{8}$/.test(dni)) {
                    errores.dni = 'El DNI debe tener exactamente 8 dígitos.';
                }
                if (telefono !== '' && !/^\d{9}$/.test(telefono)) {
                    errores.telefono = 'El celular debe contener exactamente 9 dígitos.';
                }
                if (correo === '') {
                    errores.correo = 'El correo electrónico es obligatorio.';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
                    errores.correo = 'El correo electrónico no es válido.';
                }
                if (!selectRol.value) {
                    errores.id_rol = 'Seleccione un rol para el usuario.';
                }
                if (!selectArea.value) {
                    errores.id_area = 'Seleccione un área principal para el usuario.';
                }
                if (!selectHorario.value) {
                    errores.id_horario = 'Seleccione un horario para el usuario.';
                }
                if (selectProyecto.selectedOptions.length === 0) {
                    errores.id_proyectos = 'Seleccione al menos un proyecto para el usuario.';
                }
                if (!esEdicion && password === '') {
                    errores.password = 'La contraseña inicial es obligatoria.';
                } else if (password !== '' && password.length < 6) {
                    errores.password = 'La contraseña debe tener al menos 6 caracteres.';
                }
                if (password !== '' && password !== confirmacion) {
                    errores.password_confirm = 'Las contraseñas no coinciden.';
                }

                return errores;
            }

            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                alerta.hidden = true;

                const errores = validarCliente();
                if (Object.keys(errores).length > 0) {
                    pintarErrores(errores);
                    const camposObligatorios = [
                        { elemento: inputNombres, etiqueta: 'Nombres' },
                        { elemento: inputApellidos, etiqueta: 'Apellidos' },
                        { elemento: inputDni, etiqueta: 'DNI' },
                        { elemento: inputCorreo, etiqueta: 'Correo electrónico' },
                        { elemento: selectRol, etiqueta: 'Rol' },
                        { elemento: selectArea, etiqueta: 'Área principal' },
                        { elemento: selectHorario, etiqueta: 'Horario' },
                        { elemento: selectProyecto, etiqueta: 'Proyectos' }
                    ];
                    if (!esEdicion) {
                        camposObligatorios.push({
                            elemento: inputPassword,
                            etiqueta: 'Contraseña inicial'
                        });
                    }
                    if (inputPassword.value !== '' && inputPasswordConfirm.value === '') {
                        camposObligatorios.push({
                            elemento: inputPasswordConfirm,
                            etiqueta: 'Confirmación de contraseña'
                        });
                    }
                    const faltantes = camposObligatorios
                        .filter(function (campo) {
                            return campo.elemento.multiple
                                ? campo.elemento.selectedOptions.length === 0
                                : campo.elemento.value.trim() === '';
                        })
                        .map(function (campo) {
                            return campo.etiqueta;
                        });
                    const mensaje = faltantes.length
                        ? 'Faltan datos obligatorios: ' + faltantes.join(', ') + '.'
                        : 'Revise los campos marcados antes de guardar.';
                    mostrarAlerta('error', mensaje);
                    const primerCampoInvalido = form.querySelector('.ua-field-invalid input, .ua-field-invalid select');
                    if (primerCampoInvalido) {
                        primerCampoInvalido.focus({ preventScroll: true });
                    }
                    return;
                }

                limpiarErrores();
                botonGuardar.disabled = true;
                const contenidoOriginal = botonGuardar.innerHTML;
                botonGuardar.innerHTML = '<i class="bi bi-hourglass-split"></i> Guardando...';

                try {
                    const respuesta = await fetch(form.dataset.endpoint, {
                        method: 'POST',
                        body: new FormData(form)
                    });
                    const data = await respuesta.json();

                    if (!data.success) {
                        if (data.errores) {
                            pintarErrores(data.errores);
                        }
                        mostrarAlerta('error', data.mensaje || 'No se pudo guardar el usuario.');
                        return;
                    }

                    mostrarAlerta('success', data.mensaje || 'Cambios guardados correctamente.');
                    window.setTimeout(function () {
                        window.location.href = data.redirect || (BASE + 'index.php?uri=adminUsuarios/crudUsuarios');
                    }, 900);
                } catch (error) {
                    mostrarAlerta('error', 'No se pudo conectar con el servidor. Intente nuevamente.');
                } finally {
                    botonGuardar.disabled = false;
                    botonGuardar.innerHTML = contenidoOriginal;
                }
            });

            sincronizarAreasSecundarias();
            actualizarResumen();
        })();
    </script>
</body>

</html>
