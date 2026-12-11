<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="une-condition-qui-tient"></a>
 * A condition of a line that never resolves, checked now — cyberpunk E8/2.20: a persistent effect applies « while its
 * conditions (if any) are met » (10.4.3), a cost change while its own is (we-gotta-live-together). The condition is
 * read by the same {@see Handlers} a resolution reads, on the line set as if it resolved at `$at` from its source — an
 * effect that is never written to the state (as `Request\Turn\ActivateRules` asks whether an effect can apply).
 */
final class Standing
{
    /** @param array<string, mixed> $condition */
    public static function holds(
        Handlers $handlers,
        CharacteristicsReader $cards,
        GameState $state,
        Placed $placed,
        array $condition,
    ): bool {
        $test = (string) ($condition['test'] ?? '');

        return $handlers->condition($test)->holds(self::context($cards, $state, $placed), $condition);
    }

    /** The line set as resolving from its source, at its instruction. */
    public static function context(CharacteristicsReader $cards, GameState $state, Placed $placed): Resolving
    {
        $card = $placed->card;
        $source = new EffectSource($card->id, $card->card, $card->owner, $placed->seat, $placed->zone, $card->faceUp);
        $effect = new EffectInstance($state->effects->sequence + 1, $placed->seat, $source, $placed->line->index);
        $ability = $placed->line->ability ?? throw new \LogicException('A standing line carries an ability.');

        return new Resolving($state, new Resolution($effect, $placed->at), $placed->line, $ability, $cards);
    }
}
