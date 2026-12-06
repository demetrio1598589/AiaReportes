<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\ProyectoModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$usuario = $_SESSION['user'] ?? null;
$proyectos = $proyectos ?? [];
$returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');
$rutasPermitidas = app_navigation_allowed_return_routes()['adminEmpresa'] ?? [];
$returnParent = trim((string) ($_GET['return_parent'] ?? ''), '/');
if (!in_array($returnParent, $rutasPermitidas, true) || $returnParent === $returnRoute) {
    $returnParent = '';
}

// Obtenemos el ID si estamos en modo edición
$edit_id = $_GET['id'] ?? '';
$returnUrl = $returnRoute === 'adminEmpresa/detalleProyecto' && (int) $edit_id > 0
    ? app_navigation_url($returnRoute, $returnParent !== '' ? $returnParent : null) . '&id=' . (int) $edit_id
    : app_navigation_url($returnRoute);
$jefesDisponibles = $edit_id === '' ? (new ProyectoModel())->getJefesDisponibles(0) : [];

// Mensajes de sesión
$message = $_SESSION['message'] ?? null;
$message_type = $_SESSION['message_type'] ?? null;
unset($_SESSION['message'], $_SESSION['message_type']);

// Determinar path para recursos (CSS, JS, Imágenes)
$assetsPath = (defined('BASE_PATH') ? BASE_PATH : '') . '/Public';
$appPath = (defined('BASE_PATH') ? BASE_PATH : '');
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Proyectos - Sistema de Asistencia</title>
    <!-- Leaflet API (Alternativa gratuita a Google Maps) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/proyectos.css?v=20261201">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/empresa-admin.css?v=20261201">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/proyectos.js"></script>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Gestión de Proyectos</h2>
                <p>Administre los proyectos y sus ubicaciones geográficas</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div style="margin-bottom: 20px;">
                <a href="<?= $returnUrl ?>" class="btn-secondary"
                    style="text-decoration: none;">
                    ⬅️ Volver a Lista
                </a>
            </div>

            <!-- Formulario de Proyecto -->
            <div class="form-container">
                <h3 id="form-title">Nuevo Proyecto</h3>

                <script>
                    window.BASE_PATH = "<?= BASE_PATH ?>index.php?uri=adminEmpresa";
                </script>

                <form id="proyecto-form"
                    action="<?= BASE_PATH ?>index.php?uri=adminEmpresa/proyectos/save" method="POST"
                    onsubmit="return validateForm()">
                    <input type="hidden" id="proyecto_id" name="id_proyecto" value="<?= htmlspecialchars($edit_id) ?>">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="return_parent" value="<?= htmlspecialchars($returnParent, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre_proyecto">Nombre del Proyecto *</label>
                            <input type="text" id="nombre_proyecto" name="nombre_proyecto" required>
                        </div>

                        <div class="form-group">
                            <label for="tipo_lugar">Tipo de Lugar *</label>
                            <select id="tipo_lugar" name="tipo_lugar" required>
                                <option value="Obra">Obra</option>
                                <option value="Oficina">Oficina</option>
                                <option value="Remoto">Remoto</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="estado_proyecto">Estado *</label>
                            <select id="estado_proyecto" name="estado_proyecto" required>
                                <option value="Activo">Activo</option>
                                <option value="Pausado">Pausado</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="radio_permitido_metros">Radio Permitido (metros) *</label>
                            <input type="number" id="radio_permitido_metros" name="radio_permitido_metros" value="50"
                                step="10" required onchange="updateRadiusCircle()">
                        </div>
                    </div>

                    <?php if ($edit_id === ''): ?>
                        <div class="form-group">
                            <label for="id_jefe_proyecto">Jefe de Proyecto *</label>
                            <?php if (!empty($jefesDisponibles)): ?>
                                <select id="id_jefe_proyecto" name="id_jefe_proyecto" required>
                                    <option value="">Seleccione un jefe</option>
                                    <?php foreach ($jefesDisponibles as $jefe): ?>
                                        <option value="<?= (int) $jefe['id_usuario'] ?>">
                                            <?= htmlspecialchars($jefe['apellidos'] . ', ' . $jefe['nombres'], ENT_QUOTES, 'UTF-8') ?>
                                            (<?= (int) $jefe['proyectos_activos'] ?>/3 proyectos)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <p class="project-detail-warning">
                                    No hay Jefes de Proyecto activos con cupo disponible. Asigne uno antes de crear un proyecto.
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="fecha_inicio">Fecha de Inicio *</label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio"
                                value="<?= $edit_id === '' ? date('Y-m-d') : '' ?>"
                                min="<?= $edit_id === '' ? date('Y-m-d') : '' ?>"
                                <?= $edit_id !== '' ? 'readonly aria-readonly="true"' : '' ?> required>
                            <?php if ($edit_id === ''): ?>
                                <label for="permitir_fecha_inicio_anterior" class="checkbox-label">
                                    <input type="checkbox" id="permitir_fecha_inicio_anterior"
                                        name="permitir_fecha_inicio_anterior" value="1">
                                    Quiero crear el proyecto con una fecha anterior
                                </label>
                            <?php else: ?>
                                <small>La fecha de inicio no se puede modificar después de crear el proyecto.</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="fecha_fin_estimada">Fecha Fin Estimada</label>
                            <input type="date" id="fecha_fin_estimada" name="fecha_fin_estimada">
                            <label for="fecha_fin_indeterminada" class="checkbox-label">
                                <input type="checkbox" id="fecha_fin_indeterminada"
                                    name="fecha_fin_indeterminada" value="1">
                                La fecha de fin es indeterminada
                            </label>
                        </div>
                    </div>

                    <!-- Búsqueda de dirección -->
                    <div class="form-group">
                        <label for="search_address">Buscar Dirección</label>
                        <div class="search-container">
                            <input type="text" id="search_address" placeholder="Ej: Plaza de Armas, Puno">
                            <button type="button" onclick="searchAddress()" class="btn-secondary">Buscar</button>
                        </div>
                    </div>

                    <!-- Mapa -->
                    <div class="form-group">
                        <label>Ubicación en el Mapa *</label>
                        <div id="map" class="map-container"></div>
                        <small>Arrastre el marcador o haga clic en el mapa para seleccionar la ubicación</small>
                    </div>

                    <!-- Coordenadas -->
                    <div class="form-group">
                        <label for="ubicacion_nombre">Dirección *</label>
                        <input type="text" id="ubicacion_nombre" name="ubicacion_nombre" required readonly>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="latitud_centro">Latitud *</label>
                            <input type="text" id="latitud_centro" name="latitud_centro" readonly required>
                        </div>

                        <div class="form-group">
                            <label for="longitud_centro">Longitud *</label>
                            <input type="text" id="longitud_centro" name="longitud_centro" readonly required>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary" <?= $edit_id === '' && empty($jefesDisponibles) ? 'disabled' : '' ?>>Guardar Proyecto</button>
                        <button type="button" onclick="clearForm()" class="btn-secondary">Limpiar Formulario</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
