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
 * when it is told to refresh, and a refresh overwrites the cache. A replay names every image not on disk with the
 * only way to get it — a refresh, since the URLs the cache holds have expired.
 */
final readonly class CyberpunkCardHarvester
{
    public const REFRESH_HINT = 'absente du disque ; les URL du cache ont expiré : `--refresh` refait la récolte';

    public function __construct(private CyberpunkCardListClient $client, private CyberpunkCardImages $images)
    {
    }

    /**
     * The cache when it has pages and no refresh is asked — zero request —, the source otherwise.
     *
     * @param int $pauseMs between two requests, page or image — 0 only in a test
     */
    public function harvest(CyberpunkCardListCache $cache, bool $refresh, int $pauseMs): CyberpunkHarvest
    {
        return !$refresh && $cache->hasPages() ? $this->replay($cache) : $this->fetch($cache, $pauseMs);
    }

    /**
     * @param int $pauseMs between two requests, page or image — 0 only in a test
     */
    public function fetch(CyberpunkCardListCache $cache, int $pauseMs): CyberpunkHarvest
    {
        $harvest = new CyberpunkHarvest();
        $offset = 0;
        $written = [];
        do {
            $body = $this->client->page($offset);
            $page = CyberpunkCardListCache::decode($body, \sprintf('page %d', $offset));
            $written[] = $cache->write($offset, $body);
            $harvest->pages[] = $page;
            $this->downloadImages($page, $harvest, $pauseMs);
            $offset += \count($page['items']);
            usleep($pauseMs * 1000);
        } while ($page['items'] !== [] && $offset < $page['total']);
        $cache->keepOnly($written);

        return $harvest;
    }

    public function replay(CyberpunkCardListCache $cache): CyberpunkHarvest
    {
        $harvest = new CyberpunkHarvest();
        $harvest->pages = $cache->pages();
        $harvest->fromCache = true;
        foreach ($harvest->pages as $page) {
            foreach (self::printings($page) as $printing) {
                $url = \is_string($printing['image_url'] ?? null) ? $printing['image_url'] : null;
                $file = CyberpunkCardImages::fileName((string) $printing['id'], $url);
                if ($this->images->has($file)) {
                    ++$harvest->imagesPresent;
                } else {
                    $harvest->imagesFailed[$file] = self::REFRESH_HINT;
                }
            }
        }

        return $harvest;
    }

    /** @param array<string, mixed> $page */
    private function downloadImages(array $page, CyberpunkHarvest $harvest, int $pauseMs): void
    {
        foreach (self::printings($page) as $printing) {
            $url = \is_string($printing['image_url'] ?? null) ? $printing['image_url'] : null;
            $file = CyberpunkCardImages::fileName((string) $printing['id'], $url);
            if ($this->images->has($file)) {
                ++$harvest->imagesPresent;

                continue;
            }
            if ($url === null) {
                $harvest->imagesFailed[$file] = 'aucune URL';

                continue;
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
            usleep($pauseMs * 1000);
        }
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
