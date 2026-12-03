<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

use App\Models\UsuarioModel;

// Validar que exista la sesión del usuario
if (!isset($_SESSION['user']['id_usuario'])) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/') . 'index.php?uri=login');
    exit();
}
$id_usuario = (int) $_SESSION['user']['id_usuario'];
$userModel = new UsuarioModel();
$userData = $userModel->obtenerUsuarioPorId($id_usuario);

if (!$userData) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/') . 'index.php?uri=login');
    exit();
}

// Obtener datos adicionales (horario, área, cargos)
$horario = $userModel->obtenerHorarioUsuario($id_usuario);
$area = $userModel->obtenerAreaPrincipal($id_usuario);
$cargos = $userModel->obtenerCargosUsuario($id_usuario);

$proyectoModel = new \App\Models\ProyectoModel();
$proyectosAsignados = $proyectoModel->getByUsuario($id_usuario);

// --- LÓGICA DE FOTO ROBUSTA ---
$foto = trim($userData['foto_perfil'] ?? '');
$baseUrl = rtrim(defined('BASE_PATH') ? BASE_PATH : '/', '/');

$perfilFotoPath = $baseUrl . '/public/img/user-icon.png';
$perfilTieneFoto = false;
if (!empty($foto) && $foto !== 'default_user.png' && $foto !== 'user-icon.png') {
    $fileRelativePath = 'public/Uploads/perfiles/' . $foto;
    $fileAbsolutePath = dirname(__DIR__, 2) . '/' . $fileRelativePath;
    if (file_exists($fileAbsolutePath)) {
        $perfilFotoPath = $baseUrl . '/' . $fileRelativePath;
        $perfilTieneFoto = true;
    }
}

$cargoActivo = '';
foreach ($cargos as $cargo) {
    if (($cargo['estado_cargo'] ?? '') === 'Activo') {
        $cargoActivo = (string) $cargo['nombre_cargo'];
        break;
    }
}

$estado = (string) ($userData['estado'] ?? 'Inactivo');
$chipEstado = match ($estado) {
    'Activo' => 'chip--green',
    'Suspendido' => 'chip--red',
    'Archivado' => 'chip--gray',
    default => 'chip--amber',
};

$nombreCompleto = trim(($userData['nombres'] ?? '') . ' ' . ($userData['apellidos'] ?? ''));
$iniciales = mb_strtoupper(mb_substr((string) ($userData['nombres'] ?? ''), 0, 1) . mb_substr((string) ($userData['apellidos'] ?? ''), 0, 1));
$firmaDigital = basename(trim((string) ($userData['firma_digital'] ?? '')));
$firmaDisponible = $firmaDigital !== ''
    && is_file(dirname(__DIR__, 2) . '/public/Uploads/firmas/' . $firmaDigital);

$rolMostrar = [
    'Admin' => 'Administrador',
    'Gerente_General' => 'Gerente general',
    'Administrador_Oficina' => 'Administrador de oficina',
    'Jefe_Proyectos' => 'Jefe de proyectos',
    'Residente_Obra' => 'Residente de obra',
    'Supervisor_Campo' => 'Supervisor de campo',
    'Empleado' => 'Empleado',
    'Practicante' => 'Practicante',
][(string) ($userData['nombre_rol'] ?? '')] ?? (string) ($userData['nombre_rol'] ?? '');

