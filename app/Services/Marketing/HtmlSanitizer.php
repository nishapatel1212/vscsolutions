<?php

namespace App\Services\Marketing;

/**
 * Allow-list HTML sanitizer for email template bodies authored in TinyMCE.
 * Strips anything that isn't a plain, email-safe tag/attribute — no
 * <script>/<iframe>/<object>/<embed>, no on* event handlers, no
 * javascript:/data: URLs in href/src. Inline `style` is allowed since
 * that's how TinyMCE/the email wrapper express formatting.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'div',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li',
        'a', 'img',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th',
        'blockquote', 'hr', 'pre', 'code',
    ];

    private const ALLOWED_ATTRS = [
        'style', 'class', 'id', 'align', 'valign',
        'href', 'src', 'alt', 'title', 'target', 'rel',
        'width', 'height', 'cellpadding', 'cellspacing', 'border', 'colspan', 'rowspan', 'role',
    ];

    public function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $container = $dom->getElementsByTagName('div')->item(0);

        if (!$container) {
            return '';
        }

        $this->cleanNode($dom, $container);

        $output = '';
        foreach (iterator_to_array($container->childNodes) as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function cleanNode(\DOMDocument $dom, \DOMNode $node): void
    {
        $children = iterator_to_array($node->childNodes);

        foreach ($children as $child) {
            if ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            /** @var \DOMElement $child */
            $tag = strtolower($child->tagName);

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap disallowed-but-harmless containers' text instead of
                // dropping content entirely (e.g. a pasted <section>), but
                // always drop genuinely dangerous tags outright.
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'meta', 'link'], true)) {
                    $node->removeChild($child);
                    continue;
                }

                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $this->cleanAttributes($child);
            $this->cleanNode($dom, $child);
        }
    }

    private function cleanAttributes(\DOMElement $el): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);

            if (str_starts_with($name, 'on') || !in_array($name, self::ALLOWED_ATTRS, true)) {
                $el->removeAttribute($attr->name);
                continue;
            }

            if (in_array($name, ['href', 'src'], true)) {
                $value = trim($attr->value);
                if (preg_match('/^\s*(javascript|data|vbscript)\s*:/i', $value)) {
                    $el->removeAttribute($attr->name);
                }
            }
        }
    }
}
