<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * The mirrored images: one file per printing, `{printing id}.{extension}`, under
 * `public/images/game/cyberpunk_tcg/cards/` — gitignored (`/public/images/game/*\/cards/`), never in the corpus.
 * An empty file is not an image: {@see has()} does not count it, so the next import asks for it again.
 */
final readonly class CyberpunkCardImages
{
    private const FILE = '/^[A-Za-z0-9-]+\.[a-z0-9]{2,5}$/D';

    public function __construct(private string $projectDir)
    {
    }

    /** The file name the corpus records for a printing, its extension read in the source URL's path. */
    public static function fileName(string $printingId, ?string $url): string
    {
        $path = \is_string($url) ? (string) parse_url($url, \PHP_URL_PATH) : '';
        $extension = strtolower(pathinfo($path, \PATHINFO_EXTENSION));

        return $printingId . '.' . (preg_match('/^[a-z0-9]{2,5}$/D', $extension) === 1 ? $extension : 'webp');
    }

    /** The web path `Card::$imgUrl` holds once the file is on disk. */
    public static function webPath(string $file): string
    {
        return CyberpunkGame::IMAGE_PATH . '/' . $file;
    }

    public function has(string $file): bool
    {
        $path = $this->path($file);

        return is_file($path) && filesize($path) > 0;
    }

    /**
     * Written whole or not at all: the bytes go to a `.part` beside the file, then take its name — an interrupted or
     * short write never leaves a truncated image that {@see has()} would take for a mirrored one.
     *
     * @throws CyberpunkCardImageUnwritable when the folder cannot be created or the file cannot be written
     */
    public function write(string $file, string $bytes): void
    {
        $path = $this->path($file);
        $directory = \dirname($path);
        if (!is_dir($directory) && !@mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new CyberpunkCardImageUnwritable(\sprintf('Impossible de créer « %s ».', $directory));
        }
        $part = $path . '.part';
        if (@file_put_contents($part, $bytes) !== \strlen($bytes) || !@rename($part, $path)) {
            @unlink($part);

            throw new CyberpunkCardImageUnwritable(\sprintf('Impossible d\'écrire « %s ».', $path));
        }
    }

    private function path(string $file): string
    {
        if (preg_match(self::FILE, $file) !== 1) {
            throw new \InvalidArgumentException(\sprintf('Nom d\'image refusé : « %s ».', $file));
        }

        return $this->projectDir . '/public' . CyberpunkGame::IMAGE_PATH . '/' . $file;
    }
}
