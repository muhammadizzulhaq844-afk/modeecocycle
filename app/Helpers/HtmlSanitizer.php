<?php

declare(strict_types=1);

namespace App\Helpers;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitasi HTML berbasis whitelist (DOMDocument) untuk isi materi pembelajaran.
 * Mencegah XSS tersimpan sambil tetap mempertahankan pemformatan teks edukasi.
 */
final class HtmlSanitizer
{
    /** @var array<int, string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr',
        'h2', 'h3', 'h4',
        'strong', 'b', 'em', 'i', 'u', 'mark', 'code', 'small',
        'ul', 'ol', 'li',
        'blockquote', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'a', 'img', 'div', 'span',
    ];

    /** @var array<int, string> Tag yang seluruh isinya dibuang. */
    private const DROP_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'frame', 'frameset',
        'object', 'embed', 'applet', 'form', 'noscript',
        'template', 'svg', 'math', 'link', 'meta', 'base',
    ];

    /** @var array<string, array<int, string>> */
    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'class'],
        'table' => ['class'],
        'th' => ['scope', 'colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'blockquote' => ['class'],
        'div' => ['class'],
        'span' => ['class'],
        'figure' => ['class'],
        'figcaption' => ['class'],
    ];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        if (!class_exists(DOMDocument::class)) {
            return nl2br(htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!doctype html><html><head><meta charset="utf-8"></head><body><div id="__ecocycle_root__">'
            . $html
            . '</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__ecocycle_root__');
        if ($root === null) {
            return '';
        }

        self::sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }

            // Rekursi ke anak terlebih dahulu.
            self::sanitizeNode($child);

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Hapus tag tidak dikenal tapi pertahankan teks/anak aman di dalamnya.
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $allowedAttrs = self::ALLOWED_ATTRS[$tag] ?? [];
            $attrNames = [];
            foreach ($child->attributes as $attr) {
                $attrNames[] = $attr->name;
            }

            foreach ($attrNames as $attrName) {
                $lowerAttr = strtolower($attrName);
                if (str_starts_with($lowerAttr, 'on') || !in_array($lowerAttr, $allowedAttrs, true)) {
                    $child->removeAttribute($attrName);
                    continue;
                }

                $value = trim($child->getAttribute($attrName));
                if ($lowerAttr === 'href' && !self::isSafeUrl($value, false)) {
                    $child->removeAttribute($attrName);
                } elseif ($lowerAttr === 'src' && !self::isSafeUrl($value, true)) {
                    $child->removeAttribute($attrName);
                } elseif ($lowerAttr === 'class') {
                    // Izinkan hanya karakter nama kelas CSS sederhana.
                    $cleanClass = trim((string) preg_replace('/[^A-Za-z0-9_\-\s]/', '', $value));
                    if ($cleanClass === '') {
                        $child->removeAttribute($attrName);
                    } else {
                        $child->setAttribute($attrName, $cleanClass);
                    }
                } elseif ($lowerAttr === 'target') {
                    if ($value === '_blank') {
                        $child->setAttribute('rel', 'noopener noreferrer');
                    } else {
                        $child->removeAttribute('target');
                    }
                }
            }
        }
    }

    private static function isSafeUrl(string $url, bool $isImage): bool
    {
        if ($url === '') {
            return false;
        }

        // Hapus karakter kontrol & spasi tersembunyi sebelum mengecek skema.
        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7f]+/', '', $url));
        if (str_starts_with($normalized, 'javascript:')
            || str_starts_with($normalized, 'vbscript:')
            || str_starts_with($normalized, 'data:')
            || str_starts_with($normalized, '//')
        ) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return true;
        }

        if (!$isImage && str_starts_with($url, '#')) {
            return true;
        }

        $scheme = parse_url($normalized, PHP_URL_SCHEME);
        if ($isImage) {
            return in_array($scheme, ['http', 'https'], true);
        }

        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }
}
