<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * <a id="carte-du-combat"></a>
 * **A card of the battle** (`Selector.battle`, schema 1.10, ADR 0353) — « the opponent's Character you battled with »
 * (`battled_card`, 7.1.5.2), « your opponent's attacking Leader or Character » (`attacking_card`, 7.1.1.1): ONE card,
 * the one the battle in progress names (`State/Battle`), never a choice.
 *
 * - `attacking_card` — the card that attacks (`Battle::$attacker`); the battle must be in progress when the effect
 *   resolves (an `[Attaque adverse]`, 10.2.16.1, resolves before the Block step).
 * - `battled_card` — the card the card of the effect battles: the other card of the battle in progress, the attacker's
 *   target (the blocker once it blocked, 7.1.2.2) or its attacker; `event` names the window event whose subject the
 *   card of the effect is (`Battle/EndOfBattleEvents`), the battle staying in progress while « at the end of this
 *   battle » resolves (7.1.5.2, `State/Battle#fin`).
 *
 * The rest of the selector — its side, its category, its filters — still holds on that card (`FieldTargets`); no card
 * of the battle, or one that left the field, and nothing is designated (1.3.2).
 */
#[Draft]
final class BattleCards
{
    public const string FIELD = 'battle';
    public const string ATTACKING = 'attacking_card';
    public const string BATTLED = 'battled_card';

    public static function is(?Node $selector): bool
    {
        return null !== $selector?->node(self::FIELD);
    }

    /** What keeps this class from naming the card, or null. */
    public static function gap(Node $selector): ?string
    {
        $battle = $selector->node(self::FIELD);
        $card = $battle?->string('card');
        $read = null !== $battle && [] === array_diff($battle->filled(), ['card', 'event', 'source'])
            && (self::ATTACKING === $card || (self::BATTLED === $card && null !== $battle->string('event')));

        return $read ? null : sprintf('carte du combat `%s`', $card ?? '?');
    }

    /** The selector without its `battle`, one card: what `FieldTargets` reads of the rest. */
    public static function rest(Node $selector): Node
    {
        $data = $selector->data;
        unset($data[self::FIELD]);
        $data['quantity'] ??= ['quantity' => 'exactly_n', 'value' => 1];

        return new Node($data);
    }

    /** The id of the card of the battle in progress the selector names, for the card of the effect — or null. */
    public static function card(GameState $state, string $effectCard, Node $selector): ?string
    {
        $battle = $state->battle;
        if (null === $battle) {
            return null;
        }

        return match ($selector->node(self::FIELD)?->string('card')) {
            self::ATTACKING => $battle->attacker,
            self::BATTLED => match ($effectCard) {
                $battle->attacker => $battle->target,
                $battle->target => $battle->attacker,
                default => null,
            },
            default => null,
        };
    }
}
