<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Simulation\Native\NativeGameRoute;
use App\Tests\Plugin\CyberpunkTCG\Support\CyberpunkRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * A whole Cyberpunk game played by a session, rank by rank through the base, is the game the engine plays alone
 * (`POST /cyberpunk_tcg/play`) — cyberpunk E12/5.3: every state the base keeps and every fact its lines keep, compared
 * as text. What `measure.md` holds of the engine's games (`cyberpunk:game:measure --check`) so holds for a session's.
 *
 * <a id="deux-chemins"></a>
 * **One game goes through the routes, three through the service the routes call** (`GameSessionPlayService::advance()`):
 * `/advance` also answers a projection, which takes nearly all of the time.
 */
final class GameSessionCyberpunkWholeGameTest extends WebTestCase
{
    use PlaysCyberpunkSessions;

    private const int MAX_CALLS = 3000;

    /** A game of the service reads its session again from the base every so many steps. */
    private const int READ_AGAIN = 25;

    public function test_a_game_played_by_the_routes_is_the_one_the_engine_plays_alone(): void
    {
        $engine = new AskedNativeEngine();
        $game = $this->open('cpu', 1, $engine);
        self::assertSame(201, $game->status());
        do {
            $body = $game->advance();
            self::assertSame(200, $game->status(), (string) json_encode($body));
            $game->forget();
        } while (null === $body['data']['projection']['state']['result']);

        self::assertSame(1, $engine->asked['origin'] ?? 0);
        $this->assertTheGameTheEnginePlaysAlone($game, 1, 'baseline');
    }

    /** @return iterable<string, array{0: int, 1: string, 2?: int}> */
    public static function gamesOfTheService(): iterable
    {
        yield 'baseline, seed 7' => [7, 'baseline'];
        yield 'random, seed 2026' => [2026, 'random'];
        yield 'mcts, seed 3, two playouts' => [3, 'mcts', 2];
    }

    #[DataProvider('gamesOfTheService')]
    public function test_a_game_played_by_the_service_is_the_one_the_engine_plays_alone(
        int $seed,
        string $behaviour,
        ?int $playouts = null,
    ): void {
        $game = $this->open('cpu', $seed, behaviour: $behaviour, playouts: $playouts);
        self::assertSame(201, $game->status());
        for ($steps = 0; null !== $game->step(0 === $steps % self::READ_AGAIN); ++$steps) {
            self::assertLessThan(self::MAX_CALLS, $steps, 'The game did not end.');
        }

        $this->assertTheGameTheEnginePlaysAlone($game, $seed, $behaviour, $playouts);
    }

    /** A human answering by `/action`: each refusal of the contract, off the offer, not asked, the game over. */
    public function test_each_refusal_of_a_human_s_answer_has_its_code(): void
    {
        $game = $this->open('human', 2026);
        $codes = [$game->act('pass_turn')['error']['code'] ?? null];
        do {
            $projection = $game->advance()['data']['projection'];
        } while (0 !== ($projection['awaiting']['seat'] ?? null));
        $codes[] = $game->act('play_unit:s1-hand-00')['error']['code'] ?? null;
        $before = $game->stored();
        $game->act($projection['legalActions'][0]['id']);
        self::assertSame(200, $game->status());
        self::assertNotSame($before, $game->stored());
        do {
            $projection = $game->advance()['data']['projection'];
            if (0 === ($projection['awaiting']['seat'] ?? null)) {
                $game->act($projection['legalActions'][0]['id']);
            }
        } while (1 !== ($projection['awaiting']['seat'] ?? null) || 0 === $projection['turn']);
        $codes[] = $game->act('pass_turn')['error']['code'] ?? null;
        $game->concede();
        $codes[] = $game->act('pass_turn')['error']['code'] ?? null;

        self::assertSame(['nothing_asked', 'not_offered', 'not_asked', 'game_over'], $codes);
    }

    private function assertTheGameTheEnginePlaysAlone(
        CyberpunkSessionGame $game,
        int $seed,
        string $behaviour,
        ?int $playouts = null,
    ): void {
        $alone = (new AskedNativeEngine())->ask(NativeGameRoute::Play, [
            'decks' => array_map(
                static fn (string $list): array => ['name' => $list, 'list' => CyberpunkRepository::list($list . '.txt')],
                ['gig_control_ggy', 'hanako_control_bbg'],
            ),
            'seed' => $seed,
            'behaviours' => [$behaviour, $behaviour],
            'trace' => true,
            ...(null === $playouts ? [] : ['search' => ['playouts' => $playouts, 'exploration' => \M_SQRT2]]),
        ])->payload;
        $states = [$alone['origin']['payload'], ...array_column($alone['trace'], 'state')];
        $kept = $game->kept();

        self::assertCount(\count($states), $kept['states'], 'one rank per state');
        self::assertGreaterThan(100, \count($states), 'a whole game');
        foreach ($states as $rank => $state) {
            self::assertSame($state, $kept['states'][$rank], sprintf('rank %d', $rank));
        }
        self::assertSame($alone['facts'], $kept['facts'], 'one accepted line per fact, in its order');
        self::assertStringStartsWith('finished|', $game->stored()['session'][0]);
    }
}
