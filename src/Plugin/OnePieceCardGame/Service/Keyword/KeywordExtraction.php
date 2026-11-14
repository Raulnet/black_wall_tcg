<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

/**
 * What {@see OnePieceKeywordExtractor} reads in a card text: two answers that never overlap (one-piece E1/2.2).
 *
 * `$keywords` are the dictionary entries the text prints, deduplicated on (id, value), in order of first appearance;
 * the same parameterised keyword printed with two values is two entries. `$undeclared` is every bracketed span no
 * entry declares, exactly as printed — a card name cited by rule 2.1.2, a type, the Counter value of 2.10 — once
 * each, in order of first appearance. They are NOT keywords and are never returned as such: they are what the
 * discovery command (task 4.3) reads.
 */
final readonly class KeywordExtraction
{
    /**
     * @param list<PrintedKeyword> $keywords
     * @param list<string>         $undeclared
     */
    public function __construct(
        public array $keywords,
        public array $undeclared,
    ) {
    }
}
