<?php

namespace Modules\Cms\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Cleans HTML from the admin rich text editor before it is stored and later shown in the app.
 * Only a small set of formatting tags is kept; anything else (scripts, styles, event handlers,
 * iframes, javascript: links) is removed, keeping its text where that is safe.
 */
class HtmlSanitizer
{
    /** Allowed tags and the attributes each may keep. */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'a' => ['href', 'target', 'rel'],
    ];

    /** Removed together with their content. */
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'form'];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__root');

        if (! $root) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
        }

        self::cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    /** True when the HTML has no visible text (e.g. the editor's empty "<p><br></p>"). */
    public static function isBlank(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0") === '';
    }

    /** Plain text from before the editor (paragraphs split by blank lines) as HTML; HTML is returned as is. */
    public static function fromPlainText(?string $text): ?string
    {
        if ($text === null || $text === '' || $text !== strip_tags($text)) {
            return $text;
        }

        $paragraphs = preg_split('/\R{2,}/', trim($text));

        return implode('', array_map(
            fn ($p) => '<p>'.nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8'), false).'</p>',
            $paragraphs
        ));
    }

    private static function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);

                continue;
            }

            self::cleanChildren($child);

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Unknown tag: keep its (already cleaned) content, drop the tag itself.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            self::cleanAttributes($child, self::ALLOWED[$tag]);
        }
    }

    private static function cleanAttributes(DOMElement $el, array $allowed): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            if (! in_array(strtolower($attr->name), $allowed, true)) {
                $el->removeAttribute($attr->name);
            }
        }

        if ($el->nodeName !== 'a') {
            return;
        }

        $href = trim((string) $el->getAttribute('href'));

        if ($href === '' || ! preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $href)) {
            $el->removeAttribute('href');
        }

        if ($el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        } else {
            $el->removeAttribute('target');
            $el->removeAttribute('rel');
        }
    }
}
