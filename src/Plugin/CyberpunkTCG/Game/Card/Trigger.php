<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

/**
 * A trigger a card prints that an attack reaches — cyberpunk E8/2.9, read by `CorpusCharacteristics` from the English
 * rules text, so that a step of the attack can name the effect it skips (ADR 0692, `Turn\SkippedEffect`).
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
 * Only what the card says of ITSELF (« this Unit ») is read: a trigger on another card of the area (« when a friendly
 * Unit steals ») or a static effect (« wins all fights », « +2 power while attacking ») is not one of them.
 */
enum Trigger: string
{
    case Attack = 'attack';
    case Defeated = 'defeated';
    case FightWon = 'fight_won';
    case FightLost = 'fight_lost';
    case Steals = 'steals';
    case StealsAGig = 'steals_a_gig';

    /** @return list<self> the triggers this rules text prints, in the order of the cases */
    public static function printedIn(string $text): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $trigger): bool => 1 === preg_match($trigger->pattern(), $text),
        ));
    }

    private function pattern(): string
    {
        return match ($this) {
            self::Attack => '/\{attack\}/i',
            self::Defeated => '/\{defeated\}/i',
            self::FightWon => '/this unit wins a fight/i',
            self::FightLost => '/this unit loses a fight/i',
            self::Steals => '/this unit steals (?!a gig)/i',
            self::StealsAGig => '/this unit steals a gig/i',
        };
    }
}
