<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostModifier;

/**
 * **Ce que la CARTE porte, avant qu'aucune couche ne s'applique** — la couche 0 du
 * `LayersResolver`, et la seule chose qu'il ne sait pas calculer lui-même.
 *
 * ```
 * 475.  Some effects change the characteristics of objects…
 * 479.  Layers are applied in the following order: Trait-Altering, Ability-Altering, Arithmetic.
 * ```
 *
 * <a id="couche-zero"></a>
 * ## Pourquoi une SECONDE interface, alors que `UnitMight` existe déjà
 *
 * Parce que les deux ne répondent pas à la même question, et que les confondre est exactement ce
 * que la 479 interdit. `UnitMight` demande « **combien de Might a cet objet** » — la valeur
 * courante, celle que la 142.4.b compare aux dégâts marqués ; celle-ci demande « **qu'est-ce qui
 * est imprimé sur cette carte** », c'est-à-dire l'entrée du calcul et non son résultat.
 *
 * Tant que rien ne modifiait un Might, une seule interface suffisait — et
 * `RiftboundPrintedCharacteristics` répondait aux deux questions sous le même nom, ce que son propre
 * `#imprime` avouait (« le mot est un aveu »). La séparation est ce qui permet au résolveur de
 * **ne pas savoir d'où viennent les imprimés** : le corpus en partie réelle
 * (`RiftboundPrintedCharacteristics`), une map déclarée dans le simulateur (`DeclaredCharacteristics`), et
 * la même arithmétique par-dessus les deux.
 *
 * <a id="frontiere"></a>
 * ## La frontière `Game/` ↔ `Service/` est celle d'`UnitMight`, mot pour mot
 *
 * L'interface vit dans `Game/`, l'implémentation qui lit le corpus vit dans `Service/` : la
 * dépendance pointe vers l'intérieur, et le moteur ne connaît jamais Doctrine. Voir
 * `UnitMight` `#frontiere`, qui l'a écrite en premier — rien n'a bougé, seul le nombre de
 * questions posées à travers elle a changé.
 *
 * <a id="mots-clefs"></a>
 * ## La seconde question — les mots-clefs imprimés à valeur (task-23, tranche 1)
 *
 * `[Assault X]` (807) et `[Shield X]` (814) sont des caractéristiques imprimées **au même titre
 * que la Might** : la 807.1.b les traduit en « *While I am an attacker, I have +X [M]* », donc
 * leur valeur est une entrée du même calcul, lue à la même couche 0, et rendue par la même source.
 * Elles arrivent avec `keywordValue()` et **avec leur lecteur** — la tranche 0 avait
 * explicitement refusé d'écrire la méthode avant lui, au motif qu'un champ que personne ne lit ne
 * dit pas s'il est juste.
 *
 * La liste de ce qui est demandable ici est **fermée par `MightKeyword`** et pas par une chaîne :
 * la même énumération dit au compilateur ce qu'il peut cesser de refuser (`MightKeyword`
 * `#pourquoi-un-enum`), donc les deux ne peuvent pas diverger.
 *
 * @see \App\Plugin\Riftbound\Game\Cleanup\UnitMight la question de sortie (142.4.b)
 * @see LayersResolver                              ce qui va de l'une à l'autre
 */
interface PrintedCharacteristics
{
    /**
     * La Might **imprimée** de cet objet, ou `null` si ce n'est pas une Unit.
     *
     * `null` garde le sens exact d'`UnitMight` `#null` — « ce n'est pas une Unit », jamais « je ne
     * sais pas quoi répondre » : une carte que la source ne connaît pas rend `null` elle aussi, ce
     * qui la met hors de portée du 323.4. Ne pas savoir décrire un objet n'autorise pas à agir
     * dessus.
     */
    public function mightOf(CardInstance $card): ?int;

    /**
     * La valeur **imprimée** de ce mot-clef sur cette carte, ou `null` si elle ne le porte pas.
     *
     * Trois choses que la règle impose et qui ne sont pas des détails d'implémentation :
     *
     * - **un `X` omis vaut 1** (807.1.b.3, 814.1.b.3) — donc `null` ne veut jamais dire « il est
     *   là sans valeur », il veut dire « il n'est pas là ». Vingt-sept cartes du corpus impriment
     *   le mot-clef nu, ce qui fait de ce cas la moitié la plus fréquente de la lecture ;
     * - **plusieurs instances se SOMMENT** (807.2), donc la réponse est un total et non la
     *   première trouvée. Aucune carte du corpus n'imprime deux fois le même mot-clef aujourd'hui,
     *   et la règle est appliquée quand même : c'est la 807.2 qui décide, pas le corpus du jour ;
     * - **`0` est une réponse légitime** et se distingue de `null` — un `[Assault 0]` imprimé
     *   n'existe pas au corpus, mais il porterait bien le mot-clef.
     *
     * <a id="deux-familles-a-x"></a>
     * **DEUX familles la posent depuis la task-91**, et c'est le règlement qui les rapproche :
     * la 809.1.b.2 nomme une « *Deflect Value* » et la 809.2 la fait **sommer**, dans les mots
     * mêmes de la 807.2 — donc `[Deflect 2]` est une caractéristique imprimée à valeur comme
     * `[Assault 2]`, lue à la même couche 0 et par la même boucle. La signature dit lesquelles :
     * les quatre familles redondantes (810.2, 815.2, 816.2, 822.2) passent par `hasKeyword()`.
     */
    public function keywordValue(CardInstance $card, MightKeyword|AdditionalCostKeyword|TriggeredKeyword $keyword): ?int;

