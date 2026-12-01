<?php
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Controller\NotificacionController;
use App\Middleware\AuthMiddleware;
use App\Models\NotificacionModel;

AuthMiddleware::check();

$rol = (string) ($_SESSION['user_role'] ?? '');
if (!NotificacionController::puedeEnviar($rol)) {
    header('HTTP/1.0 403 Forbidden');
    exit('Acceso denegado: su rol no puede enviar notificaciones.');
}

$modelo = new NotificacionModel();
$idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);
$esJefe = strcasecmp($rol, 'Jefe_Proyectos') === 0;
$proyectos = $esJefe ? $modelo->proyectosEnAlcance($idUsuario, $rol, true) : [];
$proyectoSeleccionado = (int) ($_GET['id_proyecto'] ?? 0);
if ($esJefe && !in_array(
    $proyectoSeleccionado,
    array_map(static fn(array $proyecto): int => (int) $proyecto['id_proyecto'], $proyectos),
    true
)) {
    $proyectoSeleccionado = (int) ($proyectos[0]['id_proyecto'] ?? 0);
}
$usuarios = $modelo->listarUsuariosNotificables($idUsuario, $rol);

$porRol = [];
foreach ($usuarios as $usuario) {
    $porRol[(string) $usuario['nombre_rol']][] = $usuario;
}

$mensajeError = $_SESSION['notif_error'] ?? null;
unset($_SESSION['notif_error']);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enviar notificación - AIA Ingenieros</title>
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
                        <p class="panel-eyebrow">Notificaciones</p>
                        <h1 class="panel-title">Enviar notificación</h1>
                        <p class="panel-subtitle">
                            <?= $esJefe
                                ? 'Envía mensajes a Gerencia o al personal de uno de tus proyectos.'
                                : 'Envía un mensaje a revisores, gerentes, administradores o usuarios específicos.' ?>
                        </p>
                    </div>
                </header>

                <?php if ($mensajeError): ?>
                    <div class="notif-alert notif-alert-error"><?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form class="notif-form" action="<?= BASE_PATH ?>index.php?uri=notificaciones/procesarEnvio" method="post">
                <?php if ($esJefe): ?>
                    <div class="notif-field">
                        <label for="id_proyecto">Proyecto *</label>
                        <?php if ($proyectos): ?>
                            <select id="id_proyecto" name="id_proyecto" required>
                                <?php foreach ($proyectos as $proyecto): ?>
                                    <option value="<?= (int) $proyecto['id_proyecto'] ?>"
                                        <?= $proyectoSeleccionado === (int) $proyecto['id_proyecto'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($proyecto['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="notif-help">El jefe solo puede notificar a Gerencia y al personal asignado al proyecto elegido.</small>
                        <?php else: ?>
                            <p class="notif-alert notif-alert-error">No tienes proyectos activos o pausados asignados como jefe.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <fieldset class="notif-fieldset">
                    <legend>Grupos de destinatarios</legend>
                    <?php if ($esJefe): ?>
                        <label class="notif-check">
                            <input type="checkbox" name="grupos[]" value="personal_proyecto">
                            <span><strong>Personal del proyecto</strong><small>Usuarios asignados al proyecto seleccionado.</small></span>
                        </label>
                        <label class="notif-check">
                            <input type="checkbox" name="grupos[]" value="gerentes">
                            <span><strong>Gerencia General</strong><small>Todos los gerentes generales activos.</small></span>
                        </label>
                    <?php else: ?>
                    <label class="notif-check">
                        <input type="checkbox" name="grupos[]" value="revisores">
                        <span><strong>Revisores</strong><small>Jefes de Proyectos, Residentes de Obra y Administradores de Oficina.</small></span>
                    </label>
                    <label class="notif-check">
                        <input type="checkbox" name="grupos[]" value="gerentes">
                        <span><strong>Gerentes Generales</strong><small>Todos los gerentes generales activos.</small></span>
                    </label>
                    <label class="notif-check">
                        <input type="checkbox" name="grupos[]" value="admins">
                        <span><strong>Administradores</strong><small>Usuarios con rol Admin (sistema y seguridad).</small></span>
                    </label>
                    <?php endif; ?>
                </fieldset>

                <div class="notif-field">
                    <label for="destinatarios">Usuarios específicos <small>(opcional, use Ctrl/Cmd para varios)</small></label>
                    <select id="destinatarios" name="destinatarios[]" multiple size="10">
                        <?php foreach ($porRol as $nombreRol => $lista): ?>
                            <optgroup label="<?= htmlspecialchars($nombreRol, ENT_QUOTES, 'UTF-8') ?>">
                                <?php foreach ($lista as $usuario): ?>
                                    <?php
                                    $idsProyectoDestinatario = array_filter(
                                        array_map('intval', explode(',', (string) ($usuario['proyectos_destinatario'] ?? '')))
                                    );
                                    ?>
                                    <option value="<?= (int) $usuario['id_usuario'] ?>"
                                        data-global="<?= !empty($usuario['destinatario_global']) ? '1' : '0' ?>"
                                        data-proyectos="<?= htmlspecialchars(implode(',', $idsProyectoDestinatario), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars(trim($usuario['apellidos'] . ', ' . $usuario['nombres']), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="notif-field">
                    <label for="asunto">Asunto <small>(opcional)</small></label>
                    <input type="text" id="asunto" name="asunto" maxlength="160" placeholder="Ej. Revisión pendiente del proyecto">
                </div>

                <div class="notif-field">
                    <label for="mensaje">Mensaje <span class="required">*</span></label>
                    <textarea id="mensaje" name="mensaje" rows="5" maxlength="2000" required
                        placeholder="Escriba el mensaje que recibirá el usuario..."></textarea>
                </div>

                <div class="notif-field">
                    <label for="enlace">Enlace <small>(opcional)</small></label>
                    <input type="text" id="enlace" name="enlace" maxlength="500"
                        placeholder="index.php?uri=informes/gestionInformes o https://...">
                    <small class="notif-help">Si el enlace es interno puede escribirlo sin la ruta base. Los enlaces externos deben comenzar con http:// o https://.</small>
                </div>

                <label class="notif-check notif-check-simple">
                    <input type="checkbox" name="abrir_nueva_pestana" value="1">
                    <span>Abrir el enlace en una nueva pestaña</span>
                </label>

                <div class="notif-form-actions">
                    <a class="notif-btn-secondary" href="<?= BASE_PATH ?>index.php?uri=notificaciones/gestionNotificaciones">Cancelar</a>
                    <button class="notif-btn-primary" type="submit" <?= $esJefe && !$proyectos ? 'disabled' : '' ?>>Enviar notificación</button>
                </div>
                </form>
                <?php if ($esJefe && $proyectos): ?>
                    <script>
                        const projectFilter = document.getElementById('id_proyecto');
                        const recipientSelect = document.getElementById('destinatarios');
                        const filterRecipients = () => {
                            const selectedProject = projectFilter.value;
                            Array.from(recipientSelect.options).forEach((option) => {
                                const projectIds = (option.dataset.proyectos || '').split(',').filter(Boolean);
                                const visible = option.dataset.global === '1' || projectIds.includes(selectedProject);
                                option.hidden = !visible;
                                option.disabled = !visible;
                                if (!visible) option.selected = false;
                            });
                        };
                        projectFilter.addEventListener('change', filterRecipients);
                        filterRecipients();
                    </script>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
