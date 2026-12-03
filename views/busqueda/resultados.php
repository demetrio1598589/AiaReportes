<?php
$etiquetasTiposBusqueda = $tiposDisponibles;
$etiquetasTiposBusqueda['informes'] = 'Informes';
$etiquetasTiposBusqueda['justificaciones'] = 'Justificaciones';
$etiquetasTiposBusqueda['notificaciones'] = 'Notificaciones';
$rolesGestionUsuarios = ['admin', 'gerente_general', 'administrador_oficina'];
if (!in_array($rol, $rolesGestionUsuarios, true)) {
    unset($etiquetasTiposBusqueda['usuarios']);
}
if (!in_array($rol, ['admin', 'gerente_general'], true)) {
    unset($etiquetasTiposBusqueda['proyectos']);
}
$tiposMostrados = $tipo === 'todo'
    ? array_values(array_filter(array_keys($etiquetasTiposBusqueda), static function (string $valor): bool {
        return $valor !== 'todo';
    }))
    : [$tipo];

$marcarCoincidencias = static function (string $texto, string $consulta): string {
    $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES, 'UTF-8');
    $texto = htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    $palabras = preg_split('/\s+/u', trim($consulta), -1, PREG_SPLIT_NO_EMPTY);
    foreach (array_slice($palabras ?: [], 0, 8) as $palabra) {
        $palabraEscapada = htmlspecialchars($palabra, ENT_QUOTES, 'UTF-8');
        if ($palabraEscapada !== '') {
            $texto = preg_replace(
                '/(' . preg_quote($palabraEscapada, '/') . ')/iu',
                '<mark>$1</mark>',
                $texto
            );
        }
    }

    return $texto;
};
$dashboardUrl = BASE_PATH . 'index.php?uri=' . rawurlencode($dashboardRuta);
$totalResultados = 0;
foreach ($resultados as $grupoResultado) {
    $totalResultados += (int) ($grupoResultado['total'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Búsqueda global</title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/styles.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/header.css?v=global-search-2">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/footer.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/panel.css">
    <link rel="stylesheet" href="<?= BASE_PATH ?>public/css/busqueda.css?v=1">
    <script defer src="<?= BASE_PATH ?>public/js/header.js"></script>
    <script defer src="<?= BASE_PATH ?>public/js/menu.js"></script>
</head>
<body>
    <?php require __DIR__ . '/../layout/header.php'; ?>
    <div class="container">
        <?php require __DIR__ . '/../layout/menu.php'; ?>
        <main class="content global-search-page">
            <nav class="global-search-breadcrumb" aria-label="Migas de pan">
                <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>">Inicio</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Búsqueda</span>
            </nav>

            <header class="global-search-heading">
                <span class="global-search-eyebrow">Búsqueda global</span>
                <h1>Resultados</h1>
                <?php if ($consulta !== ''): ?>
                    <p>
                        Coincidencias para <strong>“<?= htmlspecialchars($consulta, ENT_QUOTES, 'UTF-8') ?>”</strong>
                        <?php if ($tipo === 'todo'): ?>
                            <span>· <?= $totalResultados ?> resultado<?= $totalResultados === 1 ? '' : 's' ?></span>
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <p>Busca información disponible según tu usuario y permisos.</p>
                <?php endif; ?>
            </header>

            <?php if ($error !== ''): ?>
                <div class="global-search-message is-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($consulta === ''): ?>
                <section class="global-search-empty">
                    <span class="bi bi-search" aria-hidden="true"></span>
                    <h2>¿Qué necesitas encontrar?</h2>
                    <p>Usa el buscador del encabezado y, si lo deseas, elige una categoría en el filtro.</p>
                </section>
            <?php elseif ($error === '' && $totalResultados === 0): ?>
                <section class="global-search-empty">
                    <span class="bi bi-search" aria-hidden="true"></span>
                    <h2>No encontramos coincidencias</h2>
                    <p>Prueba con otros términos o selecciona otra categoría.</p>
                </section>
            <?php else: ?>
                <?php foreach ($tiposMostrados as $tipoMostrado): ?>
                    <?php
                    $grupo = $resultados[$tipoMostrado] ?? ['items' => [], 'total' => 0];
                    $elementos = $grupo['items'] ?? [];
                    $totalGrupo = (int) ($grupo['total'] ?? 0);
                    $paginas = $tipo === 'todo' ? 1 : (int) ceil($totalGrupo / 20);
                    ?>
                    <?php if (!empty($elementos)): ?>
                        <section class="global-search-section" aria-labelledby="search-title-<?= htmlspecialchars($tipoMostrado, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="global-search-section-head">
                                <div>
                                    <h2 id="search-title-<?= htmlspecialchars($tipoMostrado, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($etiquetasTiposBusqueda[$tipoMostrado] ?? ucfirst($tipoMostrado), ENT_QUOTES, 'UTF-8') ?>
                                    </h2>
                                    <span><?= $totalGrupo ?> coincidencia<?= $totalGrupo === 1 ? '' : 's' ?></span>
                                </div>
                                <?php if ($tipo === 'todo' && $totalGrupo > count($elementos)): ?>
                                    <a class="global-search-more" href="<?= htmlspecialchars(
                                        BASE_PATH . 'index.php?' . http_build_query([
                                            'uri' => 'busqueda/resultados',
                                            'q' => $consulta,
                                            'tipo' => $tipoMostrado,
                                        ]),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">
                                        Ver todos <span aria-hidden="true">→</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="global-search-results">
                                <?php foreach ($elementos as $elemento): ?>
                                    <?php
                                    $resumen = (string) ($elemento['resumen'] ?? '');
                                    if (function_exists('mb_substr')) {
                                        $resumen = mb_substr($resumen, 0, 260, 'UTF-8');
                                    } else {
                                        $resumen = substr($resumen, 0, 260);
                                    }
                                    $fechaResultado = !empty($elemento['fecha']) ? strtotime((string) $elemento['fecha']) : false;
                                    ?>
                                    <a class="global-search-result" href="<?= htmlspecialchars($elemento['url'], ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="global-search-result-icon bi <?= $tipoMostrado === 'informes'
                                            ? 'bi-file-earmark-text'
                                            : ($tipoMostrado === 'justificaciones'
                                                ? 'bi-clipboard-check'
                                                : ($tipoMostrado === 'notificaciones'
                                                    ? 'bi-bell'
                                                    : ($tipoMostrado === 'usuarios' ? 'bi-person' : 'bi-kanban'))) ?>"
                                            aria-hidden="true"></span>
                                        <span class="global-search-result-content">
                                            <strong><?= $marcarCoincidencias((string) $elemento['titulo'], $consulta) ?></strong>
                                            <?php if ($resumen !== ''): ?>
                                                <span class="global-search-result-summary"><?= $marcarCoincidencias($resumen, $consulta) ?></span>
                                            <?php endif; ?>
                                            <span class="global-search-result-meta">
                                                <?= $marcarCoincidencias((string) ($elemento['meta'] ?? ''), $consulta) ?>
                                                <?php if ($fechaResultado): ?>
                                                    <span aria-hidden="true">·</span>
                                                    <time datetime="<?= htmlspecialchars(date('c', $fechaResultado), ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= date('d/m/Y H:i', $fechaResultado) ?>
                                                    </time>
                                                <?php endif; ?>
                                            </span>
                                        </span>
                                        <span class="bi bi-arrow-up-right global-search-result-arrow" aria-hidden="true"></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($tipo !== 'todo' && $paginas > 1): ?>
                                <nav class="global-search-pagination" aria-label="Paginación de resultados">
                                    <?php if ($pagina > 1): ?>
                                        <a href="<?= htmlspecialchars(
                                            BASE_PATH . 'index.php?' . http_build_query([
                                                'uri' => 'busqueda/resultados',
                                                'q' => $consulta,
                                                'tipo' => $tipo,
                                                'page' => $pagina - 1,
                                            ]),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">Anterior</a>
                                    <?php endif; ?>
                                    <span>Página <?= $pagina ?> de <?= $paginas ?></span>
                                    <?php if ($pagina < $paginas): ?>
                                        <a href="<?= htmlspecialchars(
                                            BASE_PATH . 'index.php?' . http_build_query([
                                                'uri' => 'busqueda/resultados',
                                                'q' => $consulta,
                                                'tipo' => $tipo,
                                                'page' => $pagina + 1,
                                            ]),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">Siguiente</a>
                                    <?php endif; ?>
                                </nav>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
