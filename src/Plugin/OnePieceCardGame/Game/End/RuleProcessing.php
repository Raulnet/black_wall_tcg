<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 9.1, 9.2.1 — the rule processing: « des procédures effectuées automatiquement selon les règles », « résolu
 * immédiatement quand l'événement correspondant se produit, même si d'autres actions sont en train d'être effectuées »
 * (9.1.2). Today its one procedure is the defeat (9.2), and the end of the game it writes (1.2.1, 1.2.2).
 *
 * <a id="ou-il-tourne"></a>
 * **It is not one procedure among the others**: `Advance` runs it FIRST, at every step, and BEFORE it stops on a
 * pending request — so a deck emptied or a Leader hit by a fact that also poses a request is seen before the request
 * is served, and no imposed step is ever taken on a game that is lost. `AdvancingRules` advances after every fact,
 * so it also runs after every fact applied.
 *
 * <a id="les-deux-defaites"></a>
 * The two conditions of 9.2.1, read literally on each seat:
 * - **9.2.1.1** (1.2.1.1.1, 1.2.2.1, 7.1.4.1.1.1) — its Leader took a damage with no card left in its Life:
 *   `SeatState::$leaderDamagedWithoutLife`, kept by `Battle/LeaderDamage`;
 * - **9.2.1.2** (1.2.1.1.2, 1.2.2.2) — « n'a plus de cartes dans son deck »: the deck is EMPTY, read the moment it is,
 *   not at a draw that would fail. The last card drawn ends the game at the next step.
 * A seat meeting both loses once; its cause is the first condition in rule order (9.2.1.1).
 *
 * <a id="les-deux-perdent"></a>
 * The winner is the opponent of the seat that loses (1.2.1). **Both seats losing at the same processing** (9.2.1:
 * « ces joueurs perdent la partie ») is an end with NO winner — the reading of this fiche, named as a doubt: the
 * rulebook names « match nul » only for a loop (11.1.1.1). Both losing by different causes has no form in
 * `GameOutcome` (one cause) and cannot happen without a card effect: it throws, naming itself.
 *
 * The outcome replaces the pending request: a game over asks nothing (1.2.1).
 */
#[Draft]
final readonly class RuleProcessing implements Procedure
{
    public function rule(): string
    {
        return '9.1';
    }

    public function next(GameState $state): ?GameState
    {
        if (null !== $state->outcome) {
            return null;
        }
        $defeats = [];
        foreach ($state->seats as $seat) {
            $cause = self::defeat($seat);
            if (null !== $cause) {
                $defeats[$seat->seat] = $cause;
            }
        }
        if ([] === $defeats) {
            return null;
        }

        return $state->withPending(null)->withOutcome(self::outcome($defeats));
    }

    /** 9.2.1.1, then 9.2.1.2 — the condition a seat meets, or null. */
    private static function defeat(SeatState $seat): ?EndCause
    {
        if ($seat->leaderDamagedWithoutLife) {
            return EndCause::LeaderDamagedWithoutLife;
        }

        return 0 === $seat->zone(ZoneKind::Deck)->count() ? EndCause::EmptyDeck : null;
    }

    /** @param non-empty-array<int, EndCause> $defeats keyed by losing seat */
    private static function outcome(array $defeats): GameOutcome
    {
        if (1 === count($defeats)) {
            $loser = array_key_first($defeats);

            return new GameOutcome(1 - $loser, $defeats[$loser]);
        }
        $causes = array_values(array_unique(array_map(static fn (EndCause $cause): string => $cause->value, $defeats)));
        if (1 !== count($causes)) {
            throw new \LogicException(sprintf(
                'Both seats lose at the same rule processing by different causes (%s): no outcome says it yet (9.2.1).',
                implode(', ', $causes),
            ));
        }

        return new GameOutcome(null, EndCause::from($causes[0]));
    }
}
