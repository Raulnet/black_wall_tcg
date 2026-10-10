<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Effect\Condition\AnyOf;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\Not;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceEmpowermentsAre;
use App\Plugin\Riftbound\Game\Effect\Condition\StatComparison;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitIsAlone;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\GrantableKeyword;
use App\Plugin\Riftbound\Game\Layers\GrantableKeywords;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PassiveRestriction;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetState;

/**
 * **363 — une capacité PASSIVE, lue une seule fois pour tous ceux qui la consultent.**
 *
 * ```
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 479.4.     Arithmetic … the mathematics of increasing and decreasing the numeric values.
 * 740.1.a.   A "friendly" object is an object controlled by the same player.
 * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their
 *            Base.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities …
 *            words like "here," "my," or "its."
 * ```
 *
 * <a id="un-seul-lecteur"></a>
 * ## Deux consommateurs, une lecture — le motif d'`EmpoweredAbility` mot pour mot
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::assertStaticAbility()` | accepte la carte, ou refuse **par le nom** de ce que la passive demande |
 * | `RiftboundPrintedCharacteristics::friendlyGrants()` | rend les accords au `LayersResolver` à chaque lecture de Might |
 *
 * Le second **ne peut pas** appeler le compilateur : celui-ci dépend d'`UnitMight`, qu'implémente
 * `LayersResolver`, qui dépend de `PrintedCharacteristics` — le cycle se refermerait sur le
 * conteneur. Écrire la lecture deux fois est ce que `#jamais-deux-listes` refuse, donc elle vit
 * ici, sans aucune dépendance, et les deux l'appellent.
 *
 * <a id="ce-quelle-sert"></a>
 * ## DEUX formes servies, et le reste refusé par son nom — mesuré sur le corpus
 *
 * Les 167 cartes de `unsupported_ability: static` portent 284 capacités, et cette classe n'en
 * ouvre que ce que la 363 partage avec la 828 (`ContinuousGrantShape`) : un `modifier`, sans
 * condition, visant **chaque unité amie** (740.1.a), avec ou sans « *here* » (359.3.f.1) — soit un
 * accord **Arithmetic** de Might (479.4, depuis la tranche 2), soit un accord **Ability** qui
 * accorde un mot-clef connu (479.3, depuis la tranche 3, `#operation-ouverte`). Tout le reste est
 * refusé **par son nom**, et chaque nom dit le travail qui l'ouvrirait — c'est le mouvement de la
 * task-29 (`activated`, dix familles), de la task-35 (`conditional`, huit lignes) et de la task-41
 * tranche 2 (`use_restriction`, trois lignes), pour la cinquième et sixième fois.
 *
 * <a id="pas-la-portee-self"></a>
 * ## ⚠️ La portée `self` n'est PAS ouverte, et le motif est mesuré plutôt que choisi
 *
 * « *I have +X [M]* » est la forme la plus fréquente du corpus — 14 nœuds à condition nulle — et
 * elle est refusée **en entier**, sous `static:target:self`. Trois mesures, et la troisième est
 * celle qui décide :
 *
 * - **treize des quatorze portent un montant DÉRIVÉ** (`stat_ref` sur les points, un `count` de
 *   Gear ou de tokens, un `binary` qui multiplie) : la 480-481 les refuserait de toute façon sous
 *   `static:amount:*`, et `LayersResolver` `#snapshotting` nomme déjà la dépendance comme sans
 *   producteur. Ouvrir la portée ne les ferait donc pas entrer ;
 * - **la quatorzième est `Crimson Pigeons`** (unl-154-219), « *I have +2 [M] **while I'm attacking
 *   with another unit*** » : son `while` est lu par la grammaire depuis la task-184 (364.3.a), et
 *   elle entre par `#self-sous-condition` — une portée `self` sous une condition LUE, jamais un
 *   bonus permanent. `RiftboundPassiveAbilityTest` `#crimson-pigeons` le tient.
 *
 * <a id="pas-la-portee-self-non-plus-pour-un-mot-clef"></a>
 * ## ⚠️ ET ELLE NE L'EST PAS NON PLUS POUR UN MOT-CLEF ACCORDÉ — mesuré à la tranche 3
 *
 * `targetOf()` refuse `self` **avant** de savoir si le pas accorde un nombre ou un mot-clef : le
 * même contrôle vaut donc pour les deux couches, sans une ligne de plus. Trois cartes du corpus
 * portent « *I have [Assault]* » ou « *I have [Shield]* » à condition **nulle** et portée `self` —
 * `Ancient Warmonger` (sfd-131-221), `Repair Specialist` (ven-076-166), `Disciple of Shen`
 * (ven-117-166) — et les trois tombent sous `static:target:self`, à côté de `Crimson Pigeons`.
 * Aucune n'a de `while` perdu ni de montant dérivé à faire valoir : elles s'appliqueraient à leur
 * propre source, ce que la 363 laisse à la 828 (`ContinuousGrantShape` `#ce-quelle-ne-lit-pas`) —
 * une Dependent Ability EXISTE déjà pour « *I have [Text]* », et c'est elle qui les lirait le jour
 * où leur artefact porterait la bonne condition.
 *
 * <a id="operation-ouverte"></a>
 * ## ⚠️ L'OPÉRATION N'EST PLUS UNE ligne à elle — LEVÉE À LA TRANCHE 3, et UNE SEULE CARTE ENTRE
 *
 * Un `assertIsArithmetic()` refusait ici tout pas dont l'opération était `grant_keyword`, **avant**
 * même de regarder sa cible — c'est ce qui empêchait `Captain Farron` (« *Other friendly units have
 * [Assault] here* », ogn-015-298) d'entrer **par accident** tant que `ContinuousGrantShape` ne
 * savait lire que la couche Arithmetic pour la 828. Depuis que `#deux-familles-un-lecteur` lit les
 * DEUX couches pour les deux familles, ce garde ne protégeait plus rien qu'un refus de forme : la
 * cible (`targetOf()`) et le mot-clef (`GrantableKeywords::tryFrom()`, appelé par
 * `ContinuousGrantShape::abilityGrant()`) referment le même travail, chacun sous son propre nom.
 *
 * <a id="une-seule-entre-mesure-au-compilateur-reel"></a>
 * ## ⚠️ LE CADRAGE ANNONÇAIT HUIT ENTRANTES, LE COMPILATEUR RÉEL EN RETIENT UNE — écart mesuré
 *
 * Une première sonde, posée sur `PassiveAbility::friendlyGrantsIn()` **en isolation**, avait
 * laissé croire à huit cartes gagnées. Le compte qui compte est celui de
 * `RiftboundEffectCompiler::compile()` — le **même** appelé par `riftbound:effects:coverage` — et
 * il ne bouge que d'**UNE** : `effectFree` 124 → **125**, refusées 1 037 → **1 036**, `playable`
 * inchangé à 19. `--format=json` diffère à un seul endroit du côté `effectFree` :
 * `ogn-015-298` (`Captain Farron`) et RIEN d'autre.
 *
 * **Mesuré au code et non à la main** (sonde jetable sur les 1 180 artefacts,
 * `EmpoweredAbility::isDependentAbility()` puis `PassiveAbility::friendlyGrantsIn()` appelés
 * directement) : sur les **52** capacités `static` non-Empowered qui portent un pas
 * `operation: grant_keyword`, **14** sont des Dependent Abilities de la 828 (routées ailleurs), et
 * sur les **38** qui restent, **12** ont une condition non nulle (`static:condition:*`, hors du
 * ⚖️ n°1). Des **26** à condition nulle, **DEUX** compilent en isolation — `Captain Farron`
 * (ogn-015-298, `assault`, `here`) et `Taric, Protector` (ogn-074-298, `shield`, `here`, sa
 * troisième capacité) — et **une seule** de ces deux cartes entre réellement.
 *
 * <a id="taric-est-deja-refusee-ailleurs"></a>
 * ## ⚠️ `Taric, Protector` NE bouge PAS, et ce n'est pas cette capacité qui la refuse
 *
 * Le compilateur affirme `ogn-074-298 => unsupported_keyword: tank` — pas `grant_keyword:tank`,
 * la forme qu'`abilityGrant()` écrirait. C'est le mot-clef `[Tank]` que Taric imprime **directement**
 * sur une AUTRE de ses capacités (815, `MightKeyword` `#tank`, un « faux frère » refusé par son nom
 * depuis la task-23 parce qu'il change l'assignation des dégâts et non le Might), et cette capacité
 * est rencontrée **avant** la passive amie dans la liste. C'est le mouvement de Ganking, d'Ambush,
 * d'Accelerate et de Deflect **relu à l'envers** : un mot-clef qui refuse une carte n'est pas
 * toujours son seul obstacle, et ici c'est un AUTRE obstacle qui reste seul en poste — la carte
 * entrerait bel et bien si `[Tank]` avait un lecteur, mais ce n'est ni le sujet ni le périmètre de
 * cette tranche.
 *
 * <a id="les-six-a-tags-un-gap-nomme"></a>
 * ## Le champ `tags` est LU depuis la task-113, et il l'est ICI SEUL
 *
 * « *Your **Mechs** have [Shield]* » (150.2) vise un sous-ensemble **par étiquette**, que la 363
 * permet et que le ⚖️ n°1 de la task-43 n'avait jamais couvert (« *each friendly unit* » sans
 * restriction). `targetOf()` le lit désormais et le traduit en `originId` du corpus
 * (`#les-tags`), `FriendlyGrant::$tags` le porte, et `LayersResolver::timesReached()` filtre la
 * collecte dessus — le **quatrième** prédicat de population, à côté du type, de l'exclusion et du
 * « *here* ».
 *
 * **Les deux autres lecteurs du même `filter` ne le lisent PAS** : `grantedPopulation()` (355.2.b)
 * et `restrictedPopulation()` (054.1) appellent `assertNothingElseIsFiltered()` **sans**
 * `alsoRead`, donc une permission accordée ou retirée à une famille de tags garde son refus par
 * son nom. Une population de Might et une population de droit ne se lisent pas au même endroit, et
 * ouvrir les trois d'un coup aurait accordé un droit que rien n'aurait borné.
 *
 * <a id="lequipement-donne"></a>
 * ## ⚠️ `equipment` est le seul tag dont la population DONNE au lieu de recevoir
 *
 * « *Your Equipment each give [Assault]* » (`Purifier`) accorde à l'unité que le gear ÉQUIPE
 * (719, 137.3), pas au gear — le rappel imprimé le dit, « *while **equipped unit** is an
 * attacker* ». Le ⚖️ n°2 de la task-113 (option A, Raulnet 2026-09-14) le range donc dans
 * `FriendlyGrant::$givenByAttachment` (`#each-give`), décidé **sur le tag** parce que la grammaire
 * rend les deux formes byte pour byte identiques.
 *
 * <a id="treize-refus-neuf-visibles"></a>
 * ## ⚠️ UN MOT-CLEF QUE `GrantableKeywords` CONNAÎT N'EST PAS FORCÉMENT LU PAR CETTE VOIE-LÀ
 *
 * Le registre a grandi (`[Vision]` 817 et `[Weaponmaster]` 821 par la task-61, `[Deflect]` 809 par
 * la task-91, `[Legion]` 812 par la task-111), donc `tryFrom()` ne refuse plus ce qu'il refusait
 * en 2026-08. Ce qui décide ici n'est **plus** « ce moteur accorde-t-il ce mot ? » mais « par quel
 * CHEMIN », et la réponse est dans le registre : {@see GrantableKeywords::isReadFromAFriendlyGrant()}
 * `#lu-depuis-un-accord-continu`.
 *
 * **Trois familles seulement sont lues depuis un accord AMI** — `MightKeyword` (479.3, par
 * `abilityLayer()`), `AssignmentKeyword` (815.3, par `hasTank()`) et `AdditionalCostKeyword`
 * (809.2, par `deflectValueOf()`). Tout le reste passe par `KeywordsResolver::has()`, qui ne relit
 * **pas** `friendlyGrants()` (`KeywordsResolver` `#pas-la-passive-amie`) : un `[Vision]` ou un
 * `[Ganking]` accordé par une passive amie ne serait donc appliqué par personne, et le refus
 * `static:grant_keyword:{id}:no_continuous_reader` (`#un-accord-sans-lecteur`) le dit au lieu de
 * laisser la carte jouable en promettant un mot inerte.
 *
 * **La boucle est écrite** — une passive de SOI depuis la task-144 (`Raging Soul`, `Bilgewater
 * Bully`), une POPULATION depuis la task-149 (`Gemcraft Seer`, `Forecaster`, `Breakneck Mech`,
 * `Emperor of the Sands`) : `KeywordsResolver` `#une-passive-de-soi` relit les passives du Board
 * par la collecte du `LayersResolver`. Le refus `no_continuous_reader` ne garde donc aucun
 * occupant de ces trois familles, et il reste écrit pour un mot-clef qu'aucune ne porte.
 *
 * Trois autres restent refusées par `GrantableKeywords::tryFrom()`, qui ne les connaît pas :
 * `Spirit's Refuge` (ogn-063-298, `deflect` — masqué, son refus réel est ailleurs),
 * `Rek'Sai, Breacher` (sfd-029-221 et `-a`, `accelerate`) et `Jax, Unmatched` (sfd-054-221 et
 * `-a`, `quick_draw`, dont le refus réel est `target:zone`).
 *
 * <a id="lordre-des-refus"></a>
 * ## L'ORDRE des contrôles décide de ce qu'un rapport donne à LIRE
 *
 * Un refus se pose sur la **première** chose qui bloque, donc l'ordre choisit quelle ligne compte
 * une carte. Il est ici : la **sorte** du nœud, puis la **condition**, puis — par pas — la durée,
 * la couche, l'opération et le montant ou le mot-clef (`ContinuousGrantShape::grantOf()`), et
 * enfin la cible.
 *
 * La sorte passe devant parce que les familles que la task-43 laisse hors périmètre sont des
 * **familles** et non des conditions : les 18 déclenchements que la grammaire range sous un
 * `static` (le `[Legion]` de `Darius, Executioner`) portent **tous** une condition
 * (`has_played_card_this_turn`), donc lire la condition d'abord les ferait disparaître dans une
 * ligne qui parle d'autre chose — et le dossier de la task demande de les **nommer**, pas de les
 * contourner. La cible passe en dernier pour la raison inverse : c'est la ligne la plus fine, et
 * elle ne doit compter que ce que rien d'autre n'explique.
 *
 * **Le montant ou le mot-clef passent AVANT la cible, et c'est un ordre d'ARGUMENTS et non de
 * lignes** : `self::targetOf($step, ContinuousGrantShape::grantOf($step, self::PREFIX))` évalue le
 * second argument en premier, donc un mot-clef que rien ne connaît (`unsupported_keyword`) parle
 * avant qu'une cible mal formée (`static:target:*`) n'ait la chance de le faire — `Spirit's Refuge`
 * (ogn-063-298, `deflect` **et** un filtre `namedConditions: is_buffed` que rien ne lit) est refusée
 * sous `grant_keyword:deflect`, jamais sous `target:filter:namedConditions:is_buffed`.
 *
 * <a id="le-filtre"></a>
 * ## Le filtre est lu champ par champ, et un champ non lu REFUSE
 *
 * Le `filter` d'un `target` d'artefact porte onze champs ; trois sont servis (`FriendlyGrant`
 * `#trois-predicats-et-pas-un-filtre`) et tout autre champ non vide refuse la capacité sous
 * `static:target:filter:{champ}`. C'est la seule lecture sûre : un champ **ignoré** est un bonus
 * appliqué à des objets que la carte ne vise pas — `Soul Shepherd` (« *Your **token** units have
 * +1 [M]* ») renforcerait toutes les unités amies, et `Kinkou Temple` (« *Units here **with
 * [Tank]*** ») en ferait autant. Les deux sont mesurées et refusées.
 *
 * <a id="la-condition-na-aucun-occupant"></a>
 * ## ⚠️ Les trois prédicats du ⚖️ n°1 n'ont AUCUN occupant sur cette famille — mesuré
 *
 * Le ⚖️ n°1 (option A) autorisait `null`, `alone` (740.2.a), `ChampionZoneIsEmpty` (108.3) et
 * `is_at_battlefield` (141.1.a.1). Sur les **54** capacités `static` du corpus qui portent un
 * modificateur de Might hors Empowered, **aucune** ne porte l'un des trois : les vingt conditions
 * non nulles sont des `comparison` (l'XP d'un Legend, une ressource dépensée ce tour), des
 * `existence` (un compte de runes, une unité ennemie stunnée ici), des `logical` (attaquant ET
 * défenseur), un `is_buffed` et un `has_gained_xp_this_turn`.
 *
 * Ils ne sont donc **pas écrits**, et c'est ce que la task-04 a payé une fois en écrivant puis
 * retirant une machinerie sans entrée. `UnitIsAlone` ajoute une seconde raison, structurelle
 * celle-là : il demande `UnitMight::of()`, qu'implémente le `LayersResolver` — l'évaluer depuis une
 * passive ferait qu'un calcul de Might demanderait une Might, une fois par unité et par Cleanup.
 *
 * @see EmpoweredAbility     828 — l'autre famille de passives, conditionnée au statut
 * @see ContinuousGrantShape ce que les deux partagent : la forme du nœud
 * @see FriendlyGrant        ce qu'elle rend
 */
