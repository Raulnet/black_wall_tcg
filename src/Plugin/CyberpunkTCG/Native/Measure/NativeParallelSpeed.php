<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeGameEngine;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The speed of the native engine asked for SEVERAL games at once (cyberpunk E13/3.1), over the games of
 * [`NativeGameSpeed`](NativeGameSpeed.php#ce-qui-est-compte), which asks them one at a time.
 *
 * <a id="ce-qui-est-compte"></a>
 * **The pass is timed as a whole**: from the first request to the last answer decoded, `$parallel` requests open at
 * once. Its `phpNs` is therefore the time that went by, and its games per second a throughput. The two durations the
 * service announces stay those of each game on its own thread, added up: they overlap, so their sum is longer than the
 * pass. Each game is then checked as `NativeGameSpeed` checks it, once the clock has stopped.
 *
 * <a id="un-seul-processus"></a>
 * **The client is one PHP process**: while it decodes an answer it sends nothing and reads nothing. Past the number of
 * games it can decode in a second, the throughput measured is its own, no longer the service's.
 *
 * It speaks to the service through this plugin's client and not through the Core contract, which asks one question at
 * a time. Its HTTP client is its own (`config/services.yaml`): the framework's opens at most six connections to one
 * host.
 */
final readonly class NativeParallelSpeed
{
    private CyberpunkNativeGameEngine $engine;

    public function __construct(HttpClientInterface $http, private NativeGamePlayer $player)
    {
        $this->engine = new CyberpunkNativeGameEngine(new NativeEngineClient($http));
    }

    /**
     * @param list<MeasuredPair> $pairs
     * @param string             $report the tracked report, its text
     *
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it did not play a game, played another one, or announced no duration
     */
    public function pass(array $pairs, string $report, int $parallel, bool $fingerprint): NativeSpeedPass
    {
        $requests = array_map(
            static fn (MeasuredPair $pair): array => NativeGamePlayer::request($pair, $fingerprint),
            $pairs,
        );
        $started = hrtime(true);
        $answers = iterator_to_array($this->engine->askAll(NativeGameRoute::Play, $requests, $parallel));
        $php = hrtime(true) - $started;

        $engine = $service = $facts = 0;
        foreach ($pairs as $index => $pair) {
            $played = NativeGamePlayer::served($pair, NativeGameRoute::Play, $answers[$index]);
            $engine += NativeSpeedCheck::announced($pair, $played->timings, 'engine');
            $service += NativeSpeedCheck::announced($pair, $played->timings, 'service');
            $facts += \count((array) ($played->payload['facts'] ?? []));
            if ($fingerprint) {
                NativeSpeedCheck::fingerprint($pair, (string) ($played->payload['fingerprint'] ?? ''), $report);
                continue;
            }
            $unrecorded = NativeSpeedCheck::unrecorded($pair, $played->payload);
            NativeSpeedCheck::witness($pair, $this->player->play($pair)->payload, $unrecorded, $report);
        }

        return new NativeSpeedPass(\count($pairs), $engine, $service, $php, $facts);
    }
}
