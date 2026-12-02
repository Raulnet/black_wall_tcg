<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * The keywords of a card, read in its English text (ADR 0503): every term printed between braces (`{Blocker}`,
 * `{Go Solo}`), once, in the order of the text. Every such term is a keyword (ADR 0504) — none is sorted out here.
 */
final class CyberpunkKeywordReader
{
    /** @return list<string> */
    public static function read(?string $text): array
    {
        if ($text === null || preg_match_all('/\{([^{}]+)\}/u', $text, $matches) === false) {
            return [];
        }
        $terms = [];
        foreach ($matches[1] as $term) {
            $term = trim($term);
            if ($term !== '' && !\in_array($term, $terms, true)) {
                $terms[] = $term;
            }
        }

        return $terms;
    }
}
