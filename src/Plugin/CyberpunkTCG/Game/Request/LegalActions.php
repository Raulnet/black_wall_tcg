<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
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
 * 7.5.1, 7.9.2 after the opening hands and after the first player's answer), and the turn's steps will (fiches 2.6 to
 * 2.10). It only reads the one a state carries.
 *
 * <a id="les-deux-lectures"></a>
 * **Two readings.** For the two requests of the setup the answers do not depend on the rest of the state
 * (`RequestKind::answers()`). For the four of the turn they do, and they read the cards: their type, cost and Sell Tag
 * (`Card\CharacteristicsReader`), which `Turn\TurnOffer` crosses with the areas. A request of the turn asked without
 * a reader is a defect of the caller, and raises.
 */
final class LegalActions
{
    public static function offer(GameState $state, ?CharacteristicsReader $cards = null): ?Offer
    {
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
        if (null === $cards) {
            throw new \LogicException(sprintf(
                'The offer of the `%s` request reads the cards: give it a CharacteristicsReader (fiche E8/1.5).',
                $request->kind->value,
            ));
        }

        return (new TurnOffer($cards))->offer($state, $request);
    }
}
