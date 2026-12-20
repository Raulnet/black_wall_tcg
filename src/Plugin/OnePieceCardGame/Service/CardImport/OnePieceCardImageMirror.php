<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Core\Game\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * **The images of an import, mirrored one after the other** (one-piece E1/4.4, ⚖️ E1-7, ⚖️ E1-9): for every
 * printing the import report names (created, updated or unchanged — one row each, 3.1.1), its image through
 * {@see OnePieceCardImageDownloader}, its thumbnail through {@see OnePieceCardThumbnailer}, then the local path in
 * `imgUrl` through {@see OnePieceCardImporter::setImageUrl()} — flushed by batches here, the importer does not.
 *
 * - **The pause is here**, the downloader never sleeps: `$delay` seconds by the injected clock before a request when
 *   a request was already sent in this run. An image already in the mirror sends none, so it costs no pause; the
 *   test for it is the downloader's own target (`PUBLIC_PATH/{impression}.{extension of the URL}`) — the file of a base
 *   printing (`OP15-001.webp`) is the one a mirror made when a row was a number, so it stays valid.
 * - **Strictly in series**: one request at a time, the downloader is synchronous.
 * - **A failure stops nothing**: it is recorded with its reason, the card keeps its remote URL.
 * - **`--limit-images`** caps the real requests; the images it leaves are `deferred`, never silently dropped.
 * - **A dry run requests nothing, writes nothing**: an image not on disk (or every image under `force`) is reported
 *   as what WOULD be downloaded.
 */
final readonly class OnePieceCardImageMirror
{
    public function __construct(
        private OnePieceCardImageDownloader $downloader,
        private OnePieceCardThumbnailer $thumbnailer,
        private OnePieceCardImporter $importer,
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
        private string $projectDir,
    ) {
    }

    /**
     * How many requests {@see mirror()} will send for these images: the ones not on disk (every one under `force`),
     * capped by the limit — what the command announces before its progress bar (ADR 0881).
     *
     * @param array<string, string> $images printing id => remote URL of its image
     */
    public function pending(array $images, OnePieceImageMirrorOptions $options): int
    {
        $pending = 0;
        foreach ($images as $number => $url) {
            $pending += $options->force || !$this->isMirrored((string) $number, $url) ? 1 : 0;
        }

        return $options->limit === null ? $pending : min($pending, $options->limit);
    }

    /**
     * @param array<string, string> $images printing id => remote URL of its image, the import report's
     * @param (callable(int): void)|null $onProgress called once per image handled, with their count, for the CLI
     */
    public function mirror(
        Game $game,
        array $images,
        OnePieceImageMirrorOptions $options,
        ?callable $onProgress = null,
    ): OnePieceImageMirrorReport {
        $report = new OnePieceImageMirrorReport($options->dryRun);
        $pending = 0;
        ksort($images, \SORT_STRING);
        foreach ($images as $number => $url) {
            if ($this->one($game, (string) $number, $url, $options, $report)
                && ++$pending % $options->batchSize === 0) {
                $this->entityManager->flush();
            }
            if ($onProgress !== null) {
                $onProgress(\count($images));
            }
        }
        if (!$options->dryRun) {
            $this->entityManager->flush();
        }

        return $report;
    }

    /** One image: skipped, deferred, counted by a dry run, or fetched after the pause; true when `imgUrl` changed. */
    private function one(
        Game $game,
        string $number,
        string $url,
        OnePieceImageMirrorOptions $options,
        OnePieceImageMirrorReport $report,
    ): bool {
        $onDisk = !$options->force && $this->isMirrored($number, $url);
        if ($onDisk && $options->dryRun) {
            $report->record($number, OnePieceImageMirrorReport::SKIPPED);

            return false;
        }
        if (!$onDisk && $options->limit !== null && $report->requests >= $options->limit) {
            $report->record($number, OnePieceImageMirrorReport::DEFERRED);

            return false;
        }
        if ($options->dryRun) {
            $report->record($number, OnePieceImageMirrorReport::DOWNLOADED);
            ++$report->requests;

            return false;
        }
        if (!$onDisk && $report->requests > 0) {
            $this->clock->sleep($options->delay);
        }

        return $this->fetch($game, $number, $url, $options->force, $report);
    }

    /** Downloads one image, derives its thumbnail, points `imgUrl` at it; true when `imgUrl` changed. */
    private function fetch(
        Game $game,
        string $number,
        string $url,
        bool $force,
        OnePieceImageMirrorReport $report,
    ): bool {
        $download = $this->downloader->download($number, $url, $force);
        $outcome = match ($download->status) {
            OnePieceImageDownloadStatus::Downloaded => OnePieceImageMirrorReport::DOWNLOADED,
            OnePieceImageDownloadStatus::Skipped => OnePieceImageMirrorReport::SKIPPED,
            OnePieceImageDownloadStatus::Failed => OnePieceImageMirrorReport::FAILED,
            OnePieceImageDownloadStatus::Refused => OnePieceImageMirrorReport::REFUSED,
        };
        $report->record($number, $outcome, $download->reason);
        if (\in_array($outcome, [OnePieceImageMirrorReport::DOWNLOADED, OnePieceImageMirrorReport::FAILED], true)) {
            ++$report->requests;
        }
        if ($download->publicPath === null) {
            return false;
        }
        try {
            $this->thumbnailer->generate($download->publicPath, $outcome === OnePieceImageMirrorReport::DOWNLOADED);
        } catch (\RuntimeException $exception) {
            $report->thumbnailFailures[$number] = $exception->getMessage();
        }
        if (!$this->importer->setImageUrl($game, $number, $download->publicPath)) {
            return false;
        }
        ++$report->imageUrlsWritten;

        return true;
    }

    /** The downloader's own target: `public` + `PUBLIC_PATH/{impression}.{extension of the URL's path}`. */
    private function isMirrored(string $number, string $url): bool
    {
        $path = parse_url($url, \PHP_URL_PATH);
        $extension = strtolower(pathinfo(\is_string($path) ? $path : '', \PATHINFO_EXTENSION));

        return $extension !== '' && is_file(
            $this->projectDir . '/public' . OnePieceCardImageDownloader::PUBLIC_PATH . '/' . $number . '.' . $extension,
        );
    }
}
