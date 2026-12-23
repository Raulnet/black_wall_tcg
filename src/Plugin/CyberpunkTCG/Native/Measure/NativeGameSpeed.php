<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;

/**
 * The SPEED of the native engine, one pass over the games of the measure (cyberpunk E11/4.4) — the counterpart of
 * [`EngineSpeed`](../../Game/Measure/EngineSpeed.php#ce-qui-est-compte), on the same pairs and seeds. The PHP engine
 * plays nothing here.
 *
 * <a id="ce-qui-est-compte"></a>
 * **Each game is asked once, to `play`, without its trace; three durations, each containing the one before**:
 *
 * 1. **the engine alone** — announced by the service (`Server-Timing: engine`, `native/core/CONTRACT.md#durees`): from
 *    the origin to the result, the steps, the offers, the answers of `baseline` and the facts, the fingerprint taken
 *    out. **It is the only one to compare with the « whole game » of `EngineSpeed`**, which counts the same thing;
 * 2. **the service alone** — announced too (`service`): the body read and decoded, the lists read, the origin built,
 *    the game, its fingerprint (every state written as JSON and hashed) unless it is refused, the answer written;
 * 3. **the game as PHP sees it** — timed here around the call of the Core contract: the request encoded, the network
 *    both ways, the answer read and decoded. It is what a simulation launched from PHP waits for.
 *
 * <a id="le-controle"></a>
 * **A pass that times a wrong engine throws**: outside the clock, the fingerprint of each game must be the one the
 * tracked report publishes for its pair (`document/engine/measure.md`, its first twelve characters), the report the
 * PHP engine writes and `cyberpunk:game:measure --check` guards.
 *
 * <a id="sans-empreinte"></a>
 * **Without the fingerprint** ({@see passUnrecorded()}, cyberpunk E13/1.2), a game carries no proof of itself: once the
 * whole pass is timed, each game is asked again WITH its fingerprint, which is checked as above, and must have the same
 * origin, facts and end. Those second games are in no duration.
 */
final readonly class NativeGameSpeed
{
    public function __construct(private NativeGamePlayer $player)
    {
    }

    /**
     * @param list<MeasuredPair> $pairs
     * @param string             $report the tracked report, its text
     *
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it did not play a game, played another one, or announced no duration
     */
    public function pass(array $pairs, string $report): NativeSpeedPass
    {
        return $this->timed($pairs, true, static function (MeasuredPair $pair, array $game) use ($report): void {
            NativeSpeedCheck::fingerprint($pair, (string) ($game['fingerprint'] ?? ''), $report);
        });
    }

    /**
     * The same pass, every game asked without its fingerprint ([how it is checked](#sans-empreinte)).
     *
     * @param list<MeasuredPair> $pairs
     * @param string             $report the tracked report, its text
     *
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it did not play a game, played another one, or announced no duration
     */
    public function passUnrecorded(array $pairs, string $report): NativeSpeedPass
    {
        $games = [];
        $pass = $this->timed($pairs, false, static function (MeasuredPair $pair, array $game) use (&$games): void {
            $games[] = NativeSpeedCheck::unrecorded($pair, $game);
        });
        foreach ($pairs as $index => $pair) {
            NativeSpeedCheck::witness($pair, $this->player->play($pair)->payload, $games[$index], $report);
        }

        return $pass;
    }

    /**
     * @param list<MeasuredPair>                           $pairs
     * @param \Closure(MeasuredPair, array<string, mixed>): void $check what a game played must be, outside the clock
     */
    private function timed(array $pairs, bool $fingerprint, \Closure $check): NativeSpeedPass
    {
        $engine = $service = $php = $facts = 0;
        foreach ($pairs as $pair) {
            $started = hrtime(true);
            $played = $this->player->play($pair, $fingerprint);
            $php += hrtime(true) - $started;
            $engine += NativeSpeedCheck::announced($pair, $played->timings, 'engine');
            $service += NativeSpeedCheck::announced($pair, $played->timings, 'service');
            $check($pair, $played->payload);
            $facts += \count((array) ($played->payload['facts'] ?? []));
        }

        return new NativeSpeedPass(\count($pairs), $engine, $service, $php, $facts);
    }
}
