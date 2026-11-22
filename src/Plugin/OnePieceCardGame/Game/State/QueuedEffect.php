<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;

/**
 * An effect whose window OPENED and which waits to be resolved (8.6): whose it is, the card it comes from (identity
 * and number), the effect (its artefact id) and the window that opened it (`on_play`).
 *
 * Nothing of the effect itself is copied: the artefact is read again when it resolves (`Card/CompiledTexts`).
 *
 * <a id="ensemble"></a>
 * `together` — the group of the effects of ONE seat whose windows one event opened together, when they are several
 * (8.6.1.1, ADR 0296): their player chooses which resolves first, by the `order` request (`Resolve/OrderSource`). The
 * number only tells the groups waiting apart (`EffectResolution::queuedTogether()`); written only when set.
 */
#[Draft]
final readonly class QueuedEffect
{
    public function __construct(
        public int $seat,
        public string $card,
        public string $number,
        public string $effect,
        public string $window,
        public ?int $together = null,
    ) {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('An effect belongs to seat 0 or 1, not %d.', $seat));
        }
        Identities::check([$card], 'The card of a queued effect');
    }

    /** The same effect in the group `$together` (null: alone, its player has nothing to order). */
    public function withTogether(?int $together): self
    {
        return new self($this->seat, $this->card, $this->number, $this->effect, $this->window, $together);
    }

    /** @return array{seat: int, card: string, number: string, effect: string, window: string, together?: int} */
    public function toArray(): array
    {
        $data = ['seat' => $this->seat, 'card' => $this->card, 'number' => $this->number, 'effect' => $this->effect,
            'window' => $this->window];

        return null === $this->together ? $data : $data + ['together' => $this->together];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            ArrayReader::int($data, 'seat'),
            ArrayReader::string($data, 'card'),
            ArrayReader::string($data, 'number'),
            ArrayReader::string($data, 'effect'),
            ArrayReader::string($data, 'window'),
            array_key_exists('together', $data) ? ArrayReader::int($data, 'together') : null,
        );
    }
}
