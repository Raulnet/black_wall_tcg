<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CitesRule;

/**
 * 10.1 — the effect keywords the engine reads, each by its rule; the value is the identifier of the compiler's
 * dictionary (`Resources/Dictionary/keywords.json`, role `effect_keyword`), the one `effectKeywords` and `grants`
 * write in an artefact. A keyword read from its long form (`longForm: true`, ADR 0221) is the same keyword.
 *
 * - `rush` (10.1.1.1) — a Character may attack on the turn it was played: it lifts 3.7.4, never 6.5.6.1;
 * - `double_attack` (10.1.2.1) — the damage it deals to a Leader by an attack is 2 instead of 1;
 * - `banish` (10.1.3.1) — the Life card it takes by an attack is trashed instead of added to the hand, no
 *   [Déclenchement] activated;
 * - `blocker` (10.1.4.1) — rested in the Block step, it takes the place of another card of its seat attacked;
 * - `trigger` (10.1.5.1) — the Life card taken by a damage may be revealed and its effect activated instead;
 * - `rush_character` (10.1.6.1) — a Character may attack an opposing CHARACTER on the turn it was played;
 * - `unblockable` (10.1.7.1) — the opponent cannot activate [Bloqueur] when it attacks.
 */
#[Draft]
enum EffectKeyword: string implements CitesRule
{
    case Rush = 'rush';
    case DoubleAttack = 'double_attack';
    case Banish = 'banish';
    case Blocker = 'blocker';
    case Trigger = 'trigger';
    case RushCharacter = 'rush_character';
    case Unblockable = 'unblockable';

    public function rule(): string
    {
        return match ($this) {
            self::Rush => '10.1.1.1',
            self::DoubleAttack => '10.1.2.1',
            self::Banish => '10.1.3.1',
            self::Blocker => '10.1.4.1',
            self::Trigger => '10.1.5.1',
            self::RushCharacter => '10.1.6.1',
            self::Unblockable => '10.1.7.1',
        };
    }
}
