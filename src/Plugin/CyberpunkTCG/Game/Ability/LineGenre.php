<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * The genre of a printed line, as the CardAst ranks it (schema 1.6, `Line.genre`) — cyberpunk E8/1.6.
 *
 * The four types of effect (10.4: `triggered` 10.16, `activated` 10.18, `persistent` 10.22, `replacement` 10.24), the
 * text of a Program played (`program_effect`, 4.14), a keyword effect alone (`keyword`, 11.26), the options of a
 * choice posed by the line before (`choice_options`, 10.31) — and three lines that are NOT abilities and say so: the
 * equip reminder of a Gear (`equip_reminder`, 4.10), a reminder of a rule (`rules_reminder`), a line of ambiance
 * (`flavour`). {@see isAbility()} tells them apart; the engine never executes the last three.
 */
enum LineGenre: string
{
    case Triggered = 'triggered';
    case Activated = 'activated';
    case Persistent = 'persistent';
    case Replacement = 'replacement';
    case ProgramEffect = 'program_effect';
    case Keyword = 'keyword';
    case ChoiceOptions = 'choice_options';
    case EquipReminder = 'equip_reminder';
    case RulesReminder = 'rules_reminder';
    case Flavour = 'flavour';

    public function isAbility(): bool
    {
        return !\in_array($this, [self::EquipReminder, self::RulesReminder, self::Flavour], true);
    }
}