    /**
     * **Ce mot-clef est-il imprimé sur cette carte ?** — la troisième question, et la première dont
     * la réponse ne soit pas un nombre.
     *
     * <a id="presence"></a>
     * ## Un booléen, parce que la famille le dit — 810.2 contre 807.2
     *
     * `keywordValue()` répond pour la famille que la 807.2 fait **sommer** ; celle-ci répond pour
     * celles que la 810.2 (et la 822.2) déclarent **redondantes** : « *Multiple instances … are
     * redundant* ». Deux sources de Ganking n'en donnent pas deux fois la permission, donc il n'y a
     * aucun X à rendre — et un `?int` qui vaudrait toujours 1 aurait été un nombre qui ne dit rien.
     *
     * Les deux méthodes plutôt qu'une, et la signature comme garde : `MightKeyword` d'un côté,
     * `MoveKeyword` de l'autre. C'est le ⚖️ n°1 de la task-28 (option B) lu depuis la couche 0 —
     * la **famille** décide du régime, pas un prédicat que chaque appelant devrait penser à
     * interroger (`GrantableKeyword` `#pas-de-predicat`).
     *
     * <a id="810-3"></a>
     * **La 810.3 est ce qui autorise la question ici** : « *Ganking, and whether or not a unit has
     * Ganking, **is a characteristic of the Unit*** ». Un mot-clef de permission est donc une
     * caractéristique imprimée au même titre que la Might, lue à la même couche 0 et rendue par la
     * même source — la 822.4 dit exactement la même chose d'Ambush.
     *
     * `false` pour une carte que la source ne connaît pas, même stance que le `null` de
     * `mightOf()` : ne pas savoir décrire un objet n'autorise pas à lui accorder une permission.
     *
     * **Et depuis la task-54, `AssignmentKeyword` (815) répond au même contrat** : la 815.2 dit
     * elle aussi « *redundant* », donc Tank n'a pas plus de X que Ganking ou Ambush — la 810.3 et la
     * 815.3 emploient d'ailleurs le même mot, « *characteristic* ».
     */
    public function hasKeyword(CardInstance $card, MoveKeyword|PlayKeyword|AssignmentKeyword|TriggeredKeyword|PrintedOnlyKeyword|AlternateCostKeyword $keyword): bool;

    /**
     * **137 — le Might Bonus imprimé sur cette carte**, ou `null` si elle n'en porte pas.
     *
     * ```
     * 137.1. Some cards have a Might Bonus in their lower right corner, expressed as an operator
     *        plus an integer.
     * 137.2. A card's Might Bonus can be +0.
     * ```
     *
     * <a id="bonus"></a>
     * ## `null` et `0` ne disent pas la même chose, et la 137.2 l'impose
     *
     * `null` veut dire **« cette carte n'a pas de Might Bonus »** — la lecture d'une unité, d'un
     * sort, d'un Gear non-Equipment ; `0` veut dire « elle en a un, et il vaut zéro », ce que la
     * 137.2 nomme explicitement comme une valeur légale. Les confondre ne changerait aucune somme
     * aujourd'hui et rendrait la 150.2 invérifiable — un Equipment **a** un Might Bonus par
     * définition, donc son absence est une donnée de corpus manquante et pas un `+0`.
     *
     * **Un `int` signé et non un naturel** : la 137.1 dit « *an operator plus an integer* », donc
     * l'opérateur peut être une soustraction. C'est ce qui fait que le résolveur le range par son
     * **signe** entre les deux sous-couches de la 479.4.e et non en bloc dans les hausses
     * (`LayersResolver` `#might-bonus`).
     *
     * **Elle est posée sur la COUCHE 0 et pas sur une couche de la 479**, pour la raison qui y met
     * déjà `keywordValue()` : la 137.3 en fait une caractéristique de la carte **qui le porte**,
     * lue avant qu'aucun effet ne s'applique. Ce que l'attache en fait — le modulateur de la Might
     * d'une **autre** carte (137.3.a) — est une question du résolveur, qui sait quels objets sont
     * attachés à quoi ; cette source-ci ne sait que ce qui est imprimé.
     *
     * `null` pour une carte que la source ne connaît pas, même stance que `mightOf()` : ne pas
     * savoir décrire un objet n'autorise pas à en tirer un bonus.
     */
    public function mightBonusOf(CardInstance $card): ?int;

