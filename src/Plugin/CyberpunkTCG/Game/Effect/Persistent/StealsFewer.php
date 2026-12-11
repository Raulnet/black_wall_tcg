<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Paths;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="moins-de-gigs"></a>
 * « A rival Unit steals 1 fewer Gig this turn » — cyberpunk E8/2.23.1, Take Control: an effect with a duration
 * (`effects.lasting`, 10.23) naming the Unit chosen, its node the instruction `steal` with `amount.fewer` (read there,
 * never copied, `amount` `null`: it gives no power). The Unit steals that many Gigs fewer however it steals — by its
 * attack (9.20.1, `Turn\AttackReading::toSteal()`) or by an effect it is the actor of (FAQ A254,
 * `Effect\Handler\StealHandler`) —, never fewer than 0; stealing 0, it has not stolen (FAQ A255).
 */
final class StealsFewer
{
    /** How many Gigs fewer the card steals now, 0 for a game without the CardAst (the palier B). */
    public static function of(CharacteristicsReader $cards, GameState $state, string $cardId): int
    {
        if (!$cards instanceof AbilityCharacteristics) {
            return 0;
        }
        $fewer = 0;
        foreach ($state->effects->lasting as $lasting) {
            if (null !== $lasting->amount || !\in_array($cardId, $lasting->cards, true)) {
                continue;
            }
            foreach ($cards->abilities()->abilities($lasting->source->card)->lines as $line) {
                $node = $line->index === $lasting->line && null !== $line->ability
                    && !str_starts_with($lasting->at, 'keywords.') ? Paths::node($line->ability, $lasting->at) : null;
                if ('steal' === $node?->verb && true === ($node->fields['amount']['fewer'] ?? null)) {
                    $fewer += (int) ($node->fields['amount']['value'] ?? 0);
                }
            }
        }

        return $fewer;
    }
}
