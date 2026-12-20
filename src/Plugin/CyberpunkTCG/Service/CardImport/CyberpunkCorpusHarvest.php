<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The harvest → the tracked corpus, and what it did — the one path `cyberpunk:cards:fetch` and
 * `cyberpunk:cards:import --refresh` share, so the harvest is never written twice (ADR 0506).
 *
 * The cache answers when it has pages and no refresh is asked: zero request. A refresh, or an empty cache, asks the
 * source and overwrites the cache; a refresh also overwrites the images already on disk (ADR 0881). The image
 * requests are counted by a progress bar, its length the printings of the corpus the refresh replaces.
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
        $harvest = $refresh || !$cache->hasPages()
            ? $this->fetch($io, $cache, $refresh, $pauseMs)
            : $this->harvester->harvest($cache, false, $pauseMs);
        $corpus = CyberpunkCorpusBuilder::build($harvest->pages);
        $this->report($io, $harvest, $corpus);
        if ($corpusPath !== null) {
            $target = $this->path($corpusPath);
            file_put_contents($target, CyberpunkCorpusBuilder::encode($corpus));
            $io->text(\sprintf('Corpus écrit : %s (%d octets).', $target, filesize($target)));
        }

        return $corpus;
    }

    /** The source asked, under a progress bar: one step per image request. */
    private function fetch(
        SymfonyStyle $io,
        CyberpunkCardListCache $cache,
        bool $refresh,
        int $pauseMs,
    ): CyberpunkHarvest {
        $io->text(\sprintf(
            'Source interrogée, une requête à la fois — %s.',
            $refresh ? 'chaque image redemandée, celles du disque écrasées' : 'les images absentes demandées',
        ));
        $bar = $io->createProgressBar($refresh ? $this->printings() : 0);
        $bar->start();
        try {
            return $this->harvester->harvest($cache, $refresh, $pauseMs, static fn () => $bar->advance());
        } finally {
            $bar->finish();
            $io->newLine(2);
        }
    }

    /** How many printings the tracked corpus holds today — the length of a refresh, 0 when it cannot be read. */
    private function printings(): int
    {
        $path = $this->path(CyberpunkGame::CORPUS_PATH);
        $corpus = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return \is_array($corpus) && \is_int($corpus['printings'] ?? null) ? $corpus['printings'] : 0;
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
