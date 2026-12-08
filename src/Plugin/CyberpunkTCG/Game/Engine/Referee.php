<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Chance\ChanceSource;
use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredDraws;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactApplier;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupAnswers;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupSteps;
use App\Plugin\CyberpunkTCG\Game\Setup\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The loop of the engine — cyberpunk E8/2.3: imposed steps until a seat is asked, an answer judged by the offer, a
 * fact, then imposed steps again. Every later rule passes through it.
 *
 * <a id="la-boucle"></a>
 * - `advance()` takes ONE imposed step (`SetupSteps`), or none when the state rests: a request open, or the first
 *   turn begun. `settle()` takes them all.
 * - `answer()` judges a seat's action identifier against `LegalActions::offer()` of the state (`Offer::judge()`, the
 *   one definition of legal). Refused, the state comes back unchanged with the rule and the reason; with no request
 *   open, the refusal cites 7.4 during the setup (its steps come in their listed order) and 8.1 after it. Accepted,
 *   the answer becomes a `Fact` and its consequence is applied (`SetupAnswers`); the steps that follow are not
 *   taken.
 * - `apply()` is the `FactApplier` the replay uses (`FactLog::replay()`): settle, judge the fact against the offer —
 *   a fact that is not legal there THROWS, a log that does not replay is not a game —, apply it, settle. Playing and
 *   replaying therefore cross the same code, and the state after the last fact is the same, to the byte.
 *
 * <a id="le-repos"></a>
 * **The origin is not at rest**: it has the throw of 7.5.1 to take. `FactLog::replay()` over no fact returns the
 * origin; over one fact or more it returns the state at rest after the last, because `apply()` settles before and
 * after.
 *
 * Its chance is composed once (`for()`, `ChanceSource::for()`), from the seed of the origin or the declaration of a
 * declared game (ADR 0665); every draw goes on with the state it returns.
 */
final readonly class Referee implements FactApplier
{
    private SetupSteps $steps;

    public function __construct(Chance $chance)
    {
        $this->steps = new SetupSteps($chance);
    }

    public static function for(GameState $origin, ?DeclaredDraws $declared = null): self
    {
        return new self(ChanceSource::for($origin->seed, $declared));
    }

    public function advance(GameState $state): ?StepTaken
    {
        return $this->steps->next($state);
    }

    public function settle(GameState $state): Settled
    {
        $steps = [];
        while (null !== $step = $this->steps->next($state)) {
            $steps[] = $step;
            $state = $step->state;
        }

        return new Settled($steps, $state);
    }

    public function answer(GameState $state, int $seat, string $actionId): Answer
    {
        $offer = LegalActions::offer($state);
        if (null === $offer) {
            return new Answer(ActionVerdict::refuse(0 === $state->turn ? '7.4' : '8.1', sprintf(
                'No seat is asked anything: "%s" from seat %d answers nothing.',
                $actionId,
                $seat,
            )), null, $state);
        }
        $verdict = $offer->judge($seat, $actionId);
        if (null === $verdict->action) {
            return new Answer($verdict, null, $state);
        }
        $fact = new Fact($seat, $offer->request->kind, $verdict->action);

        return new Answer($verdict, $fact, SetupAnswers::consequence($state, $fact));
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $answer = $this->answer($this->settle($state)->state, $fact->seat, $fact->action->id);
        if (null === $answer->fact || $answer->fact->kind !== $fact->kind) {
            throw new \LogicException(sprintf(
                'The fact "%s" of seat %d does not replay here: %s',
                $fact->action->id,
                $fact->seat,
                $answer->verdict->reason ?? sprintf('it answers `%s`.', $fact->kind->value),
            ));
        }

        return $this->settle($answer->state)->state;
    }
}
