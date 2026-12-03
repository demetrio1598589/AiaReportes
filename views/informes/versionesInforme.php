<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../app/helpers/navigation.php';

use App\Middleware\AuthMiddleware;
use App\Models\InformeVersionModel;
use App\Models\InformeRevisionModel;
use App\Models\AsistenciaModel;
use App\Utils\FechaHelper;

AuthMiddleware::check();

$rolesRevisor = ['admin', 'gerente_general', 'jefe_proyectos', 'residente_obra', 'administrador_oficina'];
$rolActual = strtolower((string) ($_SESSION['user_role'] ?? ''));
$esRevisor = in_array($rolActual, $rolesRevisor, true);
$idUsuario = (int) ($_SESSION['user']['id_usuario'] ?? 0);

$idInforme = (int) ($_GET['id_informe'] ?? 0);
$rutaRetornoVersiones = app_navigation_return_route(
    'informes',
    $esRevisor ? 'informes/validarInforme' : 'informes/misInformes'
);
$parametrosRetorno = ['uri' => $rutaRetornoVersiones];
if (in_array($rutaRetornoVersiones, ['informes/validarInforme', 'informes/verInformeDiario'], true)) {
    $parametrosRetorno['id'] = $idInforme;
}
$urlRetorno = BASE_PATH . 'index.php?' . http_build_query($parametrosRetorno);
$idVersionSeleccionada = (int) ($_GET['id_version'] ?? 0);
$idComparar = (int) ($_GET['comparar'] ?? 0);
$idVersionA = (int) ($_GET['version_a'] ?? 0);
$idVersionB = (int) ($_GET['version_b'] ?? 0);
$sinComparar = (int) ($_GET['sin_comparar'] ?? 0) === 1;

$error = '';
$informe = null;
$versionModel = new InformeVersionModel();
$revisionModel = new InformeRevisionModel($versionModel->getConnection());
$db = $versionModel->getConnection();

if ($idInforme <= 0) {
    $error = 'No se indicó el informe a consultar.';
} else {
    $stmt = $db->prepare(
        "SELECT i.*, u.nombres, u.apellidos, u.dni, p.nombre_proyecto
         FROM informes i
         JOIN usuarios u ON u.id_usuario = i.id_usuario
         LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
         WHERE i.id_informe = ? LIMIT 1"
    );
    $stmt->execute([$idInforme]);
    $informe = $stmt->fetch(\PDO::FETCH_ASSOC);

    if (!$informe) {
        $error = 'El informe no existe.';
    } elseif (!$esRevisor && (int) $informe['id_usuario'] !== $idUsuario) {
        $error = 'No tiene permisos para consultar las versiones de este informe.';
    } elseif ($esRevisor && $rolActual === 'jefe_proyectos') {
        $stmtProyecto = $db->prepare(
            'SELECT 1
             FROM asignaciones_proyecto
             WHERE id_usuario = :id_usuario
               AND id_proyecto = :id_proyecto
             LIMIT 1'
        );
        $stmtProyecto->execute([
            ':id_usuario' => $idUsuario,
            ':id_proyecto' => (int) $informe['id_proyecto'],
        ]);
        if (!$stmtProyecto->fetchColumn()) {
            $error = 'Solo puede consultar versiones de proyectos que tiene asignados.';
        }
    } elseif ($esRevisor && $rolActual === 'residente_obra') {
        $proyectoUsuario = (int) ((new AsistenciaModel())->obtenerProyectoActual($idUsuario) ?? 0);
        if ($proyectoUsuario <= 0 || (int) $informe['id_proyecto'] !== $proyectoUsuario) {
            $error = 'No tiene permisos para consultar las versiones de informes de otro proyecto.';
        }
    }
}

$versiones = [];
$version = null;
$comparacion = null;
$observacionesVersion = [];

