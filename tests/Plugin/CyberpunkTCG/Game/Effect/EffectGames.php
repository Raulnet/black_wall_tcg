<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;

/**
 * The games of the executor's tests — cyberpunk E8/2.12: the board of {@see TurnStates::main()} (seat 0's turn 3, its
 * Main Phase open), `s0-m12` (`unit-0-play`, a Unit of cost 0 with a {PLAY}) in seat 0's hand, a deck of `$deck`
 * cards, and the lines `unit-0-play` prints written by hand ({@see LineAbilities}).
 */
final class EffectGames
{
    public const string PLAYED = 's0-m12';
    public const string CARD = 'unit-0-play';

    /** @param list<int> $gigs the values of seat 0's Gigs, the dice taken from its fixer area from the d4 up */
    public static function state(int $deck = 3, array $gigs = []): GameState
    {
        $state = TurnStates::main();
        $zero = $state->seat(0);
        $cards = [];
        for ($i = 1; $i <= $deck; ++$i) {
            $cards[] = new CardInstance(sprintf('s0-m%d', 20 + $i), 'unit-1', 0);
        }
        $shapes = array_slice(DieShape::cases(), 0, \count($gigs));
        $fixer = array_values(array_filter(
            $zero->dice(ZoneKind::Fixer),
            static fn (GigDie $die): bool => !\in_array($die->shape, $shapes, true),
        ));
        $zero = $zero
            ->withCards(ZoneKind::Hand, [
                ...$zero->cards(ZoneKind::Hand),
                new CardInstance(self::PLAYED, self::CARD, 0),
            ])
            ->withCards(ZoneKind::Deck, $cards)
            ->withDice(ZoneKind::Fixer, $fixer)
            ->withDice(ZoneKind::Gig, array_map(
                static fn (DieShape $shape, int $value): GigDie => new GigDie(0, $shape, $value),
                $shapes,
                $gigs,
            ));

        return $state->withSeat($zero);
    }

    /**
     * @param list<array<string, mixed>>                $lines  the lines of `unit-0-play`
     * @param array<string, list<array<string, mixed>>> $others the lines of other cards, by slug
     */
    public static function referee(GameState $state, array $lines, array $others = []): Referee
    {
        $abilities = new LineAbilities([self::CARD => $lines, ...$others]);

        return Referee::for($state, null, new SlugCharacteristics(), $abilities);
    }

    public static function play(Referee $referee, GameState $state): Answer
    {
        return $referee->answer($state, 0, 'play_unit:' . self::PLAYED);
    }

    /**
     * Every imposed step until the state rests.
     *
     * @return array{list<string>, GameState}
     */
    public static function settle(Referee $referee, GameState $state): array
    {
        $settled = $referee->settle($state);

        return [array_map(static fn ($step): string => $step->step->value, $settled->steps), $settled->state];
    }

    /** @return list<string> */
    public static function hand(GameState $state, int $seat = 0): array
    {
        $hand = $state->seat($seat)->cards(ZoneKind::Hand);

        return array_map(static fn (CardInstance $card): string => $card->id, $hand);
    }
}
