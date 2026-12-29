<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Core\Simulation\Service\NativeGameEngineService;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeGameEngine;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The native engine of Cyberpunk TCG behind the Core contract — cyberpunk E11/4.3: what it sends on each route, what it
 * makes of each status of `native/core/CONTRACT.md`, and that a service absent or out of contract is « unavailable »,
 * never an answer.
 */
final class CyberpunkNativeGameEngineTest extends KernelTestCase
{
    public function test_the_container_gives_this_game_its_engine_and_no_other_game(): void
    {
        $engines = self::getContainer()->get(NativeGameEngineService::class);
        self::assertInstanceOf(NativeGameEngineService::class, $engines);

        self::assertTrue($engines->supports((new Game())->setSlug('cyberpunk_tcg')));
        self::assertFalse($engines->supports((new Game())->setSlug('magic')));
    }

    #[DataProvider('routes')]
    public function test_each_route_is_posted_under_the_envelope(NativeGameRoute $route, string $path): void
    {
        $sent = [];
        $engine = self::engine(static function (string $method, string $url, array $options) use (&$sent) {
            $sent = [$method, $url, $options['body']];

            return new MockResponse('{"contract":"1.4","content":"3.1","result":{}}');
        });

        $engine->ask($route, ['seed' => 7, 'decks' => []]);

        self::assertSame(
            ['POST', 'http://engine:8080/cyberpunk_tcg/' . $path,
                '{"contract":"1.4","content":"3.1","seed":7,"decks":[]}'],
            $sent,
        );
    }

    /** @return iterable<string, array{NativeGameRoute, string}> */
    public static function routes(): iterable
    {
        yield 'advance' => [NativeGameRoute::Advance, 'advance'];
        yield 'answer' => [NativeGameRoute::Answer, 'answer'];
        yield 'legal-actions' => [NativeGameRoute::LegalActions, 'legal-actions'];
        yield 'play' => [NativeGameRoute::Play, 'play'];
        yield 'origin' => [NativeGameRoute::Origin, 'origin'];
        yield 'decide' => [NativeGameRoute::Decide, 'decide'];
        yield 'view' => [NativeGameRoute::View, 'view'];
        yield 'step' => [NativeGameRoute::Step, 'step'];
        yield 'journal' => [NativeGameRoute::Journal, 'journal'];
        yield 'concede' => [NativeGameRoute::Concede, 'concede'];
    }

    #[DataProvider('statuses')]
    public function test_each_status_is_its_outcome(int $status, string $key, NativeGameOutcome $outcome): void
    {
        $answer = self::engine(new MockResponse(
            sprintf('{"contract":"1.4","content":"3.1","%s":{"message":"mot pour mot","rule":null}}', $key),
            ['http_code' => $status],
        ))->ask(NativeGameRoute::Play, []);

        self::assertSame($outcome, $answer->outcome);
        self::assertSame(['message' => 'mot pour mot', 'rule' => null], $answer->payload);
    }

    /** @return iterable<string, array{int, string, NativeGameOutcome}> */
    public static function statuses(): iterable
    {
        yield '200' => [200, 'result', NativeGameOutcome::Served];
        yield '422' => [422, 'refusal', NativeGameOutcome::Refused];
        yield '501' => [501, 'not_migrated', NativeGameOutcome::NotMigrated];
        yield '400' => [400, 'error', NativeGameOutcome::Rejected];
        yield '500' => [500, 'error', NativeGameOutcome::Failed];
    }

    /**
     * The lines of a stream cut anywhere, and the status its last line would have had alone.
     */
    #[DataProvider('statuses')]
    public function test_a_stream_tells_its_progress_then_is_the_same_answer(
        int $status,
        string $key,
        NativeGameOutcome $outcome,
    ): void {
        $envelope = '{"contract":"1.4","content":"3.1",';
        $last = 500 === $status
            ? '{"contract":"1.4","error":{"code":"engine_failure","message":"mot pour mot"}}'
            : $envelope . '"' . $key . '":{"message":"mot pour mot"}}';
        $lines = $envelope . "\"progress\":{\"done\":0,\"total\":104}}\n"
            . $envelope . "\"progress\":{\"done\":12,\"total\":104}}\n" . $last . "\n";
        foreach ([1, 40, 10_000] as $size) {
            $sent = null;
            $told = [];
            $engine = self::engine(static function (string $m, string $u, array $options) use (&$sent, $lines, $size) {
                $sent = $options['body'];

                return new MockResponse(str_split($lines, $size));
            });
            $answer = $engine->askWithin(NativeGameRoute::Campaign, ['seed' => 7], 5, new CampaignProgress(
                3,
                static function (int $done, int $total) use (&$told): void {
                    $told[] = [$done, $total];
                },
            ));

            self::assertSame('{"contract":"1.4","content":"3.1","seed":7,"progressEvery":3}', $sent);
            self::assertSame([[0, 104], [12, 104]], $told);
            self::assertSame([$outcome, 'mot pour mot'], [$answer->outcome, $answer->payload['message']]);
        }
    }

    /** Cyberpunk E17/2.7 — an engine that does not say its memory is read all the same. */
    #[DataProvider('memories')]
    public function test_the_memory_of_the_engine_is_carried_beside_the_answer(string $key, ?int $memory): void
    {
        $line = '{"contract":"1.5","content":"3.1",' . $key . '"result":{"games":4}}';
        $progress = new CampaignProgress(1, static fn () => null);
        foreach ([null, $progress] as $asked) {
            $answer = self::engine(new MockResponse($line . (null === $asked ? '' : "\n")))
                ->askWithin(NativeGameRoute::Campaign, [], 5, $asked);

            self::assertSame($memory, $answer->peakMemory);
            self::assertSame([NativeGameOutcome::Served, ['games' => 4]], [$answer->outcome, $answer->payload]);
        }
    }

