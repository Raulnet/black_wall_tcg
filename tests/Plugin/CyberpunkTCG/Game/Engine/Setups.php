<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;

/**
 * Plays a setup through the loop of the engine the way a caller does: settle, answer the seat asked with the next
 * identifier of the list, settle again — until the setup is over, the first turn begun (8.2.1), and before the first
 * step of its Start Phase (E8/2.6). Nothing is cached in a static (`NoStaticDataTest`).
 */
final class Setups
{
    public static function origin(
        string $first,
        string $second,
        ?int $seed,
        ?TrackedPrintedCorpus $corpus = null,
    ): GameState {
        $reader = new GameDeckReader($corpus ?? Corpus::tracked());

        return GameOrigin::of($reader->read(Corpus::list($first)), $reader->read(Corpus::list($second)), $seed);
    }

    /**
     * @param list<string> $answers the action identifiers, in the order the requests come
     *
     * @return array{state: GameState, log: FactLog, steps: list<StepTaken>, asked: list<string>,
     *     states: list<GameState>}
     */
    public static function play(Referee $referee, GameState $origin, array $answers): array
    {
        $log = new FactLog($origin);
        $steps = [];
        $asked = [];
        $states = [$origin];
        $state = $origin;
        while (true) {
            while (0 === $state->turn && null !== $step = $referee->advance($state)) {
                $steps[] = $step;
                $states[] = $state = $step->state;
            }
            $offer = LegalActions::offer($state);
            if (null === $offer || $state->turn > 0) {
                break;
            }
            $asked[] = $offer->request->kind->value . '@' . $offer->request->seat;
            $answer = $referee->answer($state, $offer->request->seat, array_shift($answers) ?? 'none');
            if (!$answer->fact instanceof Fact) {
                throw new \LogicException((string) $answer->verdict->reason);
            }
            $log = $log->append($answer->fact);
            $states[] = $state = $answer->state;
        }

        return ['state' => $state, 'log' => $log, 'steps' => $steps, 'asked' => $asked, 'states' => $states];
    }

    public static function json(GameState $state): string
    {
        return (string) json_encode($state->toArray());
    }
}
