<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/helpers/notificaciones.php';
?>

<header class="app-header">
    <div class="header-inner">
        <button type="button" class="menu-open-btn" id="menuOpen" aria-label="Abrir menú"
            aria-controls="sidebarMenu" aria-expanded="false">
            <span aria-hidden="true">☰</span>
        </button>

        <?php
        $user = $_SESSION['user'] ?? null;
        $nombre = $user['nombres'] ?? 'Usuario';
        $apellido = $user['apellidos'] ?? '';

        // Mostrar la profesión; si no existe, usar una etiqueta legible del rol.
        $rolHeaderEtiqueta = [
            'admin' => 'Administrador',
            'gerente_general' => 'Gerente general',
            'administrador_oficina' => 'Administrador de oficina',
            'jefe_proyectos' => 'Jefe de proyectos',
            'residente_obra' => 'Residente de obra',
            'supervisor_campo' => 'Supervisor de campo',
            'empleado' => 'Empleado',
            'practicante' => 'Practicante',
        ][strtolower((string) ($_SESSION['user_role'] ?? ''))] ?? 'Colaborador';
        $profesionDisplay = !empty($user['profesion']) ? $user['profesion'] : $rolHeaderEtiqueta;
        $cargoDisplay = !empty($user['cargo']) ? $user['cargo'] : '';

        // --- LÓGICA DE FOTO ROBUSTA ---
        $foto = trim($user['foto_perfil'] ?? '');
        $baseUrl = rtrim(defined('BASE_PATH') ? BASE_PATH : '/', '/');

        // Imagen por defecto
        $fotoPath = $baseUrl . '/public/img/user-icon.png';

        if (!empty($foto) && $foto !== 'default_user.png' && $foto !== 'user-icon.png') {
            // Verificamos existencia física de forma absoluta
            $rutaFisica = dirname(__DIR__, 2) . '/public/Uploads/perfiles/' . $foto;

            if (file_exists($rutaFisica)) {
                $fotoPath = $baseUrl . '/public/Uploads/perfiles/' . $foto;
            }
        }

        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $baseUri = rtrim($script, '/') . '?uri=';

        // Notificaciones del header: contador de no leídas y las 10 más
        // recientes de los últimos 30 días. El desplegable carga más por AJAX.
        $notifNoLeidas = 0;
        $notifIniciales = [];
        $notifTotal = 0;
        $idUsuarioNotif = (int) ($_SESSION['user']['id_usuario'] ?? 0);
        try {
            if ($idUsuarioNotif > 0) {
                $notifModelo = new \App\Models\NotificacionModel();
                $notifNoLeidas = $notifModelo->contarNoLeidas($idUsuarioNotif, 30);
                $notifIniciales = $notifModelo->listarPorUsuario($idUsuarioNotif, 10, 0, 30);
                $notifTotal = $notifModelo->contarPorUsuario($idUsuarioNotif, 30);
            }
        } catch (\Throwable $e) {
            $notifNoLeidas = 0;
            $notifIniciales = [];
            $notifTotal = 0;
        }
        $notifGrupos = [];
        foreach ($notifIniciales as $notifInicial) {
            $fechaInicial = (string) ($notifInicial['fecha_creacion'] ?? '');
            $marcaInicial = $fechaInicial !== '' ? strtotime($fechaInicial) : false;
            $diaInicial = $marcaInicial ? date('Y-m-d', $marcaInicial) : 'sin-fecha';
            $notifGrupos[$diaInicial][] = $notifInicial;
        }
        $notifBadgeTexto = $notifNoLeidas > 99 ? '99+' : (string) $notifNoLeidas;
        $notifEndpoint = $baseUri . 'notificaciones/cargarMas';
        $notifAbrirBase = $baseUri . 'notificaciones/abrir&id=';
        $rolHeader = strtolower($_SESSION['user_role'] ?? '');
        $tiposBusquedaHeader = [
            'todo' => 'Todo',
            'informes' => 'Informes',
            'justificaciones' => 'Justificaciones',
            'notificaciones' => 'Notificaciones',
        ];
        if (in_array($rolHeader, ['admin', 'gerente_general', 'administrador_oficina'], true)) {
            $tiposBusquedaHeader['usuarios'] = 'Usuarios';
        }
        if (in_array($rolHeader, ['admin', 'gerente_general'], true)) {
            $tiposBusquedaHeader['proyectos'] = 'Proyectos';
        }
        $tipoBusquedaHeader = isset($_GET['tipo']) && is_string($_GET['tipo'])
            ? $_GET['tipo']
            : 'todo';
        if (!array_key_exists($tipoBusquedaHeader, $tiposBusquedaHeader)) {
            $tipoBusquedaHeader = 'todo';
        }
        $consultaBusquedaHeader = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : '';
        ?>

        <form class="header-search" id="globalSearchForm"
            action="<?= htmlspecialchars(BASE_PATH . 'index.php', ENT_QUOTES, 'UTF-8') ?>"
            method="GET" role="search">
            <input type="hidden" name="uri" value="busqueda/resultados">
            <button type="button" class="header-search-toggle" id="globalSearchToggle"
                aria-label="Abrir búsqueda" aria-expanded="false" aria-controls="globalSearchInput">
                <i class="bi bi-search" aria-hidden="true"></i>
            </button>
            <div class="header-search-control">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="q" id="globalSearchInput" maxlength="120"
                    placeholder="Buscar en el sistema…" autocomplete="off"
                value="<?= htmlspecialchars($consultaBusquedaHeader, ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Buscar en el sistema">
                <button type="submit" class="header-search-submit" aria-label="Buscar">
                    <i class="bi bi-arrow-return-left" aria-hidden="true"></i>
                </button>
            </div>
            <details class="header-search-filter" id="globalSearchFilter">
                <summary id="globalSearchFilterSummary"
                    aria-label="Tipo de búsqueda: <?= htmlspecialchars($tiposBusquedaHeader[$tipoBusquedaHeader], ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>Tipo:</span>
                    <strong id="globalSearchFilterValue">
                        <?= htmlspecialchars($tiposBusquedaHeader[$tipoBusquedaHeader], ENT_QUOTES, 'UTF-8') ?>
                    </strong>
                </summary>
                <select name="tipo" id="globalSearchType" aria-label="Tipo de búsqueda">
                    <?php foreach ($tiposBusquedaHeader as $valorTipoBusqueda => $etiquetaTipoBusqueda): ?>
                        <option value="<?= htmlspecialchars($valorTipoBusqueda, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $tipoBusquedaHeader === $valorTipoBusqueda ? 'selected' : '' ?>>
                            <?= htmlspecialchars($etiquetaTipoBusqueda, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </details>
        </form>

        <div class="notif-area" id="notifArea" data-endpoint="<?= htmlspecialchars($notifEndpoint, ENT_QUOTES, 'UTF-8') ?>"
            data-offset="<?= count($notifIniciales) ?>" data-total="<?= (int) $notifTotal ?>"
            data-base="<?= htmlspecialchars(rtrim(BASE_PATH, '/'), ENT_QUOTES, 'UTF-8') ?>">
            <button type="button" class="notif-toggle" id="notifToggle" aria-label="Notificaciones"
                aria-haspopup="true" aria-expanded="false" aria-controls="notifDropdown">
                <span class="notif-icon bi bi-bell-fill" aria-hidden="true"></span>
                <span class="notif-label">Notificaciones</span>
                <span class="notif-badge<?= $notifNoLeidas > 0 ? '' : ' is-hidden' ?>" id="notifBadge"
                    aria-live="polite"><?= $notifBadgeTexto ?></span>
            </button>

            <div class="notif-dropdown" id="notifDropdown" aria-hidden="true">
                <div class="notif-dropdown-head">
                    <div>
                        <strong>Notificaciones</strong>
                        <span class="notif-subtitle">Últimos 30 días</span>
                    </div>
                    <button type="button" class="notif-mark-all" id="notifMarkAll">Marcar todas</button>
                </div>

                <div class="notif-list" id="notifList">
                    <?php foreach ($notifGrupos as $diaNotif => $grupoNotif): ?>
                        <?php
                        $hoyNotif = date('Y-m-d');
                        $ayerNotif = date('Y-m-d', strtotime('-1 day'));
                        $etiquetaDiaNotif = $diaNotif === $hoyNotif
                            ? 'Hoy'
                            : ($diaNotif === $ayerNotif
                                ? 'Ayer'
                                : ($diaNotif === 'sin-fecha'
                                    ? 'Sin fecha'
                                    : date('d/m/Y', strtotime($diaNotif))));
                        ?>
                        <section class="notif-day-group" data-day="<?= htmlspecialchars($diaNotif, ENT_QUOTES, 'UTF-8') ?>"
                            data-count="<?= count($grupoNotif) ?>">
                            <div class="notif-day-heading">
                                <span><?= htmlspecialchars($etiquetaDiaNotif, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="notif-day-count"><?= count($grupoNotif) ?> avisos</span>
                            </div>
                            <div class="notif-day-items">
                                <?php foreach ($grupoNotif as $notif): ?>
                                    <?php
                                    $notifTipo = (string) ($notif['tipo'] ?? 'sistema');
                                    $notifOrigen = trim((string) ($notif['origen_nombre'] ?? ''));
                                    $notifFecha = (string) ($notif['fecha_creacion'] ?? '');
                                    $notifMarca = $notifFecha !== '' ? strtotime($notifFecha) : false;
                                    $notifNueva = (int) ($notif['abrir_nueva_pestana'] ?? 0) === 1;
                                    $notifMensaje = (string) ($notif['mensaje'] ?? '');
                                    $notifResumen = \App\Helpers\app_notificacion_resumen_mensaje($notifMensaje);
                                    ?>
                                    <a class="notif-item<?= (int) ($notif['leida'] ?? 0) === 1 ? '' : ' unread' ?><?= $notifResumen['truncado'] ? ' notif-preview-trigger' : '' ?>"
                                        href="<?= $notifAbrirBase . (int) $notif['id_notificacion'] ?>"
                                        <?= $notifResumen['truncado'] ? 'data-notif-preview="' . htmlspecialchars($notifMensaje, ENT_QUOTES, 'UTF-8') . '" data-notif-title="' . htmlspecialchars((string) ($notif['asunto'] ?? '') ?: \App\Controller\NotificacionController::etiquetaTipo($notifTipo), ENT_QUOTES, 'UTF-8') . '"' : '' ?>
                                        <?= $notifNueva ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                                        <span class="notif-item-icon" aria-hidden="true"><?= \App\Controller\NotificacionController::iconoTipo($notifTipo) ?></span>
                                        <span class="notif-item-body">
                                            <span class="notif-item-title">
                                                <?= htmlspecialchars($notifOrigen !== '' ? $notifOrigen : 'Sistema', ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <span class="notif-item-text"><?= htmlspecialchars($notifResumen['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="notif-item-meta">
                                                <?= htmlspecialchars(\App\Controller\NotificacionController::etiquetaTipo($notifTipo), ENT_QUOTES, 'UTF-8') ?>
                                                <?= $notifMarca ? ' · ' . date('d/m/Y H:i', $notifMarca) : '' ?>
                                            </span>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>

                    <p class="notif-empty" id="notifEmpty"<?= empty($notifIniciales) ? '' : ' hidden' ?>>
                        No hay notificaciones en los últimos 30 días.
                    </p>
                </div>

                <div class="notif-footer">
                    <button type="button" class="notif-more" id="notifMore"<?= count($notifIniciales) < $notifTotal ? '' : ' hidden' ?>>
                        Ver más
                    </button>
                    <a class="notif-all-link" href="<?= $baseUri ?>notificaciones/gestionNotificaciones">Ver todas</a>
                </div>
            </div>
        </div>

        <div class="profile-area" id="profileArea" role="button" aria-haspopup="true" aria-expanded="false"
            tabindex="0">
            <?php if (!empty($cargoDisplay)): ?>
                <div class="profile-cargo">
                    <?= htmlspecialchars($cargoDisplay, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <img src="<?= $fotoPath ?>" alt="Foto de perfil" class="profile-photo" id="profilePhoto" loading="lazy">

            <div class="profile-info">
                <strong><?= htmlspecialchars($nombre . ' ' . $apellido, ENT_QUOTES, 'UTF-8') ?></strong>
                <span class="profile-role"><?= htmlspecialchars($profesionDisplay, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="profile-dropdown" id="profileDropdown" aria-hidden="true">
                <div class="profile-dropdown-header">
                    <img src="<?= $fotoPath ?>" alt="Avatar" class="dropdown-avatar">
                    <div>
                        <div class="dropdown-role"><?= htmlspecialchars($profesionDisplay, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="dropdown-name">

                            <?= htmlspecialchars($nombre . ' ' . $apellido, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                </div>
                <ul>
                    <li><a href="<?= $baseUri ?>perfil/perfilUsuario">Mi perfil</a></li>
                    <li><a href="<?= $baseUri ?>perfil/modificarDatos">Actualizar mis datos</a></li>
                    <li><a href="<?= $baseUri ?>perfil/cambiarPassword">Cambiar contraseña</a></li>
                    <li class="divisor"></li>
                    <li><a href="<?= $baseUri ?>logout" class="logout-btn">Cerrar sesión</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>
<script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/notificaciones.js?v=20261204b"></script>
<script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/global-search.js?v=2"></script>