$mostrar = static function ($valor): string {
    $valor = trim((string) $valor);
    if ($valor === '' || $valor === 'Sin asignar' || $valor === 'Sin área asignada') {
        return '<span class="is-empty">Sin registrar</span>';
    }
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css?v=20261203-profile-grid">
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
                <section class="profile-hero" aria-label="Datos principales">
                    <?php if ($perfilTieneFoto): ?>
                        <img src="<?= htmlspecialchars($perfilFotoPath, ENT_QUOTES, 'UTF-8') ?>" class="profile-avatar-lg" alt="Foto de perfil">
                    <?php else: ?>
                        <span class="profile-avatar-lg" style="display:grid;place-items:center;font-size:2rem;font-weight:800;color:#fff;">
                            <?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>

                    <div class="profile-hero-body">
                        <h1><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="profile-role">
                            <?= htmlspecialchars($cargoActivo !== '' ? $cargoActivo : 'Sin cargo asignado', ENT_QUOTES, 'UTF-8') ?>
                            <?= $area ? ' · ' . htmlspecialchars((string) $area, ENT_QUOTES, 'UTF-8') : '' ?>
                        </p>
                        <div class="profile-hero-chips">
                            <span class="chip <?= $chipEstado ?> chip--dot"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (!empty($rolMostrar)): ?>
                                <span class="chip"><?= htmlspecialchars($rolMostrar, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <?php if (!empty($horario)): ?>
                                <span class="chip"><i class="bi bi-clock" aria-hidden="true"></i> <?= htmlspecialchars((string) $horario, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="profile-hero-actions">
                        <a class="panel-btn panel-btn--accent" href="<?= app_navigation_url('perfil/modificarDatos', 'perfil/perfilUsuario') ?>">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i> Editar datos
                        </a>
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('perfil/cambiarPassword', 'perfil/perfilUsuario') ?>">
                            <i class="bi bi-shield-lock" aria-hidden="true"></i> Contraseña
                        </a>
                    </div>
                </section>

                <div class="profile-grid">
                    <section class="profile-card" aria-label="Datos personales">
                        <h3><i class="bi bi-person-vcard" aria-hidden="true"></i> Datos personales</h3>
                        <dl class="info-list">
                            <div class="info-row"><dt>DNI</dt><dd><?= $mostrar($userData['dni'] ?? '') ?></dd></div>
                            <div class="info-row"><dt>Género</dt><dd><?= $mostrar($userData['genero'] ?? '') ?></dd></div>
                            <div class="info-row"><dt>Profesión</dt><dd><?= $mostrar($userData['profesion'] ?? '') ?></dd></div>
                            <div class="info-row"><dt>Correo</dt><dd><?= $mostrar($userData['correo'] ?? '') ?></dd></div>
                            <div class="info-row"><dt>Teléfono</dt><dd><?= $mostrar($userData['telefono'] ?? '') ?></dd></div>
                            <div class="info-row"><dt>Dirección</dt><dd><?= $mostrar($userData['direccion'] ?? '') ?></dd></div>
                            <div class="info-row"><dt>Registro</dt><dd><?= !empty($userData['fecha_registro']) ? date('d/m/Y', strtotime((string) $userData['fecha_registro'])) : '<span class="is-empty">Sin registrar</span>' ?></dd></div>
                        </dl>
                    </section>

                    <section class="profile-card" aria-label="Asignaciones">
                        <h3><i class="bi bi-briefcase" aria-hidden="true"></i> Asignaciones</h3>
                        <dl class="info-list">
                            <div class="info-row"><dt>Rol</dt><dd><?= $mostrar($rolMostrar) ?></dd></div>
                            <div class="info-row"><dt>Área principal</dt><dd><?= $mostrar($area ?? '') ?></dd></div>
                            <div class="info-row"><dt>Horario</dt><dd><?= $mostrar($horario ?? '') ?></dd></div>
                            <div class="info-row">
                                <dt>Cargos</dt>
                                <dd>
                                    <?php if (empty($cargos)): ?>
                                        <span class="is-empty">Sin registrar</span>
                                    <?php else: ?>
                                        <div class="profile-tags">
                                            <?php foreach ($cargos as $cargo): ?>
                                                <?php $activo = ($cargo['estado_cargo'] ?? '') === 'Activo'; ?>
                                                <span class="chip <?= $activo ? 'chip--green' : 'chip--gray' ?>">
                                                    <?= htmlspecialchars((string) $cargo['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?>
                                                    <?= $activo ? ' · Activo' : '' ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section class="profile-card" aria-label="Lugares de trabajo">
                        <h3><i class="bi bi-geo-alt" aria-hidden="true"></i> Lugares de trabajo</h3>
                        <?php if (empty($proyectosAsignados)): ?>
                            <p class="panel-muted" style="margin:0;font-size:0.86rem;">Sin proyectos asignados por el momento.</p>
                        <?php else: ?>
                            <div class="panel-list" style="margin:0 -22px;">
                                <?php foreach ($proyectosAsignados as $proy): ?>
                                    <div class="panel-list__item">
                                        <span class="panel-list__icon tone-blue"><i class="bi bi-building" aria-hidden="true"></i></span>
                                        <span class="panel-list__body">
                                            <span class="panel-list__title"><?= htmlspecialchars((string) $proy['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="panel-list__meta"><?= htmlspecialchars((string) $proy['tipo_lugar'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                        <?php if ((int) $proy['es_responsable'] === 1): ?>
                                            <span class="panel-list__aside"><span class="chip chip--blue">Responsable</span></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="profile-card" aria-label="Accesos rápidos">
                        <h3><i class="bi bi-lightning-charge" aria-hidden="true"></i> Accesos rápidos</h3>
                        <div class="profile-actions-grid">
                            <a class="profile-action" href="<?= app_navigation_url('perfil/modificarDatos', 'perfil/perfilUsuario') ?>">
                                <span class="profile-action-icon tone-blue"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                                <span><strong>Modificar datos</strong><span>Actualiza tu información personal</span></span>
                            </a>
                            <a class="profile-action" href="<?= app_navigation_url('perfil/actualizarFoto', 'perfil/perfilUsuario') ?>">
                                <span class="profile-action-icon tone-green"><i class="bi bi-camera" aria-hidden="true"></i></span>
                                <span><strong>Actualizar foto</strong><span>Cambia tu imagen de perfil</span></span>
                            </a>
                            <a class="profile-action" href="<?= app_navigation_url('perfil/actualizarFirma', 'perfil/perfilUsuario') ?>">
                                <span class="profile-action-icon tone-violet"><i class="bi bi-vector-pen" aria-hidden="true"></i></span>
                                <span><strong>Actualizar firma</strong><span>Firma digital para informes</span></span>
                            </a>
                            <a class="profile-action" href="<?= app_navigation_url('perfil/cambiarPassword', 'perfil/perfilUsuario') ?>">
                                <span class="profile-action-icon tone-orange"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                                <span><strong>Cambiar contraseña</strong><span>Mantén tu cuenta segura</span></span>
                            </a>
                        </div>

                        <?php if ($firmaDisponible): ?>
                            <div class="profile-signature">
                                <span class="panel-muted">Firma digital registrada</span>
                                <img src="<?= BASE_PATH ?>public/Uploads/firmas/<?= rawurlencode($firmaDigital) ?>"
                                    alt="Firma digital">
                            </div>
                        <?php elseif ($firmaDigital !== ''): ?>
                            <div class="panel-alert panel-alert--error" role="status">
                                La firma guardada no está disponible. Puedes cargarla nuevamente desde tu perfil.
                                <a href="<?= app_navigation_url('perfil/actualizarFirma', 'perfil/perfilUsuario') ?>">Actualizar firma</a>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
