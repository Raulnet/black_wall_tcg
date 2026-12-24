<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What the behaviour `random` answers to EVERY request (cyberpunk E12/2.3, ADR 0898): one legal action of the offer,
 * each with the same chance. It has no preference: it exists to play what `baseline` never does — block, react,
 * decline an effect, take a mulligan.
 *
 * <a id="la-source"></a>
 * **Its chance is its own, never the game's**: the draw is a pure function of the seed of the game and of the state the
 * request is asked in — `sha256("random:{seed}:{sha256 of the state's JSON}")`, 32 raw bytes, seed the same generator
 * as [`SeededChance`](../Chance/SeededChance.php#un-flux-par-tirage), which draws the place of the action in the offer.
 * The prefix keeps the two apart: a draw of the game hashes `{seed}:{rank}`. Nothing is written to the state and
 * `randomDraws` does not move, so two behaviours on one seed start from the same shuffles.
 *
 * <a id="deux-demandes"></a>
 * **The same state gives the same answer**, the only thing told apart being the state: two requests of one game never
 * carry the same one, since an accepted answer always spends something the state shows — the turn, the count of effects
 * (`effects.sequence`), a card moved or spent, the place in the effect resolving.
 *
 * <a id="ce-qu-elle-lit"></a>
 * **The one policy handed the state** (ADR 0065): it hashes it whole and reads nothing of it but the seed — no zone, no
 * hand, no die weighs on its choice.
 */
final class RandomLegalAction
{
    /** @throws \LogicException on a game without a seed: its answers are declared, never drawn (ADR 0665) */
    public static function answer(GameState $state, Offer $offer): PolicyAnswer
    {
        if (1 === count($offer->actions)) {
            return PolicyAnswer::onlyLegalAction($offer->actions[0]->id);
        }
        $seed = $state->seed ?? throw new \LogicException(
            'The behaviour `random` draws from the seed of the game, and this game has none (ADR 0665).',
        );
        $print = hash('sha256', json_encode($state->toArray(), \JSON_THROW_ON_ERROR));
        $engine = new \Random\Engine\Xoshiro256StarStar(hash('sha256', sprintf('random:%d:%s', $seed, $print), true));
        $place = (new \Random\Randomizer($engine))->getInt(0, count($offer->actions) - 1);

        return PolicyAnswer::drawn($offer->actions[$place]->id);
    }
}
