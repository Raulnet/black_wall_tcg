<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * The harvest of the card list (cyberpunk E1/1.1): every page, once, one request at a time — or the same pages read
 * back from the cache, without a request.
 *
 * **The images are downloaded PAGE BY PAGE, right after the page that carries their URL**, because the source signs
 * them for five minutes (measured: `Expires` = the request + 300 s). A harvest that fetched every page first would
 * find the first pages' URLs dead by the time it reached them; a replay of the cache downloads nothing for the same
 * reason. Only the missing images are asked for; one that does not come is counted and named, and the harvest goes
 * on — unless the source REFUSES, which stops everything ({@see CyberpunkCardListUnavailable::$refused}).
 *
 * **The cache answers by default** (ADR 0506): {@see harvest()} asks the source only when the cache holds no page or
 * when it is told to refresh, and a refresh overwrites the cache — and every image already on disk (ADR 0881). A
 * replay downloads nothing, the URLs the cache holds having expired: {@see mirror()} is what brings the missing
 * images of a corpus, by asking the source's pages again for their URLs and writing no cache.
 */
final readonly class CyberpunkCardHarvester
{
    public const REFRESH_HINT = 'absente du disque ; les URL du cache ont expiré : l\'import la redemande à la source';

    public function __construct(private CyberpunkCardListClient $client, private CyberpunkCardImages $images)
    {
    }

    /**
     * The cache when it has pages and no refresh is asked — zero request —, the source otherwise. A refresh overwrites
     * the images already on disk.
     *
     * @param int $pauseMs between two requests, page or image — 0 only in a test
     * @param (\Closure(): void)|null $onImage called after each image request, downloaded or failed
     */
    public function harvest(
        CyberpunkCardListCache $cache,
        bool $refresh,
        int $pauseMs,
        ?\Closure $onImage = null,
    ): CyberpunkHarvest {
        return !$refresh && $cache->hasPages()
            ? $this->replay($cache)
            : $this->fetch($cache, $pauseMs, $refresh, $onImage);
    }

    /**
     * @param int $pauseMs between two requests, page or image — 0 only in a test
     * @param bool $overwrite ask again for the images already on disk and overwrite them
     * @param (\Closure(): void)|null $onImage called after each image request, downloaded or failed
     */
    public function fetch(
        CyberpunkCardListCache $cache,
        int $pauseMs,
        bool $overwrite = false,
        ?\Closure $onImage = null,
    ): CyberpunkHarvest {
        $harvest = new CyberpunkHarvest();
        $offset = 0;
        $written = [];
        do {
            $body = $this->client->page($offset);
            $page = CyberpunkCardListCache::decode($body, \sprintf('page %d', $offset));
            $written[] = $cache->write($offset, $body);
            $harvest->pages[] = $page;
            foreach (self::printings($page) as $printing) {
                $url = self::url($printing);
                $file = CyberpunkCardImages::fileName((string) $printing['id'], $url);
                if (!$overwrite && $this->images->has($file)) {
                    ++$harvest->imagesPresent;

                    continue;
                }
                $this->download($file, $url, $harvest, $pauseMs, $onImage);
            }
            $offset += \count($page['items']);
            usleep($pauseMs * 1000);
        } while ($page['items'] !== [] && $offset < $page['total']);
        $cache->keepOnly($written);

        return $harvest;
    }

    /**
     * The images a corpus names and the disk does not hold: the source's pages asked again, page by page, for the
     * signed URL of each — no cache written, no corpus touched —, and it stops asking once every one was met.
     *
     * @param array<string, string> $wanted printing id => the file its corpus names
     * @param int $pauseMs between two requests, page or image — 0 only in a test
     * @param (\Closure(): void)|null $onImage called after each image request, downloaded or failed
     */
    public function mirror(array $wanted, int $pauseMs, ?\Closure $onImage = null): CyberpunkHarvest
    {
        $harvest = new CyberpunkHarvest();
        $offset = 0;
        while ($wanted !== []) {
            $page = CyberpunkCardListCache::decode($this->client->page($offset), \sprintf('page %d', $offset));
            foreach (self::printings($page) as $printing) {
                $file = $wanted[(string) $printing['id']] ?? null;
                if ($file === null) {
                    continue;
                }
                unset($wanted[(string) $printing['id']]);
                $this->download($file, self::url($printing), $harvest, $pauseMs, $onImage);
            }
            $offset += \count($page['items']);
            usleep($pauseMs * 1000);
            if ($page['items'] === [] || $offset >= $page['total']) {
                break;
            }
        }
        foreach ($wanted as $file) {
            $harvest->imagesFailed[$file] = 'absente de la liste de la source';
        }

        return $harvest;
    }

    public function replay(CyberpunkCardListCache $cache): CyberpunkHarvest
    {
        $harvest = new CyberpunkHarvest();
        $harvest->pages = $cache->pages();
        $harvest->fromCache = true;
        foreach ($harvest->pages as $page) {
            foreach (self::printings($page) as $printing) {
                $file = CyberpunkCardImages::fileName((string) $printing['id'], self::url($printing));
                if ($this->images->has($file)) {
                    ++$harvest->imagesPresent;
                } else {
                    $harvest->imagesFailed[$file] = self::REFRESH_HINT;
                }
            }
        }

        return $harvest;
    }

    /** One image asked from its signed URL and written over whatever the disk held under that name. */
    private function download(
        string $file,
        ?string $url,
        CyberpunkHarvest $harvest,
        int $pauseMs,
        ?\Closure $onImage,
    ): void {
        if ($url === null) {
            $harvest->imagesFailed[$file] = 'aucune URL';

            return;
        }
        try {
            $this->images->write($file, $this->client->image($url));
            $harvest->imagesDownloaded[] = $file;
        } catch (CyberpunkCardListUnavailable $unavailable) {
            if ($unavailable->refused) {
                throw $unavailable;
            }
            $harvest->imagesFailed[$file] = $unavailable->getMessage();
        }
        if ($onImage !== null) {
            $onImage();
        }
        usleep($pauseMs * 1000);
    }

    /** @param array<string, mixed> $printing */
    private static function url(array $printing): ?string
    {
        return \is_string($printing['image_url'] ?? null) ? $printing['image_url'] : null;
    }

    /**
     * @param array<string, mixed> $page
     * @return list<array<string, mixed>>
     */
    private static function printings(array $page): array
    {
        $printings = [];
        foreach ((array) $page['items'] as $card) {
            foreach (\is_array($card) ? (array) ($card['printings'] ?? []) : [] as $printing) {
                if (\is_array($printing) && \is_string($printing['id'] ?? null)) {
                    $printings[] = $printing;
                }
            }
        }

        return $printings;
    }
}