    /**
     * **828.1.b.1 — ce que l'Empowered Ability de cette carte ACCORDE**, `[]` quand elle n'en a pas.
     *
     * ```
     * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
     *            this card gains '[Text]'."
     * 363.       Passive Abilities apply as long as their source is on the board.
     * ```
     *
     * <a id="condition"></a>
     * ## Elle rend ce qui est IMPRIMÉ, jamais ce qui s'applique
     *
     * C'est la cinquième question de la couche 0, et elle a exactement la forme de la seconde :
     * `keywordValue()` répond « *cette carte imprime `[Assault 2]`* » et c'est le résolveur qui
     * décide de l'appliquer, en lisant la **désignation** posée par le Cleanup (323.2) ; celle-ci
     * répond « *son `[Empowered] >` accorde ceci* » et c'est le résolveur qui décide, en lisant le
     * **statut** de l'objet (442.1.a). Une caractéristique imprimée dont l'application dépend d'un
     * état du plateau — deux fois la même forme, et la condition n'est jamais rangée ici.
     *
     * <a id="pourquoi-une-liste"></a>
     * ## Une LISTE, parce qu'un `[Text]` en accorde plusieurs
     *
     * Mesuré : douze des 44 Dependent Abilities du corpus portent une `sequence` — « *I have
     * [Deflect] and [Assault 2]* » (ven-001-166) en est le cas type. Rendre un seul accord aurait
     * demandé de choisir lequel, ce qu'aucune règle ne dit.
     *
     * `[]` pour une carte que la source ne connaît pas, même stance que partout : ne pas savoir
     * décrire un objet n'autorise pas à lui accorder quoi que ce soit. `[]` veut donc dire « aucun
     * accord », jamais « je ne sais pas » — et les deux mènent au même endroit, ce qui est le seul
     * cas de ce contrat où l'aveu et la réponse coïncident sans danger : ne rien accorder est
     * toujours le côté sûr.
     *
     * @return list<ContinuousGrant>
     */
    public function empoweredGrants(CardInstance $card): array;

    /**
     * **363 / 740.1.a — ce que la passive de cette carte accorde aux AUTRES objets amis**, `[]`
     * quand elle n'en a pas.
     *
     * ```
     * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
     * 740.1.a. A "friendly" object is an object controlled by the same player.
     * ```
     *
     * <a id="la-sixieme"></a>
     * ## La sixième question de la couche 0, et la première qui parle d'un AUTRE objet
     *
     * Les cinq précédentes décrivent la carte qu'on interroge — sa Might, ses mots-clefs, son
     * Might Bonus, ce que son `[Empowered] >` lui accorde. Celle-ci décrit ce qu'elle accorde à
     * **quelqu'un d'autre**, donc sa réponse ne sert jamais à calculer la Might de la carte qui la
     * porte : c'est le résolveur qui la pose à chaque objet du plateau, pour chaque objet dont il
     * calcule la Might (`LayersResolver` `#chaque-ami`).
     *
     * Elle rend ce qui est **imprimé** et jamais ce qui s'applique, comme `empoweredGrants()`
     * (`#condition`) : à **qui** ces accords vont dépend d'un plateau, et un plateau n'a rien à
     * faire dans une source de couche 0. Ce qui est rendu porte donc les trois clauses de
     * ciblage sous forme de prédicats (`FriendlyGrant` `#trois-predicats-et-pas-un-filtre`), et
     * c'est le résolveur qui les évalue.
     *
     * **`[]` pour une carte que la source ne connaît pas**, et pour une carte dont ce moteur ne
     * sait pas lire une passive : ne rien accorder est toujours le côté sûr, la stance mot pour
     * mot de `#pourquoi-une-liste`.
     *
     * @return list<FriendlyGrant>
     */
    public function friendlyGrants(CardInstance $card): array;

    /**
     * <a id="ce-quelle-interdit"></a>
     * **363 / 054.1 — ce que la passive de cette carte INTERDIT, et à qui.**
     *
     * ```
     * 054.1. Cards that forbid actions or effects … supersede cards that allow or permit that
     *        same action or effect.
     * 757.   Some Game Effects declare that a Game Object can't be chosen by a certain set of
     *        spells and abilities.
     * ```
     *
     * Le pendant exact de `friendlyGrants()` pour une passive qui ne donne rien
     * ({@see PassiveRestriction}), et la question est posée aux DEUX Boards par
     * {@see PermissionRestrictions} : une restriction est écrite par l'adversaire aussi souvent
     * que par soi, là où un accord ne descend que sur les objets de son propre contrôleur.
     *
     * **`[]` pour une carte inconnue ou dont une passive ne se lit pas** — ne rien interdire est
     * le côté sûr, la stance de `#pourquoi-une-liste` : le moteur offre alors *plus* que la carte
     * ne permet, ce qu'un refus de compilation empêche par ailleurs (la carte n'est pas jouable).
     *
     * **Elle prend un `cardId` et non une `CardInstance` depuis la task-100**, comme
     * `permissionGrants()` et pour la même raison : la 054.2 (« *Play me only to a battlefield you
     * conquered this turn* ») se lit sur une carte **encore en main** (002,
     * {@see PassivePermission} `#lue-depuis-la-main`), qui n'est l'instance de rien sur le Board.
     *
     * @return list<PassiveRestriction>
     */
    public function permissionRestrictions(string $cardId): array;

