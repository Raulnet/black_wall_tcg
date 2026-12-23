<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/**
 * Everything that depends on the PHP engine from outside its directory, counted again at each call (cyberpunk E12/0.1).
 *
 * It reads the repository as files — no class of `Game/` is loaded, no database, no network. What each family counts
 * is `ReaderFamily::meaning()`; the sheet of each line comes from
 * [`RetirementSheets`](RetirementSheets.php#la-correspondance).
 */
final readonly class EngineReaders
{
    private const string ENGINE_TESTS = 'tests/Plugin/CyberpunkTCG/Game';
    private const string REPORT = RetirementReport::PATH;

    private RepositoryFiles $files;

    public function __construct(string $projectDir)
    {
        $this->files = new RepositoryFiles($projectDir);
    }

    /** @return list<ReaderLine> */
    public function lines(): array
    {
        $graph = EngineGraph::of($this->files);
        $chains = $graph->chains();
        $commands = $this->commands($chains, $graph->chains(true));
        $tests = $this->tests($chains);
        $references = new EngineReferences($this->files);

        return [
            ...$this->sources($chains),
            ...$tests,
            ...$this->engineTests(),
            ...$this->scripts(),
            ...array_values(array_filter(
                $commands,
                static fn (ReaderLine $line): bool => ReaderFamily::Command === $line->family,
            )),
            ...$this->targets($commands),
            ...WrittenFiles::lines($this->files, $chains),
            ...$references->documents(self::REPORT),
            ...$references->citations(),
        ];
    }

    /** @return array<string, string> the title of each sheet of the stage, by number */
    public function sheets(): array
    {
        return RetirementSheets::titles($this->files);
    }

    /** @return array<string, int> the files of `docs/` that name the engine's directory without a link, by directory */
    public function mentions(): array
    {
        return (new EngineReferences($this->files))->mentions();
    }

    /**
     * @param array<string, list<string>> $chains
     *
     * @return list<ReaderLine>
     */
    private function sources(array $chains): array
    {
        $direct = [];
        $reach = [];
        foreach ($chains as $class => $chain) {
            $path = self::pathOf($class);
            if (1 === \count($chain)) {
                $names = PhpNames::of($this->files->read($path))->under(EngineGraph::ENGINE);
                $direct[$path] = $this->line(ReaderFamily::Source, $path, self::classes(\count($names)));
            } elseif (null === $this->commandOf($path)) {
                $reach[$path] = $this->line(ReaderFamily::SourceReach, $path, self::chain($chain));
            }
        }
        ksort($direct);
        ksort($reach);

        return [...array_values($direct), ...array_values($reach)];
    }

    /**
     * @param array<string, list<string>> $chains
     *
     * @return list<ReaderLine>
     */
    private function tests(array $chains): array
    {
        $direct = [];
        $reach = [];
        foreach ($this->files->under('tests', ['php']) as $path) {
            if (str_starts_with($path, self::ENGINE_TESTS . '/')) {
                continue;
            }
            $names = PhpNames::of($this->files->read($path));
            $read = $names->under(EngineGraph::ENGINE, EngineGraph::ENGINE_TESTS);
            $through = array_filter($names->names, static fn (string $name): bool => isset($chains[$name]));
            if ([] !== $read) {
                $direct[] = $this->line(ReaderFamily::Test, $path, self::classes(\count($read)));
            } elseif ([] !== $through) {
                $reach[] = $this->line(ReaderFamily::TestReach, $path, self::chain($chains[reset($through)]));
            }
        }

        return [...$direct, ...$reach];
    }

    /** @return list<ReaderLine> */
    private function engineTests(): array
    {
        $files = [];
        $methods = [];
        foreach ($this->files->under(self::ENGINE_TESTS, ['php']) as $path) {
            $directory = \dirname($path);
            $files[$directory] = ($files[$directory] ?? 0) + 1;
            $methods[$directory] = ($methods[$directory] ?? 0)
                + (int) preg_match_all('/\bfunction test\w*\(/', $this->files->read($path));
        }
        ksort($files);
        $lines = [];
        foreach ($files as $directory => $count) {
            $detail = sprintf('%d méthodes `test…`', $methods[$directory]);
            $lines[] = new ReaderLine(ReaderFamily::EngineTest, $directory, $detail, $count, ['2.9', '3.2', '5.3']);
        }

        return $lines;
    }

    /** @return list<ReaderLine> */
    private function scripts(): array
    {
        $lines = [];
        foreach ($this->files->under('native', ['php']) as $path) {
            $names = PhpNames::of($this->files->read($path))->under('App\\');
            if ([] === $names) {
                continue;
            }
            $sheets = str_ends_with($path, '-vector.php') ? ['5.2', '5.3'] : [];
            $lines[] = new ReaderLine(ReaderFamily::Script, $path, self::classes(\count($names)), 1, $sheets);
        }

        return $lines;
    }

    /**
     * Every command that reaches the engine, by name: those that import it are lines of `src/` already, and stay here
     * for the targets that run them. A command of another game is left out — the contract would lend it our sessions.
     *
     * @param array<string, list<string>> $chains
     * @param array<string, list<string>> $byContract
     *
     * @return array<string, ReaderLine>
     */
    private function commands(array $chains, array $byContract): array
    {
        $commands = [];
        foreach ($chains + $byContract as $class => $chain) {
            $path = self::pathOf($class);
            $name = $this->commandOf($path);
            if (null === $name || (str_starts_with($path, 'src/Plugin/') && !str_contains($path, '/CyberpunkTCG/'))) {
                continue;
            }
            [$sheets, $gap] = RetirementSheets::of($path);
            $family = 1 === \count($chain) ? ReaderFamily::Source : ReaderFamily::Command;
            $commands[$name] = new ReaderLine($family, $name, self::chain($chain), 1, $sheets, $gap);
        }
        ksort($commands);

        return $commands;
    }

    /**
     * @param array<string, ReaderLine> $commands
     *
     * @return list<ReaderLine>
     */
    private function targets(array $commands): array
    {
        $lines = [];
        foreach (MakeTargets::commands($this->files->read('Makefile')) as $target => $run) {
            $reaching = array_values(array_intersect_key($commands, array_flip($run)));
            if ([] === $reaching) {
                continue;
            }
            $sheets = array_values(array_unique(array_merge(...array_map(
                static fn (ReaderLine $line): array => $line->sheets,
                $reaching,
            ))));
            sort($sheets);
            $gaps = array_filter(array_map(static fn (ReaderLine $line): ?string => $line->gap, $reaching));
            $unassigned = [] !== array_filter($reaching, static fn (ReaderLine $line): bool => $line->isUnassigned());
            $detail = implode(', ', array_map(static fn (ReaderLine $line): string => "`$line->name`", $reaching));
            $gap = $unassigned || [] === $gaps ? null : reset($gaps);
            $kept = $unassigned || null !== $gap ? [] : $sheets;
            $lines[] = new ReaderLine(ReaderFamily::Target, $target, $detail, 1, $kept, $gap);
        }

        return $lines;
    }

    private function line(ReaderFamily $family, string $path, string $detail): ReaderLine
    {
        [$sheets, $gap] = RetirementSheets::of($path);

        return new ReaderLine($family, $path, $detail, 1, $sheets, $gap);
    }

    private function commandOf(string $path): ?string
    {
        $found = preg_match('/#\[AsCommand\(\s*(?:name:\s*)?\'([^\']+)\'/', $this->files->read($path), $name);

        return 1 === $found ? $name[1] : null;
    }

    private static function pathOf(string $class): string
    {
        return 'src/' . str_replace('\\', '/', substr($class, \strlen('App\\'))) . '.php';
    }

    /** @param list<string> $chain */
    private static function chain(array $chain): string
    {
        $short = array_map(static fn (string $class): string => substr((string) strrchr($class, '\\'), 1), $chain);

        return '`' . implode('` → `', $short) . '`';
    }

    private static function classes(int $count): string
    {
        return sprintf('%d classe%s', $count, 1 < $count ? 's' : '');
    }
}
