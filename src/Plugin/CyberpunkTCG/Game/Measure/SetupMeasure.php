<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;

/**
 * Plays ONE setup through the loop of the engine and measures it — cyberpunk E8/5.1. Pure: no database, no network.
 *
 * <a id="le-rejeu"></a>
 * **The replay to the byte is checked three ways**, and any difference is a `failure`, never a number:
 * 1. the setup is played twice from the same origin — the second time with every state written to JSON and read back
 *    by `GameStateVersion::read()` before the next step, the way the routes resume from the last snapshot —, and both
 *    traces must be the same bytes;
 * 2. the facts replay from the origin (`FactLog::replay()`) to the same arrival, carried on to rest — since E8/2.6 a
 *    replay settles into the Start Phase of turn 1, which the arrival does once its steps are taken;
 * 3. the arrival read back from its JSON is the same arrival.
 *
 * One step per `Referee::advance()`, one answer per request, as `/advance` and `/action` take them (fiche 4.2). **It
 * stops when the setup is over** — the first turn begun (8.2.1) —, before the first step of the Start Phase (E8/2.6):
 * this is the measure of the palier A, and its report does not move with the turn.
 */
final class SetupMeasure
{
    private const int GUARD = 64;

    public function measure(string $first, string $second, GameState $origin, SetupPlan $plan): SetupRun
    {
        $played = $this->play($origin, $plan, false);
        $again = $this->play(self::reread($origin), $plan, true);
        $arrival = $played['state'];
        $failure = match (true) {
            self::json($played['trace']) !== self::json($again['trace']) => 'the trace resumed from JSON differs',
            self::json($played['log']->replay(Referee::for($origin))->toArray())
                !== self::json(Referee::for($origin)->settle($arrival)->state->toArray())
                => 'the facts do not replay to the arrival',
            self::json(self::reread($arrival)->toArray()) !== self::json($arrival->toArray())
                => 'the arrival does not read back to the byte',
            default => null,
        };
        $states = array_column($played['trace'], 'state');

        return new SetupRun(
            $first,
            $second,
            (int) $origin->seed,
            $plan->name,
            $played['steps'],
            $played['throws'],
            $played['requests'],
            $played['log']->count(),
            $arrival->randomDraws,
            count($states),
            strlen(self::json($origin->toArray())),
            strlen(self::json($arrival->toArray())),
            strlen(self::json(array_map(static fn (Fact $fact): array => $fact->toArray(), $played['log']->facts))),
            array_sum(array_map(static fn (array $state): int => strlen(self::json($state)), $states)),
            hash('sha256', self::json($played['trace'])),
            $failure,
        );
    }

    /**
     * @return array{state: GameState, log: FactLog, trace: list<array<string, mixed>>, steps: int, throws: int,
     *     requests: int}
     */
    private function play(GameState $origin, SetupPlan $plan, bool $reread): array
    {
        $referee = Referee::for($origin);
        $played = ['state' => $origin, 'log' => new FactLog($origin), 'trace' => [['state' => $origin->toArray()]],
            'steps' => 0, 'throws' => 0, 'requests' => 0];
        for ($guard = 0; $guard < self::GUARD; ++$guard) {
            $state = $played['state'];
            if ($state->turn > 0) {
                return $played;
            }
            $step = $referee->advance($state);
            if (null !== $step) {
                ++$played['steps'];
                $played['throws'] += SetupStep::RollForChooser === $step->step ? 1 : 0;
                $played['trace'][] = ['step' => $step->toArray(), 'state' => $step->state->toArray()];
                $played['state'] = $reread ? self::reread($step->state) : $step->state;
                continue;
            }
            $offer = LegalActions::offer($state);
            if (null === $offer) {
                return $played;
            }
            $answer = $referee->answer($state, $offer->request->seat, $plan->answer($offer, $played['requests']++));
            if (!$answer->fact instanceof Fact) {
                throw new \LogicException(sprintf(
                    'The plan "%s" was refused: %s',
                    $plan->name,
                    $answer->verdict->reason,
                ));
            }
            $played['log'] = $played['log']->append($answer->fact);
            $played['trace'][] = ['fact' => $answer->fact->toArray(), 'state' => $answer->state->toArray()];
            $played['state'] = $reread ? self::reread($answer->state) : $answer->state;
        }

        throw new \LogicException(sprintf('The setup did not come to rest in %d steps.', self::GUARD));
    }

    private static function reread(GameState $state): GameState
    {
        $payload = json_decode(self::json($state->toArray()), true, flags: \JSON_THROW_ON_ERROR);
        \assert(is_array($payload));

        return GameStateVersion::read(GameStateVersion::CURRENT, $payload);
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