    /**
     * **369.1 / 370.1.b — les procédures du jeu que la passive de cette carte REMPLACE** (task-195,
     * {@see ProcedureReplacement} `#une-procedure-remplacee`), `[]` pour une carte qui n'en remplace aucune ou
     * dont la forme ne se lit pas — ne rien remplacer est le côté sûr, la carte étant refusée par ailleurs.
     *
     * @return list<ProcedureReplacement>
     */
    public function procedureReplacements(string $cardId): array;

    /**
     * **369.1 / 370.1.b — ce que cette carte fait d'une carte qui irait au Trash de son contrôleur** (task-202,
     * {@see TrashReplacement} `#le-trash-remplace`), `[]` pour une carte qui n'en remplace aucune ou dont la forme
     * ne se lit pas — le côté sûr, la carte étant refusée par ailleurs. Lue par
     * {@see \App\Plugin\Riftbound\Game\Action\ZoneTransfer} `#vers-le-trash`.
     *
     * @return list<TrashReplacement>
     */
    public function trashReplacements(string $cardId): array;

    /**
     * **370.1.b / 371 — ce que cette carte fait de la création d'un jeton unit de son contrôleur** (task-209,
     * {@see \App\Plugin\Riftbound\Game\Replacement\TokenCopyReplacement} `#le-jeton-et-sa-copie`), `[]` pour une
     * carte qui n'en remplace aucune ou dont la forme ne se lit pas — le côté sûr, la carte étant refusée par ailleurs.
     * Lue par {@see \App\Plugin\Riftbound\Game\Action\CreateToken} `#le-site-de-creation`.
     *
     * @return list<\App\Plugin\Riftbound\Game\Replacement\TokenCopyReplacement>
     */
    public function tokenCopyReplacements(string $cardId): array;

    /**
     * **369.1 / 370.1.b / 355.9 — les instructions qu'un item qui CHOISIT cette carte voit remplacées** (task-197,
     * {@see ChosenReplacement} `#remplacer-ce-qui-me-choisit`), `[]` pour une carte qui n'en porte aucune ou dont la
     * forme ne se lit pas — ne rien remplacer est le côté sûr, la carte étant refusée par ailleurs.
     *
     * @return list<ChosenReplacement>
     */
    public function chosenReplacements(string $cardId): array;

    /**
     * **369.1 / 370.1.b / 355.9 — les -[M] que cette carte AMPLIFIE quand un item de son contrôleur les donne à une
     * unité qu'il choisit** (task-207, {@see MightReductionAmplifier} `#amplifier-un-moins`), `[]` pour une carte qui
     * n'en porte aucune ou dont la forme ne se lit pas — ne rien amplifier est le côté sûr, la carte étant refusée
     * par ailleurs.
     *
     * @return list<MightReductionAmplifier>
     */
    public function mightReductionAmplifiers(string $cardId): array;

    /**
     * <a id="ce-quelle-accorde"></a>
     * **363 / 355.2.b / 144.4 — ce que la passive de cette carte ACCORDE, et à qui.**
     *
     * ```
     * 355.2.b. Some Game Effects may grant players permission to play Units to locations that are
     *          not normally Valid.
     * 144.4.   The Destinations where Units can Move to with their Standard Move are restricted…
     * ```
     *
     * Le miroir de `permissionRestrictions()`, à **une** différence près qui décide de sa
     * signature : elle est clefée sur le `cardId` et non sur un `CardInstance`. Une carte qu'on
     * s'apprête à jouer n'est pas un Game Object (401, 108.7) — elle est en main, aucune instance
     * du Board ne la représente — et c'est pourtant elle qui porte « *I can be played to…* »
     * ({@see PassiveGrant} `#lobjet-peut-etre-en-MAIN`). Une méthode par instance aurait obligé
     * l'offre à en fabriquer une.
     *
     * **`[]` pour une carte inconnue ou dont une passive ne se lit pas** — ne rien accorder est le
     * côté sûr : le moteur offre alors *moins* que la carte, jamais plus.
     *
     * @return list<PassiveGrant>
     */
    public function permissionGrants(string $cardId): array;

