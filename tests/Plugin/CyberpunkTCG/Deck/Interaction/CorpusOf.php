<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionIndex;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Report\CyberpunkCorpusPopulations;

/**
 * The tracked corpus read for the interaction tests — cyberpunk E5/2.9: its cards by slug, compiled in memory, and the
 * index over the tracked vocabulary. No database; nothing is kept between two instances.
 */
final class CorpusOf
{
    public const string ROOT = __DIR__.'/../../../../..';

    private readonly CyberpunkCorpusPopulations $populations;

    /** @var array<string, string> slug => source card id */
    private array $slugs = [];

    public function __construct()
    {
        $this->populations = new CyberpunkCorpusPopulations(self::ROOT);
        $corpus = json_decode((string) file_get_contents(self::ROOT.'/src/Plugin/CyberpunkTCG/Cards/cards.json'), true);
        foreach (\is_array($corpus) ? $corpus['cards'] : [] as $card) {
            $this->slugs[(string) $card['slug']] = (string) $card['id'];
        }
    }

    public function populations(): CyberpunkCorpusPopulations
    {
        return $this->populations;
    }

    public function card(string $slug): CyberpunkPopulationCard
    {
        return $this->populations->cards()[$this->slugs[$slug]];
    }

    public static function index(): CyberpunkInteractionIndex
    {
        return CyberpunkInteractionIndex::fromProjectDir(self::ROOT);
    }
}