if ($informe && $error === '') {
    $versiones = $versionModel->listarVersiones($idInforme, 100);

    if (empty($versiones)) {
        $error = 'El informe todavía no tiene versiones registradas.';
    } else {
        $versionesPorId = [];
        foreach ($versiones as $item) {
            $versionesPorId[(int) $item['id_version']] = $item;
        }

        if ($idVersionSeleccionada <= 0) {
            $idVersionSeleccionada = (int) $versiones[0]['id_version'];
        }

        $version = $versionModel->obtenerVersion($idVersionSeleccionada);

        if (!$version || (int) $version['id_informe'] !== $idInforme) {
            $error = 'La versión solicitada no pertenece a este informe.';
            $version = null;
        } else {
            $observacionesVersion = $revisionModel->listarObservaciones($idInforme, null, $idVersionSeleccionada);

            if ($idVersionA > 0 || $idVersionB > 0) {
                if (
                    !isset($versionesPorId[$idVersionA], $versionesPorId[$idVersionB])
                    || $idVersionA === $idVersionB
                ) {
                    $error = 'Seleccione dos versiones distintas de este informe.';
                } else {
                    try {
                        $comparacion = $versionModel->compararVersiones($idVersionA, $idVersionB);
                    } catch (\Throwable $e) {
                        $error = $e->getMessage();
                    }
                }
            } elseif ($idComparar > 0 && $idComparar !== $idVersionSeleccionada) {
                try {
                    $comparacion = $versionModel->compararVersiones($idComparar, $idVersionSeleccionada);
                } catch (\Throwable $e) {
                    $error = $e->getMessage();
                }
            } elseif ($idComparar === 0 && !$sinComparar) {
                $versionObservada = null;
                $versionEnviada = null;
                foreach ($versiones as $item) {
                    if ($versionObservada === null && $item['estado_version'] === 'Observado') {
                        $versionObservada = $item;
                    }
                    if ($versionEnviada === null && $item['estado_version'] === 'Enviado') {
                        $versionEnviada = $item;
                    }
                }

                if ($versionObservada && $versionEnviada) {
                    $idVersionA = (int) $versionObservada['id_version'];
                    $idVersionB = (int) $versionEnviada['id_version'];
                    try {
                        $comparacion = $versionModel->compararVersiones($idVersionA, $idVersionB);
                    } catch (\Throwable $e) {
                        $error = $e->getMessage();
                    }
                }
            }
        }
    }
}
if ($comparacion) {
    $idVersionA = (int) $comparacion['anterior']['id_version'];
    $idVersionB = (int) $comparacion['nueva']['id_version'];
}
$marcarDiferencia = static function (string $antes, string $despues, bool $esAntes): string {
    $separar = static function (string $texto): array {
        $tokens = preg_split('/(\s+)/u', $texto, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($tokens === false) {
            $tokens = preg_split('/(\s+)/', $texto, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        }
        return is_array($tokens) ? $tokens : [$texto];
    };

    $tokensAntes = $separar($antes);
    $tokensDespues = $separar($despues);
    $prefijo = 0;
    $maxPrefijo = min(count($tokensAntes), count($tokensDespues));
    while ($prefijo < $maxPrefijo && $tokensAntes[$prefijo] === $tokensDespues[$prefijo]) {
        $prefijo++;
    }

    $sufijo = 0;
    while (
        $sufijo < count($tokensAntes) - $prefijo
        && $sufijo < count($tokensDespues) - $prefijo
        && $tokensAntes[count($tokensAntes) - 1 - $sufijo] === $tokensDespues[count($tokensDespues) - 1 - $sufijo]
    ) {
        $sufijo++;
    }

    $tokens = $esAntes ? $tokensAntes : $tokensDespues;
    $total = count($tokens);
    $inicioCambio = $prefijo;
    $finCambio = $total - $sufijo;
    $html = '';
    foreach ($tokens as $indice => $token) {
        $seguro = htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if ($indice >= $inicioCambio && $indice < $finCambio) {
            $clase = $esAntes ? 'diff-cambio-eliminado' : 'diff-cambio-agregado';
            $tag = $esAntes ? 'del' : 'ins';
            $html .= '<' . $tag . ' class="' . $clase . '">' . $seguro . '</' . $tag . '>';
        } else {
            $html .= $seguro;
        }
    }

    return nl2br($html);
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Versiones del Informe</title>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/footer.css">
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/header.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/footer.js"></script>
    <script defer src="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/js/menu.js"></script>
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/reportes.css?v=20261130b">
    <link rel="stylesheet" href="<?= defined('BASE_PATH') ? BASE_PATH : '/' ?>public/css/panel.css">
</head>

<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>

        <main class="content">
            <a class="back-link" href="<?= htmlspecialchars($urlRetorno, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver
            </a>

            <h2>Historial de versiones
                <a class="help-context-link"
                    href="<?= BASE_PATH ?>index.php?uri=ayudas/gestionAyudas&seccion=versiones"
                    title="Ver la guía de versiones">? Ayuda</a>
            </h2>

            <?php if ($error !== ''): ?>
                <div class="aia-alert aia-alert-danger" style="margin-top:16px;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($informe): ?>
                <div class="versiones-consulta-meta">
                    <div><strong>Informe:</strong> <?= htmlspecialchars((string) $informe['titulo_informe']) ?></div>
                    <div><strong>Tipo:</strong> <?= htmlspecialchars((string) $informe['tipo_informe']) ?></div>
                    <div><strong>Autor:</strong> <?= htmlspecialchars($informe['nombres'] . ' ' . $informe['apellidos']) ?></div>
                    <div><strong>Fecha:</strong> <?= htmlspecialchars(FechaHelper::conDiaSemana((string) $informe['fecha_informe'])) ?></div>
                    <div><strong>Estado:</strong> <?= htmlspecialchars((string) $informe['estado_informe']) ?></div>
                    <div><strong>Versión actual:</strong> v<?= max(1, (int) $informe['version_actual']) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($version): ?>
                <div class="versiones-consulta-grid">
                    <aside class="versiones-consulta-lista">
                        <h3>Versiones</h3>
                        <?php foreach ($versiones as $item): ?>
                            <?php
                            $activa = (int) $item['id_version'] === (int) $version['id_version'];
                            $url = BASE_PATH . 'index.php?' . http_build_query([
                                'uri' => 'informes/versionesInforme',
                                'id_informe' => $idInforme,
                                'id_version' => (int) $item['id_version'],
                                'return_to' => $rutaRetornoVersiones,
                            ]);
                            ?>
                            <a href="<?= $url ?>" class="version-selector <?= $activa ? 'activa' : '' ?>">
                                <span class="version-selector-numero">v<?= (int) $item['numero_version'] ?></span>
                                <span class="version-selector-tipo"><?= htmlspecialchars((string) $item['tipo_version']) ?></span>
                                <span class="version-selector-fecha"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $item['fecha_creacion']))) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </aside>

                    <div class="versiones-consulta-detalle">
                        <div class="version-detalle-header">
                            <h3>Versión v<?= (int) $version['numero_version'] ?>
                                · <?= htmlspecialchars((string) $version['tipo_version']) ?></h3>
                            <span class="version-badge"><?= htmlspecialchars((string) $version['estado_version']) ?></span>
                        </div>
                        <p class="version-detalle-meta">
                            <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $version['fecha_creacion']))) ?>
                            · <?= htmlspecialchars((string) $version['autor']) ?>
                            · Origen: <?= htmlspecialchars((string) $version['origen']) ?>
                        </p>
                        <?php if (!empty($version['comentario_cambio'])): ?>
                            <div class="aia-alert aia-alert-info"><?= htmlspecialchars((string) $version['comentario_cambio']) ?></div>
                        <?php endif; ?>

                        <div class="versiones-consulta-acciones">
                            <?php
                            $versionesOrdenadas = array_reverse($versiones);
                            $indiceActual = 0;
                            foreach ($versionesOrdenadas as $i => $item) {
                                if ((int) $item['id_version'] === (int) $version['id_version']) {
                                    $indiceActual = $i;
                                    break;
                                }
                            }
                            $anterior = $versionesOrdenadas[$indiceActual - 1] ?? null;
                            ?>
                            <?php if ($anterior): ?>
                                <a class="btn-pill btn-version"
                                    href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars(http_build_query([
                                        'uri' => 'informes/versionesInforme',
                                        'id_informe' => $idInforme,
                                        'id_version' => (int) $version['id_version'],
                                        'comparar' => (int) $anterior['id_version'],
                                        'return_to' => $rutaRetornoVersiones,
                                    ]), ENT_QUOTES, 'UTF-8') ?>">
                                    ⇄ Comparar con v<?= (int) $anterior['numero_version'] ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($comparacion): ?>
                                <a class="btn-pill btn-draft"
                                    href="<?= BASE_PATH ?>index.php?<?= htmlspecialchars(http_build_query([
                                        'uri' => 'informes/versionesInforme',
                                        'id_informe' => $idInforme,
                                        'id_version' => (int) $version['id_version'],
                                        'sin_comparar' => 1,
                                        'return_to' => $rutaRetornoVersiones,
                                    ]), ENT_QUOTES, 'UTF-8') ?>">
                                    Cerrar comparador
                                </a>
                            <?php endif; ?>
                        </div>

                        <form class="version-comparador-form" method="GET"
                            action="<?= BASE_PATH ?>index.php">
                            <input type="hidden" name="uri" value="informes/versionesInforme">
                            <input type="hidden" name="id_informe" value="<?= $idInforme ?>">
                            <input type="hidden" name="id_version" value="<?= (int) $version['id_version'] ?>">
                            <input type="hidden" name="return_to" value="<?= htmlspecialchars($rutaRetornoVersiones, ENT_QUOTES, 'UTF-8') ?>">
                            <label>
                                Versión anterior
                                <select name="version_a" required>
                                    <?php foreach (array_reverse($versiones) as $item): ?>
                                        <option value="<?= (int) $item['id_version'] ?>"
                                            <?= (int) $item['id_version'] === ($idVersionA ?: (int) ($comparacion['anterior']['id_version'] ?? 0)) ? 'selected' : '' ?>>
                                            v<?= (int) $item['numero_version'] ?> · <?= htmlspecialchars((string) $item['tipo_version']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                Versión nueva
                                <select name="version_b" required>
                                    <?php foreach (array_reverse($versiones) as $item): ?>
                                        <option value="<?= (int) $item['id_version'] ?>"
                                            <?= (int) $item['id_version'] === ($idVersionB ?: (int) ($comparacion['nueva']['id_version'] ?? 0)) ? 'selected' : '' ?>>
                                            v<?= (int) $item['numero_version'] ?> · <?= htmlspecialchars((string) $item['tipo_version']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit" class="btn-pill btn-version">Comparar versiones</button>
                        </form>

                        <section class="version-contenido">
                            <h4>Contenido guardado</h4>
                            <?php $contenido = $version['contenido']; ?>
                            <?php if (!empty($contenido['titulo'])): ?>
                                <p><strong>Título:</strong> <?= htmlspecialchars((string) $contenido['titulo']) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($contenido['contenido_html'])): ?>
                                <div class="informe-html"><?= $contenido['contenido_html'] ?></div>
                            <?php endif; ?>

                            <?php if (empty($contenido['contenido_html'])): ?>
                                <?php $textos = $contenido['textos'] ?? []; ?>
                                <?php $seccionesTexto = [
                                    'introduccion' => 'Introducción',
                                    'objetivos_generales' => 'Objetivos generales',
                                    'objetivos_especificos' => 'Objetivos específicos',
                                    'conclusiones' => 'Conclusiones',
                                    'recomendaciones' => 'Recomendaciones',
                                    'lecciones_aprendidas' => 'Lecciones aprendidas',
                                ]; ?>
                                <?php foreach ($seccionesTexto as $clave => $etiqueta): ?>
                                    <?php if (!empty($textos[$clave])): ?>
                                        <h5><?= htmlspecialchars($etiqueta) ?></h5>
                                        <div class="informe-html"><?= $textos[$clave] ?></div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?php if (empty($contenido['contenido_html']) && !empty($contenido['actividades'])): ?>
                                <h4>Actividades</h4>
                                <?php foreach ($contenido['actividades'] as $indice => $actividad): ?>
                                    <div class="actividad-bloque">
                                        <h5 style="margin-top:0;"><?= ($indice + 1) ?>. <?= htmlspecialchars((string) ($actividad['titulo'] ?? '')) ?></h5>
                                        <?php if (!empty($actividad['descripcion_es_html'])): ?>
                                            <div class="informe-html"><?= $actividad['descripcion'] ?></div>
                                        <?php else: ?>
                                            <p style="white-space: pre-wrap;"><?= htmlspecialchars((string) ($actividad['descripcion'] ?? '')) ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($actividad['fotos'])): ?>
                                            <div class="fotos-grid">
                                                <?php foreach ($actividad['fotos'] as $foto): ?>
                                                    <?php $ruta = BASE_PATH . 'public/Uploads/informes/' . $foto['ruta']; ?>
                                                    <img src="<?= htmlspecialchars($ruta) ?>" loading="lazy" onclick="window.open(this.src)">
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </section>

                        <section class="version-observaciones">
                            <h4>Observaciones ligadas a esta versión (<?= count($observacionesVersion) ?>)</h4>
                            <?php if (empty($observacionesVersion)): ?>
                                <p class="observaciones-vacio">Esta versión no tiene observaciones registradas.</p>
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($observacionesVersion as $obs): ?>
                                        <li>
                                            <strong><?= htmlspecialchars((string) $obs['seccion']) ?>:</strong>
                                            <?= htmlspecialchars((string) $obs['observacion']) ?>
                                            <em>(<?= htmlspecialchars((string) $obs['estado_observacion']) ?>)</em>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </section>

                        <?php if ($comparacion): ?>
                            <section class="version-diff">
                                <h4>Comparador: v<?= (int) $comparacion['anterior']['numero_version'] ?>
                                    → v<?= (int) $comparacion['nueva']['numero_version'] ?></h4>
                                <p class="diff-leyenda">
                                    <del class="diff-cambio-eliminado">Rojo: contenido retirado</del>
                                    <ins class="diff-cambio-agregado">Verde: contenido agregado</ins>
                                </p>

                                <?php if (empty($comparacion['secciones'])): ?>
                                    <p class="observaciones-vacio">No se detectaron cambios de contenido entre ambas versiones.</p>
                                <?php else: ?>
                                    <div class="diff-tabla">
                                        <?php foreach ($comparacion['secciones'] as $cambio): ?>
                                            <div class="diff-fila">
                                                <div class="diff-seccion"><?= htmlspecialchars($cambio['seccion']) ?></div>
                                                <div class="diff-columna diff-antes">
                                                    <span class="diff-etiqueta">Antes</span>
                                                    <p><?= $cambio['antes'] !== '' ? $marcarDiferencia($cambio['antes'], $cambio['despues'], true) : '<em>(vacío)</em>' ?></p>
                                                </div>
                                                <div class="diff-columna diff-despues">
                                                    <span class="diff-etiqueta">Después</span>
                                                    <p><?= $cambio['despues'] !== '' ? $marcarDiferencia($cambio['antes'], $cambio['despues'], false) : '<em>(vacío)</em>' ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <?php require __DIR__ . '/../layout/footer.php'; ?>
</body>

</html>