    /**
     * <a id="ce-quelle-remplace"></a>
     * **370 — ce que la passive de cette carte met à la place de la MORT d'un objet, et de qui.**
     *
     * ```
     * 370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
     * ```
     *
     * La troisième lecture clefée sur le `cardId` après `permissionRestrictions()` et
     * `permissionGrants()`, et pour la même raison qu'elles : ce qui est imprimé appartient à la
     * **définition de carte** (119), pas à l'instance. Le camp et le lieu sont lus relativement à
     * la source **au moment de la question**, par
     * {@see \App\Plugin\Riftbound\Game\Replacement\DeathReplacements}.
     *
     * **`[]` pour une carte inconnue ou dont une passive ne se lit pas** — ne rien remplacer est le
     * côté sûr : la mort a lieu, ce qui est le défaut de la 429, et une carte que le compilateur
     * refuse n'atteint jamais le Board.
     *
     * @return list<\App\Plugin\Riftbound\Game\Replacement\DeathReplacement>
     */
    public function deathReplacements(string $cardId): array;

    /**
     * **204.4 (task-229) — les coûts que cette carte APPLIQUE au Move vers sa Location** (`Gravity Field`), relus à
     * chaque question par {@see \App\Plugin\Riftbound\Game\Action\AppliedMoveCosts}. `[]` pour une carte
     * inconnue ou qui n'en applique aucun.
     *
     * @return list<\App\Plugin\Riftbound\Game\Action\AppliedMoveCost>
     */
    public function appliedMoveCosts(string $cardId): array;

    /**
     * <a id="ce-quelle-remplace-sur-une-egalite"></a>
     * **740.3.a / 468.1.a.2 — la passive de cette carte rappelle-t-elle TOUTES les unités d'un
     * Combat à égalité où son contrôleur attaque ?** (`Symbol of the Solari`, task-157,
     * {@see \App\Plugin\Riftbound\Service\GameSetup\CombatTieReplacementShape}). Clefée sur le
     * `cardId` comme les Replacements de mort : c'est la définition de carte (119).
     */
    public function recallsAllUnitsOnATie(string $cardId): bool;

    /**
     * <a id="ce-quelle-regarde-avant-de-reveler"></a>
     * **369.1 / 370.1.b — la passive de cette carte fait-elle REGARDER le dessus du deck avant que son
     * contrôleur n'en révèle des cartes ?** (`Void Hatchling`, task-189,
     * {@see \App\Plugin\Riftbound\Service\GameSetup\LookBeforeRevealShape}). Clefée sur le `cardId` comme
     * les autres Replacements : c'est la définition de carte (119). `false` quand la forme ne se lit
     * pas — le côté sûr : la révélation a lieu telle quelle, et une carte refusée n'atteint pas le Board.
     * Lue par {@see \App\Plugin\Riftbound\Game\Action\RevealFromDeck} `#regarder-dabord`.
     */
    public function looksBeforeRevealing(string $cardId): bool;

    /**
     * <a id="ce-quelle-copie"></a>
     * **479.1 / 718.3 — l'Effect Text de cette carte est-il, sous attachement, la COPIE du texte de son
     * porteur ?** (`Svellsongur`, task-190, {@see \App\Plugin\Riftbound\Service\GameSetup\CopyTextShape}).
     * Clefée sur le `cardId` : c'est la définition de carte (119). `false` quand la forme ne se lit pas —
     * le côté sûr : le porteur garde son texte une fois, et une carte refusée n'atteint pas le Board.
     * Lue par {@see TextCopies} `#la-source-unique`, seule.
     */
    public function copiesTheTopMostText(string $cardId): bool;

    /**
     * <a id="tout-degat-de-son-controleur"></a>
     * **142.4.c — la passive de cette carte rend-elle létal TOUT dégât que son contrôleur marque sur une
     * unité ennemie ?** (`Elder Dragon`, task-193, {@see \App\Plugin\Riftbound\Service\GameSetup\LethalDamageOverrideShape}).
     * Clefée sur le `cardId` : c'est la définition de carte (119). `false` quand la forme ne se lit pas — le
     * côté sûr : le létal reste celui de la 142.4.b. Lue par {@see \App\Plugin\Riftbound\Game\Cleanup\UnitMight}
     * `#tout-degat-suffit`.
     */
    public function killsEnemiesWithAnyDamage(string $cardId): bool;

    /**
     * <a id="les-mots-clefs-dassignation-ignores"></a>
     * **815.1.c / 826.4 — les mots-clefs d'ASSIGNATION que la passive de cette carte fait ignorer à son
     * contrôleur** (`Dune Surfer`, task-194, {@see \App\Plugin\Riftbound\Service\GameSetup\IgnoreAssignmentKeywordShape}),
     * chacun avec sa portée : `true` quand la passive ne vaut qu'au lieu de sa source (« *here* »). Clefée sur le
     * `cardId` (la définition de carte) ; vide quand la forme ne se lit pas — le côté sûr : la contrainte de la 467.2.c.6 tient.
     * Lue par {@see LayersResolver::ignoresAssignmentKeyword()}.
     *
     * @return list<array{0: AssignmentKeyword, 1: bool}>
     */
    public function ignoredAssignmentKeywords(string $cardId): array;

