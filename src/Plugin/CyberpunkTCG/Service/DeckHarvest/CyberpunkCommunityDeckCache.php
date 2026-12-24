<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListCache;

/**
 * The source's answers, VERBATIM, in a gitignored directory: `page-liked-0024.json` for a page of the list by its
 * order and its offset, `deck-{id}.json` for a deck. {@see self::folder()} reads any folder of such answers whatever their file names
 * (`--from`): a page is known by its `items`, a deck by its `zones`.
 */
final readonly class CyberpunkCommunityDeckCache
{
    public const string DEFAULT_DIRECTORY = 'var/cyberpunk/community-decks-cache';

    public function __construct(private string $directory)
    {
    }

    /** @return array<string, mixed>|null */
    public function page(string $sort, int $offset): ?array
    {
        $path = $this->pagePath($sort, $offset);
        $body = $this->read($path);

        return null === $body ? null : CyberpunkCardListCache::decode($body, $path);
    }

    public function deck(string $id): ?CyberpunkCommunityDeck
    {
        $body = $this->read($this->deckPath($id));

        return null === $body ? null : self::detail($body, $id);
    }

    /**
     * Keeps a page once it is known to be one.
     *
     * @return array<string, mixed>
     */
    public function keepPage(string $sort, int $offset, string $body): array
    {
        $page = CyberpunkCardListCache::decode($body, \sprintf('page de decks %s %d', $sort, $offset));
        $this->write($this->pagePath($sort, $offset), $body);

        return $page;
    }

    /** Keeps a deck once it is known to be the one asked. */
    public function keepDeck(string $id, string $body): CyberpunkCommunityDeck
    {
        $deck = self::detail($body, $id);
        $this->write($this->deckPath($id), $body);

        return $deck;
    }

    /**
     * Every answer of the folder: the items of its pages in the order of their offsets, then its decks by identifier.
     *
     * @return array{items: list<array<mixed>>, decks: array<string, CyberpunkCommunityDeck>}
     */
    public function folder(): array
    {
        $pages = [];
        $decks = [];
        foreach (glob($this->directory.'/*.json') ?: [] as $file) {
            $answer = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
            if (\is_array($answer) && \is_array($answer['items'] ?? null)) {
                $pages[\is_int($answer['offset'] ?? null) ? $answer['offset'] : 0][] = $answer['items'];
            } elseif (\is_array($answer) && \is_array($answer['zones'] ?? null)) {
                $deck = CyberpunkCommunityDeck::of($answer);
                $decks[$deck->id] = $deck;
            }
        }
        if ([] === $pages && [] === $decks) {
            throw new \InvalidArgumentException(
                \sprintf('Aucune page ni aucun deck (.json) dans « %s ».', $this->directory),
            );
        }
        ksort($pages);
        ksort($decks);
        $items = array_filter(array_merge([], ...array_merge([], ...array_values($pages))), \is_array(...));

        return ['items' => array_values($items), 'decks' => $decks];
    }

    private static function detail(string $body, string $id): CyberpunkCommunityDeck
    {
        $answer = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        $deck = \is_array($answer) ? CyberpunkCommunityDeck::of($answer) : null;
        if (null === $deck || null === $deck->zones || $deck->id !== $id) {
            throw new \InvalidArgumentException(\sprintf('La réponse pour le deck %s n\'est pas ce deck.', $id));
        }

        return $deck;
    }

    private function pagePath(string $sort, int $offset): string
    {
        return \sprintf('%s/page-%s-%04d.json', $this->directory, $sort, $offset);
    }

    private function deckPath(string $id): string
    {
        return \sprintf('%s/deck-%s.json', $this->directory, $id);
    }

    private function read(string $path): ?string
    {
        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    private function write(string $path, string $body): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException(\sprintf('Impossible de créer « %s ».', $this->directory));
        }
        file_put_contents($path, $body);
    }
}
