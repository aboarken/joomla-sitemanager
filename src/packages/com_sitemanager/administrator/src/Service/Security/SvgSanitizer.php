<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;

/**
 * Cleans SVG files: removes scripts, event handlers, external references and anything that can run code.
 */
final class SvgSanitizer
{
    private const ALLOWED_ELEMENTS = [
        'svg', 'g', 'defs', 'desc', 'title', 'metadata', 'symbol', 'use', 'image', 'switch', 'style',
        'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'textpath',
        'lineargradient', 'radialgradient', 'stop', 'pattern', 'clippath', 'mask', 'marker', 'filter',
        'feblend', 'fecolormatrix', 'fecomponenttransfer', 'fecomposite', 'feconvolvematrix', 'fediffuselighting',
        'fedisplacementmap', 'fedistantlight', 'feflood', 'fefunca', 'fefuncb', 'fefuncg', 'fefuncr', 'fegaussianblur',
        'feimage', 'femerge', 'femergenode', 'femorphology', 'feoffset', 'fepointlight', 'fespecularlighting',
        'fespotlight', 'fetile', 'feturbulence', 'fedropshadow', 'view', 'a',
        // common editor metadata (namespaced, harmless)
        'rdf', 'work', 'format', 'type', 'namedview', 'grid', 'guide',
    ];

    /** Number of things removed during the last clean() */
    public int $removed = 0;

    /**
     * @throws ApiException when the SVG cannot be parsed or uses DOCTYPE/entities
     */
    public function clean(string $svg): string
    {
        $this->removed = 0;

        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            throw new ApiException(422, 'svg_invalid', Lang::t('COM_SITEMANAGER_ERR_SVG_DOCTYPE'));
        }

        $previous = libxml_use_internal_errors(true);
        $dom      = new \DOMDocument();
        $ok       = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$ok || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
            throw new ApiException(422, 'svg_invalid', Lang::t('COM_SITEMANAGER_ERR_SVG_INVALID'));
        }

        // Processing instructions (PHP tags, xml-stylesheet) are removed
        $xpath = new \DOMXPath($dom);

        // iterator_to_array() takes an array only from PHP 8.2 on
        $instructions = $xpath->query('//processing-instruction()');

        foreach ($instructions ? iterator_to_array($instructions) : [] as $pi) {
            $pi->parentNode?->removeChild($pi);
            $this->removed++;
        }

        $this->cleanNode($dom->documentElement);

        $out = $dom->saveXML($dom->documentElement);

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $out;
    }

    private function cleanNode(\DOMElement $el): void
    {
        foreach (iterator_to_array($el->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                if (!\in_array(strtolower($child->localName), self::ALLOWED_ELEMENTS, true)) {
                    $el->removeChild($child);
                    $this->removed++;
                    continue;
                }

                $this->cleanNode($child);
            } elseif ($child instanceof \DOMProcessingInstruction || $child instanceof \DOMEntityReference) {
                $el->removeChild($child);
                $this->removed++;
            }
        }

        // <style> contents
        if (strtolower($el->localName) === 'style') {
            $css = $el->textContent;
            $clean = $this->cleanCss($css);

            if ($clean !== $css) {
                $el->textContent = $clean;
                $this->removed++;
            }
        }

        foreach (iterator_to_array($el->attributes) as $attr) {
            /** @var \DOMAttr $attr */
            $name  = strtolower($attr->localName);
            $value = trim((string) $attr->value, " \f\n\r\t\v\0");

            if (str_starts_with($name, 'on')) {
                $el->removeAttributeNode($attr);
                $this->removed++;
                continue;
            }

            if (
                \in_array($name, ['href', 'src', 'action', 'formaction', 'from', 'to', 'values', 'by'], true)
                || ($attr->namespaceURI === 'http://www.w3.org/1999/xlink' && $name === 'href')
            ) {
                // Only local references (#id) and embedded raster images are allowed
                $isLocal = str_starts_with($value, '#');
                $isImage = (bool) preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=\s]+$#i', $value);

                if (\in_array($name, ['href', 'src'], true) && !$isLocal && !$isImage) {
                    $el->removeAttributeNode($attr);
                    $this->removed++;
                    continue;
                }

                if (preg_match('/(javascript|vbscript|data)\s*:/i', $value) && !$isImage) {
                    $el->removeAttributeNode($attr);
                    $this->removed++;
                    continue;
                }
            }

            if ($name === 'style') {
                $clean = $this->cleanCss($value);

                if ($clean !== $value) {
                    $attr->value = $clean;
                    $this->removed++;
                }

                continue;
            }

            // url(...) references in presentation attributes must be local
            if (stripos($value, 'url(') !== false && !preg_match('/^url\(\s*[\'"]?#[^)]*\)$/i', $value)) {
                $el->removeAttributeNode($attr);
                $this->removed++;
            }
        }
    }

    private function cleanCss(string $css): string
    {
        // A backslash writes a letter as a code (u\72l is url): such a style is dropped whole
        if (str_contains($css, '\\')) {
            return '';
        }

        $css = (string) preg_replace('/@import[^;]*;?/i', '', $css);
        $css = (string) preg_replace('/expression\s*\([^)]*\)/i', '', $css);
        $css = (string) preg_replace('/(javascript|vbscript)\s*:/i', '', $css);

        // url() only with local references
        return (string) preg_replace_callback('/url\(\s*([\'"]?)([^)\'"]*)\1\s*\)/i', static function (array $m): string {
            return str_starts_with(trim($m[2], " \f\n\r\t\v\0"), '#') ? $m[0] : 'none';
        }, $css);
    }
}
