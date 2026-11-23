<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;

/**
 * 8.6 — the effects of the game between their window and their end, WITHOUT a stack: what waits, what resolves, and
 * what the last fact made of the effects it opened.
 *
 * <a id="la-file"></a>
 * - `queue` — the effects whose window opened and that wait, in the order they opened. One resolves at a time: an
 *   effect whose window opens DURING a resolution waits for its end (8.6.3); among the waiting ones, the active
 *   player's first (8.6.1). It is part of the game — a rewind finds it — so it is in the state.
 * - `current` — the effect being resolved (`ResolvingEffect`), or null.
 * - `outcomes` — what became of each effect whose window opened SINCE THE LAST FACT (`EffectOutcome`): executed,
 *   skipped with its cause, or not activated. It is not history: `Procedure/AdvancingRules` empties it before each
 *   fact, and the game's runner (`Run/DraftGame`) gathers it after each one into the trace (`skippedEffects`). A
 *   replay of the same facts writes the same outcomes at the same places.
 * - `activated` — the `[Une fois par tour]` effects activated THIS TURN (10.2.13.1), one `{card, effect}` per card
 *   and per effect (10.2.13.2): written by `Cost/OncePerTurn`, emptied at the end of the turn and, for one card, when
 *   it leaves the field (10.2.13.4, a new card). Only the restricted effects are kept: the rest needs no memory. The
 *   `[End of Your Turn]` effects opened this turn are kept there too, once only (6.6.1.1.1), under the key
 *   `end_of_your_turn:{effect}` (`Turn/EndOfYourTurn`).
 *
 * - `outside` — the cards that belong to NO zone while their [Déclenchement] is activated (10.1.5.3): a Life card
 *   revealed to activate its `trigger` effect leaves the Life and joins no other zone until that effect is processed,
 *   then goes to its owner's trash (`Resolve/TriggerAftermath`). The card is kept here, beside the effect it is the
 *   source of, so that no zone counts it and the seat still has its fifty-one cards (`GameStateInvariants`). Written
 *   only when not empty; `State/NoZone` puts a card in and takes it out.
 *
 * - `knockOut` — the K.O. that waits while the player of a replacement effect in play is asked whether to apply it
 *   (8.1.3.4.1, `PendingKnockOut`, `Resolve/KnockOut`): written only when there is one.
 *
 * - <a id="revelees"></a>`revealed` — the cards an effect REVEALED from a secret zone since the last fact without a
 *   request naming them (« Reveal 1 card from the top of your deck », 11.2.1, `Resolve/Search#reveler-du-dessus`):
 *   both players have seen them, so the state that follows the fact names them; emptied with `outcomes` before the
 *   next fact — the card is « unrevealed » again once the effect is resolved (11.2.2) and nothing of it is history.
 *
 * `outside`, `activated`, `knockOut` and `revealed` are written only when not empty. Serialised as `null` when all
 * seven are empty: a state with no effect in flight says nothing more than before.
 *
 * Its public methods are its withers, its two readings and its serialisation — more than ten, by the stance of an
 * immutable state that each change rebuilds (`.agent/conventions.md`: a justified excess is commented, not split).
 */
