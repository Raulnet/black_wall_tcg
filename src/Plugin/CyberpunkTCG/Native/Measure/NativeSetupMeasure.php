<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameRoute;

/**
 * Plays the setups of ONE pair on the native engine and measures them (cyberpunk E12/4.5), as
 * [`SetupMeasure`](../../Game/Measure/SetupMeasure.php#le-rejeu) measures the PHP ones: from the state `origin` gives,
 * every imposed step taken by `advance` and every request answered by `answer`, until the first turn has begun — before
 * the first step of its Start Phase. The PHP engine plays nothing here.
 *
 * <a id="le-rejeu"></a>
 * **The replay to the byte**, any difference a `failure` with the words of the PHP measure. The state travels as JSON
 * between two requests, so the setup measured IS the one resumed from its snapshots, and it is held to:
 *
 * 1. a second trace of the same setup. For `baseline`, the one `play` records without ever leaving its memory, the
 *    opening of the whole game; no route plays a scripted plan in one go, so its trace is the one its own facts give
 *    when they are answered again from the origin. The PHP measure checks the two apart, `play` then `replay()`;
 * 2. what the engine writes back: an `advance` with no step due returns the state it was sent. Asked at every request,
 *    and at the rest that follows the arrival, it must return it to the byte.
 */
final readonly class NativeSetupMeasure
{
    private const int GUARD = 64;

    public function __construct(private NativeGamePlayer $player)
    {
    }

    /**
     * `baseline` first, then the eight scripted plans.
     *
     * @return non-empty-list<NativeSetupRun>
     *
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it answered without playing the setup
     */
    public function measure(MeasuredPair $pair): array
    {
        $origin = $this->player->ask($pair, NativeGameRoute::Origin, [
            'decks' => NativeGamePlayer::decks($pair),
            'seed' => $pair->seed,
            'declared' => null,
        ])->payload['state'];
        $game = $this->player->play($pair, trace: true)->payload;
        $runs = [$this->run($pair, $origin, NativeSetupPlan::baseline($game['facts']), self::opening($game))];
        foreach (NativeSetupPlan::all() as $plan) {
            $runs[] = $this->run($pair, $origin, $plan, null);
        }

        return $runs;
    }

    /**
     * @param array{version: string, payload: array<string, mixed>} $origin
     * @param list<array<string, mixed>>|null                       $witness the same setup played otherwise
     */
    private function run(MeasuredPair $pair, array $origin, NativeSetupPlan $plan, ?array $witness): NativeSetupRun
    {
        $played = $this->play($pair, $origin, $plan->answers);
        $witness ??= $this->play($pair, $origin, array_column($played['facts'], 'actionId'))['trace'];
        $arrival = $played['state']['payload'];
        $trace = self::json($played['trace']);
        $failure = match (true) {
            $trace !== self::json($witness) => 'the trace resumed from JSON differs',
            !$played['stable'] || !$this->settles($pair, $played['state'])
                => 'the arrival does not read back to the byte',
            default => null,
        };
        $states = array_column($played['trace'], 'state');

        return new NativeSetupRun(
            $pair->first,
            $pair->second,
            $pair->seed,
            $plan->name,
            $played['steps'],
            $played['throws'],
            $played['requests'],
            \count($played['facts']),
            $arrival['randomDraws'],
            \count($states),
            \strlen(self::json($origin['payload'])),
            \strlen(self::json($arrival)),
            \strlen(self::json($played['facts'])),
            array_sum(array_map(static fn (array $state): int => \strlen(self::json($state)), $states)),
            hash('sha256', $trace),
            $failure,
        );
    }

    /**
     * @param array{version: string, payload: array<string, mixed>} $state   the origin
     * @param list<string>                                          $answers in the order of the requests
     *
     * @return array{state: array{version: string, payload: array<string, mixed>}, trace: list<array<string, mixed>>,
     *     facts: list<array<string, mixed>>, steps: int, throws: int, requests: int, stable: bool}
     */
    private function play(MeasuredPair $pair, array $state, array $answers): array
    {
        $played = ['state' => $state, 'trace' => [['state' => $state['payload']]], 'facts' => [], 'steps' => 0,
            'throws' => 0, 'requests' => 0, 'stable' => true];
        for ($guard = 0; $guard < self::GUARD; ++$guard) {
            $state = $played['state'];
            if ($state['payload']['turn'] > 0) {
                return $played;
            }
            $moved = $this->advance($pair, $state);
            if (null !== $moved['step']) {
                ++$played['steps'];
                $played['throws'] += 'roll_for_chooser' === $moved['step']['step'] ? 1 : 0;
                $played['trace'][] = ['step' => $moved['step'], 'state' => $moved['state']['payload']];
                $played['state'] = $moved['state'];
                continue;
            }
            $played['stable'] = $played['stable'] && self::json($moved['state']) === self::json($state);
            $answer = $this->player->ask($pair, NativeGameRoute::Answer, ['state' => $state, 'declared' => null,
                'seat' => $state['payload']['request']['seat'],
                'action' => $answers[$played['requests']] ?? throw self::unanswered($pair)])->payload;
            ++$played['requests'];
            $played['facts'][] = $answer['fact'];
            $played['trace'][] = ['fact' => $answer['fact'], 'state' => $answer['state']['payload']];
            $played['state'] = $answer['state'];
        }

        throw new NativeGameFailed(sprintf(
            '%s : la mise en place n\'est pas finie après %d pas.',
            $pair->name(),
            self::GUARD,
        ));
    }

    /**
     * The arrival carried on to rest: the engine returns that rest to the byte.
     *
     * @param array{version: string, payload: array<string, mixed>} $state
     */
    private function settles(MeasuredPair $pair, array $state): bool
    {
        for ($guard = 0; $guard < self::GUARD; ++$guard) {
            $moved = $this->advance($pair, $state);
            if (null === $moved['step']) {
                return self::json($moved['state']) === self::json($state);
            }
            $state = $moved['state'];
        }

        return false;
    }

    /**
     * @param array{version: string, payload: array<string, mixed>} $state
     *
     * @return array<string, mixed>
     */
    private function advance(MeasuredPair $pair, array $state): array
    {
        return $this->player->ask($pair, NativeGameRoute::Advance, ['state' => $state, 'declared' => null])->payload;
    }

    /**
     * What a whole game played in one go did until its first turn had begun, as {@see play()} traces it.
     *
     * @param array<string, mixed> $game the `result` of `play`, its trace asked
     *
     * @return list<array<string, mixed>>
     */
    private static function opening(array $game): array
    {
        $trace = [['state' => $game['origin']['payload']]];
        foreach ($game['trace'] as $entry) {
            $trace[] = $entry;
            if ($entry['state']['turn'] > 0) {
                break;
            }
        }

        return $trace;
    }

    private static function unanswered(MeasuredPair $pair): NativeGameFailed
    {
        return new NativeGameFailed($pair->name() . ' : la mise en place demande plus que ses trois réponses.');
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
