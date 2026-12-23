<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Schema\ScenarioSchema;

/**
 * The files of the export, from the tape (cyberpunk E12/2.9): one per case and per book under {@see DIRECTORY}, the
 * only directory the Rust sees, and the register {@see REGISTER}, which says of each test of the engine how many cases it
 * gives, or why none ({@see ScenarioAbsence}). It reads the tape and never the engine: the same tape gives the same
 * bytes.
 *
 * Every case and every book holds its schema ({@see ScenarioSchema}), or nothing is written.
 */
final class ScenarioExport
{
    public const string DIRECTORY = 'native/cyberpunk/tests/scenarios';
    public const string REGISTER = 'resources/engine-scenarios/cyberpunk_tcg.json';
    private const string FORMAT = '1.0';
    private const int JSON = \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;

    /** @var array<string, array<string, mixed>> by path under the directory, `cards` still the rank of a book */
    private array $cases = [];

    /** @var array<string, array{cases: int, effects: bool}> by test class and method */
    private array $methods = [];

    private int $twice = 0;

    private ScenarioBooks $books;

    /** @param iterable<string> $tape one test per line, in the order they ran */
    public function __construct(iterable $tape)
    {
        $this->books = new ScenarioBooks();
        foreach ($tape as $line) {
            /** @var array<string, mixed> $test */
            $test = json_decode($line, true, 512, \JSON_THROW_ON_ERROR);
            $this->test($test);
        }
    }

    /** @return array<string, string> by path from the root of the repository, what each file holds */
    public function files(): array
    {
        $files = [];
        $books = $this->books->written();
        foreach ($books as $book) {
            $path = sprintf('%s/books/%s.json', self::DIRECTORY, $book['name']);
            self::held($path, ScenarioSchema::bookViolations(['format' => self::FORMAT, 'cards' => $book['cards']]));
            $files[$path] = self::document(['format' => self::FORMAT], 'cards', $book['cards']);
        }
        foreach ($this->cases as $name => $case) {
            $path = self::DIRECTORY . '/' . $name;
            $case['cards'] = \is_int($case['cards']) ? $books[$case['cards']]['name'] : $case['cards'];
            self::held($path, ScenarioSchema::violations($case));
            $files[$path] = self::document(array_diff_key($case, ['gestures' => 0]), 'gestures', $case['gestures']);
        }
        $files[self::REGISTER] = $this->register(\count($books));

        return $files;
    }

    /** @return array{methods: int, exported: int, absent: int, cases: int, twice: int, byCause: array<string, int>} */
    public function counts(): array
    {
        $exported = \count(array_filter($this->methods, static fn (array $method): bool => $method['cases'] > 0));
        $causes = array_count_values(array_filter(array_map(
            fn (string $name): ?string => self::absence($name, $this->methods[$name])?->value,
            array_keys($this->methods),
        )));
        ksort($causes);

        return [
            'methods' => \count($this->methods),
            'exported' => $exported,
            'absent' => \count($this->methods) - $exported,
            'cases' => \count($this->cases),
            'twice' => $this->twice,
            'byCause' => $causes,
        ];
    }

    /** @param array<string, mixed> $test one line of the tape */
    private function test(array $test): void
    {
        $method = $test['test'] . '::' . $test['method'];
        $this->methods[$method] ??= ['cases' => 0, 'effects' => false];
        $this->methods[$method]['cases'] += \count($test['cases']);
        $this->methods[$method]['effects'] = $this->methods[$method]['effects'] || $test['effects'];
        $this->twice += $test['twice'];
        foreach ($test['cases'] as $rank => $case) {
            $file = self::file($test, $rank + 1);
            if (isset($this->cases[$file])) {
                throw new \LogicException(sprintf('Two cases are written to %s.', $file));
            }
            $data = null === $test['data'] ? '' : sprintf(' [%s]', $test['data']);
            $this->cases[$file] = [
                'format' => self::FORMAT,
                'name' => sprintf('%s%s#%d', $method, $data, $rank + 1),
                'cards' => match ($case['reads']['mode']) {
                    'none' => false,
                    'corpus' => null,
                    default => $this->books->join($case['reads']['mode'], $case['reads']['cards']),
                },
                'declared' => $case['declared'],
                'start' => $case['start'],
                'gestures' => $case['gestures'],
            ];
        }
    }

    /** @param array<string, mixed> $test */
    private static function file(array $test, int $rank): string
    {
        $name = str_replace('_', '-', substr($test['method'], \strlen('test_')));
        if (null !== $test['data']) {
            $name .= '--' . trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($test['data'])), '-');
        }

        return sprintf('%s/%s-%d.json', $test['test'], $name, $rank);
    }

    private function register(int $books): string
    {
        $counts = $this->counts();
        $causes = [];
        foreach ($counts['byCause'] as $cause => $count) {
            $causes[$cause] = ['methods' => $count, 'says' => ScenarioAbsence::from($cause)->says()];
        }
        $methods = [];
        foreach ($this->methods as $name => $method) {
            $absence = self::absence($name, $method);
            $methods[] = ['method' => $name] + (null === $absence
                ? ['cases' => $method['cases']] + ($method['effects'] ? ['besides' => 'effects_engine'] : [])
                : ['absent' => $absence->value]);
        }

        return self::document([
            'writtenBy' => 'php bin/console cyberpunk:scenario:export',
            'total' => array_diff_key($counts, ['byCause' => 0]) + ['books' => $books],
            'absent' => $causes,
        ], 'methods', $methods);
    }

    /** @param array{cases: int, effects: bool} $method */
    private static function absence(string $name, array $method): ?ScenarioAbsence
    {
        return $method['cases'] > 0
            ? null
            : ScenarioAbsence::of((string) strstr($name, '::', true), $method['effects']);
    }

    /** @param list<string> $violations */
    private static function held(string $path, array $violations): void
    {
        if ([] !== $violations) {
            throw new \RuntimeException(sprintf("%s leaves its schema:\n%s", $path, implode("\n", $violations)));
        }
    }

    /**
     * One key per line, then one line per entry of the list: a gesture, a card or a test that moves is a line of diff.
     *
     * @param array<string, mixed>       $head
     * @param list<array<string, mixed>> $entries
     */
    private static function document(array $head, string $key, array $entries): string
    {
        $written = "{\n";
        foreach ($head as $name => $value) {
            $written .= sprintf("  \"%s\": %s,\n", $name, json_encode($value, self::JSON));
        }
        $lines = array_map(static fn (array $entry): string => '    ' . json_encode($entry, self::JSON), $entries);

        return $written . sprintf("  \"%s\": [\n%s\n  ]\n}\n", $key, implode(",\n", $lines));
    }
}
