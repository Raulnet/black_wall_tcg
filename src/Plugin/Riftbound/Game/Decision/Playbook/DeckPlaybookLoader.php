<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

use InvalidArgumentException;

/**
 * Reads `Resources/Decks/{slug}.playbook.json` — the plan written beside the list it describes.
 *
 * **Why beside the list and not in one file per game.** A playbook is hand-written, one per deck,
 * and "which decks have one" should be a directory listing rather than a key search. It is also
 * the granularity of the thing it describes: a diff touches one deck. The corpus baseline lives in
 * a single per-game file for the opposite reason — it is *generated*, all at once, and its diff is
 * meaningful only as a whole.
 *
 * <a id="regle-information"></a>
 * **This class can load any deck's playbook, and that is exactly what makes the rule a rule.**
 * Nothing in a file prevents reading an opponent's plan; only a caller's discipline does, and
 * discipline is what this project refuses to rely on elsewhere (`MulliganView`). So the rule is
 * stated here and enforced where it can be — at the seam that matters:
 *
 *   **A decision taken for a seat may load that seat's playbook and no other.** An opponent's plan
 *   is never read; it is *believed*, and the belief arrives as a `DeckPlan` the caller supplies.
 *
 * A match is played against a private Main Deck. Loading the other file would not be a modelling
 * shortcut, it would be looking at the opponent's list — and the measurement would then report a
 * strategy no player could execute, which is the failure mode the mulligan oracle exists to
 * *measure* rather than to commit.
 *
 * A missing file is not an error: most decks have no playbook, and "this deck declares no plan" is
 * an answer a report should print rather than a crash. The corpus is the proof — the playbooks are
 * written by whoever read the guides, not generated, so the directory is expected to be sparse for
 * a long time.
 */
final class DeckPlaybookLoader
{
    /** @var array<string, DeckPlaybook|null> decoded playbooks, keyed by slug */
    private array $cache = [];

    public function __construct(
        private readonly string $decksDir,
    ) {
    }

    /** Null when this deck declares no plan — a real answer, not a failure. */
    public function load(string $slug): ?DeckPlaybook
    {
        if (array_key_exists($slug, $this->cache)) {
            return $this->cache[$slug];
        }

        $path = $this->decksDir . '/' . $slug . '.playbook.json';
        if (!is_file($path)) {
            return $this->cache[$slug] = null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException(sprintf('Playbook "%s" is not valid JSON.', $path));
        }

        return $this->cache[$slug] = $this->build($slug, $decoded);
    }

    /**
     * Every deck that declares a plan — for a coverage report, never for reading an opponent.
     *
     * @return list<string>
     */
    public function declaredSlugs(): array
    {
        $slugs = [];
        foreach (glob($this->decksDir . '/*.playbook.json') ?: [] as $path) {
            $slugs[] = basename($path, '.playbook.json');
        }
        sort($slugs);

        return $slugs;
    }

    /** @param array<string, mixed> $data */
    private function build(string $slug, array $data): DeckPlaybook
    {
        $archetypes = $data['archetype'] ?? null;
        if (!is_array($archetypes) || $archetypes === []) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s" declares no archetype. A plan is declared, never derived — name one, '
                . 'or two for a midrange.',
                $slug,
            ));
        }

        $entries = [];
        foreach ($data['entries'] ?? [] as $index => $raw) {
            if (!is_array($raw)) {
                throw new InvalidArgumentException(sprintf('Playbook "%s": entry %s is not an object.', $slug, $index));
            }
            $against = $raw['against'] ?? null;
            // Taken as written: the combo shape is KPI 6's, and re-validating it here would be a
            // second definition of a group beside the one that already exists.
            /** @var list<array{name: string, groups: list<array{cards: list<string>, guaranteed?: bool}>}> $combos */
            $combos = is_array($raw['combos'] ?? null) ? array_values($raw['combos']) : [];
            $entries[] = new PlaybookEntry(
                name: (string) ($raw['name'] ?? sprintf('entry %s', $index)),
                against: is_array($against) && $against !== []
                ? DeckPlan::fromValues(array_values(array_map('strval', $against)))
                : null,
                onThePlay: array_key_exists('onThePlay', $raw) && $raw['onThePlay'] !== null ? (bool) $raw['onThePlay'] : null,
                criterion: (string) ($raw['criterion'] ?? ''),
                combos: $combos,
                // Les clefs de chaîne sont lues telles quelles : les valider ici demanderait
                // l'index, que ce répertoire n'importe pas — et une clef déclarée qu'un deck ne
                // porte pas est une erreur de PLAN, pas de format. Elle se dit là où l'index
                // existe, c'est-à-dire au moment de mesurer.
                chains: $this->strings($raw['chains'] ?? null),
            );
        }

        return new DeckPlaybook(
            deckName: (string) ($data['deck'] ?? $slug),
            plan: DeckPlan::fromValues(array_values(array_map('strval', $archetypes))),
            entries: $entries,
        );
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $values): array
    {
        if (!is_array($values)) {
            return [];
        }

        $strings = [];
        foreach ($values as $value) {
            if (is_string($value) && $value !== '') {
                $strings[] = $value;
            }
        }

        return $strings;
    }
}
