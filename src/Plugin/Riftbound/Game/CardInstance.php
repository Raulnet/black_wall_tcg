<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * A specific physical card IN PLAY - distinct from CardAst (the parsed,
 * static rules text of a card definition) and from CardKnowledge (offline
 * metrics/synergy, per PROJECT_GUIDELINES.md principle 5's offline/runtime
 * split). Two copies of the same named card are two different CardInstances
 * sharing the same $cardId.
 *
 * Deliberately thin for the MVP: identity, location, and the handful of
 * state flags every card type needs (exhausted, buffs). Layer-resolved
 * effective stats (rule 475-482, e.g. current Might after Attached
 * modifiers) are NOT stored here - PROJECT_GUIDELINES §7.3 requires a
 * separate LayersResolver component to compute those on demand from this
 * object plus whatever is Attached to it, never a cached/stale number
 * sitting on the instance itself.
 *
 * **Le `LayersResolver` existe depuis la task-23, et cette classe n'a pas changé de doctrine** :
 * ce qu'elle porte est ce qui ENTRE dans le calcul de la 479 — les dégâts marqués (418.1.b),
 * l'épuisement (415), les désignations que le Cleanup pose (323.2) et, depuis la tranche 3, le
 * compteur de Buff (427, 702) — et, depuis la task-41, le statut **Empowered** (442.1.a), depuis
 * la task-70 le statut **Stunned** (424.1.a). Aucun n'est une caractéristique résolue ; chacun est
 * un fait du plateau que rien d'autre ne dérive.
 * Voir `$buffed` `#frontiere-7-3`, qui écrit la frontière une fois pour toutes, et `$empowered`
 * `#pourquoi-ici`, qui l'applique une seconde fois à un état que le règlement TYPE lui-même.
 */
final class CardInstance implements \JsonSerializable
{
    /** @var list<string> free-form status/buff markers (rule GameStructure.json "Buffs and status markers") - kept as opaque strings for the MVP; a real Buff value object comes later once LayersResolver needs to interpret them, not before. */
    private array $statusMarkers = [];

    /**
     * Rule 418.1.b — damage MARKED on this unit, which is the whole of what "dealing damage" does
     * (418.1.c: "Damage is marked on each unit separately").
     *
     * **Marked damage is not lost Might.** Rule 475-482's effective Might is computed by the
     * LayersResolver this class refuses to pre-compute, and comparing the two is the task-05
     * question (does this unit die?), not this property's. What is stored here is exactly the
     * number the rulebook says to mark, and nothing derived from it.
     */
    private int $damage = 0;

    /**
     * <a id="marque-par"></a>
     * **142.4.c — QUI a marqué ces dégâts** (task-193, schéma 1.85, ADR 0121) : les sièges dont un
     * sort, une capacité ou une unité a infligé des dégâts encore marqués sur cette unité, triés et
     * sans doublon. « *Any amount of YOUR damage is enough to kill enemy units* » (`Elder Dragon`) altère
     * le létal « *for enemy units that have damage marked by you* » — la règle lit un siège, jamais un
     * montant par siège, donc rien de plus n'est stocké. Vidée avec les dégâts (419.1 entier, 124.1).
     *
     * @var list<int>
     */
    private array $damagedBy = [];

    /**
     * **702.3 / 427.1.b — le compteur de Buff posé sur cette unité**, et il n'y en a qu'un.
     *
     * ```
     * 702.2.a. To Buff a Unit, a player chooses a Unit and then places a buff on it. That Unit is
     *          Buffed for as long as the buff remains on it.
     * 702.3.   There can only be one Buff on a Unit at a time.
     * 702.3.a. If a Buff is added, or instructed to be added, on a Unit that already has a Buff,
     *          it is not placed instead.
     * 703.     Each Buff individually contributes +1 Might to a Unit.
     * ```
     *
     * <a id="un-booleen"></a>
     * <a id="un-compteur"></a>
     * ## Un COMPTE depuis le schéma 1.58, que la règle borne à un sauf permission
     *
     * La 702.3 borne le compte à un, et la 427.1.b.1 en fait une propriété du geste plutôt qu'une
     * conséquence arithmétique — « *it does not get another one* ». **La 427.1.b.2 nomme
     * l'exception** (« *Some effects may grant a Game Object permission to be Buffed multiple
     * times* »), et `Lee Sin, Ascetic` (ogn-078-298, « *I can have any number of buffs* ») l'a
     * rendue exécutable (task-148, [ADR 0081](../../../../docs/adr/0081-schema-1-58-plusieurs-buffs.md)) :
     * le champ est devenu le compteur que ce docblock annonçait — un élargissement, pas une
     * reprise. La borne reste celle de la règle : `placeBuff()` ne pose un SECOND compteur que si
     * l'appelant dit que la permission est accordée, et la 703 (« *Each Buff individually* ») est
     * la même phrase qu'avant.
     *
     * <a id="frontiere-7-3"></a>
     * ## Pourquoi il a le droit d'être ici, là où une Might ne l'a pas
     *
     * §7.3 refuse à cette classe les **statistiques résolues par couches**, et la Might en est une
     * (`LayersResolver`). Un Buff n'en est pas une : la 704 en fait un **Game Object** posé sur
     * l'unité — « *Buffs are Game Objects and may be referenced, counted, or affected by other
     * effects* » —, donc une **entrée** du calcul de la 479.4 et non son résultat, exactement
     * comme `damage` (418.1.b) et `exhausted` (415). La frontière n'est pas « ce qui touche à la
     * Might reste dehors » mais « ce qui se **dérive** ne se range pas » : ce compteur ne se
     * dérive de rien, il est posé par un geste (427) et rien d'autre ne l'écrit.
     *
     * Il vit sur l'instance plutôt que sur `Boardgame::$activeEffects` pour la même raison qu'il
     * n'est pas un `ActiveEffect` : ce que la 427 pose n'est pas un effet à durée mais un objet
     * attaché à celui-ci, que la 705 retire quand l'unité quitte le jeu et que la 317.2.c ne
     * regarde pas.
     */
    private int $buffs = 0;

    /**
     * **442.1.a — l'objet est-il Empowered ?**, un état binaire du Board.
     *
     * ```
     * 442.1.   Empowering is the act of rendering one or more Game Objects Empowered.
     * 442.1.a. Empowered is a binary state. A Game Object is Empowered or it isn't.
     * 442.1.b. An Empowered Game Object can not be Empowered.
     * 442.1.c. If a Game Object is instructed to be Empowered when it is already Empowered,
     *          nothing additional happens.
     * 442.2.   "Empowered" is a state for Game Objects on the board that other game effects and
     *          abilities can reference.
     * ```
     *
     * <a id="binaire-par-la-regle"></a>
     * ## Un booléen que la règle DONNE, là où celui du Buff se déduisait
     *
     * `$buffed` est un booléen parce que la 702.3 borne un compte à un (`#un-booleen`) — c'est une
     * lecture, et le docblock a dû l'argumenter. Ici la 442.1.a écrit le type en toutes lettres,
     * « *Empowered is a **binary state*** », et la 442.1.b le redit du côté du geste. Il n'y a
     * donc rien à déduire, et un entier serait un état que la règle nomme impossible.
     *
     * <a id="un-compte-sous-permission"></a>
     * **La 442.1.c.1 nomme l'exception** (« *Some effects may grant a Game Object permission to be
     * Empowered multiple times. Such an effect ignores this restriction.* »), exactement comme la
     * 427.1.b.2 le fait pour le Buff, et `Kayle, Justified` l'accorde (« *I can be [Empowered] up to
     * three times* », task-200, [ADR 0126](../../../../docs/adr/0126-schema-1-88-plusieurs-empowerments.md)).
     * Le champ est donc devenu un COMPTE — combien de fois l'objet a été Empowered —, et l'état de
     * la 442.1.a se LIT dessus (`isEmpowered()` : au moins une fois). La borne n'est pas ici : elle
     * vient de la permission, que la Game Action lit (`Empower` `#sous-permission`) ; sans
     * permission elle vaut 1 et la 442.1.b est la phrase d'avant. Le payload garde la clef
     * `empowered` (le booléen de la 442.1.a, que les vues servent) et n'écrit le compte que
     * quand il dépasse un (`empowerments`, schéma 1.88).
     *
     * <a id="pourquoi-ici"></a>
     * ## Pourquoi il a le droit d'être ici — la frontière de `$buffed`, mot pour mot
     *
     * §7.3 refuse à cette classe les **statistiques résolues par couches**. Empowered n'en est pas
     * une : la 442.2 en fait un **état** de l'objet qu'un geste pose (442.1) et que rien ne dérive,
     * de la même nature que `damage` (418.1.b), `exhausted` (415) et le compteur de Buff (704). La
     * frontière n'est pas « ce qui touche à ce que la carte fait reste dehors » mais « ce qui se
     * **dérive** ne se range pas ».
     *
     * **Il n'est PAS un `ActiveEffect`**, et c'est le ⚖️ n°1 de la task-41 (option A) : un effet de
     * la 475-482 expire à la 317.2.c (« *All "this turn" effects expire* ») alors que rien dans la
     * 442 ne borne l'état à un tour, et une liste accepte deux entrées identiques là où la 442.1.a
     * n'en connaît qu'une. Les deux moitiés de l'option B étaient donc fausses.
     */
    private int $empowerments = 0;

