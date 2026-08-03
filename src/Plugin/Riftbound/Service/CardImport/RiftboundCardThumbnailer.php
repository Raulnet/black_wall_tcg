<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\CardImport;

use RuntimeException;

/**
 * Derives a catalogue-sized WebP next to each mirrored card image.
 *
 * **Why this exists at all.** The mirror stores 488×681 PNGs at ~470 KB each. That is the
 * right size for a card page showing one card; it is the wrong size for a deck builder
 * catalogue showing sixty, which would be **28 MB of images per page**. Measured on this
 * corpus, the 240px WebP below is 12.8 KB — the same page becomes ~770 KB, and the whole
 * 1181-card corpus 14.5 MB.
 *
 * **Why no database column.** The thumbnail path is a pure function of `Card::$imgUrl`
 * (`…/cards/ogn-001-298.png` → `…/cards/thumb/ogn-001-298.webp`), so storing it would add a
 * second copy of a fact the first one already determines — and a migration, and a re-import
 * to backfill it. `thumbPath()` is that function, and it is the only place that knows the
 * convention.
 *
 * **A missing thumbnail is not an error.** `Card::$imgUrl` stays valid on its own, so a
 * caller that cannot find the thumbnail falls back to the full image: a corpus imported
 * before this class existed shows a heavy catalogue, never a broken one.
 */
final class RiftboundCardThumbnailer
{
    /**
     * 240px wide — twice the ~120px a catalogue tile occupies, so it stays sharp on a
     * retina screen without paying for the printed resolution.
     */
    public const WIDTH = 240;

    /**
     * Quality 80: below it the card frame's thin neon rules start to ring, above it the
     * file grows without a visible gain at this size.
     */
    private const QUALITY = 80;

    /** Sub-folder of the mirror, so `ls` on the mirror still lists one file per card. */
    private const SUB_FOLDER = 'thumb';

    public function __construct(private readonly string $projectDir)
    {
    }

    /**
     * The web path of the thumbnail for a stored `Card::$imgUrl`, or null when the source
     * path is not one this class can derive from (an absolute remote url, say).
     */
    public function thumbPath(?string $imgPath): ?string
    {
        if ($imgPath === null || !str_starts_with($imgPath, '/')) {
            return null;
        }

        $directory = \dirname($imgPath);
        $name = pathinfo($imgPath, PATHINFO_FILENAME);

        return $name === '' ? null : sprintf('%s/%s/%s.webp', $directory, self::SUB_FOLDER, $name);
    }

    public function exists(?string $imgPath): bool
    {
        $thumb = $this->thumbPath($imgPath);

        return $thumb !== null && is_file($this->projectDir . '/public' . $thumb);
    }

    /**
     * Generates the thumbnail, and returns its web path.
     *
     * @param bool $force regenerate even when the file is already there — the normal run
     *                    skips existing files, which is what makes it cheap to re-run
     *
     * @throws RuntimeException when the source is unreadable or the write fails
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

        $this->ensureDirectory(\dirname($target));
        $this->write($source, $target);

        return $thumb;
    }

    /**
     * Written through a temporary file for the same reason the download is: an interrupted
     * run must not leave a truncated image that every later run then treats as done.
     */
    private function write(string $source, string $target): void
    {
        $image = @imagecreatefrompng($source);
        if ($image === false) {
            throw new RuntimeException(sprintf('Cannot read card image: %s', $source));
        }

        // Height from the source ratio rather than a constant: battlefields are printed in
        // landscape, and a forced portrait box would crop them.
        $height = (int) round(imagesy($image) * self::WIDTH / imagesx($image));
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

    private function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('Cannot create thumbnail directory: %s', $directory));
        }
    }
}
