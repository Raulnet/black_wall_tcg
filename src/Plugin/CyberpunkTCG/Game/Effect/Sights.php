<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="qui-voit"></a>
 * The cards a seat sees beyond what their area and their face say — cyberpunk E8/2.14, séquence B12: while an effect
 * resolves, a card it **looked at** or **searched** is seen by the effect's controller (11.17.1, 5.3.2.1 « unless
 * directed by an effect »), a card it **revealed** by both seats (11.18.1, 11.18.3), until a later instruction of the
 * same effect moves it (11.18.4: back face down, hidden again) — and no longer once the effect has finished (5.7.4.3).
 *
 * **Derived, never stored**: read from the instruction bindings of `effects.resolving.done` — each the cards an
 * instruction acted on — and the verb the CardAst prints at their place; the last instruction that names a card says
 * who sees it. The state carries nothing more, so a payload of the contract 1.7 reads it as it is.
 */
final class Sights
{
    private const array LOOKED = ['search', 'look_at'];

    /** @return array<string, list<int>> by card identity, the seats that see it */
    public static function of(GameState $state, Abilities $abilities): array
    {
        $resolution = $state->effects->resolving;
        if (null === $resolution) {
            return [];
        }
        $effect = $resolution->effect;
        $ability = null;
        foreach ($abilities->abilities($effect->source->card)->lines as $line) {
            if ($line->index === $effect->line) {
                $ability = $line->ability;
            }
        }
        if (null === $ability) {
            return [];
        }
        $seen = [];
        foreach ($resolution->done as $binding) {
            if (1 !== preg_match('/effects\.\d+$/', $binding->at)) {
                continue; // a choice, a modality, an amount: not what an instruction did
            }
            $verb = Paths::node($ability, $binding->at)?->verb;
            $seats = match (true) {
                \in_array($verb, self::LOOKED, true) => [$effect->controller],
                'reveal' === $verb => [0, 1],
                default => null,
            };
            foreach ($binding->cards as $card) {
                if (null === $seats) {
                    unset($seen[$card]);
                } else {
                    $seen[$card] = $seats;
                }
            }
        }

        return $seen;
    }
}
