<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGame;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGames;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityHarness;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityJudge;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityRegister;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * <a id="le-harnais-voit"></a>
 * The harness of parity SEES — cyberpunk E11/1.6: on the fixture game `cyberpunk-setup` (the setup, then the Start
 * Phase of turn 1 until its Roll In, which the declaration does not answer: eight steps and three answers), against a
 * service faked in PHP, it counts a `501` as « not migrated » and never as a gap, it counts a
 * `200` equal to the byte as compared, and it renders a `200` with ONE value changed as a gap located by its JSON path
 * with both values; a service that does not answer, or answers out of contract, is an error and counts nothing.
 */
final class ParityHarnessTest extends TestCase
{
    private const string PREFIX = '{"contract":"1.0","content":"1.0","result":';

    public function test_every_request_not_migrated_is_counted_and_is_no_gap(): void
    {
        $register = $this->replay(static fn (string $route, array $body): MockResponse => self::notMigrated($route));

        $document = $register->toArray();
        self::assertSame([], $register->gaps());
        self::assertSame(['migrated' => 0, 'partial' => 0, 'not_migrated' => 125], $document['states']);
        self::assertSame(
            ['occurrences' => 12, 'compared' => 0, 'notMigrated' => 12, 'gaps' => 0],
            $document['requests']['advance'],
        );
        self::assertSame(3, $document['requests']['answer']['occurrences']);
        self::assertSame(['line' => 'roll_for_chooser', 'state' => 'not_migrated', 'occurrences' => 1, 'compared' => 0,
            'notMigrated' => 1, 'gaps' => 0], $document['lines']['setup_step'][0]);
        self::assertSame('go_first', $document['lines']['action'][0]['line']);
        self::assertSame(1, $document['lines']['action'][0]['occurrences']);
    }

    public function test_a_route_answered_to_the_byte_makes_its_lines_migrated(): void
    {
        $game = $this->game();
        $register = $this->replay(fn (string $route, array $body): MockResponse => 'advance' === $route
            ? new MockResponse(self::PREFIX . $this->advanced($game, $body) . '}')
            : self::notMigrated($route), $game);

        $document = $register->toArray();
        self::assertSame([], $register->gaps());
        self::assertSame(
            ['occurrences' => 12, 'compared' => 12, 'notMigrated' => 0, 'gaps' => 0],
            $document['requests']['advance'],
        );
        self::assertSame('migrated', $document['lines']['setup_step'][0]['state']);
        $redraw = $document['lines']['setup_step'][2];
        self::assertSame(['mulligan_redraw', 'not_migrated'], [$redraw['line'], $redraw['state']], 'never reached');
        self::assertSame('not_migrated', $document['lines']['request'][0]['state']);
    }

    /** `origin` (cyberpunk E12/2.1): once per game made of two lists, with its declaration and no seed for a fixture. */
    public function test_the_origin_of_a_game_is_asked_once_with_its_lists_and_its_declaration(): void
    {
        $game = $this->game();
        $origin = json_encode($game->origin->toArray(), \JSON_THROW_ON_ERROR);
        $asked = [];
        $register = $this->replay(static function (string $route, array $body) use ($origin, &$asked): MockResponse {
            if ('origin' !== $route) {
                return self::notMigrated($route);
            }
            $asked[] = $body;

            return new MockResponse(sprintf(
                '%s{"state":{"version":"%s","payload":%s}}}',
                self::PREFIX,
                GameStateVersion::CURRENT,
                $origin,
            ));
        }, $game);

        self::assertSame([], $register->gaps());
        self::assertCount(1, $asked);
        self::assertSame(['contract', 'content', 'decks', 'seed', 'declared'], array_keys($asked[0]));
        self::assertNull($asked[0]['seed']);
        self::assertSame([[14, 9]], $asked[0]['declared']['rolls']);
        self::assertStringStartsWith('# ' . $asked[0]['decks'][0]['name'], $asked[0]['decks'][0]['list']);
        $lines = array_column($register->toArray()['lines']['game'], 'state', 'line');
        self::assertSame(['play' => 'not_migrated', 'origin' => 'migrated'], $lines);
    }