    /**
     * **424.1.a — cette unité est-elle Stunned ?**, un état binaire du Board.
     *
     * ```
     * 424.1.     Stunning is the act of selecting one or more Units on the Board and rendering them
     *            Stunned.
     * 424.1.a.   Stunned is a binary state. A Unit is Stunned or it isn't.
     * 424.1.a.1. A Stunned Unit can not be Stunned again.
     * 424.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of turn cleanup.
     * 424.1.b.   A Stunned Unit does not contribute its might to damage in the combat damage step.
     * 424.1.c.   A Stunned Unit must still have damage applied to it equal to, or greater than, its
     *            full might value to be killed.
     * ```
     *
     * <a id="binaire-par-la-regle-aussi"></a>
     * ## Un booléen que la règle DONNE, la seconde fois de ce moteur
     *
     * `$empowered` `#binaire-par-la-regle` a fait le même chemin : la 442.1.a écrivait « *binary
     * state* » en toutes lettres, et la 424.1.a l'écrit **au mot près**. Il n'y a donc rien à
     * déduire, à la différence de `$buffed` — que la 702.3 a fallu borner pour en tirer un booléen.
     *
     * <a id="pourquoi-ici-aussi"></a>
     * ## Pourquoi il a le droit d'être ici — la frontière de `$buffed`, une troisième fois
     *
     * §7.3 refuse à cette classe les **statistiques résolues par couches**. Stunned n'en est pas
     * une, et la 424.1.c le dit mieux que n'importe quel raisonnement de ce dossier : « *must still
     * have damage applied to it equal to, or greater than, its **full might value** to be killed* ».
     * La Might d'une unité Stunned est **entière** ; ce que le statut change est la **somme** que
     * la 467.2.a/b calcule, c'est-à-dire un lecteur et non la valeur (`CombatProcess::totalMight()`).
     * Le poser en `ActiveEffect` ou en couche de la 479 aurait fait redescendre la Might servie, ce
     * que la 424.1.c interdit.
     *
     * **Il n'est PAS un `ActiveEffect`** non plus, et c'est le raisonnement du ⚖️ n°1 de la task-41
     * relu : un effet de la 475-482 expire à la 317.2.c avec tous les autres, or la 424.1.a.2 nomme
     * le **même** point du ménage — 3d — pour une raison qui lui est propre, et une liste accepte
     * deux entrées identiques là où la 424.1.a.1 en refuse une seconde. Le retrait vit donc chez le
     * Cleanup, dans le pas que la règle nomme ({@see \App\Plugin\Riftbound\Game\Cleanup\Cleanup}
     * `#le-3d-a-deux-regles`).
     *
     * <a id="stun-tombe"></a>
     * ## Il tombe en franchissant la ligne Board / Non-Board (124.1)
     *
     * ```
     * 124.1. Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
     *        Modifications of all kinds cease to be tracked on it in all capacities.
     *        Examples: Damage is cleared. Counters are removed. … Statuses are cleared.
     * 124.2. A Game Object can have any of the following statuses (non-exhaustive): … Stunned …
     * ```
     *
     * La 124.2 **nomme** Stunned parmi les statuses, et la 124.1 dit ce qu'il advient d'un status
     * qui franchit la ligne. C'est un cran plus direct que pour `$empowered`, où il a fallu la
     * 442.2 (« *a state for Game Objects **on the board*** ») : ici le règlement liste l'état
     * lui-même. Base ↔ Battlefield le garde — c'est le même objet qui marche —, le Trash, la main
     * et la Champion Zone le retirent.
     */
    private bool $stunned = false;

    /**
     * **709 — la dernière Might que le Cleanup a CONSTATÉE sur cet objet**, `null` tant qu'aucun ne
     * l'a lue.
     *
     * ```
     * 709. A Unit "becomes Mighty" at the moment its Might changes from being less than 5 to being
     *      5 or greater.
     * ```
     *
     * <a id="une-memoire"></a>
     * ## Une mémoire, jamais une dérivation — et c'est ce qui la rend admissible ici
     *
     * §7.3 refuse à cette classe les **statistiques résolues par couches**, et la Might en est une.
     * Ce champ n'en est pas une : il ne répond pas à « combien de Might a cette unité » — le
     * `LayersResolver` seul répond à ça, et il le recalcule à chaque lecture — mais à « combien un
     * Cleanup en a lu la dernière fois ». C'est un **fait du passé** qu'aucune lecture du plateau
     * ne retrouve, de la même nature que le `scoredThisTurn` de la 472 (schéma 1.13) : le plateau
     * courant dit ce qu'une unité vaut, jamais ce qu'elle valait.
     *
     * La 709 en fait une donnée nécessaire plutôt qu'un cache, et c'est ce qui la distingue d'une
     * optimisation : elle décrit un **changement**, et un moteur qui DÉRIVE la Might n'a par
     * construction rien à comparer. C'est le seul champ de cette classe dont l'absence rendrait une
     * règle inapplicable au lieu de la rendre plus lente.
     *
     * <a id="un-seul-lecteur"></a>
     * ## Un seul lecteur, et l'exclusivité est vérifiée
     *
     * `Cleanup::observeMight()` l'écrit et le compare ; **rien d'autre ne le lit**, et surtout pas
     * `LayersResolver` ni `UnitMight` — un résolveur qui s'en servirait aurait deux sources pour la
     * même valeur, dont une périmée d'un Cleanup. `CardInstanceTest` `#jamais-lue-par-le-resolveur`
     * le tient sur les fichiers eux-mêmes plutôt que sur une promesse.
     *
     * <a id="elle-tombe"></a>
     * ## Elle tombe à `null` en changeant de zone (124.1)
     *
     * Une carte qui franchit la ligne Board / Non-Board est un **nouvel** objet, donc il n'a rien
     * constaté ; et hors du Board une Might vaut l'imprimée (711, 359.3.e.12), ce qui rendrait la
     * comparaison suivante fausse — une unité revenue en jeu « redeviendrait » Mighty sans avoir
     * changé. Elle rejoint donc les dégâts (418.1.b) et le compteur de Buff (705) dans `moveTo()`,
     * sous la condition qui y est déjà écrite.
     */
    private ?int $lastObservedMight = null;

    /**
     * <a id="la-case-davant"></a>
     * **448.1 — la Location que cet objet occupait juste avant de quitter le Board**, ou `null`.
     *
     * ```
     * 124.   A Game Object that changes zones to or from a Non-Board Zone becomes a new object.
     * 428.2. When a card is Banished it is placed directly into the Banishment zone from its origin.
     * ```
     *
     * <a id="pourquoi-transitoire"></a>
     * ## TRANSITOIRE, et donc AUCUN schéma ne monte pour elle
     *
     * Elle n'est ni sérialisée ni relue : c'est la stance de la file d'événements
     * ({@see \App\Plugin\Riftbound\Game\Boardgame} `#transitoire`), et elle tient parce que son
     * unique lecteur vit **dans la même résolution** que son unique écrivain. « *Banish a unit, then
     * its owner plays it to the same location* » (`Temporal Breach`, ven-066-166) écrit deux rangs
     * consécutifs qu'aucune question ne sépare — la 340.1 exécute une résolution « *in their
     * entirety* », et la case étant DÉRIVÉE, aucun arrêt ne s'ouvre entre les deux. Un snapshot ne
     * peut donc jamais être écrit alors que quelqu'un l'attend.
     *
     * **Elle n'est PAS une couche de la 479 et n'entre dans aucune somme** : c'est un souvenir de
     * position, pas une caractéristique — et elle ne survit pas à une seconde sortie de Board, le
     * seul écrivain la reposant à chaque fois.
     *
     * **Un SECOND écrivain depuis la task-183** : un Move (`StandardMove::complete()`) note la case
     * QUITTÉE, que « *if there's an enemy unit alone at THAT battlefield* » (`Isolate`) relit au rang
     * suivant de la même résolution ({@see \App\Plugin\Riftbound\Game\Effect\Condition\AtTheBoundLocation}).
     * La même stance tient : un écrivain et son lecteur dans une résolution qu'aucune question ne coupe.
     */
    private ?string $boardLocationBeforeLeaving = null;

    /**
     * <a id="banni-par"></a>
     * **428.3 / 428.3.a / 396 / 398 — l'OBJET qui a banni cette carte** (schéma 1.74, task-170,
     * ⚖️ n°1 de la 167 option A) : « *Play all units banished WITH THIS* » (`The Zero Drive`) ne
     * peut jouer que les cartes que CE MÊME objet — ou une capacité qui lui est liée (398) — a
     * bannies, jamais un autre exemplaire du même nom (428.3.a).
     *
     * Posée par {@see \App\Plugin\Riftbound\Game\Action\Banish::byInstruction()} quand l'instruction
     * nomme son objet, effacée par le changement de zone suivant (la 124 fait de la carte un nouvel
     * objet). Sérialisée, ABSENTE quand `null` — un snapshot sans bannissement attribué reste byte
     * pour byte celui d'un moteur 1.73.
     */
    private ?string $banishedBy = null;

    /**
     * <a id="remplace-par"></a>
     * **439.5 / 439.5.a / 439.7.b — le jeton qui a REMPLACÉ cette carte** (schéma 1.76, task-179) :
     * une carte remplacée est au Bannissement « *considered to have been Replaced and not Banished* »,
     * et c'est ce champ qui le dit — l'identifiant du jeton, qui est aussi celui du Game Object que la
     * carte était (439.1.a). Il est le seul lecteur du Swap Back (439.7.b, {@see
     * \App\Plugin\Riftbound\Game\Action\Replace}) : sans lui, rien ne dirait quelle carte bannie
     * revient à quelle place. Sérialisé, ABSENT quand `null`, effacé par tout changement de zone
     * (124, `moveTo()`).
     */
    private ?string $replacedBy = null;

    /**
     * <a id="les-tags-gagnes"></a>
     * **479.2.a — les tags que cet objet a GAGNÉS** (schéma 1.82, task-185, `Ivern, Friend to All` :
     * « *As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag* »), en `originId`, dans
     * l'ordre où ils ont été gagnés. Un trait modifié par un effet est une modification temporaire
     * (124.1) : un objet qui franchit la ligne Board / hors Board les perd (`moveTo()`). Sérialisé,
     * ABSENT quand vide ; lu par le lecteur unique des tags
     * ({@see \App\Plugin\Riftbound\Game\Layers\ReadsDeclaredCharacteristics::tagsOf()}).
     *
     * @var list<string>
     */
    private array $gainedTags = [];

    /**
     * `#les-tags-gagnes` — les tags gagnés, en `originId`.
     *
     * @return list<string>
     */
    public function gainedTags(): array
    {
        return $this->gainedTags;
    }

    /**
     * <a id="le-type-pose"></a>
     * **479.2.a — les types et la Base Might qu'un effet a POSÉS sur cet objet** (schéma 1.99, task-220, `Lady of
     * Clockwork`), ou `null`. Une modification temporaire (124.1) comme les tags gagnés : un objet qui franchit la
     * ligne Board / hors Board la perd (`moveTo()`). Sérialisé, ABSENT quand `null` ; lu par le lecteur unique des
     * types et de la Might de base ({@see \App\Plugin\Riftbound\Game\Layers\BecameType} `#sur-lobjet`).
     */
    private ?\App\Plugin\Riftbound\Game\Layers\BecameType $becameType = null;

    /** `#le-type-pose`. */
    public function becameType(): ?\App\Plugin\Riftbound\Game\Layers\BecameType
    {
        return $this->becameType;
    }

