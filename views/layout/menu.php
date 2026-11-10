<aside class="menu" id="sidebarMenu">
    <button type="button" class="menu-toggle" id="menuToggle" aria-label="Contraer/Expandir menú"
        aria-expanded="true">☰</button>
    <h3 class="menu-title">MENÚ</h3>
    <ul>
        <?php
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $baseUrl = rtrim($script, '/') . '?uri=';
        $currentRole = strtolower($_SESSION['user_role'] ?? '');
        ?>
        <li><a href="<?= $baseUrl ?>perfil/perfilUsuario">
                <span class="menu-icon" style="filter: invert(1) brightness(1);">👤</span><span
                    class="menu-text">Perfil</span></a></li>
        <?php
        // Determinar el dashboard según el rol del usuario
        $rolesAdmin = ['admin', 'gerente_general', 'administrador_oficina'];
        if ($currentRole === 'admin') {
            $dashboardPath = 'dashboard/superAdmin';
        } elseif (in_array($currentRole, ['gerente_general', 'administrador_oficina'])) {
            $dashboardPath = 'dashboard/admin';
        } else {
            $dashboardPath = 'dashboard/empleado';
        }
        ?>
        <li><a href="<?= $baseUrl ?><?= $dashboardPath ?>"><span class="menu-icon">🏠</span><span
                    class="menu-text">Dashboard</span></a></li>

        <?php if (in_array($currentRole, $rolesAdmin)): ?>
            <li><a href="<?= $baseUrl ?>adminUsuarios/gestionUsuarios">
                    <span class="menu-icon" style="filter: invert(1) brightness(1);">👥</span><span
                        class="menu-text">Usuarios</span></a></li>
            <li><a href="<?= $baseUrl ?>adminEmpresa/gestionEmpresa">
                    <span class="menu-icon">🏢</span><span class="menu-text">Empresa</span></a></li>
        <?php endif; ?>

        <li><a href="<?= $baseUrl ?>asistencia/gestionAsistencias"><span class="menu-icon">⏱️</span><span
                    class="menu-text">Asistencia</span></a></li>
        <li><a href="<?= $baseUrl ?>informes/gestionInformes"><span class="menu-icon">📊</span><span
                    class="menu-text">Informes</span></a></li>
        <li><a href="<?= $baseUrl ?>ayudas/gestionAyudas"><span class="menu-icon">❓</span><span
                    class="menu-text">Ayudas</span></a></li>
        <li><a href="<?= $baseUrl ?>logout"><span class="menu-icon">🚪</span><span class="menu-text">Cerrar
                    sesión</span></a></li>
    </ul>
</aside>