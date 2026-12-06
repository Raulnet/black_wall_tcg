<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Graph;

/**
 * A demand of the deck that is NOT an edge of its graph, listed apart with its reason — one-piece E8/2.3.
 *
 * - `leader_condition_not_met`: a Leader condition the deck's Leader does not meet (ADR 0613) — the KPI
 *   `leader_conditions` says `not_met` of the same leaf;
 * - `leader_condition_unread`: a Leader leaf the KPI reads `unread` for this Leader, or on a form it never reads —
 *   the part a half-read condition does not read (ADR 0621), the read part keeping its key;
 * - `no_provider`: a demand no card of the deck and no rule provides;
 * - `only_itself`: a demand only the demanding card itself provides — a key needs ANOTHER card or a rule;
 * - the reasons of the index ({@see \App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionUnread}):
 *   `description_unread`, `opponent_characteristic`, `absence`, `outside_vocabulary`.
 *
 * `$detail` is the composed key of a demand, or the index's detail; `$side` the demand's side, null for an entry of
 * the index.
 */
final readonly class OnePieceGraphAside
{
    public const string LEADER_NOT_MET = 'leader_condition_not_met';
    public const string LEADER_UNREAD = 'leader_condition_unread';
    public const string NO_PROVIDER = 'no_provider';
    public const string ONLY_ITSELF = 'only_itself';

    public function __construct(
        public string $reason,
        public string $number,
        public string $form,
        public string $detail,
        public ?string $side,
        public string $printed,
        public string $effect,
        public string $node,
    ) {
    }

    /** @return array<string, string|null> */
    public function payload(): array
    {
        return ['reason' => $this->reason, 'number' => $this->number, 'form' => $this->form,
            'detail' => $this->detail, 'side' => $this->side, 'printed' => $this->printed, 'effect' => $this->effect,
            'node' => $this->node];
    }
}
