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
 * - **The run can be followed**: {@see pending()} counts the requests a run will send, and `$onRequest` is called
 *   after each one — what the command's progress bar is made of (ADR 0881).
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
     * capped by the limit.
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
     * @param (\Closure(): void)|null $onRequest called after each real request, downloaded or failed
     */
    public function mirror(
        Game $game,
        array $images,
        OnePieceImageMirrorOptions $options,
        ?\Closure $onRequest = null,
    ): OnePieceImageMirrorReport {
        $report = new OnePieceImageMirrorReport($options->dryRun);
        $pending = 0;
        ksort($images, \SORT_STRING);
        foreach ($images as $number => $url) {
            $number = (string) $number;
            $onDisk = !$options->force && $this->isMirrored($number, $url);
            if ($onDisk && $options->dryRun) {
                $report->record($number, OnePieceImageMirrorReport::SKIPPED);

                continue;
            }
            if (!$onDisk && $options->limit !== null && $report->requests >= $options->limit) {
                $report->record($number, OnePieceImageMirrorReport::DEFERRED);

                continue;
            }
            if ($options->dryRun) {
                $report->record($number, OnePieceImageMirrorReport::DOWNLOADED);
                ++$report->requests;

                continue;
            }
            if (!$onDisk && $report->requests > 0) {
                $this->clock->sleep($options->delay);
            }
            $requests = $report->requests;
            if ($this->fetch($game, $number, $url, $options->force, $report)
                && ++$pending % $options->batchSize === 0) {
                $this->entityManager->flush();
            }
            if ($onRequest !== null && $report->requests > $requests) {
                $onRequest();
            }
        }
        if (!$options->dryRun) {
            $this->entityManager->flush();
        }

        return $report;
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