final class PassiveAbility
{
    /** Le préfixe de refus de cette famille (`ContinuousGrantShape` `#le-prefixe`). */
    /**
     * Le préfixe de refus de cette famille. **Public depuis la task-100** : {@see LevelAbility}
     * relit ces mêmes pas sous un `[Level N]` et **re-préfixe** leur refus en `static:level:`,
     * comme `restrictedPopulation()` le fait déjà pour les filtres d'un accord — un chantier de
     * niveau doit se compter sous `static:level:*`, où on le cherche.
     */
    public const PREFIX = 'static:';

    /** 740.1.a — « *a "friendly" object is an object controlled by the same player* ». */
    private const FRIENDLY = 'friendly';

    /** 740.1.a lue à l'envers — le camp d'en face (`FriendlyGrant` `#un-camp-ennemi`, task-148). */
    private const ENEMY = 'enemy';

    /** « *Other friendly units…* » — la portée que cette tranche sert, et la seule. */
    private const EACH = 'each';

    /** « *I have +1 [M]* » — la portée que le ⚖️ n°1 de la task-84 ouvre SOUS CONDITION. */
    private const SELF = 'self';

    /** 141.1 — « *units* », le seul type que le corpus écrive sur cette famille. */
    private const UNIT = 'unit';

    /** 150.2 — le champ de filtre que la task-113 a ouvert (`#les-tags`). */
    private const TAGS = 'tags';

    /** `FriendlyGrant` `#avec-ce-mot-clef` — le champ que `targetOf()` lit en plus (task-187). */
    private const KEYWORDS = 'hasKeywordIds';

    /** 133.7.a (task-215) — le supertype d'une population (`FriendlyGrant` `#un-supertype`). */
    private const SUPER_TYPES = 'superTypeIds';

    private const CHAMPION = 'champion';

    /**
     * 821.1.c / 719 — le seul tag dont la population DONNE à ce qu'elle équipe au lieu de recevoir
     * ({@see FriendlyGrant} `#each-give`).
     *
     * C'est l'`originId` du corpus, en minuscules, donc la valeur que `TagVocabulary` vient de
     * rendre — et la même chaîne que {@see \App\Plugin\Riftbound\Game\Play\TargetTag::Equipment}
     * porte pour le ciblage, deux lecteurs d'un même fait imprimé.
     */
    private const EQUIPMENT = 'equipment';

    /** 054.1 / 363 — l'opération d'une passive qui INTERDIT (`#une-passive-qui-interdit`). */
    private const RESTRICT = 'restrict_permission';

    /** 355.2.b / 144.4 — l'opération d'une passive qui ACCORDE (`#une-passive-qui-accorde`). */
    private const GRANT = 'grant_permission';

    /** 054.2 — l'identifiant que la grammaire range en accord (`#un-only-range-en-accord`). */
    private const PLAY_UNITS_TO_BASE = 'play_units_to_base';

    /** 103.3.b — le droit de construction que `#une-regle-de-construction` lit (`Spiderling`, task-197). */
    private const ANY_NUMBER_OF_COPIES = 'any_number_of_copies_in_deck';

    /** 359.3.f.1 / 141.1.a.1 — « *here* » : la MÊME Location que la source de la capacité. */
    private const HERE = 'is_at_my_battlefield';

    /**
     * 355.15 — le rôle par lequel la grammaire relie un modificateur à l'objet que sa CONDITION
     * décrit (`#le-sujet-de-la-condition`).
     */
    private const TARGET_BINDING = 'target_binding';

    /**
     * Les champs de `filter` que cette lecture SAIT honorer — tout autre champ non vide refuse
     * (`#le-filtre`).
     */
    private const READ_FILTERS = ['cardTypeIds', 'controller', 'excludes', 'namedConditions'];

    /**
     * **363 — ce que cette passive accorde aux AUTRES objets amis**, ou un refus qui nomme ce
     * qu'elle demanderait d'autre.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<FriendlyGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function friendlyGrantsIn(array $ability, PrintedCharacteristics $printed): array
    {
        // <a id="un-montant-conditionnel"></a>
        // 363 — « *…. If I'm [Empowered], they have +2 **instead*** » : la seconde phrase d'une
        // passive porte SA condition, dans un nœud `conditional` du modificateur plutôt que sur la
        // capacité ({@see ConditionalPassiveShape} `#deux-endroits-une-condition`). Le déballage
        // précède tout le reste, sans quoi `assertIsModifier()` refuserait sous le mot
        // `conditional` — 6 cartes et quatre chantiers distincts sous un seul motif.
        $steps = self::unwrapped(ContinuousGrantShape::stepsOf($ability['modifier'] ?? null, self::PREFIX), $printed);

        // La SORTE d'abord (`#lordre-des-refus`) : `static:triggered`, `static:cost_modifier`,
        // `static:would_instead`… — les familles entières que la task-43 laisse hors périmètre, et
        // qui doivent se lire sous leur propre nom plutôt que sous la condition qu'elles portent
        // par ailleurs.
        foreach ($steps as [$step]) {
            ContinuousGrantShape::assertIsModifier($step, self::PREFIX);
        }

        // ⚖️ n°1 (option A) — la condition portée par la CAPACITÉ. `null` seul est servi, et les
        // vingt autres du corpus se lisent une par une dans le rapport
        // (`#la-condition-na-aucun-occupant`).
        //
        // <a id="ordinal-nest-pas-le-frein"></a>
        // **`condition:ordinal_occurrence` mérite un mot depuis la task-75** : le compte, lui, est
        // écrit — `Boardgame::turnLedger()` répondrait à « *if I have moved twice this turn* »
        // (`Kayn, Unleashed`, ogn-189, sa seule porteuse) en dix lignes de `BoardPredicate`. Ce qui
        // la retient est son EFFET, une prévention de dégâts (`restrict_permission: take_damage`)
        // qui n'a aucun handler : écrire le prédicat rendrait la carte lisible sans la rendre
        // jouable, et laisserait un lecteur qu'aucune carte n'exerce. Ce qui la débloquerait est le
        // handler, pas le compteur.
        // <a id="le-sujet-de-la-condition"></a>
        // **task-131 — DE QUI la condition parle** : de la source (le cas normal), ou de l'objet
        // que le modificateur VISE. La grammaire écrit le second en liant les deux bouts par un
        // `bindingId` — « *While **a friendly unit** defends alone, **it** gets +2 [M]* » —, donc
        // il se lit sur le `target` du pas et voyage jusqu'au lecteur de condition
        // ({@see FriendlyGrant} `#la-condition-porte-sur-le-visite`).
        $binding = self::boundSubjectIn($steps);

        // `FriendlyGrant` `#tant-que-je-suis-mighty` (task-158) — « *While I'm [Mighty]* » lit la
        // Might que le point fixe calcule : elle ne devient pas un `BoardPredicate` (478.4).
        $whileMighty = $binding === null && self::isSourceMighty($ability['condition'] ?? null);
        $condition = $whileMighty ? null : self::conditionOf($ability['condition'] ?? null, $printed, $binding);

        if ($binding !== null && $condition === null) {
            // Un modificateur qui vise un objet lié sans condition qui le décrive ne dit pas QUI
            // il atteint : la liaison n'est déclarée nulle part, et l'ignorer viserait tout.
            throw self::refuse('target:binding:no_condition');
        }

        $grants = [];

        foreach ($steps as [$step, $own, $replaces]) {
            if ($own !== null && $condition !== null) {
                // Deux conditions sur un même accord — celle de la capacité et celle de la phrase
                // — demanderaient de dire si elles se cumulent ou si l'une l'emporte. Zéro
                // occupant, et les confondre appliquerait la carte sous la mauvaise.
                throw self::refuse('conditional:condition:doubled');
            }

            // ⚠️ `assertIsArithmetic()` vivait ici jusqu'à la tranche 3 — elle refusait tout pas
            // `operation: grant_keyword` avant même de regarder sa cible (`#operation-ouverte`).
            // `ContinuousGrantShape::grantOf()` sait désormais lire les DEUX couches (479.3 comme
            // 479.4) depuis la task-41, donc ce garde ne protégeait plus rien qu'un refus de forme
            // — la cible (`targetOf()`) et le mot-clef (`GrantableKeywords::tryFrom()`) referment
            // le même travail, chacun sous son propre nom.
            // `FriendlyGrant` `#un-plancher` — « *…, to a minimum of 1 [M]* » est lu AVANT le
            // montant, qui ne voit plus que la constante que le plancher borne.
            [$step, $minimum] = self::floorOf($step);

            $friendly = $whileMighty
                ? self::mightySelfGrant($step, $own)
                : self::targetOf(
                    $step,
                    ContinuousGrantShape::grantOf($step, self::PREFIX),
                    $own ?? $condition,
                    $binding,
                    $ability['condition'] ?? null,
                );

            if ($minimum !== null) {
                $friendly = $friendly->withMinimum($minimum);
            }

            // <a id="un-accord-sans-lecteur"></a>
            // 363 — un accord ami n'atteint QUE le `LayersResolver` : `KeywordsResolver::has()` ne
            // relit pas `friendlyGrants()` (`#pas-la-passive-amie`), donc un mot-clef dont c'est le
            // seul lecteur serait accordé sans que personne l'applique. Le contrôle est posé APRÈS
            // la cible pour ne pas déplacer le refus d'une carte que sa population refuse déjà.
            self::assertAContinuousReaderReads($friendly);

            if ($replaces) {
                // `#un-montant-conditionnel` — « *instead* » : le pas PRÉCÉDENT ne vaut plus que
                // tant que cette condition-ci est fausse. Deux accords qui ne peuvent pas être
                // vrais ensemble disent exactement ce que la carte imprime, et rien n'est stocké —
                // les deux conditions se relisent à chaque passe du point fixe (478).
                $grants[] = self::onlyWithout(array_pop($grants), $friendly, $own);
            }

            $grants[] = $friendly;
        }

        return $grants;
    }

    /**
     * <a id="un-plancher-de-passive"></a>
     * **479.4.b lue à l'envers — « *-8 [M], to a minimum of 1 [M]* » sur une passive** (`Leona,
     * Zealot`, task-148) : le montant `range` de la grammaire, rendu en une CONSTANTE et un
     * plancher ({@see FriendlyGrant} `#un-plancher`), ou le pas tel quel.
     *
     * Ce qui reste refusé porte son nom, zéro occupant chacun : un `maximum` (479.4.e.1.b, une
     * hausse plafonnée), un plancher sur autre chose qu'une BAISSE, une borne ou un montant
     * DÉRIVÉ. Ce n'est plus `static:amount:range` qui refuse la carte — la 92 l'avait nommé
     * « *zéro occupant* », Leona en est le premier.
     *
     * @param array<string, mixed> $step
     *
     * @return array{0: array<string, mixed>, 1: int|null}
     *
     * @throws EffectNotCompilable
     */
    private static function floorOf(array $step): array
    {
        $amount = $step['amount'] ?? null;

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'range') {
            return [$step, null];
        }

