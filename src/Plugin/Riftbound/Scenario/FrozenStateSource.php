<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use DateTimeImmutable;

/**
 * `position.from_state.source` de `Scenario.schema.json` 2 (task E3/1.18, ADR 0172) : d'où l'état gelé a été tiré —
 * la session, le rang du snapshot, l'instant du gel. **Une PROVENANCE, jamais une référence relue** : `make db` efface
 * la session (⚖️ E3-9), et rien ne la recherche ; c'est l'état écrit dans le fichier qui se monte.
 *
 * `$session` est un entier (l'identifiant d'une `GameSession`) ou un texte (une partie qui n'a jamais eu de ligne en
 * base : une fixture, une partie simulée en mémoire).
 *
 * <a id="les-deux-decks"></a>
 * `$decks` (task E3/4.2) : les deux listes de la partie, le siège 0 puis le siège 1, **par leur slug**
 * (`Resources/Decks/{slug}.txt`, `RiftboundDeckListParser::deckSlugFromName()`) — pour la LISIBILITÉ du fichier,
 * comme le reste de la provenance : rien ne les relit pour monter la position, qui se monte toujours sans liste
 * (`ScenarioPositionMounter` `#monter-un-etat-gele`). Absentes (`null`) : une fixture d'avant la 4.2, ou une session
 * dont un deck a été supprimé depuis.
 */
final readonly class FrozenStateSource
{
    /**
     * @param list<string>|null $decks le slug du deck du siège 0 puis du siège 1 (`#les-deux-decks`)
     */
    public function __construct(
        public int|string $session,
        public int $rank,
        public DateTimeImmutable $frozenAt,
        public ?array $decks = null,
    ) {
        if (\is_string($session)) {
            ScenarioGuard::text($session, 'position.from_state.source.session');
        }
        if ($rank < 0) {
            throw InvalidScenario::outOfRange('position.from_state.source.rank', $rank, 0);
        }
        if ($decks !== null) {
            self::checkDecks($decks);
        }
    }

    /** @param list<string> $decks */
    private static function checkDecks(array $decks): void
    {
        $path = 'position.from_state.source.decks';
        ScenarioGuard::list($decks, $path);
        if (\count($decks) !== 2) {
            throw InvalidScenario::deckCount(\count($decks), $path);
        }
        foreach ($decks as $seat => $deck) {
            ScenarioGuard::matches($deck, ScenarioGuard::NAME_PATTERN, sprintf('%s[%d]', $path, $seat));
        }
    }
}
