<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 8.1.4.2 — the effects in progress, in the order they were applied: what the continuous effects that resolved leave
 * in the state until their duration ends (E5-5).
 *
 * <a id="les-effets-en-cours"></a>
 * Each one is an `ActiveEffect`. Three things take one out, and nothing else:
 * - its duration ends (`ending()`), at the place of its rule — `Turn/TurnEffects` (6.2.1, 6.6.1.2, 6.6.1.3) and
 *   `Battle/BattleEffects` (7.1.5.3, 7.1.5.4);
 * - the card it applies to leaves the Character or Stage area (`leaving()`, 3.1.6: « considérée comme une nouvelle
 *   carte », « les effets appliqués à la carte dans sa zone d'origine ne sont pas transférés »), called by
 *   `Move/MoveCard::inGame()`. A card keeps its identity when it moves, so an effect left on it would follow it back
 *   to the area: 3.1.6 is written at the move, not read from the id.
 *
 * Nothing in this list is derived: the current power and cost are read by `Battle/CurrentPower` and
 * `Play/CurrentCost`, which add these modifications to the printed value at each read. The fiche that RESOLVES an
 * effect (3.2 and after) is the one that appends one (`with()`); no rule of fiche 3.1 does.
 */
#[Draft]
final readonly class ActiveEffects
{
    /** @var list<ActiveEffect> */
    public array $effects;

    /** @param list<ActiveEffect> $effects */
    public function __construct(array $effects = [])
    {
        $this->effects = $effects;
    }

    public function isEmpty(): bool
    {
        return [] === $this->effects;
    }

    /** One more effect in progress, after the others. */
    public function with(ActiveEffect $effect): self
    {
        return new self([...$this->effects, $effect]);
    }

    /** `$seat`'s effects lasting `$duration` end; every other one stays, in its order. */
    public function ending(EffectDuration $duration, int $seat): self
    {
        return new self(array_values(array_filter(
            $this->effects,
            static fn (ActiveEffect $effect): bool => $effect->duration !== $duration || $effect->seat !== $seat,
        )));
    }

    /**
     * 6.2.4, ADR 0330 — the Refresh Phase of the owner of `$cardIds` happened: the effects lasting
     * `next_refresh_phase` no longer apply to them (`EffectDuration#prochaine-recharge`); every other one stays.
     *
     * @param list<string> $cardIds
     */
    public function refreshed(array $cardIds): self
    {
        $kept = [];
        foreach ($this->effects as $effect) {
            foreach (EffectDuration::NextRefreshPhase === $effect->duration ? $cardIds : [] as $id) {
                $effect = $effect?->without($id);
            }
            if (null !== $effect) {
                $kept[] = $effect;
            }
        }

        return new self($kept);
    }

    /** 3.1.6 — `$cardId` left the Character or Stage area: no effect applied to it there follows it. */
    public function leaving(string $cardId): self
    {
        $kept = [];
        foreach ($this->effects as $effect) {
            $left = $effect->without($cardId);
            if (null !== $left) {
                $kept[] = $left;
            }
        }

        return new self($kept);
    }

    /**
     * The modifications the effects in progress apply to `$cardId`, in the order they were applied.
     *
     * @return list<Modification>
     */
    public function on(string $cardId): array
    {
        $on = [];
        foreach ($this->effects as $effect) {
            if (in_array($cardId, $effect->cards, true)) {
                $on[] = $effect->modification;
            }
        }

        return $on;
    }

    /** @return list<array<string, mixed>> */
    public function toArray(): array
    {
        return array_map(static fn (ActiveEffect $effect): array => $effect->toArray(), $this->effects);
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(array_map(
            static fn (array $effect): ActiveEffect => ActiveEffect::fromArray($effect),
            ArrayReader::listOfArrays(['effects' => $data], 'effects'),
        ));
    }
}
