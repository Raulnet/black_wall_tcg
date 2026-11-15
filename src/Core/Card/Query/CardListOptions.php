<?php

declare(strict_types=1);

namespace App\Core\Card\Query;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Domain;

/**
 * What the default filter bar of `/cards` offers for one game, and the filter it applies once the criteria that do
 * not belong to that game are set aside (one-piece E1/4.5.1).
 *
 * The lists keep the shapes the bar has always rendered (`<optgroup>` per game for sets and decks, per category for
 * types); scoped to a game they hold that game's group only, and a list with nothing to offer is EMPTY — the bar does
 * not render it. `$discarded` is what the url asked and the game does not have, as « parameter => labels »: the
 * screen says it, the way a plugin catalogue says what its filter discarded, instead of returning an empty grid with
 * no reason given.
 */
final readonly class CardListOptions
{
    /**
     * @param array<string, CardSet[]>        $cardSetGroups        game name => sets
     * @param array<string, Deck[]>           $deckGroups           game name => decks
     * @param Domain[]                        $domains
     * @param array<string, Classification[]> $classificationGroups category => classifications
     * @param array<string, list<string>>     $discarded            parameter (`set`, `deck`, `domain`, `type`) =>
     *                                                              the label of each value set aside
     */
    public function __construct(
        public array $cardSetGroups,
        public array $deckGroups,
        public array $domains,
        public array $classificationGroups,
        public CardListFilter $filter,
        public array $discarded = [],
    ) {
    }
}
