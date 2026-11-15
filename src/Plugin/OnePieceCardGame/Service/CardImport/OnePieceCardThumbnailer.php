<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use RuntimeException;

/**
 * Derives a catalogue-sized WebP next to each mirrored One Piece card image (one-piece E1/2.3).
 *
 * **The path is a pure function of `Card::$imgUrl`**, no column holds it: `…/cards/OP16-001.webp` →
 * `…/cards/thumb/OP16-001.webp`. {@see self::thumbPath()} is that function and the only place that knows the
 * convention ; it answers null for anything outside the mirror (a remote URL, another game's folder), so a thumbnail
 * is never written elsewhere.
 *
 * **The same size the platform uses**, since the card screens are common: 240 px wide, the height from the source
 * ratio, WebP quality 80 — the values of the Riftbound thumbnailer, written again here and not imported (ADR 0064).
 *
 * **A missing thumbnail is not an error**: `Card::$imgUrl` stays valid on its own, and a reader that finds no
 * thumbnail falls back to the full image.
 */
final class OnePieceCardThumbnailer
{
    /** 240 px wide — twice the ~120 px a catalogue tile occupies. */
    public const WIDTH = 240;

    private const QUALITY = 80;

    private const SUB_FOLDER = 'thumb';

    /** A mirrored image's file name: a card number and one of the downloader's extensions. */
    private const FILE_PATTERN = '/^([A-Z]{2,3}[0-9]{2}|P)-[0-9]{3}\.(webp|png|jpg)$/D';

    public function __construct(private readonly string $projectDir)
    {
    }

    /** The web path of the thumbnail of a stored `Card::$imgUrl`, or null when it is not a mirrored image. */
    public function thumbPath(?string $imgPath): ?string
    {
        if ($imgPath === null || \dirname($imgPath) !== OnePieceCardImageDownloader::PUBLIC_PATH
            || preg_match(self::FILE_PATTERN, basename($imgPath)) !== 1) {
            return null;
        }

        return sprintf('%s/%s/%s.webp', \dirname($imgPath), self::SUB_FOLDER, pathinfo($imgPath, PATHINFO_FILENAME));
    }

    public function exists(?string $imgPath): bool
    {
        $thumb = $this->thumbPath($imgPath);

        return $thumb !== null && is_file($this->projectDir . '/public' . $thumb);
    }

    /**
     * Generates the thumbnail and returns its web path, or null when the path is not a mirrored image.
     *
     * @param bool $force regenerate even when the file is already there
     *
     * @throws RuntimeException when the source is missing or unreadable, or the write fails
     */
    public function generate(?string $imgPath, bool $force = false): ?string
    {
        $thumb = $this->thumbPath($imgPath);
        if ($thumb === null) {
            return null;
        }

        $target = $this->projectDir . '/public' . $thumb;
        if (!$force && is_file($target)) {
            return $thumb;
        }

        $source = $this->projectDir . '/public' . $imgPath;
        if (!is_file($source)) {
            throw new RuntimeException(sprintf('Missing card image: %s', $source));
        }

        $directory = \dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('Cannot create thumbnail directory: %s', $directory));
        }

        $this->write($source, $target);

        return $thumb;
    }

    /** Through a temporary file, for the same reason the download is. */
    private function write(string $source, string $target): void
    {
        $content = file_get_contents($source);
        $image = $content === false || $content === '' ? false : @imagecreatefromstring($content);
        if ($image === false) {
            throw new RuntimeException(sprintf('Cannot read card image: %s', $source));
        }

        $height = max(1, (int) round(imagesy($image) * self::WIDTH / imagesx($image)));
        $scaled = imagescale($image, self::WIDTH, $height, IMG_BICUBIC);
        imagedestroy($image);

        if ($scaled === false) {
            throw new RuntimeException(sprintf('Cannot scale card image: %s', $source));
        }

        $temporary = $target . '.part';
        $written = imagewebp($scaled, $temporary, self::QUALITY);
        imagedestroy($scaled);

        if (!$written || !rename($temporary, $target)) {
            @unlink($temporary);

            throw new RuntimeException(sprintf('Cannot write card thumbnail: %s', $target));
        }
    }
}
