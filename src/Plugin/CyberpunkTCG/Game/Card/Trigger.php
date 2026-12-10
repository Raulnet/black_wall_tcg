<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityTrigger;

/**
 * A trigger a card prints that an attack reaches — cyberpunk E8/2.9, read since E8/1.6 from the triggers of its CardAst
 * (`Ability\AbilityTrigger`, by {@see AbilityCharacteristics}), so that a step of the attack can name the effect it
 * skips (ADR 0692, `Turn\SkippedEffect`).
 *
 * - `attack` — the {ATTACK} trigger (11.25.1, « When this Unit attacks »), pending when the Unit is spent to declare
 *   the attack (11.25.2);
 * - `defeated` — the {DEFEATED} trigger (11.23.1, « When this Unit, Legend, or Gear is defeated »);
 * - `fight_won`, `fight_lost` — « when this Unit wins a fight », « loses a fight » (11.4.2.2.1: « effects triggered by
 *   the fight »), printed in words, not as a keyword;
 * - `steals` — « this Unit steals 1 or more Gigs » (11.5.1.7: « effects that trigger when a Gig is stolen »): once
 *   per steal, whatever the number of Gigs it moves;
 * - `steals_a_gig` — « when this Unit steals a Gig »: once per Gig stolen, each a separate stolen Gig (11.5.1.6.2;
 *   FAQ A162, cyberpunk E8/5.2).
 *
 * Only what the card says of ITSELF (« this Unit », `actor.ref: this`) is read: a trigger on another card of the area
 * (« when a friendly Unit steals ») or a static effect (« wins all fights », « +2 power while attacking ») is not
 * one of them.
 */
enum Trigger: string
{
    case Attack = 'attack';
    case Defeated = 'defeated';
    case FightWon = 'fight_won';
    case FightLost = 'fight_lost';
    case Steals = 'steals';
    case StealsAGig = 'steals_a_gig';

    /**
     * The triggers of an attack among those of a card's abilities, in the order of the cases: the keyword triggers
     * `attack` and `defeated`, and the triggers in words whose event the card does itself — `win_fight`, `lose_fight`,
     * `steal` (« a Gig », `target.quantifier: a`, or « 1 or more »).
     *
     * @param list<AbilityTrigger> $triggers
     *
     * @return list<self>
     */
    public static function among(array $triggers): array
    {
        $found = [];
        foreach ($triggers as $trigger) {
            $one = self::of($trigger);
            if (null !== $one) {
                $found[$one->value] = true;
            }
        }

        return array_values(array_filter(self::cases(), static fn (self $one): bool => isset($found[$one->value])));
    }

    private static function of(AbilityTrigger $trigger): ?self
    {
        if (null !== $trigger->keyword) {
            return \in_array($trigger->keyword, ['attack', 'defeated'], true) ? self::from($trigger->keyword) : null;
        }
        if (!$trigger->byItself()) {
            return null;
        }
        $target = $trigger->event['target'] ?? null;
        $aGig = \is_array($target) && 'a' === ($target['quantifier'] ?? null);

        return match ($trigger->eventVerbs()) {
            ['win_fight'] => self::FightWon,
            ['lose_fight'] => self::FightLost,
            ['steal'] => $aGig ? self::StealsAGig : self::Steals,
            default => null,
        };
    }
}
