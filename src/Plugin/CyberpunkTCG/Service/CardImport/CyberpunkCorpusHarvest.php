<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The harvest → the tracked corpus, and what it did — the one path `cyberpunk:cards:fetch` and
 * `cyberpunk:cards:import --refresh` share, so the harvest is never written twice (ADR 0506).
 *
 * The cache answers when it has pages and no refresh is asked: zero request. A refresh, or an empty cache, asks the
 * source and overwrites the cache.
 */
final readonly class CyberpunkCorpusHarvest
{
    public function __construct(private string $projectDir, private CyberpunkCardHarvester $harvester)
    {
    }

    /**
     * @param bool $replayOnly the cache MUST answer (`--from-cache`): an empty one is refused, never fetched into
     * @param string|null $corpusPath null: write no corpus (a dry run)
     * @return array{total: int, printings: int}
     */
    public function run(
        SymfonyStyle $io,
        string $cacheDirectory,
        bool $refresh,
        bool $replayOnly,
        int $pauseMs,
        ?string $corpusPath,
    ): array {
        $cache = new CyberpunkCardListCache($this->path($cacheDirectory));
        if ($replayOnly && !$cache->hasPages()) {
            throw new \InvalidArgumentException(\sprintf('Aucune page en cache dans « %s ».', $cache->directory()));
        }
        $harvest = $this->harvester->harvest($cache, $refresh, $pauseMs);
        $corpus = CyberpunkCorpusBuilder::build($harvest->pages);
        $this->report($io, $harvest, $corpus);
        if ($corpusPath !== null) {
            $target = $this->path($corpusPath);
            file_put_contents($target, CyberpunkCorpusBuilder::encode($corpus));
            $io->text(\sprintf('Corpus écrit : %s (%d octets).', $target, filesize($target)));
        }

        return $corpus;
    }

    private function path(string $path): string
    {
        return str_starts_with($path, '/') ? $path : $this->projectDir . '/' . $path;
    }

    /** @param array{total: int, printings: int} $corpus */
    private function report(SymfonyStyle $io, CyberpunkHarvest $harvest, array $corpus): void
    {
        $io->text(\sprintf(
            '%s : %d page(s), %d carte(s), %d impression(s).',
            $harvest->fromCache ? 'Cache relu, aucune requête' : 'Source interrogée, cache réécrit',
            \count($harvest->pages),
            $corpus['total'],
            $corpus['printings'],
        ));
        $io->text(\sprintf(
            'Images : %d téléchargée(s), %d déjà présente(s), %d manquante(s).',
            \count($harvest->imagesDownloaded),
            $harvest->imagesPresent,
            \count($harvest->imagesFailed),
        ));
        foreach ($harvest->imagesFailed as $file => $reason) {
            $io->text(\sprintf('  manquante : %s — %s', $file, $reason));
        }
    }
}