    /**
     * <a id="le-prevent-permanent-imprime"></a>
     * **438.1.b / 364.3.a — les Prevent PERMANENTS de cette carte contre les sorts et capacités ennemis**
     * (`Esteemed Hierophant`, task-194, {@see \App\Plugin\Riftbound\Service\GameSetup\SpellDamagePreventionShape}) :
     * une entrée par passive, sa condition (`null` : toujours). Vide quand la carte n'en porte aucune ou que la
     * forme ne se lit pas — le côté sûr : le dégât passe. Lue par
     * {@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention} `#le-prevent-permanent`.
     *
     * @return list<array{0: \App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate|null}>
     */
    public function spellDamagePreventions(string $cardId): array;

    /**
     * <a id="ce-quelle-ajoute-au-victory-score"></a>
     * **194.3.a — de combien la passive de cette carte augmente le Victory Score** (`Aspirant's
     * Climb`, task-159, {@see \App\Plugin\Riftbound\Service\GameSetup\VictoryScoreShape}). `0`
     * quand elle n'en écrit aucune, ou quand sa forme n'est pas lisible — le côté sûr : le Victory
     * Score reste celui du Mode. Lue par {@see VictoryScore}.
     */
    public function victoryScoreIncrease(string $cardId): int;

    /**
     * <a id="le-facteur-des-attaches"></a>
     * **137.3 / 479.4.d — par combien la passive de cette carte multiplie le Might Bonus de chacune
     * de ses cartes attachées** (`Gearhead`, task-166,
     * {@see \App\Plugin\Riftbound\Service\GameSetup\AttachedMightBonusShape}). `1` quand elle n'en
     * écrit aucune, ou quand sa forme n'est pas lisible — le côté sûr : le Might Bonus imprimé.
     * Lue par {@see LayersResolver} `#le-facteur`.
     */
    public function attachedMightBonusFactor(string $cardId): int;

    /**
     * <a id="ce-quelle-ajoute-a-un-deal"></a>
     * **713 — ce que la passive de cette carte AJOUTE aux actions de Deal**, et auxquelles.
     *
     * ```
     * 713. Bonus Damage is an intrinsic property that can be granted to Deal actions …
     * 714. If more than one instance … all instances are summed and applied once.
     * ```
     *
     * La quatrième lecture clefée sur le `cardId` après `permissionRestrictions()`,
     * `permissionGrants()` et `deathReplacements()`, et pour la même raison qu'elles : ce qui est
     * imprimé appartient à la **définition de carte** (119), pas à l'instance. Le camp (740.1.a) et
     * le lieu (359.3.f.1) sont lus relativement à la source **au moment du Deal**, par
     * {@see \App\Plugin\Riftbound\Game\Damage\BonusDamage}.
     *
     * **`[]` pour une carte inconnue ou dont une passive ne se lit pas** — n'ajouter aucun Bonus
     * est le côté sûr : le Deal inflige ce que la carte imprime, ce qui est le défaut de la 418.
     *
     * <a id="ou-dans-leffect-text"></a>
     * **`$effectText` (task-170) — la section 136 de la carte**, active sous attachement seulement
     * (136.2.b) : `Rabadon's Deathcrown` y imprime « *Your spells and abilities deal 3 Bonus Damage* ».
     * C'est l'APPELANT qui sait si la carte est attachée ; la source rend ce qui est imprimé.
     *
     * @return list<\App\Plugin\Riftbound\Game\Damage\BonusDamageModifier>
     */
    public function bonusDamageModifiers(string $cardId, bool $effectText = false): array;

    /**
     * **363 / 430 — ce que la passive de cette carte ajoute à l'`[Add]` d'AUTRES objets**
     * (`Chem-Baroness`, task-170, {@see ResourceBonus} `#une-analogie-nommee`), `[]` quand elle n'en
     * a pas ou qu'elle ne se lit pas — ne rien ajouter est le côté sûr.
     *
     * @return list<ResourceBonus>
     */
    public function resourceBonuses(string $cardId): array;

