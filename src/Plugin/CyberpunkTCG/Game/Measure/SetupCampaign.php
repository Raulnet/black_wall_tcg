<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;

/**
 * The setup measured on every ordered pair of the tracked lists — cyberpunk E8/5.1.
 *
 * <a id="la-campagne"></a>
 * The lists are those of `Resources/Decks/*.txt`, in the order of their file names, read by the engine's own reader
 * against the tracked corpus `Cards/cards.json`: no database, no network. Every ordered pair is played, a list
 * against itself included (seat 0 is the first of the pair). **The seed of the pair `(i, j)` is `n·i + j`**, `n` the
 * number of lists — fixed, so that the measure replays; the same seed serves the nine plans of a pair, which
 * therefore throw the same d20.
 */
final readonly class SetupCampaign
{
    public const string CORPUS = 'Cards/cards.json';
    public const string DECKS = 'Resources/Decks';

    /** @param array<string, GameDeck> $decks by list slug, in the order of their file names */
    public function __construct(private array $decks)
    {
    }

    /** The tracked corpus and lists of the plugin directory given. */
    public static function fromPluginDir(string $pluginDir): self
    {
        $reader = new GameDeckReader(TrackedPrintedCorpus::fromFile($pluginDir . '/' . self::CORPUS));
        $files = glob($pluginDir . '/' . self::DECKS . '/*.txt') ?: [];
        sort($files);
        $decks = [];
        foreach ($files as $file) {
            $decks[basename($file, '.txt')] = $reader->read((string) file_get_contents($file));
        }

        return new self($decks);
    }

    /** @return list<string> the list slugs, in their order */
    public function lists(): array
    {
        return array_keys($this->decks);
    }

    /** @return list<SetupRun> one run per ordered pair and per plan, pairs first, plans in the order given */
    public function run(SetupPlan ...$plans): array
    {
        $measure = new SetupMeasure();
        $slugs = $this->lists();
        $runs = [];
        foreach ($slugs as $i => $first) {
            foreach ($slugs as $j => $second) {
                $seed = count($slugs) * $i + $j;
                foreach ($plans as $plan) {
                    $origin = GameOrigin::of($this->decks[$first], $this->decks[$second], $seed);
                    $runs[] = $measure->measure($first, $second, $origin, $plan);
                }
            }
        }

        return $runs;
    }
}
