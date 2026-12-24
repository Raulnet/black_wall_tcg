<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * The games of the measure one by one (cyberpunk E11/4.3): the lists of `Resources/Decks/*.txt` as
 * TEXT, which is what the native engine reads, every ordered pair of them, a list against itself included (seat 0 is the
 * first of the pair).
 *
 * <a id="la-campagne"></a>
 * **The seed of a reference pair is the rank of its lists sorted by file name**: `n·i + j` for the pair `(i, j)`, `n` the
 * number of lists. It is fixed, so that the measure replays, and a seed names one game. A list added or renamed moves the
 * seeds of the others, and the report with them. The same seed serves the nine plans of a pair, which therefore throw the
 * same d20, and its whole game, whose setup is the one measured. The Rust side writes the same rule where it lists these
 * games (`native/cyberpunk/src/reference.rs`).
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