#[Draft]
final readonly class EffectResolution
{
    /**
     * @param list<QueuedEffect>                         $queue
     * @param list<EffectOutcome>                        $outcomes
     * @param list<CardInstance>                         $outside
     * @param list<array{card: string, effect: string}> $activated
     * @param list<string>                               $revealed
     */
    public function __construct(
        public array $queue = [],
        public ?ResolvingEffect $current = null,
        public array $outcomes = [],
        public array $outside = [],
        public array $activated = [],
        public ?PendingKnockOut $knockOut = null,
        public array $revealed = [],
    ) {
        foreach ($activated as $entry) {
            Identities::check([$entry['card']], 'A card whose effect was activated this turn');
        }
        Identities::check($revealed, 'A card revealed since the last fact');
    }

    /** No effect waits and none resolves: the game may ask its next ordinary request. */
    public function isIdle(): bool
    {
        return [] === $this->queue && null === $this->current;
    }

    public function isEmpty(): bool
    {
        return $this->isIdle() && [] === $this->outcomes && [] === $this->outside && [] === $this->activated
            && null === $this->knockOut && [] === $this->revealed;
    }

    /**
     * [Révélées](#revelees) — `$ids` revealed by an effect, after the ones already revealed since the last fact.
     *
     * @param list<string> $ids
     */
    public function revealing(array $ids): self
    {
        $revealed = array_values(array_unique([...$this->revealed, ...$ids]));

        return new self(
            $this->queue,
            $this->current,
            $this->outcomes,
            $this->outside,
            $this->activated,
            $this->knockOut,
            $revealed,
        );
    }

    public function queued(QueuedEffect $effect): self
    {
        $queue = [...$this->queue, $effect];

        return new self(
            $queue,
            $this->current,
            $this->outcomes,
            $this->outside,
            $this->activated,
            $this->knockOut,
            $this->revealed,
        );
    }

    /**
     * The queued effect at `$index` taken out of the queue; `$current` the resolution it starts, if any; `$outcome`
     * null when what becomes of it waits for its cost to be paid or declined (8.3.1.4).
     */
    public function taking(int $index, ?ResolvingEffect $current, ?EffectOutcome $outcome): self
    {
        $queue = $this->queue;
        array_splice($queue, $index, 1);
        $outcomes = null === $outcome ? $this->outcomes : [...$this->outcomes, $outcome];

        return new self(
            $queue,
            $current,
            $outcomes,
            $this->outside,
            $this->activated,
            $this->knockOut,
            $this->revealed,
        );
    }

    public function resolving(?ResolvingEffect $current): self
    {
        return new self(
            $this->queue,
            $current,
            $this->outcomes,
            $this->outside,
            $this->activated,
            $this->knockOut,
            $this->revealed,
        );
    }

    public function noting(EffectOutcome $outcome): self
    {
        $outcomes = [...$this->outcomes, $outcome];

        return new self(
            $this->queue,
            $this->current,
            $outcomes,
            $this->outside,
            $this->activated,
            $this->knockOut,
            $this->revealed,
        );
    }

    public function withoutOutcomes(): self
    {
        return new self($this->queue, $this->current, [], $this->outside, $this->activated, $this->knockOut);
    }

    /** @return array<string, mixed>|null */
    public function toArray(): ?array
    {
        if ($this->isEmpty()) {
            return null;
        }

        $data = [
            'queue' => array_map(static fn (QueuedEffect $effect): array => $effect->toArray(), $this->queue),
            'current' => $this->current?->toArray(),
            'outcomes' => array_map(static fn (EffectOutcome $outcome): array => $outcome->toArray(), $this->outcomes),
        ];
        if ([] !== $this->outside) {
            $data['outside'] = array_map(static fn (CardInstance $card): array => $card->toArray(), $this->outside);
        }

        if ([] !== $this->activated) {
            $data['activated'] = $this->activated;
        }

        if (null !== $this->knockOut) {
            $data['knockOut'] = $this->knockOut->toArray();
        }

        return [] === $this->revealed ? $data : $data + ['revealed' => $this->revealed];
    }

    /** @param array<mixed>|null $data */
    public static function fromArray(?array $data): self
    {
        if (null === $data) {
            return new self();
        }
        $current = ArrayReader::nullableArray($data, 'current');
        $resolution = new self(
            array_map(QueuedEffect::fromArray(...), ArrayReader::listOfArrays($data, 'queue')),
            null === $current ? null : ResolvingEffect::fromArray($current),
            array_map(EffectOutcome::fromArray(...), ArrayReader::listOfArrays($data, 'outcomes')),
            array_key_exists('outside', $data)
                ? array_map(CardInstance::fromArray(...), ArrayReader::listOfArrays($data, 'outside'))
                : [],
            array_key_exists('activated', $data) ? array_map(
                static fn (array $entry): array => ['card' => ArrayReader::string($entry, 'card'),
                    'effect' => ArrayReader::string($entry, 'effect')],
                ArrayReader::listOfArrays($data, 'activated'),
            ) : [],
            array_key_exists('knockOut', $data)
                ? PendingKnockOut::fromArray(ArrayReader::array($data, 'knockOut'))
                : null,
            array_key_exists('revealed', $data) ? self::revealedOf($data) : [],
        );
        if ($resolution->isEmpty()) {
            throw new \InvalidArgumentException('An empty resolution is written null.');
        }

        return $resolution;
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<string>
     */
    private static function revealedOf(array $data): array
    {
        $revealed = ArrayReader::array($data, 'revealed');
        if ([] === $revealed || !array_is_list($revealed)) {
            throw new \InvalidArgumentException('The cards revealed are written as a list, only when there is one.');
        }

        return Identities::check($revealed, 'A card revealed since the last fact');
    }
}
