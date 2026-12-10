<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectOffer;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\TurnOffer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The contract: at any state the engine returns ONE request at most, the seat that must answer it, and the complete
 * list of its legal actions — read from the state, never stored beside it.
 *
 * At most one, by construction: `GameState::$request` is one nullable request. `null` is an answer — no seat is asked
 * anything —, not a missing offer.
 *
 * <a id="ce-qu-il-ne-fait-pas"></a>
 * **It poses no request**: the setup does (`Setup\SetupSteps`, `Setup\SetupAnswers` — 7.5.2 after the throw of
 * 7.5.1, 7.9.2 after the opening hands and after the first player's answer), and the turn's steps (`Turn\TurnSteps`,
 * `roll_in` and `main_phase` since E8/2.6). It only reads the one a state carries.
 *
 * <a id="les-deux-lectures"></a>
 * **Two readings.** For the two requests of the setup the answers do not depend on the rest of the state
 * (`RequestKind::answers()`). For the four of the turn they do: `roll_in` and `steal` read the dice only, `main_phase`
 * and `react` read the cards too — their type, cost and Sell Tag (`Card\CharacteristicsReader`), which
 * `Turn\TurnOffer` crosses with the areas. One of those two asked without a reader is a defect of the caller, and
 * raises (E8/2.6: the Start Phase is played by every referee, a reader or not).
 *
 * <a id="les-effets"></a>
 * **The five requests of the effects** (E8/1.8) read the CardAst of the effect's source too (`Ability\Abilities`):
 * `Effect\EffectOffer`, its options in the order it serves them. One of those open without both readers raises; one
 * open with no legal option (10.7) raises too — the executor asks the offer before opening it. The CardAst also
 * gives the Main Phase its `activate` ([`Turn\TurnOffer`](Turn/TurnOffer.php#activer)).
 */
final class LegalActions
{
    public static function offer(
        GameState $state,
        ?CharacteristicsReader $cards = null,
        ?Abilities $abilities = null,
    ): ?Offer {
        $request = $state->request;
        if (null === $request) {
            return null;
        }
        if ($request->kind->isSetup()) {
            return new Offer($request, array_map(
                static fn (ActionKind $kind): LegalAction => new LegalAction($kind),
                $request->kind->answers(),
            ));
        }
        if ($request->kind->isEffect()) {
            return self::effect($state, $request, $cards, $abilities);
        }

        return (new TurnOffer($cards, $abilities))->offer($state, $request);
    }

    private static function effect(
        GameState $state,
        PendingRequest $request,
        ?CharacteristicsReader $cards,
        ?Abilities $abilities,
    ): Offer {
        if (null === $cards || null === $abilities) {
            throw new \LogicException(sprintf(
                'The offer of the `%s` request reads the cards and their CardAst: give it both readers (E8/1.8).',
                $request->kind->value,
            ));
        }

        return (new EffectOffer($cards, $abilities))->offer($state, $request) ?? throw new \LogicException(sprintf(
            'The `%s` request is open with no legal option: 10.7 asks nothing.',
            $request->kind->value,
        ));
    }
}
