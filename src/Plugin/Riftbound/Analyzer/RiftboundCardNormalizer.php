<?php

namespace App\Plugin\Riftbound\Analyzer;

use DOMDocument;
use DOMXPath;
use InvalidArgumentException;

final class RiftboundCardNormalizer
{
    /**
     * <a id="les-noms-corriges"></a>
     * **Une faute de la source, corrigée par son nom** (task-188, ⚖️ n°2 tranché en A).
     *
     * Les noms suivent la source — « Master Yi, Honed », « Recruit », « Corinna Veraza » — sauf où
     * elle se trompe : la galerie écrit « Sky Crusier » pour `ven-060-166`, que la carte imprimée,
     * les listes et le corpus suivi nomment « Sky Cruiser ». La correction est clefée par l'id ET
     * par la faute : le jour où la source se corrige, elle ne s'applique plus et ne masque rien.
     */
    private const NAME_CORRECTIONS = [
        'ven-060-166' => ['Sky Crusier' => 'Sky Cruiser'],
    ];

    /**
     * <a id="les-textes-corriges"></a>
     * **Une faute de la source dans un TEXTE de règles, corrigée par son id et par la faute** (task-224, ⚖️ n°3) —
     * le modèle exact de `#les-noms-corriges`.
     *
     * La galerie termine le texte de `Rousing Display` (`rad-127-167`) par « *… play four to your base
     * instead.disa* » : un mot sans aucun sens collé au point final, que la carte imprimée ne porte pas. Un mot
     * qui ne veut rien dire n'a pas de forme que la grammaire puisse tolérer — à l'inverse du « ). » de la
     * task-223, une ponctuation réelle —, donc la faute se corrige ICI, jamais dans `cards.json` à la main.
     * Clefée par l'id ET par la faute : le jour où la source se corrige, la correction ne s'applique plus et ne
     * masque rien, et `RiftboundCardTextCorrectionTest` dit qu'elle est encore nécessaire.
     */
    public const TEXT_CORRECTIONS = [
        'rad-127-167' => ['instead.disa' => 'instead.'],
    ];

    /** `#le-nom-complet` — le `subtitle` d'une Legend de démarrage, recomposé en « nom - Starter ». */
    private const STARTER_SUBTITLE = 'Starter';

    /**
     * The closed set of printed card types, id => the label the corpus itself gives it.
     * Used only to repair `cardType.type` from the printed type line (see
     * `repairedCardTypes()`); the ids and labels are copied from the source data, they are
     * not invented here — the `en-us` gallery's since task-188 (⚖️ n°1 tranché en A, the language
     * of the rulebook), the French ones before.
     */
    private const CARD_TYPE_LABELS = [
        'unit' => 'Unit',
        'gear' => 'Gear',
        'spell' => 'Spell',
        'rune' => 'Rune',
        'legend' => 'Legend',
        'battlefield' => 'Battlefield',
    ];

    /**
     * Where `normalizeAll()` writes. Exposed so callers report the real path instead of
     * rebuilding their own guess.
     */
    public function getOutputPath(): string
    {
        return \dirname(__DIR__) . '/Resources/Cards/cards.normalized.json';
    }

    /**
     * Source ids seen more than once, id => occurrences. Reported by the console command so a
     * corpus that grows a duplicate says so instead of quietly losing a card.
     *
     * @var array<string, int>
     */
    private array $duplicateSourceIds = [];

    /**
     * Les `effect` de la source que ce normaliseur a REFUSÉ de prendre pour un texte, id => le
     * corps brut. Un seul cas aujourd'hui, `ven-103-166` (Shadows of the Past), dont l'`effect`
     * vaut « 1 » — un défaut de la donnée du fournisseur, pas une capacité.
     *
     * Écarter est permis, écarter en silence ne l'est pas : la commande le rapporte, exactement
     * comme elle rapporte un id vu deux fois. Sans cette ligne, une carte perdrait son Effect
     * Text sans que rien ne le dise, et le jour où le fournisseur corrigerait sa donnée personne
     * ne saurait qu'il y avait quelque chose à reprendre.
     *
     * @var array<string, string>
     */
    private array $discardedEffectTexts = [];

    /**
     * `#un-type-que-la-carte-dement` — id => the declared types the printed type line contradicts.
     *
     * @var array<string, list<string>>
     */
    private array $contradictedCardTypes = [];

