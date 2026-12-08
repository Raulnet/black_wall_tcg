<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The contract: at any state the engine returns ONE request at most, the seat that must answer it, and the complete
 * list of its legal actions — read from the state, never stored beside it.
 *
 * At most one, by construction: `GameState::$request` is one nullable request. `null` is an answer — no seat is asked
 * anything —, not a missing offer.
 *
 * <a id="ce-qu-il-ne-fait-pas"></a>
 * **It produces no request**: posing one (7.5.2 after the draw of 7.5.1, 7.9.2 after the opening hands) is the setup
 * of fiche 2.3. It only reads the one a state carries. For the two requests of the setup the answers do not depend on
 * the rest of the state (`RequestKind::answers()`); the first request whose answers do — a target, a Gig — reads
 * them here from the state, by its own rule.
 */
final class LegalActions
{
    public static function offer(GameState $state): ?Offer
    {
        $request = $state->request;
        if (null === $request) {
            return null;
        }

        return new Offer($request, array_map(
            static fn (ActionKind $kind): LegalAction => new LegalAction($kind),
            $request->kind->answers(),
        ));
    }
}
