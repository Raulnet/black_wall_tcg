<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;

/**
 * **One printed form of a verb, compiled** (one-piece E4/2.5): the entry it leads to (`instructions:rest`,
 * `keywords:ko`), the pattern of the form, and for a form with a `{selector}` gap (`turn {selector} face-up`) the
 * pattern of the part before the gap and of the part after it.
 *
 * `$distinguishes` is set when the entry prints several gap forms whose closing parts differ (`face-up`,
 * `face-down`): the closing part is then what tells the instruction's `state`, which the reader looks up among the
 * card states. A single gap form (`set {selector} as active`) carries its state in the verb itself: no `state`.
 */
final readonly class VerbForm
{
    private const GAP = '{selector}';

    public function __construct(
        public LexiconEntry $entry,
        public string $text,
        public string $pattern,
        public ?string $suffix,
        public ?string $suffixText,
        public bool $distinguishes = false,
    ) {
    }

    public static function of(LexiconForm $form, LexiconTable $table, LexiconEntry $entry): self
    {
        $at = strpos($form->text, self::GAP);
        if ($at === false) {
            return new self($entry, $form->text, CostVocabulary::compile($form, $table, $entry), null, null);
        }
        $before = trim(substr($form->text, 0, $at));
        $after = trim(substr($form->text, $at + \strlen(self::GAP)));

        return new self(
            $entry,
            $form->text,
            CostVocabulary::compile(new LexiconForm($before, $form->cards), $table, $entry),
            $after === '' ? null : CostVocabulary::compile(new LexiconForm($after, $form->cards), $table, $entry),
            $after === '' ? null : $after,
        );
    }

    /**
     * The same forms, those of an entry whose gap forms close differently marked as distinguishing.
     *
     * @param list<self> $verbs
     *
     * @return list<self>
     */
    public static function marked(array $verbs): array
    {
        $suffixes = [];
        foreach ($verbs as $verb) {
            if ($verb->suffixText !== null) {
                $suffixes[$verb->entry->key()][$verb->suffixText] = true;
            }
        }

        return array_map(
            static fn (self $verb): self => \count($suffixes[$verb->entry->key()] ?? []) > 1
                ? new self($verb->entry, $verb->text, $verb->pattern, $verb->suffix, $verb->suffixText, true)
                : $verb,
            $verbs,
        );
    }

    public function hasGap(): bool
    {
        return str_contains($this->text, self::GAP);
    }
}
