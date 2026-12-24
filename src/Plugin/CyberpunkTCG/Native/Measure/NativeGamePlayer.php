<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Core\Simulation\Service\NativeGameEngineService;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * Asks the native engine about ONE game of the measure, through the Core contract (cyberpunk E11/4.3, E11/4.4): the
 * request of `play` for a pair, and any answer that is not served turned into a {@see NativeGameFailed} naming the
 * game — for the measure ({@see NativeGameMeasure}) and for the speed ({@see NativeGameSpeed}).
 */
final readonly class NativeGamePlayer
{
    /** The policy that plays both seats of the measure. */
    private const string BASELINE = 'baseline';

    private Game $game;

    public function __construct(private NativeGameEngineService $engines)
    {
        $this->game = (new Game())->setName(CyberpunkGame::NAME)->setSlug(CyberpunkGame::SLUG);
    }

    /**
     * The whole game of the pair, `baseline` in both seats, without its trace unless `$trace` asks for it.
     *
     * `$fingerprint` false refuses its fingerprint too (cyberpunk E13/1.2): the engine writes and hashes no state on
     * the way, and the answer carries `null` in its place. True, the default, says nothing in the request.
     *
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it answered without playing the game
     */
    public function play(MeasuredPair $pair, bool $fingerprint = true, bool $trace = false): NativeGameAnswer
    {
        return $this->ask($pair, NativeGameRoute::Play, ['trace' => $trace] + self::request($pair, $fingerprint));
    }

    /**
     * What `play` is asked for this pair.
     *
     * @return array<string, mixed>
     */
    public static function request(MeasuredPair $pair, bool $fingerprint = true): array
    {
        return [
            'decks' => self::decks($pair),
            'seed' => $pair->seed,
            'behaviours' => [self::BASELINE, self::BASELINE],
            'trace' => false,
        ] + ($fingerprint ? [] : ['fingerprint' => false]);
    }

    /** @return list<array{name: string, list: string}> the two lists of the pair, as `play` and `origin` take them */
    public static function decks(MeasuredPair $pair): array
    {
        return [
            ['name' => $pair->first, 'list' => $pair->firstList],
            ['name' => $pair->second, 'list' => $pair->secondList],
        ];
    }

    /**
     * @param array<string, mixed> $request
     *
     * @return NativeGameAnswer always `Served`: its payload is the `result`
     *
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameFailed
     */
    public function ask(MeasuredPair $pair, NativeGameRoute $route, array $request): NativeGameAnswer
    {
        $answer = $this->engines->ask($this->game, $route, $request)
            ?? throw new NativeGameFailed(CyberpunkGame::NAME . ' n\'a pas de moteur natif enregistré.');

        return self::served($pair, $route, $answer);
    }

    /** @throws NativeGameFailed the engine answered this game without playing it */
    public static function served(
        MeasuredPair $pair,
        NativeGameRoute $route,
        NativeGameAnswer $answer,
    ): NativeGameAnswer {
        if (NativeGameOutcome::Served !== $answer->outcome) {
            throw new NativeGameFailed(sprintf(
                '%s : la route « %s » du moteur natif répond « %s » : %s',
                $pair->name(),
                $route->value,
                $answer->outcome->value,
                (string) ($answer->payload['message'] ?? ''),
            ));
        }

        return $answer;
    }
}
