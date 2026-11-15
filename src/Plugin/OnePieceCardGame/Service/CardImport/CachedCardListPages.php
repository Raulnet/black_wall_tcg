<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **The pages of a previous fetch, read back from a directory** (one-piece E1/4.1): `index.html` for the selector,
 * `{seriesId}.html` for each Set, `retrieved-on.txt` for the day they were fetched — the layout
 * {@see OnePieceCardListHarvester} keeps them in. A missing page is a {@see CardListUnavailable}, as a Set the source
 * would not render; nothing here is ever fetched.
 */
final readonly class CachedCardListPages implements CardListPages
{
    public const INDEX = 'index';

    /** The selector of a cache taken by hand (the English pages, 2.1.6), read when there is no `index.html`. */
    public const HAND_INDEX = '_selector';

    /** The file a fetch that keeps its pages writes its day in, so a replay says when the list was read. */
    public const RETRIEVED_ON = 'retrieved-on.txt';

    public function __construct(private string $directory)
    {
        if (!is_dir($directory)) {
            throw new \InvalidArgumentException(\sprintf('Le cache « %s » n\'est pas un dossier.', $directory));
        }
    }

    public static function file(string $directory, string $page): string
    {
        return rtrim($directory, '/') . '/' . $page . '.html';
    }

    /**
     * The selector: `index.html`, else `_selector.html` — the name the English pages taken by hand on 2026-11-15 keep
     * it under (2.1.6), never written by a fetch.
     */
    public function index(): string
    {
        $byHand = !is_file(self::file($this->directory, self::INDEX))
            && is_file(self::file($this->directory, self::HAND_INDEX));

        return $this->read($byHand ? self::HAND_INDEX : self::INDEX);
    }

    public function series(string $seriesId): string
    {
        return $this->read($seriesId);
    }

    public function isRemote(string $page): bool
    {
        return false;
    }

    /** The day written by the fetch that kept these pages; `null` when it wrote none. */
    public function retrievedOn(): ?string
    {
        $file = rtrim($this->directory, '/') . '/' . self::RETRIEVED_ON;
        $day = is_file($file) ? trim((string) file_get_contents($file)) : '';
        if ($day === '') {
            return null;
        }
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        if ($parsed === false || $parsed->format('Y-m-d') !== $day) {
            throw new \InvalidArgumentException(\sprintf('%s : « %s » n\'est pas une date Y-m-d.', $file, $day));
        }

        return $day;
    }

    private function read(string $page): string
    {
        $file = self::file($this->directory, $page);
        $html = is_file($file) ? file_get_contents($file) : false;
        if ($html === false || $html === '') {
            throw new CardListUnavailable($page, \sprintf('absente du cache (%s)', $file));
        }

        return $html;
    }
}
