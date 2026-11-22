<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **What RECEIVES the event a leaf names** (one-piece E4/5.1.25, schema 1.9, `ConditionLeaf.recipient`): after the
 * verb of an event that prints no object, a destination form and what it opens — « When you deal damage **to your
 * opponent's Life** » (`deal_damage`, ADR 0266). Two readings, and nothing else:
 *
 * - a SELECTION read whole (« to your opponent ») is the recipient as printed, the way an instruction's recipient is
 *   read (`ImperativeReader::recipient()`);
 * - the LIFE AREA of a player (« to your opponent's Life ») is that player: damage is dealt to a Leader, and the player
 *   whose Leader takes it moves the cards of his Life (4.6.2) — the recipient is `self_player` or `opponent_player`,
 *   its source the words that name the Life, as « deal 1 damage to your opponent » gives `opponent_player`.
 *
 * Any other zone (« to the top of your Life cards », where cards ARRIVE) is not a recipient, and is left to the
 * complements of the event (`ConditionLeaf.to`). No word of a language is written here.
 */
final readonly class EventRecipient
{
    /** The zone whose player receives damage (4.6.2). */
    private const LIFE = 'life_zone';
    private const PLAYERS = ['your' => 'self_player', 'opponents' => 'opponent_player'];

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The recipient opened at `$at` and the index after it; `null` when no destination form opens there, or what it
     * opens is neither a selection read whole nor a player's Life area with no position.
     *
     * @return array{array<string, mixed>, int}|null
     */
    public function read(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $preposition = $this->vocabulary->match('destination', $stream, $at);
        if ($preposition === null) {
            return null;
        }
        $group = $stream->skipSpace($preposition[0]);
        $parsed = $this->selectors->parse(
            $stream->slice($group, $stream->count()),
            "{$id}.recipient",
            'recipient',
            $section,
            $this->language,
        );
        if ($parsed->reading === SelectorReading::Selection && $parsed->node !== null && $parsed->isFullyResolved()
            && $parsed->zone === null && $parsed->anaphora === null) {
            return [[...$parsed->node, 'id' => "{$id}.recipient"], $group + $parsed->consumed];
        }
        $full = $this->selectors->parse(
            $stream->slice($at, $stream->count()),
            "{$id}.recipient",
            'zone',
            $section,
            $this->language,
        );
        $zone = $full->reading === SelectorReading::Zone ? $full->zone : null;
        $player = self::PLAYERS[$zone['owner'] ?? ''] ?? null;
        if ($zone === null || $player === null || $zone['zone'] !== self::LIFE || $zone['position'] !== null) {
            return null;
        }
        $node = ['id' => "{$id}.recipient", 'source' => $stream->source($group, $at + $full->consumed),
            'resolved' => true, 'quantity' => null, 'owner' => null, 'categories' => [$player], 'filters' => [],
            'zone' => null, 'refersTo' => null];

        return [$node, $at + $full->consumed];
    }
}
