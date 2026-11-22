<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **The words of a FAQ PDF, page by page**, out of the XHTML `pdftotext -bbox-layout` writes (one-piece E4/5.4):
 * one `<page>` per page, one `<word xMin yMin xMax yMax>` per word. The `<flow>`, `<block>` and `<line>` groupings
 * are not read — `pdftotext` merges a question's line and an answer's line that share a height into one line, so only
 * the positions say which column a word is in ({@see FaqLayout}).
 */
final class FaqBboxText
{
    private const WORD = '/<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="[\d.]+">(.*?)<\/word>/s';

    /**
     * @return list<list<FaqWord>> the words of each page, in the document's order
     */
    public static function pages(string $xhtml): array
    {
        $pages = [];
        foreach (\array_slice(preg_split('/<page\b/', $xhtml) ?: [], 1) as $index => $page) {
            preg_match_all(self::WORD, $page, $matches, \PREG_SET_ORDER);
            $pages[] = array_map(static fn (array $match): FaqWord => new FaqWord(
                (float) $match[1],
                (float) $match[2],
                (float) $match[3],
                html_entity_decode($match[4], \ENT_QUOTES | \ENT_XML1, 'UTF-8'),
                $index + 1,
            ), $matches);
        }

        return $pages;
    }
}
