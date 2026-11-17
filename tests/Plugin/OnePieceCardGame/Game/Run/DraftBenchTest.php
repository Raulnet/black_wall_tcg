<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftBench;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\DraftResult;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\Run\ProtocolPairs;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 5.1 — the measurement of the Draft on real games: the replay is identical, the invariants hold after each fact,
 * the payments and the gives are counted from the log, and the sizes of the offers are those the game served.
 */
final class DraftBenchTest extends TestCase
{
    private const string KOALA = 'koala_hand_cream_11_10_2026';

    public function test_a_finished_game_replays_identically_and_holds_its_invariants_after_each_fact(): void
    {
        $result = self::play(3);
        $report = (new DraftBench(SetupGames::referee()))->measure([
            ['decks' => [PlayGames::BLACK_TEACH, self::KOALA], 'seed' => 3, 'result' => $result],
        ]);

        self::assertSame(1, $report['games']);
        self::assertSame(1, $report['replay']['identical']);
        self::assertSame([], $report['replay']['violations']);
        self::assertSame($result->game->log->count(), $report['replay']['factsChecked']);
        self::assertSame($result->game->log->count(), $report['buffer']['facts']);
        self::assertSame($result->tally->bufferAnswers, $report['buffer']['bufferAnswers']);
        $rested = 0;
        $gives = 0;
        foreach ($result->game->log->facts as $fact) {
            $rested += $fact->payment->rested;
            $gives += FactKind::GiveDon === $fact->kind ? 1 : 0;
        }
        self::assertSame($rested, $report['buffer']['paidRested']);
        self::assertSame($gives, $report['buffer']['giveDonFacts']);
        self::assertGreaterThanOrEqual($report['bytes']['finalState']['max'], $report['bytes']['largestState']['max']);
    }

    public function test_the_offers_are_counted_by_request_and_a_cpu_never_sees_more_than_the_engine(): void
    {
        $result = self::play(3);
        $offers = $result->tally->offers;

        self::assertArrayHasKey('main', $offers->requests);
        self::assertArrayHasKey('give_don', $offers->actions);
        foreach ($offers->requests as $sizes) {
            self::assertGreaterThan(0, $sizes['asked']);
            self::assertLessThanOrEqual($sizes['offer'], $sizes['cpu']);
        }
        $twice = $offers->with($offers);
        self::assertSame($offers->requests['main']['asked'] * 2, $twice->requests['main']['asked']);
        self::assertSame($offers->requests['main']['offer'], $twice->requests['main']['offer']);
    }

    public function test_the_protocol_is_every_pair_of_the_real_lists_and_the_two_demonstrations(): void
    {
        $pairs = ProtocolPairs::of(new DeckLists());

        self::assertCount(7, $pairs);
        self::assertSame(['demonstration-ace-rouge', 'demonstration-luffy-vert-bleu'], $pairs[6]);
    }

    private static function play(int $seed): DraftResult
    {
        $origin = SetupGames::origin($seed, PlayGames::BLACK_TEACH, self::KOALA);
        $policy = PolicyName::default()->policy();

        return DraftGame::create(SetupGames::corpus(), new ArtefactFiles())
            ->play($origin, [$policy, $policy], new GameLimits());
    }
}
