<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

use InvalidArgumentException;

/**
 * Reads `Resources/Decks/{slug}.playbook.json` — the plan **derived** beside the list it describes.
 *
 * <a id="derive"></a>
 * **A plan is derived from the deck's study, then confronted** — `.agent/roadmap.md` « Le cycle du
 * plan ». `RiftboundPlaybookDeriver` writes these files from the step-12 chain inventory and the
 * deck's KPI; this class only reads them. The doctrine this docblock used to carry — *a plan is
 * declared, never derived* — contradicted the project's own validation strategy and was corrected
 * on 2026-08-14: what it protected did not disappear, it changed guardian. A derived plan is a
 * **hypothesis**, so it cites the measures that found it (`derivedFrom`), and a derivation without
 * a confrontation loop would still be a verdict.
 *
 * **Why beside the list and not in one file per game.** One playbook per deck, so "which decks have
 * one" is a directory listing rather than a key search. It is also the granularity of the thing it
 * describes: a diff touches one deck. The corpus baseline lives in a single per-game file for the
 * opposite reason — its diff is meaningful only as a whole.
 *
 * <a id="regle-information"></a>
 * **This class can load any deck's playbook, and that is exactly what makes the rule a rule.**
 * Nothing in a file prevents reading an opponent's plan; only a caller's discipline does, and
 * discipline is what this project refuses to rely on elsewhere (`MulliganView`). So the rule is
 * stated here and enforced where it can be — at the seam that matters:
 *
 *   **A decision taken for a seat may load that seat's playbook and no other.** An opponent's plan
 *   is never read; it is *believed* — a hypothesis of the seat's Knowledge, never a playbook key.
 *
 * A match is played against a private Main Deck. Loading the other file would not be a modelling
 * shortcut, it would be looking at the opponent's list — and the measurement would then report a
 * strategy no player could execute, which is the failure mode the mulligan oracle exists to
 * *measure* rather than to commit.
 *
 * <a id="against-v1"></a>
 * **A v1 file still carries `against: null`, and it is ignored** (task E2/1.12): the field left
 * `PlaybookEntry` (`#hypothese`), and the v1 schema allows it only as `null` — the value on all 34
 * derived files. Any other value is **refused** rather than dropped: ignoring a written belief would
 * change what the file meant without saying so. A v1 loads as `formatVersion = 1`, no Play,
 * `DeckValues::fromV1()`.
 *
 * <a id="v2"></a>
 * **A v2 file is read too, and the v1 still reads exactly as before** (task E2/2.6, guideline §5.2 :
 * « la relecture d'une v1 reste exacte »). `formatVersion` is **required** — all 34 files write it
 * explicitly, and the schema requires it in both branches — so an absent or unknown version is
 * refused with the slug rather than guessed. A v2 adds:
 *
 * - `plays` → {@see PlayReference} (id, pinned version, {@see PlayRole}), each one refused when
 *   malformed;
 * - `deckValues` → {@see DeckValues}: an absent or `null` key is the aveu `not_derived`; `rigidity`,
 *   the only key whose schema form is a scalar (a closed class), becomes a `measured` term on the
 *   scale named after its key; every other key is **structured** in the schema (an object or a list)
 *   and a value there is refused — a {@see \App\Core\Evaluation\Term} carries one scalar, and how a
 *   structured form enters the envelope is E3's to say (gap named by task E2/1.12). Nothing is
 *   flattened, nothing is encoded here;
 * - entries without `against`: the v2 has no such key, so its presence, even `null`, is refused.
 *
 * Of `derivedFrom`, only `contentFingerprint` is read, in both versions — `versionOf()`.
 *
 * A missing file is not an error: "this deck has no plan" is an answer a report should print rather
 * than a crash. The directory stays sparse on purpose — the deriver refuses to write a playbook for
 * a deck whose plan it cannot found on a measure, and a refusal leaves no file behind.
 */
final class DeckPlaybookLoader
{
    /** @var array<string, DeckPlaybook|null> decoded playbooks, keyed by slug */
    private array $cache = [];

    private readonly PlaybookV2Parts $v2;

    public function __construct(
        private readonly string $decksDir,
    ) {
        $this->v2 = new PlaybookV2Parts();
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
        $format = $this->formatOf($slug, $data);
        $plan = $this->planOf($slug, $data['archetype'] ?? null);
        $isV2 = $format === DeckPlaybook::FORMAT_V2;

        return new DeckPlaybook(
            deckName: (string) ($data['deck'] ?? $slug),
            plan: $plan,
            entries: $this->entriesOf($slug, $data['entries'] ?? [], $format),
            version: $this->versionOf($data),
            formatVersion: $format,
            plays: $isV2 ? $this->v2->plays($slug, $data) : [],
            values: $isV2 ? $this->v2->deckValues($slug, $data) : DeckValues::fromV1(),
        );
    }