    /**
     * `#le-type-pose` — posé par le seul `EffectExecutor` `#un-type-pose`, `null` le retire (la pose suivante de la
     * même source, `BecameType` `#la-pose-suivante`).
     */
    public function becomeType(?\App\Plugin\Riftbound\Game\Layers\BecameType $type): void
    {
        $this->becameType = $type;
    }

    /** `#les-tags-gagnes` — appelée par la seule `GainTagInstruction`. Redondant, un tag déjà gagné ne s'ajoute pas. */
    public function gainTag(string $tag): void
    {
        if (!in_array($tag, $this->gainedTags, true)) {
            $this->gainedTags[] = $tag;
        }
    }

    /**
     * <a id="ce-qui-a-ete-nomme"></a>
     * **762 / 763 — ce que cet objet a NOMMÉ ou CHOISI en résolution**, clefé par la capacité qui a
     * nommé (`NamedChoice::keyOf()`, task-204, schéma 1.90, [ADR 0130](../../../../docs/adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md)) :
     * « *When you play me, name a spell* » (`Fallen Feline`), « *As you play this, name a tag* » (`The
     * List`), « *As this is attached to a unit, choose another friendly unit* » (`Shady Spectacles`).
     * Rien ne le redérive — la réponse n'est écrite nulle part ailleurs une fois la résolution finie —,
     * donc il se STOCKE. Un objet qui franchit la ligne Board / hors Board est un nouvel objet (124.1)
     * et l'oublie (`moveTo()`). Sérialisé, ABSENT quand vide ; une valeur ou un vocabulaire illisible
     * LÈVE à la relecture.
     *
     * @var array<string, \App\Plugin\Riftbound\Game\Effect\NamedChoice>
     */
    private array $named = [];

    /**
     * `#ce-qui-a-ete-nomme` — tout ce que l'objet a nommé, par capacité.
     *
     * @return array<string, \App\Plugin\Riftbound\Game\Effect\NamedChoice>
     */
    public function named(): array
    {
        return $this->named;
    }

    /** `#ce-qui-a-ete-nomme` — écrit par la seule réponse à l'arrêt `naming` (`PlayCard::name()`). */
    public function name(string $abilityKey, \App\Plugin\Riftbound\Game\Effect\NamedChoice $choice): void
    {
        if (!\App\Plugin\Riftbound\Game\Effect\NamedChoice::isAKey($abilityKey)) {
            throw new \LogicException(sprintf('Rule %s: "%s" is not an ability key.', $choice->vocabulary->rule(), $abilityKey));
        }

        $this->named[$abilityKey] = $choice;
    }

    /**
     * `#ce-qui-a-ete-nomme` — LA valeur de ce vocabulaire que l'objet a nommée, `null` quand il n'en a
     * nommé aucune (ou plusieurs : aucun texte du corpus ne nomme deux fois dans un même vocabulaire, et
     * choisir l'une des deux serait un lecteur qui devine).
     */
    public function namedValue(\App\Plugin\Riftbound\Game\Effect\NamingVocabulary $vocabulary): ?string
    {
        $values = [];

        foreach ($this->named as $choice) {
            if ($choice->vocabulary === $vocabulary) {
                $values[] = $choice->value;
            }
        }

        return count($values) === 1 ? $values[0] : null;
    }

    /** `#ce-qui-a-ete-nomme` — la valeur que CETTE capacité a nommée, ou `null`. */
    public function namedBy(string $abilityKey): ?\App\Plugin\Riftbound\Game\Effect\NamedChoice
    {
        return $this->named[$abilityKey] ?? null;
    }

    /** `#remplace-par` — le jeton qui a remplacé cette carte, ou `null`. */
    public function replacedBy(): ?string
    {
        return $this->replacedBy;
    }

    /** `#remplace-par` — appelée par le seul `Replace`, sur une carte DÉJÀ au Bannissement. */
    public function markReplacedBy(string $tokenInstanceId): void
    {
        $this->replacedBy = $tokenInstanceId;
    }

    /** `#jouable-depuis-le-bannissement` — le siège autorisé à la jouer depuis le Bannissement, ou `null`. */
    public function playableFromBanishmentBy(): ?int
    {
        return $this->playableFromBanishmentBy;
    }

    /**
     * `#jouable-depuis-le-bannissement` — appelée par le seul `BanishFromDeckTopInstruction`, sur une carte DÉJÀ
     * au Bannissement (`moveTo()` efface le champ), et par la fermeture de la fenêtre (`null`).
     */
    public function permitPlayFromBanishment(?int $seatIndex): void
    {
        $this->playableFromBanishmentBy = $seatIndex;
    }

    /** `#banni-par` — l'objet qui a banni cette carte, ou `null`. */
    public function banishedBy(): ?string
    {
        return $this->banishedBy;
    }

    /** `#banni-par` — appelée par le seul `Banish`, sur une carte DÉJÀ au Bannissement. */
    public function markBanishedBy(?string $instanceId): void
    {
        $this->banishedBy = $instanceId;
    }

    /**
     * <a id="le-tour-ou-elle-a-ete-cachee"></a>
     * **811.1.b — le NUMÉRO DE TOUR où cette carte a été cachée** (422.1), `null` partout ailleurs.
     *
     * ```
     * 422.1.   Hiding a card is the act of placing a card facedown at a Battlefield you control.
     * 811.1.b. … you may pay [A] to hide this facedown at a battlefield you control … **Beginning
     *          on the next turn**, this gains [Reaction] and you may play this, ignoring its base
     *          cost.
     * ```
     *
     * ## Pourquoi ce fait se STOCKE, quand presque rien d'autre ne le fait
     *
     * « *Beginning on the next turn* » est une comparaison entre le tour COURANT et le tour où la
     * carte est arrivée là. Le premier se lit sur le plateau ({@see Boardgame::turnNumber()}) ; le
     * second n'est écrit **nulle part** — le registre du tour (1.35) ne porte qu'UN tour et se vide
     * à chaque changement, donc « cachée à un tour antérieur » y est illisible, et une carte face
     * cachée depuis trois tours ne laisse aucune trace de son arrivée. Un snapshot rechargé ne
     * saurait donc pas si elle est jouable. C'est le schéma **1.50**
     * ({@see Boardgame::SCHEMA_VERSION}, [ADR 0071](../../../../docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md)).
     *
     * **Ce qui ne se stocke PAS avec lui est le `[Reaction]` de la 811.6** : « *gains Reaction the turn
     * after it is hidden* » se DÉRIVE de ce champ — cachée à un tour antérieur au tour courant
     * (`RiftboundEffectCompiler::wouldHaveReaction()`, task-225). Un champ de plus en ferait une seconde
     * vérité sur un fait que ce tour porte déjà.
     *
     * **Elle tombe en quittant la Facedown Zone** (`moveTo()`), et pas à la ligne Board / Non-Board
     * des cinq états au-dessus : ce n'est pas une modification temporaire au sens de la 124.1, c'est
     * le fait d'être *là*. Une carte révélée puis jouée (422.4) n'est plus cachée nulle part.
     */
    private ?int $hiddenAtTurn = null;

    /**
     * <a id="jouable-depuis-le-bannissement"></a>
     * **420.1.a / 317 — le siège qu'un effet autorise à JOUER cette carte depuis le Bannissement, jusqu'à sa
     * prochaine Ending Phase** (task-210, schéma 1.95 — « *banish the top card of your Main Deck. Until your next
     * Ending Phase, you may play that card. (You still pay its costs.)* », `Runeblade Anvil`, `Akali, Brash`).
     * `null` partout ailleurs.
     *
     * La 420.1.a n'ouvre que la main et la Champion Zone « *by default* » ; cette permission ouvre UNE carte, et
     * rien sur le plateau ne la redérive : la capacité qui l'a posée a résolu, sa source a pu partir. D'où un
     * champ STOCKÉ, la stance de `$hiddenAtTurn` (le fait d'être *là* sous une condition). Il tombe à tout
     * changement de zone (`moveTo()`, 124 : un nouvel objet), et au début de l'Ending Phase du siège qu'il nomme
     * (`RiftboundTurnEngine` `#la-fenetre-se-ferme`).
     */
    private ?int $playableFromBanishmentBy = null;

