<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Core\Simulation\Service\NativeGameEngineService;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Measure\GameRun;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;

/**
 * Plays ONE game of the measure on the native engine, through the Core contract, and measures it as
 * [`GameMeasure`](../../Game/Measure/GameMeasure.php#le-rejeu) measures the PHP one (cyberpunk E11/4.3). **The PHP
 * engine plays nothing here**: it neither advances, nor answers, nor replays — PHP sends, counts and compares.
 *
 * <a id="le-rejeu"></a>
 * **The game is played by `play`, then replayed by `advance` and `answer`.** `play` gives the origin, the facts, the
 * end and the fingerprint; the replay starts from that origin, takes every imposed step and answers with those facts,
 * its state travelling as JSON at each request. It gives what `play` does not carry — the steps and what they
 * revealed, the effects skipped, the attacks in Lag ({@see NativeGameTally}) — and the three checks of the measure,
 * any difference a `failure` with the words of `GameMeasure`:
 *
 * 1. the fingerprint of the replay, hashed here entry by entry, is the one `play` announced: the game resumed from
 *    JSON before every move is the same game;
 * 2. the facts replayed from the origin lead to the same end, to the byte;
 * 3. the end read by the PHP state contract (`GameStateVersion::read()`) is written back to the byte.
 *
 * One thing differs from the PHP measure: there `baseline` answers a second time, here the replay follows the facts.
 */
final readonly class NativeGameMeasure
{
    private Game $game;

    public function __construct(private NativeGameEngineService $engines)
    {
        $this->game = (new Game())->setName(CyberpunkGame::NAME)->setSlug(CyberpunkGame::SLUG);
    }

    /**
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it answered without playing the game
     */
    public function measure(MeasuredPair $pair): GameRun
    {
        $played = $this->ask($pair, NativeGameRoute::Play, [
            'decks' => [
                ['name' => $pair->first, 'list' => $pair->firstList],
                ['name' => $pair->second, 'list' => $pair->secondList],
            ],
            'seed' => $pair->seed,
            'behaviours' => [CpuBehaviour::Baseline->value, CpuBehaviour::Baseline->value],
            'trace' => false,
        ]);
        $tally = new NativeGameTally();
        $replayed = $this->replay($pair, $played['origin'], $played['facts'], $tally);
        $end = GameStateVersion::read($played['end']['version'], $played['end']['payload']);
        $endJson = self::json($played['end']['payload']);
        $failure = match (true) {
            $replayed['fingerprint'] !== $played['fingerprint'] => 'the game resumed from JSON differs',
            $replayed['end'] !== $endJson => 'the facts do not replay to the end',
            self::json($end->toArray()) !== $endJson => 'the end does not read back to the byte',
            default => null,
        };
        $result = $end->result ?? throw new NativeGameFailed($pair->name() . ' : la partie rendue n\'est pas finie.');

        return new GameRun(
            $pair->first,
            $pair->second,
            $pair->seed,
            $result->winner,
            $result->cause->value,
            $end->turn,
            $end->firstPlayer,
            $tally->steps,
            $tally->actions,
            \count($played['facts']),
            $tally->stolen,
            $tally->skipped(),
            $tally->executed,
            \strlen($endJson),
            \strlen(self::json($played['facts'])),
            $played['fingerprint'],
            $failure,
            $tally->touched,
            $tally->replaced,
            $tally->lagged,
        );
    }

    /**
     * Every imposed step taken and every fact answered again, until the game ends or no fact is left.
     *
     * @param array{version: string, payload: array<string, mixed>} $state
     * @param list<array<string, mixed>>                            $facts
     *
     * @return array{fingerprint: string, end: string}
     */
    private function replay(MeasuredPair $pair, array $state, array $facts, NativeGameTally $tally): array
    {
        $hash = hash_init('sha256');
        hash_update($hash, self::json($state['payload']));
        while (null === $state['payload']['result']) {
            $moved = $this->ask($pair, NativeGameRoute::Advance, ['state' => $state, 'declared' => null]);
            if (null !== $moved['step']) {
                $tally->step($moved);
                $entry = ['step' => $moved['step']];
            } else {
                $fact = array_shift($facts);
                if (null === $fact) {
                    break;
                }
                $moved = $this->ask($pair, NativeGameRoute::Answer, ['state' => $state, 'declared' => null,
                    'seat' => $fact['seat'], 'action' => $fact['actionId']]);
                $tally->answer($state, $moved);
                $entry = ['fact' => $moved['fact']];
            }
            $state = $moved['state'];
            hash_update($hash, self::json($entry + ['state' => $state['payload']]));
        }

        return ['fingerprint' => hash_final($hash), 'end' => self::json($state['payload'])];
    }

    /**
     * @param array<string, mixed> $request
     *
     * @return array<string, mixed> the `result` served
     */
    private function ask(MeasuredPair $pair, NativeGameRoute $route, array $request): array
    {
        $answer = $this->engines->ask($this->game, $route, $request)
            ?? throw new NativeGameFailed(CyberpunkGame::NAME . ' n\'a pas de moteur natif enregistré.');
        if (NativeGameOutcome::Served !== $answer->outcome) {
            throw new NativeGameFailed(sprintf(
                '%s : la route « %s » du moteur natif répond « %s » : %s',
                $pair->name(),
                $route->value,
                $answer->outcome->value,
                (string) ($answer->payload['message'] ?? ''),
            ));
        }

        return $answer->payload;
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