    /**
     * `formatVersion` 1 or 2, and nothing else — absent included (`#v2`).
     *
     * @param array<string, mixed> $data
     */
    private function formatOf(string $slug, array $data): int
    {
        $format = $data['formatVersion'] ?? null;
        if ($format !== DeckPlaybook::FORMAT_V1 && $format !== DeckPlaybook::FORMAT_V2) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s" declares format version %s: only 1 and 2 are read.',
                $slug,
                $format === null ? 'none' : (string) json_encode($format),
            ));
        }

        return $format;
    }

    /**
     * @return list<PlaybookEntry>
     */
    private function entriesOf(string $slug, mixed $raws, int $format): array
    {
        $entries = [];
        foreach (is_array($raws) ? $raws : [] as $index => $raw) {
            if (!is_array($raw)) {
                throw new InvalidArgumentException(sprintf('Playbook "%s": entry %s is not an object.', $slug, $index));
            }
            if ($format === DeckPlaybook::FORMAT_V2) {
                $this->v2->assertNoAgainst($slug, $index, $raw);
            } else {
                $this->assertNoBelief($slug, $index, $raw);
            }
            // Taken as written: the combo shape is KPI 6's, and re-validating it here would be a
            // second definition of a group beside the one that already exists.
            /** @var list<array{name: string, groups: list<array{cards: list<string>, guaranteed?: bool}>}> $combos */
            $combos = is_array($raw['combos'] ?? null) ? array_values($raw['combos']) : [];
            $entries[] = new PlaybookEntry(
                name: (string) ($raw['name'] ?? sprintf('entry %s', $index)),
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

        return $entries;
    }

    /**
     * L'identité de la dérivation qui a produit ce plan — `derivedFrom.contentFingerprint`.
     *
     * **Tout le reste de `derivedFrom` est délibérément laissé sur le disque.** Les blocs `values`
     * sont la traçabilité du fichier : ils s'y lisent et se relisent en diff, et rien de ce qui
     * décide en partie n'en a besoin. Ce qui remonte ici est le seul champ qu'une décision doit
     * pouvoir **citer** — sans quoi une partie ne peut pas dire quelle version du plan l'a fait
     * décider (task-15), qui est la moitié manquante du temps 3 du cycle. **La v2 est lue de la même
     * façon** (task E2/2.6) : ses entrées de `values` pour `plays` et les sept données du deck sont
     * de la traçabilité au même titre, et `DeckPlaybook` ne porte aucun champ qui les recevrait.
     *
     * Une valeur non-chaîne est lue comme absente plutôt que refusée : le fichier est généré, donc
     * un champ malformé est un défaut de l'écrivain à voir en diff, pas une raison d'empêcher une
     * partie de se jouer.
     *
     * @param array<string, mixed> $data
     */
    private function versionOf(array $data): ?string
    {
        $derivedFrom = $data['derivedFrom'] ?? null;
        if (!is_array($derivedFrom)) {
            return null;
        }

        $version = $derivedFrom['contentFingerprint'] ?? null;

        return is_string($version) && $version !== '' ? $version : null;
    }

    /**
     * L'archétype du fichier, ou `null` quand il porte l'aveu.
     *
     * Trois réponses et non deux : un archétype nommé, l'**aveu** {@see DeckPlan::UNDERIVED} — que
     * le dériveur écrit parce que rien dans sa dérivation ne fonde un archétype —, et le refus. Le
     * refus reste, parce qu'un champ absent ne dit pas la même chose que l'aveu : il se lit
     * « quelqu'un a oublié », là où l'aveu se lit « la dérivation ne sait pas encore ». Traduire
     * l'aveu en `null` est ce qui empêche qu'il se compare à un archétype réel.
     */
    /**
     * `against` is accepted as `null` and ignored — `#against-v1`; anything else is refused.
     *
     * @param array<mixed> $raw
     */
    private function assertNoBelief(string $slug, int|string $index, array $raw): void
    {
        if (($raw['against'] ?? null) !== null) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": entry %s declares an opponent plan in `against`. The v1 schema allows only '
                . 'null, and the plan faced is a hypothesis of the Knowledge, not a playbook field.',
                $slug,
                $index,
            ));
        }
    }

    private function planOf(string $slug, mixed $archetype): ?DeckPlan
    {
        if ($archetype === DeckPlan::UNDERIVED) {
            return null;
        }

        if (!is_array($archetype) || $archetype === []) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s" says nothing about its archetype. Name one — or two for a midrange — '
                . 'or write "%s", the aveu a derivation that founds none is allowed to make.',
                $slug,
                DeckPlan::UNDERIVED,
            ));
        }

        return DeckPlan::fromValues(array_values(array_map('strval', $archetype)));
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
