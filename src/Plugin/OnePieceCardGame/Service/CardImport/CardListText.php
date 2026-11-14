<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **How a value of the list is read off the DOM — the one whitespace rule of the raw corpus** (one-piece E1/2.1.1).
 *
 * The page is parsed by `DOMDocument` (no regex on markup), which decodes every entity once. A value is then the
 * text of its element, walked node by node:
 *
 * 1. a direct `<h3>` child is the field's LABEL and is dropped (`<h3>Puissance</h3>5000` reads `5000`);
 * 2. a `<br>` is a line break `\n`; an `<img>`, a `<script>`, a `<style>` or a comment contributes nothing;
 * 3. in a text node, every run of LAYOUT whitespace — the ASCII space, tab, CR, LF, form feed — is one space;
 * 4. each line is then trimmed of spaces at both ends, and the value of line breaks at both ends.
 *
 * A NO-BREAK SPACE (U+00A0) is not layout whitespace: it is printed (`[Activation : Principale]`, `DON!! x1`)
 * and is kept as it is, never folded into a space nor trimmed. An empty line between two `<br>` is kept.
 */
final class CardListText
{
    private const LAYOUT_WHITESPACE = '/[ \t\r\n\f]+/';
    private const SILENT = ['img', 'script', 'style'];

    /**
     * Parses a page (or a fragment) as UTF-8 HTML and returns its XPath, libxml's warnings silenced and restored.
     */
    public static function load(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        // The XML declaration makes libxml read the bytes as UTF-8 even when the markup declares no charset.
        $document->loadHTML('<?xml encoding="UTF-8">' . $html, \LIBXML_NONET | \LIBXML_NOERROR | \LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($document);
    }

    /**
     * The value of an element by the rule above, its direct `<h3>` label dropped.
     */
    public static function ofElement(\DOMNode $element): string
    {
        return self::tidy(self::collect($element, true));
    }

    /**
     * The value of a string that is ITSELF markup — a `<select>` option the source escaped twice.
     */
    public static function ofMarkup(string $markup): string
    {
        $body = self::elements(self::load('<body>' . $markup . '</body>'), '//body')[0] ?? null;

        return $body === null ? '' : self::tidy(self::collect($body, false));
    }

    /**
     * The ELEMENTS an XPath query selects, in document order — the query's other nodes, if any, are left out.
     *
     * @return list<\DOMElement>
     */
    public static function elements(\DOMXPath $xpath, string $query, ?\DOMNode $context = null): array
    {
        $found = $xpath->query($query, $context);
        $elements = [];
        foreach ($found === false ? [] : $found as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    private static function collect(\DOMNode $node, bool $dropLabel): string
    {
        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= match (true) {
                $child instanceof \DOMText => (string) preg_replace(self::LAYOUT_WHITESPACE, ' ', $child->data),
                !$child instanceof \DOMElement => '',
                $child->tagName === 'br' => "\n",
                $dropLabel && $child->tagName === 'h3', in_array($child->tagName, self::SILENT, true) => '',
                default => self::collect($child, false),
            };
        }

        return $text;
    }

    private static function tidy(string $text): string
    {
        $lines = array_map(static fn (string $line): string => trim($line, ' '), explode("\n", $text));

        return trim(implode("\n", $lines), "\n");
    }
}