    /**
     * <a id="ce-quelle-amplifie"></a>
     * **383.1 — ce que la passive de cette carte ajoute au COMPTE des départs**, et sur quel fait.
     *
     * ```
     * 383.1. A Triggered Ability will trigger once for each time its condition is met.
     * ```
     *
     * La **quatrième** lecture clefée sur le `cardId` après `permissionRestrictions()`,
     * `permissionGrants()` et `deathReplacements()`, et pour la même raison qu'elles : ce qui est
     * imprimé appartient à la **définition de carte** (119). Le camp et le lieu sont lus
     * relativement à la source au moment de la détection (740.1.a, 359.3.f.1), par
     * {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector}.
     *
     * **`[]` pour une carte inconnue ou dont une passive ne se lit pas** — ne rien amplifier est le
     * côté sûr : la capacité part une fois, ce qui est le défaut de la 383.1.
     *
     * @return list<\App\Plugin\Riftbound\Game\Trigger\TriggerAmplifier>
     */
    public function triggerAmplifiers(string $cardId): array;

    /**
     * <a id="la-huitieme"></a>
     * **824.1.b.1 — ce que le `[Level N]` de cette carte lui accorde, et sous quel SEUIL d'XP.**
     *
     * ```
     * 824.1.b.1. It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
     * 824.1.c.   As long as the controlling player has [N] XP, then the Dependent Ability will be Active.
     * ```
     *
     * La seconde Dependent Ability après la 828, et elle suit `empoweredGrants()` mot pour mot —
     * même lecteur partagé avec le compilateur (`LevelAbility` `#la-seconde-dependent-ability`),
     * même mémoire par `cardId`, et même stance sur un refus : une carte dont **un** niveau n'est
     * pas lisible n'en accorde **aucun**.
     *
     * **Ce qui la distingue est que la condition VOYAGE avec l'accord** (`LevelGrant`
     * `#pourquoi-pas-sur-la-carte`) : la 828.1.c se lit sur l'objet et le résolveur la vérifie
     * lui-même, la 824.1.c se lit sur le joueur avec un seuil **écrit sur la carte** dont une même
     * carte porte plusieurs valeurs.
     *
     * @return list<LevelGrant>
     */
    public function levelGrants(CardInstance $card): array;

    /**
     * <a id="la-septieme"></a>
     * **356.3 / 356.4 — ce que cette carte change au COÛT d'une carte jouée.**
     *
     * La septième lecture, et la première qui ne parle ni de Might ni de mot-clef : ce que la
     * 356.4.a appelle « *the card being played* » quand la passive est imprimée sur la carte
     * elle-même, « *any other card or effect* » quand elle vit sur un objet du Board. Les deux
     * formes sortent d'ici et c'est `CostResolver` qui les distingue
     * (`CostModifier` `#deux-sources`).
     *
     * Elle rend l'**imprimé** et jamais ce qui s'applique, comme `friendlyGrants()` : à quelles
     * cartes un modificateur va, et si sa condition tient, dépend d'un plateau — et un plateau n'a
     * rien à faire dans une source de couche 0.
     *
     * **`[]` pour une carte inconnue comme pour une passive que ce moteur ne sait pas lire** : ne
     * rien remiser et ne rien taxer est le côté sûr des deux côtés à la fois, ce qu'aucune des six
     * autres lectures ne pouvait dire.
     *
     * @return list<CostModifier>
     */
    public function costModifiers(CardInstance $card): array;

    /**
     * <a id="les-types"></a>
     * **150 — les classifications imprimées de cette carte** (`unit`, `gear`, `spell`…).
     *
     * Elle existe pour un seul appelant et pour une seule raison : la 356.4.a laisse une passive
     * décrire *quelles* cartes elle touche (« *spells you play* »), et `Game/` ne lit pas le
     * corpus. Sans elle, `CostResolver` devrait recevoir les types en argument depuis chacun de ses
     * appelants — donc deux lectures du même fait, dont une qui finirait par ne plus dire la même
     * chose que l'autre.
     *
     * **`[]` pour une carte inconnue**, et le résolveur en tire une non-correspondance : une
     * description qu'on ne sait pas confronter ne remise rien, jamais l'inverse.
     *
     * @return list<string>
     */
    public function cardTypesOf(CardInstance $card): array;

    /**
     * <a id="les-domaines"></a>
     * **163 / 388.1.b — les DOMAINES imprimés de cette carte**, en `originId` (`fury`, `mind`…).
     *
     * Le premier lecteur est la branche d'un Reflexive Trigger, « *Do one of the following based on
     * its domain* » (`Twisted Fate, Gambler`, task-162) : le domaine d'une rune révélée choisit la
     * branche (`ReflexiveTriggerInstruction`). **`[]` pour une carte inconnue**, dont le lecteur tire
     * « aucune branche » — rien n'est posé, jamais une branche devinée.
     *
     * @return list<string>
     */
    public function domainsOf(CardInstance $card): array;

    /**
     * <a id="le-nom"></a>
     * **132.1 — le NOM imprimé de cette carte** (task-194, `TargetRequirement` `#du-nom-de-la-source`) : « *a card
     * with my name* » compare deux noms, jamais deux `cardId` — deux impressions d'une carte en ont deux. `null`
     * pour une carte inconnue (un token sans définition au corpus), qui ne partage le nom de personne.
     */
    public function nameOf(CardInstance $card): ?string;

