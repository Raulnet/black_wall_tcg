<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;

/**
 * 8.1.4.2 — ONE effect in progress: what a continuous effect that resolved LEAVES in the state while it lasts.
 *
 * <a id="forme"></a>
 * - `seat` — the seat whose effect it is (the player who resolved it): 6.6.1.2 / 6.6.1.3 and 7.1.5.3 / 7.1.5.4 end the
 *   active seat's effects first, and « votre prochain tour » (6.2.1) is this seat's;
 * - `modification` — what it modifies, by how much, and from which card and effect (`Modification`);
 * - `cards` — WHAT it applies to: the identities fixed when it resolved. 8.4.4 has the cards chosen « au moment
 *   indiqué durant la résolution de l'effet »; no rule says a continuous effect re-selects its targets later, so the
 *   literal reading is a fixed list. A selection re-evaluated at each read (« all your Characters » counting a
 *   Character played afterwards) is a doubt named in fiche 3.1, not written;
 * - `duration` — until when (`EffectDuration`, each case with the rule that ends it);
 * - `player` — instead of cards, the PLAYER whose effects it concerns: an invalidation of « your opponent's [On Play]
 *   effects » (8.2.1.1, fiche 3.6.5) applies to no card, and no card leaving ends it (3.1.6 speaks of cards).
 *
 * **Nothing derived is stored**: no current power, no current cost, no value of a Count.
 */
#[Draft]
final readonly class ActiveEffect
{
    /** @var list<string> */
    public array $cards;

    /** @param array<mixed> $cards */
    public function __construct(
        public int $seat,
        public Modification $modification,
        array $cards,
        public EffectDuration $duration,
        public ?int $player = null,
    ) {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('An effect is seat 0\'s or seat 1\'s, not %d\'s.', $seat));
        }
        $checked = Identities::check($cards, 'An effect in progress');
        foreach ($checked as $card) {
            if (!str_contains($card, '-c')) {
                throw new \InvalidArgumentException(sprintf('An effect in progress applies to cards, not %s.', $card));
            }
        }
        if (([] === $checked) === (null === $player) || !in_array($player, [null, 0, 1], true)) {
            throw new \InvalidArgumentException('An effect in progress applies to cards, or to one player\'s effects.');
        }
        $this->cards = $checked;
    }

    /** The same effect, no longer on `$cardId` — null when it was its last card (3.1.6). */
    public function without(string $cardId): ?self
    {
        if (null !== $this->player) {
            return $this;
        }
        $kept = array_values(array_filter($this->cards, static fn (string $card): bool => $card !== $cardId));

        return [] === $kept ? null : new self($this->seat, $this->modification, $kept, $this->duration);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $data = ['seat' => $this->seat] + $this->modification->toArray()
            + ['cards' => $this->cards, 'until' => $this->duration->value];

        return null === $this->player ? $data : $data + ['player' => $this->player];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            ArrayReader::int($data, 'seat'),
            Modification::fromArray($data),
            ArrayReader::array($data, 'cards'),
            EffectDuration::from(ArrayReader::string($data, 'until')),
            array_key_exists('player', $data) ? ArrayReader::int($data, 'player') : null,
        );
    }
}