    public function __construct(
        public readonly string $instanceId,
        public readonly string $cardId,
        private int $ownerIndex,
        private int $controllerIndex,
        private ZoneId $zone,
        private bool $exhausted = false,
        private ?string $attachedToInstanceId = null,
        /**
         * **185.1 — « *"Token" is an intrinsic category of Game Objects, in the same way "card"
         * is* »** (task-55).
         *
         * <a id="un-fait-de-linstance"></a>
         * ## Pourquoi c'est un champ de l'INSTANCE et non une lecture du corpus
         *
         * Le corpus porte bien un `superType: token` sur ses 14 cartes token, et le lire ici serait
         * la seconde façon de répondre à une question qui n'en admet qu'une : `Game/` ne lit pas le
         * corpus (§7.3), donc la 186.1 s'écrirait dans un service qui, lui, le peut — c'est-à-dire
         * ailleurs que sur le point de passage unique qui existe pour la porter
         * ({@see \App\Plugin\Riftbound\Game\Action\ZoneTransfer} `#pourquoi-un-point-de-passage`).
         *
         * **Et un identifiant préfixé n'aurait pas suffi non plus.** Les instances créées portent
         * un préfixe distinct (`RiftboundGameSetup` `#identifiants`), mais la moitié du dépôt monte
         * ses plateaux sur des identifiants écrits à la main (`u1`, `p0:card:0`) : un test de
         * préfixe se tromperait en silence le jour où un double de test en choisirait un qui
         * ressemble. Le champ dit le fait plutôt que de le deviner.
         *
         * **`readonly` par la 185.1.a** — « *Token Game Objects cannot lose their token nature by
         * any means* », et la 185.1.b dit l'inverse pour une carte. C'est la seule propriété de
         * cette classe dont le règlement écrive lui-même l'immuabilité.
         */
        public readonly bool $isToken = false,
        /**
         * **440.2 — les caractéristiques que l'EFFET a écrites**, `null` pour tout objet que le
         * corpus décrit (task-123, schéma 1.48).
         *
         * <a id="declared"></a>
         * ## `null` n'est pas un aveu : c'est « le corpus répond »
         *
         * Quatorze cartes token du corpus décrivent le Recruit, le Gold, le Sprite et le Bird
         * (187), et pour elles rien ne change — le `cardId` est une ligne réelle et
         * `PrintedCharacteristics` l'interroge comme il interroge une unité. Ce champ ne porte que
         * les **cinq familles que le corpus n'illustre pas**, dont le `cardId` est synthétique
         * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity} `#lidentite-synthetique`)
         * et dont la 440.2 met les caractéristiques dans l'effet.
         *
         * **Il est `readonly` pour la même raison qu'`$isToken`** : la 440.2 les fixe à la
         * CRÉATION. Ce qu'un effet change ensuite est une **couche** de la 479, jamais l'imprimé.
         */
        public readonly ?DeclaredTokenCharacteristics $declared = null,
        /**
         * <a id="chosen-champion"></a>
         * **103.3.a.3 — « *A player's Chosen Champion is both the specific card chosen for this
         * slot during Deck Building and also any Champion Unit with the same name* »** (task-159,
         * schéma 1.66, `Hallowed Tomb`).
         *
         * Un STATUT de la carte posé au montage (`RiftboundGameSetup`) sur l'exemplaire de la
         * Champion Zone et sur chaque copie du même nom dans le Main Deck, jamais redérivable
         * ensuite : le plateau ne sait plus quelle carte occupait la zone une fois qu'elle l'a
         * quittée. `readonly` parce que la règle le fixe au Deck Building ; il survit à tout
         * changement de zone, la 124.1 ne retirant que des modifications temporaires. ABSENT du
         * payload quand il vaut `false`, donc un payload 1.65 se lit « *aucune carte n'est le
         * Chosen Champion* », ce qui est la lecture sûre : `Hallowed Tomb` n'y trouve rien.
         */
        public readonly bool $isChosenChampion = false,
        /**
         * <a id="une-copie"></a>
         * **479.1 — l'objet est devenu la copie d'un autre** (task-181, schéma 1.79), `null` partout
         * ailleurs : son `cardId` est alors celui de ce qu'il copie, et la marque garde ce que la
         * 479.1.b.1 ne copie pas ({@see \App\Plugin\Riftbound\Game\Layers\CopyOf}
         * `#la-copie-est-une-caracteristique-derivee`). `readonly` : la copie est permanente, et un
         * objet ne devient une autre copie qu'en étant REMPLACÉ par {@see self::becomingACopyOf()}.
         */
        public readonly ?\App\Plugin\Riftbound\Game\Layers\CopyOf $copyOf = null,
    ) {
        // 185.1 / 440.2 — seul un objet CRÉÉ tient ses caractéristiques d'un effet. Une carte qui
        // en porterait aurait deux sources pour la même question, et rien ne dirait laquelle gagne.
        if ($declared !== null && !$isToken) {
            throw new \LogicException(sprintf(
                'Rule 440.2: only a created object carries declared characteristics (%s).',
                $instanceId,
            ));
        }
    }

    public function ownerIndex(): int
    {
        return $this->ownerIndex;
    }

    /**
     * Rule 189: Control, distinct from Owner (rule 127.1) - can change
     * during play (e.g. a Battlefield becoming Contested/re-Controlled,
     * rule 190) while ownership never does.
     */
    public function controllerIndex(): int
    {
        return $this->controllerIndex;
    }

    public function setController(int $playerIndex): void
    {
        $this->controllerIndex = $playerIndex;
    }

    public function zone(): ZoneId
    {
        return $this->zone;
    }

    /**
     * Rule 124.1 — crossing the Board/Non-Board line (106) **clears marked damage**.
     *
     * "Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
     * Modifications of all kinds cease to be tracked on it in all capacities. _Examples:_ Damage
     * is cleared." Board-to-board keeps it (a unit moving between Locations is the same object);
     * anything else does not, because 124 makes it a NEW object.
     *
     * **Le compteur de Buff part avec, depuis la tranche 3 de la task-23** — et c'est la 705 qui le
     * dit, pas la 124.1 :
     *
     * ```
     * 705.   If a Unit leaves play, remove all Buffs from it.
     * 705.1. Champions do not retain Buffs in the Champion Zone, even if they return there somehow.
     * ```
     *
     * <a id="705-ici"></a>
     * La règle est **plus précise** que la 124.1 et dit exactement la même frontière : « quitter le
     * jeu » est le franchissement de la ligne Board / Non-Board (106, 107 contre 108), donc la
     * condition écrite ci-dessus la porte déjà mot pour mot — Base ↔ Battlefield la garde (c'est le
     * même objet qui marche), le Trash, la main et la Champion Zone la retirent. La 705.1 est
     * couverte par la même ligne : la Champion Zone est une zone hors Board (108.3), donc elle
     * tombe du bon côté sans qu'il y ait un `case` à écrire pour elle.
     *
     * **C'est le producteur que l'ancien paragraphe attendait**, et il tenait en une phrase :
     * « *Damage is cleared because damage arrived with this rule; the rest joins it when it gets a
     * producer* ». La 124.1 nomme aussi les compteurs, et un compteur de Buff en est le premier de
     * ce moteur — les `$statusMarkers`, eux, restent dehors pour la raison inchangée : ce sont des
     * chaînes opaques dont le seul écrivain est le Cleanup 323.2, qui les repose à chaque passage.
     *
     * <a id="441-2-ici"></a>
     * **Le statut Empowered part avec, depuis la task-41** — et c'est la 442.2 qui le dit, elle
     * aussi plus précise que la 124.1 :
     *
     * ```
     * 442.2. "Empowered" is a state for Game Objects ON THE BOARD that other game effects and
     *        abilities can reference.
     * ```
     *
     * La règle borne l'état au **Board** et rien d'autre, donc la condition écrite ci-dessus le
     * porte déjà mot pour mot : Base ↔ Battlefield garde le statut (c'est le même objet qui
     * marche), le Trash, la main et la Champion Zone le retirent. C'est le raisonnement de
     * `#705-ici`, avec une règle qui nomme la **zone** là où la 705 nommait le geste.
     *
     * **La Legend Zone tombe du bon côté sans un `case`** : la 107.4 la met sur le Board, donc un
     * Champion Legend Empowered le reste — ce qui compte, la 827.1.a mettant `[Empower]` « *on
     * permanents **and legends*** ».
     *
     * <a id="deux-sieges"></a>
     * ## Un effet actif tombe AILLEURS, et ce n'est pas une incohérence
     *
     * Un `ActiveEffect` de la 475-482 tombe au **ménage** (`Cleanup` `#effets-tombes`) et non ici,
     * parce qu'il vit sur une liste du `Boardgame` qu'une `CardInstance` ne connaît pas (§7.3). Un
     * compteur de Buff vit **sur l'objet**, donc son retrait n'a besoin de rien d'autre que de
     * l'objet : deux règles de la même famille, deux sièges, chacun le plus proche de la donnée
     * qu'il efface. Les deux sont sûres pour la même raison — la 319 rend un Cleanup Outstanding
     * après chaque Move, résolution et transition, donc rien ne franchit la ligne sans être vu.
     *
     * <a id="detache"></a>
     * ## L'ATTACHE tombe ici, et c'est la 719.3 qui l'exige — pas la 719.5
     *
     * ```
     * 719.3. A Top-Most Card and all cards Attached to it are at the same location.
     * 719.5. When a Top-Most Card changes zones from a board zone to a non-board zone, all Attached
     *        cards Detach from it, remaining in their current zones.
     * ```
     *
     * **La 719.5 décrit l'autre moitié et pas celle-ci**, et la distinction décide de qui fait
     * quoi. Elle parle du **Top-Most** qui s'en va ; ce que cette ligne traite est l'**attaché**
     * qui s'en va, cas dont le règlement ne dit rien en propre. Le fondement est donc la 719.3 lue
     * par l'absurde : les deux cartes sont « *at the same location* », et une carte au Trash n'est
     * à la location de personne — un lien qui survivrait ferait d'un gear mort le modulateur d'une
     * unité vivante (137.3.a), c'est-à-dire un bonus qu'aucune carte en jeu n'explique.
     *
     * **La moitié 719.5 vit sur le `Boardgame`** (`#719-5-ici`), et c'est le partage de
     * `#deux-sieges` mot pour mot : ce qui porte sur cet objet est ici, ce qui porte sur les
     * **autres** objets est là-bas, parce qu'une `CardInstance` ne connaît pas le plateau (§7.3).
     * Écrire les deux ici aurait demandé de passer le plateau à l'objet le plus fin du moteur ;
     * écrire les deux là-bas aurait laissé un attaché mort pendre au bout d'un lien jusqu'au
     * ménage suivant.
     *
     * **Base ↔ Battlefield garde l'attache**, comme elle garde les dégâts et le compteur : c'est le
     * même objet qui marche, et la 719.3.a veut précisément qu'un gear suive son porteur d'une
     * Location à l'autre — ce que `StandardMove::relocate()` fait en déplaçant les deux.
     */
    public function moveTo(ZoneId $zone): void
    {
        // 124 / 428.3 — `#banni-par` : une carte qui change de zone est un nouvel objet.
        $this->banishedBy = null;
        // 124 / 420.1.a — `#jouable-depuis-le-bannissement`, pour la même raison.
        $this->playableFromBanishmentBy = null;
        // 124 / 439.5.a — `#remplace-par`, pour la même raison.
        $this->replacedBy = null;

        if (!$this->zone->isOnBoard() || !$zone->isOnBoard()) {
            $this->damage = 0;
            $this->damagedBy = [];
            // 705 — voir `#705-ici`.
            $this->buffs = 0;
            // 442.2 — voir `#441-2-ici`.
            $this->empowerments = 0;
            // 124.1 / 124.2 — voir `$stunned` `#stun-tombe`.
            $this->stunned = false;
            // 124.1 / 709 — un nouvel objet n'a rien constaté (`$lastObservedMight` `#elle-tombe`).
            $this->lastObservedMight = null;
            // 719.3 — voir `#detache`.
            $this->attachedToInstanceId = null;
            // 124.1 / 479.2.a — `#les-tags-gagnes` : un nouvel objet n'a rien gagné.
            $this->gainedTags = [];
            // 124.1 / 479.2.a (task-220) — `#le-type-pose` : un nouvel objet n'a aucun type posé.
            $this->becameType = null;
            // 124.1 / 762 (task-204) — `#ce-qui-a-ete-nomme` : un nouvel objet n'a rien nommé.
            $this->named = [];
        }

        // 422.4 — une carte qui QUITTE une Facedown Zone n'y est plus cachée, donc le tour où elle
        // l'a été cesse d'être un fait de cet objet (`#le-tour-ou-elle-a-ete-cachee`). Elle n'est
        // pas rangée dans le bloc ci-dessus : ce n'est pas une modification temporaire (124.1) mais
        // le fait d'être *là*, et Facedown Zone → Base franchirait la même ligne sans que la
        // condition de la 124.1 soit vraie.
        //
        // <a id="la-chain-garde-le-tour"></a>
        // **LA CHAIN EST LA SEULE EXCEPTION, et c'est la 358.5 qui l'impose** (task-135, schéma
        // 1.51) : une carte jouée depuis sa face cachée (811.1.b) traverse la Chain, et une REPRISE
        // (445.2.a) doit la rendre **face cachée** — « *the actions taken in this process are
        // undone* ». Effacer le tour en partant pour la Chain le perdrait, et rien ne le
        // redériverait : la carte reviendrait dans une Facedown Zone sans tour d'arrivée,
        // c'est-à-dire un état que `fromArray()` refuse de relire (`#une-carte-cachee-muette-leve`).
        //
        // Le test est écrit sur la zone d'ARRIVÉE et non sur celle de départ, ce qui le rend vrai
        // dans les deux sens sans une seconde condition : la Facedown Zone et la Chain gardent, tout
        // le reste efface — donc un permanent qui résout depuis la Chain (359.2) arrive au Board
        // **sans** le fait, et une carte contrée (426.1.a.1) arrive au Trash sans lui.
        if ($zone !== ZoneId::FacedownZone && $zone !== ZoneId::Chain) {
            $this->hiddenAtTurn = null;
        }

        $this->zone = $zone;
    }

