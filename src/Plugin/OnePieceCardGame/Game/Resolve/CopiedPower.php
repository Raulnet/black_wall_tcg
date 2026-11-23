<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.9.2.1, ADR 0305 — a base power that « becomes the same as » another card's power: « This Character's base power
 * becomes the same as your opponent's Leader during this turn », « Select up to 1 of your opponent's Characters. This
 * Character's base power becomes the same as the selected Character's power during this turn ».
 *
 * <a id="la-puissance-copiee"></a>
 * **What is copied** (ADR 0305, réponse officielle de Bandai): the CURRENT power of the card named (2.6.3 — its DON!!
 * given, its effects in progress, the permanents valid now), read ONCE, when the instruction resolves — the base it
 * fixes is then a number, held for the effect's duration (4.9.2.1, the highest of several, `Effect/DerivedValue`), and
 * it does not follow the copied card afterwards. The card named is the opponent's Leader (`opponents` `leader`) or the
 * card an earlier instruction of the effect designated (`refersTo`, 8.4.4). None designated (« up to 1 » answered
 * with none) or no longer on the field: the action is impossible, nothing is fixed (1.3.2).
 *
 * The value read: `Instruction.value` with the characteristic `base_power` and, as its value, the node `of` the card
 * named and the characteristic `power` or none (« the same as your opponent's Leader »: its power). Any other form
 * stays a gap (`valeur fixée `base_power` sur `becomes``).
 */
#[Draft]
final class CopiedPower
{
    private const array OF = ['id', 'resolved', 'source', 'owner', 'categories', 'refersTo', BattleCards::FIELD];

    /** Whether the instruction fixes a base power copied from another card ([above](#la-puissance-copiee)). */
    public static function handles(Node $instruction): bool
    {
        $value = $instruction->node('value');

        return FieldVerbForms::BECOMES === $instruction->string('predicate')
            && 'base_power' === $value?->string('characteristic') && null !== $value->node('value')?->node('of');
    }

    /** What keeps this class from reading the copied value, or null. */
    public static function gap(Node $instruction): ?string
    {
        $copied = $instruction->node('value')?->node('value');
        $of = $copied?->node('of');
        $read = null !== $of && [] === array_diff($copied->filled(), ['of', 'characteristic'])
            && in_array($copied->string('characteristic'), [null, 'power'], true)
            && [] === array_diff($of->filled(), self::OF)
            && (self::opponentsLeader($of) || self::opponentsAttacker($of) || (null !== $of->string('refersTo')
                && ['character'] === $of->strings('categories')));

        return $read ? null : 'valeur fixée `base_power` sur `becomes`';
    }

    /**
     * The instruction with the number copied in place of the card named — read now, on `$state` — or null when no card
     * is named any more (1.3.2).
     */
    public static function fixed(
        GameState $state,
        ResolvingEffect $current,
        Node $instruction,
        CardFilters $filters,
    ): ?Node {
        $of = $instruction->node('value')?->node('value')?->node('of');
        if (null === $of) {
            return null;
        }
        $seat = $current->effect->seat;
        $refers = $of->string('refersTo');
        $id = match (true) {
            BattleCards::is($of) => BattleCards::card($state, $current->effect->card, $of), // #carte-qui-attaque
            null === $refers => $state->seat(1 - $seat)->zone(ZoneKind::Leader)->cards[0]->id ?? null,
            default => $current->designated[$refers][0] ?? null,
        };
        if (null === $id) {
            return null;
        }
        $owner = (int) substr($id, 1, 1);
        if (BattleCards::is($of) && $owner === $seat) { // « your opponent's attacking … »: not one of the seat's own
            return null;
        }
        $card = self::onField($state, $owner, $id);
        $power = null === $card ? null : $filters->characteristic($state, $owner, $card, 'power');
        if (null === $power) {
            return null;
        }
        $data = $instruction->data;
        $data['value'] = ['characteristic' => 'base_power', 'value' => $power];

        return new Node($data);
    }

    /**
     * <a id="carte-qui-attaque"></a>
     * « … the same as the power of your opponent's attacking Leader or Character » — the card that attacks
     * (`BattleCards#carte-du-combat`, `attacking_card`), when it is the opponent's.
     */
    private static function opponentsAttacker(Node $of): bool
    {
        $categories = $of->strings('categories');

        return BattleCards::is($of) && null === BattleCards::gap($of) && 'opponents' === $of->string('owner')
            && BattleCards::ATTACKING === $of->node(BattleCards::FIELD)?->string('card')
            && [] !== $categories && [] === array_diff($categories, ['leader', 'character']);
    }

    private static function opponentsLeader(Node $of): bool
    {
        return 'opponents' === $of->string('owner') && ['leader'] === $of->strings('categories')
            && null === $of->string('refersTo');
    }

    private static function onField(GameState $state, int $seat, string $id): ?CardInstance
    {
        foreach ([ZoneKind::Leader, ZoneKind::Character] as $zone) {
            foreach ($state->seat($seat)->zone($zone)->cards as $card) {
                if ($card->id === $id) {
                    return $card;
                }
            }
        }

        return null;
    }
}
