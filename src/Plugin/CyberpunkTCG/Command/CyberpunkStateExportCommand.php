<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Measure\GameMeasure;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupReport;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\Native\NativeFacts;
use App\Plugin\CyberpunkTCG\Service\Native\NativeOffers;
use App\Plugin\CyberpunkTCG\Service\Native\NativePayments;
use App\Plugin\CyberpunkTCG\Service\Native\NativeViews;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:state:export` — the corpus of the proof of the state contract (cyberpunk E11/1.2): every
 * state of the 81 measured games and every recorded point of the fixture games, written as the PHP engine serializes
 * it, `json_encode($state->toArray())`, for the Rust engine to read back and rewrite to the byte.
 *
 * ```bash
 * php bin/console cyberpunk:state:export                      # into var/cyberpunk/state-corpus/ (gitignored)
 * php bin/console cyberpunk:state:export --output=var/other   # elsewhere
 * php bin/console cyberpunk:state:export --views              # and what each seat is served of each state (8 min)
 * ```
 *
 * <a id="le-corpus"></a>
 * **What it writes**: `games/{NN}-{first}-{second}.jsonl`, one per ordered pair of `cyberpunk:game:measure` in its
 * order — the origin, then the state after every imposed step and every accepted answer, `baseline` against
 * `baseline` to the end, one state per line; `fixtures/{slug}.jsonl`, each recorded point of
 * `tests/js/e2e/fixtures/cyberpunk-*.json` read back by `GameStateVersion::read()` under its own version and written
 * again; `manifest.json`, the contract version, and for each file its count of states and the SHA-256 of its bytes.
 * The same engine, the same corpus and the same lists give the same bytes: two exports compare by their manifest.
 * Beside them, without touching them, `facts/` and `facts.json`: the fact log of each of these games (cyberpunk
 * E11/2.1, [`NativeFacts`](../Service/Native/NativeFacts.php#le-corpus-des-faits)); `offers/` and `offers.json`: the
 * offer at rest before each fact and what the PHP answers to identifiers judged against it (cyberpunk E11/2.3,
 * [`NativeOffers`](../Service/Native/NativeOffers.php#le-corpus-des-offres)). With `--views` only, `views/`, `journals/`
 * and `views.json`: each state as each seat, and a caller without a seat, is served it, and the journal of each game for each seat (cyberpunk
 * E12/1.3, [`NativeViews`](../Service/Native/NativeViews.php#le-corpus-des-vues)); without it they are left as they are.
 *
 * **The Rust engine writes the same files, to the byte** (cyberpunk E12/4.5): `make cyberpunk-state-export ENGINE=rust`,
 * the binary `native/cyberpunk/src/bin/state-export.rs`. `views/`, `journals/` and `views.json` are this command's alone.
 *
 * <a id="la-preuve"></a>
 * **It proves it exports the measured games**: the loop is `GameMeasure`'s (no database, no network, the code of
 * `Game/` called as it is), and each game's fingerprint — the SHA-256 of its trace, computed as `GameMeasure` does —
 * must begin with the twelve characters the tracked report `document/engine/measure.md` publishes for its pair. A
 * different fingerprint, or a fixture point whose state does not write back to its recorded bytes, exits non-zero.
 */
#[AsCommand(
    name: 'cyberpunk:state:export',
    description: 'Exports every state of the measured Cyberpunk games and of the fixture games, one JSON per line',
)]
final class CyberpunkStateExportCommand extends Command
{
    public const string OUTPUT = 'var/cyberpunk/state-corpus';
    private const string FIXTURES = 'tests/js/e2e/fixtures';

    /** @var list<array{path: string, facts: int, byOption: array<string, int>, sha256: string}> */
    private array $facts = [];

    /** @var list<array{path: string, states: int, offers: int, probes: int, read: int, raised: int, sha256: string}> */
    private array $offers = [];

    /**
     * @var list<array{path: string, payments: int, byCaller: array<string, int>, refusedByEffect: int,
     *     unexplained: array<string, int>, sha256: string}>
     */
    private array $payments = [];

    private ?NativeViews $views = null;

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'The directory written', self::OUTPUT)
            ->addOption('views', null, InputOption::VALUE_NONE, 'Write what each seat is served of each state too');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dir = $this->projectDir . '/' . trim((string) $input->getOption('output'), '/');
        $groups = ['games', 'fixtures', NativeFacts::DIR . '/games', NativeFacts::DIR . '/fixtures'];
        $groups = [...$groups, NativeOffers::DIR . '/games', NativeOffers::DIR . '/fixtures'];
        foreach ([...$groups, NativePayments::DIR . '/games', NativePayments::DIR . '/fixtures'] as $group) {
            array_map('unlink', glob($dir . '/' . $group . '/*.json*') ?: []);
            if (!is_dir($dir . '/' . $group)) {
                mkdir($dir . '/' . $group, 0o775, true);
            }
        }
        $this->facts = [];
        $this->offers = [];
        $this->payments = [];
        $this->views = $input->getOption('views') ? new NativeViews($dir) : null;
        $files = [...$this->games($dir, $io), ...$this->fixtures($dir, $io)];
        $manifest = ['version' => GameStateVersion::CURRENT, 'files' => $files];
        file_put_contents($dir . '/manifest.json', json_encode($manifest, \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR));
        file_put_contents(
            $dir . '/' . NativeFacts::MANIFEST,
            json_encode(NativeFacts::manifest($this->facts), \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR),
        );
        file_put_contents(
            $dir . '/' . NativeOffers::MANIFEST,
            json_encode(NativeOffers::manifest($this->offers), \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR),
        );
        $io->writeln(sprintf(
            '%d fichiers d\'offres, %d états, %d offres, %d identifiants jugés, dont %d lus par la règle',
            count($this->offers),
            array_sum(array_column($this->offers, 'states')),
            array_sum(array_column($this->offers, 'offers')),
            array_sum(array_column($this->offers, 'probes')),
            array_sum(array_column($this->offers, 'read')),
        ));
        file_put_contents(
            $dir . '/' . NativePayments::MANIFEST,
            json_encode(NativePayments::manifest($this->payments), \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR),
        );
        $io->writeln(sprintf(
            '%d fichiers de paiements, %d paiements rebâtis et égaux à ceux du moteur',
            count($this->payments),
            array_sum(array_column($this->payments, 'payments')),
        ));
        $io->writeln(sprintf(
            '%d journaux de faits, %d faits',
            count($this->facts),
            array_sum(array_column($this->facts, 'facts')),
        ));
        if (null !== $this->views) {
            $io->writeln($this->views->finish());
        }
        $states = array_sum(array_column($files, 'states'));
        $failures = array_filter(array_column($files, 'failure'));
        $io->writeln(sprintf(
            '%d fichiers, %d états, contrat %s, dans %s',
            count($files),
            $states,
            GameStateVersion::CURRENT,
            $dir,
        ));
        if ([] !== $failures) {
            $io->error($failures);

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /** @return list<array{path: string, states: int, sha256: string, failure: ?string}> one file per measured game */
    private function games(string $dir, SymfonyStyle $io): array
    {
        $pluginDir = $this->projectDir . '/src/Plugin/CyberpunkTCG';
        $cards = AbilityCharacteristics::inPlugin($pluginDir, SetupCampaign::CORPUS);
        $reader = new GameDeckReader($cards->corpus());
        $lists = glob($pluginDir . '/' . SetupCampaign::DECKS . '/*.txt') ?: [];
        sort($lists);
        $decks = [];
        foreach ($lists as $list) {
            $decks[basename($list, '.txt')] = $reader->read((string) file_get_contents($list));
        }
        $published = self::published((string) file_get_contents($pluginDir . '/' . SetupReport::PATH));
        $files = [];
        $slugs = array_keys($decks);
        foreach ($slugs as $i => $first) {
            foreach ($slugs as $j => $second) {
                $seed = count($slugs) * $i + $j;
                $origin = GameOrigin::of($decks[$first], $decks[$second], $seed);
                $referee = Referee::for($origin, null, $cards, $cards->abilities());
                [$lines, $fingerprint, $log] = self::play($referee, $origin, sprintf('%s contre %s', $first, $second));
                $path = sprintf('games/%02d-%s-%s.jsonl', count($files), $first, $second);
                $this->facts[] = NativeFacts::write($dir, substr($path, 0, -1), $log);
                $this->offers[] = NativeOffers::write(
                    $dir,
                    substr($path, 0, -6),
                    $referee,
                    $log,
                    static fn (Offer $offer): string => CpuBehaviour::Baseline->profile()->answer($offer)->actionId,
                );
                $this->payments[] = NativePayments::write(
                    $dir,
                    substr($path, 0, -6),
                    $referee,
                    $cards,
                    $log,
                    static fn (Offer $offer): string => CpuBehaviour::Baseline->profile()->answer($offer)->actionId,
                );
                $this->views?->game(substr($path, 0, -6), $referee, $log, $lines);
                $key = $first . '|' . $second . '|' . $seed;
                $failure = str_starts_with($fingerprint, $published[$key] ?? '-') ? null : sprintf(
                    '%s : empreinte %s, le rapport suivi publie %s',
                    $path,
                    substr($fingerprint, 0, 12),
                    $published[$key] ?? 'rien',
                );
                $files[] = self::write($dir, $path, $lines, $failure);
            }
        }
        $io->writeln(sprintf('%d parties exportées', count($files)));

        return $files;
    }

    /**
     * The game played as `GameMeasure::play()` plays it, every state kept.
     *
     * @return array{0: list<string>, 1: string, 2: FactLog} the states, one JSON each, the fingerprint of the trace and
     *                                                     the facts since the origin
     */
    private static function play(Referee $referee, GameState $state, string $pair): array
    {
        $hash = hash_init('sha256');
        $origin = $state;
        $facts = [];
        $lines = [self::json($state->toArray())];
        hash_update($hash, $lines[0]);
        while (!$state->result instanceof GameResult) {
            if ($state->turn > GameMeasure::MAX_TURNS) {
                throw new \LogicException(sprintf('%s : aucune fin après %d tours.', $pair, GameMeasure::MAX_TURNS));
            }
            $step = $referee->advance($state);
            if (null !== $step) {
                $state = $step->state;
                $trace = ['step' => $step->toArray(), 'state' => $state->toArray()];
            } else {
                $offer = $referee->offer($state) ?? throw new \LogicException($pair . ' : le moteur ne demande rien.');
                $actionId = CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
                $answer = $referee->answer($state, $offer->request->seat, $actionId);
                $fact = $answer->fact ?? throw new \LogicException($pair . ' : baseline a répondu hors de son offre.');
                $facts[] = $fact;
                $state = $answer->state;
                $trace = ['fact' => $fact->toArray(), 'state' => $state->toArray()];
            }
            $lines[] = self::json($trace['state']);
            hash_update($hash, self::json($trace));
        }

        return [$lines, hash_final($hash), new FactLog($origin, $facts)];
    }

    /** @return list<array{path: string, states: int, sha256: string, failure: ?string}> one file per fixture game */
    private function fixtures(string $dir, SymfonyStyle $io): array
    {
        $paths = glob($this->projectDir . '/' . self::FIXTURES . '/cyberpunk-*.json') ?: [];
        sort($paths);
        $files = [];
        [$cards, $decks] = $this->listsByName();
        foreach ($paths as $path) {
            $fixture = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
            \assert(\is_array($fixture));
            [$log, $game] = NativeFacts::fixture($fixture, $decks, $cards);
            $this->facts[] = NativeFacts::write($dir, 'fixtures/' . basename($path), $log);
            $answers = $game->answers;
            $this->offers[] = NativeOffers::write(
                $dir,
                'fixtures/' . basename($path, '.json'),
                $game->referee,
                $log,
                static fn (Offer $offer, FactLog $played): ?string => $answers->next($played, $offer->request->seat),
            );
            $this->payments[] = NativePayments::write(
                $dir,
                'fixtures/' . basename($path, '.json'),
                $game->referee,
                $cards,
                $log,
                static fn (Offer $offer, FactLog $played): ?string => $answers->next($played, $offer->request->seat),
            );
            $this->views?->fixture('fixtures/' . basename($path, '.json'), $fixture, $game, $log);
            $lines = [];
            $failure = null;
            foreach ($fixture['record']['points'] as $point) {
                $state = GameStateVersion::read((string) $point['schemaVersion'], $point['state']);
                $lines[] = self::json($state->toArray());
                if (self::json($point['state']) !== end($lines)) {
                    $failure ??= sprintf('%s, point %s : l\'état ne se réécrit pas à ses octets', $path, $point['name']);
                }
            }
            $files[] = self::write($dir, 'fixtures/' . basename($path, '.json') . '.jsonl', $lines, $failure);
        }
        $io->writeln(sprintf('%d parties de fixture exportées', count($files)));

        return $files;
    }

    /**
     * The tracked lists by the name their first line gives (`# gig control GGY`), the name a fixture's `decks` cites.
     *
     * @return array{0: AbilityCharacteristics, 1: array<string, GameDeck>}
     */
    private function listsByName(): array
    {
        $pluginDir = $this->projectDir . '/src/Plugin/CyberpunkTCG';
        $cards = AbilityCharacteristics::inPlugin($pluginDir, SetupCampaign::CORPUS);
        $reader = new GameDeckReader($cards->corpus());
        $decks = [];
        foreach (glob($pluginDir . '/' . SetupCampaign::DECKS . '/*.txt') ?: [] as $list) {
            $text = (string) file_get_contents($list);
            $decks[trim(substr(strtok($text, "\n") ?: '', 1))] = $reader->read($text);
        }

        return [$cards, $decks];
    }

    /**
     * @param list<string> $lines
     *
     * @return array{path: string, states: int, sha256: string, failure: ?string}
     */
    private static function write(string $dir, string $path, array $lines, ?string $failure): array
    {
        $bytes = implode("\n", $lines) . "\n";
        file_put_contents($dir . '/' . $path, $bytes);

        return ['path' => $path, 'states' => count($lines), 'sha256' => hash('sha256', $bytes), 'failure' => $failure];
    }

    /**
     * The twelve first characters of each game's fingerprint, as the tracked report publishes them in its section
     * « Partie par partie », by `first|second|seed`.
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

    /** `json_encode()` with no shape flag, as `GameMeasure` and the snapshots write a state. */
    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR);
    }
}
