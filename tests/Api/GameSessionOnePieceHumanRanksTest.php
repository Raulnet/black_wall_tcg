<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftRank;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepGenre;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/5.5 — the ranks the games a human plays against the CPU served `partial` and the seventy games of the
 * protocol never play (the fiche's relevé, `#releve`), each taken in its real game, played through the services the
 * routes cross (`OnePieceHumanSessions`, policy `accept`):
 *
 * - D: a sixth Character discarded while an `[On Play]` plays a Character from the trash — `move` to the trash alone
 *   (`MainSteps#sixieme`), its line `main.discard_character`;
 * - G: the final blow after a replacement settled, its damage still to deal — `game_over` alone
 *   (`DamageSteps#coup-final`);
 * - T: a `[Trigger]` « Play this card » done in the battle's rank — the card from no zone to the field, among the
 *   effect's moves (`BattleEffectSteps#joue`);
 * - B: a battle crossed from its Block step whose K.O. opens an `[On K.O.]` — the battle compared, kept at its End
 *   (`BattleEffectSteps#franchi`);
 * - E: the rest of a look set at the bottom of a short deck (`ZoneOrder#set-back`).
 *
 * Each served without `partial`, its moves to both seats and a reader without a seat — the same to the byte when every
 * card they name is public, a seat's deck hidden to the other seat whatever its cards are —, read twice the same, its
 * lines by their templates. The ranks this task leaves (a `[Counter]` « during this battle », the question 1 of
 * E5/5.2.3) stay `partial`.
 *
 * <a id="processus"></a>
 * **Each test in a process of its own** (`RunTestsInSeparateProcesses`): `tests/Api` already peaks at 481 MB of its
 * 512 without these games, and the memory they leave behind made `GameSessionOnePieceJournalPagesTest` exhaust it.
 */
#[RunTestsInSeparateProcesses]
final class GameSessionOnePieceHumanRanksTest extends WebTestCase
{
    use OnePieceProtocolDecks;
    use OnePieceHumanSessions;

    protected function tearDown(): void
    {
        $this->release();

        parent::tearDown();
    }

    /**
     * @return array<string, array{string, string, int, array<int, list<string>|null>}> the game, and for each rank the
     *                                                                                   kinds served, null: `partial`
     */
    public static function games(): array
    {
        return [
            'D, Ripley' => ['koala', 'robin', 1, [126 => ['move']]],
            'D, Luffy' => ['koala', 'black_teach', 2, [166 => ['move']]],
            'G, Black Teach' => ['black_teach', 'robin', 3, [149 => ['game_over']]],
            'G, Kaido' => ['kaido', 'robin', 4, [252 => ['game_over']]],
            'T, Nico Olvia' => ['black_teach', 'robin', 1, [45 => ['move', 'effect', 'effect']]],
            'B, Shiryu; and a [Counter] « during this battle » at the final blow' => ['black_teach', 'kaido', 6, [
                162 => ['effect', 'clash', 'ko', 'move'],
                190 => null,
            ]],
            'E, Laffitte' => ['black_teach', 'kaido', 7, [345 => ['move', 'move', 'move', 'move']]],
        ];
    }

    /** @param array<int, list<string>|null> $expected */
    #[DataProvider('games')]
    public function test_the_rank_is_said_in_full(string $first, string $second, int $seed, array $expected): void
    {
        $game = sprintf('%s / %s #%d accept', $first, $second, $seed);
        $found = [];
        foreach ($this->ranks($this->played($first, $second, $seed, 'accept'), $game) as $sequence => $rank) {
            if (array_key_exists($sequence, $expected)) {
                $found[$sequence] = true;
                null === $expected[$sequence] ? self::assertTrue($rank->read()->partial, $rank->at)
                    : self::assertServed($rank, $expected[$sequence]);
            }
        }

        self::assertSame(array_keys($expected), array_keys($found), $game);
    }

    /** @param list<string> $kinds */
    private static function assertServed(DraftRank $rank, array $kinds): void
    {
        $moves = $rank->read();
        self::assertFalse($moves->partial, $rank->at . ' (' . StepGenre::of($rank->before, $rank->after, $rank->fact)
            . ')');
        $again = StepMoves::of($rank->before, $rank->after, $rank->fact, $rank->power, $rank->texts);
        foreach ([null, 0, 1] as $viewer) {
            $served = $moves->served(new StepNames($viewer));
            self::assertSame($kinds, array_column($served, 'kind'), $rank->at);
            self::assertSame(json_encode($served), json_encode($again->served(new StepNames($viewer))), 'pure');
        }
        $hidden = self::hidden($rank);
        if (null === $hidden) { // every card named is public
            self::assertSame($moves->served(new StepNames(null)), $moves->served(new StepNames(1)), $rank->at);
            self::assertSame($moves->served(new StepNames(null)), $moves->served(new StepNames(0)), $rank->at);
        } else {
            self::assertMasked($rank, $hidden);
        }
        $lines = RankLines::of(1, $rank->before, $moves, $rank->fact, ['Player 1', 'Player 2'], $rank->after);
        self::assertNotSame([], $lines, $rank->at);
        foreach ($lines as $line) {
            self::assertNotNull($line->template(), $rank->at . ': ' . $line->key);
        }
        if ('discard_character' === $rank->fact?->kind) {
            self::assertSame(['main.discard_character'], array_map(static fn (JournalEntry $one): string
                => $one->key, $lines));
        }
    }

    /** @return list<string>|null the cards of seat 0's deck the rank moves, null when it moves none */
    private static function hidden(DraftRank $rank): ?array
    {
        $deck = $rank->before->seat(0)->zone(ZoneKind::Deck)->ids();
        $moved = array_values(array_intersect(array_column($rank->read()->served(new StepNames(0)), 'card'), $deck));

        return [] === $moved ? null : $moved;
    }

    /**
     * Seat 0's deck hidden to seat 1: never a card's identity, and the same moves whatever the cards of that deck are —
     * the invariance of E5/4.6 — while seat 0 reads them by their identity.
     *
     * @param list<string> $hidden
     */
    private static function assertMasked(DraftRank $rank, array $hidden): void
    {
        $other = $rank->read()->served(new StepNames(1));
        self::assertSame([], array_intersect(array_column($other, 'card'), $hidden), $rank->at);
        self::assertSame($hidden, array_column($rank->read()->served(new StepNames(0)), 'card'), $rank->at);
        $renumbered = StepMoves::of(
            self::renumbered($rank->before),
            self::renumbered($rank->after),
            $rank->fact,
            $rank->power,
            $rank->texts,
        );
        self::assertSame(json_encode($other), json_encode($renumbered->served(new StepNames(1))), $rank->at);
    }

    /** `$state`, every card of seat 0's deck printed as another real card. */
    private static function renumbered(GameState $state): GameState
    {
        $zone = $state->seat(0)->zone(ZoneKind::Deck);
        $cards = array_map(static fn (CardInstance $card): CardInstance => new CardInstance(
            $card->id,
            'OP17-080',
            $card->orientation,
            $card->faceUp,
            $card->arrivedOnTurn,
        ), $zone->cards);

        return $state->withSeat($state->seat(0)->withZone($zone->with($cards)));
    }
}
