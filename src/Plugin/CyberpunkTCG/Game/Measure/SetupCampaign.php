<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The setup measured on every ordered pair of the tracked lists — cyberpunk E8/5.1.
 *
 * <a id="la-campagne"></a>
 * The lists are those of `Resources/Decks/*.txt`, in the order of their file names, read by the engine's own reader
 * against the tracked corpus `Cards/cards.json`, the cards read with their CardAst artifacts (E8/1.6): no database,
 * no network. Every ordered pair is played, a list against itself included (seat 0 is the first of the pair). **The seed of the pair `(i, j)` is `n·i + j`**, `n` the
 * number of lists — fixed, so that the measure replays; the same seed serves the nine plans of a pair, which
 * therefore throw the same d20.
 *
 * <a id="les-parties"></a>
 * **The same pairs and the same seeds serve the whole games** of the palier B (`games()`, cyberpunk E8/5.2): the setup
 * of a game is the setup measured here, then both seats play on as `baseline`, the cards read from the same corpus.
 * A seed per pair matters: two pairs at one seed whose seat has a main deck of the same size shuffle it into the same
 * POSITIONS (`SeededChance` permutes positions, never cards), which a whole game can show (fiche 5.2, the diagnostic).
 */
final readonly class SetupCampaign
{
    public const string CORPUS = 'Cards/cards.json';
    public const string DECKS = 'Resources/Decks';

    /** @param array<string, GameDeck> $decks by list slug, in the order of their file names */
    public function __construct(
        private array $decks,
        private ?CharacteristicsReader $cards = null,
        private ?Abilities $abilities = null,
    ) {
    }

    /** The tracked corpus and lists of the plugin directory given. */
    public static function fromPluginDir(string $pluginDir): self
    {
        $cards = AbilityCharacteristics::inPlugin($pluginDir, self::CORPUS);
        $reader = new GameDeckReader($cards->corpus());
        $files = glob($pluginDir . '/' . self::DECKS . '/*.txt') ?: [];
        sort($files);
        $decks = [];
        foreach ($files as $file) {
            $decks[basename($file, '.txt')] = $reader->read((string) file_get_contents($file));
        }

        return new self($decks, $cards, $cards->abilities());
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
        $runs = [];
        foreach ($this->pairs() as [$first, $second, $seed]) {
            foreach ($plans as $plan) {
                $origin = GameOrigin::of($this->decks[$first], $this->decks[$second], $seed);
                $runs[] = $measure->measure($first, $second, $origin, $plan);
            }
        }

        return $runs;
    }

    /** @return list<GameRun> one whole game per ordered pair, `baseline` against `baseline`, in the order of the pairs */
    public function games(): array
    {
        $measure = new GameMeasure(
            $this->cards ?? throw new \LogicException('No reader of the cards: no game.'),
            GameMeasure::MAX_TURNS,
            $this->abilities,
        );
        $runs = [];
        foreach ($this->pairs() as [$first, $second, $seed]) {
            $runs[] = $measure->measure(
                $first,
                $second,
                GameOrigin::of($this->decks[$first], $this->decks[$second], $seed),
            );
        }

        return $runs;
    }

    /** One pass of the engine's speed on the same pairs and seeds as the games (E8/5.3, `EngineSpeed`). */
    public function speed(): SpeedPass
    {
        $speed = new EngineSpeed(
            $this->cards ?? throw new \LogicException('No reader of the cards: no game.'),
            $this->abilities,
        );

        return $speed->pass(array_map(
            fn (array $pair): GameState => GameOrigin::of($this->decks[$pair[0]], $this->decks[$pair[1]], $pair[2]),
            $this->pairs(),
        ));
    }

    /** @return list<array{0: string, 1: string, 2: int}> every ordered pair and its seed `n·i + j` */
    private function pairs(): array
    {
        $slugs = $this->lists();
        $pairs = [];
        foreach ($slugs as $i => $first) {
            foreach ($slugs as $j => $second) {
                $pairs[] = [$first, $second, count($slugs) * $i + $j];
            }
        }

        return $pairs;
    }
}