    /**
     * **422.1 — la carte est posée face cachée, au tour `$turn`** (`#le-tour-ou-elle-a-ete-cachee`).
     *
     * Appelée par la seule Game Action qui peuple une Facedown Zone
     * ({@see \App\Plugin\Riftbound\Game\Action\Hide}), APRÈS le déplacement : `moveTo()` efface ce
     * champ en quittant la zone, donc l'écrire avant le rendrait `null` sans rien dire.
     */
    public function markHiddenAt(int $turn): void
    {
        $this->hiddenAtTurn = $turn;
    }

    /** 811.1.b — le tour où elle a été cachée, `null` si elle ne l'est pas. */
    public function hiddenAtTurn(): ?int
    {
        return $this->hiddenAtTurn;
    }

    /**
     * **448.1 — noter la case avant de quitter le Board** (`#la-case-davant`).
     *
     * Appelée par la seule Game Action dont un pas ULTÉRIEUR relise la position
     * ({@see \App\Plugin\Riftbound\Game\Action\Banish::toBanishment()}) ; un `null` efface le
     * souvenir plutôt que de le laisser mentir.
     */
    public function rememberBoardLocation(?string $location): void
    {
        $this->boardLocationBeforeLeaving = $location;
    }

    /** 448.1 — la case d'avant, ou `null` quand rien ne l'a notée (`#la-case-davant`). */
    public function boardLocationBeforeLeaving(): ?string
    {
        return $this->boardLocationBeforeLeaving;
    }

    public function isExhausted(): bool
    {
        return $this->exhausted;
    }

    /**
     * Rule 416 (Ready) / the many "exhaust"/"ready" CostNode and
     * ActionEffectNode kinds CardAst already models - this is the single
     * flag both of those ultimately flip at runtime.
     */
    public function setExhausted(bool $exhausted): void
    {
        $this->exhausted = $exhausted;
    }

    /** Rule 418.1.b — the damage currently marked on this unit. */
    public function damage(): int
    {
        return $this->damage;
    }

    /**
     * Rule 418.1.b — mark damage, which accumulates: 418.1.c keeps it per unit, and nothing in 418
     * caps it. A unit past its Might is a task-05 question (the Cleanup that kills it), not a
     * reason to stop counting here.
     */
    public function markDamage(int $amount, ?int $bySeat = null): void
    {
        if ($amount < 1) {
            // 418.1.e/418.1.e.1 — only Valid Damage is Dealt, so this is not "mark zero".
            return;
        }

        $this->damage += $amount;

        // 142.4.c (task-193) — `#marque-par` : le siège dont la source a infligé ces dégâts.
        if ($bySeat !== null && !in_array($bySeat, $this->damagedBy, true)) {
            $this->damagedBy[] = $bySeat;
            sort($this->damagedBy);
        }
    }

    /**
     * `#marque-par` — les sièges dont des dégâts sont marqués sur cette unité (142.4.c).
     *
     * @return list<int>
     */
    public function damagedBy(): array
    {
        return $this->damagedBy;
    }

    /**
     * Rule 419.1 — clear damage. `null` clears all of it, which is what "Heal a unit" says; a
     * number clears that much and stops at zero, since negative marked damage is not a thing 418
     * can represent.
     */
    public function healDamage(?int $amount = null): void
    {
        $this->damage = $amount === null ? 0 : max(0, $this->damage - $amount);

        // `#marque-par` — plus aucun dégât marqué, plus personne ne les a marqués. Un soin PARTIEL
        // garde les sièges : la règle ne dit pas quels dégâts un soin retire.
        if ($this->damage === 0) {
            $this->damagedBy = [];
        }
    }

    /** 702.2.a — cette unité porte-t-elle un compteur de Buff ? (`#un-compteur`) */
    public function isBuffed(): bool
    {
        return $this->buffs > 0;
    }

    /** 703 / 704 — combien de compteurs de Buff cette unité porte (`#un-compteur`). */
    public function buffCount(): int
    {
        return $this->buffs;
    }

    /**
     * **427.1.b** — poser le compteur « *if it does not have one already* », et dire si on l'a posé.
     *
     * <a id="ce-que-le-retour-dit"></a>
     * Le booléen rendu n'est pas une commodité : la 427.1.c en fait un **fait de la partie**.
     *
     * ```
     * 427.1.c. Units with Buff Counters can still be chosen for actions that Buff units, but will
     *          not be Buffed as part of the execution. Example: A unit reads "When you buff me,
     *          ready me." If that unit is chosen for a game effect that would buff it and it is
     *          already buffed, its ability will not trigger.
     * ```
     *
     * Désigner une unité déjà buffée est donc **légal** — elle reste une cible que la 355.9 offre —
     * et l'exécution ne la Buffe pas. « Rien ne s'est passé » et « le compteur a été posé » sont
     * deux issues que la règle distingue par ce que le second déclenche, d'où un retour plutôt
     * qu'un `void` : c'est `Buff::place()` qui en tire l'annonce ou son absence.
     */
    public function placeBuff(bool $mayHaveSeveral = false): bool
    {
        // 427.1.b.2 — « *Such an effect ignores this restriction* » : la permission est lue par la
        // Game Action (`Buff` `#plusieurs`), jamais ici, qui ne connaît que l'objet.
        if ($this->buffs > 0 && !$mayHaveSeveral) {
            // 427.1.b.1 — « *it does not get another one* ». 702.3.a le redit du côté du compteur.
            return false;
        }

        ++$this->buffs;

        return true;
    }

    /**
     * **702.2.b** — retirer le compteur « *from a Unit* », et dire si on l'a retiré.
     *
     * <a id="le-miroir"></a>
     * Le miroir exact de `placeBuff()` (`#ce-que-le-retour-dit`), jusqu'au retour booléen et pour
     * la même raison de règle :
     *
     * ```
     * 702.2.b.   Spending a Buff removes a single Buff counter from a Unit.
     * 702.2.b.1. A buff cannot be spent from a Unit that does not have a buff.
     * ```
     *
     * La 702.2.b.1 dit « *cannot* » et non « *is illegal* », donc une unité nue n'est pas un refus
     * mais une issue : rien n'est retiré, et c'est `Buff::spend()` qui en tire l'absence d'annonce.
     * La symétrie n'est pas cosmétique — les deux gestes de la 702.2 sont les deux seules façons
     * dont ce booléen change, et un `void` d'un côté ferait chercher ailleurs pourquoi un
     * déclenchement n'est pas parti.
     *
     * **Ce que cette méthode ne vérifie PAS est le CONTRÔLE** (702.2.b.2) : elle ne connaît que
     * l'objet, et « *units they control* » compare un siège à `controllerIndex()`. C'est un refus,
     * pas une issue, donc il vit dans la Game Action (`Buff` `#un-refus-et-pas-une-issue`).
     */
    public function spendBuff(): bool
    {
        if ($this->buffs === 0) {
            // 702.2.b.1 — « *cannot be spent from a Unit that does not have a buff* ».
            return false;
        }

        // 702.2.b — « *removes a SINGLE Buff counter* ».
        --$this->buffs;

        return true;
    }

    /**
     * Le compte de Buffs d'un payload, 1.58 (`buffs`) ou antérieur (`buffed`) — `#un-compteur`.
     *
     * @param array<string, mixed> $data
     */
    private static function buffsFrom(array $data): int
    {
        if (array_key_exists('buffs', $data)) {
            if (!is_int($data['buffs']) || $data['buffs'] < 0) {
                throw new \InvalidArgumentException('Rule 703: a Buff count is a non-negative integer.');
            }

            return $data['buffs'];
        }

        return ($data['buffed'] ?? false) === true ? 1 : 0;
    }

    /** 442.1.a / 442.2 — cet objet porte-t-il le statut Empowered ? (`#binaire-par-la-regle`) */
    public function isEmpowered(): bool
    {
        return $this->empowerments > 0;
    }

    /** 442.1.c.1 — combien de fois cet objet a été Empowered (`#un-compte-sous-permission`). */
    public function empowermentCount(): int
    {
        return $this->empowerments;
    }

    /**
     * **442.1** — rendre cet objet Empowered, et dire si le statut a été posé.
     *
     * <a id="ce-que-le-retour-dit-ici"></a>
     * Le booléen rendu est celui de `placeBuff()` (`#ce-que-le-retour-dit`), et la règle le fonde
     * de la même façon — en distinguant **être désigné** de **devenir Empowered** :
     *
     * ```
     * 442.1.b. An Empowered Game Object can not be Empowered.
     * 442.1.c. If a Game Object is instructed to be Empowered when it is already Empowered,
     *          nothing additional happens.
     * ```
     *
     * « *Nothing additional happens* » n'est pas « rien ne se passe » : la 442.2.a fait de
     * **devenir** Empowered un événement, donc un objet déjà Empowered qu'on instruit de l'être ne
     * doit pas le crier une seconde fois. C'est `Empower::perform()` qui en tire l'annonce ou son
     * absence, comme `Buff::place()`.
     *
     * **La méthode inverse est {@see self::disempower()} depuis la task-102**, et elle a pris la
     * place que ce docblock lui gardait. Ce ne sont toujours pas deux moitiés d'une même règle —
     * la 442 et la 443 sont deux Game Actions distinctes, et une seule des deux nomme un
     * événement (`Disempower` `#la-441-a-lenvers-sauf-sur-un-point`).
     */
    public function empower(int $bound = 1): bool
    {
        // 442.1.c.1 — « *Such an effect ignores this restriction* » : la borne vient de la
        // permission, lue par la Game Action (`Empower` `#sous-permission`), jamais ici.
        if ($this->empowerments >= $bound) {
            // 442.1.b — « *An Empowered Game Object can not be Empowered.* » 442.1.c le redit du
            // côté de l'instruction : « *nothing additional happens* ».
            return false;
        }

        ++$this->empowerments;

        return true;
    }

