<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\Pick;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.3.1.3 — what a cost read into its actions (`CostPart`) asks of a state: whether it CAN be paid in full, what the
 * player chooses, and the identities its payment carries (`Payment::$cards`).
 *
 * <a id="payable"></a>
 * **Payable in full** (« s'il n'est pas possible de s'acquitter du coût en partie ou dans sa totalité, le coût ne
 * peut pas être réglé »): the card to rest is on the field and active (4.4.1); the card to trash is in the Character or
 * Stage area; the hand holds enough cards of the types asked; the deck holds enough cards; the cost area holds the
 * active DON!! to rest (8.3.1.5), and the field (cost area, Leader, Characters, 8.3.1.6) as many more to return.
 *
 * <a id="les-cartes"></a>
 * **The cards of the payment**, in the order of the cost's actions (8.3.1.1): the card itself for « rest / trash this
 * », the cards the player chose for « trash N from your hand ». The cards trashed from the top of the deck are not
 * chosen — the deck is secret, and the top ones are taken —, so the payment does not name them.
 */
#[Draft]
final readonly class CostPlan
{
    public function __construct(private PrintedCards $cards)
    {
    }

    /** @param list<CostPart> $parts */
    public function payable(GameState $state, int $seat, string $cardId, array $parts): bool
    {
        [$rest, $return] = self::dues($parts);
        $side = $state->seat($seat);
        $field = count($side->dons) - count($side->donsIn(DonState::Deck));
        if (count($side->donsIn(DonState::Active)) < $rest || $field - $rest < $return) {
            return false;
        }
        foreach ($parts as $part) {
            $payable = match ($part->kind) {
                CostPart::REST_THIS => Orientation::Active === self::inPlay($state, $seat, $cardId)?->orientation,
                CostPart::TRASH_THIS => null !== self::zoneOf($state, $seat, $cardId, false),
                CostPart::TRASH_HAND => count($this->candidates($state, $seat, $part)) >= $part->count,
                CostPart::TRASH_DECK => $side->zone(ZoneKind::Deck)->count() >= $part->count,
                default => true,
            };
            if (!$payable) {
                return false;
            }
        }

        return true;
    }

    /**
     * The choices of cards the player may make for « trash N from your hand », smallest identities first — null when
     * the cost chooses no card.
     *
     * @param list<CostPart> $parts
     *
     * @return list<list<string>>|null
     */
    public function handChoices(GameState $state, int $seat, array $parts): ?array
    {
        foreach ($parts as $part) {
            if (CostPart::TRASH_HAND === $part->kind) {
                return Pick::exactly($part->count, $this->candidates($state, $seat, $part), false)->options();
            }
        }

        return null;
    }

    /**
     * The identities the payment carries, in the order of the cost's actions.
     *
     * @param list<CostPart> $parts
     * @param list<string>   $chosen the cards chosen from the hand, if the cost chooses any
     *
     * @return list<string>
     */
    public static function cards(array $parts, string $cardId, array $chosen): array
    {
        $cards = [];
        foreach ($parts as $part) {
            match ($part->kind) {
                CostPart::REST_THIS, CostPart::TRASH_THIS => $cards[] = $cardId,
                CostPart::TRASH_HAND => array_push($cards, ...$chosen),
                default => null,
            };
        }

        return $cards;
    }

    /**
     * @param list<CostPart> $parts
     *
     * @return array{0: int, 1: int} the DON!! to rest, then the DON!! to return
     */
    public static function dues(array $parts): array
    {
        $rest = 0;
        $return = 0;
        foreach ($parts as $part) {
            $rest += CostPart::REST_DON === $part->kind ? $part->count : 0;
            $return += CostPart::RETURN_DON === $part->kind ? $part->count : 0;
        }

        return [$rest, $return];
    }

    /** @return list<string> the cards of the seat's hand that « trash N from your hand » may take, in hand order */
    public function candidates(GameState $state, int $seat, CostPart $part): array
    {
        $ids = [];
        foreach ($state->seat($seat)->zone(ZoneKind::Hand)->cards as $card) {
            $types = $this->cards->card($card->cardNumber)->types;
            if ([] === array_diff($part->types, $types)) {
                $ids[] = $card->id;
            }
        }

        return $ids;
    }

    /** The card on the seat's field — Leader, Character or Stage area —, or null. */
    public static function inPlay(GameState $state, int $seat, string $cardId): ?CardInstance
    {
        $zone = self::zoneOf($state, $seat, $cardId, true);

        return null === $zone ? null : $state->seat($seat)->cardsById()[$cardId] ?? null;
    }

    /** The zone of the field the card is in — the Leader area only when `$leader` —, or null. */
    public static function zoneOf(GameState $state, int $seat, string $cardId, bool $leader): ?ZoneKind
    {
        $zones = [ZoneKind::Character, ZoneKind::Stage];
        foreach ($leader ? [ZoneKind::Leader, ...$zones] : $zones as $zone) {
            if (in_array($cardId, $state->seat($seat)->zone($zone)->ids(), true)) {
                return $zone;
            }
        }

        return null;
    }
}
