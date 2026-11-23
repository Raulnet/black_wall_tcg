<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\Pick;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayerProhibitions;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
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
 * Stage area; the hand holds enough cards the selector designates (to trash or to reveal); the field holds enough of
 * the player's Characters it designates (to return); the deck holds enough cards; the cost area holds the active DON!!
 * to rest (8.3.1.5), and the field (cost area, Leader, Characters, 8.3.1.6) as many more to return.
 *
 * <a id="les-cartes"></a>
 * **The cards of the payment**, in the order of the cost's actions (8.3.1.1): the card itself for « rest / trash this
 * », the cards the player chose for the one choosing action (`CostPart::CHOOSING`). The cards trashed from the top of
 * the deck are not chosen — the deck is secret, and the top ones are taken —, so the payment does not name them.
 *
 * <a id="les-filtres"></a>
 * **Which cards a choosing action may take** is `Resolve/CardFilters`' — the one reading of a selector's filters, the
 * hand's cards judged off the field, the Characters to return on it. A plan built without it (`$filters` null) reads
 * an unfiltered « trash N cards from your hand » only, and THROWS on any other choice rather than guess.
 */
#[Draft]
final readonly class CostPlan
{
    /**
     * @param PrintedCards $cards no longer read — the printed card is `CardFilters`' —, kept so that a caller building
     *                            a plan without the filters (`new CostPlan($cards)`) still compiles
     */
    public function __construct(PrintedCards $cards, private ?CardFilters $filters = null)
    {
        unset($cards);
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
                CostPart::REST_THIS => Orientation::Active === self::inPlay($state, $seat, $cardId)?->orientation
                    && !Prohibitions::restForbidden($state, $cardId),
                CostPart::TRASH_THIS, FieldCosts::LEAVE_THIS => null !== self::zoneOf($state, $seat, $cardId, false),
                CostPart::PLACE_HAND => (!$part->withThis || null !== self::zoneOf($state, $seat, $cardId, false))
                    && count($this->candidates($state, $seat, $part, $cardId)) >= $part->count,
                CostPart::TRASH_DECK => $side->zone(ZoneKind::Deck)->count() >= $part->count,
                CostPart::RETURN_ACTIVE_DON => count($side->donsIn(DonState::Active)) - $rest >= $part->count,
                default => !$part->chooses()
                    || count($this->candidates($state, $seat, $part, $cardId)) >= $part->count,
            };
            if (!$payable) {
                return false;
            }
        }

        return true;
    }

    /**
     * What the player may choose for the cost's choosing action — null when the cost chooses no card. Cards trashed
     * from the hand are chosen in the order they stack in (3.1.7, ADR 0302): the order of the selection is part of the
     * answer, offered verified (`Pick::legal()`, ADR 0310). The card itself placed with them
     * (`CostPart#avec-cette-carte`, ADR 0348) is one more candidate, required.
     *
     * @param list<CostPart> $parts
     */
    public function pick(GameState $state, int $seat, array $parts, ?string $cardId = null): ?Pick
    {
        foreach ($parts as $part) {
            if ($part->withThis && null !== $cardId) { // CostPart#avec-cette-carte: the card itself, required
                $candidates = [$cardId, ...$this->candidates($state, $seat, $part, $cardId)];

                $pick = Pick::exactly($part->chosenCount(), $candidates, false);

                return $pick->inSelectionOrder()->requiring([$cardId]);
            }
            if ($part->chooses()) {
                $pick = Pick::exactly($part->count, $this->candidates($state, $seat, $part, $cardId), false);
                $ordered = in_array(
                    $part->kind,
                    [CostPart::TRASH_HAND, CostPart::PLACE_HAND, ...FieldCosts::ORDERED],
                    true,
                );

                return $ordered ? $pick->inSelectionOrder() : $pick;
            }
        }

        return null;
    }

    /**
     * The identities the payment carries, in the order of the cost's actions.
     *
     * @param list<CostPart> $parts
     * @param list<string>   $chosen the cards chosen for the choosing action, if the cost has one
     *
     * @return list<string>
     */
    public static function cards(array $parts, string $cardId, array $chosen): array
    {
        $cards = [];
        foreach ($parts as $part) {
            match (true) {
                in_array($part->kind, CostPart::THIS, true) => $cards[] = $cardId,
                $part->chooses() => array_push($cards, ...$chosen),
                default => null,
            };
        }

        return $cards;
    }

    /**
     * The cards of a payment that the choosing action took — read by POSITION in the order of the cost (`cards()`),
     * so that a card chosen may also be the card the effect comes from.
     *
     * @param list<CostPart> $parts
     * @param list<string>   $paid  `Payment::$cards`
     *
     * @return list<string>
     */
    public static function chosen(array $parts, array $paid): array
    {
        $offset = 0;
        foreach ($parts as $part) {
            if ($part->chooses()) {
                return array_slice($paid, $offset, $part->chosenCount());
            }
            $offset += in_array($part->kind, CostPart::THIS, true) ? 1 : 0;
        }

        return [];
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

    /**
     * The cards a choosing action may take, in zone order: the seat's hand for `trash_hand` and `reveal_hand`, the
     * seat's Character area for `return_field` — each judged by the selector (`Resolve/CardFilters`), `$cardId` the
     * card of the effect that the cost activates: « other than this Character » is judged against it (8.4.4.3).
     *
     * @return list<string>
     */
    public function candidates(GameState $state, int $seat, CostPart $part, ?string $cardId = null): array
    {
        $target = $part->target ?? throw new \LogicException('A choosing cost action has a selector.');
        if (CostPart::LIFE_TO_HAND === $part->kind) { // FAQ `qa_op02`: forbidden, the cost cannot be paid
            $forbidden = PlayerProhibitions::forbids($state, $seat, PlayerProhibitions::ADD_LIFE);

            return $forbidden ? [] : self::lifeCards($state, $seat, $part->either);
        }
        if (CostPart::TRASH_LIFE === $part->kind) { // CostPart#la-vie-defaussee: the top N, or the top or the bottom
            $life = $state->seat($seat)->zone(ZoneKind::Life)->ids();

            return $part->either ? self::lifeCards($state, $seat, true) : array_slice($life, 0, $part->count);
        }
        if (CostPart::TURN_LIFE === $part->kind) {
            return self::turnable($state, $seat, $part);
        }
        if (in_array($part->kind, FieldCosts::CHOOSING, true)) {
            return (new FieldCosts($this->filters))->candidates($state, $seat, $part, $cardId);
        }
        $field = CostPart::RETURN_FIELD === $part->kind;
        $zone = $field ? ZoneKind::Character : ZoneKind::Hand;
        $cards = $state->seat($seat)->zone($zone);
        if (!$field && ['card'] === $target->strings('categories') && [] === $target->nodes('filters')) {
            return $cards->ids();
        }
        $filters = $this->filters ?? throw new \LogicException(
            'This cost plan was built without the reading of the filters (`Resolve/CardFilters`).',
        );
        if (!$field) {
            return $filters->candidates($state, $seat, $zone, $target);
        }

        return array_values(array_map(
            static fn (CardInstance $card): string => $card->id,
            array_filter(
                $cards->cards,
                static fn (CardInstance $card): bool => $filters->hold(
                    $state,
                    $seat,
                    $card,
                    $target->nodes('filters'),
                    $cardId,
                ),
            ),
        ));
    }

    /**
     * `CostPart#la-vie` — the Life card a `life_to_hand` cost may take: the top one, or the top and the bottom ones
     * (one when the Life holds a single card), never the cards between.
     *
     * @return list<string>
     */
    private static function lifeCards(GameState $state, int $seat, bool $either): array
    {
        $life = $state->seat($seat)->zone(ZoneKind::Life)->ids();
        if ([] === $life) {
            return [];
        }

        return $either ? array_values(array_unique([$life[0], $life[count($life) - 1]])) : [$life[0]];
    }

    /**
     * `CostPart#la-vie-retournee` — the Life cards a `turn_life` cost may turn: the top N when none is already on the
     * face it turns them to, the top or the bottom one on the other face (`either`), or every Life card on the other
     * face (« 1 of your face-up Life cards », its selector `life_card`).
     *
     * @return list<string>
     */
    private static function turnable(GameState $state, int $seat, CostPart $part): array
    {
        $life = $state->seat($seat)->zone(ZoneKind::Life)->cards;
        $other = static fn (CardInstance $card): bool => $card->faceUp !== $part->faceUp;
        $ids = static fn (array $cards): array => array_values(array_unique(array_map(
            static fn (CardInstance $card): string => $card->id,
            array_values(array_filter($cards, $other)),
        )));
        if (['life_card'] === $part->target?->strings('categories')) {
            return $ids($life);
        }
        if ($part->either) {
            return [] === $life ? [] : $ids([$life[0], $life[count($life) - 1]]);
        }
        $top = array_slice($life, 0, $part->count);

        return count($ids($top)) === $part->count ? $ids($top) : [];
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