    /**
     * @return array<string, list<string>>
     */
    public function contradictedCardTypes(): array
    {
        return $this->contradictedCardTypes;
    }

    /**
     * @return array<string, int>
     */
    public function duplicateSourceIds(): array
    {
        return $this->duplicateSourceIds;
    }

    /**
     * @return array<string, string>
     */
    public function discardedEffectTexts(): array
    {
        return $this->discardedEffectTexts;
    }

    public function normalizeAll(): void
    {
        $inputPath = \dirname(__DIR__) . '/Resources/Cards/cards.json';
        $outputPath = $this->getOutputPath();

        if (!is_file($inputPath)) {
            throw new \RuntimeException(sprintf('Cards file not found at path: %s', $inputPath));
        }

        $json = file_get_contents($inputPath);
        if ($json === false) {
            throw new \RuntimeException(sprintf('Failed to read cards file: %s', $inputPath));
        }

        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        $cards = $data['cards'] ?? [];
        if (!\is_array($cards)) {
            throw new \RuntimeException('Invalid cards.json structure: "cards" must be an array.');
        }

        // Keyed by id rather than appended, so a source card listed twice canonicalises to
        // one entry. `cards.json` ships `sfd-193-221` (Grandmaster at Arms) twice, byte for
        // byte, and every consumer downstream inherited it: the AST generator processed 1 181
        // cards and wrote 1 180 files, the second pass silently overwriting the first, and
        // nothing anywhere explained the missing one. Found by `report-gaps`, whose
        // DUPLICATE_CARD_ID category exists because the generator's run journal now records
        // ids it sees twice.
        //
        // Deduplicating here rather than in the generator: this is the single point where the
        // corpus enters the pipeline in canonical form, and a duplicate is a property of the
        // data, not of one reader of it.
        $normalized = [];
        $duplicateIds = [];
        $this->discardedEffectTexts = [];
        $this->contradictedCardTypes = [];
        foreach ($cards as $card) {
            if (!$this->isCorpusCard($card)) {
                continue;
            }

            $entry = $this->normalize($card);
            $id = \is_string($entry['id'] ?? null) ? $entry['id'] : null;
            if ($id === null) {
                $normalized[] = $entry;

                continue;
            }

            if (isset($normalized[$id])) {
                $duplicateIds[$id] = ($duplicateIds[$id] ?? 1) + 1;
            }

            $normalized[$id] = $entry;
        }

        $this->duplicateSourceIds = $duplicateIds;
        // Re-indexed: the file has always been a JSON array and every reader expects one.
        $newData = array_values($normalized);

        $encoded = json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new \RuntimeException('Failed to encode normalized cards JSON.');
        }

