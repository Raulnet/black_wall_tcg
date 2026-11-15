<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

/**
 * What an undeclared bracketed form is, by a rule said and tested, never guessed (one-piece E1/4.3).
 *
 * - `CardName`: its inner text is exactly the name of a card of the corpus, after the extractor's normalisation —
 *   rule 2.1.2 (« du texte entre crochets […] fait référence aux cartes dont le nom de carte est indiqué »);
 * - `Excluded`: the tracked exclusion file lists it, with its reason;
 * - `Unknown`: everything else — what the guard points out, and what makes it exit non-zero.
 *
 * The order is the order of the test: a card name first, then an exclusion.
 */
enum BracketClass: string
{
    case CardName = 'card_name';
    case Excluded = 'excluded';
    case Unknown = 'unknown';
}
