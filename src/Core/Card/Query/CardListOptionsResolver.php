<?php

declare(strict_types=1);

namespace App\Core\Card\Query;

use App\Core\Game\Entity\Game;
use App\Repository\CardSetRepository;
use App\Repository\ClassificationRepository;
use App\Repository\DeckRepository;
use App\Repository\DomainRepository;

/**
 * The options of the default filter bar of `/cards`, scoped to the game shown (one-piece E1/4.5.1).
 *
 * **A game chosen, its options only**: its sets and its decks (both carry a `game_id`), and — for the domains and
 * the classifications, which carry none — the values at least one card of that game holds. No game (« All games »),
 * every list as before, grouped by game. Nothing here names a game.
 *
 * **A criterion the game does not have is set aside, and said**: a `set`, a `deck`, a `type` or a `domain[]` value
 * that the scoped lists do not offer is removed from the query before the filter is read again, and listed in
 * `CardListOptions::$discarded` under its parameter. Without a game nothing is set aside — the cross-game list has
 * no scope to break, and an unknown id keeps the `#id` chip that explains its empty grid (§10.2).
 */
final readonly class CardListOptionsResolver
{
    public function __construct(
        private CardSetRepository $cardSets,
        private DeckRepository $decks,
        private DomainRepository $domains,
        private ClassificationRepository $classifications,
    ) {
    }

    /**
     * @param array<string, mixed> $query the query the filter was read from (game context applied)
     */
    public function resolve(?Game $game, CardListFilter $filter, array $query): CardListOptions
    {
        $cardSetGroups = $this->cardSets->findAllGroupedByGame($game);
        $deckGroups = $this->decks->findAllGroupedByGame($game);
        $domains = $this->domains->findAllOrdered($game);
        $classificationGroups = $this->classifications->findAllGroupedByCategory($game);

        if ($game === null) {
            return new CardListOptions($cardSetGroups, $deckGroups, $domains, $classificationGroups, $filter);
        }

        $discarded = array_filter([
            'set' => $this->foreign([$filter->cardSetId], $cardSetGroups, $this->setLabel(...)),
            'deck' => $this->foreign([$filter->deckId], $deckGroups, $this->deckLabel(...)),
            'domain' => $this->foreign($filter->domainIds, ['' => $domains], $this->domainLabel(...)),
            'type' => $this->foreign([$filter->classificationId], $classificationGroups, $this->typeLabel(...)),
        ]);
        if ($discarded === []) {
            return new CardListOptions($cardSetGroups, $deckGroups, $domains, $classificationGroups, $filter);
        }

        unset($query['set'], $query['deck'], $query['type'], $query['domain']);
        $narrowed = CardListFilter::fromQuery($query + array_filter([
            'set' => isset($discarded['set']) ? null : $filter->cardSetId,
            'deck' => isset($discarded['deck']) ? null : $filter->deckId,
            'type' => isset($discarded['type']) ? null : $filter->classificationId,
            'domain' => array_values(array_intersect($filter->domainIds, $this->ids(['' => $domains]))),
        ]));

        return new CardListOptions($cardSetGroups, $deckGroups, $domains, $classificationGroups, $narrowed, $discarded);
    }

    /**
     * The labels of the asked ids the offered groups do not hold — `[]` when every one of them is offered.
     *
     * @param list<?int>                          $asked
     * @param array<string, array<int, object>>   $offered
     * @param \Closure(int): string               $label
     * @return list<string>
     */
    private function foreign(array $asked, array $offered, \Closure $label): array
    {
        $ids = $this->ids($offered);
        $labels = [];
        foreach ($asked as $id) {
            if ($id !== null && !in_array($id, $ids, true)) {
                $labels[] = $label($id);
            }
        }

        return $labels;
    }

    /**
     * @param array<string, array<int, object>> $groups entities exposing `getId()`
     * @return list<int>
     */
    private function ids(array $groups): array
    {
        $ids = [];
        foreach ($groups as $entities) {
            foreach ($entities as $entity) {
                \assert(method_exists($entity, 'getId'));
                $ids[] = (int) $entity->getId();
            }
        }

        return $ids;
    }

    /** A set of another game names that game: it is why it is set aside. An unknown id stays an `#id`. */
    private function setLabel(int $id): string
    {
        $set = $this->cardSets->find($id);

        return $set === null ? '#' . $id : sprintf('%s (%s)', $set->getName(), $set->getGame()?->getName());
    }

    private function deckLabel(int $id): string
    {
        $deck = $this->decks->find($id);

        return $deck === null ? '#' . $id : sprintf('%s (%s)', $deck->getName(), $deck->getGame()?->getName());
    }

    private function domainLabel(int $id): string
    {
        return (string) ($this->domains->find($id)?->getName() ?? '#' . $id);
    }

    private function typeLabel(int $id): string
    {
        return (string) ($this->classifications->find($id)?->getName() ?? '#' . $id);
    }
}
