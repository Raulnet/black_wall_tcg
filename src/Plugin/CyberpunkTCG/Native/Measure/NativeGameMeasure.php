<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameRoute;

/**
 * Plays ONE game of the measure on the native engine, through the Core contract, and measures it
 * (cyberpunk E11/4.3): PHP sends, counts and compares.
 *
 * <a id="le-rejeu"></a>
 * **The game is played by `play`, then replayed by `advance` and `answer`.** `play` gives the origin, the facts, the
 * end and the fingerprint; the replay starts from that origin, takes every imposed step and answers with those facts,
 * its state travelling as JSON at each request. It gives what `play` does not carry — the steps and what they
 * revealed, the effects skipped, the attacks in Lag ({@see NativeGameTally}) — and the three checks of the measure,
 * any difference a `failure`, never a number:
 *
 * 1. the fingerprint of the replay, hashed here entry by entry, is the one `play` announced: the game resumed from
 *    JSON before every move is the same game;
 * 2. the facts replayed from the origin lead to the same end, to the byte;
 * 3. the end is written back to the byte: an `advance` with no step due returns the state it was sent.
 *
 * The replay follows the facts: `baseline` does not answer a second time.
 *
 * <a id="la-borne"></a>
 * **The bound**: a game that has not ended after `MAX_TURNS` turns is refused, naming its pair and its seed. Two main
 * decks of 40 cards draw one card per turn each (8.6.4), so an empty deck ends any game by turn 90 or so (8.6.4.1,
 * 1.14); twice that is a defect of the engine or of the policy, not a long game.
 */
final readonly class NativeGameMeasure
{
    /** The turns a game may last ([why](#la-borne)). */
    public const int MAX_TURNS = 200;

    public function __construct(private NativeGamePlayer $player)
    {
    }

    /**
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it answered without playing the game
     */
    public function measure(MeasuredPair $pair): NativeGameRun
    {
        $played = $this->player->play($pair)->payload;
        $tally = new NativeGameTally();
        $replayed = $this->replay($pair, $played['origin'], $played['facts'], $tally);
        $end = $played['end']['payload'];
        $endJson = self::json($end);
        $failure = match (true) {
            $replayed['fingerprint'] !== $played['fingerprint'] => 'the game resumed from JSON differs',
            $replayed['end'] !== $endJson => 'the facts do not replay to the end',
            $this->writtenBack($pair, $played['end']) !== $endJson => 'the end does not read back to the byte',
            default => null,
        };
        $result = $end['result'] ?? throw new NativeGameFailed($pair->name() . ' : la partie rendue n\'est pas finie.');
        if ($end['turn'] > self::MAX_TURNS) {
            throw new NativeGameFailed(sprintf('%s : aucune fin après %d tours.', $pair->name(), self::MAX_TURNS));
        }

        return new NativeGameRun(
            $pair->first,
            $pair->second,
            $pair->seed,
            $result['winner'],
            MeasureVocabulary::known($result['cause'], array_keys(MeasureVocabulary::ENDS)),
            $end['turn'],
            $end['firstPlayer'],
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
            $moved = $this->player->ask($pair, NativeGameRoute::Advance, ['state' => $state, 'declared' => null])
                ->payload;
            if (null !== $moved['step']) {
                $tally->step($moved);
                $entry = ['step' => $moved['step']];
            } else {
                $fact = array_shift($facts);
                if (null === $fact) {
                    break;
                }
                $moved = $this->player->ask($pair, NativeGameRoute::Answer, ['state' => $state, 'declared' => null,
                    'seat' => $fact['seat'], 'action' => $fact['actionId']])->payload;
                $tally->answer($state, $moved);
                $entry = ['fact' => $moved['fact']];
            }
            $state = $moved['state'];
            hash_update($hash, self::json($entry + ['state' => $state['payload']]));
        }

        return ['fingerprint' => hash_final($hash), 'end' => self::json($state['payload'])];
    }

    /**
     * The end the engine writes when it is sent this one, which nothing moves any more.
     *
     * @param array{version: string, payload: array<string, mixed>} $end
     */
    private function writtenBack(MeasuredPair $pair, array $end): string
    {
        $moved = $this->player->ask($pair, NativeGameRoute::Advance, ['state' => $end, 'declared' => null])->payload;

        return self::json($moved['state']['payload']);
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
