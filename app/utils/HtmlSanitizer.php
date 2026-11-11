<?php
namespace App\Utils;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

/**
 * Sanitizador de HTML para el editor WYSIWYG (P5).
 *
 * Solo conserva etiquetas, atributos y estilos de una lista blanca.
 * Cualquier etiqueta desconocida se desenvuelve (se mantiene su texto) y
 * las etiquetas peligrosas se eliminan por completo.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'sub', 'sup',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code',
        'a', 'img', 'hr',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'div', 'span', 'figure', 'figcaption',
    ];

    private const BLOCKED_TAGS = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'select', 'option', 'textarea', 'link', 'meta',
        'base', 'title', 'head', 'svg', 'math', 'template', 'noscript',
    ];

    private const GLOBAL_ATTRIBUTES = ['style', 'title'];

    private const TAG_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'td' => ['colspan', 'rowspan', 'scope'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'col' => ['span'],
        'colgroup' => ['span'],
        'table' => ['border', 'cellpadding', 'cellspacing'],
    ];

    private const ALLOWED_STYLES = [
        'text-align', 'vertical-align', 'color', 'background-color',
        'font-size', 'font-weight', 'font-style', 'text-decoration',
        'width', 'height', 'max-width', 'min-width',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
        'border-color', 'border-width', 'border-style', 'border-collapse',
        'list-style-type', 'white-space',
    ];

    /**
     * Devuelve el HTML limpio. Si no se puede procesar, devuelve una cadena vacía.
     */
    public static function limpiar(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>',
            LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return '';
        }

        $xpath = new DOMXPath($document);
        $body = $xpath->query('//body')->item(0);
        if (!$body instanceof DOMElement) {
            return '';
        }

        self::limpiarHijos($body);

        $result = '';
        foreach ($body->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return trim($result);
    }

    private static function limpiarHijos(DOMElement $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            self::limpiarNodo($parent, $child);
        }
    }

    private static function limpiarNodo(DOMElement $parent, DOMNode $child): void
    {
        if ($child instanceof DOMText) {
            return;
        }

        if (!$child instanceof DOMElement) {
            $parent->removeChild($child);
            return;
        }

        $tag = strtolower($child->nodeName);

        if (in_array($tag, self::BLOCKED_TAGS, true)) {
            $parent->removeChild($child);
            return;
        }

        if (!in_array($tag, self::ALLOWED_TAGS, true)) {
            // Desenvolver: conservar el contenido y descartar la etiqueta.
            $moved = [];
            foreach ($child->childNodes as $grandChild) {
                $moved[] = $grandChild;
            }
            foreach ($moved as $grandChild) {
                $parent->insertBefore($grandChild, $child);
            }
            $parent->removeChild($child);

            foreach ($moved as $grandChild) {
                self::limpiarNodo($parent, $grandChild);
            }
            return;
        }

        self::limpiarAtributos($child);
        self::limpiarHijos($child);
    }

    private static function limpiarAtributos(DOMElement $element): void
    {
        $tag = strtolower($element->nodeName);
        $allowed = array_merge(
            self::GLOBAL_ATTRIBUTES,
            self::TAG_ATTRIBUTES[$tag] ?? []
        );

        $remove = [];
        $targetBlank = false;

        foreach ($element->attributes as $attribute) {
            $name = strtolower($attribute->nodeName);
            $value = (string) $attribute->nodeValue;

            if (!in_array($name, $allowed, true)) {
                $remove[] = $attribute->nodeName;
                continue;
            }

            if ($name === 'href' || $name === 'src') {
                if (!self::urlPermitida($value, $name === 'src')) {
                    $remove[] = $attribute->nodeName;
                }
                continue;
            }

            if ($name === 'target' && $value !== '_blank') {
                $remove[] = $attribute->nodeName;
                continue;
            }
            if ($name === 'target' && $value === '_blank') {
                $targetBlank = true;
            }

            if ($name === 'style') {
                $style = self::limpiarEstilo($value);
                if ($style === '') {
                    $remove[] = $attribute->nodeName;
                } else {
                    $element->setAttribute('style', $style);
                }
                continue;
            }

            if (in_array($name, ['width', 'height', 'colspan', 'rowspan', 'span', 'border', 'cellpadding', 'cellspacing'], true)) {
                if (!preg_match('/^\d{1,5}$/', trim($value))) {
                    $remove[] = $attribute->nodeName;
                }
            }
        }

        foreach ($remove as $name) {
            $element->removeAttribute($name);
        }

        if ($targetBlank) {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function urlPermitida(string $url, bool $isImage): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }

        // Normalizar espacios y caracteres de control usados para ofuscar esquemas.
        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7F]+/', '', $url));

        if (str_starts_with($normalized, 'data:')) {
            return $isImage
                && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=]+$#i', $url) === 1;
        }

        if (preg_match('#^(https?:|mailto:|tel:)#i', $normalized)) {
            return true;
        }

        if (str_starts_with($normalized, '//')) {
            return true;
        }

        // Cualquier otro esquema (javascript:, vbscript:, file:, etc.) se rechaza.
        if (preg_match('/^[a-z][a-z0-9+.\-]*:/i', $normalized)) {
            return false;
        }

        // Rutas relativas y anclas.
        return true;
    }

    private static function limpiarEstilo(string $style): string
    {
        $style = str_ireplace('!important', '', $style);
        $allowed = [];

        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);

            if (!in_array($property, self::ALLOWED_STYLES, true) || $value === '') {
                continue;
            }

            if (preg_match('/(url\s*\(|expression|javascript|@import|behavior|-moz-binding)/i', $value)) {
                continue;
            }

            if (!preg_match('/^[#%\w\s.,()\-\+\/*]+$/u', $value)) {
                continue;
            }

            $allowed[] = $property . ': ' . $value;
        }

        return implode('; ', $allowed);
    }
}
