<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Ce qu'un fournisseur produit, confronté à ce qu'un écouteur **restreint** — le lien PRATIQUE
 * derrière le lien nominal (14.1).
 *
 * <a id="le-grief"></a>
 * **Le grief que cette classe répare.** L'appariement de l'[étape 12](../../document/deck-analyse/roadmap.md#etape-12)
 * lie fournisseurs et écouteurs par la seule clef d'événement : deux cartes qui prononcent
 * `card_played` sont rangées ensemble, qu'elles se déclenchent l'une l'autre ou non. Le cas qui a
 * ouvert l'étape 14 est `event:card_played` sur `Zed Lex 1` — `Fizz, Trickster` rejoue un **sort**
 * depuis la corbeille, et les cinq écouteurs du deck attendent tous autre chose : quatre écoutent
 * *leur propre* entrée (`subject.object: self`, et ce sont des unités quand Fizz rejoue un sort),
 * le cinquième attend un **gear** adverse. La ligne disait « ces cartes partagent un événement » ;
 * l'écran laissait lire « ces cartes se déclenchent entre elles ».
 *
 * <a id="trois-issues"></a>
 * **Trois issues, et la troisième n'est pas un échec.**
 *
 * | Niveau | Ce qu'il affirme |
 * |---|---|
 * | `practical` | rien dans les deux artefacts n'interdit que ce fournisseur déclenche cet écouteur |
 * | `nominal` | une restriction **démontre** que non — c'est une affirmation, pas un doute |
 * | `indeterminate` | l'artefact dit qu'une restriction existe **sans la représenter** (`unrecorded`) |
 *
 * L'asymétrie est voulue et c'est la doctrine de toute cette couche : elle rend des **plafonds**
 * (`ChainCeiling`, `maxUses`, le plancher de coût), donc l'absence d'obstacle vaut « atteignable »
 * et jamais « certain ». `practical` ne promet donc pas qu'on tirera les deux cartes, qu'on pourra
 * les payer, ni que le plateau s'y prêtera — il dit que la restriction ne s'y oppose pas. Seul
 * `nominal` est une **démonstration**, et c'est pour ça qu'il ne se prononce que sur des
 * restrictions écrites des deux côtés.
 *
 * <a id="unrecorded"></a>
 * **`unrecorded` est une réponse honnête et surtout pas un défaut à masquer.** La task-04 a rendu
 * `TriggerNode.subject` **requis** (schéma 2.150) précisément pour qu'une absence explicite de
 * restriction (`any`) cesse d'être indistinguable d'une restriction que personne n'a enregistrée
 * (`unrecorded`) — et les 93 clauses restantes sont tarifées dans `report-gaps`. Traiter
 * `unrecorded` comme `any` rendrait « pratique » un lien que le corpus ne sait pas juger, ce qui
 * est exactement l'erreur que 14.1 corrige, une couche plus bas. `Vex, Apathetic` (« *when an
 * opponent plays a unit while I'm at a battlefield* ») est le cas du corpus : sa localité est
 * `unrecorded`, donc son lien à Fizz reste indéterminé au lieu d'être compté pratique.
 *
 * <a id="une-derivation"></a>
 * **Le repérage des nœuds du fournisseur n'est pas refait ici** : `ChainCeiling::producingNodes()`
 * le rend, parce que « qu'est-ce qui produit cet événement ? » doit avoir **une** réponse dans ce
 * dossier. L'étape 12 a payé deux fois pour l'apprendre.
 *
 * <a id="pas-de-score"></a>
 * **Aucun score, aucune somme.** Un niveau est une étiquette d'un vocabulaire fermé à trois
 * valeurs ; il n'y a pas de champ scalaire où un poids pourrait se loger, et les niveaux de
 * plusieurs paires ne se moyennent pas — ils se résument par le plus fort, ce qui est une lecture
 * et non une note.
 */
final readonly class ChainLink
{
    /** Rien dans les deux artefacts n'interdit ce déclenchement. */
    public const PRACTICAL = 'practical';

    /** Une restriction écrite démontre que ce fournisseur ne déclenche pas cet écouteur. */
    public const NOMINAL = 'nominal';

    /** Une restriction existe et l'artefact ne la représente pas. */
    public const INDETERMINATE = 'indeterminate';

    /**
     * Du plus faible au plus fort — l'ordre dans lequel une paire l'emporte sur une autre quand on
     * résume un appariement entier.
     *
     * `practical` domine parce qu'**une** paire qui se déclenche suffit à faire de l'appariement
     * une chaîne réelle ; `indeterminate` passe devant `nominal` parce qu'un doute n'est pas une
     * réfutation, et l'inverse ferait passer pour démontré ce qui n'est qu'inconnu.
     *
     * @var list<string>
     */
    public const LEVELS = [self::NOMINAL, self::INDETERMINATE, self::PRACTICAL];

    public function __construct(
        private ChainCeiling $ceiling,
        private CardTypes $cardTypes,
    ) {
    }

    /**
     * Le niveau de lien entre un fournisseur et un écouteur, pour un événement donné.
     *
     * @param array<string, mixed> $provider l'artefact de la carte qui fait survenir l'événement
     * @param array<string, mixed> $consumer l'artefact de la carte qui l'écoute
     */
    public function between(array $provider, array $consumer, string $eventId, string $consumerId): string
    {
        $produced = $this->ceiling->producingNodes($provider, $eventId);
        $subjects = $this->subjects($consumer, $eventId);

        // L'index a rangé ces deux cartes aux deux bouts d'une clef ; si l'une des deux moitiés
        // est introuvable ici, c'est un désaccord entre deux lectures, pas une incompatibilité —
        // et le dire « indéterminé » est la seule réponse qui ne mente pas.
        if ($produced === [] || $subjects === []) {
            return self::INDETERMINATE;
        }

        $types = $this->cardTypes->of($consumerId);

        $best = self::NOMINAL;
        foreach ($subjects as $subject) {
            foreach ($produced as $node) {
                $best = $this->strongest($best, $this->confront($subject, $node, $types));
            }
        }

        return $best;
    }

    /** Le plus fort de deux niveaux — jamais une moyenne. */
    public function strongest(string $left, string $right): string
    {
        return array_search($right, self::LEVELS, true) > array_search($left, self::LEVELS, true)
            ? $right
            : $left;
    }

    /**
     * Une restriction d'écouteur contre un nœud de fournisseur.
     *
     * @param array<string, mixed> $subject le `TriggerNode.subject` de l'écouteur (schéma 2.150)
     * @param array<string, mixed> $node    le nœud du fournisseur qui produit l'événement
     * @param list<string>         $types   les types imprimés de l'écouteur
     */
    private function confront(array $subject, array $node, array $types): string
    {
        // Le corpus DIT qu'une restriction existe sans la porter : ni `any` ni une démonstration.
        if (($subject['object'] ?? 'unrecorded') === 'unrecorded'
            || ($subject['location'] ?? 'unrecorded') === 'unrecorded') {
            return self::INDETERMINATE;
        }

        $producedTypes = $this->filterTypes($node['target']['filter'] ?? null);
        $producedSide = $this->controller($node['target']['filter'] ?? null);

        if ($subject['object'] === 'any') {
            return self::PRACTICAL;
        }

        if ($subject['object'] === 'self') {
            return $this->onItself($producedTypes, $producedSide, $types);
        }

        return $this->onFiltered($subject, $producedTypes, $producedSide);
    }

    /**
     * « Quand **je** … » — l'événement doit survenir *sur l'écouteur lui-même* (383.4.a).
     *
     * Le fournisseur ne le déclenche donc que s'il peut produire l'événement sur CETTE carte, et
     * deux restrictions écrites suffisent à démontrer que non :
     *
     * - **le côté** : un nœud qui ne vise que l'adversaire (`controller: enemy`) ne touchera jamais
     *   une carte de cette liste-ci — c'est la moitié « les unités/gears *adverses* » du grief ;
     * - **le type** : `Fizz, Trickster` rejoue un sort, `Tideturner` est une unité. Aucun rejeu de
     *   sort ne joue une unité, donc le lien est vide, et c'est cette ligne qui vide quatre des
     *   cinq écouteurs de la chaîne qui a ouvert l'étape.
     *
     * Sans l'une ou l'autre, on ne démontre rien : le nœud peut produire n'importe quoi, donc
     * peut-être bien cette carte — un plafond répond « atteignable ».
     *
     * @param list<string> $producedTypes
     * @param list<string> $types
     */
    private function onItself(array $producedTypes, ?string $producedSide, array $types): string
    {
        if ($producedSide === 'enemy') {
            return self::NOMINAL;
        }

        if ($producedTypes !== [] && $types !== [] && array_intersect($producedTypes, $types) === []) {
            return self::NOMINAL;
        }

        return self::PRACTICAL;
    }

    /**
     * « Quand une carte *qui …* » — deux restrictions face à face.
     *
     * On ne conclut à l'incompatibilité que si les deux côtés déclarent la même dimension et
     * qu'elles sont disjointes. Un côté muet ne réfute rien : c'est une largeur, pas une
     * contradiction.
     *
     * @param array<string, mixed> $subject
     * @param list<string>         $producedTypes
     */
    private function onFiltered(array $subject, array $producedTypes, ?string $producedSide): string
    {
        $filter = $subject['filter']['filter'] ?? null;
        $wantedTypes = $this->filterTypes($filter);
        $wantedSide = $this->controller($filter);

        if ($wantedTypes !== [] && $producedTypes !== []
            && array_intersect($wantedTypes, $producedTypes) === []) {
            return self::NOMINAL;
        }

        if ($wantedSide !== null && $producedSide !== null && $wantedSide !== $producedSide) {
            return self::NOMINAL;
        }

        return self::PRACTICAL;
    }

    /**
     * @return list<string>
     */
    private function filterTypes(mixed $filter): array
    {
        $ids = \is_array($filter) ? ($filter['cardTypeIds'] ?? null) : null;

        return \is_array($ids) ? array_values(array_filter($ids, is_string(...))) : [];
    }

    private function controller(mixed $filter): ?string
    {
        $controller = \is_array($filter) ? ($filter['controller'] ?? null) : null;

        return \is_string($controller) ? $controller : null;
    }

    /**
     * Les restrictions que cette carte pose sur cet événement — une par capacité qui l'écoute.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<array<string, mixed>>
     */
    private function subjects(array $artifact, string $eventId): array
    {
        $subjects = [];
        foreach ($this->walk($artifact) as $node) {
            $trigger = $node['trigger'] ?? null;
            if (!\is_array($trigger) || !\is_array($trigger['events'] ?? null)) {
                continue;
            }

            if (!\in_array($eventId, $trigger['events'], true)) {
                continue;
            }

            if (\is_array($trigger['subject'] ?? null)) {
                $subjects[] = $trigger['subject'];
            }
        }

        return $subjects;
    }

    /**
     * @param array<mixed> $node
     *
     * @return \Generator<array<string, mixed>>
     */
    private function walk(array $node): \Generator
    {
        if (!array_is_list($node)) {
            /** @var array<string, mixed> $node */
            yield $node;
        }

        foreach ($node as $value) {
            if (\is_array($value)) {
                yield from $this->walk($value);
            }
        }
    }
}
