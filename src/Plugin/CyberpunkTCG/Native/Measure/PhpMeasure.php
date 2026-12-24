<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Measure\GameMeasure;
use App\Plugin\CyberpunkTCG\Game\Measure\GameReport;
use App\Plugin\CyberpunkTCG\Game\Measure\GameRun;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupPlan;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupReport;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupRun;
use App\Plugin\CyberpunkTCG\Game\Measure\SpeedPass;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;

/**
 * The measure on the PHP engine, the reference as long as it stands (cyberpunk E12/4.5): **the only place where
 * `cyberpunk:game:measure` reaches `Game/`**. E12/5.3 removes this class with the engine, and the options that call it.
 */
final readonly class PhpMeasure
{
    /** Every setup and every whole game, as {@see NativeMeasure::whole()} measures them on the native engine. */
    public static function whole(string $pluginDir): Measurement
    {
        $started = hrtime(true);
        $campaign = SetupCampaign::fromPluginDir($pluginDir);
        $read = hrtime(true);
        $baseline = $campaign->run(SetupPlan::baseline());
        $measured = hrtime(true);
        $plans = $campaign->run(...SetupPlan::all());
        $planned = hrtime(true);
        $games = $campaign->games();
        $toArray = static fn (SetupRun|GameRun $run): array => $run->toArray();

        return new Measurement(
            (new SetupReport($campaign->lists(), $baseline, $plans))->markdown(),
            (new GameReport($games))->markdown(),
            array_map(
                static fn (array $runs): array => array_map($toArray, $runs),
                ['baseline' => $baseline, 'plans' => $plans, 'games' => $games],
            ),
            sprintf(
                'Durée : lecture du corpus et des listes %.1f ms ; %d mises en place baseline %.1f ms ; %d des plans '
                    . '%.1f ms (chacune jouée deux fois et rejouée de ses faits) ; %d parties entières %.1f ms '
                    . '(chacune jouée deux fois et rejouée de ses faits).',
                ($read - $started) / 1e6,
                \count($baseline),
                ($measured - $read) / 1e6,
                \count($plans),
                ($planned - $measured) / 1e6,
                \count($games),
                (hrtime(true) - $planned) / 1e6,
            ),
        );
    }

    /** One whole game, measured as the whole measure measures it. */
    public static function game(string $pluginDir, MeasuredPair $pair): Measurement
    {
        $cards = AbilityCharacteristics::inPlugin($pluginDir, SetupCampaign::CORPUS);
        $reader = new GameDeckReader($cards->corpus());
        $origin = GameOrigin::of($reader->read($pair->firstList), $reader->read($pair->secondList), $pair->seed);
        $run = (new GameMeasure($cards, GameMeasure::MAX_TURNS, $cards->abilities()))
            ->measure($pair->first, $pair->second, $origin);

        return new Measurement(null, (new GameReport([$run]))->markdown(), ['games' => [$run->toArray()]]);
    }

    /** @return non-empty-list<SpeedPass> what `--speed` times without `--engine=rust` */
    public static function speed(string $pluginDir, int $passes): array
    {
        $campaign = SetupCampaign::fromPluginDir($pluginDir);

        return array_map(static fn (): SpeedPass => $campaign->speed(), range(1, $passes));
    }
}
