<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/models/UsuarioModel.php';
require_once __DIR__ . '/../../app/models/RolModel.php';
require_once __DIR__ . '/../../app/models/EmpresaModel.php';
require_once __DIR__ . '/../../app/models/ProyectoModel.php';
require_once __DIR__ . '/../../app/models/DashboardModel.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../layout/pager.php';

use App\Middleware\AuthMiddleware;
use App\Models\UsuarioModel;
use App\Models\RolModel;
use App\Models\EmpresaModel;
use App\Models\ProyectoModel;
use App\Models\DashboardModel;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Supervisor_Campo', 'Administrador_Oficina']);

$usuario_sesion = $_SESSION['user'] ?? null;
if (!$usuario_sesion) {
    header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '/'));
    exit;
}

$usuarioModel = new UsuarioModel();
$rolModel = new RolModel();
$empresaModel = new EmpresaModel();
$proyectoModel = new ProyectoModel();

// Parámetros de búsqueda y paginación
$search = trim((string) ($_GET['search'] ?? ''));
$pendiente = in_array($_GET['pendiente'] ?? '', ['area', 'cargo', 'proyecto'], true)
    ? (string) $_GET['pendiente']
    : '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$total_usuarios = $usuarioModel->contarUsuariosPaginado($search, $pendiente);
$usuarios = $usuarioModel->listarUsuariosPaginadoGestion($search, $limit, $offset, $pendiente);
$total_pages = (int) ceil($total_usuarios / $limit);
if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
    $usuarios = $usuarioModel->listarUsuariosPaginadoGestion($search, $limit, $offset, $pendiente);
}

$desde = $total_usuarios > 0 ? $offset + 1 : 0;
$hasta = min($offset + $limit, $total_usuarios);

$roles = $rolModel->all();
$areas = $empresaModel->getAllAreas();
$cargos = $empresaModel->getAllCargos();
$proyectosActivos = $proyectoModel->obtenerProyectosActivos();

$resumen = (new DashboardModel())->resumenGlobal();
$puedeAsignar = in_array(strtolower((string) ($_SESSION['user_role'] ?? '')), ['admin', 'gerente_general', 'administrador_oficina'], true);
$returnRoute = app_navigation_return_route('adminUsuarios', 'adminUsuarios/gestionUsuarios');
$etiquetasPendiente = [
    'area' => 'Sin área',
    'cargo' => 'Sin cargo',
    'proyecto' => 'Sin proyecto',
];

$urlForPage = static function (int $i) use ($search, $pendiente, $returnRoute): string {
    $url = app_navigation_url('adminUsuarios/crudUsuarios', $returnRoute)
        . '&search=' . urlencode($search)
        . '&page=' . $i;
    return $pendiente !== '' ? $url . '&pendiente=' . urlencode($pendiente) : $url;
};

