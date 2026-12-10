<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

/**
 * Who is asked — cyberpunk E8/1.8. The controller of an effect resolves it (10.1.6) and makes its choices; the text
 * makes another player act or choose (10.2.2, 10.33): « A Rival discards 1 » (the rival chooses the card it
 * discards), « A Rival chooses whether … » (`chooser`), « Each player … may draw 5 » (both, the turn player first).
 *
 * A player is read from the node of the actor or the chooser: `players: [rival]`, a `ref` whose `antecedent` names a
 * rival (« that Rival », « they »), `players: [player]` with `quantifier: each`. Anything else — a piece, `you`, no
 * actor — leaves the choice to the controller.
 */
final class Chooser
{
    /**
     * @param array<string, mixed>|null $actor the node of the actor or the chooser
     *
     * @return list<int> the seats that may be asked, in the order they choose (10.2.2, 10.33)
     */
    public static function seats(?array $actor, int $controller, int $turnPlayer): array
    {
        $players = self::players($actor);
        if (in_array('player', $players, true) && 'each' === ($actor['quantifier'] ?? null)) {
            return [$turnPlayer, 1 - $turnPlayer];
        }

        return in_array('rival', $players, true) ? [1 - $controller] : [$controller];
    }

    /**
     * @param array<string, mixed>|null $actor
     *
     * @return list<string>
     */
    private static function players(?array $actor): array
    {
        $players = $actor['players'] ?? null;
        if (!\is_array($players)) {
            $antecedent = $actor['antecedent'] ?? null;
            $players = \is_array($antecedent) ? ($antecedent['players'] ?? []) : [];
        }

        return array_values(array_filter((array) $players, 'is_string'));
    }
}