    /**
     * **443.1** — retirer le statut Empowered de cet objet, et dire s'il y avait quelque chose à
     * retirer.
     *
     * ```
     * 443.1.a.   Disempowering affects only cards that are currently Empowered.
     * 443.1.a.1. Game effects that instruct a player to Disempower a card that is not currently
     *            Empowered will do nothing.
     * ```
     *
     * Le booléen rendu est celui d'`empower()` (`#ce-que-le-retour-dit-ici`) lu à l'envers, et la
     * règle le fonde de la même façon : « *will do nothing* » distingue **être désigné** de
     * **cesser d'être Empowered**. Ce que la 443 ne fait PAS, à la différence de la 442.2.a, est
     * nommer un événement — donc son appelant n'a rien à crier, et c'est la seule asymétrie des
     * deux gestes ({@see \App\Plugin\Riftbound\Game\Action\Disempower}).
     *
     * **Rien ici ne redresse ni ne rétablit quoi que ce soit** : la 443.1 parle d'un statut et
     * d'un seul, et une Might qu'un `[Empower]` faisait monter (828.1.b.1) se **relit** de
     * l'artefact à chaque calcul plutôt que d'être stockée — donc elle redescend sans qu'une ligne
     * l'écrive ({@see \App\Plugin\Riftbound\Game\Layers\LayersResolver}).
     */
    public function disempower(): bool
    {
        if ($this->empowerments === 0) {
            // 443.1.a — « *Disempowering affects only cards that are currently Empowered.* »
            return false;
        }

        // 443.1 — « *removing the Empowered status* » : le statut entier, quel que soit le compte
        // qu'une permission a laissé monter (`#un-compte-sous-permission`).
        $this->empowerments = 0;

        return true;
    }

    /** 424.1.a — cette unité porte-t-elle le statut Stunned ? (`#binaire-par-la-regle-aussi`) */
    public function isStunned(): bool
    {
        return $this->stunned;
    }

    /**
     * **424.1** — rendre cette unité Stunned, et dire si le statut a été posé.
     *
     * <a id="ce-que-le-retour-dit-encore"></a>
     * Le booléen rendu est celui d'`empower()` (`#ce-que-le-retour-dit-ici`) et de `placeBuff()`,
     * et la règle le fonde ici avec un EXEMPLE plutôt qu'avec une phrase :
     *
     * ```
     * 424.1.a.1. A Stunned Unit can not be Stunned again. Example: Eclipse Herald has the ability
     *            "When you stun an enemy unit, ready me and give me +1 [M] this turn." Its
     *            controller plays a spell that reads "Stun a unit." They may choose a unit that's
     *            already stunned, but if they do, Eclipse Herald will not trigger.
     * ```
     *
     * L'exemple tranche les deux moitiés d'un coup : la désignation reste **légale** (« *they may
     * choose a unit that's already stunned* ») et l'événement ne part **pas** (« *Eclipse Herald
     * will not trigger* »). C'est `Stun::perform()` qui en tire l'annonce ou son absence, comme
     * `Empower::perform()` et `Buff::place()`.
     *
     * **Il n'y a pas de méthode inverse ici**, à la différence de `spendBuff()` : rien dans la 424
     * ne retire le statut à la demande — la 424.1.a.2 le fait tomber au 3d, et c'est le Cleanup qui
     * l'écrit ({@see clearStun()} en est le geste, pas un effet de carte).
     */
    public function stun(): bool
    {
        if ($this->stunned) {
            // 424.1.a.1 — « *A Stunned Unit can not be Stunned again.* »
            return false;
        }

        return $this->stunned = true;
    }

    /**
     * **424.1.a.2** — retirer le statut Stunned, et dire s'il y avait quelque chose à retirer.
     *
     * Le seul appelant est le **3d** du ménage de fin de tour ({@see
     * \App\Plugin\Riftbound\Game\Cleanup\Cleanup} `#le-3d-a-deux-regles`), parce que c'est le seul
     * moment que la règle nomme. Elle est publique et pas privée pour la raison qui rend
     * `healDamage()` publique : le geste porte sur CET objet, et son moment est décidé ailleurs.
     *
     * **Aucun événement ne l'accompagne** : la 424 nomme un événement pour le geste qui **pose**
     * (le « *When you stun* » de la 424.1.a.1) et aucun pour celui qui retire — inventer un
     * `unit_unstunned` par symétrie serait la supposition que `GameEvent::BecameEmpowered`
     * `#pas-le-symetrique` refuse déjà pour la 443.
     */
    public function clearStun(): bool
    {
        if (!$this->stunned) {
            return false;
        }

        $this->stunned = false;

        return true;
    }

    /**
     * 709 — la Might que le dernier Cleanup a lue sur cet objet, `null` s'il n'y en a pas eu.
     *
     * `null` veut dire **« rien n'a encore été constaté »** et jamais « sa Might est inconnue » :
     * c'est ce qui fait qu'une première observation ne crie pas (`Cleanup::observeMight()`
     * `#la-premiere-ne-crie-pas`).
     */
    public function lastObservedMight(): ?int
    {
        return $this->lastObservedMight;
    }

    /**
     * 709 — retenir la Might qu'un Cleanup vient de lire, pour que le suivant puisse la comparer.
     *
     * **Elle s'écrit à chaque passage, y compris quand elle baisse**, et c'est la 709 lue en
     * entier : le seuil ne se franchit que « *from being less than 5* », donc une unité redescendue
     * sous 5 doit pouvoir crier de nouveau en le repassant. Ne mémoriser que les hausses ferait
     * d'un franchissement unique un état permanent.
     */
    public function noteMight(int $might): void
    {
        $this->lastObservedMight = $might;
    }

    /**
     * 718 — le Top-Most Card auquel cet objet est **Attaché**, ou `null` s'il ne l'est pas.
     *
     * ```
     * 718.5.d. A card may be Attached only to a single Top-Most card at a time.
     * ```
     *
     * **Un `?string` sur l'ATTACHÉ plutôt qu'une liste sur le porteur**, parce que la 718.5.d borne
     * le lien de ce côté-là : la forme du champ EST la règle, et une liste sur le porteur aurait
     * laissé écrire une carte attachée à deux endroits. Voir `Boardgame` `#attaches` pour la
     * dérivation inverse (« qu'est-ce qui m'est attaché ») et pourquoi elle n'est pas stockée.
     */
    public function attachedToInstanceId(): ?string
    {
        return $this->attachedToInstanceId;
    }

    /**
     * 435 — attacher cet objet à un Top-Most Card, ou l'en détacher avec `null`.
     *
     * **La 435.1.f est gratuite et c'est le bénéfice de la forme** : « *Attaching a card to a new
     * Top-Most Card will cause it to Detach from the card to which it is currently Attached.* »
     * Réécrire le champ **est** ce détachement, donc il n'y a pas deux gestes à tenir d'accord.
     *
     * **Ce qu'elle ne fait PAS, et la 435.5 le demande** : elle ne touche à aucun autre état.
     * « *Attaching a card to another card does not modify either card's state except in making
     * those cards Attached and the Top-Most Card* » — l'exemple de la règle est explicite, « *an
     * exhausted equipment being attached to a unit does not ready the equipment* ». Le changement
     * de **location** de la 435.4 est le seul geste qui l'accompagne, et il vit chez l'appelant
     * (`Attach`), parce qu'une zone n'est pas une propriété que cet objet sait déplacer seul.
     */
    public function attachTo(?string $instanceId): void
    {
        $this->attachedToInstanceId = $instanceId;
    }

    /** @return list<string> */
    public function statusMarkers(): array
    {
        return $this->statusMarkers;
    }

    public function addStatusMarker(string $marker): void
    {
        if (!in_array($marker, $this->statusMarkers, true)) {
            $this->statusMarkers[] = $marker;
        }
    }

    public function removeStatusMarker(string $marker): void
    {
        $this->statusMarkers = array_values(array_filter(
            $this->statusMarkers,
            static fn (string $m): bool => $m !== $marker,
        ));
    }

