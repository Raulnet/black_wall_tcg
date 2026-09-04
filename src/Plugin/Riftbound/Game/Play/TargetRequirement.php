<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Ce qu'une cible doit être** (355.9) — la contrainte, jamais la cible elle-même.
 *
 * <a id="pourquoi-pas-l-instance"></a>
 * ## Une contrainte compilée, une instance choisie : deux moments, deux objets
 *
 * `RiftboundEffectCompiler` produit un `CompiledEffect` **une fois par `cardId`**, comme une
 * fonction pure du corpus — deux parties qui jouent la même carte compilent le même objet. La cible,
 * elle, est un choix de la 355 fait *dans une partie*, à l'étape 2 du Process of Play, et la 355.15
 * l'y fige. Les deux ne peuvent donc pas vivre au même endroit : mettre l'instance dans la
 * compilation ferait d'un cache de corpus un état de partie.
 *
 * Le choix vit là où la règle le met — dans les `choices` du `ChainItem` (`ChainItem` `#choices`) —
 * et `EffectExecutor` les rapproche au moment de résoudre. `EffectStep::$targetInstanceId` reste
 * pour les appelants **internes** qui construisent un pas avec une cible déjà connue (le Combat, le
 * Cleanup) : eux n'ont jamais eu de choix à faire.
 *
 * <a id="ce-qu-elle-porte"></a>
 * ## Quatre champs, et ils sont mesurés sur le corpus plutôt que prévus
 *
 * Les 31 cartes que `targeting_effect` refusait portent **22 formes distinctes** de nœud `target`,
 * dont deux en couvrent la moitié : `a unit` et `a unit at a battlefield`. Les trois champs
 * ci-dessous sont exactement ce que ces formes-là demandent, et tout le reste — `each`, `up_to`,
 * `all`, un `excludes`, un `namedConditions`, une comparaison de statistique, une référence à une
 * cible déjà choisie — reste **refusé et compté** (`EffectCompilationRefusal::TargetingEffect`,
 * dont le détail nomme désormais la forme). Élargir la contrainte est un travail mesurable ; la
 * deviner d'avance aurait produit des champs qu'aucune carte ne remplit.
 *
 * <a id="ici"></a>
 * ## Le quatrième dit « *here* », et c'est une RELATION et non une propriété
 *
 * ```
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities…
 *            This can usually be recognized by the presence of words like "here," "my," or "its."
 * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their Base.
 * ```
 *
 * Les trois premiers champs se lisent sur la **candidate** — son type, son contrôleur, la Location
 * où elle est. `atSourceLocation` ne se lit sur personne : il compare la Location de la candidate à
 * celle de la **source de la capacité**, donc il demande un second objet que
 * `RiftboundTargetView::legalFor()` ne recevait pas. C'est la seule raison pour laquelle il a fallu
 * changer une signature là-bas plutôt que d'ajouter un `if` dans `admits()`.
 *
 * **Mesuré : 92 nœuds `target` du corpus le portent, sur 90 cartes** — le prédicat de cible le plus
 * fréquent de loin, les dix-sept autres totalisant 44 occurrences. C'est le « *here* » des Attack
 * Triggers (`Crackshot Corsair`, `Yasuo, Remorseful`, `Lucian, Gunslinger`…).
 *
 * <a id="la-regle-gagne"></a>
 * **La grammaire l'appelle `is_at_my_battlefield` et la règle dit LOCATION** — la 141.1.a.1 met une
 * unité « *at one of several Locations … a Battlefield **or their Base*** ». Pris à la lettre, le
 * nom de l'artefact rendrait `false` sur deux unités qui se font face à une Base, c'est-à-dire
 * appliquerait **moins** que la carte. C'est exactement l'arbitrage que la task-35 a tranché pour le
 * « *there* » d'`En Garde` (`.agent/moteur.md`, « la lecture de l'artefact et celle de la règle
 * divergent sur un mot, et c'est la règle qui gagne ») : ce champ lit une **Location**.
 *
 * <a id="pas-une-cible"></a>
 * ## Ce qui n'est PAS une cible, et que la 355.10 range ailleurs
 *
 * - **le Battlefield de « Kill a unit at a battlefield »** — 355.10.b : « *targets a unit, but not
 *   a battlefield, because the units are targets and "at a battlefield" is a restriction* ». D'où
 *   `atBattlefield`, un booléen de **restriction** et pas une seconde cible à choisir ;
 * - **« Kill all gear »** — 355.10.d, programmatique : aucun choix n'est jamais possible. Le nœud
 *   `each`/`all` du CardAst est donc refusé ici et devra être **exécuté sans cible**, pas ciblé ;
 * - **une main, un deck** — 355.10.a : une zone dont le statut d'information n'est pas Public ne se
 *   cible pas. Aucune forme de cette classe n'y mène : la 355.9.a.1 fait de « unit » un objet du
 *   **Board**, et c'est là que `RiftboundTargetView` cherche.
 */
