<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CitesRule;

/**
 * What the engine waits for — the closed `awaiting.kind` vocabulary of the plugin (E5-10, fiche 1.3).
 *
 * <a id="les-genres"></a>
 * Each value is a step of the Règles complètes where a SEAT must choose, cited by the rule that gives it the choice
 * (`rule()`) and by the rules that complete it (`relatedRules()`); `RuleCitationTest` reads both through the plugin's
 * parser. The plateau spec (§10.3) proposed twelve names: this enum keeps eleven, adds `first_or_second` (5.2.1.5,
 * a decision the spec's table did not carry) and has no `none` — `none` is what a projection serves to the seat that
 * is NOT asked (see `document/engine/README.md#none`), never a request the state holds.
 *
 * The plugin's enum is authoritative over the spec (ADR 0250, E5-10).
 */
#[Draft]
enum RequestKind: string implements CitesRule
{
    /** Keep the opening hand or redraw all of it, first player first. */
    case Mulligan = 'mulligan';
    /** The player determined by 5.2.1.4 announces whether they play first or second. */
    case FirstOrSecond = 'first_or_second';
    /** The Main phase of the active player: the four actions of 6.5.2, or declaring its end (6.5.2.1). */
    case Main = 'main';
    /** The target of the attack just declared: the Leader or a rested Character of the opponent. */
    case AttackTarget = 'attack_target';
    /** The Block step: the attacked player activates one [Bloqueur] at most, or does not. */
    case Block = 'block';
    /** The Counter step: the attacked player counters, any number of times, until they stop. */
    case Counter = 'counter';
    /** A Life card with [Déclenchement] is taken by damage: reveal and activate it, or add it to the hand. */
    case Trigger = 'trigger';
    /** A sixth Character is played: one of the five already there is trashed, by the rules. */
    case DiscardCharacter = 'discard_character';
    /** A cost is being paid: the DON!! that pay it are chosen (the payment buffer, ADR 0224). */
    case Pay = 'pay';
    /** A resolving effect chooses its cards, players or other elements — the order of cards placed at once too. */
    case Target = 'target';
    /** Several effects of the same player wait at once: which resolves next. */
    case Order = 'order';
    /**
     * An optional effect or cost (« peut », « pouvez »), the optional action of an automatic effect whose cost is
     * `DON!! −X` (ADR 0251), or one of several options.
     */
    case Choice = 'choice';

    public function rule(): string
    {
        return match ($this) {
            self::Mulligan => '5.2.1.6',
            self::FirstOrSecond => '5.2.1.5',
            self::Main => '6.5.2',
            self::AttackTarget => '7.1.1.2',
            self::Block => '7.1.2.1',
            self::Counter => '7.1.3.1',
            self::Trigger => '10.1.5.1',
            self::DiscardCharacter => '3.7.6.1',
            self::Pay => '2.7.2',
            self::Target => '8.4.4',
            self::Order => '8.6.1.1',
            self::Choice => '8.1.2',
        };
    }

    /**
     * The other rules this request answers to — where the same choice is written for another case.
     *
     * @return list<string>
     */
    public function relatedRules(): array
    {
        return match ($this) {
            self::Mulligan => ['5.2.1.6.1'],
            self::FirstOrSecond => ['5.2.1.4'],
            self::Main => ['6.5.2.1', '6.5.3.1', '6.5.4.1', '6.5.5.1', '7.1.1.1'],
            self::AttackTarget => [],
            self::Block => ['10.1.4.1'],
            self::Counter => ['7.1.3.1.1', '7.1.3.1.2'],
            self::Trigger => ['10.1.5.2', '7.1.4.1.1.2', '7.1.4.1.1.3', '4.6.3', '8.6.2.1'],
            self::DiscardCharacter => ['3.7.6.1.1'],
            self::Pay => ['2.7.3', '2.7.4', '8.3.1.5', '8.3.1.6', '10.2.10.1', '8.4.1.3'],
            self::Target => ['8.4.4.1', '4.8.1', '3.1.7'],
            self::Order => ['8.1.3.4.2'],
            self::Choice => ['8.3.1.4', '8.1.3.4.1', '4.5.4.1'],
        };
    }
}