    /**
     * <a id="le-cout-imprime"></a>
     * **356 / 163 — le coût IMPRIMÉ de cette carte**, tel que `CardCost::printed()` l'écrit.
     *
     * La lecture existait déjà, à l'autre bout : `RiftboundPlayableCards::costOf()` la fait pour
     * une carte de la MAIN, depuis la ligne que le corpus décrit. Elle entre ici parce qu'une
     * carte jouée **par un effet** (420.3) n'est pas dans une main décrite — elle est au Trash, et
     * seul ce contrat sait interroger le corpus depuis `Game/` (§7.3).
     *
     * **Un coût nul est un fait et jamais un aveu** : une carte que le corpus ne décrit pas rend
     * `CardCost::printed(null, null)`, c'est-à-dire gratuit, ce qui est la stance de `mightOf()`
     * `#null` inversée — et c'est sans conséquence, la 358.2 vérifiant de toute façon ce que le
     * pool couvre.
     */
    public function printedCostOf(CardInstance $card): CardCost;

    /**
     * <a id="les-tags"></a>
     * **150.2 — les TAGS imprimés de cette carte** (`equipment`, `noxus`…), et jamais ses types.
     *
     * Elle existe pour un seul appelant et pour une seule raison, comme `cardTypesOf()` : la
     * 821.1.c fait d'un tag un critère de désignation (« *a Card you control with the Equipment
     * tag* »), et `Game/` ne lit pas le corpus. Les deux lectures sont **séparées** alors que la
     * même table les porte — une carte y a une ligne `unit` de catégorie `cardType` et une ligne
     * `noxus` de catégorie `tag` — parce que les confondre ferait d'un type un tag et
     * réciproquement, ce que la 150.2 distingue.
     *
     * **`[]` pour une carte inconnue**, et un filtre de tag en tire une non-correspondance : ne
     * pas admettre est le côté sûr d'une désignation, comme partout ici.
     *
     * @return list<string>
     */
    public function tagsOf(CardInstance $card): array;

    /**
     * <a id="letat-dentree"></a>
     * **359.2.c / 359.2.d — l'ÉTAT D'ENTRÉE que cette carte écrit sur elle-même**, ou `null`
     * quand elle n'en écrit aucun.
     *
     * `null` est le **défaut de la règle** et jamais un aveu : une unité entre épuisée (359.2.c),
     * un Gear non-Unit entre prêt (359.2.d), et une carte que la source ne connaît pas rend `null`
     * elle aussi — ce qui la laisse exactement sous ce défaut. C'est la stance du `null` de
     * `mightOf()` `#null` : ne pas savoir décrire un objet n'autorise pas à changer son état.
     *
     * **Une caractéristique imprimée et pas une couche**, ce qui la distingue des quatre lectures
     * qui précèdent : elle n'entre dans aucun calcul de la 479 et n'est lue qu'**une fois**, au
     * seul instant où une carte entre sur le Board (`PlayCard` `#etat-dentree`). Un état d'entrée
     * relu plus tard ne voudrait rien dire — la 805.6 dit « *does not enter exhausted **and then**
     * become ready* », donc la question ne se pose qu'à l'entrée.
     */
    public function entryStateOf(CardInstance $card): ?EntryState;

    /**
     * <a id="les-accords-dentree"></a>
     * **363 / 740.1.a — ce que la passive de cette carte dit de l'état d'entrée des AUTRES**,
     * ou `[]`.
     *
     * Elle est à `entryStateOf()` ce que `friendlyGrants()` est à `empoweredGrants()` : la
     * première dit ce qu'une carte écrit sur **elle-même**, celle-ci ce qu'elle écrit sur la
     * population qu'elle vise — et le site d'entrée balaie le Board du contrôleur pour les
     * collecter ({@see FriendlyEntryState} `#option-a`).
     *
     * `[]` pour une carte inconnue ou dont la forme n'est pas lisible : la stance de
     * `friendlyGrants()` — ne pas savoir décrire n'autorise pas à accorder.
     *
     * @return list<FriendlyEntryState>
     */
    public function entryStateGrants(CardInstance $card): array;

    /**
     * <a id="le-lieu-dentree"></a>
     * **187.9 / 369.3 — la carte du Battlefield-jeton que cette unité ajoute au Board en entrant, et
     * où elle entre alors**, ou `null` (task-184, `Baron Nashor`).
     *
     * Comme `entryStateOf()`, une caractéristique imprimée lue UNE fois, au seul instant où la carte
     * entre (`PlayCard` `#le-lieu-ajoute`). `null` est le défaut de la règle : l'unité entre à la
     * Location choisie à l'étape 2 (355.2.a, 359.2.c).
     */
    public function entryLocationTokenOf(CardInstance $card): ?string;
}
