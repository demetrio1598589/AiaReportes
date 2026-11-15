<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<header class="app-header">
    <div class="header-inner">
        <button type="button" class="menu-open-btn" id="menuOpen" aria-label="Abrir menú"
            aria-controls="sidebarMenu" aria-expanded="false">
            <span aria-hidden="true">☰</span>
        </button>

        <div class="header-brand">
            <h1>Sistema de Gestión</h1>
            <p>Asistencias e informes</p>
        </div>

        <?php
        $user = $_SESSION['user'] ?? null;
        $nombre = $user['nombres'] ?? 'Usuario';
        $apellido = $user['apellidos'] ?? '';

        // Mostrar Profesión en lugar de Rol, si no tiene dejar vacío
        $profesionDisplay = !empty($user['profesion']) ? $user['profesion'] : '';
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
        ?>

        <nav class="header-actions" aria-label="Navegación principal">
            <?php
            $rolUsuario = strtolower($_SESSION['user_role'] ?? '');
            $rolesAdmin = ['admin', 'gerente_general', 'administrador_oficina'];

            if (in_array($rolUsuario, ['admin', 'gerente_general'], true)) {
                $dashboardPath = 'dashboard/superAdmin';
            } elseif ($rolUsuario === 'administrador_oficina') {
                $dashboardPath = 'dashboard/admin';
            } else {
                $dashboardPath = 'dashboard/empleado';
            }
            ?>
            <a href="<?= $baseUri ?><?= $dashboardPath ?>" class="action-btn" title="Dashboard">
                <span class="icon">🏠</span>
                <span>Dashboard</span>
            </a>
            <a href="<?= $baseUri ?>asistencia/marcarAsistencia" class="action-btn" title="Marcar asistencia">
                <span class="icon">⏱️</span>
                <span>Asistencia</span>
            </a>
            <a href="<?= $baseUri ?>informes/informeDiario" class="action-btn" title="Informe Diario">
                <span class="icon">📊</span>
                <span>Informes</span>
            </a>
            <a href="<?= $baseUri ?>ayudas/gestionAyudas" class="action-btn" title="Ayuda">
                <span class="icon">❓</span>
                <span>Ayuda</span>
            </a>
        </nav>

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