$iniciales = static function (string $nombres, string $apellidos): string {
    return mb_strtoupper(mb_substr(trim($nombres), 0, 1) . mb_substr(trim($apellidos), 0, 1));
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Usuarios - AIA Reportes</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/footer.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
    <script>
        window.BASE_PATH = '<?= BASE_PATH ?>';
    </script>
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="panel-page">
                <header class="panel-head">
                    <div>
                        <p class="panel-eyebrow">Gestión de personas</p>
                        <h1 class="panel-title">Usuarios</h1>
                        <p class="panel-subtitle">
                            Administra altas, asignaciones y accesos. Usa las acciones rápidas para vincular área, cargo o proyecto sin salir de la lista.
                        </p>
                    </div>
                    <div class="panel-actions">
                        <a class="panel-btn panel-btn--ghost" href="<?= app_navigation_url('adminUsuarios/suspenderUsuarios', 'adminUsuarios/crudUsuarios') ?>">
                            <i class="bi bi-person-dash" aria-hidden="true"></i> Suspensiones
                        </a>
                        <a class="panel-btn panel-btn--primary" href="<?= app_navigation_url('adminUsuarios/altaUsuario', 'adminUsuarios/crudUsuarios') ?>">
                            <i class="bi bi-person-plus" aria-hidden="true"></i> Nuevo colaborador
                        </a>
                    </div>
                </header>

                <section class="stat-grid" aria-label="Resumen de usuarios">
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Colaboradores</p>
                            <p class="stat-value"><?= number_format($total_usuarios) ?></p>
                            <p class="stat-hint"><?= $search !== '' ? 'Resultados de la búsqueda' : 'Total registrados' ?></p>
                        </div>
                        <span class="stat-icon tone-blue"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
                    </article>
                    <article class="stat-card">
                        <div>
                            <p class="stat-label">Activos</p>
                            <p class="stat-value"><?= number_format((int) $resumen['personal_activo']) ?></p>
                            <p class="stat-hint">Con acceso habilitado</p>
                        </div>
                        <span class="stat-icon tone-green"><i class="bi bi-person-check-fill" aria-hidden="true"></i></span>
                    </article>
                    <a class="stat-card stat-card--link" href="<?= app_navigation_url('adminUsuarios/crudUsuarios', 'adminUsuarios/gestionUsuarios') ?>&amp;pendiente=cargo">
                        <div>
                            <p class="stat-label">Sin cargo</p>
                            <p class="stat-value"><?= number_format((int) $resumen['sin_cargo']) ?></p>
                            <p class="stat-hint">Requieren asignación</p>
                        </div>
                        <span class="stat-icon tone-orange"><i class="bi bi-briefcase" aria-hidden="true"></i></span>
                    </a>
                    <a class="stat-card stat-card--link" href="<?= app_navigation_url('adminUsuarios/crudUsuarios', 'adminUsuarios/gestionUsuarios') ?>&amp;pendiente=area">
                        <div>
                            <p class="stat-label">Sin área</p>
                            <p class="stat-value"><?= number_format((int) $resumen['sin_area']) ?></p>
                            <p class="stat-hint">Requieren asignación</p>
                        </div>
                        <span class="stat-icon tone-violet"><i class="bi bi-grid-1x2" aria-hidden="true"></i></span>
                    </a>
                    <a class="stat-card stat-card--link" href="<?= app_navigation_url('adminUsuarios/crudUsuarios', 'adminUsuarios/gestionUsuarios') ?>&amp;pendiente=proyecto">
                        <div>
                            <p class="stat-label">Sin proyecto</p>
                            <p class="stat-value"><?= number_format((int) $resumen['sin_proyecto']) ?></p>
                            <p class="stat-hint">Requieren asignación</p>
                        </div>
                        <span class="stat-icon tone-green"><i class="bi bi-diagram-3" aria-hidden="true"></i></span>
                    </a>
                </section>

                <section class="panel-card" aria-label="Listado de usuarios">
                    <?php if ($pendiente !== ''): ?>
                        <div class="panel-card__head">
                            <div>
                                <h2>Usuarios <?= htmlspecialchars(strtolower($etiquetasPendiente[$pendiente]), ENT_QUOTES, 'UTF-8') ?></h2>
                                <p>Asigna este dato desde los botones de acción rápida en cada fila.</p>
                            </div>
                            <a class="panel-link" href="<?= app_navigation_url('adminUsuarios/crudUsuarios', $returnRoute) ?>">Ver todos</a>
                        </div>
                    <?php endif; ?>
                    <div class="panel-toolbar">
                        <form class="panel-search" method="GET" action="<?= BASE_PATH ?>index.php" role="search">
                            <input type="hidden" name="uri" value="adminUsuarios/crudUsuarios">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnRoute, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($pendiente !== ''): ?>
                                <input type="hidden" name="pendiente" value="<?= htmlspecialchars($pendiente, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                            <i class="bi bi-search panel-muted" aria-hidden="true"></i>
                            <input class="panel-input" type="search" name="search"
                                placeholder="Buscar por DNI, nombre o apellido…"
                                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="panel-btn panel-btn--primary" type="submit">Buscar</button>
                            <?php if ($search !== ''): ?>
                                <a class="panel-btn panel-btn--ghost"
                                    href="<?= app_navigation_url('adminUsuarios/crudUsuarios', $returnRoute) ?><?= $pendiente !== '' ? '&amp;pendiente=' . urlencode($pendiente) : '' ?>">Limpiar</a>
                            <?php endif; ?>
                        </form>

                        <div class="panel-toolbar-group">
                            <span class="chip chip--gray"><?= number_format($total_usuarios) ?> registros</span>
                        </div>
                    </div>

                    <div class="panel-table-wrap">
                        <table class="panel-table">
                            <thead>
                                <tr>
                                    <th>Colaborador</th>
                                    <th>Rol</th>
                                    <th>Cargo</th>
                                    <th>Área</th>
                                    <th>Proyecto</th>
                                    <th>Estado</th>
                                    <th style="text-align:right;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($usuarios)): ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="panel-empty">
                                                <i class="bi bi-people" aria-hidden="true"></i>
                                                <strong>Sin resultados</strong>
                                                <span>No se encontraron colaboradores con esos criterios.</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($usuarios as $u): ?>
                                        <?php if (($u['nombre_rol'] ?? '') === 'Admin') { continue; } ?>
                                        <?php
                                        $estado = (string) ($u['estado'] ?? 'Inactivo');
                                        $chipEstado = match ($estado) {
                                            'Activo' => 'chip--green',
                                            'Suspendido' => 'chip--red',
                                            'Archivado' => 'chip--gray',
                                            default => 'chip--amber',
                                        };
                                        $nombreCompleto = trim(($u['nombres'] ?? '') . ' ' . ($u['apellidos'] ?? ''));
                                        $nombreJs = json_encode(
                                            $nombreCompleto,
                                            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                                                | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP
                                        );
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar"><?= htmlspecialchars($iniciales((string) ($u['nombres'] ?? ''), (string) ($u['apellidos'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                                                    <div class="user-meta">
                                                        <a class="panel-link" href="<?= app_navigation_url('adminUsuarios/detalleUsuario', $returnRoute) ?>&amp;id=<?= (int) $u['id_usuario'] ?>">
                                                            <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>
                                                        </a>
                                                        <span>DNI <?= htmlspecialchars((string) ($u['dni'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="chip chip--blue"><?= htmlspecialchars((string) ($u['nombre_rol'] ?? 'Sin rol'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td>
                                                <?php if (!empty($u['cargo_actual'])): ?>
                                                    <span class="is-nowrap"><?= htmlspecialchars((string) $u['cargo_actual'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php else: ?>
                                                    <span class="chip chip--amber">Sin cargo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($u['area_actual'])): ?>
                                                    <span class="is-nowrap"><?= htmlspecialchars((string) $u['area_actual'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php else: ?>
                                                    <span class="chip chip--amber">Sin área</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($u['proyecto_actual'])): ?>
                                                    <span class="is-nowrap"><?= htmlspecialchars((string) $u['proyecto_actual'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php else: ?>
                                                    <span class="chip chip--amber">Sin proyecto</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="chip <?= $chipEstado ?> chip--dot"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td>
                                                <div class="panel-actions-cell">
                                                    <?php if ($puedeAsignar): ?>
                                                        <button type="button" class="panel-icon-btn" title="Asignar área"
                                                            onclick="abrirAsignacion('area', <?= (int) $u['id_usuario'] ?>, <?= htmlspecialchars($nombreJs, ENT_QUOTES, 'UTF-8') ?>)">
                                                            <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                                                        </button>
                                                        <button type="button" class="panel-icon-btn" title="Asignar cargo"
                                                            onclick="abrirAsignacion('cargo', <?= (int) $u['id_usuario'] ?>, <?= htmlspecialchars($nombreJs, ENT_QUOTES, 'UTF-8') ?>)">
                                                            <i class="bi bi-briefcase" aria-hidden="true"></i>
                                                        </button>
                                                        <button type="button" class="panel-icon-btn" title="Asignar proyecto"
                                                            onclick="abrirAsignacion('proyecto', <?= (int) $u['id_usuario'] ?>, <?= htmlspecialchars($nombreJs, ENT_QUOTES, 'UTF-8') ?>)">
                                                            <i class="bi bi-diagram-3" aria-hidden="true"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <a class="panel-icon-btn" title="Editar colaborador"
                                                        href="<?= app_navigation_url('adminUsuarios/altaUsuario', 'adminUsuarios/crudUsuarios') ?>&amp;id=<?= (int) $u['id_usuario'] ?>">
                                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                                    </a>
                                                    <button type="button" class="panel-icon-btn panel-icon-btn--danger" title="Eliminar colaborador"
                                                        onclick="eliminarUsuario(<?= (int) $u['id_usuario'] ?>)">
                                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="panel-footer">
                        <?= panelCount($desde, $hasta, $total_usuarios, 'colaboradores') ?>
                        <?= panelPager($page, $total_pages, $urlForPage) ?>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal de asignación rápida -->
    <div class="modal-overlay" id="assignModal" role="dialog" aria-modal="true" aria-labelledby="assignTitle">
        <div class="modal-box">
            <div class="modal-box__head">
                <div>
                    <h3 id="assignTitle">Asignar</h3>
                    <p id="assignSubtitle">Selecciona el colaborador y el valor a asignar.</p>
                </div>
                <button type="button" class="panel-icon-btn" onclick="cerrarAsignacion()" aria-label="Cerrar">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form id="assignForm">
                <div class="modal-box__body">
                    <input type="hidden" name="accion" id="assignAccion">
                    <input type="hidden" name="id_usuario" id="assignUser">

                    <div class="form-field" data-tipo="area">
                        <label for="assignArea">Área</label>
                        <select class="panel-select" name="id_area" id="assignArea">
                            <option value="">Selecciona un área…</option>
                            <option value="__liberar__">Liberar asignación actual</option>
                            <?php foreach ($areas as $a): ?>
                                <option value="<?= (int) $a['id_area'] ?>"><?= htmlspecialchars((string) $a['nombre_area'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="aia-check" style="margin-top:8px;">
                            <input type="checkbox" name="es_principal" value="1" checked>
                            Marcar como área principal
                        </label>
                    </div>

                    <div class="form-field" data-tipo="cargo" hidden>
                        <label for="assignCargo">Cargo</label>
                        <select class="panel-select" name="id_cargo" id="assignCargo">
                            <option value="">Selecciona un cargo…</option>
                            <option value="__liberar__">Liberar asignación actual</option>
                            <?php foreach ($cargos as $c): ?>
                                <option value="<?= (int) $c['id_cargo'] ?>"><?= htmlspecialchars((string) $c['nombre_cargo'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-hint">El nuevo cargo quedará como activo y los anteriores pasarán a inactivo.</p>
                    </div>

                    <div class="form-field" data-tipo="proyecto" hidden>
                        <label for="assignProyecto">Proyecto</label>
                        <select class="panel-select" name="id_proyecto" id="assignProyecto">
                            <option value="">Selecciona un proyecto…</option>
                            <option value="__liberar__">Liberar asignación actual</option>
                            <?php foreach ($proyectosActivos as $p): ?>
                                <option value="<?= (int) $p['id_proyecto'] ?>"><?= htmlspecialchars((string) $p['nombre_proyecto'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-hint">Se reemplaza la asignación de proyecto actual del colaborador.</p>
                    </div>
                </div>
                <div class="modal-box__foot">
                    <button type="button" class="panel-btn panel-btn--ghost" onclick="cerrarAsignacion()">Cancelar</button>
                    <button type="submit" class="panel-btn panel-btn--primary" id="assignSubmit">Guardar asignación</button>
                </div>
            </form>
        </div>
    </div>

    <div class="panel-toast" id="toast" role="status" aria-live="polite"></div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>

    <script>
        const PROCESAR_URL = window.BASE_PATH + 'index.php?uri=adminUsuarios/procesar';
        let tipoAsignacion = 'area';

        function mostrarToast(texto, tipo = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = texto;
            toast.className = 'panel-toast is-visible ' + (tipo === 'error' ? 'panel-toast--error' : 'panel-toast--success');
            clearTimeout(window.__toastTimer);
            window.__toastTimer = setTimeout(() => {
                toast.classList.remove('is-visible');
            }, 3200);
        }

        function abrirAsignacion(tipo, id, nombre) {
            tipoAsignacion = tipo;
            const modal = document.getElementById('assignModal');
            const titulos = {
                area: 'Asignar área',
                cargo: 'Asignar cargo',
                proyecto: 'Asignar proyecto'
            };
            document.getElementById('assignTitle').textContent = titulos[tipo] || 'Asignar';
            document.getElementById('assignSubtitle').textContent = 'Colaborador: ' + nombre;
            document.getElementById('assignAccion').value = 'asignar_' + tipo;
            document.getElementById('assignUser').value = id;
            document.querySelectorAll('#assignForm [data-tipo]').forEach((field) => {
                field.hidden = field.dataset.tipo !== tipo;
            });
            modal.classList.add('is-open');
        }

        function cerrarAsignacion() {
            document.getElementById('assignModal').classList.remove('is-open');
            document.getElementById('assignForm').reset();
        }

        document.getElementById('assignForm').addEventListener('submit', function (event) {
            event.preventDefault();
            const boton = document.getElementById('assignSubmit');
            boton.disabled = true;

            fetch(PROCESAR_URL, { method: 'POST', body: new FormData(this) })
                .then((res) => res.json())
                .then((data) => {
                    mostrarToast(data.mensaje || 'Operación completada', data.success ? 'success' : 'error');
                    if (data.success) {
                        cerrarAsignacion();
                        setTimeout(() => location.reload(), 700);
                    }
                })
                .catch(() => mostrarToast('No se pudo conectar con el servidor.', 'error'))
                .finally(() => { boton.disabled = false; });
        });

        function eliminarUsuario(id) {
            if (!confirm('¿Eliminar este colaborador permanentemente? Si tiene informes, el sistema sugerirá archivarlo.')) {
                return;
            }
            const formData = new FormData();
            formData.append('accion', 'eliminar');
            formData.append('id_usuario', id);
            fetch(PROCESAR_URL, { method: 'POST', body: formData })
                .then((res) => res.json())
                .then((data) => {
                    mostrarToast(data.mensaje, data.success ? 'success' : 'error');
                    if (data.success) {
                        setTimeout(() => location.reload(), 900);
                    }
                })
                .catch(() => mostrarToast('No se pudo conectar con el servidor.', 'error'));
        }

        document.getElementById('assignModal').addEventListener('click', function (event) {
            if (event.target === this) {
                cerrarAsignacion();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                cerrarAsignacion();
            }
        });
    </script>
</body>

</html>
