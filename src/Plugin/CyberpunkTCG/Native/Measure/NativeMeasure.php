<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;

/**
 * The whole measure on the native engine (cyberpunk E12/4.5): the nine setups of every pair
 * ({@see NativeSetupMeasure}), then its whole game ({@see NativeGameMeasure}) — all that `document/engine/measure.md`
 * says, and nothing of the PHP engine.
 */
final readonly class NativeMeasure
{
    public function __construct(private NativeSetupMeasure $setups, private NativeGameMeasure $games)
    {
    }

    /**
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it answered without playing
     */
    public function whole(MeasuredPairs $measured): Measurement
    {
        $started = hrtime(true);
        $setups = array_merge(...array_map($this->setups->measure(...), $measured->pairs));
        $played = hrtime(true);
        $games = array_map($this->games->measure(...), $measured->pairs);

        return Measurement::native($measured->lists, $setups, $games, sprintf(
            'Durée : %d mises en place %.1f ms ; %d parties entières %.1f ms (chacune jouée puis rejouée par le '
                . 'service, l\'état envoyé à chaque pas).',
            \count($setups),
            ($played - $started) / 1e6,
            \count($games),
            (hrtime(true) - $played) / 1e6,
        ));
    }

    /**
     * One whole game, without its setups.
     *
     * @throws NativeGameEngineUnavailable the engine does not answer
     * @throws NativeGameFailed            it answered without playing
     */
    public function game(MeasuredPair $pair): Measurement
    {
        return Measurement::nativeGames([$this->games->measure($pair)]);
    }
}