        if (($amount['maximum'] ?? null) !== null) {
            throw self::refuse('amount:range:maximum');
        }

        if (($step['operation'] ?? null) !== 'decrease') {
            throw self::refuse('amount:range:operation');
        }

        $inner = is_array($amount['amount'] ?? null) ? $amount['amount'] : [];
        $minimum = is_array($amount['minimum'] ?? null) ? $amount['minimum'] : [];

        if (($inner['kind'] ?? null) !== 'constant' || !is_int($inner['amount'] ?? null)
            || ($minimum['kind'] ?? null) !== 'constant' || !is_int($minimum['amount'] ?? null)
        ) {
            throw self::refuse('amount:range:derived');
        }

        $step['amount'] = $inner;

        return [$step, $minimum['amount']];
    }

    /**
     * **Le pas précédent, sous la NÉGATION de la condition qui le remplace** (`#un-montant-conditionnel`).
     *
     * Trois refus, tous par leur nom : un « *instead* » sans pas avant lui (la grammaire l'écrirait
     * sur une phrase isolée), un pas précédent qui portait déjà une condition (deux conditions à
     * combiner, zéro occupant), et **deux populations différentes** — « *your units have +1 ; if
     * I'm Empowered, your GEAR have +2 instead* » ne remplace rien, c'est une seconde phrase, et
     * l'écrire en négation retirerait le premier accord à des objets que la carte n'a pas nommés.
     *
     * @throws EffectNotCompilable
     */
    private static function onlyWithout(?FriendlyGrant $previous, FriendlyGrant $current, ?BoardPredicate $condition): FriendlyGrant
    {
        if ($previous === null || $condition === null) {
            throw self::refuse('conditional:instead:no_previous');
        }

        if ($previous->condition !== null) {
            throw self::refuse('conditional:instead:conditioned');
        }

        if (!self::describeTheSamePopulation($previous, $current)) {
            throw self::refuse('conditional:instead:population');
        }

        return new FriendlyGrant(
            $previous->grant,
            $previous->unitsOnly,
            $previous->excludesSource,
            $previous->atSourceLocation,
            new Not($condition),
            $previous->sourceOnly,
            $previous->tags,
            $previous->givenByAttachment,
            state: $previous->state,
        );
    }

    /**
     * Les deux accords visent-ils les mêmes objets, de la même façon ? — tout sauf le **montant**,
     * qui est précisément ce qu'un « *instead* » change.
     */
    private static function describeTheSamePopulation(FriendlyGrant $a, FriendlyGrant $b): bool
    {
        return $a->unitsOnly === $b->unitsOnly
            && $a->excludesSource === $b->excludesSource
            && $a->atSourceLocation === $b->atSourceLocation
            && $a->sourceOnly === $b->sourceOnly
            && $a->conditionOnTarget === $b->conditionOnTarget
            && $a->givenByAttachment === $b->givenByAttachment
            && $a->tags === $b->tags
            && $a->state === $b->state
            && $a->grant->layer === $b->grant->layer
            && $a->grant->operation === $b->grant->operation
            && $a->grant->keyword === $b->grant->keyword
            && $a->grant->population?->describe() === $b->grant->population?->describe()
            && $a->grant->playerStat === $b->grant->playerStat;
    }

    /**
     * Les pas d'une passive, chacun avec la condition que SA phrase porte (`#un-montant-conditionnel`).
     *
     * @param list<array<string, mixed>> $steps
     *
     * @return list<array{array<string, mixed>, BoardPredicate|null, bool}>
     *
     * @throws EffectNotCompilable
     */
    private static function unwrapped(array $steps, PrintedCharacteristics $printed): array
    {
        $unwrapped = [];

        foreach ($steps as $step) {
            if (!ConditionalPassiveShape::wraps($step)) {
                $unwrapped[] = [$step, null, false];

                continue;
            }

            try {
                [$inner, $node, $replaces] = ConditionalPassiveShape::unwrap($step);
            } catch (UnreadableExistence $refusal) {
                throw self::refuse($refusal->detail);
            }

            $unwrapped[] = [$inner, self::conditionOf($node, $printed), $replaces];
        }

        return $unwrapped;
    }

    /**
     * **479.3 — ce mot-clef accordé a-t-il un lecteur sur ce chemin-là ?**
     *
     * Le registre répond ({@see GrantableKeywords::isReadFromAFriendlyGrant()}
     * `#lu-depuis-un-accord-continu`), et le refus porte l'identifiant plutôt que la famille : ce
     * qui débloquerait `[Vision]` n'est pas ce qui débloquerait `[Ganking]`.
     *
     * **Il ne concerne PAS un accord `Arithmetic`** — un `+1 [M]` est sommé par `abilityLayer()`
     * comme le reste (479.4), et la question ne se pose que pour la couche Ability.
     *
     * @throws EffectNotCompilable
     */
    private static function assertAContinuousReaderReads(FriendlyGrant $friendly): void
    {
        $keyword = $friendly->grant->keyword;

        if ($keyword === null || GrantableKeywords::isReadFromAFriendlyGrant($keyword)) {
            return;
        }

        // <a id="une-passive-de-soi"></a>
        // 363 (task-144, task-149) — une passive qui accorde une permission ou une capacité
        // synthétisée a un lecteur : `KeywordsResolver::has()` relit les accords des passives du
        // Board par la collecte du `LayersResolver` (`KeywordsResolver` `#une-passive-de-soi`),
        // pour sa SOURCE (`Raging Soul`) comme pour une POPULATION (`Gemcraft Seer`, 479.3).
        if (GrantableKeywords::isReadAsAPermission($keyword)) {
            return;
        }

        throw self::refuse('grant_keyword:'.$keyword->value.':no_continuous_reader');
    }

    /**
     * <a id="une-passive-qui-accorde"></a>
     * **355.2.b / 144.4 — cette passive ACCORDE-t-elle un droit ?** — l'aiguillage, le miroir
     * exact d'`isRestriction()`.
     *
     * Un accord de permission ne s'applique à aucune couche de la 479 — il n'entre dans aucune
     * somme et n'a qu'un seul genre de lecteur, une **liste** (celle des Locations de la 355.2.a,
     * celle des destinations de la 144.4). Il a donc son lecteur, ses refus nommés et son propre
     * résolveur, et l'appelant l'aiguille **avant** de demander des accords amis — sans quoi
     * `ContinuousGrantShape::grantOf()` le refuserait sous `static:operation:grant_permission`, un
     * mot qui recouvre 12 cartes et huit droits distincts.
     *
     * La question est posée sur le PREMIER pas, comme pour une restriction : aucune `sequence` du
     * corpus ne mêle un accord de permission à autre chose, et le second pas refuserait alors par
     * son nom — ce qui est le comportement voulu.
     *
     * @param array<string, mixed> $ability
     */
    public static function isPermissionGrant(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        if (!is_array($modifier)) {
            return false;
        }

        $first = ($modifier['kind'] ?? null) === 'sequence'
            ? (is_array($modifier['steps'] ?? null) ? ($modifier['steps'][0] ?? null) : null)
            : $modifier;

        return is_array($first) && ($first['operation'] ?? null) === self::GRANT
            && !self::isAnOnlyRestriction($first);
    }

    /**
     * <a id="un-only-range-en-accord"></a>
     * **054.2 lue sur l'ADVERSAIRE — « *opponents can only play units to their base* »**
     * (`Mageseeker Warden`, ogn-070-298, task-148) : une RESTRICTION que la grammaire a rangée en
     * accord (`grant_permission: play_units_to_base`).
     *
     * Le « *only* » de la 054.2 retire tout sauf la Base, donc ce pas se lit comme une restriction
     * ({@see PassivePermission::PlayUnitsOnlyToBase}) — la stance d'{@see OptionalPlayShape}, qui
     * a ramené deux grammaires d'un même fait à un seul vocabulaire (task-122). La traduction est
     * ICI et une seule fois : les deux aiguillages (`isPermissionGrant()`, `isRestriction()`) la
     * demandent, donc le compilateur et la couche 0 ne peuvent pas lire le pas de deux façons.
     *
     * @param array<string, mixed> $step
     */
    private static function isAnOnlyRestriction(array $step): bool
    {
        return ($step['operation'] ?? null) === self::GRANT
            && ($step['permissionId'] ?? null) === self::PLAY_UNITS_TO_BASE;
    }

    /**
     * **355.2.b / 144.4 — ce que cette passive ACCORDE, et à qui**, ou un refus qui nomme le droit
     * ou la population qu'elle demanderait d'autre.
     *
     * Les deux mêmes consommateurs que `restrictionsIn()` : le compilateur, qui accepte ou refuse
     * la carte, et `RiftboundPrintedCharacteristics`, qui rend les accords à
     * {@see \App\Plugin\Riftbound\Game\Layers\PermissionGrants} à chaque question. Rien n'est
     * stocké (`PassiveGrant` `#rien-nest-stocke`).
     *
     * @param array<string, mixed> $ability
     *
     * @return list<PassiveGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function permissionGrantsIn(array $ability, PrintedCharacteristics $printed): array
    {
        $steps = ContinuousGrantShape::stepsOf($ability['modifier'] ?? null, self::PREFIX);

        foreach ($steps as $step) {
            ContinuousGrantShape::assertIsModifier($step, self::PREFIX);
        }

        $condition = self::conditionOf($ability['condition'] ?? null, $printed);

        $grants = [];
        foreach ($steps as $step) {
            if ($condition === null && self::isADeckBuildingRule($step)) {
                continue;
            }

            $grants[] = self::grantedPermissionOf($step, $condition);
        }

        return $grants;
    }

    /**
     * **Un pas d'accord** — sa DURÉE, son droit, puis sa population : l'ordre de `restrictionOf()`,
     * pour la même raison (`#lordre-des-refus`).
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function grantedPermissionOf(array $step, ?BoardPredicate $condition): PassiveGrant
    {
        // 363 — une passive n'a pas de durée, elle a une condition.
        $duration = $step['duration'] ?? null;
        $durationKind = is_array($duration) ? ($duration['kind'] ?? null) : null;

        if ($durationKind !== 'permanent' || ($duration['condition'] ?? null) !== null) {
            throw self::refuse('granted_permission:duration:'.(is_string($durationKind) ? $durationKind : 'none'));
        }

        $id = $step['permissionId'] ?? null;
        $permission = is_string($id) ? GrantedPermission::tryFrom($id) : null;

        // <a id="un-nom-a-part"></a>
        // Les quatre droits que le corpus ACCORDE sans lecteur gardent leur refus sous leur nom
        // ({@see GrantedPermission} `#ce-quun-lecteur-promet`), et sous un nom **distinct** de
        // celui d'une restriction : `multiple_buffs` est écrit des DEUX côtés au corpus, donc un
        // `static:permission:multiple_buffs` commun aurait compté deux chantiers sur une ligne.
        if ($permission === null) {
            throw self::refuse('granted_permission:'.(is_string($id) ? $id : 'none'));
        }

        $grant = self::grantedPopulation($step, $permission, $condition);
        $times = self::grantedTimes($step, $permission);

        if ($times === null) {
            return $grant;
        }

        return new PassiveGrant(
            $grant->permission,
            $grant->unitsOnly,
            $grant->friendlyOnly,
            $grant->atSourceLocation,
            $grant->excludesSource,
            $grant->sourceOnly,
            $grant->condition,
            $times,
        );
    }

    /**
     * <a id="la-borne-dun-droit"></a>
     * **442.1.c.1 — « *up to three times* »** (`Kayle, Justified`, task-200) : la borne d'un droit
     * qui se compte, un montant CONSTANT. Seul `be_empowered_again` en porte une au corpus, et un
     * montant sur un autre droit n'a aucun lecteur : il garde un refus nommé plutôt que d'être jeté.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function grantedTimes(array $step, GrantedPermission $permission): ?int
    {
        $amount = $step['amount'] ?? null;

        if ($amount === null) {
            return null;
        }

        $times = is_array($amount) && ($amount['kind'] ?? null) === 'constant' ? ($amount['amount'] ?? null) : null;

        if ($permission !== GrantedPermission::MultipleEmpowerments || !is_int($times) || $times < 1) {
            throw self::refuse('granted_permission:amount:'.$permission->value);
        }

        return $times;
    }

    /**
     * **740.1.a — QUI l'accord vise**, dans les deux camps.
     *
     * Le corps de `restrictedPopulation()` mot pour mot, jusqu'aux noms de refus : les deux
     * familles lisent le même `target` d'artefact, et ce qui doit différer est le **nom** du refus,
     * pas la lecture (`#un-nom-a-part`).
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function grantedPopulation(
        array $step,
        GrantedPermission $permission,
        ?BoardPredicate $condition,
    ): PassiveGrant {
        $target = is_array($step['target'] ?? null) ? $step['target'] : [];
        $determiner = $target['determiner'] ?? null;
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach (['zone', 'quantity', 'bindingId'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw self::refuse('granted_permission:target:'.$field);
            }
        }

        if ($determiner === self::SELF) {
            // « *I can be played…* » — la source elle-même, y compris quand elle est encore en
            // MAIN (`PassiveGrant` `#lobjet-peut-etre-en-MAIN`). Une référence qui n'est pas la
            // source désigne quelqu'un d'autre — `all_opponents` sur `Mageseeker Warden`, un
            // JOUEUR que rien ne porte.
            $role = $target['reference']['role'] ?? null;

            // 107.3.b.1 / 190.6.d — « *YOU may hide an additional card here* » (`Bandle Tree`,
            // task-159) : la grammaire nomme le JOUEUR (`controller`), et le droit porte sur la
            // Location de la source ({@see GrantedPermission} `#une-carte-cachee-de-plus`).
            if ($permission === GrantedPermission::HideAdditionalCardHere && $role === 'controller') {
                $role = self::SELF;
            }

            if ($role !== self::SELF) {
                throw self::refuse(
                    'granted_permission:target:self:'.(is_string($role) ? $role : 'none'),
                );
            }

            foreach ($filter as $field => $value) {
                if ($value !== null && $value !== []) {
                    throw self::refuse(
                        'granted_permission:target:self:filter:'.(is_string($field) ? $field : 'shape'),
                    );
                }
            }

            return new PassiveGrant(
                $permission,
                unitsOnly: false,
                friendlyOnly: null,
                atSourceLocation: false,
                excludesSource: false,
                sourceOnly: true,
                condition: $condition,
            );
        }

        if ($determiner !== self::EACH) {
            throw self::refuse('granted_permission:target:'.(is_string($determiner) ? $determiner : 'none'));
        }

        // Les quatre lecteurs de filtre sont ceux d'un accord ami et d'une restriction, partagés
        // plutôt que recopiés (`#jamais-deux-listes`) ; seul le NOM du refus est re-préfixé.
        try {
            self::assertNothingElseIsFiltered($filter);

            return new PassiveGrant(
                $permission,
                unitsOnly: self::unitsOnly($filter),
                friendlyOnly: self::grantedCamp($filter),
                atSourceLocation: self::atSourceLocation($filter),
                excludesSource: self::excludesSource($filter),
                sourceOnly: false,
                condition: $condition,
            );
        } catch (EffectNotCompilable $refusal) {
            throw self::refuse('granted_permission:'.substr($refusal->detail, \strlen(self::PREFIX)));
        }
    }

    /**
     * **740.1.a — le camp visé par un accord**, `null` quand la carte n'en nomme aucun.
     *
     * Les trois réponses sont servies : `Baron Pit` (« *Units can move here from anywhere* »)
     * ouvre sa case aux DEUX camps, et c'est le balayage des deux Boards qui le rend exprimable.
     *
     * Il est écrit à côté de `restrictedCamp()` et non partagé avec lui pour une raison de **nom
     * de refus** : celui-là préfixe déjà `permission:` dans son propre message, et le réemployer
     * ici aurait produit un détail à deux préfixes que la couverture n'aurait pas su lire.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function grantedCamp(array $filter): ?bool
    {
        return match ($filter['controller'] ?? null) {
            null => null,
            self::FRIENDLY => true,
            'enemy' => false,
            default => throw self::refuse(
                'target:each:'.(is_string($filter['controller']) ? $filter['controller'] : 'shape'),
            ),
        };
    }

    /**
     * <a id="une-passive-qui-interdit"></a>
     * **363 / 054.1 — cette passive RETIRE-t-elle un droit ?** — l'aiguillage, sur le modèle
     * d'`EmpoweredAbility::isDependentAbility()`.
     *
     * Une restriction ne s'applique à aucune couche de la 479 : elle ne pèse sur aucune somme et
     * ne descend pas la même population qu'un accord (`PassiveRestriction`
     * `#la-population-nest-pas-celle-dun-accord`). Elle a donc son lecteur, ses refus nommés et
     * son propre résolveur, et l'appelant l'aiguille **avant** de demander des accords — sans
     * quoi `ContinuousGrantShape::grantOf()` la refuserait sous `static:operation:
     * restrict_permission`, un mot qui recouvrait 19 cartes et 13 droits distincts.
     *
     * La question est posée sur le PREMIER pas : une `sequence` qui mêlerait un accord et une
     * restriction n'existe pas au corpus, et l'aiguillage la ferait lire par le mauvais lecteur —
     * le second pas refuse alors par son nom, ce qui est le comportement voulu.
     *
     * @param array<string, mixed> $ability
     */
    public static function isRestriction(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        if (!is_array($modifier)) {
            return false;
        }

        $first = ($modifier['kind'] ?? null) === 'sequence'
            ? (is_array($modifier['steps'] ?? null) ? ($modifier['steps'][0] ?? null) : null)
            : $modifier;

        return is_array($first)
            && (($first['operation'] ?? null) === self::RESTRICT || self::isAnOnlyRestriction($first));
    }

    /**
     * **363 / 054.1 — ce que cette passive INTERDIT, et à qui**, ou un refus qui nomme le droit
     * ou la population qu'elle demanderait d'autre.
     *
     * Les deux mêmes consommateurs que `friendlyGrantsIn()` (`#un-seul-lecteur`) : le compilateur,
     * qui accepte ou refuse la carte, et `RiftboundPrintedCharacteristics`, qui rend les
     * restrictions à {@see PermissionRestrictions} à chaque question. Rien n'est stocké
     * (`PassiveRestriction` `#rien-nest-stocke`).
     *
     * @param array<string, mixed> $ability
     *
     * @return list<PassiveRestriction>
     *
     * @throws EffectNotCompilable
     */
    public static function restrictionsIn(array $ability, PrintedCharacteristics $printed): array
    {
        return self::restrictionsUnder($ability, self::conditionOf($ability['condition'] ?? null, $printed));
    }

    /**
     * <a id="sous-une-condition-donnee"></a>
     * **Les mêmes pas, sous une condition que l'APPELANT a lue** — le corps de `restrictionsIn()`,
     * partagé avec {@see LevelAbility::restrictionsIn()} plutôt que recopié.
     *
     * Ce qui change d'un appelant à l'autre est **d'où vient la condition** : une passive lit son
     * « *While …* » par `conditionOf()` (363), un `[Level N]` lit son seuil d'XP par
     * {@see XpConditionShape} (824.1.b.1) — que `conditionOf()` refuserait sous
     * `static:condition:comparison`, un motif qui dit la forme du nœud et pas le travail. Ce qui ne
     * change pas est **tout le reste**, et c'est `#jamais-deux-listes` : la durée, le droit et la
     * population se lisent une seule fois, donc un `[Level 16] I can't be chosen…` ne peut pas
     * accepter une forme qu'une passive nue refuserait.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<PassiveRestriction>
     *
     * @throws EffectNotCompilable
     */
    public static function restrictionsUnder(array $ability, ?BoardPredicate $condition): array
    {
        $steps = ContinuousGrantShape::stepsOf($ability['modifier'] ?? null, self::PREFIX);

        foreach ($steps as $step) {
            ContinuousGrantShape::assertIsModifier($step, self::PREFIX);
        }

        $restrictions = [];
        foreach ($steps as $step) {
            if ($condition === null && self::restatesTheBuffRule($step)) {
                continue;
            }

            $restrictions[] = self::restrictionOf($step, $condition);
        }

        return $restrictions;
    }

    /**
     * <a id="une-regle-de-construction"></a>
     * **002 / 103.3.b — « *Your deck can have any number of cards named Spiderling* »** (`Spiderling`,
     * task-197) : une règle de CONSTRUCTION que la carte écrit contre la 103.3.b (trois exemplaires d'un
     * nom), et que la 002 lui laisse dire. Elle ne fait rien en partie — le deck est déjà construit
     * quand la partie commence —, donc ce pas n'ajoute AUCUN accord et la carte entre comme une passive
     * sans effet propre, la stance de `[Unique]` (169) et de {@see restatesTheBuffRule()}. La légalité
     * du deck la lit sur le texte imprimé ({@see \App\Plugin\Riftbound\Service\RiftboundDeckLegality}
     * `UNLIMITED_COPIES_MARKER`). La forme est bornée exactement — le droit, aucune condition, une durée
     * permanente — et toute autre garde son refus par son nom.
     *
     * @param array<string, mixed> $step
     */
    private static function isADeckBuildingRule(array $step): bool
    {
        $duration = $step['duration'] ?? null;

        return ($step['permissionId'] ?? null) === self::ANY_NUMBER_OF_COPIES
            && is_array($duration) && ($duration['kind'] ?? null) === 'permanent'
            && ($duration['condition'] ?? null) === null;
    }

    /**
     * <a id="le-rappel-de-la-702-3"></a>
     * **« *A unit may have no more than one buff at a time* » EST la 702.3** (`Buff`, unl-t04,
     * task-179) — le carton-rappel du compteur, mot pour mot :
     *
     * ```
     * 702.3.   There can only be one Buff on a Unit at a time.
     * 702.3.a. If a Buff is added, or instructed to be added, on a Unit that already has a Buff, it
     *          is not placed instead.
     * ```
     *
     * Le moteur l'applique déjà, au seul site de pose ({@see \App\Plugin\Riftbound\Game\Action\Buff}
     * `#plusieurs`, `CardInstance::placeBuff()`), donc ce pas n'ajoute AUCUNE restriction : la
     * carte entre comme une passive sans effet propre, la stance de `[Unique]` (169). La forme est
     * bornée exactement — toute unité, aucune condition, aucune durée — et toute autre population
     * de `multiple_buffs` garde son refus par son nom : celle-là dirait autre chose que la règle.
     *
     * @param array<string, mixed> $step
     */
    private static function restatesTheBuffRule(array $step): bool
    {
        $target = $step['target'] ?? null;
        $filter = is_array($target) ? ($target['filter'] ?? null) : null;
        $duration = $step['duration'] ?? null;

        if (($step['permissionId'] ?? null) !== 'multiple_buffs' || !is_array($filter)
            || !is_array($duration) || ($duration['kind'] ?? null) !== 'permanent'
            || ($duration['condition'] ?? null) !== null || ($target['reference'] ?? null) !== null) {
            return false;
        }

        foreach ($filter as $field => $value) {
            $expected = $field === 'cardTypeIds' ? ['unit'] : null;
            if ($value !== $expected && $value !== [] && $value !== null) {
                return false;
            }
        }

        return ($filter['cardTypeIds'] ?? null) === ['unit'];
    }

    /**
     * **Un pas de restriction** — sa DURÉE, son droit, puis sa population.
     *
     * L'ordre suit `#lordre-des-refus` : une durée qu'une passive ne peut pas porter (363), puis
     * le **droit** — la ligne qui dit quel chantier ouvrirait la carte, donc celle qui doit parler
     * avant une population mal formée —, puis qui est visé.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function restrictionOf(array $step, ?BoardPredicate $condition): PassiveRestriction
    {
        // 363 — une passive n'a pas de durée, elle a une condition. La même lecture que
        // `ContinuousGrantShape::grantOf()` fait pour un accord, et pour le même motif : une durée
        // ignorée ferait expirer à la 317.2.c une interdiction que rien n'a posée.
        $duration = $step['duration'] ?? null;
        $durationKind = is_array($duration) ? ($duration['kind'] ?? null) : null;
        $id = $step['permissionId'] ?? null;
        // 115.1.c (task-171) — « *until their third turn* » n'est pas une durée mais une borne sur
        // la population (`PassiveRestriction` `#jusqua-son-tour`), lue pour le seul droit du corpus
        // qui l'écrit ; toute autre durée garde son refus.
        // 366.1 (task-194) — « *I can't be played on your first, second, or third turns* » : la même borne,
        // lue pour le droit d'être jouée (`PassivePermission` `#etre-jouee`).
        $untilOwnTurn = $durationKind === 'until_turn'
            && in_array($id, [PassivePermission::ScoreHere->value, PassivePermission::BePlayed->value], true)
            && is_int($duration['ordinal'] ?? null) && $duration['ordinal'] > 1 && ($duration['condition'] ?? null) === null
            ? $duration['ordinal']
            : null;

        if ($untilOwnTurn === null && ($durationKind !== 'permanent' || ($duration['condition'] ?? null) !== null)) {
            throw self::refuse('permission:duration:'.(is_string($durationKind) ? $durationKind : 'none'));
        }

        $permission = self::isAnOnlyRestriction($step)
            ? PassivePermission::PlayUnitsOnlyToBase
            : (is_string($id) ? PassivePermission::tryFrom($id) : null);

        // Les sept droits que le corpus écrit sans lecteur gardent leur refus SOUS LEUR NOM
        // ({@see PassivePermission} `#ce-quun-lecteur-promet`) : c'est la ligne de backlog qui dit
        // quel site du moteur il faudrait écrire, et jamais un mot qui les recouvre tous.
        if ($permission === null) {
            throw self::refuse('permission:'.(is_string($id) ? $id : 'none'));
        }

        // 002 — un droit lu sur une carte encore en MAIN ne peut porter aucune condition : un
        // `BoardPredicate` s'évalue sur une source du Board, et une carte en main n'en est pas une
        // ({@see PassivePermission} `#lue-depuis-la-main`). Zéro occupant au corpus.
        if ($permission->readFromHand() && $condition !== null) {
            throw self::refuse('permission:'.$permission->value.':condition');
        }

        $restriction = self::restrictedPopulation($step, $permission, $condition);

        if ($untilOwnTurn === null) {
            return $restriction;
        }

        return new PassiveRestriction(
            $restriction->permission,
            $restriction->unitsOnly,
            $restriction->friendlyOnly,
            $restriction->atSourceLocation,
            $restriction->excludesSource,
            $restriction->sourceOnly,
            $restriction->condition,
            untilOwnTurn: $untilOwnTurn,
        );
    }

    /**
     * **740.1.a — QUI la restriction vise**, dans les deux camps.
     *
     * Deux portées, et ce sont celles que le corpus écrit : la source elle-même
     * (« *I can't be chosen…* ») et une population d'objets (« *Units can't move to base* »,
     * « *Enemy units here…* »). Le camp est une **donnée** ici et non une propriété de la collecte
     * — c'est toute la différence avec un accord (`PassiveRestriction`
     * `#la-population-nest-pas-celle-dun-accord`).
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function restrictedPopulation(
        array $step,
        PassivePermission $permission,
        ?BoardPredicate $condition,
    ): PassiveRestriction {
        $target = is_array($step['target'] ?? null) ? $step['target'] : [];
        $determiner = $target['determiner'] ?? null;
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach (['zone', 'quantity', 'bindingId'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw self::refuse('permission:target:'.$field);
            }
        }

        if ($permission === PassivePermission::PlayUnitsOnlyToBase) {
            return self::onlyToBase($target, $filter, $condition);
        }

        if ($permission === PassivePermission::ScorePoints) {
            return self::opponentsCannotScore($target, $filter, $condition);
        }

        // 054.1 / 762 (task-204) — « *opponents can't play spells with that name* » : le même siège que
        // `ScorePoints`, et le filtre du NOM nommé exigé (`PassivePermission` `#jouer-le-sort-nomme`).
        if ($permission === PassivePermission::PlayNamedSpells) {
            if (($step['permissionFilter'] ?? null) !== ['hasNamedCard' => true]) {
                throw self::refuse('permission:'.PassivePermission::PlayNamedSpells->value.':unnamed');
            }

            return self::opponentsCannotScore($target, $filter, $condition, PassivePermission::PlayNamedSpells);
        }

        if ($permission === PassivePermission::ScoreHere) {
            return self::playersCannotScoreHere($target, $filter, $condition);
        }

        // 426.1 / 054.1 (task-207) — « *Your spells and abilities can't be countered* » : des ITEMS de la Chain
        // (`PassivePermission` `#ne-pas-etre-contre`).
        if ($permission === PassivePermission::BeCountered) {
            return self::itemsThatCannotBeCountered($target, $filter, $condition);
        }

        if ($determiner === self::SELF) {
            // Un `determiner: self` dont la référence n'est pas la source désigne quelqu'un
            // d'autre — `all_opponents` sur `Tianna Crownguard`, un JOUEUR que rien ne porte
            // (aucun objet de ce moteur ne tient un droit retiré à un siège).
            $role = $target['reference']['role'] ?? null;
            if ($role !== self::SELF) {
                throw self::refuse('permission:target:self:'.(is_string($role) ? $role : 'none'));
            }

            foreach ($filter as $field => $value) {
                if ($value !== null && $value !== []) {
                    throw self::refuse('permission:target:self:filter:'.(is_string($field) ? $field : 'shape'));
                }
            }

            return new PassiveRestriction(
                $permission,
                unitsOnly: false,
                friendlyOnly: null,
                atSourceLocation: $permission->impliesSourceLocation(),
                excludesSource: false,
                sourceOnly: true,
                condition: $condition,
            );
        }

        if ($determiner !== self::EACH) {
            throw self::refuse('permission:target:'.(is_string($determiner) ? $determiner : 'none'));
        }

        // 416 — « *spells and abilities can't ready enemy units and gear* » (`Mageseeker Warden`,
        // task-148) : une POPULATION de `be_readied`, que le Readying ne lit QUE sous un effet
        // ({@see PassivePermission} `#seulement-sur-soi`). « *units and gear* » est la seule paire
        // de types lue, et seulement ici : un Readying vise aussi des runes (416.1), qu'elle écarte.
        $types = [];

        if ($permission === PassivePermission::BeReadied && self::isUnitsAndGear($filter)) {
            $types = [self::UNIT, 'gear'];
            unset($filter['cardTypeIds']);
        }

        // Les quatre lecteurs de filtre sont ceux d'un ACCORD, partagés plutôt que recopiés
        // (`#jamais-deux-listes`) : « *units* », « *Other* », « *here* » et le refus d'un champ non
        // lu disent la même chose des deux côtés. Ce qui doit différer est le NOM du refus — la
        // couverture doit pouvoir compter séparément ce qu'un accord et ce qu'une interdiction
        // demandent —, donc le détail est **re-préfixé** ici plutôt que dupliqué là-bas.
        try {
            // 355.9.b / 710 — « *…with less Might than me* » (`Alpha Wildclaw`, `Vilemaw`). Lue
            // AVANT le contrôle des champs non lus, qui refuserait `statComparisons` : c'est la
            // discipline de `targetTypes()`, ce qui est CONSOMMÉ ailleurs n'est pas refusé ici.
            $mightBound = MightBoundShape::read($filter);

            $consumed = $mightBound === null ? [] : ['statComparisons'];

            // 811.5 / `PassivePermission` `#revealed-here` — « *[Hidden] cards* » : seul un
            // `[Hidden]` peut être caché, donc sur ce droit le filtre ne restreint rien de plus que
            // la Facedown Zone elle-même. Ailleurs il garde son refus sous son nom.
            if ($permission === PassivePermission::RevealedHere && ($filter['hasKeywordIds'] ?? null) === ['hidden']) {
                $consumed[] = 'hasKeywordIds';
            }

            self::assertNothingElseIsFiltered($filter, $consumed);

            return new PassiveRestriction(
                $permission,
                unitsOnly: self::unitsOnly($filter),
                friendlyOnly: self::restrictedCamp($filter),
                atSourceLocation: self::atSourceLocation($filter) || $permission->impliesSourceLocation(),
                excludesSource: self::excludesSource($filter),
                sourceOnly: false,
                condition: $condition,
                mightBound: $mightBound,
                cardTypes: $types,
            );
        } catch (UnreadableMightBound $refusal) {
            throw self::refuse('permission:target:filter:'.$refusal->detail);
        } catch (EffectNotCompilable $refusal) {
            throw self::refuse('permission:'.substr($refusal->detail, \strlen(self::PREFIX)));
        }
    }

    /**
     * <a id="ne-pas-etre-contre"></a>
     * **426.1 / 740.1.a — « *Your spells and abilities can't be countered* »** (`Mel, Newly Awakened`, task-207) :
     * la population est celle des ITEMS de la Chain que le contrôleur de la source contrôle — « *Spell* » et
     * « *ability* » désignent des objets de la Chain (355.9.a.2). La seule forme lue est celle que la grammaire
     * écrit : `each`, `cardTypeIds: [spell]`, `controller: friendly`, et `includesAbilities` dit si les capacités
     * en sont. Tout autre champ, camp ou type refuse par son nom.
     *
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function itemsThatCannotBeCountered(array $target, array $filter, ?BoardPredicate $condition): PassiveRestriction
    {
        $prefix = 'permission:'.PassivePermission::BeCountered->value.':';

        if (($target['determiner'] ?? null) !== self::EACH || ($target['reference'] ?? null) !== null) {
            throw self::refuse($prefix.'target');
        }

        if (($filter['cardTypeIds'] ?? null) !== ['spell'] || ($filter['controller'] ?? null) !== self::FRIENDLY) {
            throw self::refuse($prefix.'population');
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'controller', 'includesAbilities'], true) && $value !== null && $value !== []) {
                throw self::refuse($prefix.'filter:'.$field);
            }
        }

        return new PassiveRestriction(
            PassivePermission::BeCountered,
            unitsOnly: false,
            friendlyOnly: true,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: false,
            condition: $condition,
            cardTypes: ['spell'],
            includesAbilities: ($filter['includesAbilities'] ?? null) === true,
        );
    }

    /**
     * **« *opponents can only play units to their base* »** — la restriction vise les UNITÉS que
     * les ADVERSAIRES du contrôleur de la source jouent (`#un-only-range-en-accord`).
     *
     * La grammaire écrit le camp sur la référence d'un JOUEUR (`determiner: self`,
     * `reference.role: all_opponents`) ; c'est la seule forme lue, et tout autre rôle ou filtre
     * refuse par son nom. Le camp est relatif au SIÈGE qui joue (740.1.a), la stance de
     * {@see PermissionRestrictions} `#une-carte-en-main` pour « *Units can't be played here* ».
     *
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function onlyToBase(array $target, array $filter, ?BoardPredicate $condition): PassiveRestriction
    {
        $role = is_array($target['reference'] ?? null) ? ($target['reference']['role'] ?? null) : null;

        if (($target['determiner'] ?? null) !== self::SELF || $role !== 'all_opponents') {
            throw self::refuse('permission:'.PassivePermission::PlayUnitsOnlyToBase->value.':target:'
                .(is_string($role) ? $role : 'shape'));
        }

        foreach ($filter as $field => $value) {
            if ($value !== null && $value !== []) {
                throw self::refuse('permission:'.PassivePermission::PlayUnitsOnlyToBase->value.':target:filter:'
                    .$field);
            }
        }

        return new PassiveRestriction(
            PassivePermission::PlayUnitsOnlyToBase,
            unitsOnly: true,
            friendlyOnly: false,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: false,
            condition: $condition,
        );
    }

    /**
     * **470 / 740.1.a — « *opponents can't score points* »** ({@see PassivePermission}
     * `#ne-pas-marquer`) : la restriction vise les ADVERSAIRES du contrôleur de la source. La
     * grammaire écrit le camp sur la référence d'un JOUEUR, comme pour `#un-only-range-en-accord` ;
     * c'est la seule forme lue, tout autre rôle ou filtre refuse par son nom.
     *
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function opponentsCannotScore(
        array $target,
        array $filter,
        ?BoardPredicate $condition,
        PassivePermission $permission = PassivePermission::ScorePoints,
    ): PassiveRestriction {
        $role = is_array($target['reference'] ?? null) ? ($target['reference']['role'] ?? null) : null;
        $prefix = 'permission:'.$permission->value.':target:';

        if (($target['determiner'] ?? null) !== self::SELF || $role !== 'all_opponents') {
            throw self::refuse($prefix.(is_string($role) ? $role : 'shape'));
        }

        foreach ($filter as $field => $value) {
            if ($value !== null && $value !== []) {
                throw self::refuse($prefix.'filter:'.$field);
            }
        }

        return new PassiveRestriction(
            $permission,
            unitsOnly: false,
            friendlyOnly: false,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: false,
            condition: $condition,
        );
    }

    /**
     * **470 / 472 — « *Players can't score here* »** ({@see PassivePermission} `#ne-pas-marquer-ici`,
     * task-171) : CHAQUE joueur (`each` + `each_player`), aucun camp — la 190.6.b ne dit rien d'une
     * interdiction qui n'instruit personne, donc elle vaut aussi sur un lieu non contrôlé. Tout
     * autre rôle ou filtre refuse par son nom.
     *
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function playersCannotScoreHere(array $target, array $filter, ?BoardPredicate $condition): PassiveRestriction
    {
        $role = is_array($target['reference'] ?? null) ? ($target['reference']['role'] ?? null) : null;
        $prefix = 'permission:'.PassivePermission::ScoreHere->value.':target:';

        if (($target['determiner'] ?? null) !== self::EACH || $role !== 'each_player') {
            throw self::refuse($prefix.(is_string($role) ? $role : 'shape'));
        }

        foreach ($filter as $field => $value) {
            if ($value !== null && $value !== []) {
                throw self::refuse($prefix.'filter:'.$field);
            }
        }

        return new PassiveRestriction(
            PassivePermission::ScoreHere,
            unitsOnly: false,
            friendlyOnly: null,
            atSourceLocation: true,
            excludesSource: false,
            sourceOnly: false,
            condition: $condition,
        );
    }

    /**
     * « *units and gear* » — les deux classifications, dans n'importe quel ordre, et rien d'autre.
     *
     * @param array<string, mixed> $filter
     */
    private static function isUnitsAndGear(array $filter): bool
    {
        $types = is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];
        sort($types);

        return $types === ['gear', self::UNIT];
    }

    /**
     * **740.1.a — le camp visé**, `null` quand la carte n'en nomme aucun.
     *
     * Les trois réponses sont servies, à la différence d'un accord qui n'en sert qu'une : « *Units
     * can't move to base* » (`Minotaur Reckoner`) interdit aux DEUX camps, et c'est le balayage
     * des deux Boards qui le rend exprimable.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function restrictedCamp(array $filter): ?bool
    {
        return match ($filter['controller'] ?? null) {
            null => null,
            self::FRIENDLY => true,
            'enemy' => false,
            default => throw self::refuse(
                'permission:target:each:'.(is_string($filter['controller']) ? $filter['controller'] : 'shape'),
            ),
        };
    }

    /**
     * <a id="la-condition-est-lue"></a>
     * **363 — le « *While …* » de la capacité**, ou un refus qui nomme ce qu'il demanderait.
     *
     * ⚖️ **n°1 de la task-84 (option A), et il RENVERSE le ⚖️ n°1 de la task-43** : la condition
     * était refusée en bloc parce qu'aucune ne compilait, ce qui était vrai le jour où elle a été
     * écrite. Deux lecteurs partagés répondent maintenant — {@see ExistenceConditionShape} pour
     * « que contient le Board » et {@see SourceConditionShape} pour « où suis-je » —, et une
     * passive conditionnelle est **exactement** le régime de `[Level N]` : la condition est relue
     * à chaque calcul de Might, jamais posée en `ActiveEffect` (824.1.c,
     * `LayersResolver` `#sept-sources`).
     *
     * **Ce qui reste refusé garde son nom**, et deux familles méritent d'être dites :
     *
     * - `condition:comparison:*` — une comparaison qui lit une **Might** (« *if your other units
     *   have total Might 5 or more* ») ne peut PAS être évaluée ici. `friendlyGrants()` est appelée
     *   *pendant* le calcul d'une Might, et demander une Might résolue à ce moment relancerait le
     *   point fixe de la 478 sur lui-même (`LayersResolver` `#chaque-ami` : « *elle ne demande
     *   AUCUNE Might résolue* »). C'est une borne de **règle**, pas un manque de lecteur ;
     * - `condition:named:*` hors des trois noms de source — `is_buffed` (704), `is_attached` (718)
     *   sont des états d'objet qu'aucun de ces deux lecteurs ne porte. « *While I'm [Mighty]* » (708)
     *   n'arrive pas ici : il lit la Might que le point fixe calcule et se pose sur l'accord
     *   ({@see FriendlyGrant} `#tant-que-je-suis-mighty`, task-158).
     *
     * @param mixed $condition le nœud brut de l'artefact — `null`, un tableau, ou une forme que
     *                         `conditionName()` nommera pour le refus
     *
     * @throws EffectNotCompilable
     */
    private static function conditionOf(
        mixed $condition,
        PrintedCharacteristics $printed,
        ?string $binding = null,
    ): ?BoardPredicate {
        if ($condition === null) {
            return null;
        }

        /** @var array<string, mixed>|null $node */
        $node = is_array($condition) ? $condition : null;

        // <a id="unless-est-une-negation"></a>
        // « *unless X* » est « *while NOT X* » (ADR 0052) : la grammaire l'écrit `logical: not`
        // depuis la tranche 1 de la task-89, et ce qu'il enveloppe est une condition comme une
        // autre — donc la négation se lit ICI, par récursion, plutôt que dans chacun des lecteurs
        // partagés. Un `and` ou un `or` de plateau n'a **aucun occupant** sur cette famille et
        // garde son refus nommé (`condition:logical:and`) : l'écrire serait un chemin qu'aucune
        // carte n'exerce.
        if ($node !== null && ($node['kind'] ?? null) === 'logical') {
            return self::logicalConditionOf($node, $printed, $binding);
        }

        // <a id="la-designation-dun-objet-lie"></a>
        // 466.2.c.3 / 323.2 — « *While **a friendly unit** defends alone* » : la condition nommée
        // porte sur l'objet que le modificateur vise, pas sur la source, donc
        // {@see SourceConditionShape} ne peut pas la lire (elle exige `of.reference.role: self`).
        // Le prédicat, lui, est le MÊME — {@see SubjectHasState} reçoit son sujet en argument
        // (`BoardPredicate` `#le-sujet`), et c'est {@see LayersResolver} qui décide lequel.
        if ($binding !== null && self::declaresTheBoundSubject($node, $binding)) {
            return self::boundStateOf($node ?? [], $binding);
        }

        // 740.2.a — « *alone* » est une existence NIÉE, que ni {@see ExistenceConditionShape}
        // (qui refuse `negated`) ni {@see SourceConditionShape} ne lisent (`#alone`).
        if (self::looksAlone($node, $binding)) {
            return self::aloneOrRefuse($node ?? [], $printed);
        }

        // 442.1.c.1 (task-200) — « *While I'm [Empowered] three times* » (`Kayle, Justified`) : le
        // COMPTE d'Empower de la source ({@see SourceEmpowermentsAre}), qu'aucune couche ne calcule.
        $empowerments = self::empowermentsConditionOf($node);

        if ($empowerments !== null) {
            return $empowerments;
        }

        // 190.6.a / 190.6.d (task-171) — « *While you control this battlefield* » (`Forge of the
        // Fluft`) : {@see ControlledBattlefieldShape} `#while-you-control-this-battlefield`.
        if (ControlledBattlefieldShape::reads($node)) {
            return ControlledBattlefieldShape::read();
        }

        try {
            if (ExistenceConditionShape::reads($node)) {
                return ExistenceConditionShape::read($node ?? [], $printed);
            }

            // 383.1.b (task-144) — « *If you've discarded a card this turn* » (`Raging Soul`) et
            // la condition d'un `[Legion]` (812.1.c) : le REGISTRE du tour du contrôleur. Aucune
            // Might n'y est lue, donc la borne de la 478 ne la concerne pas
            // ({@see TurnHistoryConditionShape} `#deux-appelants`).
            if (TurnHistoryConditionShape::reads($node)) {
                return TurnHistoryConditionShape::read($node ?? []);
            }

            if (SourceConditionShape::reads($node)) {
                try {
                    return SourceConditionShape::read($node ?? []);
                } catch (UnreadableExistence $refusal) {
                    // 359.3.f.1 — le lecteur partagé refuse une PORTÉE sous le mot nu `subject`,
                    // qui ne dit pas ce qu'il faudrait écrire. Ici on sait quelle condition le
                    // porte : « *If a combat where **you** are the attacker…* » (`Symbol of the
                    // Solari`) pose la 466.2.c sur un JOUEUR, là où {@see TargetState} lit la
                    // désignation d'un OBJET. Le nom du backlog doit dire laquelle des deux manque.
                    throw self::refuse($refusal->detail === 'subject'
                        ? 'condition:'.self::conditionName($node).':subject'
                        : 'condition:'.$refusal->detail);
                }
            }

            // <a id="la-ressource-depensee"></a>
            // 445.1 (task-131) — « *if you've spent [4] or more to play a spell this turn* ». La
            // porte est ÉTROITE et {@see ComparisonConditionShape} `#la-porte-etroite` dit
            // pourquoi : une passive est évaluée pendant le calcul d'une Might (478), donc elle
            // n'a le droit de lire que ce qui ne demande aucune Might — le registre du tour, et
            // rien d'autre de cette famille.
            if (ComparisonConditionShape::readsResourceSpent($node)) {
                return ComparisonConditionShape::read($node ?? [], $printed, null);
            }
        } catch (UnreadableExistence $refusal) {
            throw self::refuse('condition:'.$refusal->detail);
        }

        throw self::refuse('condition:'.self::conditionName($condition));
    }

    /**
     * <a id="le-compte-dempower"></a>
     * **442.1.c.1 — le compte d'Empower de la source comparé à un nombre imprimé** (task-200),
     * `null` pour toute autre forme : le reste de `conditionOf()` la lit ou la refuse par son nom.
     *
     * @param array<string, mixed>|null $node
     */
    private static function empowermentsConditionOf(?array $node): ?BoardPredicate
    {
        $left = is_array($node['left'] ?? null) ? $node['left'] : [];
        $right = is_array($node['right'] ?? null) ? $node['right'] : [];
        $operator = StatComparison::tryFrom((string) ($node['operator'] ?? ''));

        if (($node['kind'] ?? null) !== 'comparison' || ($left['kind'] ?? null) !== 'stat_ref'
            || ($left['stat'] ?? null) !== 'empowered' || ($left['of']['reference']['role'] ?? null) !== 'self'
            || ($left['aggregation'] ?? null) !== null || $operator === null
            || ($right['kind'] ?? null) !== 'constant' || !is_int($right['amount'] ?? null)
        ) {
            return null;
        }

        return new SourceEmpowermentsAre($operator, $right['amount']);
    }

    /**
     * <a id="alone"></a>
     * **740.2.a — « *… alone* » : une existence NIÉE d'autre unité amie à la même Location.**
     *
     * ```
     * 740.2.a. A unit is alone when there are no other friendly units at the same location.
     * ```
     *
     * La grammaire l'écrit en `existence` niée dont l'`excludes` désigne le SUJET — la source
     * (« *While I'm … alone* ») ou l'objet lié (« *While a friendly unit … alone* ») —, et
     * {@see UnitIsAlone} fait exactement ce compte à partir de ce sujet. La reconnaissance est donc
     * une comparaison de formes et jamais une lecture de population : tout ce que ce prédicat sait
     * lire est déjà dans son propre corps.
     *
     * **Elle est lue en DEUX temps** : `looksAlone()` reconnaît la forme — une existence niée
     * d'unités dont l'`excludes` désigne le sujet —, puis `aloneOrRefuse()` vérifie ce que le
     * prédicat sait réellement compter et refuse **par son nom** le reste. Une existence niée qui
     * n'est pas du tout celle-là garde le refus de sa famille (`condition:existence`), le contrat
     * de `reads()` partout dans ce dossier.
     *
     * @param array<string, mixed>|null $node
     */
    private static function looksAlone(?array $node, ?string $binding): bool
    {
        if (!is_array($node) || ($node['kind'] ?? null) !== 'existence' || ($node['negated'] ?? null) !== true) {
            return false;
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        // 740.2.a compte des UNITÉS, une par une : un type autre, une zone ou un `at_least`
        // décriraient une population que ce prédicat ne sait pas compter.
        if (($target['determiner'] ?? null) !== self::EACH
            || ($target['zone'] ?? null) !== null
            || ($filter['cardTypeIds'] ?? null) !== [self::UNIT]
        ) {
            return false;
        }

        return self::refersToTheSubject($filter['excludes'] ?? null, $binding);
    }

    /**
     * **740.2.a — le compte, ou le NOM de ce qui manque** (`#alone`).
     *
     * Le camp est le seul champ qui décide ici, et c'est une borne de **collecte** et non de
     * lecture : {@see UnitIsAlone} compte les unités du siège qu'on lui passe, donc un
     * `controller: null` (« *no other friendly units* » relatif à l'unité VISÉE, ce que
     * `Forbidding Waste` écrit avec un `controllerRef`) demanderait de dire de quel siège
     * relativement à quoi — la question que `#la-population-dune-liaison` nomme déjà.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function aloneOrRefuse(array $node, PrintedCharacteristics $printed): UnitIsAlone
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        // 740.2.a (task-187) — « *no other friendly units* » relatif à l'unité LIÉE : la grammaire écrit
        // `controllerRef: {role: controller_of_binding}` sur le sujet (`Forbidding Waste`, toute unité
        // ici), et le compte se fait au siège qui la contrôle ({@see UnitIsAlone} `#ami-du-sujet`).
        $subjectsSide = ($filter['controller'] ?? null) === null
            && is_array($filter['controllerRef'] ?? null)
            && ($filter['controllerRef']['role'] ?? null) === 'controller_of_binding'
            && ($filter['controllerRef']['targetBindingId'] ?? null) === ($filter['excludes']['targetBindingId'] ?? false);

        if ($subjectsSide) {
            unset($filter['controllerRef']);
        } elseif (($filter['controller'] ?? null) !== self::FRIENDLY) {
            throw self::refuse('condition:alone:controller:'
                .(is_string($filter['controller'] ?? null) ? $filter['controller'] : 'any'));
        }

        foreach (['tags', 'lacksTags', 'namedConditions', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons', 'controllerRef'] as $f) {
            if (($filter[$f] ?? []) !== [] && ($filter[$f] ?? null) !== null) {
                throw self::refuse('condition:alone:filter:'.$f);
            }
        }

        return new UnitIsAlone($printed, $subjectsSide);
    }

    /**
     * **Ce renvoi désigne-t-il le SUJET de la condition ?** — la source quand rien n'est lié,
     * l'objet lié sinon (`#le-sujet-de-la-condition`).
     */
    private static function refersToTheSubject(mixed $reference, ?string $binding): bool
    {
        if (!is_array($reference)) {
            return false;
        }

        if ($binding === null) {
            return ($reference['role'] ?? null) === self::SELF;
        }

        return ($reference['role'] ?? null) === self::TARGET_BINDING
            && ($reference['targetBindingId'] ?? null) === $binding;
    }

    /**
     * Ce nœud nommé DÉCLARE-t-il la liaison que le modificateur vise (`#la-designation-dun-objet-lie`) ?
     *
     * @param array<string, mixed>|null $node
     */
    private static function declaresTheBoundSubject(?array $node, string $binding): bool
    {
        return is_array($node)
            && ($node['kind'] ?? null) === 'named'
            && is_array($node['of'] ?? null)
            && ($node['of']['bindingId'] ?? null) === $binding;
    }

    /**
     * **466.2.c.3 / 323.2 — l'ÉTAT que l'objet lié doit porter**, ou un refus qui le nomme.
     *
     * Le dictionnaire est {@see TargetState}, consulté et jamais recopié — la stance de
     * {@see SourceConditionShape} `#letat-est-le-quatrieme` —, et **aucun des sept états ne lit une
     * Might** : les interroger depuis une passive ne relance donc pas le point fixe de la 478.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function boundStateOf(array $node, string $binding): SubjectHasState
    {
        $named = $node['conditionId'] ?? null;
        $state = is_string($named) ? TargetState::tryFrom($named) : null;

        if ($state === null) {
            throw self::refuse('condition:named:'.(is_string($named) ? $named : 'none').':binding');
        }

        // La DÉCLARATION de la liaison est celle qui décrit la population (`targetOf()` la relit) ;
        // une seconde occurrence du même `bindingId` avec un autre déterminant décrirait deux
        // populations sous un même nom.
        if ((($node['of'] ?? [])['determiner'] ?? null) !== 'a') {
            throw self::refuse('condition:named:'.$state->value.':binding:determiner');
        }

        unset($binding);

        return new SubjectHasState($state);
    }

    /**
     * <a id="une-composition-nest-pas-un-predicat"></a>
     * **La COMPOSITION de conditions** — `not` (« *unless X* », ADR 0052), `and` et `or`
     * (task-131, ⚖️ n°2 option A).
     *
     * Ce n'est PAS un chemin de plus : ce que chaque membre enveloppe repasse par `conditionOf()`,
     * donc les lecteurs partagés de la task-84 répondent sans savoir qu'on les compose, et
     * {@see AllOf} / {@see AnyOf} ne lisent aucun plateau (`AllOf` `#pas-un-predicat-de-plus`).
     *
     * « *While I'm attacking **or** defending alone* » (`Wielder of Water`, ogn-055-298) est
     * l'exemple que la 364.3.a cite mot pour mot, et il porte les deux opérateurs d'un coup — un
     * `and` dont le premier membre est un `or`.
     *
     * **Une branche illisible refuse la composition entière SOUS SON PROPRE NOM** : ce qui manque à
     * un « et » est ce qui manque à l'une de ses moitiés, et un refus `condition:logical:and`
     * enverrait chercher un travail qui n'existe pas.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function logicalConditionOf(
        array $node,
        PrintedCharacteristics $printed,
        ?string $binding,
    ): BoardPredicate {
        $op = $node['op'] ?? null;
        $members = is_array($node['conditions'] ?? null) ? $node['conditions'] : [];

        if (!in_array($op, ['not', 'and', 'or'], true) || $members === []) {
            throw self::refuse('condition:logical:'.(is_string($op) ? $op : 'shape'));
        }

        if ($op === 'not' && count($members) !== 1) {
            // « *ni l'un ni l'autre* » et « *pas les deux* » sont deux lectures d'un `not` à
            // plusieurs membres, et aucune règle ne tranche : zéro occupant, refusé par son nom.
            throw self::refuse('condition:logical:not:arity');
        }

        $read = [];

        foreach ($members as $member) {
            // Chaque branche refuse SOUS SON PROPRE NOM (⚖️ n°2 de la task-131) : ce qui manque à
            // une conjonction est ce qui manque à l'une de ses moitiés, et le compter sous « and »
            // enverrait chercher le mauvais travail.
            $inner = self::conditionOf($member, $printed, $binding);

            // Une composition ne peut pas envelopper « rien » : `conditionOf(null)` rend `null`, et
            // un `not(null)` serait une restriction qui ne s'applique jamais — l'inverse silencieux
            // de ce que la carte écrit.
            $read[] = $inner ?? throw self::refuse('condition:logical:'.$op.':empty');
        }

        return match ($op) {
            'not' => new Not($read[0]),
            // {@see AllOf} / {@see AnyOf} COMPOSENT, elles ne lisent aucun plateau : le
            // dictionnaire fermé des prédicats ne gagne donc pas une entrée (`AllOf`
            // `#pas-un-predicat-de-plus`).
            'and' => new AllOf($read),
            default => new AnyOf($read),
        };
    }

    /**
     * **740.1.a / 359.3.f.1 — QUI cette passive vise**, réduit aux trois prédicats de
     * `FriendlyGrant`.
     *
     * ~~Un `assertIsArithmetic()` refusait ici tout `operation: grant_keyword` avant d'atteindre
     * cette méthode~~ — LEVÉ à la tranche 3 (`#operation-ouverte`). Un mot-clef accordé n'est pas
     * qu'une Might : `[Ganking]` (810) est une permission de Move que `KeywordsResolver` lit
     * ailleurs, `[Tank]` (815) change l'assignation des dégâts et non le Might
     * (`MightKeyword` `#tank`), et le point fixe de la 478 devient observable dès qu'une couche
     * Ability dépend d'une Arithmetic — les trois sont mesurés à `#operation-ouverte`.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function targetOf(
        array $step,
        ContinuousGrant $grant,
        ?BoardPredicate $condition,
        ?string $binding = null,
        mixed $conditionNode = null,
    ): FriendlyGrant {
        $target = is_array($step['target'] ?? null) ? $step['target'] : [];
        $determiner = $target['determiner'] ?? null;

        // `#le-sujet-de-la-condition` — le modificateur vise l'objet que la condition DÉCRIT, donc
        // sa population se lit sur la déclaration de la liaison et non sur ce `target`, qui n'est
        // qu'un renvoi.
        if ($binding !== null) {
            return self::boundGrant($grant, $condition, $conditionNode, $binding);
        }

        // <a id="self-sous-condition"></a>
        // « *While you have another unit here, I have +1 [M]* » — la portée `self` n'entre QUE
        // sous une condition lue (⚖️ n°1 de la task-84, `#pas-la-portee-self` pour le motif). Sans
        // elle, les trois mesures de la task-43 tiennent toujours : un montant dérivé que la
        // 480-481 refuserait, ou un « *while* » perdu par la grammaire qu'on appliquerait en
        // permanence — c'est-à-dire PLUS que la carte.
        // <a id="self-avec-un-montant-compte"></a>
        // **479.4 (task-101)** — la portée `self` s'ouvre AUSSI quand le montant est un COMPTE
        // (« *I have +1 [M] for each friendly gear* »), et c'est le motif de `#pas-la-portee-self`
        // lu à l'endroit : ce paragraphe refusait treize nœuds sur quatorze **parce que leur
        // montant était dérivé**, pas parce que la portée posait un problème. Le montant étant
        // désormais lu, le refus n'a plus d'objet pour eux — et il reste entier pour le
        // quatorzième, `Crimson Pigeons`, dont le montant est une CONSTANTE et dont le « *while* »
        // a été perdu par la grammaire.
        if ($determiner === self::SELF && ($condition !== null || $grant->isDerived())) {
            return self::sourceOnlyGrant($target, $grant, $condition);
        }

        // « *Other friendly units* » — la portée de cette tranche. `self` sans condition est refusé
        // pour un motif qui n'est pas une limite de moteur (`#pas-la-portee-self`), et tout autre
        // déterminant (`a`, `up_to`…) demanderait un choix, ce qu'une passive ne fait pas (363).
        if ($determiner !== self::EACH) {
            throw self::refuse('target:'.(is_string($determiner) ? $determiner : 'none'));
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $controller = $filter['controller'] ?? null;

        // 740.1.a — « *friendly* » balaie le Board du CONTRÔLEUR de l'objet visé (`LayersResolver`
        // `#chaque-ami`), « *enemy* » l'AUTRE Board depuis la task-148 (`FriendlyGrant`
        // `#un-camp-ennemi`, `Leona, Zealot`). `null` veut dire « les deux sièges » depuis la
        // task-159 (`FriendlyGrant` `#les-deux-camps`, `Trifarian War Camp`) : la collecte balaie
        // désormais le carton d'un Battlefield (`LayersResolver` `#le-carton-du-lieu`).
        if ($controller !== null && $controller !== self::FRIENDLY && $controller !== self::ENEMY) {
            throw self::refuse('target:each:'.(is_string($controller) ? $controller : 'shape'));
        }

        // 355.9 — une zone, une référence ou une quantité sur le `target` d'une passive dirait
        // qu'elle DÉSIGNE, or la 363 la fait s'appliquer sans que personne choisisse.
        foreach (['zone', 'reference', 'quantity', 'bindingId'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw self::refuse('target:'.$field);
            }
        }

        // `tags` est lu ICI et par personne d'autre : `grantedPopulation()` et
        // `restrictedPopulation()` appellent la même garde SANS ce champ, donc une permission
        // accordée ou retirée à une famille de tags garde son refus (`#le-filtre`).
        self::assertNothingElseIsFiltered($filter, [self::TAGS, self::KEYWORDS, self::SUPER_TYPES]);

        $tags = self::populationTags($filter);

        // 133.4.a.2 (task-211) — « *Your gear have [Deflect]* » (`FriendlyGrant` `#les-gear`) : la population de
        // gear n'accorde qu'un mot-clef (479.3), un gear n'ayant pas de Might (141.1) ; le type est retiré du
        // filtre avant le lecteur de « *units* », qui le refuserait par son nom.
        $gearOnly = ($filter['cardTypeIds'] ?? null) === ['gear'];

        if ($gearOnly && $grant->layer !== EffectLayer::Ability) {
            throw self::refuse('target:filter:cardTypeIds:gear:'.$grant->layer->value);
        }

        if ($gearOnly) {
            unset($filter['cardTypeIds']);
        }

        return new FriendlyGrant(
            $grant,
            self::unitsOnly($filter),
            self::excludesSource($filter),
            self::atSourceLocation($filter, readsState: true),
            $condition,
            tags: $tags,
            givenByAttachment: $tags === [self::EQUIPMENT],
            state: self::populationState($filter),
            enemyOnly: $controller === self::ENEMY,
            anySide: $controller === null,
            keyword: self::populationKeyword($filter),
            gearOnly: $gearOnly,
            superTypes: self::populationSuperTypes($filter),
        );
    }

    /**
     * `FriendlyGrant` `#un-supertype` — « *CHAMPION units* » (133.7.a, task-215) : les supertypes que la population
     * exige, un seul connu (`champion`) ; tout autre refuse par son nom.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     *
     * @throws EffectNotCompilable
     */
    private static function populationSuperTypes(array $filter): array
    {
        $ids = is_array($filter[self::SUPER_TYPES] ?? null) ? array_values($filter[self::SUPER_TYPES]) : [];

        if ($ids !== [] && $ids !== [self::CHAMPION]) {
            throw self::refuse('target:filter:superTypeIds:'.implode('+', array_map(strval(...), $ids)));
        }

        return $ids === [] ? [] : [self::CHAMPION];
    }

    /**
     * `FriendlyGrant` `#avec-ce-mot-clef` — « *Units here WITH [Temporary]* » (816.3, task-187) : UN
     * mot-clef que ce moteur sait nommer (479.3, {@see GrantableKeywords}), ou un refus qui le nomme.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function populationKeyword(array $filter): ?GrantableKeyword
    {
        $ids = is_array($filter[self::KEYWORDS] ?? null) ? array_values($filter[self::KEYWORDS]) : [];

        if ($ids === []) {
            return null;
        }

        $keyword = count($ids) === 1 && is_string($ids[0]) ? GrantableKeywords::tryFrom($ids[0]) : null;

        return $keyword ?? throw self::refuse('target:filter:hasKeywordIds:'.implode('+', array_map(strval(...), $ids)));
    }

    /**
     * <a id="lire-la-liaison"></a>
     * **355.15 — la LIAISON que tous les pas visent**, ou `null` quand la passive parle d'elle-même.
     *
     * La grammaire écrit « *While a friendly unit defends alone, **it** gets +2 [M]* » en deux
     * moitiés liées par un `bindingId` : la condition le DÉCLARE (`of.bindingId`), le modificateur
     * y RENVOIE (`target.reference.role: target_binding`). C'est ce renvoi que l'on lit ici, parce
     * qu'il décide de tout ce qui suit — qui reçoit l'accord, et à qui la condition est posée.
     *
     * **Tous les pas doivent viser la MÊME liaison, ou aucune** : deux populations différentes sous
     * une seule condition demanderaient de dire laquelle la condition décrit, et aucune carte n'en
     * écrit.
     *
     * @param list<array{array<string, mixed>, BoardPredicate|null, bool}> $steps
     *
     * @throws EffectNotCompilable
     */
    private static function boundSubjectIn(array $steps): ?string
    {
        $bound = null;
        $free = false;

        foreach ($steps as [$step]) {
            $target = is_array($step['target'] ?? null) ? $step['target'] : [];
            $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

            if (($reference['role'] ?? null) !== self::TARGET_BINDING) {
                $free = true;

                continue;
            }

            $id = $reference['targetBindingId'] ?? null;

            if (!is_string($id) || ($bound !== null && $bound !== $id)) {
                throw self::refuse('target:binding:'.(is_string($id) ? $id : 'none'));
            }

            $bound = $id;
        }

        if ($bound !== null && $free) {
            throw self::refuse('target:binding:mixed');
        }

        return $bound;
    }

    /**
     * <a id="la-population-dune-liaison"></a>
     * **740.1.a — QUI un accord à sujet lié atteint**, lu sur la DÉCLARATION de la liaison.
     *
     * « *While **a friendly unit** defends alone, it gets +2 [M]* » : la population est celle que
     * la condition nomme, pas celle du `target` du modificateur — qui n'est qu'un renvoi vers elle.
     * Elle est donc lue là où la carte l'écrit, et les trois champs lisibles sont ceux de
     * {@see FriendlyGrant} `#trois-predicats-et-pas-un-filtre`.
     *
     * **Le camp est AMI ou les DEUX** : le carton d'un Battlefield est balayé depuis la task-159
     * (`LayersResolver` `#le-carton-du-lieu`, `FriendlyGrant` `#les-deux-camps`), et la condition
     * « *alone* » d'une population des deux camps se compte au siège de l'unité visée depuis la
     * task-187 (`Forbidding Waste`, « *While a unit here is defending alone…* » — {@see UnitIsAlone}
     * `#ami-du-sujet`). Un camp ENNEMI garde son refus nommé : aucune carte ne l'écrit sur une liaison.
     *
     * @throws EffectNotCompilable
     */
    private static function boundGrant(
        ContinuousGrant $grant,
        ?BoardPredicate $condition,
        mixed $conditionNode,
        string $binding,
    ): FriendlyGrant {
        $of = self::boundDeclarationIn($conditionNode, $binding)
            ?? throw self::refuse('target:binding:undeclared');

        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];

        if (($of['zone'] ?? null) !== null || ($of['reference'] ?? null) !== null) {
            // 108 — la population d'un accord continu vit sur le Board (363), et un renvoi
            // désignerait un objet que la collecte ne reçoit pas.
            throw self::refuse('target:binding:scope');
        }

        $controller = $filter['controller'] ?? null;

        if ($controller !== null && $controller !== self::FRIENDLY) {
            throw self::refuse('target:binding:controller:'.(is_string($controller) ? $controller : 'shape'));
        }

        if (($filter['excludes'] ?? null) !== null) {
            // « *other* » sur une DÉCLARATION exclurait la source d'une population qui n'est pas la
            // sienne : c'est la clause d'un « *Other friendly units* », pas celle d'un objet nommé.
            throw self::refuse('target:binding:filter:excludes');
        }

        if (($of['determiner'] ?? null) !== 'a') {
            // 355.13 — « *a friendly unit* » nomme UN objet à la fois, et c'est ce que le renvoi
            // du modificateur désigne ; un `each` décrirait une population entière.
            throw self::refuse('target:binding:determiner:'
                .(is_string($of['determiner'] ?? null) ? $of['determiner'] : 'none'));
        }

        self::assertNothingElseIsFiltered($filter);

        return new FriendlyGrant(
            $grant,
            self::unitsOnly($filter),
            excludesSource: false,
            atSourceLocation: self::atSourceLocation($filter),
            condition: $condition,
            conditionOnTarget: true,
            anySide: $controller === null,
        );
    }

    /**
     * La DÉCLARATION de la liaison dans l'arbre de conditions, ou `null` (`#la-population-dune-liaison`).
     *
     * Elle descend les compositions (`logical`) parce que c'est là que la grammaire l'écrit — la
     * déclaration est le premier membre d'un « et » dont le second est le « *alone* ».
     *
     * @return array<string, mixed>|null
     */
    private static function boundDeclarationIn(mixed $node, string $binding): ?array
    {
        if (!is_array($node)) {
            return null;
        }

        if (self::declaresTheBoundSubject($node, $binding)) {
            /** @var array<string, mixed> $of */
            $of = $node['of'];

            return $of;
        }

        if (($node['kind'] ?? null) !== 'logical') {
            return null;
        }

        foreach (is_array($node['conditions'] ?? null) ? $node['conditions'] : [] as $member) {
            $found = self::boundDeclarationIn($member, $binding);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * <a id="les-tags"></a>
     * **150.2 — les TAGS que la population doit porter**, traduits en `originId` du corpus.
     *
     * ```
     * 150.2. Tags are classifications that carry no rule of their own …
     * ```
     *
     * L'artefact écrit l'étiquette telle que la carte l'**imprime** (`"Mech"`, `"Sand Soldier"`) ;
     * le plateau ne connaît que le slug de l'importeur. La traduction se fait donc **une fois, à
     * la compilation** ({@see TagVocabulary} `#deux-ecritures-dun-meme-tag`), et jamais à chaque
     * lecture de Might : un accord relu n'a pas à retraduire ce que la carte a écrit une fois.
     *
     * **Un tag hors du dictionnaire fermé REFUSE** (⚖️ n°1 de la task-113) : le slugifier quand
     * même donnerait une population **vide** — une passive qui n'accorde rien à personne, sans
     * erreur et sans trace, exactement ce que `#le-filtre` refuse pour un champ non lu.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     *
     * @throws EffectNotCompilable
     */
    private static function populationTags(array $filter): array
    {
        $printed = is_array($filter[self::TAGS] ?? null) ? $filter[self::TAGS] : [];
        $tags = [];

        foreach ($printed as $tag) {
            $originId = is_string($tag) ? TagVocabulary::originIdOf($tag) : null;

            if ($originId === null) {
                throw self::refuse(
                    'target:filter:tags:'.(is_string($tag) ? $tag : 'shape'),
                );
            }

            $tags[] = $originId;
        }

        return $tags;
    }

    /**
     * `FriendlyGrant` `#tant-que-je-suis-mighty` — la condition de la capacité est-elle « *I'm
     * [Mighty]* » sur la SOURCE (708, 359.3.f.1) ?
     */
    private static function isSourceMighty(mixed $condition): bool
    {
        return is_array($condition)
            && ($condition['kind'] ?? null) === 'named'
            && ($condition['conditionId'] ?? null) === MightBoundShape::MIGHTY
            && ($condition['of']['reference']['role'] ?? null) === self::SELF;
    }

    /**
     * Un accord à SOI sous « *While I'm [Mighty]* » : la portée doit être la source et rien ne doit
     * porter une seconde condition — sinon le refus nomme la forme (zéro occupant chacun).
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function mightySelfGrant(array $step, ?BoardPredicate $own): FriendlyGrant
    {
        $target = is_array($step['target'] ?? null) ? $step['target'] : [];

        if ($own !== null) {
            throw self::refuse('conditional:condition:doubled');
        }

        if (($target['determiner'] ?? null) !== self::SELF) {
            $determiner = is_string($target['determiner'] ?? null) ? $target['determiner'] : 'shape';

            throw self::refuse('condition:named:is_mighty:target:'.$determiner);
        }

        return self::sourceOnlyGrant($target, ContinuousGrantShape::grantOf($step, self::PREFIX), null)
            ->whileSourceIsMighty();
    }

    /**
     * **« *I have +N [M]* » sous condition** — l'accord ne vise que sa propre source
     * ({@see FriendlyGrant} `#la-portee-self`).
     *
     * Le `filter` d'un `determiner: self` est **vide** dans tout le corpus, et c'est cohérent : on
     * ne filtre pas une population dont on est le seul membre. Un filtre non vide décrirait donc
     * autre chose que « moi » et refuse par son nom, plutôt que d'être ignoré — la discipline
     * d'`#en-garde-incomplet` (un champ qu'on n'a pas lu est un bonus appliqué à tort).
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private static function sourceOnlyGrant(
        array $target,
        ContinuousGrant $grant,
        ?BoardPredicate $condition,
    ): FriendlyGrant {
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $field => $value) {
            if ($value !== null && $value !== []) {
                throw self::refuse('target:self:filter:'.(is_string($field) ? $field : 'shape'));
            }
        }

        foreach (['zone', 'quantity', 'bindingId'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw self::refuse('target:self:'.$field);
            }
        }

        // <a id="self-nest-pas-un-renvoi"></a>
        // ⚠️ **`determiner: self` ne veut pas dire « la source »** : la grammaire l'écrit pour tout
        // objet UNIQUE, et c'est le `reference.role` qui dit lequel. Sans ce garde, un « *…, **it**
        // gets +2 [M]* » (un renvoi vers un objet lié, `#le-sujet-de-la-condition`) deviendrait un
        // accord posé sur la CARTE de la passive — un Legend qui se renforcerait lui-même au lieu
        // de renforcer l'unité que sa phrase nomme, sans erreur et sans trace.
        $role = is_array($target['reference'] ?? null) ? ($target['reference']['role'] ?? null) : null;

        if ($role !== self::SELF) {
            throw self::refuse('target:self:reference:'.(is_string($role) ? $role : 'none'));
        }

        return new FriendlyGrant(
            $grant,
            unitsOnly: false,
            excludesSource: false,
            atSourceLocation: false,
            condition: $condition,
            sourceOnly: true,
        );
    }

    /**
     * 141.1 — « *units* », ou rien : un type de plus refuse, parce qu'il vise autre chose que ce
     * que la couche 0 sait reconnaître (`PrintedCharacteristics` `#couche-zero`).
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function unitsOnly(array $filter): bool
    {
        $types = is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];

        if ($types === []) {
            return false;
        }

        if ($types === [self::UNIT]) {
            return true;
        }

        throw self::refuse('target:filter:cardTypeIds:'.implode('+', array_map(strval(...), $types)));
    }

    /**
     * « *Other* » — la 355.9 l'écrit `excludes.role: self`, et c'est la seule exclusion que le
     * corpus porte sur cette famille.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function excludesSource(array $filter): bool
    {
        $excludes = $filter['excludes'] ?? null;

        if ($excludes === null) {
            return false;
        }

        $role = is_array($excludes) ? ($excludes['role'] ?? null) : null;

        if ($role !== 'self') {
            throw self::refuse('target:filter:excludes:'.(is_string($role) ? $role : 'shape'));
        }

        return true;
    }

    /**
     * 359.3.f.1 / 141.1.a.1 — « *here* », que la grammaire écrit `is_at_my_battlefield` et que le
     * moteur lit comme une **Location** depuis la task-40 tranche 3
     * (`.agent/mesures.md#ici-lit-une-location`).
     *
     * Toute autre `namedCondition` refuse par son nom : `is_buffed`, `is_token`, `is_stunned` sont
     * des états que rien ne relit ici, et les servir à moitié renforcerait des unités que la carte
     * ne vise pas.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function atSourceLocation(array $filter, bool $readsState = false): bool
    {
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        if ($readsState) {
            // `#un-etat-de-population` — l'état a été CONSOMMÉ par `populationState()`, qui refuse
            // lui-même ce qu'il ne sait pas lire.
            $named = array_values(array_filter(
                $named,
                static fn (mixed $name): bool => !is_string($name) || TargetState::tryFrom($name) === null,
            ));
        }

        if ($named === []) {
            return false;
        }

        if ($named === [self::HERE]) {
            return true;
        }

        throw self::refuse('target:filter:namedConditions:'.implode('+', array_map(strval(...), $named)));
    }

    /**
     * <a id="un-etat-de-population"></a>
     * **704 / 185.1 — « *Friendly **buffed** units have [Deflect]* », « *Your **token** units have
     * [Tank]* »** : la population d'une passive bornée par un ÉTAT de l'objet (task-145).
     *
     * C'est le cinquième prédicat de population, après le type, l'exclusion, le « *here* » et le
     * tag (113) — et le dictionnaire est {@see TargetState}, consulté et jamais recopié : ce qu'une
     * population sait exiger est ce qu'une cible sait exiger. **Aucun des huit ne lit une Might**
     * (un compteur de Buff n'en est pas une, 704), donc la relecture à chaque passe du point fixe
     * ne relance pas la 478. Deux états sur un même filtre sont refusés par leur nom : aucune carte
     * n'en écrit deux, et un ET sans occupant serait un choix sans mesure.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function populationState(array $filter): ?TargetState
    {
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];
        $states = [];

        foreach ($named as $name) {
            $state = is_string($name) ? TargetState::tryFrom($name) : null;

            if ($state !== null) {
                $states[] = $state;
            }
        }

        if (count($states) > 1) {
            throw self::refuse('target:filter:namedConditions:states:'.implode('+', array_map(
                static fn (TargetState $state): string => $state->value,
                $states,
            )));
        }

        return $states[0] ?? null;
    }

    /**
     * **Un champ de filtre que cette lecture ne connaît pas REFUSE** (`#le-filtre`), et il est
     * cherché par son nom plutôt que par une liste de cas : un champ ajouté au schéma demain
     * refuserait tout seul, là où un `switch` l'aurait laissé passer en silence.
     *
     * @param array<string, mixed> $filter
     * @param list<string>         $alsoRead les champs qu'un lecteur APPELANT vient de consommer —
     *                                       `statComparisons` quand une borne de Might a été lue
     *
     * @throws EffectNotCompilable
     */
    private static function assertNothingElseIsFiltered(array $filter, array $alsoRead = []): void
    {
        foreach ($filter as $field => $value) {
            if (in_array($field, [...self::READ_FILTERS, ...$alsoRead], true)) {
                continue;
            }

            if ($value === null || $value === [] || $value === false) {
                continue;
            }

            throw self::refuse('target:filter:'.$field);
        }
    }

    /**
     * Comment le rapport NOMME une condition de capacité — sa sorte, et son identifiant quand elle
     * est nommée (740).
     *
     * @param mixed $condition
     */
    private static function conditionName(mixed $condition): string
    {
        if (!is_array($condition)) {
            return 'shape';
        }

        $kind = $condition['kind'] ?? null;

        if ($kind !== 'named') {
            return is_string($kind) ? $kind : 'shape';
        }

        $id = $condition['conditionId'] ?? null;

        return 'named:'.(is_string($id) ? $id : 'none');
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.$detail);
    }
}