    public function jsonSerialize(): array
    {
        return [
            'instanceId' => $this->instanceId,
            'cardId' => $this->cardId,
            'ownerIndex' => $this->ownerIndex,
            'controllerIndex' => $this->controllerIndex,
            'zone' => $this->zone->value,
            'exhausted' => $this->exhausted,
            'attachedToInstanceId' => $this->attachedToInstanceId,
            // 185.1 — la catégorie intrinsèque, TOUJOURS écrite (`false` compris) : « c'est une
            // carte » et « la question ne se pose pas » sont la même réponse, donc une clef absente
            // serait une seconde façon d'écrire `false` (`$isToken` `#un-fait-de-linstance`).
            'isToken' => $this->isToken,
            'statusMarkers' => $this->statusMarkers,
            'damage' => $this->damage,
            // 142.4.c (schéma 1.85) — ABSENTE quand personne n'a marqué de dégâts (`#marque-par`).
            ...($this->damagedBy === [] ? [] : ['damagedBy' => $this->damagedBy]),
            // 702 / 427.1.b.2 — le compteur de la 427, un ENTIER depuis le schéma 1.58 (`#un-compteur`).
            'buffs' => $this->buffs,
            // 442.1.a — l'état que la 442 pose, un booléen parce que la règle écrit « *binary
            // state* » (`$empowered` `#binaire-par-la-regle`).
            'empowered' => $this->empowerments > 0,
            // 442.1.c.1 (schéma 1.88) — ABSENTE tant que le compte ne dépasse pas un
            // (`#un-compte-sous-permission`) : « Empowered une fois » est déjà dit par la clef d'avant.
            ...($this->empowerments > 1 ? ['empowerments' => $this->empowerments] : []),
            // 424.1.a — le statut que la 424 pose, un booléen parce que la règle écrit « *binary
            // state* » (`$stunned` `#binaire-par-la-regle-aussi`).
            'stunned' => $this->stunned,
            // 709 — la Might CONSTATÉE au dernier Cleanup, `null` s'il n'y en a pas eu. Un fait du
            // passé, jamais une caractéristique (`$lastObservedMight` `#une-memoire`).
            'lastObservedMight' => $this->lastObservedMight,
            // 440.2 — ABSENTE quand le corpus décrit l'objet, la stance des `facts` (1.42) et des
            // `pockets` (1.45) : un snapshot d'une partie sans token synthétique reste byte pour
            // byte celui d'un moteur 1.47 (`$declared` `#declared`).
            ...($this->declared === null ? [] : ['declared' => $this->declared->jsonSerialize()]),
            // 811.1.b — ABSENTE pour toute carte qui n'est pas face cachée, la stance de `declared`
            // (1.48), des `facts` (1.42) et des `pockets` (1.45) : un snapshot d'une partie où
            // personne n'a caché reste byte pour byte celui d'un moteur 1.49
            // (`#le-tour-ou-elle-a-ete-cachee`).
            ...($this->hiddenAtTurn === null ? [] : ['hiddenAtTurn' => $this->hiddenAtTurn]),
            // 103.3.a.3 (schéma 1.66) — ABSENT quand faux (`#chosen-champion`).
            ...($this->isChosenChampion ? ['chosenChampion' => true] : []),
            // 428.3 (schéma 1.74) — ABSENT quand `null` (`#banni-par`).
            ...($this->banishedBy === null ? [] : ['banishedBy' => $this->banishedBy]),
            // 420.1.a (schéma 1.95) — ABSENT quand `null` (`#jouable-depuis-le-bannissement`).
            ...($this->playableFromBanishmentBy === null ? [] : ['playableFromBanishmentBy' => $this->playableFromBanishmentBy]),
            // 439.5.a (schéma 1.76) — ABSENT quand `null` (`#remplace-par`).
            ...($this->replacedBy === null ? [] : ['replacedBy' => $this->replacedBy]),
            // 479.1 (schéma 1.79) — ABSENTE quand l'objet n'est la copie de rien (`#une-copie`).
            ...($this->copyOf === null ? [] : ['copyOf' => $this->copyOf->jsonSerialize()]),
            // 479.2.a (schéma 1.82) — ABSENTE quand l'objet n'a rien gagné (`#les-tags-gagnes`).
            ...($this->gainedTags === [] ? [] : ['gainedTags' => $this->gainedTags]),
            // 479.2.a (schéma 1.99) — ABSENTE quand aucun effet n'a posé de type (`#le-type-pose`).
            ...($this->becameType === null ? [] : ['becameType' => $this->becameType->jsonSerialize()]),
            // 762 / 763 (schéma 1.90) — ABSENTE quand l'objet n'a rien nommé (`#ce-qui-a-ete-nomme`).
            ...($this->named === [] ? [] : ['named' => array_map(
                static fn (\App\Plugin\Riftbound\Game\Effect\NamedChoice $choice): array => $choice->jsonSerialize(),
                $this->named,
            )]),
        ];
    }

    /**
     * **479.1.b — le même objet, devenu la copie de `$cardId`** (`#une-copie`) : MÊME instance (son
     * identifiant, sa zone, ses états, ses dégâts, ses compteurs), dont les traits copiables sont
     * désormais ceux de `$cardId`. La copie passe par la sérialisation de l'instance, ce qui la rend
     * exhaustive par construction : un champ ajouté demain est recopié sans qu'on y pense.
     *
     * Ce que l'objet était est gardé : à la PREMIÈRE copie, son identifiant et sa Might imprimée
     * (`$ownMight`, lue par l'appelant sur le corpus ou sur ce que l'effet a déclaré, 440.2) ; à une
     * copie de copie, la marque d'origine, inchangée (479.1.c). Les caractéristiques DÉCLARÉES d'un
     * token (440.2) tombent : ses types et ses tags sont désormais ceux de la carte copiée.
     */
    public function becomingACopyOf(string $cardId, ?int $ownMight, ?string $whileAttachedBy = null): self
    {
        $payload = $this->jsonSerialize();
        unset($payload['declared']);
        $payload['cardId'] = $cardId;
        $mark = $this->copyOf ?? new \App\Plugin\Riftbound\Game\Layers\CopyOf($this->cardId, $ownMight);
        // 479.1 / 718.1 (task-204) — `CopyOf` `#tant-que-attache` : la marque dit QUEL attaché tient la
        // copie ; une copie qu'aucun attaché ne tient est permanente.
        $payload['copyOf'] = (new \App\Plugin\Riftbound\Game\Layers\CopyOf($mark->ownCardId, $mark->ownMight, $whileAttachedBy))->jsonSerialize();

        return self::fromArray($payload);
    }

    /**
     * **479.1 / 718.1 — le même objet, RENDU à ce qu'il était** (task-204, `CopyOf` `#tant-que-attache`) :
     * la copie que tenait un attaché cesse, l'objet reprend l'identifiant qu'il portait avant toute copie
     * (« *for as long as this is attached to it* »). Rien d'autre ne bouge — dégâts, états, compteurs.
     */
    public function revertingTheCopy(): self
    {
        if ($this->copyOf === null) {
            return $this;
        }

        $payload = $this->jsonSerialize();
        $payload['cardId'] = $this->copyOf->ownCardId;
        unset($payload['copyOf']);

        return self::fromArray($payload);
    }

    /**
     * 103.3.a.3 (schéma 1.66) — `true` seul est écrit ; toute autre valeur LÈVE plutôt que d'être
     * lue à moitié (`#chosen-champion`).
     *
     * @param array<string, mixed> $data
     */
    private static function chosenChampionIn(array $data): bool
    {
        if (!array_key_exists('chosenChampion', $data)) {
            return false;
        }

        if ($data['chosenChampion'] !== true) {
            throw new \InvalidArgumentException('Schema 1.66: "chosenChampion" is written only as true.');
        }

        return true;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $instance = new self(
            instanceId: $data['instanceId'],
            cardId: $data['cardId'],
            ownerIndex: $data['ownerIndex'],
            controllerIndex: $data['controllerIndex'],
            zone: ZoneId::from($data['zone']),
            exhausted: $data['exhausted'] ?? false,
            attachedToInstanceId: $data['attachedToInstanceId'] ?? null,
            // 185.1.a — la nature ne change jamais, donc elle passe par le constructeur là où les
            // quatre états ci-dessous sont écrits directement. Un payload 1.27 n'a pas la clef et
            // se lit « aucun objet n'est un token », ce qui est la lecture EXACTE : rien ne pouvait
            // en créer un avant la task-55 (`Boardgame::SCHEMA_VERSION`, la 1.28).
            isToken: (bool) ($data['isToken'] ?? false),
            // 440.2 — les caractéristiques que l'effet a écrites, pour les objets qu'aucune carte
            // du corpus ne décrit. Un payload 1.47 n'a pas la clef et se lit « *aucun token sans
            // carte de corpus n'a jamais été créé* », ce qui est la lecture EXACTE : le compilateur
            // refusait ces cinq familles par leur nom (`create_token:no_corpus_card:{nom}`), donc
            // aucun plateau antérieur ne pouvait en porter un (`Boardgame::SCHEMA_VERSION`, la 1.48).
            declared: self::declaredIn($data),
            isChosenChampion: self::chosenChampionIn($data),
            // 479.1 (schéma 1.79) — un payload 1.78 n'a pas la clef et se lit « aucun objet n'est la
            // copie d'un autre », la lecture EXACTE : le compilateur refusait
            // `create_token:undescribed_might:Reflection`, la seule carte qui en fasse une. Une marque
            // malformée LÈVE ({@see \App\Plugin\Riftbound\Game\Layers\CopyOf::fromArray()}).
            copyOf: is_array($data['copyOf'] ?? null)
                ? \App\Plugin\Riftbound\Game\Layers\CopyOf::fromArray($data['copyOf'])
                : (array_key_exists('copyOf', $data)
                    ? throw new \InvalidArgumentException('Schema 1.79: "copyOf" is an object.')
                    : null),
        );
        foreach ($data['statusMarkers'] ?? [] as $marker) {
            $instance->addStatusMarker($marker);
        }

        // Written directly rather than through `markDamage()`: reading a snapshot is not dealing
        // damage, and 418.1.e's "only Valid Damage is Dealt" would silently drop a stored 0.
        $instance->damage = max(0, (int) ($data['damage'] ?? 0));
        $instance->damagedBy = self::damagedByIn($data);

        // Écrit directement plutôt que par `placeBuff()`, pour la raison de la ligne au-dessus :
        // relire un snapshot n'est pas Buffer une unité, et la 427.1.b.1 ferait rendre `false` là
        // où l'état stocké dit `true`. Un payload 1.16 n'a pas la clef et se lit « aucun compteur »,
        // ce qui est la lecture EXACTE — rien ne posait de Buff avant la tranche 3 de la task-23.
        //
        // **Schéma 1.58 (ADR 0081)** — la clef `buffed` (un booléen) devient `buffs` (un entier). Un
        // payload 1.57 porte encore `buffed`, et sa lecture est EXACTE : `true` vaut UN compteur,
        // la 702.3 n'en laissant poser qu'un sans la permission que rien n'accordait. Une valeur qui
        // n'est pas un entier positif LÈVE plutôt que d'être lue à moitié.
        $instance->buffs = self::buffsFrom($data);

        // Écrit directement plutôt que par `empower()`, pour la raison de la ligne au-dessus :
        // relire un snapshot n'est pas Empowerer un objet, et la 442.1.b ferait rendre `false` là
        // où l'état stocké dit `true`. Un payload 1.25 n'a pas la clef et se lit « aucun statut »,
        // ce qui est la lecture EXACTE — rien ne pouvait Empowerer avant la task-41.
        //
        // **Schéma 1.88 (ADR 0126)** — `empowerments` porte le compte au-delà de un ; un payload 1.87
        // ne l'a pas et se lit « au plus une fois », lecture EXACTE : rien n'accordait la 442.1.c.1.
        $instance->empowerments = self::empowermentsFrom($data);

        // Écrit directement plutôt que par `stun()`, pour la raison de la ligne au-dessus : relire
        // un snapshot n'est pas Stunner une unité, et la 424.1.a.1 ferait rendre `false` là où
        // l'état stocké dit `true`. Un payload 1.32 n'a pas la clef et se lit « aucune unité n'est
        // Stunned », ce qui est la lecture EXACTE — le compilateur refusait `stun` par son nom
        // (`unsupported_effect: stun`, 11 cartes), donc rien ne pouvait poser le statut avant la
        // task-70 (`Boardgame::SCHEMA_VERSION`, la 1.33).
        $instance->stunned = (bool) ($data['stunned'] ?? false);

        // Écrit directement plutôt que par `noteMight()`, pour la raison des deux lignes
        // au-dessus : relire un snapshot n'est pas constater une Might. Un payload 1.18 n'a pas la
        // clef et se lit `null`, ce qui est la lecture EXACTE — aucun Cleanup n'avait jamais rien
        // constaté, puisque rien ne constatait —, et cette relecture-là est donc une PREMIÈRE
        // observation, qui ne crie pas (`Cleanup::observeMight()` `#la-premiere-ne-crie-pas`).
        $stored = $data['lastObservedMight'] ?? null;
        $instance->lastObservedMight = $stored === null ? null : (int) $stored;

        $instance->hiddenAtTurn = self::hiddenAtTurnIn($data);

        // 428.3 (schéma 1.74) — un payload 1.73 n'a pas la clef et se lit « personne ne l'a bannie
        // AVEC un objet », ce qui est la lecture EXACTE : rien n'écrivait la provenance. Une valeur
        // qui n'est pas une chaîne LÈVE (`#banni-par`).
        $banishedBy = $data['banishedBy'] ?? null;
        if ($banishedBy !== null && !is_string($banishedBy)) {
            throw new \InvalidArgumentException('Schema 1.74: "banishedBy" is an instance identifier.');
        }
        $instance->banishedBy = $banishedBy;

        // 420.1.a (schéma 1.95) — un payload 1.94 n'a pas la clef et se lit « aucun effet n'autorise à jouer cette
        // carte depuis le Bannissement », la lecture EXACTE : rien ne l'écrivait. Une valeur qui n'est pas un siège
        // LÈVE (`#jouable-depuis-le-bannissement`).
        $playableBy = $data['playableFromBanishmentBy'] ?? null;
        if ($playableBy !== null && !is_int($playableBy)) {
            throw new \InvalidArgumentException('Schema 1.95: "playableFromBanishmentBy" is a seat index.');
        }
        $instance->playableFromBanishmentBy = $playableBy;

        // 439.5.a (schéma 1.76) — un payload 1.75 n'a pas la clef et se lit « rien n'a été
        // remplacé », la lecture EXACTE : aucun moteur antérieur ne remplaçait. Une valeur qui n'est
        // pas une chaîne LÈVE (`#remplace-par`).
        $replacedBy = $data['replacedBy'] ?? null;
        if ($replacedBy !== null && !is_string($replacedBy)) {
            throw new \InvalidArgumentException('Schema 1.76: "replacedBy" is an instance identifier.');
        }
        $instance->replacedBy = $replacedBy;

        // 479.2.a (schéma 1.82) — un payload 1.81 n'a pas la clef et se lit « aucun objet n'a gagné de
        // tag », la lecture EXACTE : le compilateur refusait `choose_option:chosen_option:grant_tag`.
        // Une valeur qui n'est pas une liste de chaînes non vides LÈVE (`#les-tags-gagnes`).
        $gained = $data['gainedTags'] ?? [];
        if (!is_array($gained) || !array_is_list($gained)
            || array_filter($gained, static fn (mixed $tag): bool => !is_string($tag) || $tag === '') !== []
        ) {
            throw new \InvalidArgumentException('Schema 1.82: "gainedTags" lists tag identifiers.');
        }
        $instance->gainedTags = $gained;
        // 479.2.a (schéma 1.99) — un payload 1.98 n'a pas la clef et se lit « aucun objet n'a de type posé », la
        // lecture EXACTE : le compilateur refusait `modifier:duration:until_source_chooses_again`. Une valeur
        // malformée LÈVE (`BecameType::fromArray()`).
        $instance->becameType = isset($data['becameType'])
            ? \App\Plugin\Riftbound\Game\Layers\BecameType::fromArray($data['becameType'])
            : null;
        $instance->named = self::namedIn($data);

        return $instance;
    }