    /** `decide` (cyberpunk E12/2.2): before each answer, and once more when the declaration has none left. */
    public function test_each_decision_is_asked_with_the_rank_of_the_seat_s_answer(): void
    {
        $answers = ['go_first', 'keep_hand', 'keep_hand', null];
        $asked = [];
        $register = $this->replay(static function (string $route, array $body) use ($answers, &$asked): MockResponse {
            if ('decide' !== $route) {
                return self::notMigrated($route);
            }
            $answer = $answers[\count($asked)];
            $asked[] = [$body['seat'], $body['behaviour'], $body['answered']];
            $decision = null === $answer ? null : ['actionId' => $answer, 'decidedBy' => 'declared'];

            return new MockResponse(self::PREFIX . json_encode(['decision' => $decision], \JSON_THROW_ON_ERROR) . '}');
        });

        self::assertSame([], $register->gaps());
        self::assertSame([[0, null, 0], [0, null, 1], [1, null, 0], [0, null, 2]], $asked);
        $lines = array_column($register->toArray()['lines']['decision'], 'compared', 'line');
        self::assertSame(['declared' => 3, 'none' => 1], array_filter($lines));
    }

    /** `concede` (cyberpunk E12/3.4): at each state at rest, for each seat; the game goes on as if nobody had conceded. */
    public function test_each_seat_concedes_at_each_state_at_rest_and_the_game_goes_on(): void
    {
        $asked = [];
        $register = $this->replay(static function (string $route, array $body) use (&$asked): MockResponse {
            if ('concede' !== $route) {
                return self::notMigrated($route);
            }
            $asked[] = [$body['state']['payload']['request']['kind'], $body['seat']];
            $over = $body['state']['payload'];
            $end = ['winner' => 1 - $body['seat'], 'cause' => 'concession'];
            $over['result'] = $end;
            $over['request'] = null;

            return new MockResponse(self::PREFIX . json_encode([
                'result' => $end + ['rule' => '1.16'],
                'state' => ['version' => GameStateVersion::CURRENT, 'payload' => $over],
            ], \JSON_THROW_ON_ERROR) . '}');
        });

        self::assertSame([], $register->gaps());
        self::assertSame([
            ['first_or_second', 0], ['first_or_second', 1], ['mulligan', 0], ['mulligan', 1],
            ['mulligan', 0], ['mulligan', 1], ['roll_in', 0], ['roll_in', 1],
        ], $asked);
        $lines = array_column($register->toArray()['lines']['concession'], 'compared', 'line');
        self::assertSame(['asked' => 4, 'not_asked' => 4], $lines);
        self::assertSame(3, $register->requests()['answer']['occurrences'], 'the game has gone on');
    }

    public function test_one_value_changed_is_a_gap_with_its_json_path_and_both_values(): void
    {
        $game = $this->game();
        $register = $this->replay(function (string $route, array $body) use ($game): MockResponse {
            if ('advance' !== $route) {
                return self::notMigrated($route);
            }
            $result = json_decode($this->advanced($game, $body), false, 512, \JSON_THROW_ON_ERROR);
            \assert($result instanceof \stdClass);
            if (null !== $result->step && 'roll_for_chooser' === $result->step->step) {
                $result->step->draws[1] = 7;
            }

            return new MockResponse(self::PREFIX . json_encode($result, \JSON_THROW_ON_ERROR) . '}');
        }, $game);

        self::assertSame([[
            'game' => 'cyberpunk-setup',
            'rank' => 0,
            'route' => 'advance',
            'lines' => ['setup_step:roll_for_chooser'],
            'status' => 200,
            'path' => '$.step.draws[1]',
            'php' => '1',
            'rust' => '7',
        ]], $register->gaps());
        $line = $register->toArray()['lines']['setup_step'][0];
        self::assertSame([1, 1, 1], [$line['occurrences'], $line['compared'], $line['gaps']]);
    }

    public function test_an_error_of_the_service_is_a_gap_never_a_count_of_not_migrated(): void
    {
        $register = $this->replay(static fn (string $route, array $body): MockResponse => new MockResponse(
            '{"contract":"1.0","error":{"code":"unreadable_state","message":"…"}}',
            ['http_code' => 400],
        ));

        self::assertCount(1, $register->gaps());
        self::assertSame(400, $register->gaps()[0]['status']);
        self::assertSame(
            ['occurrences' => 12, 'compared' => 12, 'notMigrated' => 0, 'gaps' => 12],
            $register->requests()['advance'],
        );
    }

