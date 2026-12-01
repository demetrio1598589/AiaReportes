<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

use App\Middleware\AuthMiddleware;
use App\Models\InformeModel;
use App\Utils\FechaHelper;

// Verificar sesión y rol
AuthMiddleware::checkRole(['Admin', 'Gerente_General', 'Jefe_Proyectos', 'Residente_Obra', 'Administrador_Oficina']);

$usuario_revisor = $_SESSION['user'] ?? null;
$informeModel = new InformeModel();

$rolRevisor = strtolower((string) ($_SESSION['user_role'] ?? ''));
$esResidenteObra = $rolRevisor === 'residente_obra';
$esJefeProyectos = $rolRevisor === 'jefe_proyectos';
$idRevisor = (int) ($usuario_revisor['id_usuario'] ?? 0);
$proyectoRevisor = 0;
if ($esResidenteObra) {
    $proyectoRevisor = (int) ((new \App\Models\AsistenciaModel())
        ->obtenerProyectoActual($idRevisor) ?? 0);
}
$proyectosFiltro = $esJefeProyectos
    ? (new \App\Models\ProyectoModel())->getByUsuario($idRevisor)
    : (new \App\Models\ProyectoModel())->getAll();
if ($esResidenteObra) {
    $proyectosFiltro = array_values(array_filter(
        $proyectosFiltro,
        static function (array $proyecto) use ($proyectoRevisor): bool {
            return (int) $proyecto['id_proyecto'] === $proyectoRevisor;
        }
    ));
}
$idsProyectosFiltro = array_map('intval', array_column($proyectosFiltro, 'id_proyecto'));
$proyectoSolicitado = max(0, (int) ($_GET['proyecto'] ?? 0));
$proyectoSeleccionado = $esResidenteObra ? $proyectoRevisor : $proyectoSolicitado;
$proyectoNoPermitido = $proyectoSeleccionado > 0
    && !in_array($proyectoSeleccionado, $idsProyectosFiltro, true);
$sinProyecto = ($esResidenteObra || $esJefeProyectos) && empty($idsProyectosFiltro);
$usuarioSolicitado = max(0, (int) ($_GET['usuario'] ?? 0));
$usuariosFiltro = $proyectoSeleccionado > 0 && !$proyectoNoPermitido
    ? $informeModel->obtenerUsuariosPorProyecto($proyectoSeleccionado)
    : [];
$idsUsuariosFiltro = array_map('intval', array_column($usuariosFiltro, 'id_usuario'));
$usuarioNoPermitido = $usuarioSolicitado > 0
    && ($proyectoSeleccionado <= 0 || !in_array($usuarioSolicitado, $idsUsuariosFiltro, true));

$tipo = (string) ($_GET['tipo'] ?? 'Todos');
if (!in_array($tipo, ['Todos', 'Diario', 'Semanal'], true)) {
    $tipo = 'Todos';
}
$fecha_desde = trim((string) ($_GET['fecha_desde'] ?? ''));
$fecha_hasta = trim((string) ($_GET['fecha_hasta'] ?? ''));
foreach (['fecha_desde', 'fecha_hasta'] as $campoFecha) {
    if ($$campoFecha !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $$campoFecha)) {
        $$campoFecha = '';
    }
}

$filtros = [];
if ($tipo !== 'Todos') {
    $filtros['tipo_informe'] = $tipo;
}
if ($fecha_desde !== '') {
    $filtros['fecha_desde'] = $fecha_desde;
}
if ($fecha_hasta !== '') {
    $filtros['fecha_hasta'] = $fecha_hasta;
}
$filtros['id_usuario'] = $usuarioNoPermitido || $usuarioSolicitado <= 0 ? null : $usuarioSolicitado;

