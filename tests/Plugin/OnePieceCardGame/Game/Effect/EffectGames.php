<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use PHPUnit\Framework\Assert;

/**
 * The TEST constructor of effects in progress (fiche 3.1): no card effect is executed before fiche 3.2, so the tests
 * put them in a state by hand — through the state's own types, then checked against the invariants.
 */
final class EffectGames
{
    /** @param list<string> $cards */
    public static function effect(
        int $seat,
        array $cards,
        EffectDuration $duration,
        ?int $amount = 1000,
        ModifiedValue $modifies = ModifiedValue::Power,
        ?string $count = null,
    ): ActiveEffect {
        return new ActiveEffect(
            $seat,
            new Modification($modifies, sprintf('s%d-c00', $seat), 't0.i0', $count ? null : $amount, $count),
            $cards,
            $duration,
        );
    }

    /** The game with these effects in progress as its ORIGIN: its log starts there, so a rewind comes back to it. */
    public static function with(LiveGame $game, ActiveEffect ...$effects): LiveGame
    {
        $state = StateEffects::replaced($game->state, new ActiveEffects(array_values($effects)));
        Assert::assertSame([], GameStateInvariants::violations($state));

        return new LiveGame($state);
    }

    public static function leader(int $seat): string
    {
        return sprintf('s%d-c00', $seat);
    }

    public static function card(GameState $state, string $id): \App\Plugin\OnePieceCardGame\Game\State\CardInstance
    {
        foreach ($state->seats as $seat) {
            $card = $seat->cardsById()[$id] ?? null;
            if (null !== $card) {
                return $card;
            }
        }
        Assert::fail('No card ' . $id);
    }

    /**
     * The first card of `$seat`'s deck that `$which` accepts, placed in its Character area (arrived on turn 0).
     *
     * @param callable(string): bool $which receives the card number
     *
     * @return array{0: LiveGame, 1: string}
     */
    public static function placed(LiveGame $game, int $seat, callable $which, string $orientation): array
    {
        $found = null;
        foreach ($game->state->seat($seat)->zone(ZoneKind::Deck)->cards as $card) {
            if ($which($card->cardNumber)) {
                $found = $card->id;
                break;
            }
        }
        Assert::assertNotNull($found, 'a card of the deck that fits');
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($found, $orientation): array {
            $position = array_search($found, array_column($data['zones']['deck'], 'id'), true);
            $card = $data['zones']['deck'][$position];
            array_splice($data['zones']['deck'], (int) $position, 1);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $card['card'], 'arrived' => 0,
                'state' => $orientation];

            return $data;
        });

        return [$game, $found];
    }
}
