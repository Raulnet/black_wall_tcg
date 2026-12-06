<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

use App\Core\Contract\DeckBuilderInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkBuildCatalog;
use App\Plugin\CyberpunkTCG\Query\CyberpunkCardFiltersContext;

/**
 * The Cyberpunk TCG deck builder (`DeckBuilderInterface`, cyberpunk E4/5.2) — path B of E4/0.1, ADR 0564: the Core's
 * contract, and this plugin's template, module and API. `POST /decks/new` creates a Cyberpunk deck through the common
 * route when Cyberpunk is the current game, and `/decks/{id}/build` renders {@see self::TEMPLATE}: a thin shell whose
 * module (`public/js/deckbuilder-cyberpunk/`) loads the state, the catalogue and the checklist from
 * `/api/cyberpunk/decks/{id}` (E4/4.2) and re-renders from each answer.
 *
 * The context is the catalogue's filter bar, the one of `/cards` (`card/cyberpunk_tcg/_filters.html.twig`, ADR 0546),
 * with no criterion chosen — its closed vocabularies and their counts, never a card. Its fields are exactly the
 * parameters `/api/cyberpunk/decks/{id}/catalog` reads.
 *
 * Autoconfigured by the contract's tag (`app.deck_builder`): `DeckBuilderService::builder()` hands it out for the game
 * whose slug is {@see CyberpunkGame::SLUG}, and nothing for any other.
 */
final readonly class CyberpunkDeckBuilder implements DeckBuilderInterface
{
    public const string TEMPLATE = 'deck/cyberpunk_tcg/build.html.twig';

    public function __construct(
        private CyberpunkBuildCatalog $catalog,
        private CyberpunkCardFiltersContext $filters,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === CyberpunkGame::SLUG;
    }

    public function template(): string
    {
        return self::TEMPLATE;
    }

    /** @return array<string, mixed> the filter bar's variables, `filter` and `sections` */
    public function context(Deck $deck): array
    {
        $game = $deck->getGame() ?? throw new \LogicException('A deck under construction belongs to a game.');
        $filter = $this->catalog->filter([]);

        return [
            'sections' => CyberpunkDeckSection::cases(),
            'filter' => $filter,
            'filters' => $this->filters->context($game, $filter),
        ];
    }
}
