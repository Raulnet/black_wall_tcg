<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\CardImport;

use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Mirrors the remote card artwork into `public/images/game/riftbound/cards` so the app
 * serves its own images instead of hot-linking the publisher CDN.
 *
 * A card is downloaded only when its file is missing, which makes re-running the import
 * cheap: the first run fetches ~950 images, the next ones fetch none. The flip side is
 * that changing the width does NOT touch what is already on disk — the import's `--refresh`
 * downloads again and overwrites (ADR 0881).
 */
final class RiftboundCardImageDownloader
{
    /**
     * Half of the printed 744px width: sharp up to ~244px on a retina screen, and roughly
     * 464KB per card instead of 827KB for the original.
     */
    public const DEFAULT_WIDTH = 488;

    /** Web path of the mirror, relative to `public/`. */
    private const PUBLIC_PATH = '/images/game/riftbound/cards';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $projectDir,
    ) {
    }

    public function exists(string $cardId, string $remoteUrl): bool
    {
        return is_file($this->absolutePath($cardId, $remoteUrl));
    }

    /** Path to store in `Card::$imgUrl` — directly usable as an `<img src>`. */
    public function publicPath(string $cardId, string $remoteUrl): string
    {
        return self::PUBLIC_PATH . '/' . $this->fileName($cardId, $remoteUrl);
    }

    /**
     * Downloads through a temporary file so an interrupted run never leaves a truncated
     * image behind — it would look "already downloaded" on every later run.
     *
     * @param int $width pixel width asked from the CDN; 0 keeps the printed original
     *
     * @throws RuntimeException when the directory, the transfer or the write fails
     */
    public function download(string $cardId, string $remoteUrl, int $width = self::DEFAULT_WIDTH): void
    {
        $target = $this->absolutePath($cardId, $remoteUrl);
        $this->ensureDirectory(\dirname($target));

        $source = $this->variantUrl($remoteUrl, $width);
        $content = $this->httpClient->request('GET', $source, ['timeout' => 30])->getContent();

        $temporary = $target . '.part';
        if (file_put_contents($temporary, $content) === false || !rename($temporary, $target)) {
            @unlink($temporary);

            throw new RuntimeException(sprintf('Cannot write card image: %s', $target));
        }
    }

    /**
     * The artwork is served by a Sanity image CDN, which resizes and re-encodes on the fly
     * from query parameters. `fm=png` is explicit so the stored file always matches the
     * `.png` name we give it, whatever the source format.
     */
    private function variantUrl(string $remoteUrl, int $width): string
    {
        if ($width <= 0) {
            return $remoteUrl;
        }

        $separator = str_contains($remoteUrl, '?') ? '&' : '?';

        return $remoteUrl . $separator . http_build_query(['w' => $width, 'fm' => 'png']);
    }

    private function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('Cannot create image directory: %s', $directory));
        }
    }

    private function absolutePath(string $cardId, string $remoteUrl): string
    {
        return $this->projectDir . '/public' . $this->publicPath($cardId, $remoteUrl);
    }

    /**
     * The card id is already a safe slug (`unl-131-219`); the extension comes from the
     * remote path, with `png` as the fallback for query-string-only URLs.
     */
    private function fileName(string $cardId, string $remoteUrl): string
    {
        $path = parse_url($remoteUrl, PHP_URL_PATH);
        $extension = strtolower(pathinfo(is_string($path) ? $path : '', PATHINFO_EXTENSION));

        if (preg_match('/^[a-z0-9]{2,4}$/', $extension) !== 1) {
            $extension = 'png';
        }

        return $cardId . '.' . $extension;
    }
}