        // Write to a new file to avoid overriding the original source file
        $result = file_put_contents($outputPath, $encoded . PHP_EOL);
        if ($result === false) {
            throw new \RuntimeException(sprintf('Failed to write normalized cards file: %s', $outputPath));
        }
    }
    /**
     * Single definition of what belongs to the Riftbound corpus, shared by every consumer
     * of cards.json: a valid entry that is not one of the vendor/internal placeholder
     * cards whose id starts with "xxx-".
     *
     * The excluded prefix used to be "ven-", which was wrong: "ven" is the Vendetta SET
     * code (228 real, printed cards), not a placeholder marker. Excluding it kept the
     * whole set out of the corpus, and with it rules 827-829's Empower/Empowered/Flow -
     * including every Flow card the usage bound in src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#max-uses was designed
     * around and had never once seen real data for.
     */
    public function isCorpusCard(mixed $card): bool
    {
        if (!\is_array($card)) {
            return false;
        }

        $rawId = $card['id'] ?? null;

        return is_string($rawId) && $rawId !== '' && !str_starts_with($rawId, 'xxx-');
    }

    /**
     * @param array<string, mixed> $source
     *
     * @return array<string, mixed>
     */
    public function normalize(array $source): array
    {
        $id = $this->requiredString($source, 'id');
        $name = $this->correctedName($id, $this->fullName($source));
        $cardTypes = $this->repairedCardTypes($this->normalizeValues($source['cardType']['type'] ?? []), $source);

        return [
            'id' => $id,
            'collectorNumber' => $this->nullableInt($source['collectorNumber'] ?? null),
            'publicCode' => $this->nullableString($source['publicCode'] ?? null),
            'name' => $name,

            'set' => $this->normalizeSingleValue($source['set']['value'] ?? null),

            'classification' => [
                'cardTypes' => $cardTypes,
                'superTypes' => $this->normalizeValues(
                    $source['cardType']['superType'] ?? [],
                ),
                'tags' => $this->normalizeTags(
                    $source['tags']['tags'] ?? [],
                ),
            ],

            'rarity' => $this->normalizeSingleValue(
                $source['rarity']['value'] ?? null,
            ),

            'domains' => $this->normalizeValues(
                $source['domain']['values'] ?? [],
            ),

            'costs' => [
                'energy' => $this->extractNumericValue($source['energy'] ?? null),
                'power' => $this->extractNumericValue($source['power'] ?? null),
                'additional' => [],
            ],

            // `#la-might-dune-unite` — la Might est l'attribut d'une unité (142), jamais celle d'un gear.
            'might' => $this->unitMight($source, $cardTypes),

            // Le Might Bonus (règle 137) — « *Some cards have a Might Bonus in their lower right
            // corner, expressed as an operator plus an integer* », qui « *modulates the Might of
            // the card to which the card that has the Might Bonus is Attached* » (137.3). La 150.2
            // en fait une caractéristique des Equipment : « *Equipment have effect text and a
            // Might bonus.* »
            //
            // Il est ICI, à côté de `might`, et pas dans l'artefact CardAst : c'est une
            // caractéristique IMPRIMÉE (137.1) et non du texte de capacité — le schéma CardAst le
            // dit de lui-même (« *Printed identity/cost/might/type live in the normalized card
            // record and are cross-referenced by cardId* »).
            //
            // `0` et `null` ne se confondent pas : la 137.2 précise que le bonus « *can be +0* »,
            // donc 6 cartes du corpus valent bel et bien zéro là où 1 140 n'en portent pas du tout.
            // La source les distingue déjà (`mightBonus.value.id = 0` contre pas de champ).
            'mightBonus' => $this->extractNumericValue($source['mightBonus'] ?? null),

            'rules' => [
                'format' => 'plain_text',
                // `#les-textes-corriges` — une faute de la source, par son id et par la faute.
                'text' => $this->correctedText($id, $this->htmlToPlainText(
                    $source['text']['richText']['body'] ?? '',
                )),
                // L'Effect Text (règle 136) — « *a separate section of text below the Rules Text* »
                // (136.1), qui « *can contain additional Abilities* » (136.2).
                //
                // **Une clef à part et jamais une concaténation à `text`**, et c'est la décision de
                // forme de la task-20 : la 136.2.c fait de ces capacités celles de la carte à
                // laquelle l'Equipment est ATTACHÉ, inactives autrement (136.2.b), et la 136.2.d
                // fait que « *this* » y désigne l'attachement quand « *I* » désigne le porteur.
                // Concaténé, « *When I move* » d'`Eye of the Herald` se lirait comme le Move du
                // gear — un artefact structurellement valide et sémantiquement faux, exactement le
                // piège que `docs/CARDAST.md` décrit.
                //
                // Même `htmlToPlainText()` que `text` : c'est le même genre de corps `richText`, et
                // s'en donner un second ferait deux façons de lire un `<li>`.
                'effectText' => $this->effectText($source, $id),
            ],
        ];
    }

    /**
     * Le corps de l'Effect Text, ou `null` — y compris quand la source en porte un qui n'est pas
     * un texte.
     *
     * `ven-103-166` (Shadows of the Past) déclare `effect.richText.body = "<p>1</p>"`. Ce n'est
     * pas une capacité, c'est un défaut de la donnée du fournisseur : le passer à la grammaire
     * produirait un nœud sur le chiffre 1, donc une carte qui affirmerait quelque chose que rien
     * n'imprime. Il est donc écarté — et **journalisé**, parce qu'un écart silencieux est
     * indistinguable d'une carte sans Effect Text.
     *
     * Le critère est étroit exprès : un corps réduit à un entier. Toute autre forme passe, y
     * compris un texte que la grammaire ne saura pas lire — ça, c'est le travail des trois
     * rapports, pas celui du normaliseur.
     *
     * @param array<string, mixed> $source
     */
    private function effectText(array $source, string $id): ?string
    {
        $text = $this->htmlToPlainText($source['effect']['richText']['body'] ?? '');

        if ($text === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $text) === 1) {
            $this->discardedEffectTexts[$id] = $text;

            return null;
        }

        return $text;
    }

    /**
     * Completes `cardType.type` from the type line printed on the card itself.
     *
     * `cardType.type` is wrong in the source for at least one card: VEN-058/166 (Patched
     * Porobot) is printed "Unit, Gear" and declares only `unit`, so every consumer
     * downstream — the AST, the KPI counting gear, the browser's type filter — saw a
     * plain unit. The card image's `accessibilityText` carries the printed type line
     * ("Riftbound Unit, Gear: Patched Porobot.") and it is right where the structured
     * field is wrong, on that card and on the 1 180 others.
     *
     * Two guardrails, because the repair reads prose:
     *   - a name is only accepted if it is one of the six printed types
     *     (`CARD_TYPE_LABELS`) — anything else the vendor ever writes there is ignored,
     *     including the "None" that tokens carry;
     *   - types are only ADDED, never removed or reordered. A structured field that says
     *     something still wins; this only fills what it left out.
     *
     * Fixing it here rather than editing `cards.json`: that file is the vendor's, re-fetched
     * whole, and a hand-edit would be lost at the next fetch without a trace in the diff.
     *
     * @param list<array{id: string|int|null, label: string|null}> $declared
     * @param array<string, mixed>                                 $source
     *
     * @return list<array{id: string|int|null, label: string|null}>
     */
    private function repairedCardTypes(array $declared, array $source): array
    {
        $printed = $source['cardImage']['accessibilityText'] ?? null;

        if (!is_string($printed) || !preg_match('/^Riftbound\s+([^:]+):/u', $printed, $matches)) {
            return $declared;
        }

        $printed = [];
        foreach (explode(',', $matches[1]) as $name) {
            $id = strtolower(trim($name));
            if (isset(self::CARD_TYPE_LABELS[$id])) {
                $printed[$id] = true;
            }
        }

        $declared = $this->withoutContradictedTypes($declared, $printed, $source);

        $known = [];
        foreach ($declared as $type) {
            if (is_string($type['id'] ?? null)) {
                $known[strtolower($type['id'])] = true;
            }
        }

        foreach (array_keys($printed) as $id) {
            if (isset($known[$id])) {
                continue;
            }

            $known[$id] = true;
            $declared[] = ['id' => $id, 'label' => self::CARD_TYPE_LABELS[$id]];
        }

        return $declared;
    }

    /**
     * <a id="un-type-que-la-carte-dement"></a>
     * **Un type déclaré que la ligne imprimée DÉMENT est retiré, et dit** (task-188).
     *
     * Jusqu'à Radiance, le champ structuré n'avait que des OUBLIS (Patched Porobot) : la réparation
     * ajoutait. La galerie de Radiance porte des CONTRADICTIONS — `Supernova` (« *Riftbound Spell:
     * Supernova. Deal 10 to a unit.* ») déclarée `unit`, `Battlefield Armorer` (« *Riftbound Unit* »)
     * déclarée `spell`, quatorze cartes relevées le 2026-10-06. Ajouter seulement en faisait des
     * « unit + spell », deux types qu'aucune carte n'imprime. La ligne imprimée fait foi (132, la
     * carte telle qu'elle est imprimée) : un des six types que la ligne lisible n'annonce pas est
     * retiré, et l'id est journalisé (`contradictedCardTypes()`), la commande le rapporte.
     *
     * Sur le corpus suivi avant Radiance, aucune carte ne déclarait un type que sa ligne dément
     * (`RiftboundCardTypeRepairTest`) : la règle y est un no-op. Une ligne qui ne nomme aucun des
     * six types (« *None* » des tokens) ne retire rien.
     *
     * @param list<array{id: string|int|null, label: string|null}> $declared
     * @param array<string, true>                                  $printed
     * @param array<string, mixed>                                 $source
     *
     * @return list<array{id: string|int|null, label: string|null}>
     */
    private function withoutContradictedTypes(array $declared, array $printed, array $source): array
    {
        if ($printed === []) {
            return $declared;
        }

        $kept = [];
        foreach ($declared as $type) {
            $id = is_string($type['id'] ?? null) ? strtolower($type['id']) : null;
            if ($id !== null && isset(self::CARD_TYPE_LABELS[$id]) && !isset($printed[$id])) {
                $this->contradictedCardTypes[(string) ($source['id'] ?? '')][] = $id;

                continue;
            }
            $kept[] = $type;
        }

        return $kept;
    }

    /**
     * <a id="le-nom-complet"></a>
     * **Le nom COMPLET d'une carte : « Akali, Brash », jamais « Akali ».**
     *
     * La galerie officielle a changé de forme (constaté le 2026-10-05, au Set Radiance) : là où elle
     * écrivait `name: "Ahri, Alluring"`, elle écrit désormais `name: "Ahri"` et `subtitle:
     * "Alluring"`. Tout ce dépôt nomme une carte par l'ancienne forme — les listes de decks
     * (`Resources/Decks/*.txt`), les tests, les dossiers de task — donc le nom se RECOMPOSE ici, au
     * seul point où le corpus entre dans le pipeline, et rien en aval n'a à connaître `subtitle`.
     *
     * **Une unité Champion se recompose en « Court, Sous-titre »** — la forme de la 132.4 (« *such a
     * card's name is "[Short Name], [Subtitle]"* ») —, et c'est mesuré sur les 351 cartes à `subtitle`
     * de la galerie contre le corpus suivi : 292 unités Champion redonnent leur nom suivi à
     * l'identique. Ailleurs le `subtitle` n'est PAS un sous-titre au sens de la 132.4 : sur une carte
     * Signature c'est le Champion auquel elle appartient (« Final Spark » / « Lux ») ; les recomposer
     * inventerait un nom qu'aucune carte n'imprime, ils gardent leur `name` tel quel.
     *
     * **Une Legend de démarrage garde « nom - Starter »** (task-188, ⚖️ n°2 tranché en A) : la galerie
     * écrit `name: "Dark Child"` + `subtitle: "Starter"`, et le nom suivi est recomposé depuis ce
     * `subtitle` (`STARTER_SUBTITLE`). Le nom nu n'entre en collision avec aucune carte de la galerie
     * (relevé le 2026-10-06 sur les quatre : `Dark Child`, `Lady of Luminosity`, `Might of Demacia`,
     * `Wuju Bladesman`) — le suffixe est gardé parce que c'est lui que les listes et les tests portent.
     *
     * Une entrée de l'ancienne forme n'a pas de `subtitle` et passe inchangée : les deux formes
     * cohabitent dans `cards.json` tant que les cartes déjà suivies n'y sont pas réécrites
     * (`riftbound:cards:fetch --update-existing`).
     *
     * @param array<string, mixed> $source
     */
    private function fullName(array $source): string
    {
        $name = $this->requiredString($source, 'name');
        $subtitle = $this->nullableString($source['subtitle'] ?? null);

        if ($subtitle === self::STARTER_SUBTITLE) {
            return $name . ' - ' . $subtitle;
        }

        if ($subtitle === null || !$this->isChampionUnit($source)) {
            return $name;
        }

        return $name . ', ' . $subtitle;
    }

    /**
     * <a id="la-might-dune-unite"></a>
     * **La Might d'une UNITÉ, et de rien d'autre** (task-188 ; règles 137, 137.3, 142).
     *
     * La galerie recopie désormais dans `might` le nombre qu'un Equipment porte en bas à droite —
     * `B.F. Sword` : `might` 3. Ce nombre n'est pas une Might : la 137 en fait un **Might Bonus**,
     * qui « *modulates the Might of the card to which the card that has the Might Bonus is
     * Attached* » (137.3), et ce normaliseur le lit déjà dans `mightBonus`. Repris tel quel,
     * quarante gears auraient une Might d'unité, que `LayersResolver` lirait comme celle de l'objet.
     *
     * La `might` n'est donc gardée que sur une carte dont le type IMPRIMÉ (`repairedCardTypes()`)
     * compte `unit` — `Patched Porobot`, « Unit, Gear », garde la sienne. Le corpus suivi ne porte
     * aucune Might hors des unités : la règle y est un no-op, et `RiftboundCardMightTest` tient les
     * deux sens sur le corpus réel.
     *
     * @param array<string, mixed>                                 $source
     * @param list<array{id: string|int|null, label: string|null}> $cardTypes
     */
    private function unitMight(array $source, array $cardTypes): ?int
    {
        if (!\in_array('unit', array_column($cardTypes, 'id'), true)) {
            return null;
        }

        return $this->extractNumericValue($source['might'] ?? null);
    }

    /** `#les-textes-corriges` — une faute de la source, corrigée par son id et par la faute. */
    private function correctedText(string $id, string $text): string
    {
        return strtr($text, self::TEXT_CORRECTIONS[$id] ?? []);
    }

    /** `#les-noms-corriges` — une faute de la source, corrigée par son id et par la faute. */
    private function correctedName(string $id, string $name): string
    {
        return self::NAME_CORRECTIONS[$id][$name] ?? $name;
    }

    /**
     * @param array<string, mixed> $source
     */
    private function isChampionUnit(array $source): bool
    {
        $ids = static fn (mixed $values): array => array_column(\is_array($values) ? $values : [], 'id');

        return \in_array('unit', $ids($source['cardType']['type'] ?? []), true)
            && \in_array('champion', $ids($source['cardType']['superType'] ?? []), true);
    }

    /**
     * @param array<string, mixed> $source
     */
    private function requiredString(array $source, string $key): string
    {
        $value = $source[$key] ?? null;

        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException(
                sprintf('Missing or invalid required field "%s".', $key),
            );
        }

        return trim($value);
    }

    /**
     * @param mixed $value
     */
    private function nullableString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    /**
     * @param mixed $value
     */
    private function nullableInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    /**
     * @param mixed $value
     *
     * @return array{id: string|int|null, label: string|null}|null
     */
    private function normalizeSingleValue(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        return [
            'id' => is_string($value['id'] ?? null) || is_int($value['id'] ?? null)
                ? $value['id']
                : null,
            'label' => $this->nullableString($value['label'] ?? null),
        ];
    }

    /**
     * @param mixed $values
     *
     * @return list<array{id: string|int|null, label: string|null}>
     */
    private function normalizeValues(mixed $values): array
    {
        if (!is_array($values)) {
            return [];
        }

        $normalized = [];

        foreach ($values as $value) {
            $item = $this->normalizeSingleValue($value);

            if ($item !== null) {
                $normalized[] = $item;
            }
        }

        return $normalized;
    }

    /**
     * @param mixed $tags
     *
     * @return list<string>
     */
    private function normalizeTags(mixed $tags): array
    {
        if (!is_array($tags)) {
            return [];
        }

        $normalized = [];

        foreach ($tags as $tag) {
            if (!is_string($tag)) {
                continue;
            }

            $tag = trim($tag);

            if ($tag !== '') {
                $normalized[] = $tag;
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Extracts structures such as:
     *
     * {
     *   "label": "Energy",
     *   "value": {
     *     "id": 4,
     *     "label": "4"
     *   }
     * }
     *
     * @param mixed $field
     */
    private function extractNumericValue(mixed $field): ?int
    {
        if (!is_array($field)) {
            return null;
        }

        return $this->nullableInt($field['value']['id'] ?? null);
    }

    private function htmlToPlainText(mixed $html): string
    {
        if (!is_string($html) || trim($html) === '') {
            return '';
        }

        // Preserve semantic line breaks before loading the HTML.
        $html = preg_replace(
            '#<br\s*/?>#i',
            "\n",
            $html,
        ) ?? $html;

        $html = preg_replace(
            '#</p\s*>#i',
            "\n",
            $html,
        ) ?? $html;

        // "Do one of the following based on its domain:<ul><li>...</li>
        // <li>...</li></ul>" (ogn-200-298 and 11 other corpus cards) - each
        // <li> needs the SAME semantic-line-break treatment <br>/</p>
        // already get above, or its content silently concatenates onto the
        // PREVIOUS list item's text with no separator at all (found by
        // executing this method against real richText and seeing the
        // domain-branch bullets glue into one unparseable line - a
        // normalization gap, not a Grammar-layer one).
        $html = preg_replace(
            '#<li[^>]*>#i',
            "\n",
            $html,
        ) ?? $html;

        $document = new DOMDocument('1.0', 'UTF-8');

        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML(
                '<?xml encoding="UTF-8"><body>' . $html . '</body>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
            );

            $xpath = new DOMXPath($document);
            $body = $xpath->query('//body')->item(0);

            $text = $body !== null
                ? $body->textContent
                : strip_tags($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $lines = preg_split('/\R/u', html_entity_decode($text, ENT_QUOTES | ENT_HTML5))
            ?: [];

        $lines = array_map(
            static fn (string $line): string => trim($line),
            $lines,
        );

        $lines = array_values(
            array_filter(
                $lines,
                static fn (string $line): bool => $line !== '',
            ),
        );

        return implode("\n", $lines);
    }
}
