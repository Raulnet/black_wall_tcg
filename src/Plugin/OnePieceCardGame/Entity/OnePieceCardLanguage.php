<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Entity;

/**
 * The language a card of the corpus is printed in — its name, its text and its types — and the language of the
 * official list a Set was read from, a closed vocabulary of the plugin (one-piece E1/1.2.1, ADR 0199, ADR 0200).
 *
 * The French list is the source and wins (ADR 0182, ADR 0199): a card both lists know keeps its French name, text and
 * types; a card only the English list knows enters in English. The two are never merged inside one card, so a card
 * has ONE language, and two cards of different languages do not share their types (`Straw Hat Crew` and its French
 * name are two strings).
 */
enum OnePieceCardLanguage: string
{
    case French = 'fr';
    case English = 'en';
}
