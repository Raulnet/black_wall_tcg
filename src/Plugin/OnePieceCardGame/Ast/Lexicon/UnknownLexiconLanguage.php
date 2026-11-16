<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/** A language the lexicon has no `lexicon.{language}.json` for (one-piece E4/1.4): refused, never defaulted. */
final class UnknownLexiconLanguage extends \RuntimeException
{
    /** @param list<string> $known */
    public static function of(string $language, array $known): self
    {
        $list = $known === [] ? 'none' : implode(', ', $known);

        return new self("No lexicon file for the language \"{$language}\" (known: {$list}).");
    }
}
