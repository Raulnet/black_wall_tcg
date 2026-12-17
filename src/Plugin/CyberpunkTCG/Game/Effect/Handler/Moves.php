<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="deplacer"></a>
 * Moving a card from the area it lies in to another — cyberpunk E8/2.14, common to the verbs of the hand and the deck.
 * A card always goes to its OWNER's area (1.7.3; 11.15.1.2 for a bottom-deck), and leaves what only its old area gave
 * it: no orientation, no Lag, no equipment (5.3.2.2 for a hidden area, 4.12.1 for a Gear moved along).
 *
 * - **its Gears move with it** (4.12): a Unit or a Legend of the field or the Legends area takes the Gears equipped
 *   to it, unequipped, to the same kind of area;
 * - **the trash** (5.9.3, 5.9.4): face up, on top — index 0 —, each card on the one moved before it;
 * - **the hand** (5.4): face down, last;
 * - **the Eddies area** (11.12.1.1, 11.12.2.1, ADR 0690): face down and ready, last — a card sold by an effect;
 * - **the bottom of the deck** (11.15.1, 11.15.1.1, 11.15.1.3, 4.12.3): face down, under the last card, the cards
 *   moved together put in a random order drawn from the game's chance when there are two or more of one owner.
 *
 * <a id="le-retrait-du-jeu"></a>
 * - **a Legend** (E8/2.22, 4.4, 4.4.1, kit B13): a Legend — of the Legends area, or played to the field by {Go Solo}
 *   (11.29.1: « If it leaves the field, remove it from the game ») — sent to a hand, a deck or a trash is removed from
 *   the game instead: face up, last of its owner's removed pile (5.13.2.1), its `to` `removed`; its Gears go where they
 *   were sent. Read when the caller gives the reader of the cards (`$cards`), as every effect handler does.
 *
 * Each move answers `[card, from, to, seat]`, what the view of the step serves as `moved`.
 */
final class Moves
{
    /** @var array<string, ZoneKind> */
    public const array TO = [
        'trash' => ZoneKind::Trash,
        'hand' => ZoneKind::Hand,
        'bottom' => ZoneKind::Deck,
        'eddies' => ZoneKind::Eddies,
    ];

    /**
     * The cards — and the Gears that go with them — moved to their owner's `$to`.
     *
     * @param list<string> $ids
     *
     * @return array{0: GameState, 1: list<array{card: string, from: string, to: string, seat: int}>}
     */
    public static function move(
        GameState $state,
        array $ids,
        string $to,
        ?Chance $chance = null,
        ?CharacteristicsReader $cards = null,
    ): array {
        $taken = [];
        $moved = [];
        foreach ($ids as $id) {
            [$state, $out, $from] = self::take($state, $id);
            foreach ($out as $card) {
                $legend = CardType::Legend === $cards?->characteristics($card->card)->type;
                if ($legend) {
                    $owner = $state->seat($card->owner);
                    $state = $state->withSeat($owner->withCards(
                        ZoneKind::Removed,
                        [...$owner->cards(ZoneKind::Removed), $card->withFaceUp(true)],
                    ));
                } else {
                    $taken[] = $card;
                }
                $moved[] = ['card' => $card->id, 'from' => $from->value,
                    'to' => ($legend ? ZoneKind::Removed : self::TO[$to])->value, 'seat' => $card->owner];
            }
        }
        if ('bottom' === $to) {
            return [self::bottom($state, $taken, $chance), $moved];
        }
        foreach ($taken as $card) {
            $owner = $state->seat($card->owner);
            $state = $state->withSeat(match ($to) {
                'hand' => $owner->withCards(ZoneKind::Hand, [
                    ...$owner->cards(ZoneKind::Hand),
                    $card->withFaceUp(false),
                ]),
                'eddies' => $owner->withCards(ZoneKind::Eddies, [
                    ...$owner->cards(ZoneKind::Eddies),
                    $card->withFaceUp(false)->withReadiness(Readiness::Ready),
                ]),
                default => $owner->withCards(ZoneKind::Trash, [
                    $card->withFaceUp(true),
                    ...$owner->cards(ZoneKind::Trash),
                ]),
            });
        }

        return [$state, $moved];
    }

    /**
     * The state after the card and each Gear equipped to it left their area, the card first, then the Gears, and that
     * area. One state for them all: a Legend removed from the game is added to it before its Gears are placed, and a
     * state taken per card would drop that addition (E11/2.2.1, ADR 0878).
     *
     * @return array{0: GameState, 1: list<CardInstance>, 2: ZoneKind}
     */
    private static function take(GameState $state, string $id): array
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            if (null === $zone) {
                continue;
            }
            $left = [];
            $out = [];
            foreach ($seat->cards($zone) as $card) {
                $goes = $card->id === $id || (null !== $card->equippedTo && $card->equippedTo === $id);
                $goes ? $out[] = self::loose($card) : $left[] = $card;
            }
            usort($out, static fn (CardInstance $a, CardInstance $b): int => ($b->id === $id) <=> ($a->id === $id));

            return [$state->withSeat($seat->withCards($zone, $left)), $out, $zone];
        }

        throw new \LogicException(sprintf('The card %s lies in no area.', $id));
    }

    /** @param list<CardInstance> $cards */
    private static function bottom(GameState $state, array $cards, ?Chance $chance): GameState
    {
        foreach ([0, 1] as $owner) {
            $own = array_values(array_filter($cards, static fn (CardInstance $c): bool => $c->owner === $owner));
            if (\count($own) > 1) {
                $drawn = ($chance ?? throw new \LogicException(
                    '11.15.1.3: two cards or more are bottom-decked in a random order, and no chance is composed.',
                ))->shuffle($state, $own);
                $state = $drawn->state;
                $own = $drawn->value;
            }
            $seat = $state->seat($owner);
            $state = $state->withSeat($seat->withCards(ZoneKind::Deck, [
                ...$seat->cards(ZoneKind::Deck),
                ...array_map(static fn (CardInstance $c): CardInstance => $c->withFaceUp(false), $own),
            ]));
        }

        return $state;
    }

    private static function loose(CardInstance $card): CardInstance
    {
        return $card->withEquippedTo(null)->withReadiness(null)->withLag(false);
    }
}