if ($sinProyecto || $proyectoNoPermitido || $usuarioNoPermitido) {
    $generados = [];
    $totalGenerados = 0;
    $totalPaginas = 1;
    $page = 1;
} else {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = 20;

    if ($esResidenteObra) {
        $proyectoFiltro = $proyectoRevisor;
    } elseif ($esJefeProyectos) {
        $proyectoFiltro = $proyectoSolicitado > 0 ? $proyectoSolicitado : $idsProyectosFiltro;
    } else {
        $proyectoFiltro = $proyectoSolicitado > 0 ? $proyectoSolicitado : null;
    }
    $totalGenerados = $informeModel->contarInformesGenerados($proyectoFiltro, $filtros);
    $totalPaginas = max(1, (int) ceil($totalGenerados / $limit));
    $page = min($page, $totalPaginas);
    $offset = ($page - 1) * $limit;

    $generados = $informeModel->obtenerInformesGenerados($proyectoFiltro, $filtros, $limit, $offset);
}

// Parámetros que deben conservarse en la paginación.
$paramsPagina = [
    'uri' => 'informes/generados',
    'tipo' => $tipo,
    'proyecto' => $proyectoSolicitado,
    'usuario' => $usuarioSolicitado,
];
if ($fecha_desde !== '') {
    $paramsPagina['fecha_desde'] = $fecha_desde;
}
if ($fecha_hasta !== '') {
    $paramsPagina['fecha_hasta'] = $fecha_hasta;
}
$queryPagina = http_build_query($paramsPagina);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informes Generados - Sistema de Asistencia</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=20261117">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <style>
        .gen-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            margin-top: 16px;
        }

        .gen-card table {
            width: 100%;
            border-collapse: collapse;
        }

        .gen-card th,
        .gen-card td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #edf2f7;
            vertical-align: top;
        }

        .gen-card th {
            background: #f7fafc;
            color: #4a5568;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .gen-badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .gen-badge.diario {
            background: #e0f2fe;
            color: #0369a1;
        }

        .gen-badge.semanal {
            background: #ede9fe;
            color: #5b21b6;
        }

        .gen-badge.justificacion {
            background: #fef3c7;
            color: #92400e;
        }

        .gen-filtros {
            background: #fff;
            border-radius: 12px;
            padding: 16px 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            align-items: flex-end;
            margin-top: 16px;
        }

        .gen-filtros .grupo {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .gen-filtros label {
            font-size: 12px;
            font-weight: 700;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .gen-filtros select,
        .gen-filtros input[type="date"] {
            padding: 9px 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: inherit;
            color: #2d3748;
        }

        .btn-filtrar {
            padding: 10px 18px;
            background: #4f46e5;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-limpiar {
            padding: 10px 14px;
            background: #eef2ff;
            color: #4338ca;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }

        .btn-ver {
            padding: 7px 12px;
            background: #4f46e5;
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .pagination {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 22px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 14px;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            color: #4a5568;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
        }

        .pagination a:hover {
            background: #edf2f7;
        }

        .pagination .active {
            background: #4f46e5;
            color: #fff;
            border-color: #4f46e5;
        }

        .total-registros {
            margin-top: 18px;
            text-align: right;
            font-size: 12px;
            color: #a0aec0;
        }
    </style>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130b">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>

    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <div class="title">
                <h2>Informes Generados</h2>
                <p>Informes creados por el sistema o a partir de una justificación: usuario, día o semana generada y
                    motivo.</p>
            </div>

            <form method="GET" action="<?= BASE_PATH ?>index.php" class="gen-filtros">
                <input type="hidden" name="uri" value="informes/generados">
                <?php if ($esResidenteObra): ?>
                    <input type="hidden" name="proyecto" value="<?= $proyectoRevisor ?>">
                    <div class="grupo">
                        <label for="proyecto-residente-generado">Proyecto asignado</label>
                        <input id="proyecto-residente-generado"
                            value="<?= htmlspecialchars((string) ($proyectosFiltro[0]['nombre_proyecto'] ?? 'Sin proyecto asignado')) ?>"
                            disabled>
                    </div>
                <?php else: ?>
                    <div class="grupo">
                        <label for="filtro-proyecto-generado">Proyecto</label>
                        <select id="filtro-proyecto-generado" name="proyecto"
                            onchange="this.form.elements.usuario.value=''; this.form.submit()">
                            <option value="0"><?= $esJefeProyectos ? 'Todos mis proyectos' : 'Todos los proyectos' ?></option>
                            <?php foreach ($proyectosFiltro as $proyectoFiltro): ?>
                                <?php $idProyectoFiltro = (int) $proyectoFiltro['id_proyecto']; ?>
                                <option value="<?= $idProyectoFiltro ?>"
                                    <?= $proyectoSolicitado === $idProyectoFiltro ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $proyectoFiltro['nombre_proyecto']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="grupo">
                    <label for="filtro-usuario-generado">Usuario del proyecto</label>
                    <select id="filtro-usuario-generado" name="usuario"
                        <?= $proyectoSeleccionado <= 0 || $proyectoNoPermitido ? 'disabled' : '' ?>>
                        <option value=""><?= $proyectoSeleccionado > 0 ? 'Todos los usuarios' : 'Seleccione un proyecto primero' ?></option>
                        <?php foreach ($usuariosFiltro as $usuarioFiltro): ?>
                            <?php $idUsuarioFiltro = (int) $usuarioFiltro['id_usuario']; ?>
                            <option value="<?= $idUsuarioFiltro ?>"
                                <?= $usuarioSolicitado === $idUsuarioFiltro ? 'selected' : '' ?>>
                                <?= htmlspecialchars(trim($usuarioFiltro['nombres'] . ' ' . $usuarioFiltro['apellidos'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grupo">
                    <label for="tipo">Tipo</label>
                    <select name="tipo" id="tipo">
                        <option value="Todos" <?= $tipo === 'Todos' ? 'selected' : '' ?>>Todos</option>
                        <option value="Diario" <?= $tipo === 'Diario' ? 'selected' : '' ?>>Diarios</option>
                        <option value="Semanal" <?= $tipo === 'Semanal' ? 'selected' : '' ?>>Semanales</option>
                    </select>
                </div>

                <div class="grupo">
                    <label for="fecha_desde">Desde</label>
                    <input type="date" id="fecha_desde" name="fecha_desde" value="<?= htmlspecialchars($fecha_desde) ?>">
                </div>

                <div class="grupo">
                    <label for="fecha_hasta">Hasta</label>
                    <input type="date" id="fecha_hasta" name="fecha_hasta" value="<?= htmlspecialchars($fecha_hasta) ?>">
                </div>

                <button type="submit" class="btn-filtrar">Filtrar</button>
                <a href="<?= BASE_PATH ?>index.php?uri=informes/generados" class="btn-limpiar">Limpiar</a>
            </form>

            <div class="gen-card">
                <?php if (empty($generados)): ?>
                    <div class="report-empty-state">
                        <i class="bi bi-folder2-open" aria-hidden="true"></i>
                        <?php if ($sinProyecto): ?>
                            <p>No tiene proyectos asignados para consultar informes generados.</p>
                        <?php elseif ($proyectoNoPermitido): ?>
                            <p>El proyecto solicitado no está disponible para su usuario.</p>
                        <?php elseif ($usuarioNoPermitido): ?>
                            <p>El usuario seleccionado no pertenece al proyecto indicado.</p>
                        <?php else: ?>
                            <p>No hay informes generados con los filtros seleccionados.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="tabla-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Generado el</th>
                                    <th>Usuario</th>
                                    <th>Informe generado</th>
                                    <th>Motivo</th>
                                    <th>Generado por</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($generados as $g):
                                    $esSemanal = ($g['tipo_informe'] ?? '') === 'Semanal';
                                    $inicioSemana = $esSemanal
                                        ? date('Y-m-d', strtotime('monday this week', strtotime($g['fecha_informe'])))
                                        : null;
                                    $finSemana = $esSemanal
                                        ? date('Y-m-d', strtotime('+6 days', strtotime($inicioSemana)))
                                        : null;

                                    $motivo = trim((string) ($g['motivo_generacion'] ?? ''));
                                    if ($motivo === '') {
                                        $motivo = trim((string) ($g['motivo_justificacion'] ?? ''));
                                    }
                                    if ($motivo === '') {
                                        $motivo = 'Generado automáticamente por el sistema.';
                                    }

                                    $fechaGeneracion = $g['fecha_generacion'] ?: $g['fecha_solicitud'] ?: null;
                                    ?>
                                    <tr>
                                        <td style="font-size:13px; color:#4b5563;">
                                            <?= $fechaGeneracion
                                                ? FechaHelper::fechaHoraConDia($fechaGeneracion)
                                                : '—' ?>
                                        </td>
                                        <td>
                                            <div style="font-weight: 700; color: #2d3748;">
                                                <?= htmlspecialchars((string) $g['autor']) ?>
                                            </div>
                                            <div style="font-size: 11px; color: #718096;">
                                                DNI: <?= htmlspecialchars((string) $g['dni']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="gen-badge <?= $esSemanal ? 'semanal' : 'diario' ?>">
                                                <?= $esSemanal ? 'Semanal' : 'Diario' ?>
                                            </span>
                                            <div style="font-size: 13px; color: #4b5563; margin-top: 4px;">
                                                <?php if ($esSemanal): ?>
                                                    SEM <?= (int) date('W', strtotime($inicioSemana)) ?>
                                                    · <?= date('d/m', strtotime($inicioSemana)) ?> -
                                                    <?= date('d/m/Y', strtotime($finSemana)) ?>
                                                <?php else: ?>
                                                    <?= FechaHelper::formatoCortoConDia($g['fecha_informe']) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div style="font-size: 11px; color: #a0aec0;">
                                                <?= htmlspecialchars((string) ($g['nombre_proyecto'] ?? 'Sede Central')) ?>
                                            </div>
                                        </td>
                                        <td style="max-width: 320px;">
                                            <div style="font-size: 13px; color: #374151;">
                                                <?= nl2br(htmlspecialchars($motivo)) ?>
                                            </div>
                                            <?php if (!empty($g['motivo_justificacion'])): ?>
                                                <span class="gen-badge justificacion" style="margin-top:6px;">Con justificación</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size:13px; color:#4b5563;">
                                            <?= $g['generador'] !== null && $g['generador'] !== ''
                                                ? htmlspecialchars((string) $g['generador'])
                                                : 'Sistema' ?>
                                        </td>
                                        <td>
                                            <span
                                                style="font-size: 12px; font-weight: 700; color: <?= $g['estado_informe'] === 'Aprobado' ? '#059669' : ($g['estado_informe'] === 'Observado' || $g['estado_informe'] === 'En Correccion' ? '#dc2626' : '#4b5563') ?>;">
                                                <?= htmlspecialchars((string) $g['estado_informe']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $parametrosDetalle = [
                                                'uri' => 'informes/validarInforme',
                                                'id' => (int) $g['id_informe'],
                                                'return_to' => 'informes/generados',
                                                'proyecto' => $proyectoSolicitado,
                                                'usuario' => $usuarioSolicitado,
                                                'tipo' => $tipo,
                                                'fecha_desde' => $fecha_desde,
                                                'fecha_hasta' => $fecha_hasta,
                                                'page' => $page,
                                            ];
                                            ?>
                                            <a href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars(http_build_query($parametrosDetalle), ENT_QUOTES, 'UTF-8') ?>"
                                                class="btn-ver">Ver trazabilidad</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <p class="total-registros">
                        Mostrando <?= $totalGenerados > 0 ? (($page - 1) * $limit + 1) : 0 ?>–<?= min($page * $limit, $totalGenerados) ?>
                        de <?= $totalGenerados ?> informes generados
                    </p>

                    <?php if ($totalPaginas > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="<?= BASE_PATH ?>index.php?<?= $queryPagina ?>&page=<?= $page - 1 ?>">« Anterior</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                <a href="<?= BASE_PATH ?>index.php?<?= $queryPagina ?>&page=<?= $i ?>"
                                    class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>

                            <?php if ($page < $totalPaginas): ?>
                                <a href="<?= BASE_PATH ?>index.php?<?= $queryPagina ?>&page=<?= $page + 1 ?>">Siguiente »</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