    public function test_a_service_that_does_not_answer_is_named_and_counts_nothing(): void
    {
        $client = new NativeEngineClient(new MockHttpClient(static function (): never {
            throw new TransportException('Connection refused');
        }), 'http://engine:8080');

        $this->expectException(NativeEngineUnavailable::class);
        $this->expectExceptionMessage('Le service Rust ne répond pas à http://engine:8080 (Connection refused)');
        $client->health(1);
    }

    public function test_a_service_out_of_contract_is_named(): void
    {
        $client = new NativeEngineClient(new MockHttpClient(new MockResponse(
            '{"service":"engine","version":"0.2.0","contract":"2.0","games":{"cyberpunk_tcg":"1.0"}}',
        )));

        $this->expectException(NativeEngineUnavailable::class);
        $this->expectExceptionMessage('le service sert « contract » en 2.0, ce client écrit 1.0');
        $client->health(1);
    }

    /** @param \Closure(string, array<string, mixed>): MockResponse $engine the faked service, by route */
    /**
     * The declared games of the harness (cyberpunk E11/3.1, then 4.1) reach what no other game plays:
     * `go-second-after-a-tie` throws twice (a tie, then seat 1 higher), seat 1 answers `go_second`, and seat 0 keeps
     * its hand first.
     */
    public function test_the_declared_games_play_go_second_after_a_tie(): void
    {
        $games = iterator_to_array((new ParityGames(\dirname(__DIR__, 5)))->declarations(), false);
        self::assertCount(12, $games);
        self::assertSame(['go-second-after-a-tie', 'declared'], [$games[0]->name, $games[0]->kind]);

        $register = $this->replay(
            static fn (string $route, array $body): MockResponse => self::notMigrated($route),
            $games[0],
        );

        $document = $register->toArray();
        self::assertSame(['measured' => 0, 'random' => 0, 'fixtures' => 0, 'declared' => 1], $document['games']);
        $lines = static fn (string $family): array => array_column($document['lines'][$family], 'occurrences', 'line');
        self::assertSame(2, $lines('setup_step')['roll_for_chooser']);
        self::assertSame(1, $lines('action')['go_second']);
        self::assertSame(0, $lines('action')['go_first']);
        self::assertSame(2, $lines('action')['keep_hand']);
    }

    public function test_the_declared_games_play_a_mulligan_for_each_seat(): void
    {
        $games = iterator_to_array((new ParityGames(\dirname(__DIR__, 5)))->declarations(), false);
        self::assertSame(['both-seats-mulligan', 'declared'], [$games[1]->name, $games[1]->kind]);

        $register = $this->replay(
            static fn (string $route, array $body): MockResponse => self::notMigrated($route),
            $games[1],
        );

        $lines = static fn (string $family): array => array_column(
            $register->toArray()['lines'][$family],
            'occurrences',
            'line',
        );
        self::assertSame(2, $lines('action')['use_mulligan']);
        self::assertSame(0, $lines('action')['keep_hand']);
        self::assertSame(2, $lines('setup_step')['mulligan_redraw']);
        self::assertSame(1, $lines('setup_step')['spend_legends']);
        self::assertSame(1, $lines('setup_step')['begin_first_turn']);
    }

    /**
     * `an-empty-deck-loses` (cyberpunk E11/3.3) reaches what no other game plays: seat 0 draws from an empty deck on
     * turn 69 (8.6.4.1), after overtime has begun with nobody at seven Gigs.
     */
    public function test_the_declared_games_lose_on_an_empty_deck(): void
    {
        $games = [];
        foreach ((new ParityGames(\dirname(__DIR__, 5)))->declarations() as $game) {
            $games[$game->name] = $game;
        }
        $game = $games['an-empty-deck-loses'];
        self::assertSame('declared', $game->kind);

        $register = $this->replay(
            static fn (string $route, array $body): MockResponse => self::notMigrated($route),
            $game,
        );

        $lines = static fn (string $family): array => array_column(
            $register->toArray()['lines'][$family],
            'occurrences',
            'line',
        );
        self::assertSame(69, $lines('turn_step')['draw']);
        self::assertSame(68, $lines('turn_step')['begin_turn']);
        self::assertSame(1, $lines('turn_step')['begin_overtime']);
        self::assertSame(68, $lines('action')['pass_turn']);
        self::assertSame(12, $lines('action')['roll_gig']);
    }

