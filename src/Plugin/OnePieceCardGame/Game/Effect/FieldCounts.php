<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 1.3.6 — a `Count` counted NOW (`Effect/CountedValues`): « +1000 power for every 4 cards in your trash » is the number
 * of cards the counted selector designates, divided by the divisor (whole groups only: 1.3.6 allows no fraction below
 * 1), times the multiplier — negative for a `*_decrease`.
 *
 * <a id="ce-qui-se-compte"></a>
 * The counted selectors read (`countId()`): `card` in a named zone of the seat whose card carries the effect (`your`:
 * the trash, the hand, the deck, the Life), with no filter. Any other Count is not read: the permanent carrying it is
 * off (`PermanentReading`), and no effect resolves into an effect in progress by a Count (`Resolve/FieldVerbForms`).
 */
#[Draft]
final readonly class FieldCounts implements CountedValues
{
    private const array ZONES = [
        'trash_zone' => ZoneKind::Trash, 'hand_zone' => ZoneKind::Hand, 'deck_zone' => ZoneKind::Deck,
        'life_zone' => ZoneKind::Life,
    ];

    /**
     * 2.1, 1.3.6 — « +1000 power for each of your Characters with a different card name » (`Count.distinct`, schema
     * 1.7): a different name FROM WHAT — from each other (the number of names among the cards counted, this card's
     * own included), or from this card's? The two readings differ on a field with another card of this name, or
     * without one; the Count stays unread until the question is answered.
     */
    public const string DISTINCT = 'question de règle : « for each of your Characters with a different card name » — '
        . 'des noms différents entre eux, ou du nom de cette carte ? (2.1, 1.3.6)';

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** The id of the counted selector of a `Count` value this class counts, or null. */
    public static function countId(?Node $value): ?string
    {
        $counted = $value?->node('counted');
        $zone = $counted?->node('zone');
        $plain = [] === array_diff($value?->filled() ?? [], ['counted', 'divisor', 'multiplier', 'source'])
            && [] === array_diff($counted?->filled() ?? [], ['id', 'resolved', 'source', 'categories', 'zone'])
            && [] === array_diff($zone?->filled() ?? [], ['zone', 'owner', 'source']);
        $ok = $plain && ['card'] === $counted?->strings('categories') && 'your' === $zone?->string('owner')
            && isset(self::ZONES[(string) $zone->string('zone')]) && (int) ($value->int('divisor') ?? 1) > 0
            && null !== $value->int('multiplier');

        return $ok ? $counted->id() : null;
    }

    public function of(GameState $state, Modification $modification): int
    {
        foreach ($state->seats as $side) {
            $card = $side->cardsById()[$modification->sourceCard] ?? null;
            if (null === $card) {
                continue;
            }
            $modifier = $this->modifier($card->cardNumber, (string) $modification->count);
            $value = $modifier->node('value') ?? throw new \LogicException('A Count modifier has its value.');
            $zone = (string) $value->node('counted')?->node('zone')?->string('zone');
            $counted = $side->zone(self::ZONES[$zone])->count();
            $amount = intdiv($counted, (int) ($value->int('divisor') ?? 1)) * (int) $value->int('multiplier');

            return str_ends_with((string) $modifier->string('modifier'), '_decrease') ? -$amount : $amount;
        }

        throw new \LogicException(sprintf('The source %s of a Count is in no zone.', $modification->sourceCard));
    }

    private function modifier(string $number, string $count): Node
    {
        foreach ($this->texts->effects($number) as $effect) {
            foreach ($effect->instructions() as $instruction) {
                $modifier = $instruction->node('modifier');
                if ($count === $modifier?->node('value')?->node('counted')?->id()) {
                    return $modifier;
                }
            }
        }

        throw new \LogicException(sprintf('The %s artefact has no Count %s.', $number, $count));
    }
}
