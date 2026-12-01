<?php
/**
 * Helpers de paginación compartidos por las vistas del panel.
 * Uso:
 *   require __DIR__ . '/../layout/pager.php';
 *   echo panelCount($desde, $hasta, $total, 'colaboradores');
 *   echo panelPager($page, $total_pages, fn($i) => BASE_PATH . 'index.php?uri=...&page=' . $i);
 */
if (!function_exists('panelCount')) {
    function panelCount(int $desde, int $hasta, int $total, string $label = 'registros'): string
    {
        if ($total <= 0) {
            return '<span class="panel-count">Sin ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
        }

        return '<span class="panel-count">Mostrando <strong>' . $desde . '</strong> a <strong>' . $hasta
            . '</strong> de <strong>' . $total . '</strong> ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}

if (!function_exists('panelPager')) {
    function panelPager(int $page, int $totalPages, callable $urlFor): string
    {
        if ($totalPages <= 1) {
            return '';
        }

        $page = max(1, min($page, $totalPages));
        $html = '<nav class="pager" aria-label="Paginación">';

        $html .= $page > 1
            ? '<a href="' . htmlspecialchars((string) $urlFor($page - 1), ENT_QUOTES, 'UTF-8') . '" aria-label="Página anterior">&lsaquo;</a>'
            : '<span class="is-disabled" aria-hidden="true">&lsaquo;</span>';

        $window = 1;
        $pages = [];
        for ($i = 1; $i <= $totalPages; $i++) {
            if ($i === 1 || $i === $totalPages || abs($i - $page) <= $window) {
                $pages[] = $i;
            }
        }

        $previous = 0;
        foreach ($pages as $i) {
            if ($previous !== 0 && $i - $previous > 1) {
                $html .= '<span class="is-gap" aria-hidden="true">&hellip;</span>';
            }

            if ($i === $page) {
                $html .= '<span class="is-active" aria-current="page">' . $i . '</span>';
            } else {
                $html .= '<a href="' . htmlspecialchars((string) $urlFor($i), ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
            }
            $previous = $i;
        }

        $html .= $page < $totalPages
            ? '<a href="' . htmlspecialchars((string) $urlFor($page + 1), ENT_QUOTES, 'UTF-8') . '" aria-label="Página siguiente">&rsaquo;</a>'
            : '<span class="is-disabled" aria-hidden="true">&rsaquo;</span>';

        return $html . '</nav>';
    }
}
