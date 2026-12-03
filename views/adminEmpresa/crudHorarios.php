<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../layout/pager.php';

use App\Middleware\AuthMiddleware;
use App\Models\AsistenciaModel;

AuthMiddleware::checkRole(['Admin', 'Gerente_General']);

$modelo = new AsistenciaModel();
$returnRoute = app_navigation_return_route('adminEmpresa', 'adminEmpresa/gestionEmpresa');
$mensajes = [
    'creado' => 'Horario creado correctamente.',
    'editado' => 'Horario actualizado correctamente.',
    'eliminado' => 'Horario eliminado correctamente.',
];
$mensaje = $mensajes[(string) ($_GET['msg'] ?? '')] ?? null;
$error = '';
$busqueda = trim((string) ($_GET['search'] ?? ''));
$limite = 20;
$pagina = max(1, (int) ($_GET['page'] ?? 1));
$idEdicion = max(0, (int) ($_POST['id_tipo_horario'] ?? $_GET['editar'] ?? 0));
$horarioEdicion = $idEdicion > 0 ? $modelo->obtenerTipoHorario($idEdicion) : null;

if ($idEdicion > 0 && $horarioEdicion === null) {
    http_response_code(404);
    require __DIR__ . '/../layout/404.php';
    exit;
}

$datosFormulario = [
    'nombre' => (string) ($horarioEdicion['nombre'] ?? ''),
    'descripcion' => (string) ($horarioEdicion['descripcion'] ?? ''),
    'hora_entrada_esperada' => substr((string) ($horarioEdicion['hora_entrada_esperada'] ?? ''), 0, 5),
    'hora_salida_esperada' => substr((string) ($horarioEdicion['hora_salida_esperada'] ?? ''), 0, 5),
    'tolerancia_minutos' => (string) ($horarioEdicion['tolerancia_minutos'] ?? 15),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datosFormulario = [
        'nombre' => trim((string) ($_POST['nombre'] ?? '')),
        'descripcion' => trim((string) ($_POST['descripcion'] ?? '')),
        'hora_entrada_esperada' => trim((string) ($_POST['hora_entrada_esperada'] ?? '')),
        'hora_salida_esperada' => trim((string) ($_POST['hora_salida_esperada'] ?? '')),
        'tolerancia_minutos' => trim((string) ($_POST['tolerancia_minutos'] ?? '')),
    ];
    $tolerancia = filter_var($datosFormulario['tolerancia_minutos'], FILTER_VALIDATE_INT);
    $formatoHoraValido = static function (string $hora): bool {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $hora) === 1;
    };

    if ($datosFormulario['nombre'] === '') {
        $error = 'El nombre del horario es obligatorio.';
    } elseif (mb_strlen($datosFormulario['nombre']) > 50) {
        $error = 'El nombre del horario no debe superar los 50 caracteres.';
    } elseif (!$formatoHoraValido($datosFormulario['hora_entrada_esperada'])
        || !$formatoHoraValido($datosFormulario['hora_salida_esperada'])) {
        $error = 'Indique una hora de entrada y salida válidas.';
    } elseif ($tolerancia === false || $tolerancia < 0 || $tolerancia > 120) {
        $error = 'La tolerancia debe estar entre 0 y 120 minutos.';
    } elseif ($modelo->buscarTipoHorarioPorNombre(
        $datosFormulario['nombre'],
        $idEdicion > 0 ? $idEdicion : null
    ) !== null) {
        $error = 'Ya existe un horario con ese nombre.';
    } else {
        try {
            if ($idEdicion > 0) {
                $guardado = $modelo->actualizarTipoHorario(
                    $idEdicion,
                    $datosFormulario['nombre'],
                    $datosFormulario['descripcion'] !== '' ? $datosFormulario['descripcion'] : null,
                    $datosFormulario['hora_entrada_esperada'],
                    $datosFormulario['hora_salida_esperada'],
                    $tolerancia
                );
                $claveMensaje = 'editado';
            } else {
                $guardado = $modelo->crearTipoHorario(
                    $datosFormulario['nombre'],
                    $datosFormulario['descripcion'] !== '' ? $datosFormulario['descripcion'] : null,
                    $datosFormulario['hora_entrada_esperada'],
                    $datosFormulario['hora_salida_esperada'],
                    $tolerancia
                ) > 0;
                $claveMensaje = 'creado';
            }

            if ($guardado) {
                header(
                    'Location: ' . app_navigation_url('adminEmpresa/crudHorarios', $returnRoute)
                    . '&msg=' . $claveMensaje
                );
                exit;
            }
            $error = 'No se pudo guardar el horario. Inténtelo nuevamente.';
        } catch (\PDOException $e) {
            error_log('Error al guardar tipo de horario: ' . $e->getMessage());
            $error = 'No se pudo guardar el horario. Verifique los datos e inténtelo nuevamente.';
        }
    }
}

