<?php
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$baseUrl = rtrim($script, '/') . '?uri=';
$currentRole = strtolower($_SESSION['user_role'] ?? '');
$currentUri = '/' . trim($_GET['uri'] ?? '', '/');

$isActive = static function (array $prefixes) use ($currentUri): bool {
    foreach ($prefixes as $prefix) {
        if ($prefix === $currentUri || str_starts_with($currentUri, rtrim($prefix, '/') . '/')) {
            return true;
        }
    }
    return false;
};

$linkState = static function (array $prefixes) use ($isActive): string {
    return $isActive($prefixes) ? 'class="active" aria-current="page"' : '';
};

// Determinar el dashboard según el rol del usuario
if (in_array($currentRole, ['admin', 'gerente_general'], true)) {
    $dashboardPath = 'dashboard/superAdmin';
} elseif ($currentRole === 'administrador_oficina') {
    $dashboardPath = 'dashboard/admin';
} else {
    $dashboardPath = 'dashboard/empleado';
}
$rolesAdmin = ['admin', 'gerente_general', 'administrador_oficina'];
?>
<div class="menu-backdrop" id="menuBackdrop" aria-hidden="true"></div>
<aside class="menu" id="sidebarMenu" aria-label="Menú principal">
    <!-- El logo lleva al dashboard, pero no se marca como activo: eso le toca a "Dashboard". -->
    <a class="menu-brand" href="<?= $baseUrl ?><?= $dashboardPath ?>" title="Ir al dashboard">
        <img class="menu-brand-logo" src="<?= BASE_PATH ?>public/img/logoByN.png"
            alt="AIA Consultores y Constructores" loading="lazy">
        <span class="menu-brand-text">Reportes</span>
    </a>

    <div class="menu-header">
        <h3 class="menu-title">MENÚ</h3>
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Contraer o expandir menú"
            aria-expanded="true">☰</button>
        <button type="button" class="menu-close" id="menuClose" aria-label="Cerrar menú">×</button>
    </div>
    <ul>
        <li><a href="<?= $baseUrl ?>perfil/perfilUsuario" <?= $linkState(['/perfil']) ?>>
                <span class="menu-icon" style="filter: invert(1) brightness(1);">👤</span><span
                    class="menu-text">Perfil</span></a></li>

        <li><a href="<?= $baseUrl ?><?= $dashboardPath ?>" <?= $linkState(['/dashboard']) ?>>
                <span class="menu-icon">🏠</span><span class="menu-text">Dashboard</span></a></li>

        <?php if (in_array($currentRole, $rolesAdmin, true)): ?>
            <li><a href="<?= $baseUrl ?>adminUsuarios/gestionUsuarios" <?= $linkState(['/adminUsuarios']) ?>>
                    <span class="menu-icon" style="filter: invert(1) brightness(1);">👥</span><span
                        class="menu-text">Usuarios</span></a></li>
            <li><a href="<?= $baseUrl ?>adminEmpresa/gestionEmpresa" <?= $linkState(['/adminEmpresa']) ?>>
                    <span class="menu-icon">🏢</span><span class="menu-text">Empresa</span></a></li>
        <?php endif; ?>

        <li><a href="<?= $baseUrl ?>asistencia/gestionAsistencias" <?= $linkState(['/asistencia']) ?>>
                <span class="menu-icon">⏱️</span><span class="menu-text">Asistencia</span></a></li>
        <li><a href="<?= $baseUrl ?>informes/gestionInformes" <?= $linkState(['/informes']) ?>>
                <span class="menu-icon">📊</span><span class="menu-text">Informes</span></a></li>
        <li><a href="<?= $baseUrl ?>notificaciones/gestionNotificaciones" <?= $linkState(['/notificaciones']) ?>>
                <span class="menu-icon">🔔</span><span class="menu-text">Notificaciones</span></a></li>
        <li><a href="<?= $baseUrl ?>ayudas/gestionAyudas" <?= $linkState(['/ayudas']) ?>>
                <span class="menu-icon">❓</span><span class="menu-text">Ayudas</span></a></li>
        <li><a href="<?= $baseUrl ?>logout"><span class="menu-icon">🚪</span><span class="menu-text">Cerrar
                    sesión</span></a></li>
    </ul>
</aside>
