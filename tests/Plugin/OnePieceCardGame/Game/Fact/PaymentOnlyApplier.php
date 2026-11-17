<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * A TEST applier, not a rule: the minimum that moves DON!! so that the contract `(state, fact) → state` and the replay
 * can be shown on real states — fiches 2.3 and 2.4 write the rules.
 *
 * - `give_don` reduced to the movement: the first `count` active DON!! of the cost area, in identity order, given to
 *   the designated card — no check that the card is on the field, no phase;
 * - `play_card` and `activate_effect` reduced to their PAYMENT: rest the first `rest` active DON!!, return to the DON!!
 *   deck the first DON!! of each origin — the card does not move, no effect resolves.
 *
 * Canonical (identity order) and pure, which is all the replay needs.
 */
final readonly class PaymentOnlyApplier implements FactApplier
{
    public function kinds(): array
    {
        return [FactKind::PlayCard, FactKind::ActivateEffect, FactKind::GiveDon];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $seat = $state->seat($fact->seat);
        $dons = $seat->dons;
        if (FactKind::GiveDon === $fact->kind) {
            $dons = $this->take($dons, $fact->count ?? 0, static fn (DonCard $don): DonCard => $don->givenTo(
                $fact->cards[0],
            ));
        } else {
            $dons = $this->take($dons, $fact->payment->rested, static fn (DonCard $don): DonCard => $don->withState(
                DonState::Rested,
            ));
            foreach ($fact->payment->returned as $origin) {
                $index = $this->first($dons, $origin->matches(...));
                $dons[$index] = $dons[$index]->withState(DonState::Deck);
            }
        }

        return $state->withSeat($seat->withDons(array_values($dons)));
    }

    /**
     * @param array<int, DonCard>        $dons
     * @param \Closure(DonCard): DonCard $change
     *
     * @return array<int, DonCard>
     */
    private function take(array $dons, int $count, \Closure $change): array
    {
        for ($i = 0; $i < $count; ++$i) {
            $index = $this->first($dons, static fn (DonCard $don): bool => DonState::Active === $don->state);
            $dons[$index] = $change($dons[$index]);
        }

        return $dons;
    }

    /**
     * @param array<int, DonCard>     $dons
     * @param callable(DonCard): bool $which
     */
    private function first(array $dons, callable $which): int
    {
        foreach ($dons as $index => $don) {
            if ($which($don)) {
                return $index;
            }
        }

        throw new \DomainException('No such DON!! to pay with.');
    }
}
