<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The SPEED of the engine, one pass over the origins given — cyberpunk E8/5.3, the baseline a native engine is
 * compared against (ADR 0709, ADR 0725). Pure: no database, no network; only the clock, which is why nothing it
 * returns ever enters the tracked report.
 *
 * <a id="ce-qui-est-compte"></a>
 * **Three things are timed, each alone**, from the same origin, `baseline` answering every request:
 * 1. **the setup only** — from the origin to the start of turn 1 (the arrival of the palier A);
 * 2. **the whole game** — from the origin to its result, once: the engine's steps, its offers, the policy's answers
 *    and the fact log, and nothing of the measure — no trace, no fingerprint, no JSON, no state read back;
 * 3. **the replay** — the facts of that game replayed from the origin (`FactLog::replay()`).
 *
 * The replayed end must be the played end to the byte, checked outside the clock: a pass that times a wrong engine
 * throws. The bound is the measure's ([`GameMeasure`](GameMeasure.php#la-borne)).
 */
final readonly class EngineSpeed
{
    public function __construct(
        private CharacteristicsReader $cards,
        private ?Abilities $abilities = null,
        private int $maxTurns = GameMeasure::MAX_TURNS,
    ) {
    }

    /** @param list<GameState> $origins */
    public function pass(array $origins): SpeedPass
    {
        $setup = $game = $replay = $facts = $steps = 0;
        foreach ($origins as $origin) {
            $started = hrtime(true);
            $this->play($origin, true);
            $setUp = hrtime(true);
            $played = $this->play($origin, false);
            $ended = hrtime(true);
            $replayed = $played['log']->replay($this->referee($origin));
            $replayedAt = hrtime(true);
            if (self::json($replayed->toArray()) !== self::json($played['state']->toArray())) {
                throw new \LogicException(sprintf('Seed %d: the facts do not replay.', (int) $origin->seed));
            }
            $setup += $setUp - $started;
            $game += $ended - $setUp;
            $replay += $replayedAt - $ended;
            $facts += $played['log']->count();
            $steps += $played['steps'];
        }

        return new SpeedPass(count($origins), $setup, $game, $replay, $facts, $steps);
    }

    /** @return array{state: GameState, log: FactLog, steps: int} */
    private function play(GameState $origin, bool $setupOnly): array
    {
        $referee = $this->referee($origin);
        $played = ['state' => $origin, 'log' => new FactLog($origin), 'steps' => 0];
        while (!$played['state']->result instanceof GameResult && !($setupOnly && $played['state']->turn > 0)) {
            $state = $played['state'];
            if ($state->turn > $this->maxTurns) {
                throw new \LogicException(sprintf('Seed %d: no end after %d turns.', $origin->seed, $this->maxTurns));
            }
            $step = $referee->advance($state);
            if (null !== $step) {
                $played['state'] = $step->state;
                ++$played['steps'];
                continue;
            }
            $offer = $referee->offer($state)
                ?? throw new \LogicException(sprintf('Seed %d: nothing asked, no step, no end.', (int) $origin->seed));
            $answer = $referee->answer(
                $state,
                $offer->request->seat,
                CpuBehaviour::Baseline->profile()->answer($offer)->actionId,
            );
            $played['log'] = $played['log']->append($answer->fact ?? throw new \LogicException(sprintf(
                'Seed %d: baseline answered off its offer: %s',
                (int) $origin->seed,
                (string) $answer->verdict->reason,
            )));
            $played['state'] = $answer->state;
        }

        return $played;
    }

    private function referee(GameState $origin): Referee
    {
        return Referee::for($origin, null, $this->cards, $this->abilities);
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
