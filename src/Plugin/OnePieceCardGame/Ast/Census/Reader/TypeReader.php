<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census\Reader;

use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusForm;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusLine;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;

/**
 * **Types between braces and texts between quotes, and the phrases that hold them** (one-piece E4/0.2, ⚖️ E4-6).
 *
 * `types` files each `{…}` under its name, read `type du corpus` when the list prints that type on a card, else
 * REJECTED (a type no card carries is a pending reference); each `"…"` under its text, read `inclus dans un type du
 * corpus` or `inclus dans un nom du corpus` when some type or name contains it, else rejected.
 *
 * `type_forms` files the phrase around them, normalised: `{T} type`, `the {T} type`, `{T} or {T} type`, `a type
 * including "Q"`, `type includes "Q"`, `card name includes "Q"`… A quoted text that no such phrase holds is rejected
 * with its context: the census does not know what it is.
 */
final readonly class TypeReader implements CensusReader
{
    private const OUTSIDE = 'guillemets hors d\'une forme de type';
    private const BRACES = '/\{([^{}\n]*)\}/u';
    private const QUOTES = '/"([^"\n]*)"/u';
    private const BRACE_FORM = '/(?<![\w])(?:(?:has |have )?(?:both )?the )?\{[^{}\n]*\}(?:(?:,|,? or|,? and) '
        . '(?:the )?\{[^{}\n]*\})*(?: types?)?/u';
    private const QUOTE_FORM = '/(?<![\w])(?:(?:an?|the|its|their) )?(?:type|types|card name|name)'
        . '(?: including| includes| include) "[^"\n]*"(?: in (?:its|their) types?)?/u';

    /**
     * @param array<string, true> $types every type the list prints
     * @param list<string>        $names every name the list prints
     */
    public function __construct(private array $types, private array $names)
    {
    }

    public function read(CensusLine $line, CensusTallies $tallies, CensusCoverage $coverage): void
    {
        preg_match_all(self::BRACES, $line->prose, $braces, \PREG_SET_ORDER, $line->bodyStart);
        foreach ($braces as $brace) {
            isset($this->types[$brace[1]])
                ? $tallies->file(CensusFamily::Types, '{' . $brace[1] . '}', $line->card, 'type du corpus')
                : $tallies->reject(CensusFamily::Types, '{' . $brace[1] . '}', $line->card, 'type absent du corpus');
        }
        preg_match_all(self::QUOTES, $line->prose, $quotes, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE, $line->bodyStart);
        foreach ($quotes as $quote) {
            if ($line->inSpan($quote[0][1])) {
                continue;
            }
            $quote = [$quote[0][0], $quote[1][0]];
            $where = $this->contains($quote[1]);
            $where === null
                ? $tallies->reject(CensusFamily::Types, '"' . $quote[1] . '"', $line->card, 'inclus dans rien')
                : $tallies->file(CensusFamily::Types, '"' . $quote[1] . '"', $line->card, $where);
        }
        $held = [];
        foreach ([self::BRACE_FORM, self::QUOTE_FORM] as $pattern) {
            preg_match_all($pattern, $line->prose, $forms, \PREG_OFFSET_CAPTURE, $line->bodyStart);
            foreach ($forms[0] as [$form, $offset]) {
                $tallies->file(CensusFamily::TypeForms, CensusForm::normalize($form), $line->card);
                $coverage->mark($offset, \strlen($form));
                $held[$offset] = $offset + \strlen($form);
            }
        }
        preg_match_all(self::QUOTES, $line->prose, $quoted, \PREG_OFFSET_CAPTURE, $line->bodyStart);
        foreach ($quoted[0] as [$quote, $offset]) {
            if (!$line->inSpan($offset) && !self::inside($held, $offset)) {
                $context = CensusForm::context($line->prose, $offset, 3, 4);
                $tallies->reject(CensusFamily::TypeForms, $context, $line->card, self::OUTSIDE);
                $coverage->mark($offset, \strlen($quote));
            }
        }
    }

    private function contains(string $text): ?string
    {
        foreach (array_keys($this->types) as $type) {
            if (str_contains((string) $type, $text)) {
                return 'inclus dans un type du corpus';
            }
        }
        foreach ($this->names as $name) {
            if (str_contains($name, $text)) {
                return 'inclus dans un nom du corpus';
            }
        }

        return null;
    }

    /**
     * @param array<int, int> $spans start => end
     */
    private static function inside(array $spans, int $offset): bool
    {
        foreach ($spans as $start => $end) {
            if ($offset >= $start && $offset < $end) {
                return true;
            }
        }

        return false;
    }
}
