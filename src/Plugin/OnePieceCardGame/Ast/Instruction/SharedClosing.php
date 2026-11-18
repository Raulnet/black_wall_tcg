<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **The closing part of a gap verb printed once after two objects** (one-piece E4/5.1.14,
 * `document/ast/instruction.md#fermeture-partagee`): « set up to 1 of your {Fish-Man} or {Merfolk} type Characters
 * **and** up to 1 of your DON!! cards **as active** » — the lexicon's form `set {selector} as active` holds its object
 * in a gap closed by `as active`, and when two objects share the verb the closing part follows the second only. Both
 * are objects of the same verb: the first is read in the gap ({@see ImperativeReader::read()}), the second as the
 * object of the elided verb ({@see ImperativeReader::readElided()}), each closing part consumed by the form, never
 * read as a state of its own.
 *
 * Only when `and`, then a whole selection — no remainder, no zone read alone —, then the closing part follow the first
 * object; anything else leaves the gap form unread, as before. No word of a language is written here.
 */
final readonly class SharedClosing
{
    private const AND = 'and';
    private const STATE = 'state';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * After the first object of a gap form, at `$at` where its closing part is absent: the state the closing part
     * names (for a form that tells one), or `''` when it names none; `null` when `and`, a second object and the
     * closing part do not follow.
     */
    public function state(TokenSpan $stream, VerbForm $form, int $at, string $id, string $section): ?string
    {
        $and = $form->suffix === null ? null : $this->vocabulary->match(self::AND, $stream, $at);
        if ($and === null) {
            return null;
        }
        $start = $stream->skipSpace($and[0]);
        $parsed = $this->selectors->parse(
            $stream->slice($start, $stream->count()),
            $id,
            'target',
            $section,
            $this->language,
        );
        if ($parsed->node === null || $parsed->reading !== SelectorReading::Selection
            || isset($parsed->node['_unparsed'])) {
            return null;
        }
        $closing = $stream->skipSpace($start + $parsed->consumed);
        if ($stream->match((string) $form->suffix, $closing) === null) {
            return null;
        }
        $state = $form->distinguishes ? $this->vocabulary->match(self::STATE, $stream, $closing) : null;

        return $state === null ? '' : (string) $state[1];
    }

    /**
     * The closing part of a gap form of `$verb` printed right after its elided object, at `$at`: the index after it and
     * the state it names (for a form that tells one); `null` when none is printed there.
     *
     * @return array{int, ?string}|null
     */
    public function afterElided(TokenSpan $stream, string $verb, int $at): ?array
    {
        foreach ($this->vocabulary->verbs as $form) {
            if ($form->entry->id !== $verb || $form->suffix === null) {
                continue;
            }
            $end = $stream->match($form->suffix, $at);
            if ($end !== null) {
                $state = $form->distinguishes ? $this->vocabulary->match(self::STATE, $stream, $at) : null;

                return [$end, $state === null ? null : (string) $state[1]];
            }
        }

        return null;
    }
}
