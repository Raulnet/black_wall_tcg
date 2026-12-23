<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/**
 * What names the engine's directory without running it: the documentation, and the comments of the code (cyberpunk
 * E12/0.1). `../Game/` is read inside this plugin only — two other games have a `Game/` of their own.
 */
final readonly class EngineReferences
{
    private const string NAMED = '/CyberpunkTCG(?:\/|\\\\{1,2})Game\b/';
    private const string LINKED = '/\]\([^)\s]*CyberpunkTCG\/Game\//';
    private const string RELATIVE = '/\.\.\/Game\//';
    private const string CITATION_GAP = 'un commentaire qui mènera à un fichier supprimé : la 5.3 réécrit la '
        . 'documentation, elle ne nomme pas les commentaires du code';

    public function __construct(private RepositoryFiles $files)
    {
    }

    /** @return list<ReaderLine> one line per directory: current documentation that names it, stories that link to it */
    public function documents(string $report): array
    {
        $counts = [];
        foreach ([...$this->current(), ...$this->files->under('docs', ['md'])] as $path) {
            $pattern = str_starts_with($path, 'docs/') ? self::LINKED : self::NAMED;
            if ($path !== $report && $this->cites($path, $pattern)) {
                $counts[\dirname($path)] = ($counts[\dirname($path)] ?? 0) + 1;
            }
        }
        ksort($counts);
        $lines = [];
        foreach ($counts as $directory => $count) {
            $detail = str_starts_with($directory, 'docs') ? 'un lien y mène' : 'le cite';
            $name = '.' === $directory ? '(racine)' : $directory;
            $lines[] = new ReaderLine(ReaderFamily::Document, $name, $detail, $count, ['5.3']);
        }

        return $lines;
    }

    /** @return array<string, int> */
    public function mentions(): array
    {
        $counts = [];
        foreach ($this->files->under('docs', ['md']) as $path) {
            if ($this->cites($path, self::NAMED) && !$this->cites($path, self::LINKED)) {
                $counts[\dirname($path)] = ($counts[\dirname($path)] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /** @return list<ReaderLine> one line per directory: the code whose comments name it and that does not import it */
    public function citations(): array
    {
        $counts = [];
        $code = ['php', 'rs', 'js', 'twig', 'yaml', 'py', 'toml', 'mk'];
        foreach (['src', 'tests', 'native', 'config', 'templates', 'public/js', 'tools'] as $root) {
            foreach ($this->files->under($root, $code) as $path) {
                if (!$this->isSkipped($path) && $this->cites($path, self::NAMED) && !$this->imports($path)) {
                    $counts[\dirname($path)] = ($counts[\dirname($path)] ?? 0) + 1;
                }
            }
        }
        ksort($counts);
        $lines = [];
        foreach ($counts as $directory => $count) {
            $lines[] = new ReaderLine(
                ReaderFamily::Citation,
                $directory,
                'en commentaire',
                $count,
                [],
                self::CITATION_GAP,
            );
        }

        return $lines;
    }

    /** @return list<string> */
    private function current(): array
    {
        return [
            ...array_filter(['CLAUDE.md', 'README.md'], $this->files->exists(...)),
            ...$this->files->under('.agent', ['md']),
            ...$this->files->under('native', ['md']),
            ...$this->files->under('src', ['md']),
        ];
    }

    private function cites(string $path, string $pattern): bool
    {
        $text = $this->files->read($path);

        return 1 === preg_match($pattern, $text)
            || (str_contains($path, 'Plugin/CyberpunkTCG/') && 1 === preg_match(self::RELATIVE, $text));
    }

    private function imports(string $path): bool
    {
        return str_ends_with($path, '.php') && [] !== PhpNames::of($this->files->read($path))
            ->under(EngineGraph::ENGINE, EngineGraph::ENGINE_TESTS);
    }

    private function isSkipped(string $path): bool
    {
        if (str_contains($path, 'Plugin/CyberpunkTCG/Game/')) {
            return true;
        }
        foreach (RetirementSheets::OWN as $own) {
            if (str_contains($path, $own)) {
                return true;
            }
        }

        return false;
    }
}
