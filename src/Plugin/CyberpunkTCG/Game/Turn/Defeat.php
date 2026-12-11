<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="vaincre"></a>
 * Defeat — 11.6, cyberpunk E8/2.9, E8/2.15: a Unit, a Legend or a Gear of the field or the Legends area leaves it for
 * its owner's trash (11.6.1) — a Gear alone, a Unit or a Legend with its
 * equipped Gears (11.6.3, 4.12), no more equipped there (11.6.3.1, 4.12.1): `equippedTo` back to `null`, no
 * orientation, no Lag, face up (5.9.3). The defeated card is put on top of its trash (5.9.4), its Gears under it in
 * their order (5.9.4.1 lets their owner order cards that enter at the same time).
 *
 * **A Legend defeated is removed from the game** (4.4, 4.4.1: the trash is an invalid area for a Legend): it goes to
 * its owner's removed pile (5.13.2.1), last, face up; its Gears stay in the trash (4.12.2, FAQ A225, A234).
 *
 * It returns the state and the area the defeated card went to (`trash` or `removed`).
 */
final readonly class Defeat
{
    public function __construct(private CharacteristicsReader $cards)
    {
    }

    /** @return array{0: GameState, 1: ZoneKind, 2: list<string>} the state, where it went, its Gears in order */
    public function of(GameState $state, int $seat, string $id): array
    {
        $area = $state->seat($seat)->zoneOf($id);
        if (ZoneKind::Field !== $area && ZoneKind::Legends !== $area) {
            throw new \LogicException(sprintf('%s is in neither area of seat %d (11.6.1).', $id, $seat));
        }
        $field = $state->seat($seat)->cards($area);
        $body = null;
        $gears = [];
        $kept = [];
        foreach ($field as $card) {
            match (true) {
                $card->id === $id => $body = $card,
                $card->equippedTo === $id => $gears[] = self::loose($card),
                default => $kept[] = $card,
            };
        }
        if (null === $body) {
            throw new \LogicException(sprintf('%s is not in the field of seat %d (11.6.1).', $id, $seat));
        }
        $state = $state->withSeat($state->seat($seat)->withCards($area, $kept));
        $owner = $state->seat($body->owner);
        $legend = CardType::Legend === $this->cards->characteristics($body->card)->type;
        $owner = $legend
            ? $owner->withCards(ZoneKind::Removed, [...$owner->cards(ZoneKind::Removed), self::loose($body)])
                ->withCards(ZoneKind::Trash, [...$gears, ...$owner->cards(ZoneKind::Trash)])
            : $owner->withCards(ZoneKind::Trash, [self::loose($body), ...$gears, ...$owner->cards(ZoneKind::Trash)]);

        return [
            $state->withSeat($owner),
            $legend ? ZoneKind::Removed : ZoneKind::Trash,
            array_map(static fn (CardInstance $gear): string => $gear->id, $gears),
        ];
    }

    private static function loose(CardInstance $card): CardInstance
    {
        return $card->withEquippedTo(null)->withReadiness(null)->withLag(false)->withFaceUp(true);
    }
}
