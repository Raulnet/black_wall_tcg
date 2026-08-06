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
     * The version of **this analyser's algorithm**, stored on every `DeckAnalyse` it
     * produces. It is what makes two stored analyses comparable — or tells the reader they
     * are not.
     *
     * The Core neither parses nor orders it: it is an opaque string owned by the plugin,
     * exactly like `AstAssembler::SCHEMA_VERSION` is owned by the CardAst pipeline. What the
     * contract does fix is **when it must move**: whenever a stored number could change for
     * an unchanged deck. Adding a KPI, correcting a formula and changing a rules-grounded
     * default all qualify; renaming a private method does not.
     *
     * Without it, a version history is a list of numbers with no way to know whether a
     * difference between two of them came from the deck or from the code — which is the one
     * question a history exists to answer.
     */
    public function algorithmVersion(): string;

    /**
     * @param array<string, mixed> $parameters caller overrides; the implementation fills
     *                                         the rest with its own rules-grounded
     *                                         defaults and echoes the merged set back in
     *                                         `DeckAnalyseResult::$parameters`
     */
    public function analyse(Deck $deck, array $parameters = []): DeckAnalyseResult;
}
