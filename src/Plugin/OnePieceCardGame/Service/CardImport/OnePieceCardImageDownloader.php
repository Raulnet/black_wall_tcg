<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use RuntimeException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Mirrors the image of a PRINTING into `public/images/game/one_piece/cards/{impression}.{ext}`, outside the
 * repository (`.gitignore` excludes `/public/images/game/*\/cards/`), and returns the web path `Card::$imgUrl` will
 * carry — the shape the shared card templates put straight into an `<img src>` (one-piece E1/2.3, ⚖️ E1-7).
 *
 * **The caller chooses the image.** The input is a printing id (`OP16-001`, `OP16-001_p1`) and the absolute URL of
 * its image (`printings[]` of the normalized corpus, one row per printing since 3.1.1): this service reads no corpus.
 *
 * **Politeness is split.** The service sends a generic `user-agent` and the `referer` of the card list, which is all
 * the source was measured to need (0.1) ; it never sleeps — the pause between two calls is the caller's (4.4) — and
 * it is synchronous, so two downloads never run in parallel.
 *
 * **Idempotent and atomic.** A file already in the mirror is not requested again unless `force` is asked ; a download
 * goes through a temporary file renamed into place, so an interrupted run never leaves a truncated image that the next
 * run would take for a good one.
 *
 * **A failure is REPORTED, never thrown**: a status other than 200, a content type that is not the image the URL
 * names, an empty body or a transport exception give a {@see OnePieceImageDownloadStatus::Failed} result, and the
 * card keeps its remote URL. Only a broken MIRROR (a directory or a file that cannot be written) throws: it would fail
 * every card the same way, and that is not an image's failure.
 *
 * **Refused, not sanitised.** The printing id becomes a file name, so an id that is not shaped like one (the
 * pattern of `Cards.schema.json`) is refused rather than cleaned ; so is any URL that is not `https` on one of the
 * three hosts of {@see self::SOURCE_HOSTS} — the French list, since 4.1.1 the English one that serves the Sets the
 * French does not (ADR 0199), and since 4.1.2 the Asian English one that serves the numbers neither serves, whose
 * images are those of the Japanese printings —, and redirects are not followed, so a 3xx cannot lead elsewhere. The
 * hosts mirror into the same directory, under the printing id, and each image is sent the `referer` of its own list.
 */
final class OnePieceCardImageDownloader
{
    /**
     * The closed list of hosts images are fetched from — the official French list (ADR 0182), the English one
     * (ADR 0199) and the Asian English one (4.1.2, ADR 0314) — each with the page its images are linked from, sent as
     * `referer`. Any other host is refused.
     */
    public const SOURCE_HOSTS = [
        'fr.onepiece-cardgame.com' => 'https://fr.onepiece-cardgame.com/cardlist/',
        'en.onepiece-cardgame.com' => 'https://en.onepiece-cardgame.com/cardlist/',
        'asia-en.onepiece-cardgame.com' => 'https://asia-en.onepiece-cardgame.com/cardlist/',
    ];

    /** A generic client name: nothing that identifies the person running the import. */
    public const USER_AGENT = 'Mozilla/5.0 (compatible; card-image-mirror)';

    /** Web path of the mirror, relative to `public/`. */
    public const PUBLIC_PATH = '/images/game/one_piece/cards';

    /** A printing id of `Cards.schema.json` (`printings[].id`: a number, then `_pN` or `_rN`), anchored at both ends. */
    private const NUMBER_PATTERN = '/^([A-Z]{2,3}[0-9]{2}|P)-[0-9]{3}(_[pr][0-9]+)?$/D';