final readonly class TargetRequirement
{
    /**
     * @param list<string> $cardTypeIds les classifications acceptées (`unit`, `gear`…), dans le
     *                                 vocabulaire du corpus ; **non vide**, ce que le constructeur
     *                                 vérifie plutôt que de le promettre par une annotation
     * @param TargetController|null  $controller  355.9.b, relatif au contrôleur de l'item —
     *                                            `null` quand la clause ne restreint rien
     *                                            (`TargetController` `#absence`)
     * @param bool $atBattlefield 355.10.b — « at a battlefield » restreint la cible à une Location
     *                            de Battlefield ; `false` veut dire « n'importe où sur le Board »
     *                            (355.9.a.1), Base comprise, et jamais « à la Base »
     * @param bool $atSourceLocation 359.3.f.1 / 141.1.a.1 — « *here* » : la cible doit être à la
     *                               **Location de la source** de la capacité (`#ici`). `false` ne
     *                               veut pas dire « ailleurs » mais « la clause ne dit rien du
     *                               lieu », comme les deux champs au-dessus
     * @param TargetTag|null $tag 150.2 / 821.1.c — le **tag** que la candidate doit porter, dans
     *                            le vocabulaire fermé de {@see TargetTag} (`#le-cinquieme`).
     *                            `null` veut dire « la clause ne dit rien du tag », comme les
     *                            trois champs au-dessus, et jamais « aucun tag »
     */
    public function __construct(
        public array $cardTypeIds,
        public ?TargetController $controller = null,
        public bool $atBattlefield = false,
        public bool $atSourceLocation = false,
        public ?TargetTag $tag = null,
    ) {
        if ($cardTypeIds === []) {
            // Une cible sans type acceptable ne peut jamais être satisfaite, donc la carte ne
            // serait jamais jouable — un refus de compilation est la réponse, pas un objet vide.
            throw new \LogicException('Rule 355.9.a: a target requirement must name at least one card type.');
        }
    }

    /** Cette classification est-elle l'une de celles que la clause accepte ? */
    public function admitsType(string $cardTypeId): bool
    {
        return in_array($cardTypeId, $this->cardTypeIds, true);
    }

    /**
     * <a id="le-cinquieme"></a>
     * **150.2 / 821.1.c** — ces tags satisfont-ils la clause ?
     *
     * `true` quand la clause n'en demande aucun : l'absence de restriction n'écarte personne, la
     * stance de `controller` (`TargetController` `#absence`) et des deux booléens de Location.
     *
     * **Le tag se lit sur la candidate et jamais sur son TYPE**, alors que les deux vivent dans la
     * même table de classifications : `unit` et `equipment` y sont deux lignes de la même carte, et
     * un moteur qui les confondrait rendrait « un gear » et « une carte taguée Equipment » égaux —
     * ils ne le sont que sur le corpus d'aujourd'hui (mesuré : **40 cartes taguées `Equipment`, 40
     * de type `gear`**), et ce serait une coïncidence promue en règle.
     *
     * @param list<string> $tags les `originId` des tags de la candidate
     */
    public function admitsTags(array $tags): bool
    {
        return $this->tag === null || in_array($this->tag->value, $tags, true);
    }

    /**
     * Ce que la contrainte demande, dans une forme qu'un journal et un écran peuvent lire.
     *
     * @return array{cardTypeIds: list<string>, controller: string|null, atBattlefield: bool, atSourceLocation: bool, tag: string|null}
     */
    public function describe(): array
    {
        return [
            'cardTypeIds' => $this->cardTypeIds,
            'controller' => $this->controller?->value,
            'atBattlefield' => $this->atBattlefield,
            'atSourceLocation' => $this->atSourceLocation,
            'tag' => $this->tag?->value,
        ];
    }
}
