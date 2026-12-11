<?php
namespace App\Core;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Cleans rich text HTML before it is printed in a public view.
 */
class RichText
{
    /**
     * Clean rich text HTML by stripping disallowed tags and attributes.
     */
    public static function clean(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $allowedTags = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><blockquote><table><thead><tbody><tr><th><td><a>';
        $html = strip_tags($html, $allowedTags);

        $document = new DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>');
        libxml_clear_errors();
        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//*') as $element) {
            $isAnchor = $element->nodeName === 'a';
            $attributeNames = [];
            foreach ($element->attributes as $attribute) {
                $attributeNames[] = $attribute->nodeName;
            }
            foreach ($attributeNames as $attributeName) {
                if ($isAnchor && $attributeName === 'href') {
                    if (preg_match('~^https?://~i', $element->getAttribute('href')) !== 1) {
                        $element->removeAttribute($attributeName);
                    }
                } elseif (!$isAnchor || $attributeName !== 'href') {
                    $element->removeAttribute($attributeName);
                }
            }
            if ($isAnchor) {
                $element->setAttribute('rel', 'nofollow noopener');
            }
        }

        $rootDiv = $document->getElementsByTagName('div')->item(0);
        $innerHtml = '';
        foreach ($rootDiv->childNodes as $childNode) {
            $innerHtml .= $document->saveHTML($childNode);
        }

