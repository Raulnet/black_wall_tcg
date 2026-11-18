<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **A printed form of a dictionary entry** (one-piece E4/1.4): the text the cards print, in the closed notation of
 * `document/ast/lexicon.md#notation` — printed characters, a space for any run of white space, `{name}` for a variable
 * the lexicon declares (`up to {n}`, `with a cost of {n}`, `set {selector} as active`).
 *
 * `$cards` are the card numbers that print it (at least one, verified against the tracked corpus by the lexicon
 * test). `$fold` names the LISTED fold that relates it to another form of the same entry, `$of` (`cards` is the
 * `plural` of `card`, `trashes` the `third_person` of `trash`); both are null for a base form. `$value` is the number
 * a printed character stands for (a circled digit of `don-symbols`: `➁` is 2), null for any other form. `$longForm`
 * says the form of a `keywords` entry is the keyword's LONG FORM (ADR 0221, one-piece E4/2.4.3): the words that say
 * exactly what the keyword says, declared in `keywords.json`, read as the keyword. `$characteristic` says the form of
 * a `selector` entry NAMES the characteristic of a comparable filter without comparing it (one-piece E4/5.1.3, schema
 * 1.7: « the base power of », the characteristic a value fixed carries) — never read by the selector parser. `$total`
 * says the form of a `selector` filter is a SUM over the selection (lexicon 1.11, schema 1.8: « with a total cost of
 * {n} », `Selector.total`, 8.4.4), not a characteristic of each card. `$participle` says the form of an
 * `instructions` entry is the PAST PARTICIPLE of a verb no card prints in the imperative (lexicon 1.16, E4/5.1.10:
 * « removed », 4.11): read as a `past_participle` fold, with no base form to fold. `$negated` says the form of a
 * `selector` entry prints the NEGATION of its entry with no marker (lexicon 1.26, E4/5.1.20: « monocolored », a card
 * that is not multicolored, 2.3.2): read as the entry's filter, negated, as after the `negation` fold's marker.
 */
final readonly class LexiconForm
{
    /**
     * @param list<string> $cards
     */
    public function __construct(
        public string $text,
        public array $cards,
        public ?string $fold = null,
        public ?string $of = null,
        public ?int $value = null,
        public bool $longForm = false,
        public bool $characteristic = false,
        public bool $total = false,
        public bool $participle = false,
        public bool $negated = false,
    ) {
    }

    /**
     * The form cut by the notation, left to right. A `{` that does not open a declared variable name is a
     * {@see \InvalidArgumentException}: the notation is closed.
     *
     * @param list<string> $variables the variable names the lexicon declares
     *
     * @return list<LexiconSegment>
     */
    public function segments(array $variables): array
    {
        $parts = preg_split('/(\{[a-z]+\}| )/', $this->text, -1, \PREG_SPLIT_DELIM_CAPTURE | \PREG_SPLIT_NO_EMPTY);
        $segments = [];
        foreach ($parts === false ? [] : $parts as $part) {
            if ($part === ' ') {
                $segments[] = new LexiconSegment(' ', null, true);
                continue;
            }
            if (preg_match('/^\{([a-z]+)\}$/', $part, $match) === 1) {
                if (!\in_array($match[1], $variables, true)) {
                    throw new \InvalidArgumentException("Unknown variable {$part} in the form \"{$this->text}\".");
                }
                $segments[] = new LexiconSegment($part, $match[1]);
                continue;
            }
            if (str_contains($part, '{') || str_contains($part, '}')) {
                throw new \InvalidArgumentException("A brace outside a variable in the form \"{$this->text}\".");
            }
            $segments[] = new LexiconSegment($part);
        }

        return $segments;
    }

    /** @param list<string> $variables */
    public function hasVariable(array $variables): bool
    {
        foreach ($this->segments($variables) as $segment) {
            if ($segment->variable !== null) {
                return true;
            }
        }

        return false;
    }
}