    /**
     * `a-reacted-attack` (cyberpunk E11/4.1) reaches what no measured game plays: the defender answers
     * `react_play_program` (Take Control, {Quick}) then `react_call_legend` (Kerry Eurodyne) at the React Step of an
     * attack, where `baseline` always ends the step at once.
     */
    public function test_the_declared_games_react_at_the_attack(): void
    {
        $games = [];
        foreach ((new ParityGames(\dirname(__DIR__, 5)))->declarations() as $game) {
            $games[$game->name] = $game;
        }

        $register = $this->replay(
            static fn (string $route, array $body): MockResponse => self::notMigrated($route),
            $games['a-reacted-attack'],
        );

        $lines = static fn (string $family): array => array_column(
            $register->toArray()['lines'][$family],
            'occurrences',
            'line',
        );
        self::assertSame(1, $lines('action')['react_play_program']);
        self::assertSame(1, $lines('action')['react_call_legend']);
        self::assertSame(1, $lines('action')['end_react_step']);
        self::assertSame(1, $lines('action')['choose_targets']);
        self::assertSame(3, $lines('request')['react']);
    }

    /**
     * The posed games (cyberpunk E11/4.1) meet the verbs whose only cards no list carries, each on its real card:
     * `choose` (misty-olszewski), `equip` (viktor-vektor-you-might-feel-a-little-pinch), `gain_power` (el-sombrero,
     * sasha-yakovleva) and `move` (panam-palmer-nomad-cavalry) — one occurrence each at the `resolve_instruction`
     * of the posed state, the game stopping at its first ask.
     */
    public function test_the_posed_games_count_the_verbs_no_list_plays(): void
    {
        $expected = [
            'posed-choose-misty' => 'choose',
            'posed-equip-viktor' => 'equip',
            'posed-gain-power-measured' => 'gain_power',
            'posed-gain-power-cost' => 'gain_power',
            'posed-move-panam' => 'move',
        ];
        $games = [];
        foreach ((new ParityGames(\dirname(__DIR__, 5)))->declarations() as $game) {
            $games[$game->name] = $game;
        }

        foreach ($expected as $name => $verb) {
            $register = $this->replay(
                static fn (string $route, array $body): MockResponse => self::notMigrated($route),
                $games[$name],
            );
            $document = $register->toArray();
            $verbs = array_column($document['lines']['verb'], 'occurrences', 'line');
            $steps = array_column($document['lines']['effect_step'], 'occurrences', 'line');
            self::assertSame(1, $verbs[$verb], $name);
            self::assertGreaterThanOrEqual(1, $steps['resolve_instruction'], $name);
        }
    }

    private function replay(\Closure $engine, ?ParityGame $game = null): ParityRegister
    {
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use ($engine) {
            if (str_ends_with($url, '/health')) {
                return new MockResponse(
                    '{"service":"engine","version":"0.1.0","contract":"1.0","games":{"cyberpunk_tcg":"1.0"}}',
                );
            }
            $body = json_decode((string) $options['body'], true, 512, \JSON_THROW_ON_ERROR);
            \assert(\is_array($body));

            return $engine(substr($url, \strlen('http://engine:8080/cyberpunk_tcg/')), $body);
        });
        $client = new NativeEngineClient($http);
        $register = new ParityRegister('1.0', '1.0');
        $harness = new ParityHarness(new ParityJudge($client, $client->health(1), $register), $register);
        $harness->play($game ?? $this->game());

        return $register;
    }

    /**
     * What `advance` on the state received gives, as PHP gives it: the fake Rust engine, the same referee. On a state
     * AT REST, `advance` returns `null` and the form is the one of fiche 4.1 — `{"step":null,"skipped":[],"state":…}`,
     * written by {@see ParityBodies::atRest()} from that `null`.
     *
     * @param array<string, mixed> $body
     */
    private function advanced(ParityGame $game, array $body): string
    {
        $state = GameStateVersion::read((string) $body['state']['version'], (array) $body['state']['payload']);
        $step = $game->referee->advance($state);
        if (null === $step) {
            return ParityBodies::atRest(ParityBodies::json($state->toArray()));
        }

        return ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray()));
    }

    private function game(): ParityGame
    {
        return (new ParityGames(\dirname(__DIR__, 5)))->fixture('cyberpunk-setup');
    }

    private static function notMigrated(string $route): MockResponse
    {
        return new MockResponse(sprintf(
            '{"contract":"1.0","content":"1.0","not_migrated":{"route":"%s","message":"pas encore"}}',
            $route,
        ), ['http_code' => 501]);
    }
}