    /** @return iterable<string, array{string, int|null}> */
    public static function memories(): iterable
    {
        yield 'said' => ['"peakMemory":65536,', 65_536];
        yield 'not said' => ['', null];
    }

    public function test_a_request_refused_before_it_plays_is_no_stream(): void
    {
        $refused = new MockResponse(
            '{"contract":"1.4","content":"3.1","refusal":{"message":"liste refusée"}}',
            ['http_code' => 422],
        );
        $answer = self::engine($refused)->askWithin(NativeGameRoute::Campaign, [], 5, new CampaignProgress(
            1,
            static fn () => self::fail('Nothing was played.'),
        ));

        self::assertSame(NativeGameOutcome::Refused, $answer->outcome);
    }

    public function test_a_stream_cut_before_its_answer_is_unavailable(): void
    {
        $cut = new MockResponse((static function (): \Generator {
            yield '{"contract":"1.4","content":"3.1","progress":{"done":1,"total":104}}' . "\n";
            throw new TransportException('Connection reset');
        })());

        $this->expectException(NativeGameEngineUnavailable::class);
        $this->expectExceptionMessage('Connection reset');
        self::engine($cut)->askWithin(NativeGameRoute::Campaign, [], 5, new CampaignProgress(1, static fn () => null));
    }

    /** @param array<string, int> $timings */
    #[DataProvider('timings')]
    public function test_the_durations_announced_are_carried_beside_the_answer(?string $header, array $timings): void
    {
        $answer = self::engine(new MockResponse(
            '{"contract":"1.4","content":"3.1","result":{"seed":7}}',
            ['response_headers' => null === $header ? [] : ['Server-Timing' => $header]],
        ))->ask(NativeGameRoute::Play, []);

        self::assertSame($timings, $answer->timings);
        self::assertSame(['seed' => 7], $answer->payload);
    }

    /** @return iterable<string, array{string|null, array<string, int>}> */
    public static function timings(): iterable
    {
        yield 'none' => [null, []];
        yield 'the service' => ['service;dur=15.000021', ['service' => 15_000_021]];
        yield 'both' => ['engine;dur=4.213, service;dur=15', ['engine' => 4_213_000, 'service' => 15_000_000]];
        yield 'one unreadable' => ['engine;dur=vite, service;dur=15', ['service' => 15_000_000]];
    }

    public function test_a_service_that_does_not_answer_is_unavailable_and_says_how_to_start_it(): void
    {
        $engine = self::engine(static fn (): never => throw new TransportException('Connection refused'));

        $this->expectException(NativeGameEngineUnavailable::class);
        $this->expectExceptionMessage('ne répond pas à http://engine:8080 (Connection refused). Démarrez-le par');
        $engine->ask(NativeGameRoute::Play, []);
    }

    #[DataProvider('outOfContract')]
    public function test_an_answer_out_of_contract_is_unavailable(int $status, string $body): void
    {
        $engine = self::engine(new MockResponse($body, ['http_code' => $status]));

        $this->expectException(NativeGameEngineUnavailable::class);
        $this->expectExceptionMessage(sprintf('hors contrat : /cyberpunk_tcg/play rend %d, %s', $status, $body));
        $engine->ask(NativeGameRoute::Play, []);
    }

    /** @return iterable<string, array{int, string}> */
    public static function outOfContract(): iterable
    {
        yield 'no engine for this game' => [404, '{"contract":"1.4","error":{"code":"no_engine","message":"…"}}'];
        yield 'a body that is not JSON' => [200, '<html>'];
        yield 'a 200 without its result' => [200, '{"contract":"1.4","content":"3.1"}'];
    }

    /** Two at a time out of four: a third is sent once one is answered, whatever the status, each under its own key. */
    public function test_several_questions_are_open_at_once_and_each_answer_keeps_its_key(): void
    {
        $sent = [];
        $statuses = [200, 422, 500, 200];
        $engine = self::engine(static function (string $method, string $url, array $options) use (&$sent, $statuses) {
            $seed = json_decode((string) $options['body'], true, flags: \JSON_THROW_ON_ERROR)['seed'];
            $sent[] = $seed;
            $key = [200 => 'result', 422 => 'refusal', 500 => 'error'][$statuses[$seed]];

            return new MockResponse(
                sprintf('{"contract":"1.4","content":"3.1","%s":{"seed":%d}}', $key, $seed),
                ['http_code' => $statuses[$seed]],
            );
        });

        $seen = [];
        $requests = array_map(static fn (int $seed): array => ['seed' => $seed], range(0, 3));
        foreach ($engine->askAll(NativeGameRoute::Play, $requests, 2) as $index => $answer) {
            $seen[$index] = [$answer->outcome, $answer->payload['seed'], \count($sent)];
        }
        ksort($seen);

        self::assertSame([
            [NativeGameOutcome::Served, 0, 2],
            [NativeGameOutcome::Refused, 1, 3],
            [NativeGameOutcome::Failed, 2, 4],
            [NativeGameOutcome::Served, 3, 4],
        ], $seen);
    }

    public function test_several_questions_to_a_service_that_does_not_answer_are_unavailable(): void
    {
        $engine = self::engine(new MockResponse('', ['error' => 'Connection reset']));

        $this->expectException(NativeGameEngineUnavailable::class);
        $this->expectExceptionMessage('ne répond pas à http://engine:8080 (Connection reset)');
        iterator_to_array($engine->askAll(NativeGameRoute::Play, [[]], 2));
    }

    private static function engine(\Closure|MockResponse $service): CyberpunkNativeGameEngine
    {
        return new CyberpunkNativeGameEngine(new NativeEngineClient(new MockHttpClient($service)));
    }
}