    /**
     * 762 / 763 (schéma 1.90) — un payload 1.89 n'a pas la clef et se lit « aucun objet n'a rien nommé »,
     * la lecture EXACTE : le compilateur refusait `name_tag` et `static:choose`. Une clef qui n'est pas
     * une adresse de capacité, ou une valeur illisible, LÈVE (`#ce-qui-a-ete-nomme`).
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, \App\Plugin\Riftbound\Game\Effect\NamedChoice>
     */
    private static function namedIn(array $data): array
    {
        $named = $data['named'] ?? [];

        if (!is_array($named) || ($named !== [] && array_is_list($named))) {
            throw new \InvalidArgumentException('Schema 1.90: "named" maps an ability key to a named value.');
        }

        $choices = [];

        foreach ($named as $key => $choice) {
            if (!is_string($key) || !\App\Plugin\Riftbound\Game\Effect\NamedChoice::isAKey($key) || !is_array($choice)) {
                throw new \InvalidArgumentException('Schema 1.90: "named" maps an ability key to a named value.');
            }

            $choices[$key] = \App\Plugin\Riftbound\Game\Effect\NamedChoice::fromArray($choice);
        }

        return $choices;
    }

    /**
     * <a id="une-carte-cachee-muette-leve"></a>
     * **811.1.b — le tour où cette carte a été cachée**, et une carte d'une Facedown Zone qui n'en
     * porte aucun **LÈVE**.
     *
     * C'est la stance de `#un-token-muet-leve` et de `ResourcePurpose::fromArray()` (1.45) : un fait
     * qu'un moteur plus récent sait écrire ne doit jamais se relire comme une absence. Sans ce
     * refus, une carte relue d'un payload tronqué serait face cachée **sans tour d'arrivée**, donc
     * une carte dont la 811.1.b ne saurait jamais dire si elle est jouable — et le silence
     * durerait jusqu'à ce que quelqu'un essaie.
     *
     * **Aucun snapshot ÉCRIT PAR CE MOTEUR avant la task-134 ne peut tomber dessus** : la Game
     * Action Hide n'existait pas, donc aucune partie ne peuplait cette zone et « la clef manque » y
     * était le même fait que « la zone est vide ». **Un plateau MONTÉ À LA MAIN, lui, le peut** — la
     * zone se sérialisait dans les deux sens depuis la task-06 —, et c'est exactement le cas que ce
     * refus vise : un test de sérialisation en pose un, et il a rougi le jour où le refus est
     * arrivé.
     *
     * @param array<string, mixed> $data
     */
    private static function hiddenAtTurnIn(array $data): ?int
    {
        $stored = $data['hiddenAtTurn'] ?? null;

        if ($stored !== null) {
            return (int) $stored;
        }

        if (($data['zone'] ?? null) === ZoneId::FacedownZone->value) {
            throw new \InvalidArgumentException(sprintf(
                'Rule 811.1.b: a facedown card carries the turn it was hidden on (%s).',
                is_string($data['instanceId'] ?? null) ? $data['instanceId'] : '?',
            ));
        }

        return null;
    }

    /**
     * <a id="un-token-muet-leve"></a>
     * **440.2 — les caractéristiques déclarées d'un payload, ou `null`** — et un objet synthétique
     * qui n'en porte aucune **LÈVE**.
     *
     * C'est la stance de `ResourcePurpose::fromArray()` (1.45) et de `GrantableKeywords::from()`
     * (1.18) : un objet qu'un moteur plus récent sait décrire ne doit **jamais** se relire comme un
     * objet qu'on ne sait pas décrire. Sans ce refus, un token `token:mech:unit:3` relu d'un
     * payload tronqué aurait une Might `null` — donc une unité que la 323.4 ne tuerait jamais et
     * que la passive de `Rumble, Scrapper` ne compterait pas, en silence.
     *
     * L'inverse — un `declared` sur un `cardId` de corpus — est refusé par le constructeur : deux
     * sources pour une même caractéristique.
     *
     * @param array<string, mixed> $data
     */
    private static function declaredIn(array $data): ?DeclaredTokenCharacteristics
    {
        $declared = $data['declared'] ?? null;

        if (is_array($declared)) {
            return DeclaredTokenCharacteristics::fromArray($declared);
        }

        $cardId = (string) ($data['cardId'] ?? '');

        if (DeclaredTokenCharacteristics::namesADeclaredObject($cardId)) {
            throw new \InvalidArgumentException(sprintf(
                'Rule 440.2: a created object without a corpus card carries its declared characteristics (%s).',
                $cardId,
            ));
        }

        return null;
    }

    /**
     * 442.1.c.1 (schéma 1.88) — `#un-compte-sous-permission` relu. Sans la clef, le booléen de la
     * 442.1.a vaut zéro ou un ; avec elle, un entier supérieur à un sur un objet Empowered, sinon LÈVE.
     *
     * @param array<string, mixed> $data
     */
    private static function empowermentsFrom(array $data): int
    {
        $empowered = (bool) ($data['empowered'] ?? false);

        if (!array_key_exists('empowerments', $data)) {
            return $empowered ? 1 : 0;
        }

        $count = $data['empowerments'];

        if (!is_int($count) || $count < 2 || !$empowered) {
            throw new \InvalidArgumentException(
                'Schema 1.88: "empowerments" is a count above one on an Empowered object (442.1.c.1).',
            );
        }

        return $count;
    }

    /**
     * 142.4.c (schéma 1.85) — `#marque-par` relu. Un payload 1.84 n'a pas la clef et se lit « personne n'a
     * marqué ces dégâts », la lecture EXACTE : aucun moteur antérieur ne notait la provenance, et aucune
     * passive lue alors ne la demandait. Une valeur qui n'est pas une liste de sièges LÈVE.
     *
     * @param array<string, mixed> $data
     *
     * @return list<int>
     */
    private static function damagedByIn(array $data): array
    {
        $seats = $data['damagedBy'] ?? [];

        if (!is_array($seats) || !array_is_list($seats)) {
            throw new \InvalidArgumentException('Schema 1.85: "damagedBy" is a list of seats.');
        }

        foreach ($seats as $seat) {
            if (!is_int($seat) || $seat < 0) {
                throw new \InvalidArgumentException('Schema 1.85: "damagedBy" is a list of seats.');
            }
        }

        return $seats;
    }
}
