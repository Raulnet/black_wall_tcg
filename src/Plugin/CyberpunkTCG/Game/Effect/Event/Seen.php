<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Event;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * A piece as it WAS when an event happened to it — cyberpunk E8/2.18, 10.10.1: its identity and printed card, the seat
 * that controlled it, whether a Gear was equipped to it, its Power there, and the area it stood in — a Legend of the field
 * is also a Unit (4.2.1, E8/2.23.9). A defeated Unit is read here before it moved (« a friendly equipped Unit is
 * defeated »: its Gears are no longer equipped in the trash, 11.6.3.1).
 */
final readonly class Seen
{
    public function __construct(
        public string $id,
        public string $card,
        public int $seat,
        public bool $equipped = false,
        public ?int $power = null,
        public ?ZoneKind $zone = null,
    ) {
    }

    /** The piece `$id` where it stands in `$state`, `null` when no area of either seat holds it. */
    public static function of(GameState $state, CharacteristicsReader $cards, string $id): ?self
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            if (null === $zone) {
                continue;
            }
            $card = null;
            $equipped = false;
            foreach ($seat->cards($zone) as $one) {
                $card = $one->id === $id ? $one : $card;
                $equipped = $equipped || $one->equippedTo === $id;
            }
            if (null === $card) {
                return null;
            }
            $board = ZoneKind::Field === $zone || ZoneKind::Legends === $zone;
            $power = $board ? (new CurrentPower($cards))->of($state, $id) : null;

            return new self($id, $card->card, $seat->seat, $equipped, $power, $zone);
        }

        return null;
    }
}
