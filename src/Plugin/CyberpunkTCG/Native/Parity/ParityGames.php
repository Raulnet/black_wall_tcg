<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredAnswers;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupReport;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-parties"></a>
 * The games the harness replays (cyberpunk E11/1.6), without database or network, the cards read from the tracked
 * corpus and from the CardAst artifacts on disk (`make cyberpunk-ast-generate`), as `cyberpunk:state:export` reads
 * them:
 *
 * - **the 81 measured games** — every ordered pair of `Resources/Decks/*.txt` sorted by name, the seed `9 × i + j`,
 *   `baseline` against `baseline` to the end: the loop of `GameMeasure` and of `cyberpunk:state:export`;
 * - **the games of `random`** — [ten seeds of one pair](#random), `random` against `random` (cyberpunk E12/2.3);
 * - **the games more** — [ten seeds more per pair and per behaviour](#les-graines-en-plus) (cyberpunk E12/3.1), which
 *   `cyberpunk:rust:seeds` compares whole; the harness itself does not replay them;
 * - **the games of every list** — [the 29 lists, the community's included](#toutes-les-listes) (cyberpunk E12/5.2), of
 *   the same command, not of the harness either;
 * - **the fixture games** — each `tests/js/e2e/fixtures/cyberpunk-*.json`, its origin without seed from its two lists
 *   (named by their title, the first line `# …` of a list), its declaration and its declared answers, played as
 *   `DeclaredGame` plays it until the declaration has no answer left for the seat asked;
 * - **the declared games** — [`ParityDeclarations`](ParityDeclarations.php#les-parties-declarees): what neither the
 *   measured games nor the fixtures play, declared here and played as a fixture is (cyberpunk E11/3.1).
 */
final readonly class ParityGames
{
    public const string FIXTURES = 'tests/js/e2e/fixtures';

    /** The two lists of the games of `random`, by file name. */
    private const array RANDOM_PAIR = ['gig_control_ggy', 'hanako_control_bbg'];

    private const int RANDOM_SEEDS = 10;

    /** How many seeds more each ordered pair plays under each behaviour (ADR 0898, point 2). */
    public const int MORE_SEEDS = 10;

    /** How many times each ordered pair of the 29 lists is played under each behaviour (ADR 0903, point 9). */
    public const int LISTS_TURNS = 3;

    /** The first seed past those of [`more()`](#les-graines-en-plus). */
    public const int LISTS_FROM = 891;

    private AbilityCharacteristics $cards;

    /** @var array<string, string> file name without `.txt` => the text of the list */
    private array $lists;

    public function __construct(private string $projectDir)
    {
        $pluginDir = $projectDir . '/src/Plugin/CyberpunkTCG';
        $this->cards = AbilityCharacteristics::inPlugin($pluginDir, SetupCampaign::CORPUS);
        $this->lists = self::read($pluginDir . '/' . SetupCampaign::DECKS);
    }

    /** @return array<string, string> the lists of a directory, by file name without `.txt` */
    private static function read(string $directory): array
    {
        $files = glob($directory . '/*.txt') ?: [];
        sort($files);
        $lists = [];
        foreach ($files as $file) {
            $lists[basename($file, '.txt')] = (string) file_get_contents($file);
        }

        return $lists;
    }

    /** @return \Generator<ParityGame> the 81 measured games, in the order of the measure */
    public function measured(): \Generator
    {
        $published = self::published(
            (string) file_get_contents($this->projectDir . '/src/Plugin/CyberpunkTCG/' . SetupReport::PATH),
        );
        $slugs = array_keys($this->lists);
        foreach ($slugs as $i => $first) {
            foreach ($slugs as $j => $second) {
                $seed = \count($slugs) * $i + $j;
                yield $this->seeded(
                    sprintf('%02d-%s-%s', $seed, $first, $second),
                    'measured',
                    [$first, $second],
                    $seed,
                    CpuBehaviour::Baseline,
                    $published[$first . '|' . $second . '|' . $seed] ?? '',
                );
            }
        }
    }

    /**
     * <a id="random"></a>
     * Ten games of `random` against itself (cyberpunk E12/2.3), one pair of lists, the seeds 0 to 9: what `baseline`
     * never plays. The 1 620 games more are [`more()`](#les-graines-en-plus)'s, compared whole and not tracked.
     *
     * @return \Generator<ParityGame>
     */
    public function random(): \Generator
    {
        foreach (range(0, self::RANDOM_SEEDS - 1) as $seed) {
            $name = sprintf('random-%d-%s-%s', $seed, ...self::RANDOM_PAIR);
            yield $this->seeded($name, 'random', self::RANDOM_PAIR, $seed, CpuBehaviour::Random, null);
        }
    }

    /**
     * <a id="les-graines-en-plus"></a>
     * The 1 620 games more (cyberpunk E12/3.1, ADR 0898): ten seeds more for each of the 81 ordered pairs, both seats
     * `baseline`, then the same games with both seats `random`.
     *
     * **The seed of the pair `(i, j)` at the turn `k`, 1 to 10, is `81·k + 9·i + j`**: the rule of the measure
     * ([the campaign](../../Game/Measure/SetupCampaign.php#la-campagne)) carried on past its 81 seeds. So the seeds
     * run from 81 to 890, none is a seed of a measured game (0 to 80) nor of the games of [`random`](#random) (0 to
     * 9), and no two pairs share one: two pairs at one seed may shuffle their decks into the same positions. The two
     * behaviours share theirs, and therefore start from the same shuffles.
     *
     * @return \Generator<ParityGame>
     */
    public function more(CpuBehaviour $behaviour): \Generator
    {
        $slugs = array_keys($this->lists);
        $pairs = \count($slugs) ** 2;
        foreach (range(1, self::MORE_SEEDS) as $turn) {
            foreach ($slugs as $i => $first) {
                foreach ($slugs as $j => $second) {
                    $seed = $pairs * $turn + \count($slugs) * $i + $j;
                    $name = sprintf('%s-%d-%s-%s', $behaviour->value, $seed, $first, $second);
                    $kind = CpuBehaviour::Random === $behaviour ? 'random' : 'measured';
                    yield $this->seeded($name, $kind, [$first, $second], $seed, $behaviour, null);
                }
            }
        }
    }

    /**
     * <a id="toutes-les-listes"></a>
     * Every list there is, the nine of reference then those of `Resources/Decks/community/` (cyberpunk E12/5.2, ADR
     * 0903): each ordered pair, a list against itself included, `LISTS_TURNS` times, both seats `$behaviour`. The seed
     * of the pair `(i, j)` of the `n` lists at the turn `k`, from 0, is `891 + n²·k + n·i + j`: none is a seed of
     * [`more()`](#les-graines-en-plus) nor of the reference, and no two pairs share one.
     *
     * @return \Generator<ParityGame>
     */
    public function lists(CpuBehaviour $behaviour): \Generator
    {
        $lists = $this->lists + self::read(
            $this->projectDir . '/src/Plugin/CyberpunkTCG/' . SetupCampaign::DECKS . '/community',
        );
        $slugs = array_keys($lists);
        $count = \count($slugs);
        foreach (range(0, self::LISTS_TURNS - 1) as $turn) {
            foreach ($slugs as $i => $first) {
                foreach ($slugs as $j => $second) {
                    $seed = self::LISTS_FROM + $count ** 2 * $turn + $count * $i + $j;
                    $name = sprintf('%s-%d-%s-%s', $behaviour->value, $seed, $first, $second);
                    $kind = CpuBehaviour::Random === $behaviour ? 'random' : 'measured';
                    $pair = [$first => $lists[$first], $second => $lists[$second]];
                    yield $this->seeded($name, $kind, [$first, $second], $seed, $behaviour, null, $pair);
                }
            }
        }
    }

    /**
     * A game with a seed, both seats answering by `$behaviour`.
     *
     * @param array{0: string, 1: string} $slugs       its two lists, by file name
     * @param string|null                 $fingerprint what `measure.md` publishes, `null` when nothing does
     * @param array<string, string>|null  $texts       their texts, those of reference when `null`
     */
    private function seeded(
        string $name,
        string $kind,
        array $slugs,
        int $seed,
        CpuBehaviour $behaviour,
        ?string $fingerprint,
        ?array $texts = null,
    ): ParityGame {
        $reader = new GameDeckReader($this->cards->corpus());
        $texts ??= $this->lists;
        $lists = array_map(static fn (string $slug): array => ['name' => $slug, 'list' => $texts[$slug]], $slugs);
        $origin = GameOrigin::of($reader->read($lists[0]['list']), $reader->read($lists[1]['list']), $seed);

        return new ParityGame(
            $name,
            $kind,
            $origin,
            Referee::for($origin, null, $this->cards, $this->cards->abilities()),
            null,
            static function (GameState $state, Offer $offer, FactLog $log) use ($behaviour): array {
                $answer = $behaviour->answer($state, $offer);

                return [$answer->actionId, $answer->decidedBy];
            },
            ['decks' => $lists, 'seed' => $seed],
            $fingerprint,
            decks: $lists,
            behaviour: $behaviour->value,
        );
    }

    /** @return \Generator<ParityGame> the fixture games, by file name */
    public function fixtures(): \Generator
    {
        foreach (E2eFixtureFile::in($this->projectDir . '/' . self::FIXTURES) as $path) {
            if (str_starts_with(basename($path), 'cyberpunk-')) {
                yield $this->fixture(basename($path, '.json'));
            }
        }
    }

    /** One fixture game, `cyberpunk-setup`. */
    public function fixture(string $slug): ParityGame
    {
        $file = E2eFixtureFile::read($this->projectDir . '/' . self::FIXTURES . '/' . $slug . '.json');
        $points = [];
        foreach ($file->record()['points'] as $point) {
            $points[(int) $point['rank']] = json_encode($point['state'], \JSON_THROW_ON_ERROR);
        }

        return $this->declared(
            $slug,
            'fixtures',
            array_values(array_map('strval', (array) $file->data['decks'])),
            (array) $file->data['declaration'],
            $points,
        );
    }

    /** @return \Generator<ParityGame> the declared games of the harness, in the order of their catalogue, then the posed ones */
    public function declarations(): \Generator
    {
        foreach (ParityDeclarations::games() as $name => $game) {
            yield $this->declared($name, 'declared', $game['decks'], $game['declaration'], []);
        }
        // Fiche 4.1 : les parties posées depuis un état, sur les cartes que aucune liste ne porte (D.4).
        foreach (ParityPosed::games($this->cards, $this->projectDir) as $game) {
            yield $game;
        }
    }

    /**
     * A game without a seed, from the titles of its two lists and its declaration, its seats answering what it
     * declares.
     *
     * @param list<string>         $titles
     * @param array<mixed>         $declarationData
     * @param array<int, string>   $points
     */
    private function declared(
        string $name,
        string $kind,
        array $titles,
        array $declarationData,
        array $points,
    ): ParityGame {
        $reader = new GameDeckReader($this->cards->corpus());
        $lists = array_map(
            fn (string $title): array => ['name' => $title, 'list' => $this->titled($title)],
            $titles,
        );
        [$first, $second] = array_map(static fn (array $deck): GameDeck => $reader->read($deck['list']), $lists);
        $declaration = Declaration::fromArray($declarationData);
        $declared = DeclaredGame::of(
            GameOrigin::of($first, $second, null),
            $declaration,
            $this->cards,
            $this->cards->abilities(),
        );
        $answers = $declared->answers;

        return new ParityGame(
            $name,
            $kind,
            $declared->origin,
            $declared->referee,
            $declaration,
            static function (GameState $state, Offer $offer, FactLog $log) use ($answers): ?array {
                $actionId = $answers->next($log, $offer->request->seat);

                return null === $actionId ? null : [$actionId, DeclaredAnswers::DECIDED_BY];
            },
            points: $points,
            decks: $lists,
        );
    }

    /** The text of the list whose title (its first line, `# gig control GGY`) is `$title`. */
    private function titled(string $title): string
    {
        foreach ($this->lists as $list) {
            if (trim(strtok($list, "\n") ?: '') === '# ' . $title) {
                return $list;
            }
        }
        throw new \LogicException(sprintf('Aucune liste de Resources/Decks ne s\'intitule « %s ».', $title));
    }

    /**
     * The twelve first characters of each game's fingerprint, as `measure.md` publishes them (« Partie par partie »),
     * by `first|second|seed` — the reading of `cyberpunk:state:export`, which this harness does not share a line with
     * so that the two commands move apart freely.
     *
     * @return array<string, string>
     */
    private static function published(string $report): array
    {
        $section = strstr($report, '<a id="parties"></a>') ?: '';
        preg_match_all(
            '/^\| `([^`]+)` \| `([^`]+)` \| (\d+) \|.*\| `([0-9a-f]{12})` \| oui \|$/m',
            $section,
            $rows,
            \PREG_SET_ORDER,
        );
        $published = [];
        foreach ($rows as $row) {
            $published[$row[1] . '|' . $row[2] . '|' . $row[3]] = $row[4];
        }

        return $published;
    }
}
