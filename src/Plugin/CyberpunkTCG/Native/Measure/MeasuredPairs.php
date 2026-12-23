<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Measure\GameMeasure;
use App\Plugin\CyberpunkTCG\Game\Measure\GameRun;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;

/**
 * The games of the measure one by one (cyberpunk E11/4.3): the pairs and the seeds of
 * [`SetupCampaign`](../../Game/Measure/SetupCampaign.php#la-campagne) — every ordered pair `(i, j)` of the tracked
 * lists, the seed `n·i + j` —, their lists as TEXT, which is what the native engine reads. A seed therefore names one
 * game, and `reference()` plays that one on the PHP engine, for `--seed` without `--engine=rust`.
 */
final readonly class MeasuredPairs
{
    /** @param list<MeasuredPair> $pairs in the order of their seeds, from 0 */
    private function __construct(private string $pluginDir, public array $pairs)
    {
    }

    public static function inPlugin(string $pluginDir): self
    {
        $files = glob($pluginDir . '/' . SetupCampaign::DECKS . '/*.txt') ?: [];
        sort($files);
        $lists = [];
        foreach ($files as $file) {
            $lists[] = [basename($file, '.txt'), (string) file_get_contents($file)];
        }
        $pairs = [];
        foreach ($lists as [$first, $firstList]) {
            foreach ($lists as [$second, $secondList]) {
                $pairs[] = new MeasuredPair($first, $second, \count($pairs), $firstList, $secondList);
            }
        }

        return new self($pluginDir, $pairs);
    }

    /** The game of this seed, `null` when the measure has none. */
    public function seeded(int $seed): ?MeasuredPair
    {
        return $this->pairs[$seed] ?? null;
    }

    /** This game measured on the PHP engine, as the whole measure measures it. */
    public function reference(MeasuredPair $pair): GameRun
    {
        $cards = AbilityCharacteristics::inPlugin($this->pluginDir, SetupCampaign::CORPUS);
        $reader = new GameDeckReader($cards->corpus());
        $origin = GameOrigin::of($reader->read($pair->firstList), $reader->read($pair->secondList), $pair->seed);
        $measure = new GameMeasure($cards, GameMeasure::MAX_TURNS, $cards->abilities());

        return $measure->measure($pair->first, $pair->second, $origin);
    }
}
