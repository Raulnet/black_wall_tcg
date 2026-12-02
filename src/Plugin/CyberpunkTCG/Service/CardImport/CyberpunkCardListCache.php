<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * The harvest's cache: one file per page of the card list, VERBATIM (`page-0040.json`), in a gitignored directory
 * (`var/cyberpunk/cardlist-cache` by default). It is what `--from-cache` replays without any request, and it keeps the
 * signed image URLs the tracked corpus never carries.
 */
final readonly class CyberpunkCardListCache
{
    public const DEFAULT_DIRECTORY = 'var/cyberpunk/cardlist-cache';

    public function __construct(private string $directory)
    {
    }

    public function directory(): string
    {
        return $this->directory;
    }

    public function write(int $offset, string $body): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException(\sprintf('Impossible de créer « %s ».', $this->directory));
        }
        file_put_contents(\sprintf('%s/page-%04d.json', $this->directory, $offset), $body);
    }

    /**
     * Every cached page, decoded, in offset order; a page that is not the list's envelope is refused.
     *
     * @return list<array<string, mixed>>
     */
    public function pages(): array
    {
        $files = glob($this->directory . '/page-*.json') ?: [];
        if ($files === []) {
            throw new \InvalidArgumentException(\sprintf('Aucune page en cache dans « %s ».', $this->directory));
        }
        sort($files, \SORT_STRING);

        return array_map(
            static fn (string $file): array => self::decode((string) file_get_contents($file), $file),
            $files,
        );
    }

    /** @return array<string, mixed> */
    public static function decode(string $body, string $what): array
    {
        $page = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($page) || !\is_array($page['items'] ?? null) || !\is_int($page['total'] ?? null)) {
            throw new \InvalidArgumentException(
                \sprintf('« %s » n\'est pas une page de la liste (items, total).', $what),
            );
        }

        /** @var array<string, mixed> $page */
        return $page;
    }
}
