<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * The games of the measure one by one (cyberpunk E11/4.3): the pairs and the seeds of
 * [`SetupCampaign`](../../Game/Measure/SetupCampaign.php#la-campagne) — every ordered pair `(i, j)` of the tracked
 * lists, the seed `n·i + j` —, their lists as TEXT, which is what the native engine reads. A seed therefore names one
 * game.
 */
final readonly class MeasuredPairs
{
    private const string DECKS = 'Resources/Decks';

    /**
     * @param list<string>       $lists the slugs of the lists, in the order of their file names
     * @param list<MeasuredPair> $pairs in the order of their seeds, from 0
     */
    private function __construct(public array $lists, public array $pairs)
    {
    }

    public static function inPlugin(string $pluginDir): self
    {
        $files = glob($pluginDir . '/' . self::DECKS . '/*.txt') ?: [];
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

        return new self(array_column($lists, 0), $pairs);
    }

    /** The game of this seed, `null` when the measure has none. */
    public function seeded(int $seed): ?MeasuredPair
    {
        return $this->pairs[$seed] ?? null;
    }
}
