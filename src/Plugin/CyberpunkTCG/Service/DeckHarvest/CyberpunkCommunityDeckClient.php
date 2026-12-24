<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListClient;

/**
 * The two requests of the community decks: a page of the public list, and one deck by its identifier. They leave
 * through {@see CyberpunkCardListClient}: a generic client name, no credentials, a refusal raised and never retried.
 */
final readonly class CyberpunkCommunityDeckClient
{
    public const string URL = 'https://api.netdeck.gg/api/cyberpunk/decks/';

    public const int PAGE_SIZE = 24;

    /** The orders of the list this plugin asks for, the default first: the most liked, or the latest updated. */
    public const array SORTS = ['liked', 'recent'];

    public function __construct(private CyberpunkCardListClient $client)
    {
    }

    /** @param string $sort one of {@see self::SORTS} */
    public function page(string $sort, int $offset): string
    {
        return $this->client->json(\sprintf('page de decks %s %d', $sort, $offset), \sprintf(
            '%spublic?limit=%d&offset=%d&sort=%s&format=standard',
            self::URL,
            self::PAGE_SIZE,
            $offset,
            $sort,
        ));
    }

    /** @param string $id a UUID, checked by {@see CyberpunkCommunityDeck::isId()} */
    public function deck(string $id): string
    {
        return $this->client->json('deck '.$id, self::URL.$id);
    }
}