if (isset($_GET['delete'])) {
    $idEliminar = (int) $_GET['delete'];
    if ($idEliminar <= 0 || $modelo->obtenerTipoHorario($idEliminar) === null) {
        $error = 'El horario que intenta eliminar no existe.';
    } elseif ($modelo->esTipoHorarioEnUso($idEliminar)) {
        $error = 'No se puede eliminar este horario porque tiene asignaciones o asistencias asociadas.';
    } else {
        try {
            if ($modelo->eliminarTipoHorario($idEliminar)) {
                header(
                    'Location: ' . app_navigation_url('adminEmpresa/crudHorarios', $returnRoute)
                    . '&msg=eliminado'
                );
                exit;
            }
            $error = 'No se pudo eliminar el horario.';
        } catch (\PDOException $e) {
            error_log('Error al eliminar tipo de horario: ' . $e->getMessage());
            $error = 'No se pudo eliminar el horario porque existen registros asociados.';
        }
    }
}

$total = $modelo->contarTiposHorario($busqueda);
$totalPaginas = max(1, (int) ceil($total / $limite));
$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * $limite;
$horarios = $modelo->listarTiposHorarioPaginados($busqueda, $limite, $offset);
$desde = $total > 0 ? $offset + 1 : 0;
$hasta = min($offset + $limite, $total);
$urlPagina = static function (int $numero) use ($returnRoute, $busqueda): string {
    return app_navigation_url('adminEmpresa/crudHorarios', $returnRoute)
        . '&page=' . $numero
        . '&search=' . rawurlencode($busqueda);
};
$urlListado = app_navigation_url('adminEmpresa/crudHorarios', $returnRoute)
    . '&search=' . rawurlencode($busqueda)
    . '&page=' . $pagina;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horarios - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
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
                        <p class="panel-eyebrow">Estructura de la organización</p>
                        <h1 class="panel-title">Gestión de horarios</h1>
                        <p class="panel-subtitle">Administra turnos, horas esperadas y tolerancia de asistencia.</p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url($returnRoute) ?>">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a empresa
                        </a>
                    </div>
                </header>

                <?php if ($mensaje !== null): ?>
                    <div class="panel-alert panel-alert--success" role="status"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="panel-alert panel-alert--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <section class="panel-card">
                    <div class="panel-card__head">
                        <div>
                            <h2><?= $idEdicion > 0 ? 'Editar horario' : 'Nuevo horario' ?></h2>
                            <p>Define el horario esperado y el margen permitido para la puntualidad.</p>
                        </div>
                    </div>
                    <form method="POST" action="<?= htmlspecialchars($urlListado, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($idEdicion > 0): ?>
                            <input type="hidden" name="id_tipo_horario" value="<?= $idEdicion ?>">
                        <?php endif; ?>
                        <div class="panel-card__body user-profile-grid">
                            <div class="form-field">
                                <label for="nombre">Nombre del horario</label>
                                <input class="panel-input" type="text" id="nombre" name="nombre" maxlength="50" required
                                    value="<?= htmlspecialchars($datosFormulario['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-field">
                                <label for="tolerancia_minutos">Tolerancia (minutos)</label>
                                <input class="panel-input" type="number" id="tolerancia_minutos" name="tolerancia_minutos"
                                    min="0" max="120" step="1" required
                                    value="<?= htmlspecialchars($datosFormulario['tolerancia_minutos'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-field">
                                <label for="hora_entrada_esperada">Hora de entrada</label>
                                <input class="panel-input" type="time" id="hora_entrada_esperada" name="hora_entrada_esperada"
                                    required value="<?= htmlspecialchars($datosFormulario['hora_entrada_esperada'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-field">
                                <label for="hora_salida_esperada">Hora de salida</label>
                                <input class="panel-input" type="time" id="hora_salida_esperada" name="hora_salida_esperada"
                                    required value="<?= htmlspecialchars($datosFormulario['hora_salida_esperada'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-field" style="grid-column: 1 / -1;">
                                <label for="descripcion">Descripción</label>
                                <textarea class="panel-input" id="descripcion" name="descripcion" rows="3"><?= htmlspecialchars($datosFormulario['descripcion'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        </div>
                        <div class="panel-card__body panel-actions">
                            <button class="panel-btn panel-btn--primary" type="submit">
                                <i class="bi bi-check2" aria-hidden="true"></i>
                                <?= $idEdicion > 0 ? 'Guardar cambios' : 'Crear horario' ?>
                            </button>
                            <?php if ($idEdicion > 0): ?>
                                <a class="panel-btn panel-btn--ghost" href="<?= htmlspecialchars($urlListado, ENT_QUOTES, 'UTF-8') ?>">Cancelar edición</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <section class="panel-card">
                    <div class="panel-card__head">
                        <div>
                            <h2>Horarios registrados</h2>
                            <p>Los horarios vinculados a asistencias o asignaciones históricas no se pueden eliminar.</p>
                        </div>
                    </div>
                    <form class="panel-toolbar" method="GET" action="<?= BASE_PATH ?>index.php">
                        <input type="hidden" name="uri" value="adminEmpresa/crudHorarios">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                        <label class="panel-search">
                            <span class="sr-only">Buscar horarios</span>
                            <input class="panel-input" type="search" name="search" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar por nombre">
                        </label>
                        <button class="panel-btn panel-btn--ghost" type="submit">
                            <i class="bi bi-search" aria-hidden="true"></i> Buscar
                        </button>
                    </form>
                    <div class="panel-table-wrap">
                        <table class="panel-table">
                            <thead>
                                <tr>
                                    <th>Horario</th>
                                    <th>Entrada</th>
                                    <th>Salida</th>
                                    <th>Tolerancia</th>
                                    <th>Descripción</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($horarios === []): ?>
                                    <tr>
                                        <td colspan="6">
                                            <div class="panel-empty">
                                                <strong>No hay horarios</strong>
                                                <span>No se encontraron registros para esta búsqueda.</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($horarios as $horario): ?>
                                        <?php
                                        $idHorario = (int) $horario['id_tipo_horario'];
                                        $urlEditar = $urlListado . '&editar=' . $idHorario;
                                        $urlEliminar = $urlListado . '&delete=' . $idHorario;
                                        ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars((string) $horario['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars(substr((string) ($horario['hora_entrada_esperada'] ?? ''), 0, 5) ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars(substr((string) ($horario['hora_salida_esperada'] ?? ''), 0, 5) ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= (int) ($horario['tolerancia_minutos'] ?? 0) ?> min</td>
                                            <td><?= htmlspecialchars((string) ($horario['descripcion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <div class="panel-actions-cell">
                                                    <a class="panel-icon-btn" href="<?= htmlspecialchars($urlEditar, ENT_QUOTES, 'UTF-8') ?>" aria-label="Editar <?= htmlspecialchars((string) $horario['nombre'], ENT_QUOTES, 'UTF-8') ?>" title="Editar horario">
                                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                                    </a>
                                                    <a class="panel-icon-btn" href="<?= htmlspecialchars($urlEliminar, ENT_QUOTES, 'UTF-8') ?>" aria-label="Eliminar <?= htmlspecialchars((string) $horario['nombre'], ENT_QUOTES, 'UTF-8') ?>" title="Eliminar horario" onclick="return confirm('¿Eliminar este horario? No se puede borrar si tiene asignaciones o asistencias relacionadas.')">
                                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <footer class="panel-footer">
                        <?= panelCount($desde, $hasta, $total, 'horarios') ?>
                        <?= panelPager($pagina, $totalPaginas, $urlPagina) ?>
                    </footer>
                </section>
            </div>
        </main>
    </div>
    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
