<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\Native\NativeInvariantCases;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:invariants:vector` — **the tracked test vector of the state's invariants** (cyberpunk
 * E11/2.2): `native/cyberpunk/tests/invariants-vector.json`, which the Rust test `invariants_vector` replays case by
 * case.
 *
 * ```bash
 * php bin/console cyberpunk:invariants:vector            # rewrites the vector
 * php bin/console cyberpunk:invariants:vector --check    # the guard: writes nothing, fails on any difference
 * php bin/console cyberpunk:invariants:vector --corpus   # what PHP reports on the exported corpus, for the Rust to equal
 * make cyberpunk-invariants-vector
 * ```
 *
 * Each case of `NativeInvariantCases` is one of the six tracked states of the Rust tests, altered by its edits, read by
 * `GameStateVersion::read()` as any stored state is, then given to `GameStateInvariants::violations()` — or, for a
 * conservation case, to `GameStateInvariants::conservation()` against the unaltered state. The vector records the
 * edits and the lines PHP writes, word for word. Its header counts the places of the four invariant classes that
 * write a message — the count the Rust engine must equal.
 *
 * `--corpus` reads instead the corpus `cyberpunk:state:export` wrote (fiche 1.2): every state checked by `violations()`
 * and, against the first state of its file — the origin of its game —, by `conservation()`, each line written as
 * `{file}:{line} {message}` into `invariants.txt` beside the corpus. The Rust executable `invariant-corpus` writes the
 * same lines and must write them identically: the corpus is the PHP's, and so are the invariants it breaks.
 */
#[AsCommand(
    name: 'cyberpunk:invariants:vector',
    description: 'Writes (or checks) the tracked test vector of the Cyberpunk state invariants, read by the Rust engine',
)]
final class CyberpunkInvariantsVectorCommand extends Command
{
    public const string PATH = 'native/cyberpunk/tests/invariants-vector.json';
    public const string STATES = 'native/cyberpunk/tests/states';
    public const string CORPUS = 'var/cyberpunk/state-corpus';
    public const string REPORT = 'invariants.txt';

    /** The four classes whose message places are counted, under `src/Plugin/CyberpunkTCG/Game/State/`. */
    private const array SOURCES = ['GameStateInvariants', 'TurnInvariants', 'RequestInvariants', 'EffectInvariants'];

    /** A place that writes a message: `$violations[] = …`, or a list of one message returned or chosen. */
    private const string PLACE = "/violations\\[\\] =|return \\[('|sprintf)|[:?] \\[('|sprintf)/";

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked vector differs');
        $this->addOption('corpus', null, InputOption::VALUE_NONE, 'Report on the exported corpus into ' . self::REPORT);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($input->getOption('corpus')) {
            [$states, $lines, $broken] = $this->corpus($this->projectDir . '/' . self::CORPUS);
            $io->writeln(sprintf(
                '%d states checked, %d holding, %d breaking an invariant (%d lines) — %s/%s',
                $states,
                $states - $broken,
                $broken,
                $lines,
                self::CORPUS,
                self::REPORT,
            ));

            return Command::SUCCESS;
        }
        $cases = $this->cases();
        $places = $this->places();
        $vector = self::encode($cases, $places);
        $file = $this->projectDir . '/' . self::PATH;
        if ($input->getOption('check')) {
            if (!is_file($file) || file_get_contents($file) !== $vector) {
                $io->error(self::PATH . " is not the vector PHP reports.\nRewrite it by "
                    . '`make cyberpunk-invariants-vector`, then replay `make cyberpunk-rust-test`.');

                return Command::FAILURE;
            }
            $io->success(sprintf('The tracked vector is the one PHP reports: %d cases, %d places.', \count($cases), $places));

            return Command::SUCCESS;
        }
        file_put_contents($file, $vector);
        $io->writeln(sprintf('Écrit : %s (%d cas, %d places, PHP %s)', self::PATH, \count($cases), $places, \PHP_VERSION));

        return Command::SUCCESS;
    }

    /** @return list<array<string, mixed>> every case with the lines PHP reports */
    public function cases(): array
    {
        $recorded = [];
        foreach (NativeInvariantCases::all() as $case) {
            $base = $this->base($case['base']);
            $payload = $base;
            foreach ($case['edits'] as [$path, $value]) {
                $payload = self::edit($payload, explode('.', $path), $value);
            }
            $state = GameStateVersion::read(GameStateVersion::CURRENT, $payload);
            $lines = 'conservation' === $case['check']
                ? GameStateInvariants::conservation(GameStateVersion::read(GameStateVersion::CURRENT, $base), $state)
                : GameStateInvariants::violations($state);
            if ((null === $case['invariant']) !== ([] === $lines)) {
                throw new \LogicException(sprintf('The case %s reports %d lines.', $case['name'], \count($lines)));
            }
            $recorded[] = [...$case, 'violations' => $lines];
        }

        return $recorded;
    }

    /**
     * Every state of the exported corpus checked; the lines written into `invariants.txt` beside it.
     *
     * @return array{int, int, int} the states, the lines, the states that break an invariant
     */
    public function corpus(string $dir): array
    {
        $manifest = json_decode((string) file_get_contents($dir . '/manifest.json'), true, 512, \JSON_THROW_ON_ERROR);
        $report = [];
        $states = 0;
        $broken = 0;
        foreach ($manifest['files'] as $file) {
            $origin = null;
            foreach (file($dir . '/' . $file['path'], \FILE_IGNORE_NEW_LINES) ?: [] as $index => $line) {
                $state = GameStateVersion::read($manifest['version'], json_decode($line, true, 512, \JSON_THROW_ON_ERROR));
                $origin ??= $state;
                $lines = [...GameStateInvariants::violations($state), ...GameStateInvariants::conservation($origin, $state)];
                ++$states;
                $broken += [] === $lines ? 0 : 1;
                foreach ($lines as $message) {
                    $report[] = sprintf('%s:%d %s', $file['path'], $index + 1, $message);
                }
            }
        }
        file_put_contents($dir . '/' . self::REPORT, implode('', array_map(static fn (string $one): string => $one . "\n", $report)));

        return [$states, \count($report), $broken];
    }

    /** How many places of the four classes write a message, counted in their source. */
    public function places(): int
    {
        $count = 0;
        foreach (self::SOURCES as $class) {
            $source = (string) file_get_contents(\dirname(__DIR__) . '/Game/State/' . $class . '.php');
            $count += (int) preg_match_all(self::PLACE, $source);
        }

        return $count;
    }

    /** @return array<string, mixed> */
    private function base(string $name): array
    {
        $json = (string) file_get_contents($this->projectDir . '/' . self::STATES . '/' . $name . '.json');
        $payload = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($payload)) {
            throw new \LogicException(sprintf('The state %s is not an object.', $name));
        }
        GameState::fromArray($payload);

        return $payload;
    }

    /**
     * The value written at a path, a list index equal to the list's length appending to it.
     *
     * @param array<int|string, mixed> $payload
     * @param list<string>             $path
     *
     * @return array<int|string, mixed>
     */
    private static function edit(array $payload, array $path, mixed $value): array
    {
        $key = array_shift($path) ?? throw new \LogicException('An empty path edits nothing.');
        $key = array_is_list($payload) && ctype_digit($key) ? (int) $key : $key;
        if (!\array_key_exists($key, $payload) && !(\is_int($key) && $key === \count($payload))) {
            throw new \LogicException(sprintf('No key %s to edit.', $key));
        }
        if ([] === $path) {
            $payload[$key] = $value;

            return $payload;
        }
        $inner = $payload[$key];
        if (!\is_array($inner)) {
            throw new \LogicException(sprintf('The key %s holds no object.', $key));
        }
        $payload[$key] = self::edit($inner, $path, $value);

        return $payload;
    }

    /**
     * One case per line, so that a diff names the cases that moved.
     *
     * @param list<array<string, mixed>> $cases
     */
    private static function encode(array $cases, int $places): string
    {
        $flags = \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;
        $lines = array_map(static fn (array $case): string => '    ' . json_encode($case, $flags), $cases);
        $header = json_encode([
            'php' => \PHP_VERSION,
            'source' => 'src/Plugin/CyberpunkTCG/Game/State/GameStateInvariants.php',
            'writtenBy' => 'php bin/console cyberpunk:invariants:vector',
            'cases' => \count($cases),
            'places' => $places,
        ], $flags);

        return '{"header": ' . $header . ",\n  \"cases\": [\n" . implode(",\n", $lines) . "\n  ]\n}\n";
    }
}
