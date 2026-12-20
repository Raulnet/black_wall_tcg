<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The images of a corpus that the disk does not hold, brought before its import (ADR 0881): what
 * `cyberpunk:game:create` and `cyberpunk:cards:import` do by default, under a progress bar.
 *
 * **Zero request when nothing is missing.** Otherwise the source's pages are asked again — the signed URL of an image
 * lives five minutes, so the cache cannot give it — and only the missing files are downloaded; neither the cache nor
 * the tracked corpus is written. **A source that does not answer fails nothing**: it is said, the import goes on, and
 * its report names the printings left without an image.
 */
final readonly class CyberpunkImageMirror
{
    public function __construct(private CyberpunkCardHarvester $harvester, private CyberpunkCardImages $images)
    {
    }

    /**
     * @param array<string, mixed> $corpus
     * @param int $pauseMs between two requests, page or image
     */
    public function run(SymfonyStyle $io, array $corpus, int $pauseMs, bool $dryRun): void
    {
        $missing = $this->missing($corpus);
        if ($missing === []) {
            return;
        }
        if ($dryRun) {
            $io->text(\sprintf('(à blanc) Images : %d absente(s) du disque, non demandée(s).', \count($missing)));

            return;
        }
        $io->text(\sprintf(
            'Images : %d absente(s) du disque, demandée(s) à la source, une requête à la fois.',
            \count($missing),
        ));
        $bar = $io->createProgressBar(\count($missing));
        $bar->start();
        try {
            $harvest = $this->harvester->mirror($missing, $pauseMs, static fn () => $bar->advance());
        } catch (CyberpunkCardListUnavailable | \InvalidArgumentException | \JsonException $exception) {
            $io->newLine(2);
            $io->warning(\sprintf(
                'Images : la source ne répond pas (%s). L\'import continue.',
                $exception->getMessage(),
            ));

            return;
        }
        $bar->finish();
        $io->newLine(2);
        $io->text(\sprintf(
            'Images : %d téléchargée(s), %d en échec.',
            \count($harvest->imagesDownloaded),
            \count($harvest->imagesFailed),
        ));
        foreach ($harvest->imagesFailed as $file => $reason) {
            $io->text(\sprintf('  manquante : %s — %s', $file, $reason));
        }
    }

    /**
     * @param array<string, mixed> $corpus
     * @return array<string, string> printing id => the file its corpus names, for the ones not on disk
     */
    private function missing(array $corpus): array
    {
        $missing = [];
        foreach (\is_array($corpus['cards'] ?? null) ? $corpus['cards'] : [] as $card) {
            $printings = \is_array($card) && \is_array($card['printings'] ?? null) ? $card['printings'] : [];
            foreach ($printings as $printing) {
                $id = \is_array($printing) ? ($printing['id'] ?? null) : null;
                $file = \is_array($printing) ? ($printing['image'] ?? null) : null;
                if (\is_string($id) && \is_string($file) && !$this->images->has($file)) {
                    $missing[$id] = $file;
                }
            }
        }

        return $missing;
    }
}
