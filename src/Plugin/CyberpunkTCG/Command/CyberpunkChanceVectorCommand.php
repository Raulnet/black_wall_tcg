<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Game\Chance\SeededChance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:chance:vector` — **the tracked test vector of the engine's chance** (cyberpunk E11/1.3):
 * `native/cyberpunk/tests/chance-vector.json`, which the Rust test `chance_vector` reads back draw by draw.
 *
 * ```bash
 * php bin/console cyberpunk:chance:vector            # rewrites the vector
 * php bin/console cyberpunk:chance:vector --check    # the guard: writes nothing, fails on any difference
 * make cyberpunk-chance-vector
 * make cyberpunk-chance-vector-check
 * ```
 *
 * Every draw is made by the engine's own `SeededChance`, on a state that carries nothing but a seed and a rank: the
 * shuffle of `[0, …, n-1]` for every size from 1 to 60, and integers on ten ranges — `[1, 20]` (a d20), ranges whose
 * size is not a power of two, the whole 32-bit range and two 64-bit ranges, one of which rejects about a draw in four.
 * The file names the PHP version that drew it: a change of PHP version reddens the guard and makes it replayed.
 */
#[AsCommand(
    name: 'cyberpunk:chance:vector',
    description: 'Writes (or checks) the tracked test vector of the Cyberpunk seeded chance, read by the Rust engine',
)]
final class CyberpunkChanceVectorCommand extends Command
{
    public const string PATH = 'native/cyberpunk/tests/chance-vector.json';

    /** Eight seeds: small, of a measured game, negative, and both ends of a PHP integer. */
    private const array SEEDS = [0, 1, 7, 42, 2026, -3, \PHP_INT_MAX, \PHP_INT_MIN];

    /** @var list<array{int, int}> */
    private const array RANGES = [
        [1, 20], [0, 1], [1, 6], [0, 2], [-5, 5], [1, 1000], [0, 4_294_967_295], [0, 3_000_000_000],
        [0, 4_294_967_296], [\PHP_INT_MIN, 4_611_686_018_427_387_904],
    ];

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked vector differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $draws = self::draws();
        $vector = self::encode($draws);
        $file = $this->projectDir . '/' . self::PATH;
        if ($input->getOption('check')) {
            if (!is_file($file) || file_get_contents($file) !== $vector) {
                $io->error(self::PATH . ' is not the vector PHP ' . \PHP_VERSION . " draws.\nRewrite it by "
                    . '`make cyberpunk-chance-vector`, then replay `make cyberpunk-rust-test`.');

                return Command::FAILURE;
            }
            $io->success(sprintf('The tracked vector is the one PHP %s draws: %d draws.', \PHP_VERSION, \count($draws)));

            return Command::SUCCESS;
        }
        is_dir(\dirname($file)) || mkdir(\dirname($file), 0o775, true);
        file_put_contents($file, $vector);
        $io->writeln(sprintf('Écrit : %s (%d tirages, PHP %s)', self::PATH, \count($draws), \PHP_VERSION));

        return Command::SUCCESS;
    }

    /** @return list<array<string, mixed>> every draw, in the order of the file */
    public static function draws(): array
    {
        $chance = new SeededChance();
        $draws = [];
        foreach (self::SEEDS as $seed) {
            for ($size = 1; $size <= 60; ++$size) {
                $rank = $size % 10;
                $value = $chance->shuffle(self::state($seed, $rank), range(0, $size - 1))->value;
                $draws[] = ['seed' => $seed, 'rank' => $rank, 'shuffle' => $size, 'value' => $value];
            }
            foreach (self::RANGES as [$min, $max]) {
                foreach ([0, 1, 2, 3, 5, 8, 13, 1000] as $rank) {
                    $value = $chance->between(self::state($seed, $rank), $min, $max)->value;
                    $draws[] = ['seed' => $seed, 'rank' => $rank, 'between' => [$min, $max], 'value' => $value];
                }
            }
        }

        return $draws;
    }

    /** A state that carries the two halves of chance and nothing else: two empty seats. */
    private static function state(int $seed, int $rank): GameState
    {
        return new GameState($seed, [new SeatState(0), new SeatState(1)], randomDraws: $rank);
    }

    /**
     * One draw per line, so that a diff names the draws that moved.
     *
     * @param list<array<string, mixed>> $draws
     */
    private static function encode(array $draws): string
    {
        $lines = array_map(static fn (array $draw): string => '    ' . json_encode($draw, \JSON_THROW_ON_ERROR), $draws);
        $header = json_encode([
            'php' => \PHP_VERSION,
            'source' => 'src/Plugin/CyberpunkTCG/Game/Chance/SeededChance.php',
            'writtenBy' => 'php bin/console cyberpunk:chance:vector',
            'count' => \count($draws),
        ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);

        return '{"header": ' . $header . ",\n  \"draws\": [\n" . implode(",\n", $lines) . "\n  ]\n}\n";
    }
}
