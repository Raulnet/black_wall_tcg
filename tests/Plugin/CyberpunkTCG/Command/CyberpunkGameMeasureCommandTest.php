<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CyberpunkGameMeasureCommand;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGamePlayer;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameSpeed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeMeasure;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeParallelSpeed;
use App\Tests\Plugin\CyberpunkTCG\Native\Measure\PublishedGames;
use App\Tests\Plugin\CyberpunkTCG\Native\Measure\ServicePlayedInPhp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * `cyberpunk:game:measure` (cyberpunk E8/5.1, E8/5.2) on the tracked corpus and lists: every ordered pair replays to
 * the byte, its setup and its whole game, every game ends, and the tracked report `document/engine/measure.md` is the one the engine writes today — the guard of
 * `make cyberpunk-game-measure-check`, run by `make test` too. No database, no kernel.
 */
final class CyberpunkGameMeasureCommandTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../..';

    public function test_every_pair_replays_to_the_byte_and_the_tracked_report_is_up_to_date(): void
    {
        $tester = self::tester();

        $status = $tester->execute(['--format' => 'json', '--check' => true]);

        $display = $tester->getDisplay();
        self::assertSame(Command::SUCCESS, $status, $display);
        $runs = json_decode(substr($display, 0, (int) strrpos($display, '}') + 1), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($runs);
        self::assertCount(81, $runs['baseline']);
        self::assertCount(648, $runs['plans']);
        self::assertSame([null], array_values(array_unique(array_column(
            [...$runs['baseline'], ...$runs['plans']],
            'failure',
        ))));
        self::assertSame([3], array_values(array_unique(array_column($runs['baseline'], 'facts'))));
        self::assertCount(81, $runs['games']);
        self::assertSame([null], array_values(array_unique(array_column($runs['games'], 'failure'))));
        self::assertNotContains(null, array_column($runs['games'], 'cause'), 'every game has ended');
        self::assertSame(['baseline', 'plans', 'games'], array_keys($runs), 'no engine asked, no label');
    }

    public function test_an_unknown_format_is_refused(): void
    {
        $tester = self::tester();

        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'csv']));
    }

    public function test_a_speed_without_a_pass_is_refused(): void
    {
        $tester = self::tester();

        self::assertSame(Command::INVALID, $tester->execute(['--speed' => '0', '--engine' => 'rust']));
        self::assertStringContainsString('--speed : un nombre de passages', $tester->getDisplay());
        self::assertSame(Command::INVALID, $tester->execute(['--speed' => '0']));
        self::assertStringContainsString('--speed', $tester->getDisplay());
    }

    /** `--engine=rust --seed=4` is the report of `--seed=4`, under its label, in each format. */
    public function test_the_rust_engine_gives_the_report_of_php_labelled(): void
    {
        $label = '> Moteur : `rust` (service `engine`).';
        foreach (['json', 'markdown', 'table'] as $format) {
            $php = self::tester();
            $rust = self::tester((new ServicePlayedInPhp())->whole());

            self::assertSame(Command::SUCCESS, $php->execute(['--seed' => '4', '--format' => $format]));
            $status = $rust->execute(['--engine' => 'rust', '--seed' => '4', '--format' => $format]);

            self::assertSame(Command::SUCCESS, $status, $rust->getDisplay());
            if ('json' === $format) {
                $runs = json_decode($php->getDisplay(), true, flags: \JSON_THROW_ON_ERROR);
                self::assertSame([[4, 'gig_control_ggy', 'ola_rrg_jackie']], array_map(
                    static fn (array $run): array => [$run['seed'], $run['first'], $run['second']],
                    $runs['games'],
                ));
                self::assertSame(
                    ['engine' => 'rust'] + $runs,
                    json_decode($rust->getDisplay(), true, flags: \JSON_THROW_ON_ERROR),
                );
                continue;
            }
            [$first, $report] = explode("\n\n", $rust->getDisplay(), 2);
            self::assertStringStartsWith($label, $first);
            self::assertSame($php->getDisplay(), $report);
            self::assertStringNotContainsString($label, $php->getDisplay());
            self::assertSame('markdown' === $format, str_contains($report, '<a id="parties"></a>'));
        }
    }

    public function test_a_service_stopped_fails_and_says_so(): void
    {
        $tester = self::tester(ServicePlayedInPhp::wholeOver(
            static fn (): never => throw new TransportException('Connection refused'),
        ));

        self::assertSame(Command::FAILURE, $tester->execute(['--engine' => 'rust']));
        $display = (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
        self::assertStringContainsString('Le service Rust ne répond pas à http://engine:8080', $display);
        self::assertStringNotContainsString('Parties :', $display, 'no report, and no fall back on PHP');
    }

    /** `--speed=2 --engine=rust`: every game asked twice to `play` and nothing else, three durations, three rates. */
    public function test_the_speed_of_the_rust_engine_is_three_durations(): void
    {
        $asked = [];
        $service = static function (string $method, string $url, array $options) use (&$asked): MockResponse {
            $asked[] = basename($url);

            return PublishedGames::answer($options, 'engine;dur=2, service;dur=5');
        };
        $tester = self::tester(ServicePlayedInPhp::wholeOver($service), ServicePlayedInPhp::player($service));

        $status = $tester->execute(['--engine' => 'rust', '--speed' => '2']);

        $display = $tester->getDisplay();
        self::assertSame(Command::SUCCESS, $status, $display);
        self::assertSame(array_fill(0, 162, 'play'), $asked);
        self::assertStringContainsString('Moteur : rust', $display);
        self::assertSame(2, preg_match_all('/^ +[12] +81 +2\.000 +5\.000 +\d+\.\d{3} +500\.0 +200\.0 /m', $display));
        foreach (['Moteur seul, parties/s sur 2 passage(s) : min 500.00, médiane 500.00, max 500.00.',
            'Service seul, parties/s sur 2 passage(s) : min 200.00, médiane 200.00, max 200.00.',
            'Vu de PHP, parties/s sur 2 passage(s) : min ', 'Client : PHP '] as $line) {
            self::assertStringContainsString($line, $display);
        }
    }

    /** `--no-fingerprint`: the timed games refuse it, the same games are then asked with it, and the title says so. */
    public function test_the_speed_without_the_fingerprint_says_so(): void
    {
        $refused = 0;
        $service = static function (string $method, string $url, array $options) use (&$refused): MockResponse {
            $refused += (int) str_contains((string) $options['body'], '"fingerprint":false');

            return PublishedGames::answer($options, 'engine;dur=2, service;dur=5');
        };
        $tester = self::tester(ServicePlayedInPhp::wholeOver($service), ServicePlayedInPhp::player($service));

        $status = $tester->execute(['--engine' => 'rust', '--speed' => '1', '--no-fingerprint' => true]);

        self::assertSame(Command::SUCCESS, $status, $tester->getDisplay());
        self::assertSame(81, $refused);
        self::assertStringContainsString('une partie à la fois, sans son empreinte.', self::said($tester));
    }

    /** `--parallel=4`: the games asked at once by the client of that measure, one throughput, and the title says so. */
    public function test_the_speed_of_several_games_at_once_is_a_throughput(): void
    {
        $asked = 0;
        $service = static function (string $method, string $url, array $options) use (&$asked): MockResponse {
            ++$asked;

            return PublishedGames::answer($options, 'engine;dur=2, service;dur=5');
        };
        $tester = self::tester(parallel: $service);

        $status = $tester->execute(['--engine' => 'rust', '--speed' => '2', '--parallel' => '4']);

        $display = $tester->getDisplay();
        self::assertSame(Command::SUCCESS, $status, $display);
        self::assertSame(162, $asked);
        self::assertStringContainsString('4 partie(s) à la fois.', self::said($tester));
        self::assertSame(2, preg_match_all('/^ +[12] +81 +2\.000 +5\.000 +\d+\.\d{3} +\d+\.\d +162 /m', $display));
        self::assertStringContainsString('Vu de PHP, parties/s sur 2 passage(s) : min ', $display);

        $down = self::tester(parallel: static fn (): never => throw new TransportException('Connection refused'));
        self::assertSame(
            Command::FAILURE,
            $down->execute(['--engine' => 'rust', '--speed' => '1', '--parallel' => '4', '--no-fingerprint' => true]),
        );
        self::assertStringContainsString('ne répond pas à http://engine:8080', self::said($down));
    }

    public function test_the_speed_of_a_service_stopped_fails_and_says_so(): void
    {
        $down = static fn (): never => throw new TransportException('Connection refused');
        $tester = self::tester(null, ServicePlayedInPhp::player($down));

        self::assertSame(Command::FAILURE, $tester->execute(['--engine' => 'rust', '--speed' => '1']));
        $display = (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
        self::assertStringContainsString('Le service Rust ne répond pas à http://engine:8080', $display);
        self::assertStringNotContainsString('parties/s', $display, 'no duration, and no fall back on PHP');
    }

    public function test_a_game_the_service_does_not_play_fails(): void
    {
        $tester = self::tester(ServicePlayedInPhp::wholeOver(new MockResponse(
            '{"contract":"1.0","content":"1.0","not_migrated":{"message":"plus tard"}}',
            ['http_code' => 501],
        )));

        self::assertSame(Command::FAILURE, $tester->execute(['--engine' => 'rust', '--seed' => '80']));
        self::assertStringContainsString('not_migrated', $tester->getDisplay());
    }

    public function test_a_rust_game_that_does_not_replay_fails(): void
    {
        $alter = static fn (string $route, array $result): array
            => 'play' === $route ? ['fingerprint' => 'autre'] + $result : $result;
        $tester = self::tester((new ServicePlayedInPhp(true, $alter))->whole());

        self::assertSame(Command::FAILURE, $tester->execute(['--engine' => 'rust', '--seed' => '80']));
        self::assertStringContainsString(
            'yyr_river contre yyr_river, graine 80, partie entière : the game resumed from JSON differs.',
            (string) preg_replace('/\s+/', ' ', $tester->getDisplay()),
        );
    }

    /**
     * On a campaign of two lists, each engine writes the whole report, the same to the byte. Then the guard of the
     * native one: green on it, red on a game and a setup played otherwise, which are named, and red without a service.
     */
    public function test_the_rust_engine_writes_the_report_of_php_and_its_guard_names_what_differs(): void
    {
        $project = self::project('gig_control_ggy', 'yyr');
        $report = $project . '/src/Plugin/CyberpunkTCG/document/engine/measure.md';
        try {
            self::assertSame(Command::SUCCESS, self::tester(project: $project)->execute(['--write' => true]));
            $written = (string) file_get_contents($report);
            $options = ['--engine' => 'rust', '--check' => true];

            file_put_contents($report, '');
            $native = self::tester((new ServicePlayedInPhp())->whole(), project: $project);
            self::assertSame(Command::SUCCESS, $native->execute(['--engine' => 'rust', '--write' => true]));
            self::assertSame($written, file_get_contents($report), 'the setup and the games, unlabelled');
            self::assertStringContainsString('Durée : 36 mises en place', self::said($native));

            $same = self::tester((new ServicePlayedInPhp())->whole(), project: $project);
            self::assertSame(Command::SUCCESS, $same->execute($options), $same->getDisplay());
            self::assertStringContainsString('4 parties et 36 mises en place jouées par le moteur Rust', self::said($same));

            // The report of another game and another setup: the Rust gives its own, that seed is named and no other.
            $row = '/^(\| `yyr` \| `gig_control_ggy` \| 2 \| \d \| )(\d)/m';
            $altered = (string) preg_replace_callback(
                $row,
                static fn (array $cells): string => $cells[1] . (1 - (int) $cells[2]),
                $written,
                -1,
                $count,
            );
            self::assertSame(2, $count, 'the row of the setup and the one of the whole game');
            file_put_contents($report, $altered);
            $other = self::tester((new ServicePlayedInPhp())->whole(), project: $project);
            self::assertSame(Command::FAILURE, $other->execute($options));
            self::assertStringContainsString('2 différence(s)', self::said($other));
            self::assertStringContainsString('yyr contre gig_control_ggy, graine 2 : Vainqueur', self::said($other));
            self::assertStringContainsString('mise en place yyr contre gig_control_ggy, graine 2', self::said($other));
            self::assertSame($altered, file_get_contents($report), 'a guard writes nothing');

            $stopped = self::tester(ServicePlayedInPhp::wholeOver(
                static fn (): never => throw new TransportException('Connection refused'),
            ), project: $project);
            self::assertSame(Command::FAILURE, $stopped->execute($options));
            self::assertStringContainsString('Le service Rust ne répond pas', self::said($stopped));
            self::assertStringNotContainsString('mises en place', self::said($stopped));
            self::assertSame(Command::FAILURE, $stopped->execute(['--engine' => 'rust', '--write' => true]));
            self::assertSame($altered, file_get_contents($report), 'no measure, no report');
        } finally {
            (new Filesystem())->remove($project);
        }
    }

    /** A project of these lists alone, the corpus, the dictionaries and the CardAst linked, no report yet. */
    private static function project(string ...$lists): string
    {
        $files = new Filesystem();
        $project = sys_get_temp_dir() . '/cyberpunk-measure-' . bin2hex(random_bytes(6));
        $from = realpath(self::ROOT) . '/src/Plugin/CyberpunkTCG';
        $to = $project . '/src/Plugin/CyberpunkTCG';
        $files->mkdir([$to . '/Resources/Decks', $to . '/document/engine']);
        foreach (['Cards', 'Resources/Dictionary', 'Resources/Knowledge'] as $linked) {
            $files->symlink($from . '/' . $linked, $to . '/' . $linked);
        }
        foreach ($lists as $list) {
            $files->copy($from . '/Resources/Decks/' . $list . '.txt', $to . '/Resources/Decks/' . $list . '.txt');
        }

        return $project;
    }

    private static function said(CommandTester $tester): string
    {
        return (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
    }

    /** @param array<string, string|true> $options */
    #[DataProvider('refusedOptions')]
    public function test_an_option_that_makes_no_sense_is_refused(array $options, string $said): void
    {
        $tester = self::tester();

        self::assertSame(Command::INVALID, $tester->execute($options));
        self::assertStringContainsString($said, $tester->getDisplay());
    }

    /** @return iterable<string, array{array<string, string|true>, string}> */
    public static function refusedOptions(): iterable
    {
        yield 'an engine unknown' => [['--engine' => 'go'], '--engine : php, rust'];
        yield 'rust, --write and a seed' => [
            ['--engine' => 'rust', '--write' => true, '--seed' => '4'],
            '--write : le rapport suivi',
        ];
        yield 'rust, --speed and --write' => [
            ['--engine' => 'rust', '--speed' => '1', '--write' => true],
            '--write.',
        ];
        yield 'rust, --check and a seed' => [
            ['--engine' => 'rust', '--check' => true, '--seed' => '4'],
            '--check compare toutes les parties',
        ];
        yield 'rust, --speed and --check' => [
            ['--engine' => 'rust', '--speed' => '1', '--check' => true],
            'pas de --check',
        ];
        yield 'rust, --speed and a seed' => [['--engine' => 'rust', '--speed' => '1', '--seed' => '4'], 'pas de --seed'];
        foreach ([[], ['--speed' => '1'], ['--engine' => 'rust'], ['--engine' => 'rust', '--check' => true]] as $with) {
            yield '--no-fingerprint and ' . json_encode($with, \JSON_THROW_ON_ERROR) => [
                ['--no-fingerprint' => true] + $with,
                '--no-fingerprint : seulement avec --speed et --engine=rust',
            ];
        }
        foreach ([[], ['--speed' => '1'], ['--engine' => 'rust']] as $with) {
            yield '--parallel and ' . json_encode($with, \JSON_THROW_ON_ERROR) => [
                ['--parallel' => '4'] + $with,
                '--parallel : un nombre de parties à la fois',
            ];
        }
        foreach (['0', '-1', 'x'] as $count) {
            yield '--parallel=' . $count => [
                ['--engine' => 'rust', '--speed' => '1', '--parallel' => $count],
                '--parallel : un nombre de parties à la fois',
            ];
        }
        yield 'a seed and --speed' => [['--seed' => '4', '--speed' => '1'], 'pas de --seed'];
        yield 'a seed and --write' => [['--seed' => '4', '--write' => true], '--write : le rapport suivi'];
        yield 'a seed and --check' => [['--seed' => '4', '--check' => true], '--check compare toutes les parties'];
        yield 'a seed past the last pair' => [['--seed' => '81'], '--seed : une graine de la mesure, de 0 à 80'];
        yield 'a seed that is no number' => [['--seed' => 'x'], '--seed : une graine de la mesure, de 0 à 80'];
    }

    /** The command, its native engine never answering unless one is given. */
    private static function tester(
        ?NativeMeasure $native = null,
        ?NativeGamePlayer $timed = null,
        string $project = self::ROOT,
        ?\Closure $parallel = null,
    ): CommandTester {
        $silent = static fn (): never => self::fail('The native engine is asked.');

        return new CommandTester(new CyberpunkGameMeasureCommand(
            $project,
            $native ?? ServicePlayedInPhp::wholeOver($silent),
            new NativeGameSpeed($timed ?? ServicePlayedInPhp::player($silent)),
            new NativeParallelSpeed(
                new MockHttpClient($parallel ?? $silent),
                $timed ?? ServicePlayedInPhp::player($silent),
            ),
        ));
    }
}