        return $innerHtml;
    }

    /**
     * Clean article HTML written in the dashboard editor before it is printed.
     * Keeps headings, lists, tables, links, images, simple colors and YouTube embeds.
     * Everything else is removed, and every attribute is checked.
     */
    public static function cleanArticle(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $document = new DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_NONET);
        libxml_clear_errors();

        $rootDiv = $document->getElementsByTagName('div')->item(0);
        if ($rootDiv === null) {
            return '';
        }

        $xpath = new DOMXPath($document);
        $junkNodes = [];
        foreach ($xpath->query('//comment() | //processing-instruction()') as $junkNode) {
            $junkNodes[] = $junkNode;
        }
        foreach ($junkNodes as $junkNode) {
            if ($junkNode->parentNode !== null) {
                $junkNode->parentNode->removeChild($junkNode);
            }
        }

        $allowedTags = [
            'p', 'br', 'hr', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code',
            'ul', 'ol', 'li', 'a', 'img', 'iframe',
            'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        ];
        $dropTags = [
            'script', 'style', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea',
            'select', 'option', 'link', 'meta', 'base', 'svg', 'math', 'noscript', 'template',
            'frame', 'frameset', 'title', 'head', 'audio', 'video', 'source', 'canvas',
        ];

        $elements = [];
        foreach ($rootDiv->getElementsByTagName('*') as $element) {
            $elements[] = $element;
        }
        $elements = array_reverse($elements);

        foreach ($elements as $element) {
            if ($element->parentNode === null) {
                continue;
            }

            $name = strtolower($element->nodeName);

            if (in_array($name, $dropTags, true)) {
                $element->parentNode->removeChild($element);
                continue;
            }

            if (!in_array($name, $allowedTags, true)) {
                while ($element->firstChild !== null) {
                    $element->parentNode->insertBefore($element->firstChild, $element);
                }
                $element->parentNode->removeChild($element);
                continue;
            }

            $keep = self::cleanArticleAttributes($element, $name);
            if (!$keep) {
                $element->parentNode->removeChild($element);
            }
        }

        $innerHtml = '';
        foreach ($rootDiv->childNodes as $childNode) {
            $innerHtml .= $document->saveHTML($childNode);
        }

        return $innerHtml;
    }

    /**
     * Keep only safe attributes on one article element.
     * Returns false when the element must be removed (for example an image with an unsafe source).
     */
    private static function cleanArticleAttributes(DOMElement $element, string $name): bool
    {
        $values = [];
        foreach ($element->attributes as $attribute) {
            $values[strtolower($attribute->nodeName)] = (string) $attribute->nodeValue;
        }
        $attributeNames = array_keys($values);
        foreach ($attributeNames as $attributeName) {
            $element->removeAttribute($attributeName);
        }

        if ($name === 'iframe') {
            $source = '';
            if (isset($values['src'])) {
                $source = preg_replace('/[\x00-\x20]+/', '', $values['src']);
            }
            if ($source === null) {
                return false;
            }
            if (strpos($source, '//') === 0) {
                $source = 'https:' . $source;
            }
            $pattern = '~^https://(www\.)?(youtube\.com|youtube-nocookie\.com)/embed/[A-Za-z0-9_-]{6,20}(\?[A-Za-z0-9=&_%.-]{0,100})?$~';
            if (preg_match($pattern, $source) !== 1) {
                return false;
            }
            $element->setAttribute('src', $source);
            self::copyDimension($element, $values, 'width');
            self::copyDimension($element, $values, 'height');
            $element->setAttribute('frameborder', '0');
            $element->setAttribute('allowfullscreen', 'allowfullscreen');
            $element->setAttribute('loading', 'lazy');
            $element->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups');
            return true;
        }

        if ($name === 'img') {
            $source = '';
            if (isset($values['src'])) {
                $source = preg_replace('/[\x00-\x20]+/', '', $values['src']);
            }
            if ($source === null || $source === '') {
                return false;
            }
            $safeSource = false;
            if (preg_match('~^https?://~i', $source) === 1) {
                $safeSource = true;
            } elseif (preg_match('~^/uploads/[A-Za-z0-9/_.-]+$~', $source) === 1) {
                $safeSource = true;
            } elseif (preg_match('~^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=]+$~i', $source) === 1) {
                $safeSource = true;
            }
            if (!$safeSource) {
                return false;
            }
            $element->setAttribute('src', $source);
            if (isset($values['alt'])) {
                $element->setAttribute('alt', $values['alt']);
            }
            if (isset($values['title'])) {
                $element->setAttribute('title', $values['title']);
            }
            self::copyDimension($element, $values, 'width');
            self::copyDimension($element, $values, 'height');
        }

        if ($name === 'a' && isset($values['href'])) {
            $href = preg_replace('/[\x00-\x20]+/', '', $values['href']);
            $safeHref = false;
            if ($href !== null && preg_match('~^https?://~i', $href) === 1) {
                $safeHref = true;
            } elseif ($href !== null && preg_match('~^/(?!/)[^\s]*$~', $href) === 1) {
                $safeHref = true;
            }
            if ($safeHref) {
                $element->setAttribute('href', $href);
                $element->setAttribute('rel', 'nofollow noopener');
            }
            if (isset($values['title'])) {
                $element->setAttribute('title', $values['title']);
            }
        }

        if (($name === 'td' || $name === 'th')) {
            foreach (['colspan', 'rowspan'] as $spanName) {
                if (isset($values[$spanName]) && preg_match('/^[0-9]{1,2}$/', $values[$spanName]) === 1) {
                    $element->setAttribute($spanName, $values[$spanName]);
                }
            }
        }

        if (isset($values['style'])) {
            $style = self::cleanStyle($values['style']);
            if ($style !== '') {
                $element->setAttribute('style', $style);
            }
        }

        if (isset($values['class'])) {
            $classes = [];
            foreach (preg_split('/\s+/', trim($values['class'])) as $token) {
                if (preg_match('/^(table|table-bordered|table-striped|table-hover|table-sm|img-fluid)$/', $token) === 1) {
                    $classes[] = $token;
                }
            }
            if (!empty($classes)) {
                $element->setAttribute('class', implode(' ', $classes));
            }
        }

        return true;
    }

    /**
     * Copy a numeric width or height attribute (for example 560 or 50%).
     */
    private static function copyDimension(DOMElement $element, array $values, string $name): void
    {
        if (isset($values[$name]) && preg_match('/^[0-9]{1,4}%?$/', $values[$name]) === 1) {
            $element->setAttribute($name, $values[$name]);
        }
    }

    /**
     * Keep only a short list of harmless CSS properties with plain values.
     */
    private static function cleanStyle(string $style): string
    {
        $allowedProperties = [
            'color', 'background-color', 'text-align', 'font-weight', 'font-style',
            'text-decoration', 'width', 'height', 'max-width', 'float',
        ];

        $kept = [];
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if (!in_array($property, $allowedProperties, true)) {
                continue;
            }
            if (preg_match('/^[#a-zA-Z0-9%.,()\s-]{1,60}$/', $value) !== 1) {
                continue;
            }
            $lowerValue = strtolower($value);
            if (strpos($lowerValue, 'url') !== false || strpos($lowerValue, 'expression') !== false || strpos($lowerValue, 'javascript') !== false) {
                continue;
            }
            $kept[] = $property . ': ' . $value;
        }

        return implode('; ', $kept);
    }
}
