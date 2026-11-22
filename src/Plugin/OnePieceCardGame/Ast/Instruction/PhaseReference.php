<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **A phase, as a `PhaseRef`** (6.2 to 6.6, `document/ast/instruction.md#phase`): the determiner of the player whose
 * turn it is (`your`, `your opponent's`), the `next` fold's marker when printed, the phase — « in your opponent's
 * next Refresh Phase ». Two determiners joined by the connector `and` designate the same phase of both players
 * (one-piece E4/5.1.25, schema 1.9, `PhaseRef.plus`): « in **your and your opponent's** Refresh Phases » — `owner` the
 * first, `plus` the second. What opens the phase (a preposition, `outside of`, `during`) is the caller's. No word of a
 * language is written here.
 */
final readonly class PhaseReference
{
    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The phase whose determiner opens at `$at`, its source from `$start`, and the index after it; `null` when no
     * phase follows.
     *
     * @return array{array<string, mixed>, int}|null
     */
    public function read(TokenSpan $stream, int $start, int $at, string $id, string $section): ?array
    {
        [$owner, $at] = $this->owner($stream, $at, $id, $section) ?? [null, $at];
        $and = $owner === null ? null : $this->vocabulary->match('and', $stream, $at);
        $second = $and === null ? null : $this->owner($stream, $stream->skipSpace($and[0]), $id, $section);
        $at = $second === null ? $at : $second[1];
        $phase = $this->vocabulary->match('phase', $stream, $at);
        if ($phase === null) {
            return null;
        }
        $node = ['phase' => $phase[1], 'owner' => $owner, 'next' => $this->vocabulary->match('next', $stream, $at) !== null,
            'source' => $stream->source($start, $phase[0])];

        return [$second === null ? $node : [...$node, 'plus' => [$second[0]]], $phase[0]];
    }

    /**
     * The determiner at `$at` and the index where what follows it starts; `null` when none opens there.
     *
     * @return array{string, int}|null
     */
    private function owner(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $parsed = $this->selectors->parse($stream->slice($at, $stream->count()), $id, 'phase', $section, $this->language);

        return $parsed->reading === SelectorReading::Determiner && $parsed->owner !== null
            ? [$parsed->owner, $stream->skipSpace($at + $parsed->consumed)] : null;
    }
}
