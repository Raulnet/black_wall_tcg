<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * The per-game side of the deck analysis: every plugin implements it once, and
 * `DeckAnalyseService` picks the implementation that supports the deck's game.
 *
 * The KPI are hypergeometric by nature, but what they are computed *on* is game-specific
 * (Riftbound: the `main` section against a separate 12-card rune deck; another game would
 * have a sideboard, a pitch deck, resources inside the main deck...), so the Core never
 * computes them itself — see `.agent/plugin.md`.
 *
 * An implementation must be pure: no persistence, no clock, no randomness. It receives a
 * deck, returns a `DeckAnalyseResult`, and the Core writes it.
 */
#[AutoconfigureTag('app.deck_analyse')]
interface DeckAnalyseInterface
{
    /** Whether this analyser owns the given game — matched on `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * @param array<string, mixed> $parameters caller overrides; the implementation fills
     *                                         the rest with its own rules-grounded
     *                                         defaults and echoes the merged set back in
     *                                         `DeckAnalyseResult::$parameters`
     */
    public function analyse(Deck $deck, array $parameters = []): DeckAnalyseResult;
}