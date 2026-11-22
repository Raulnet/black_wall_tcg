<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 1.2.3, 1.2.4 — conceding: « Chaque joueur peut abandonner à tout moment […]. Quand un joueur abandonne, il perd
 * immédiatement et la partie prend fin. » No card affects it, no effect forces or replaces it (1.2.4): this applier
 * reads nothing but the state's end.
 *
 * <a id="hors-de-l-offre"></a>
 * A `concede` fact answers NO request — it may come from the seat that is not asked — so it carries no `answers`
 * (`Referee::concede()` builds it, never `ActionFact`), and one that claims to answer an action is refused. It ends the
 * game whatever is pending: the opponent wins (1.2.1), the request is gone. It refuses (`\DomainException`) a game
 * already over, with the rule of its end.
 */
#[Draft]
final readonly class ConcessionApplier implements FactApplier
{
    public function kinds(): array
    {
        return [FactKind::Concede];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        if (FactKind::Concede !== $fact->kind) {
            throw new \LogicException(sprintf('Conceding does not apply a %s fact.', $fact->kind->value));
        }
        if (null !== $state->outcome) {
            throw new \DomainException(sprintf(
                'The game is over (%s): seat %d cannot concede it.',
                $state->outcome->cause->rule(),
                $fact->seat,
            ));
        }
        if (null !== $fact->answers || [] !== $fact->cards) {
            throw new \DomainException('A concession answers no request and designates nothing (1.2.3).');
        }

        return $state->withPending(null)->withOutcome(GameOutcome::victory(1 - $fact->seat, EndCause::Concession));
    }
}
