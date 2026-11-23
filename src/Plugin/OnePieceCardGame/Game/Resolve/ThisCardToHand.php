<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NoZone;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="cette-carte"></a>
 * **« … and add this card to your hand »** (a `[Trigger]`), « [On K.O.] You may add this Character card to your hand »
 * — `add` of the card ITSELF (`target.owner: this`, no quantity, no filter, no `from`) to its player's hand: the card
 * of the effect, from the zone where it is when the instruction applies — held in no zone while its `[Trigger]`
 * resolves (10.1.5.3: it then does not go to the trash, the « sauf indication contraire » of that rule), in the trash
 * while its `[On K.O.]` resolves (10.2.17.1). That is what the engine already does for « play this card »
 * (`PlayByEffect`). No choice is made, nothing is revealed that the rule does not reveal. A card that is no longer
 * there (it left since) is not added (1.3.2).
 *
 * Read only in those two windows (`windowGap()`), the two where the artefact's card is not on the field: an `add` of
 * the card itself from the field would be its departure (`KnockOut::leaving()`), never written here.
 */
#[Draft]
final class ThisCardToHand
{
    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target',
        'to'];
    private const array TARGET = ['id', 'resolved', 'source', 'owner', 'categories'];

    public static function handles(Node $instruction): bool
    {
        return 'add' === $instruction->string('verb') && null === $instruction->string('predicate')
            && 'this' === $instruction->node('target')?->string('owner') && null === $instruction->node('from');
    }

    /** What keeps the form of « add this card to your hand » from being read, or null. */
    public static function gap(Node $instruction): ?string
    {
        $target = $instruction->node('target');
        $to = $instruction->node('to');
        $extra = array_values(array_diff($instruction->filled(), self::INSTRUCTION));
        $plain = [] === array_diff($target?->filled() ?? [], self::TARGET)
            && in_array($target?->strings('categories'), [['card'], ['character_card']], true);
        if ([] !== $extra || !$plain) {
            $named = [] === $extra ? ['target'] : $extra;

            return sprintf('champ `%s` d\'un `add` de cette carte', implode('`, `', $named));
        }
        $hand = 'hand_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && null === $to->string('position');

        return $hand ? null : sprintf('`add` de cette carte vers `%s`', $to?->string('zone') ?? '?');
    }

    /** What keeps it from being read in `$effect`: a window where the card is on the field, or null. */
    public static function windowGap(CompiledEffect $effect): ?string
    {
        return CompiledEffect::TRIGGER === $effect->section || $effect->opensOn(KnockOut::ON_KO)
            ? null
            : '« add this card » hors d\'un `[Déclenchement]` ou d\'un `[En cas de KO]`';
    }

    /** The card of the effect, where it is now — held in no zone, or in its owner's trash —, or nothing. */
    public static function pick(GameState $state, ResolvingEffect $current): Pick
    {
        $card = $current->effect->card;
        $here = null !== self::outside($state, $card)
            || in_array($card, $state->seat($current->effect->seat)->zone(ZoneKind::Trash)->ids(), true);

        return Pick::exactly(1, $here ? [$card] : [], false);
    }

    /** @param list<string> $ids the card of the effect, or none */
    public static function apply(GameState $state, ResolvingEffect $current, array $ids): GameState
    {
        $seat = $current->effect->seat;
        foreach ($ids as $id) {
            $held = self::outside($state, $id);
            if (null !== $held) { // 10.1.5.3: out of no zone, so `TriggerAftermath` no longer trashes it
                $state = NoZone::released($state, $id);
                $state = $state->withSeat(MoveCard::landed($state->seat($seat), $held, ZoneKind::Hand, $state->turn));
            } elseif (in_array($id, $state->seat($seat)->zone(ZoneKind::Trash)->ids(), true)) {
                $moved = MoveCard::to($state->seat($seat), $id, ZoneKind::Trash, ZoneKind::Hand, $state->turn);
                $state = $state->withSeat($moved);
            }
        }

        return $state;
    }

    private static function outside(GameState $state, string $cardId): ?CardInstance
    {
        foreach ($state->resolution->outside as $card) {
            if ($card->id === $cardId) {
                return $card;
            }
        }

        return null;
    }
}