    /** The closed list of extensions, and the content type each must be served with. `webp` is 155 of 155 (0.1). */
    private const CONTENT_TYPES = ['webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg'];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $projectDir,
    ) {
    }

    /**
     * @param string $number   the printing id, `OP16-001` or `OP16-001_p1` — the file name of the mirrored image
     * @param string $imageUrl the absolute URL of its base printing, version parameter included
     * @param bool   $force    request it again even when the mirror already holds it
     *
     * @throws RuntimeException only when the mirror itself cannot be written
     */
    public function download(string $number, string $imageUrl, bool $force = false): OnePieceImageDownload
    {
        $refusal = $this->refusal($number, $imageUrl);
        if ($refusal !== null) {
            return OnePieceImageDownload::refused($refusal);
        }

        $extension = $this->extension($imageUrl);
        $contentType = self::CONTENT_TYPES[$extension] ?? null;
        if ($contentType === null) {
            $accepted = implode(', ', array_keys(self::CONTENT_TYPES));

            return OnePieceImageDownload::refused(
                sprintf('« %s » ne nomme aucune extension d\'image acceptée (%s)', $imageUrl, $accepted),
            );
        }

        $publicPath = self::PUBLIC_PATH . '/' . $number . '.' . $extension;
        $target = $this->projectDir . '/public' . $publicPath;

        if (!$force && is_file($target)) {
            return OnePieceImageDownload::skipped($publicPath);
        }

        $failure = $this->fetchInto($imageUrl, $contentType, $target);

        return $failure === null
            ? OnePieceImageDownload::downloaded($publicPath)
            : OnePieceImageDownload::failed($failure);
    }

    private function refusal(string $number, string $imageUrl): ?string
    {
        if (preg_match(self::NUMBER_PATTERN, $number) !== 1) {
            return sprintf('« %s » n\'a pas la forme d\'un identifiant d\'impression', $number);
        }

        if (self::referer($imageUrl) === null) {
            $hosts = implode(' ou ', array_keys(self::SOURCE_HOSTS));

            return sprintf('« %s » n\'est pas une URL https de %s', $imageUrl, $hosts);
        }

        return null;
    }

    /** The `referer` of the list that URL's host serves, `null` when it is not an `https` URL of one of the three. */
    private static function referer(string $imageUrl): ?string
    {
        $parts = parse_url($imageUrl);
        if (!\is_array($parts) || ($parts['scheme'] ?? null) !== 'https'
            || isset($parts['port']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return self::SOURCE_HOSTS[$parts['host'] ?? ''] ?? null;
    }

    /** The extension of the URL's PATH, lower-cased — the `?version` query is not part of the file name. */
    private function extension(string $imageUrl): string
    {
        $path = parse_url($imageUrl, PHP_URL_PATH);

        return strtolower(pathinfo(\is_string($path) ? $path : '', PATHINFO_EXTENSION));
    }

    /** Returns the reason of a failure, or null once the file is in place. */
    private function fetchInto(string $imageUrl, string $contentType, string $target): ?string
    {
        try {
            $response = $this->httpClient->request('GET', $imageUrl, [
                'headers' => ['user-agent' => self::USER_AGENT, 'referer' => (string) self::referer($imageUrl)],
                'max_redirects' => 0,
                'timeout' => 30,
            ]);
            $status = $response->getStatusCode();
            if ($status !== 200) {
                return sprintf('statut HTTP %d pour %s', $status, $imageUrl);
            }

            $header = $response->getHeaders(false)['content-type'][0] ?? '';
            $served = strtolower(trim(explode(';', $header)[0]));
            if ($served !== $contentType) {
                return sprintf('type de contenu « %s » au lieu de « %s » pour %s', $served, $contentType, $imageUrl);
            }

            $content = $response->getContent(false);
        } catch (ExceptionInterface $exception) {
            return sprintf('échec du transfert de %s : %s', $imageUrl, $exception->getMessage());
        }

        if ($content === '') {
            return sprintf('corps vide pour %s', $imageUrl);
        }

        $this->write($target, $content);

        return null;
    }

    /** Through a temporary file renamed into place: a half-written image is never under its final name. */
    private function write(string $target, string $content): void
    {
        $directory = \dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('Cannot create image directory: %s', $directory));
        }

        $temporary = $target . '.part';
        if (file_put_contents($temporary, $content) === false || !rename($temporary, $target)) {
            @unlink($temporary);

            throw new RuntimeException(sprintf('Cannot write card image: %s', $target));
        }
    }
}
