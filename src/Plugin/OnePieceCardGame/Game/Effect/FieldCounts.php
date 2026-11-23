<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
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
 * the trash, the hand, the deck, the Life), with no filter — or one printed category of card there (`event`,
 * `character_card`, `stage_card`, 2.2: « for every 2 Events in your trash »); and the NAMES of its Characters
 * ([below](#noms)). Any
 * other Count is not read: the permanent carrying it is off (`PermanentReading`), and no effect resolves into an
 * effect in progress by a Count (`Resolve/FieldVerbForms`).
 *
 * <a id="noms"></a>
 * **A count of different card names** (`Count.distinct: card_name`, 2.1, ADR 0258) — « +1000 power for each of your
 * Characters with a different card name »: the number of different NAMES among the cards of the Character zone of
 * the seat (2.2.4.1), the card of the effect included when it is one of them — three Characters of one name count
 * one name. The name is the printed English face's (`PrintedCard::$name`, 2.1.1, the face the artefact's references
 * compare). **A name given by a text** (2.1.3, `treat_name_as`: « Also treat this card's name as [X] ») is not read:
 * no card of the lists carries it, and whether such a card counts one name or two is not written — a counted card
 * whose artefact carries it THROWS, never a silent count.
 */
#[Draft]
final readonly class FieldCounts implements CountedValues
{
    private const array ZONES = [
        'trash_zone' => ZoneKind::Trash, 'hand_zone' => ZoneKind::Hand, 'deck_zone' => ZoneKind::Deck,
        'life_zone' => ZoneKind::Life,
    ];

    /** The one `Count.distinct` read ([les noms](#noms)). */
    public const string CARD_NAME = 'card_name';
    /** 2.1.3 — the verb of a name given by a text, which a count of names does not read. */
    public const string TREAT_NAME_AS = 'treat_name_as';

    public function __construct(private CompiledTexts $texts, private PrintedCards $cards)
    {
    }

    /** The id of the counted selector of a `Count` value this class counts, or null. */
    public static function countId(?Node $value): ?string
    {
        if (self::CARD_NAME === $value?->string('distinct')) {
            return self::namesId($value);
        }
        $counted = $value?->node('counted');
        $zone = $counted?->node('zone');
        $plain = [] === array_diff($value?->filled() ?? [], ['counted', 'divisor', 'multiplier', 'source'])
            && [] === array_diff($counted?->filled() ?? [], ['id', 'resolved', 'source', 'categories', 'zone'])
            && [] === array_diff($zone?->filled() ?? [], ['zone', 'owner', 'source']);
        $categories = $counted?->strings('categories') ?? [];
        $printed = 1 === count($categories) && array_key_exists($categories[0], CardFilters::PRINTED);
        $ok = $plain && $printed && 'your' === $zone?->string('owner')
            && isset(self::ZONES[(string) $zone->string('zone')]) && (int) ($value->int('divisor') ?? 1) > 0
            && null !== $value->int('multiplier');

        return $ok ? $counted->id() : null;
    }

    /** [Les noms](#noms) — `your` `character`, nothing else, a multiplier: the id of its counted selector, or null. */
    private static function namesId(Node $value): ?string
    {
        $counted = $value->node('counted');
        $ok = [] === array_diff($value->filled(), ['counted', 'divisor', 'multiplier', 'source', 'distinct'])
            && [] === array_diff($counted?->filled() ?? [], ['id', 'resolved', 'source', 'categories', 'owner'])
            && ['character'] === $counted?->strings('categories') && 'your' === $counted->string('owner')
            && 1 === (int) ($value->int('divisor') ?? 1) && null !== $value->int('multiplier');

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
            $category = CardFilters::PRINTED[$value->node('counted')?->strings('categories')[0] ?? 'card'] ?? null;
            $counted = self::CARD_NAME === $value->string('distinct')
                ? $this->names($side->zone(ZoneKind::Character)->cards)
                : count(array_filter(
                    $side->zone(self::ZONES[$zone])->cards,
                    fn (CardInstance $card): bool => null === $category
                        || $category === $this->cards->card($card->cardNumber)->category,
                ));
            $amount = intdiv($counted, (int) ($value->int('divisor') ?? 1)) * (int) $value->int('multiplier');

            return str_ends_with((string) $modifier->string('modifier'), '_decrease') ? -$amount : $amount;
        }

        throw new \LogicException(sprintf('The source %s of a Count is in no zone.', $modification->sourceCard));
    }

    /**
     * [Les noms](#noms) — the number of different printed names among `$cards`.
     *
     * @param list<CardInstance> $cards
     */
    private function names(array $cards): int
    {
        $names = [];
        foreach ($cards as $card) {
            foreach ($this->texts->effects($card->cardNumber) as $effect) {
                foreach ($effect->instructions() as $instruction) {
                    if (self::TREAT_NAME_AS === $instruction->string('verb')) {
                        throw new \LogicException(sprintf('%s takes a name from its text (2.1.3): a count of names '
                            . 'does not read it.', $card->cardNumber));
                    }
                }
            }
            $name = $this->cards->card($card->cardNumber)->name
                ?? throw new \LogicException(sprintf('%s prints no name (2.1).', $card->cardNumber));
            $names[$name] = true;
        }

        return count($names);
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
