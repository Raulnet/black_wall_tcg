<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **Les caractéristiques d'un objet en jeu, recalculées à chaque lecture** — le composant que
 * `UnitMight` `#pourquoi-une-couture` réservait depuis la task-05, et que
 * `docs/PROJECT_GUIDELINES.md` §7.3 décrit depuis le premier jour.
 *
 * ```
 * 475.    Some effects change the characteristics of objects. These are applied in layers.
 * 479.    Layers are applied in the following order:
 * 479.2.      Trait-Altering Effects
 * 479.3.      Ability-Altering Effects
 * 479.4.      Arithmetic
 * 142.4.b Lethal Damage for a Unit is a non-zero amount greater than or equal to that Unit's
 *         Might.
 * ```
 *
 * <a id="vide"></a>
 * ## Il était VIDE, et c'est ce que la tranche 0 avait livré
 *
 * Il ne connaissait que la **couche 0** — ce que la carte imprime — et rendait donc exactement ce
 * que `RiftboundPrintedCharacteristics` rendait avant lui. Ce n'était pas une étape ratée : le livrable de
 * cette tranche-là était la **couture**, et sa preuve est que rien ne bougeait. `make test`, les
 * scénarios rejouables et les trente parties CPU vs CPU de `.agent/mesures.md#duree-cpu-16` étaient
 * reproduits au chiffre près, ce qui est le seul contrôle capable de dire qu'un branchement n'a
 * rien changé — un test qui affirmerait « la Might vaut 3 » passerait aussi bien avec les deux
 * implémentations et ne prouverait rien du câblage.
 *
 * <a id="assault-et-shield"></a>
 * ## Il APPLIQUE Assault et Shield depuis la tranche 1 (2026-08-25)
 *
 * ```
 * 807.1.b. Assault means "While I am an attacker, I have +X [M]".
 * 814.1.b. Shield means "While I am a defender, I have +X [M]".
 * 807.1.d.1. …for as long as it has the attacker designation.
 * 479.4.e. Within Arithmetic, increases are applied before decreases.
 * ```
 *
 * C'est la première couche que ce résolveur porte, et c'est celle qui **ne demande aucun état** :
 * les trois entrées du calcul sont déjà sur le plateau — la Might imprimée (couche 0), la valeur
 * imprimée du mot-clef (couche 0 elle aussi, `PrintedCharacteristics` `#mots-clefs`) et la
 * **désignation** que le Cleanup pose à sa sous-étape 323.2. Aucun `SCHEMA_VERSION` ne monte, ce
 * qui est la conséquence n°1 du principe qui découpe la task-23 : une caractéristique se dérive,
 * un effet se stocke, et il n'y a ici aucun effet.
 *
 * **L'ordre de la 479.4.e est LU alors qu'il ne trie rien**, et c'est délibéré : Assault et Shield
 * ne sont que des hausses, donc les appliquer dans le désordre donnerait le même total
 * aujourd'hui. Écrire la boucle « hausses d'abord » maintenant est ce qui fera de la première
 * baisse (tranche 2, `operation: decrease`) un ajout et non une reprise — le même argument que la
 * task-16 a fait valoir en plaçant le ciblage à l'étape 2 du Process of Play avant de savoir
 * appliquer la 356.2.a.2.
 *
 * Les couches suivantes sont arrivées chacune avec son producteur et dans cet ordre : les Buffs
 * (701-704) à la tranche 3 (`#buff`), la couche **Ability** et le point fixe de la 478 à la
 * tranche 4 (`#ability`, `#point-fixe`).
 *
 * <a id="point-fixe"></a>
 * ## Le point fixe de la 478, et pourquoi il se referme en UN passage aujourd'hui
 *
 * ```
 * 478.   Effects are applied repeatedly until all effects have been applied at least once and no
 *        changes to the characteristics of Game Objects occur.
 * 478.2. An effect is only applied once per iteration…
 * 478.3. If an effect is applied and changes the characteristics of an object such that another
 *        effect would begin or cease applying, the process recurs.
 * 478.4. Example: Fiora, Victorious reads "While I'm Mighty, I have Deflect, Ganking, and Shield."
 *        …a Buff brings her to 5 Might, which is Mighty, so the Ability layer is re-evaluated and
 *        she gains Shield; Arithmetic then applies again.
 * ```
 *
 * La boucle est écrite, **bornée** (`MAX_PASSES`, un plafond qui lève comme celui de la 322), et
 * elle se referme au second passage : ce que la 478.3 décrit est une couche qui **cesse ou
 * commence** de s'appliquer, donc une condition à relire, et rien n'en porte. `ActiveEffect` n'a
 * aucun champ de condition (`#pas-d-attribut`), la seule forme du corpus est refusée par son nom
 * (`modifier:duration:while_condition`, 6 nœuds), et les passives de la 481 ne sont pas
 * exécutables (`unsupported_ability: static`, 134 cartes). La couche Ability est donc une fonction
 * de la seule liste des effets actifs, identique d'un passage à l'autre.
 *
 * **Elle est écrite quand même, et pour la raison de la 479.4.e à la tranche 1** : le jour où la
 * 478.4 aura un producteur, ce sera un `if` de plus dans `abilityLayer()` et non une reprise de
 * `of()`. Un test compte les passages plutôt que de le promettre en prose
 * (`LayersResolverTest::test_a_second_pass_changes_nothing_today`).
 *
 * **Ce que ça ne fait PAS** : la 478 n'est pas la 480-481 (la *dépendance* entre deux effets d'une
 * même couche), qui n'a pas davantage de producteur et n'a aucune branche ici (`#snapshotting`).
 *
 * <a id="arithmetique"></a>
 * ## Il applique les EFFETS ACTIFS depuis la tranche 2 (2026-08-25)
 *
 * ```
 * 479.4.e.1.a. Positive values, or increases, to Might are applied first.
 * 479.4.e.2.a. Negative values, or decreases, to Might are applied last.
 * 482.3.       Effects are applied such that the earliest Timestamp within each Layer and Sublayer
 *              applies first, followed by other Effects in that Layer and Sublayer in
 *              chronological order.
 * 710.         Units on the board are evaluated according to their current Might.
 * ```
 *
 * C'est la première couche de ce résolveur qui demande un **état** : un « *+2 [M] this turn* » joué
 * au tour 4 n'est écrit nulle part sur le plateau, donc il entre dans le snapshot
 * (`Boardgame` `#effets-actifs`, schéma **1.16**). Les deux sources d'Arithmetic sont désormais
 * lues **dans l'ordre de la règle** : les mots-clefs de désignation d'abord (des hausses), puis les
 * effets actifs, hausses avant baisses, chaque sous-couche dans l'ordre de la liste — qui *est* le
 * timestamp de la 482.
 *
 * <a id="trois-sources"></a>
 * ## Elles sont TROIS depuis la tranche 3 (2026-08-25) — le compteur de Buff
 *
 * ```
 * 703.   Each Buff individually contributes +1 Might to a Unit.
 * 704.   Buffs are Game Objects and may be referenced, counted, or affected by other effects.
 * ```
 *
 * La troisième entrée d'Arithmetic n'est ni un mot-clef imprimé ni un effet à durée : c'est un
 * **objet posé sur l'unité** (427), qui vaut +1 tant qu'il y est. Il se lit donc sur la
 * `CardInstance` comme une désignation et **jamais** dans la liste des effets actifs — voir
 * `#buff` pour les deux fautes de règle que le confondre produirait.
 *
 * Les trois sources sont des **hausses** ou des baisses de la même sous-couche, sommées dans
 * l'ordre de la 479.4.e. **Elles ne sont plus les seules entrées depuis la tranche 4** : la
 * première d'entre elles — la valeur d'un mot-clef de désignation — vient désormais de la couche
 * **Ability** (`#ability`) plutôt que du seul corpus, parce qu'un mot-clef peut être **accordé**.
 * La couche Trait (479.2), elle, attend toujours son producteur.
 *
 * <a id="quatre-sources"></a>
 * ## Elles sont QUATRE depuis la task-30 (2026-08-25) — le Might Bonus d'un attaché
 *
 * ```
 * 137.3.   A card's Might Bonus modulates the Might of the card to which the card that has the
 *          Might Bonus is Attached.
 * 435.1.d. The Top-Most Card has its Might modulated by the Might Bonus of all cards Attached.
 * ```
 *
 * La quatrième est la première à ne PAS se lire sur l'objet dont on calcule la Might : elle se lit
 * sur les cartes qui lui sont **attachées** (`Boardgame::attachedTo()`), donc c'est la seule source
 * qui ait besoin du plateau. Le régime, lui, est celui du Buff — une source recalculée à chaque
 * lecture, jamais un effet stocké —, et `#might-bonus` dit pourquoi le ⚖️ n°1 de la task-30 a
 * tranché ainsi.
 *
 * **C'est aussi la première dont le signe puisse être négatif** (137.1, « *an operator plus an
 * integer* »), donc la première qui traverse réellement les deux sous-couches de la 479.4.e.
 * Aucun Might Bonus négatif n'existe au corpus et le rangement par signe est écrit quand même,
 * `#bonus-signe`.
 *
 * <a id="jamais-negative"></a>
 * ## Ce qu'il rend n'est jamais négatif, et ce qu'il CALCULE peut l'être
 *
 * ```
 * 143.2.c.   If a unit's Might is ever less than 0, it is treated as 0 when referenced by spells
 *            and abilities, and when summing Might to be assigned as damage in the Combat Damage
 *            Step.
 * 143.2.c.1. Although the unit's Might is treated as 0, it is not 0. Effects that calculate Might
 *            increases and decreases use the actual value of the unit's Might.
 * ```
 *
 * Les deux lignes disent deux choses opposées et il faut les deux : la valeur **rendue** est bornée
 * à 0 (ses deux lecteurs sont exactement les deux cas que la 143.2.c nomme — la 142.4.b qui compare
 * aux dégâts, et la 467.2 qui somme), et le **calcul interne** ne l'est pas. Le bornage est donc
 * appliqué une seule fois, à la sortie, jamais entre deux effets : borner en cours de route ferait
 * qu'un `-4` puis un `+2` rendraient 2 là où la règle rend 0, et c'est précisément ce que la
 * 143.2.c.1 interdit.
 *
 * La 142.4.b garde son cas de bord et il tombe juste : « *a non-zero amount greater than or equal
 * to that Unit's Might* » — une unité à 0 Might meurt d'un seul point de dégât, jamais de zéro.
 *
 * <a id="snapshotting"></a>
 * ## Ce qu'il ne sait pas faire, et qui n'a aucun producteur
 *
 * | 475-482 | Ce que ça demanderait | Où c'est refusé |
 * |---|---|---|
 * | **480-481** la dépendance | deux effets d'une même couche dont l'un altère l'autre — l'exemple de la 481 est une **passive** (« *increased to 5 [M]* ») | aucune passive n'est exécutable (`unsupported_ability: static`, 134 cartes) |
 * | **482.2** le timestamp perdu quand un texte devient Inactive | savoir qu'un texte est actif, donc encore des passives | même ligne |
 *
 * Aucune des trois n'est approximée : elles n'ont pas de branche ici, et aucune n'a de forme au
 * corpus qui puisse les atteindre.
 *
 * <a id="le-snapshotting-est-ecrit"></a>
 * ## Le *snapshotting* (479.4.b) EST écrit depuis la task-92, et il ne se lit PAS ici
 *
 * ```
 * 479.4.b. When an arithmetic effect from a source that is not a passive ability has a limitation
 *          that applies, it is limited at the time of its application, and is "remembered" at that
 *          limited level for the duration of its effect.
 * ```
 *
 * Ce résolveur n'a pas gagné une ligne, et **c'est la propriété du mécanisme** : « *remembered* »
 * désigne un **montant**, que `ActiveEffect::$amount` portait déjà. La limitation se résout au
 * moment de POSER l'effet ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#snapshot`),
 * qui lit la Might courante par `of()` — donc par ce résolveur, en appelant sa question publique
 * plutôt qu'en ouvrant une seconde définition de « la Might de cette unité ».
 *
 * **L'ordre des sous-couches est ce qui rend le résultat juste sans une garde** : un effet
 * snapshotté est une baisse comme une autre (479.4.e.2), donc une hausse posée après ne le réveille
 * pas — la valeur est figée, et la Might remonte de la hausse au lieu de rester au plancher.
 *
 * <a id="look-back"></a>
 * ## Le *look-back* de la 359.3.e.13 est NOMMÉ et non résolu
 *
 * `Death from Below` (unl-186-219) lit « *Kill a unit at a battlefield. Then, if it **had** 3 [M]
 * or less…* ». Le passé du verbe est la 359.3.e.13 : la Might à lire est celle **au moment du
 * Kill**, or à l'instant où la seconde instruction s'exécute l'unité est au Trash, donc la 711
 * rend son imprimée et la 124.1 a fait tomber ses effets actifs. Une lecture de plus ne peut donc
 * pas répondre : il faudrait que le pas qui tue **retienne** la valeur qu'il a lue.
 *
 * Ce n'est pas un manque de cette tranche mais une conséquence exacte de ce qu'elle écrit, et la
 * carte reste refusée pour deux autres raisons (`unsupported_node: conditional`, `optional`). Ce
 * qui le débloquerait est une table de valeurs retenues par la résolution, à côté des cibles figées
 * que le `ChainItem` porte déjà — jamais une exception à la 711.
 *
 * <a id="pure"></a>
 * ## Une fonction pure, et surtout pas un cache
 *
 * `RiftboundPrintedCharacteristics` mémorise par `cardId` **parce que ce qu'il lit est du corpus** — une
 * donnée immuable pendant une requête (`#cache`). Ici il n'y a rien à mémoriser : ce qui entre
 * dans le calcul est l'état du plateau, qui change entre deux lectures et **pendant** un Cleanup
 * — la 322 le rejoue jusqu'au point fixe, et un Kill de la 323.4 modifie précisément ce qu'une
 * lecture suivante doit voir. Un cache y rendrait la valeur d'avant la mort d'une unité, sans
 * erreur et sans trace.
 *
 * C'est aussi ce qui garde les tests de `Game/` **sans base** : le résolveur ne fait aucun aller
 * en base lui-même, il pose une question à une source que l'appelant lui a donnée.
 *
 * <a id="hors-board"></a>
 * ## Hors du Board, la Might est l'imprimée — et c'est déjà le cas
 *
 * ```
 * 711.  While not on the Board, use the printed Might of the object to determine if it is Mighty.
 * ```
 *
 * La 711 le dit de Mighty, et c'est la même raison qui le rend vrai de toute lecture : un effet
 * qui modifie un objet du Board cesse de s'y appliquer quand l'objet en sort (359.3.e.12).
 *
 * **Elle est TENUE depuis la tranche 1**, là où la tranche 0 la rendait vraie par vacuité :
 * `ZoneId::isOnBoard()` (106, 107 contre 108) garde la boucle des couches, donc une unité au Trash
 * ou en main rend son imprimée quoi qu'elle porte. La garde est **écrite bien qu'elle soit
 * aujourd'hui redondante** — le Cleanup retire les désignations de tout ce qui n'est pas au
 * Battlefield du Combat (323.2.c), donc rien hors du Board n'en porte —, et c'est voulu : elle
 * répond à la règle et non à ce que le seul écrivain du moment fait.
 *
 * **Elle sert POUR DE BON depuis la tranche 2** : un `+2 [M] this turn` ne suit pas une unité au
 * Trash, et il tombe deux fois plutôt qu'une — ici à la lecture (la garde ci-dessous court-circuite
 * les couches) et au ménage suivant, qui le retire de la liste (124.1, `Cleanup` `#effets-tombes`).
 *
 * **Un compteur de Buff, lui, tombe une seule fois et à un troisième endroit** : la 705 (« *If a
 * Unit leaves play, remove all Buffs from it* ») est plus précise que la 124.1 et vise l'objet, que
 * `CardInstance::moveTo()` efface au franchissement de la ligne (`#705-ici`). La garde ci-dessous
 * le couvre déjà à la lecture, donc les deux disent la même chose — mais la 705 est celle qui rend
 * la 705.1 vraie (un Champion ne retrouve pas son Buff en revenant en Champion Zone), là où une
 * garde de lecture seule laisserait le compteur attendre son retour.
 * Les deux ne font pas double emploi : la première rend la **valeur** juste à l'instant même où la
 * carte change de zone, la seconde empêche l'effet de ressusciter si l'objet revenait sur le Board
 * — un `instanceId` survit à un changement de zone dans ce moteur, donc rien d'autre ne l'empêche.
 * Le look-back de la 359.3.e.13 est nommé plus bas (`#look-back`).
 *
 * @see PrintedCharacteristics ce qu'il enveloppe — la couche 0
 * @see MightKeyword           le vocabulaire fermé qu'il applique (807, 814)
 * @see AssignmentKeyword      815 — la seconde question, `hasTank()` (`#hasTank`, task-54)
 * @see UnitMight              les deux questions qu'il répond, et leurs lecteurs (Cleanup, Combat)
 */
final readonly class LayersResolver implements UnitMight
{
    /**
     * Le plafond de passages de la 478 (`#point-fixe`), et il **lève** plutôt que de rendre la
     * dernière valeur calculée.
     *
     * Trente-deux comme celui de la 322 (`Cleanup::MAX_ITERATIONS`), et pour la raison qui l'a
     * fixé là-bas : il ne borne pas un calcul légitime — deux passages suffisent aujourd'hui et
     * trois suffiraient à trois couches interdépendantes — il attrape une **boucle**, c'est-à-dire
     * deux effets qui se relanceraient l'un l'autre indéfiniment. Rendre un nombre dans ce cas
     * serait rendre la Might d'un tour de boucle arbitraire.
     */
    public const MAX_PASSES = 32;

    /** 479.4 — le balayage d'un montant COMPTÉ (`#le-compte-dune-passive`), sans Might. */
    private BoardPopulation $population;

    public function __construct(
        private PrintedCharacteristics $printed,
    ) {
        // 479.4 — le balayage qu'un montant COMPTÉ demande (`#le-compte-dune-passive`). Construit
        // ici plutôt qu'injecté : il ne lit que la couche 0, et lui donner un `UnitMight` ferait
        // rentrer ce résolveur dans sa propre boucle.
        $this->population = new BoardPopulation($printed);
    }

    /**
     * 142.4.b / 475-482 — la Might **courante** de cet objet, ou `null` si ce n'est pas une Unit.
     *
     * Aujourd'hui : la couche 0, la couche **Ability** (479.3, `#ability`), puis les **quatre**
     * sources d'Arithmetic (`#trois-sources`, `#quatre-sources`) — les désignations
     * (`#assault-et-shield`), le compteur de Buff (`#buff`), le Might Bonus des cartes attachées
     * (`#might-bonus`) et les effets actifs (`#arithmetique`). `null` reste « ce n'est pas une
     * Unit » et court-circuite tout le reste — un Gear qui porterait `[Shield 2]` n'a pas de Might
     * à augmenter, et lui en fabriquer une le rendrait tuable par la 323.4. **C'est aussi ce qui
     * tient la 137.3.b sans une garde** (`#137-3-b`).
     */
    public function of(Boardgame $game, CardInstance $card): ?int
    {
        $printed = $this->printed->mightOf($card);
        if ($printed === null) {
            return null;
        }

        // 711 / 359.3.e.12 — hors du Board, on lit l'imprimée (`#hors-board`).
        if (!$card->zone()->isOnBoard()) {
            return $printed;
        }

        $effects = $game->activeEffectsOn($card->instanceId);
        // 828.1.c / 442.1.a / 363 — les accords CONTINUS qui portent sur cet objet, lus **une fois
        // par calcul** et non par passage : ce que la 478 relance est l'application des couches, pas
        // la lecture du corpus (`#six-sources`). Le statut et le plateau sont relus à chaque appel
        // de `of()`, jamais mémorisés.
        $grants = $this->continuousGrants($game, $card);
        $mighty = $this->mightyGrants($game, $card);
        $might = $printed;

        // 478 — le point fixe (`#point-fixe`). Il part de l'imprimée, donc une unité que rien ne
        // modifie sort au premier passage sans rien recalculer.
        for ($pass = 1; $pass <= self::MAX_PASSES; ++$pass) {
            // <a id="la-might-de-la-passe"></a>
            // 478.3 / 478.4 — « *While I'm [Mighty]* » (`FriendlyGrant` `#tant-que-je-suis-mighty`) :
            // la couche Ability est re-vérifiée sur la Might de la passe PRÉCÉDENTE. Un buff qui
            // porte Fiora à 5 lui donne ses mots-clefs à la passe suivante, Shield s'y ajoute ensuite,
            // et un accord qui ne se rendrait vrai que par lui-même ne part jamais — l'exemple de la
            // règle, mot pour mot.
            $applied = $mighty !== [] && MightBound::mighty()->admits($might, null)
                ? [...$grants, ...$mighty]
                : $grants;
            $next = $this->applyLayers($game, $card, $printed, $effects, $applied);

            if ($next === $might) {
                return max(0, $next);
            }

            $might = $next;
        }

        throw new \LogicException(sprintf(
            'Rule 478: the layers never settled on a Might for "%s" in %d passes.',
            $card->instanceId,
            self::MAX_PASSES,
        ));
    }

    /**
     * **815 / 815.3 — cet objet a-t-il Tank ?**, la question de `UnitMight` `#hasTank`.
     *
     * ```
     * 815.2. Multiple instances of Tank are redundant.
     * 815.3. Tank … may be checked or referenced by other Game Effects.
     * ```
     *
     * <a id="hasTank"></a>
     * ## Les mêmes trois sources que la Might, sans la couche Arithmetic — 815.2 contre 807.2
     *
     * Tank n'a pas de X (`AssignmentKeyword` `#redondant-et-booleen`), donc il n'entre jamais dans
     * `abilityLayer()` — cette méthode boucle sur `MightKeyword::cases()` et un `AssignmentKeyword`
     * n'y répondrait à aucun `===` — ni dans `arithmetic()`, qui ne connaît que des sommes. La
     * question est un **constat**, pas un calcul : l'imprimé, un effet à durée de la couche Ability,
     * ou un accord continu (`continuousGrants()`, la même liste qu'`abilityLayer()` reçoit déjà).
     *
     * **`continuousGrants()` est réutilisée telle quelle**, et c'est ce qui répond au ⚖️ n°1 de la
     * task-54 : « *le prédicat lit l'imprimé + les accords continus de la couche Ability — les six
     * sources du résolveur, rien de neuf* ». Aucune boucle n'est dupliquée pour Tank ; celle qui
     * collecte déjà les passives amies et l'Empowered Ability sert deux questions au lieu d'une.
     *
     * **Hors du Board, seule la couche 0 répond** (711, `#hors-board`) : un objet qui a quitté le
     * Board n'a plus d'effet actif ni d'accord continu qui tienne (124.1, 442.2), donc l'imprimé est
     * la seule source qui reste — court-circuiter évite de construire `continuousGrants()` pour
     * une carte dont la question ne se pose plus.
     */
    public function hasTank(Boardgame $game, CardInstance $card): bool
    {
        return $this->hasAssignmentKeyword($game, $card, AssignmentKeyword::Tank);
    }

    /**
     * **826 / 826.6 — cet objet a-t-il Backline ?** (task-148), la même question que `hasTank()`
     * posée sur le jumeau inversé, par les mêmes trois sources (`#hasTank`).
     */
    public function hasBackline(Boardgame $game, CardInstance $card): bool
    {
        return $this->hasAssignmentKeyword($game, $card, AssignmentKeyword::Backline);
    }

    /**
     * 142.4.c (task-193) — `UnitMight` `#tout-degat-suffit` : un objet du Board que `$seat` contrôle porte-t-il
     * la passive qui rend létal tout dégât de son contrôleur ? Relue à chaque question (363) : une source
     * partie cesse d'altérer le létal sans qu'aucun chemin ait rien à retirer.
     */
    public function killedByAnyDamageOf(Boardgame $game, CardInstance $unit, int $seat): bool
    {
        if ($unit->controllerIndex() === $seat) {
            return false;
        }

        $objects = [];

        foreach ($game->players() as $player) {
            $objects = [...$objects, ...$player->base->cards()];
        }

        foreach ($game->battlefields() as $battlefield) {
            $objects = [...$objects, ...$battlefield->units->cards()];
        }

        foreach ($objects as $object) {
            if ($object->controllerIndex() === $seat && $this->printed->killsEnemiesWithAnyDamage($object->cardId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="ignorer-a-lassignation"></a>
     * **815.1.c / 826.4 (task-194) — `$seat` ignore-t-il `$keyword` en assignant les dégâts de Combat au
     * Battlefield `$battlefieldIndex` ?** Un objet du Board qu'il contrôle porte la passive (« *You ignore
     * [Tank] while assigning combat damage here* », `PrintedCharacteristics` `#les-mots-clefs-dassignation-ignores`)
     * — ce Battlefield-là quand la passive dit « *here* », n'importe lequel sinon. Relue à chaque assignation
     * (363) : une source partie cesse d'exempter sans qu'aucun chemin ait rien à retirer.
     */
    public function ignoresAssignmentKeyword(
        Boardgame $game,
        int $seat,
        int $battlefieldIndex,
        AssignmentKeyword $keyword,
    ): bool {
        $here = $game->battlefieldAt($battlefieldIndex)->units->cards();
        $everywhere = $here;

        foreach ($game->players() as $player) {
            $everywhere = [...$everywhere, ...$player->base->cards()];
        }

        foreach ($game->battlefields() as $index => $battlefield) {
            $everywhere = $index === $battlefieldIndex
                ? $everywhere
                : [...$everywhere, ...$battlefield->units->cards()];
        }

        foreach ($everywhere as $object) {
            if ($object->controllerIndex() !== $seat) {
                continue;
            }

            foreach ($this->printed->ignoredAssignmentKeywords($object->cardId) as [$ignored, $onlyHere]) {
                if ($ignored === $keyword && (!$onlyHere || in_array($object, $here, true))) {
                    return true;
                }
            }
        }

        return false;
    }

    /** L'imprimé, un effet à durée de la couche Ability, puis un accord continu (`#hasTank`). */
    private function hasAssignmentKeyword(Boardgame $game, CardInstance $card, AssignmentKeyword $keyword): bool
    {
        if ($this->printed->hasKeyword($card, $keyword)) {
            return true;
        }

        if (!$card->zone()->isOnBoard()) {
            return false;
        }

        foreach ($game->activeEffectsOn($card->instanceId) as $effect) {
            if ($effect->layer === EffectLayer::Ability && $effect->keyword === $keyword) {
                return true;
            }
        }

        foreach ($this->settledGrants($game, $card) as $grant) {
            if ($grant->layer === EffectLayer::Ability && $grant->keyword === $keyword) {
                return true;
            }
        }

        return false;
    }

    /**
     * **809.1.b.2 / 809.2 — la Deflect Value COURANTE de cet objet**, `0` quand rien ne la lui
     * donne.
     *
     * ```
     * 809.1.b.3. If X is omitted, it is presumed to be 1.
     * 809.2.     If a Game Object has Deflect, or has been granted Deflect, and is granted Deflect
     *            by an additional source, the Deflect Value of all granted Deflect keywords is
     *            summed.
     * 809.3.     Deflect … is a characteristic of the permanent and may be checked or referenced
     *            by other Game Effects.
     * ```
     *
     * <a id="huit-sources"></a>
     * ## Elle est ici et pas dans `KeywordsResolver`, et le motif est `#jamais-deux-listes`
     *
     * Le cadrage de la task-91 la posait sur `KeywordsResolver`, et c'était le mauvais côté de la
     * frontière que `KeywordsResolver` `#pourquoi-pas-le-layersresolver` trace lui-même : cette
     * classe-là **constate** (810.2, un booléen), celle-ci **somme** (807.2) — et la 809.2 est une
     * somme, mot pour mot. Surtout, les trois passives du corpus qui accordent `[Deflect]` sont des
     * passives AMIES (363), que `KeywordsResolver` ne lit pas et avoue ne pas lire
     * (`#pas-la-passive-amie`) : y répondre aurait demandé d'y recopier le balayage de
     * `friendlyGrants()`, c'est-à-dire une seconde collecte à tenir d'accord avec celle-ci.
     *
     * `continuousGrants()` est donc réutilisée **telle quelle**, exactement comme `hasTank()`
     * (`#hasTank`) le fait depuis la task-54 : les trois lecteurs continus (363 amis, 824 Level,
     * 828 Empowered) et les effets à durée de la couche Ability, sans une boucle de plus.
     *
     * <a id="pas-une-might"></a>
     * ## Elle ne relance PAS le point fixe de la 478
     *
     * Deflect n'entre dans aucune Might : `abilityLayer()` boucle sur `MightKeyword::cases()` et
     * compare par `===`, donc un `AdditionalCostKeyword` accordé n'y répond à rien
     * (`AdditionalCostKeyword` `#pas-lue-par-le-resolveur-de-might`). Cette lecture est un
     * **constat de caractéristique** (809.3) qui se trouve porter un nombre, pas un calcul de
     * couche — d'où l'absence de boucle et de plafond.
     *
     * <a id="hors-board"></a>
     * ## Hors du Board, seule la couche 0 répond — et c'est ce que la 355.9.a.2 demandait
     *
     * Un objet qui n'est pas sur le Board n'a ni effet actif ni accord continu qui tienne (124.1,
     * 363, 442.2), donc l'imprimé est la seule source qui reste — la stance de `hasTank()` et de
     * `of()` `#hors-board`. C'est aussi ce qui rend le ⚖️ n°2 de la task-91 vrai sans une branche
     * d'appelant : la cible d'un « *Counter a spell* » est un **Chain Item** (355.9.a.2, 426), une
     * carte à laquelle aucune couche ne s'applique, et elle taxe donc son Deflect imprimé.
     */
    public function deflectValueOf(Boardgame $game, CardInstance $card): int
    {
        return $this->keywordValueOf($game, $card, AdditionalCostKeyword::Deflect);
    }

    /**
     * <a id="disarm-value"></a>
     * **831.1.c.2 / 831.2 — la Disarm Value COURANTE de cette unité** (task-223), `0` quand rien ne la lui donne.
     *
     * ```
     * 831.1.c.3. If X is omitted, it is presumed to be 1.
     * 831.1.d.1. Regardless of how many instances of the Disarm keyword a unit has, it will only trigger once using
     *            the total Disarm Value.
     * 831.2.     If a Unit has Disarm, or has been granted Disarm, and is granted Disarm by an additional source, the
     *            Disarm Value of all granted Disarm keywords is summed.
     * ```
     *
     * La 831.2 est la 809.2 mot pour mot, donc la lecture est celle de `deflectValueOf()` (`#huit-sources`) : l'imprimé
     * (831.1.c.3 : un X omis vaut 1), les effets à durée de la couche Ability et les accords continus — dont la passive
     * AMIE de `Clanging Sentry` (« *Your Mechs have [Disarm]* », 363). Un constat de caractéristique (831.3), jamais une
     * Might (`#pas-une-might`) ; hors du Board, seule la couche 0 répond (`#hors-board`).
     */
    public function disarmValueOf(Boardgame $game, CardInstance $card): int
    {
        return $this->keywordValueOf($game, $card, TriggeredKeyword::Disarm);
    }

    /**
     * <a id="la-valeur-dun-mot-clef"></a>
     * **807.2 / 809.2 / 814.2 — la valeur SOMMÉE d'un mot-clef qui en porte une** (task-164) : la
     * lecture de `#deflect` écrite pour X, que « *deal damage equal to my [Assault]* » (`Lucian,
     * Gunslinger`) demande sur `[Assault]`. Même somme que la couche Ability (`#ability`) — imprimé,
     * effets à durée, accords continus —, mais un CONSTAT et non une Might : elle ne relance pas le
     * point fixe de la 478 (`#pas-une-might`).
     */
    public function keywordValueOf(
        Boardgame $game,
        CardInstance $card,
        MightKeyword|AdditionalCostKeyword|TriggeredKeyword $keyword,
        bool $readsAnother = true,
    ): int {
        // 809.1.b.3 — l'implicite est résolu à la couche 0, comme celui d'`[Assault]`
        // (`PrintedCharacteristics` `#mots-clefs`) : `null` veut dire « la carte ne le porte pas »,
        // et c'est le neutre de la somme de la 809.2.
        $total = $this->printed->keywordValue($card, $keyword) ?? 0;

        if (!$card->zone()->isOnBoard()) {
            return $total;
        }

        // 807.2 / 809.2 / 814.2 (task-190) — le texte présent N fois porte N instances de la valeur
        // imprimée (`TextCopies` `#la-source-unique`).
        $total *= TextCopies::of($game, $card, $this->printed);

        // 479.3 — un accord à durée, posé par un effet « this turn ». Aucune carte du corpus n'en
        // pose aujourd'hui (task-91, hors périmètre nommé) ; la boucle est écrite parce que le
        // schéma 1.40 rend le payload portable et qu'un lecteur manquant serait le silence que
        // `#un-seul-lecteur` refuse.
        foreach ($game->activeEffectsOn($card->instanceId) as $effect) {
            if ($effect->layer === EffectLayer::Ability && $effect->keyword === $keyword) {
                // 479.3.b (task-214) — un X lu sur un autre mot-clef, relu ici (`#un-x-lu-sur-un-autre`) ; la lecture
                // imbriquée ignore les X de cette sorte, ce qui borne la récursion à un cran.
                $total += $effect->valueOf === null ? $effect->amount
                    : ($readsAnother ? $this->keywordValueOf($game, $card, $effect->valueOf, false) : 0);
            }
        }

        // 363 / 824 / 828 — les trois lecteurs continus, dans la même liste que la Might et Tank.
        foreach ($this->settledGrants($game, $card) as $grant) {
            if ($grant->layer === EffectLayer::Ability && $grant->keyword === $keyword) {
                $total += $grant->amount;
            }
        }

        return $total;
    }

    /**
     * **479 — un passage complet, dans l'ordre du règlement** : la couche Ability, puis
     * l'Arithmetic qui lit ce qu'elle a produit.
     *
     * L'ordre n'est pas décoratif et c'est ce qui rend le point fixe utile : la 807.2 somme la
     * valeur d'un mot-clef **imprimé** et celle d'un mot-clef **accordé**, donc l'Arithmetic ne
     * peut pas savoir combien vaut `[Assault]` avant que la 479.3 n'ait fini de répondre.
     *
     * @param list<ActiveEffect>    $effects
     * @param list<ContinuousGrant> $grants  828.1.c — déjà filtrés par le statut (`#cinq-sources`)
     */
    private function applyLayers(
        Boardgame $game,
        CardInstance $card,
        int $printed,
        array $effects,
        array $grants,
    ): int {
        // 479.2 — la couche Trait POSE la base, que les deux suivantes modifient (`#la-couche-trait`).
        $base = $this->traitLayer($effects) ?? $printed;

        // 479.3
        $keywords = $this->abilityLayer($card, $effects, $grants, TextCopies::of($game, $card, $this->printed));
        // 479.3.b (task-214) — un X lu sur un AUTRE mot-clef de la cible, ajouté une fois la couche lue (`#un-x-lu-sur-un-autre`).
        $keywords = $this->valuesReadOnAnother($game, $card, $effects, $keywords);

        // 479.4.e — les hausses en entier, puis les baisses. Le calcul n'est PAS borné entre les
        // deux : c'est la 143.2.c.1, et le bornage a lieu une seule fois, à la sortie
        // (`#jamais-negative`).
        $might = $base
            + $this->keywordIncreases($card, $keywords)
            + $this->buffIncrease($card)
            + $this->mightBonus($game, $card, ModifierOperation::Increase)
            + $this->arithmetic($effects, ModifierOperation::Increase)
            + $this->continuous($grants, ModifierOperation::Increase)
            + $this->mightBonus($game, $card, ModifierOperation::Decrease)
            + $this->arithmetic($effects, ModifierOperation::Decrease)
            + $this->continuous($grants, ModifierOperation::Decrease);

        return $this->bounded($grants, $might);
    }

    /**
     * <a id="la-couche-trait"></a>
     * **479.2 — la Might POSÉE par un effet actif**, ou `null` quand aucun n'en pose (task-149).
     *
     * ```
     * 479.2.a. This layer deals with effects that grant, remove, or replace inherent traits of
     *            Game Objects. Name Supertype Type Tags Controller Cost Domain Base Might …
     * 480.1.     … dependency …
     * ```
     *
     * **La couche vient en PREMIER** (479) : elle remplace l'imprimée, puis la couche Ability et
     * l'Arithmetic s'appliquent sur ce qu'elle a posé — « *4* » puis « *+1 [M]* » donnent 5.
     *
     * <a id="la-derniere-posee-gagne"></a>
     * **Deux effets qui posent la Might : la DERNIÈRE posée gagne** (482, le timestamp) — c'est le
     * seul ordre que le plateau porte, `activeEffects` étant rangé dans l'ordre de pose, et aucune
     * dépendance de la 480-481 n'a d'occupant qui le contredirait. Le nombre posé est un fait
     * ARRÊTÉ à l'application (la 479.4.b lue pour un sort, `EffectExecutor` `#snapshot`) : rien ne
     * se relit ici, donc le point fixe de la 478 n'est pas relancé.
     *
     * @param list<ActiveEffect> $effects
     */
    private function traitLayer(array $effects): ?int
    {
        $set = null;

        foreach ($effects as $effect) {
            if ($effect->layer === EffectLayer::Trait && $effect->operation === ModifierOperation::SetTrait) {
                $set = $effect->amount;
            }
        }

        return $set;
    }

    /**
     * <a id="le-plancher-dune-passive"></a>
     * **479.4.b lue à l'envers — la baisse d'une PASSIVE bornée par un plancher**, appliquée en
     * DERNIER et relue à chaque passe du point fixe (`FriendlyGrant` `#un-plancher`, task-148).
     *
     * ```
     * 479.4.b. When an arithmetic effect from a source that is not a passive ability has a
     *          limitation that applies, it is limited at the time of its application …
     * ```
     *
     * La règle ne SNAPSHOTTE que ce qui n'est pas une passive (`EffectExecutor` `#snapshot`) ; une
     * passive se relit, donc sa limitation aussi : la baisse vaut `min(X, Might − minimum)` sur la
     * Might d'avant elle, recalculée à chaque passe. Elle se lit APRÈS toutes les autres baisses,
     * parce qu'un plancher dit « *pas en dessous de 1* » de ce que l'objet vaut, et c'est la seule
     * lecture qui ne dépende pas d'un ordre que la 482 ne fixe pas entre deux sommes. Une Might
     * déjà sous le plancher ne baisse pas de ce fait (la 479.4.c écrit « *by 0 instead* »).
     *
     * @param list<ContinuousGrant> $grants
     */
    private function bounded(array $grants, int $might): int
    {
        foreach ($grants as $grant) {
            if ($grant->minimum !== null) {
                $might -= max(0, min($grant->amount, $might - $grant->minimum));
            }
        }

        return $might;
    }

    /**
     * `FriendlyGrant` `#tant-que-je-suis-mighty` — les accords à SOI que « *While I'm [Mighty]* »
     * conditionne, que la collecte ordinaire écarte (`timesReached()`) et que `of()` n'ajoute que sur
     * une Might de 5 ou plus (`#la-might-de-la-passe`). `[]` hors du Board (363).
     *
     * @return list<ContinuousGrant>
     */
    private function mightyGrants(Boardgame $game, CardInstance $card): array
    {
        if (!$card->zone()->isOnBoard()) {
            return [];
        }

        $grants = [];

        // 136.2.c (task-190) — chaque exemplaire du texte accorde (`TextCopies` `#la-source-unique`).
        $copies = TextCopies::of($game, $card, $this->printed);

        foreach (TextCopies::repeat($this->printed->friendlyGrants($card), $copies) as $friendly) {
            if ($friendly->whileSourceMighty) {
                $grants[] = $this->counted($game, $friendly->grant, $card);
            }
        }

        return $grants;
    }

    /**
     * Les accords continus TELS QU'ILS S'APPLIQUENT une fois la Might arrêtée — ceux de
     * `continuousGrants()`, plus ceux de « *While I'm [Mighty]* » quand la Might finale l'est.
     * Les lecteurs d'un mot-clef (Tank, Backline, Deflect, une permission) passent par là.
     *
     * @return list<ContinuousGrant>
     */
    private function settledGrants(Boardgame $game, CardInstance $card): array
    {
        $grants = $this->continuousGrants($game, $card);
        $mighty = $this->mightyGrants($game, $card);

        if ($mighty !== [] && MightBound::mighty()->admits($this->of($game, $card), null)) {
            return [...$grants, ...$mighty];
        }

        return $grants;
    }

    /**
     * **828.1.c / 363 — les accords CONTINUS qui portent sur cet objet**, ou `[]`.
     *
     * <a id="six-sources"></a>
     * ## Elles sont SIX depuis la task-43 (tranche 2) — la passive d'un AMI
     *
     * ```
     * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
     * 740.1.a. A "friendly" object is an object controlled by the same player.
     * ```
     *
     * La sixième est la première qui **ne se lise pas sur cet objet-ci** : elle est écrite sur une
     * AUTRE carte — « *Other friendly units have +1 [M] here* » —, donc elle demande le plateau
     * pour savoir qui la porte. C'est la seconde source de tout ce résolveur à en avoir besoin
     * après le Might Bonus d'une carte attachée (`#might-bonus`), et les deux le demandent pour la
     * même raison : ce qui module la Might d'un objet n'est pas toujours écrit dessus.
     *
     * **Le régime ne bouge pas d'un mot** : une source **relue** à chaque calcul, jamais un
     * `ActiveEffect` posé (`ContinuousGrant` `#derive-jamais-stocke`). Il est même plus fort ici
     * qu'à la cinquième : ce qui la fait cesser n'est pas un statut mais un **déplacement** — la
     * source quitte le Board (363), ou l'un des deux change de Location (359.3.f.1) —, et aucun
     * chemin de Move n'a donc à retirer quoi que ce soit. **Zéro schéma ne monte**,
     * `Boardgame::SCHEMA_VERSION` reste à **1.26**.
     *
     * <a id="cinq-sources"></a>
     * ## Elles étaient CINQ depuis la task-41 (tranche 3) — l'Empowered Ability
     *
     * ```
     * 363.       Passive Abilities apply as long as their source is on the board.
     * 442.1.a.   Empowered is a binary state. A Game Object is Empowered or it isn't.
     * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
     *            this card gains '[Text]'."
     * ```
     *
     * La cinquième est la première à traverser **les deux couches à la fois** : le même
     * `[Empowered] >` peut accorder « *+1 [M]* » (479.4) et « *[Assault 2]* » (479.3), et
     * `ContinuousGrant` `#coherence` est ce qui garantit qu'un accord ne se range pas dans la
     * mauvaise. Les quatre précédentes n'en touchaient qu'une chacune.
     *
     * **Le régime est celui du Might Bonus** (⚖️ n°1 de la task-30) : une source **relue** à chaque
     * calcul, jamais un `ActiveEffect` posé. Le motif est un cran plus fort ici que là-bas —
     * `ActiveEffect` `#pas-d-attribut` écrit qu'une **condition** « *se réévalue, donc elle demande
     * que quelque chose la relise à chaque lecture* », et c'est exactement ce qui se passe : le
     * statut peut tomber (124.1, un changement de zone) sans qu'aucun chemin n'ait à retirer quoi
     * que ce soit.
     *
     * **Le statut est lu ICI et jamais dans la source**, ce qui est la même frontière que la
     * désignation : `PrintedCharacteristics::empoweredGrants()` rend ce que la carte **imprime**,
     * et c'est le résolveur qui sait lire un plateau (`PrintedCharacteristics` `#condition`).
     *
     * **Elles ne relancent PAS le point fixe de la 478**, et c'est ce qui les distingue de la
     * couche Ability : un accord continu ne dépend d'aucune valeur calculée — la condition de la
     * cinquième est un booléen de l'objet, et les prédicats de la sixième sont une **Location**
     * (141.1.a.1), un **contrôleur** (740.1.a), une lecture de la couche 0 (« est-ce une Unit ? »),
     * un **tag imprimé** (150.2, task-113) et un lien d'**attache** (719). Aucun n'est une Might.
     * Le nombre de passages ne bouge donc pas d'une tranche à l'autre, ce qu'un test tient par
     * l'espion plutôt que par la valeur.
     *
     * @return list<ContinuousGrant>
     */
    private function continuousGrants(Boardgame $game, CardInstance $card): array
    {
        $grants = [...$this->friendlyGrants($game, $card), ...$this->levelGrants($game, $card)];

        // 442.1.a — un état binaire, lu sur l'objet. Sans lui, l'Empowered Ability serait la seule
        // capacité de ce moteur qui s'applique sans condition (828.1.c).
        if ($card->isEmpowered()) {
            // 828.1.b.1 — « *this card gains* » : la source d'un accord Empowered est la carte
            // elle-même, donc un compte s'y lit relativement à elle.
            $copies = TextCopies::of($game, $card, $this->printed);

            foreach (TextCopies::repeat($this->printed->empoweredGrants($card), $copies) as $grant) {
                $grants[] = $this->counted($game, $grant, $card);
            }
        }

        return $grants;
    }

    /**
     * <a id="le-compte-dune-passive"></a>
     * **479.4 / 478 — « *I have +1 [M] for each friendly gear* »**, résolu ICI et nulle part ailleurs.
     *
     * ```
     * 478.    The layers are applied repeatedly until all effects operating on objects have been
     *         applied once and no changes have been processed.
     * 479.4.  Arithmetic … the mathematics of increasing and decreasing the numeric values.
     * ```
     *
     * **Un accord COMPTÉ redevient un accord ORDINAIRE** : le produit est calculé et l'objet rendu
     * ne porte plus de population, donc les trois lecteurs de `ContinuousGrant::$amount` — la somme
     * de la 479.4, la Deflect Value (809.2) et la couche Ability — n'ont pas une ligne de plus.
     * C'est ce qui a permis de ne rien changer à `continuous()`, `deflectValueOf()` ni
     * `abilityLayer()`.
     *
     * **Le compte est relu à CHAQUE passe du point fixe**, comme la condition d'une passive (363) et
     * comme un accord de niveau (824.1.c) — et il ne le relance pas, parce que ce qu'il lit n'est
     * jamais une Might : `DerivedAmountShape` `#la-borne-de-la-476` le refuse par son nom à la
     * compilation, et {@see BoardPopulation} `#la-might-est-optionnelle-et-son-absence-leve` LÈVE
     * si une contrainte en portait une malgré tout.
     *
     * **Le balayage n'est PAS celui des cibles** ({@see \App\Plugin\Riftbound\Game\Effect\AffectedObjects}),
     * et c'est une nécessité et non un choix : cet énumérateur-là lit une Might courante pour le
     * surcoût d'un `[Deflect]`, donc l'appeler d'ici ferait rentrer le résolveur dans sa propre
     * boucle. {@see BoardPopulation} est celui qui répond sans Might, et c'est exactement pourquoi
     * son résolveur est optionnel.
     */
    private function counted(Boardgame $game, ContinuousGrant $grant, CardInstance $source): ContinuousGrant
    {
        if ($grant->playerStat !== null) {
            // 194 / 740.1.a — « *your points* » : le CONTRÔLEUR de la source, lu maintenant, comme
            // l'XP d'un `[Level N]` (824.1.c.1) — un changement de contrôleur est vrai sans une ligne.
            return new ContinuousGrant(
                $grant->layer,
                $grant->operation,
                $grant->keyword,
                $grant->amount * $grant->playerStat->valueFor($game, $source->controllerIndex(), $source->instanceId),
            );
        }

        if ($grant->population === null) {
            return $grant;
        }

        $found = $this->population->matching(
            $game,
            $source->controllerIndex(),
            $source->instanceId,
            $grant->population,
        );

        return new ContinuousGrant(
            $grant->layer,
            $grant->operation,
            $grant->keyword,
            // 359.3.f.2.a — « *here* » sans référent rend `null` : le compte vaut alors zéro,
            // c'est-à-dire un accord qui n'ajoute rien plutôt qu'un nombre inventé.
            $grant->amount * count($found ?? []),
        );
    }

    /**
     * <a id="un-mot-clef-accorde-a-une-population"></a>
     * **479.3 / 363 — cet objet reçoit-il ce mot-clef d'une passive du Board ?** (task-149)
     *
     * ```
     * 479.3. … Example: A permanent has the ability "Other friendly units have [Vision]."
     * ```
     *
     * La question de `KeywordsResolver::has()` pour une permission (810, 822) ou une capacité
     * synthétisée (816, 817, 821), posée à la **même** collecte que la couche Ability : les
     * sources, leur camp et les sept clauses de `timesReached()` ne s'écrivent qu'ici. Deux
     * lectures de « qui reçoit cette passive » auraient divergé au premier champ ajouté à
     * `FriendlyGrant` (`KeywordsResolver` `#pas-la-passive-amie`).
     *
     * **Un booléen et jamais un compte** (810.2, 816.2) — la 817.2 dirait l'inverse pour
     * `[Vision]`, et l'écart est nommé chez son lecteur (`RiftboundTriggerDetector`
     * `#817-2-na-pas-doccupant`). Aucune Might n'est lue : la 478 n'est pas relancée.
     */
    public function grantsKeywordFromAPassive(Boardgame $game, CardInstance $card, GrantableKeyword $keyword): bool
    {
        foreach ($this->friendlyGrants($game, $card) as $grant) {
            if ($grant->layer === EffectLayer::Ability && $grant->keyword === $keyword) {
                return true;
            }
        }

        // `#tant-que-je-suis-mighty` — « *While I'm [Mighty], I have [Ganking]* », sur la Might finale.
        $mighty = $this->mightyGrants($game, $card);

        if ($mighty !== [] && MightBound::mighty()->admits($this->of($game, $card), null)) {
            foreach ($mighty as $grant) {
                if ($grant->layer === EffectLayer::Ability && $grant->keyword === $keyword) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * <a id="sept-sources"></a>
     * **824.1.c — la SEPTIÈME source, et la seconde Dependent Ability.**
     *
     * ```
     * 824.1.b.1. It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
     * 824.1.c.   As long as the controlling player has [N] XP, then the Dependent Ability will be Active.
     * 824.1.c.1. If the controller of the card with Level changes, then the Dependent Ability will be
     *            rendered Active or Inactive based on the new controller's XP.
     * ```
     *
     * **Elle se range à côté de la cinquième et suit son régime mot pour mot** (`#cinq-sources`) :
     * une source **relue** à chaque calcul, jamais un `ActiveEffect` posé — la condition n'est pas
     * un champ que `ActiveEffect` porte, et l'XP peut **baisser** (730.2) sans qu'aucun chemin
     * n'ait à retirer quoi que ce soit.
     *
     * **La 824.1.c.1 est vraie sans une ligne**, et c'est ce que la relecture donne gratuitement :
     * le siège interrogé est `controllerIndex()` lu **maintenant**, donc un objet qui change de
     * contrôleur est réévalué sur l'XP du nouveau, exactement comme la règle l'écrit.
     *
     * **Elle ne relance PAS le point fixe de la 478**, pour la raison de la cinquième : la
     * condition est une **ressource du joueur** et non une Might. Aucun accord de niveau ne dépend
     * d'une valeur que les couches calculent, donc le nombre de passages ne bouge pas d'un cran.
     *
     * **Deux niveaux d'une même carte sont deux accords indépendants** (`LevelAbility`
     * `#deux-niveaux-sont-deux-noeuds`) : chacun porte sa condition, et c'est la grammaire — pas
     * ce résolveur — qui décide s'ils s'empilent ou se remplacent (des bandes disjointes).
     *
     * @return list<ContinuousGrant>
     */
    private function levelGrants(Boardgame $game, CardInstance $card): array
    {
        $grants = [];

        $copies = TextCopies::of($game, $card, $this->printed);

        foreach (TextCopies::repeat($this->printed->levelGrants($card), $copies) as $level) {
            // 824.1.c — le « *you* » est le contrôleur COURANT de la carte portante, jamais celui
            // du tour (740.1.a). C'est la même lecture que `friendlyGrants()` `#chaque-ami` fait
            // pour collecter ses sources, posée ici sur un joueur plutôt que sur un Board.
            if ($level->condition->isSatisfiedBy($game, $card->controllerIndex(), $card->instanceId, EventFacts::none())) {
                // 824.1.b.1 — « *this card gains* » : la source d'un accord de niveau est la carte.
                $grants[] = $this->counted($game, $level->grant, $card);
            }
        }

        return $grants;
    }

    /**
     * **363 / 740.1.a — ce que les passives des AUTRES objets amis accordent à celui-ci.**
     *
     * ```
     * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
     * 740.1.a.   A "friendly" object is an object controlled by the same player.
     * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their
     *            Base.
     * 359.3.f.1. Some information used by abilities is referenced from the source of those
     *            abilities … words like "here," "my," or "its."
     * ```
     *
     * <a id="chaque-ami"></a>
     * ## Elle balaie le Board du CONTRÔLEUR, et c'est la 740.1.a tenue par la collecte
     *
     * « *friendly* » est relatif au contrôleur de la **capacité**, donc chercher les sources chez
     * le contrôleur de la carte visée répond à la question dans le bon sens : une passive du siège
     * d'en face ne peut pas atteindre cette boucle, et il n'y a pas de prédicat « ami » qu'un
     * appelant pourrait oublier d'interroger (`FriendlyGrant` `#trois-predicats-et-pas-un-filtre`).
     *
     * **Trois zones, et ce sont celles où un objet du Board vit** : la Base (107.1.c), les
     * garnisons des Battlefields (141.1.a.1) et la Legend Zone (107.4, dont la 107.4.c fait un Game
     * Object). La Champion Zone est dehors parce que la 108.3 en fait une zone **hors** du Board,
     * donc une passive qui y dormirait ne s'appliquerait pas (363).
     *
     * <a id="pas-le-carton-du-lieu"></a>
     * **Le carton d'un Battlefield (199.1) EST balayé depuis la task-159** (`#le-carton-du-lieu`) :
     * « *Units here have +1 [M]* » (`Trifarian War Camp`) accorde à toute unité de sa Location, des
     * deux camps (`FriendlyGrant` `#les-deux-camps`).
     *
     * **L'ORDRE est celui du plateau** — la Base, la Legend Zone, puis les Battlefields dans
     * l'ordre de la 190 —, et c'est le timestamp de la 482 comme partout ici : il ne change rien à
     * une somme d'entiers, et il est suivi quand même pour le jour où un effet lira la valeur qu'il
     * modifie (`#arithmetique`).
     *
     * **Elle ne demande AUCUNE Might résolue**, et c'est ce qui l'empêche de boucler : « *units* »
     * se lit à la **couche 0** (`printed->mightOf()`), jamais par `of()`. Poser la question au
     * résolveur ferait qu'une passive amie se demanderait sa propre valeur — la boucle que le
     * plafond de la 478 attraperait, une fois par unité et par Cleanup.
     *
     * @return list<ContinuousGrant>
     */
    private function friendlyGrants(Boardgame $game, CardInstance $card): array
    {
        $seatIndex = $card->controllerIndex();
        $grants = [];

        foreach ($this->grantSourcesFor($game, $seatIndex) as [$source, $enemy]) {
            // 136.2.c (task-190) — une source dont le texte est présent N fois accorde N fois
            // (`TextCopies` `#la-source-unique`) : deux « *+1 [M]* » sont deux hausses (479.4).
            $copies = TextCopies::of($game, $source, $this->printed);

            foreach (TextCopies::repeat($this->printed->friendlyGrants($source), $copies) as $friendly) {
                // <a id="les-deux-boards-dun-accord"></a>
                // 740.1.a — une passive ne descend que dans le camp qu'elle nomme : « *friendly* »
                // depuis le Board du visité, « *enemy* » depuis l'AUTRE (`FriendlyGrant`
                // `#un-camp-ennemi`, task-148). Les deux lectures restent la même collecte.
                // `FriendlyGrant` `#les-deux-camps` — « *Units here* » ne nomme aucun camp, donc il
                // descend depuis les deux Boards ET depuis un Battlefield sans contrôleur
                // (`$enemy === null`), que les deux autres camps ne voient jamais.
                if (!$friendly->anySide && ($enemy === null || $friendly->enemyOnly !== $enemy)) {
                    continue;
                }

                // <a id="combien-de-fois"></a>
                // **COMBIEN de fois, et pas « est-ce que »** (807.2, 719) : un « *Your Equipment
                // each give [Assault]* » donne une fois par Equipment attaché au visité, donc la
                // question posée est un compte. Elle vaut 0 ou 1 partout ailleurs, ce qui rend
                // cette boucle exactement l'ancienne pour les six autres formes.
                $times = $this->timesReached($game, $friendly, $source, $card);

                for ($i = 0; $i < $times; $i++) {
                    // 479.4 — un montant COMPTÉ se lit relativement à la SOURCE de la passive, et
                    // jamais à l'objet visé (`#le-compte-dune-passive`).
                    $grants[] = $this->floored($this->counted($game, $friendly->grant, $source), $friendly->minimum);
                }
            }
        }

        return $grants;
    }

    /**
     * **Les objets dont les passives peuvent atteindre un objet de ce siège**, chacun avec son camp
     * relatif — `false` pour les siens (740.1.a), `true` pour ceux d'en face (`#les-deux-boards-dun-accord`).
     *
     * <a id="le-carton-du-lieu"></a>
     * **199.1 — le carton d'un Battlefield est un Game Object à sa propre Location** (task-159), et
     * il est balayé en DERNIER, après les objets des deux sièges. Son camp est `null` quand il n'a
     * pas de contrôleur (190.2.b) : seule une passive sans camp (`FriendlyGrant` `#les-deux-camps`)
     * en descend alors, « *friendly* » et « *enemy* » n'ayant aucun référent (190.6.d).
     *
     * @return list<array{0: CardInstance, 1: bool|null}>
     */
    private function grantSourcesFor(Boardgame $game, int $seatIndex): array
    {
        $sources = [];

        foreach ($game->players() as $index => $player) {
            foreach ($this->boardObjectsOf($game, $index) as $object) {
                $sources[] = [$object, $index !== $seatIndex];
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            $controller = $battlefield->controllerIndex();
            $sources[] = [$battlefield->card, $controller === null ? null : $controller !== $seatIndex];
        }

        return $sources;
    }

    /** Le plancher de la passive recopié sur l'accord qu'elle rend (`#le-plancher-dune-passive`). */
    private function floored(ContinuousGrant $grant, ?int $minimum): ContinuousGrant
    {
        if ($minimum === null) {
            return $grant;
        }

        return new ContinuousGrant(
            $grant->layer,
            $grant->operation,
            $grant->keyword,
            $grant->amount,
            $grant->population,
            $grant->playerStat,
            $minimum,
        );
    }

    /**
     * **COMBIEN DE FOIS cette passive-là atteint-elle cet objet-ci ?** — les clauses de
     * `FriendlyGrant`, évaluées sur le plateau.
     *
     * `0` sur une source **sans Location** quand la passive dit « *here* » : un Champion Legend
     * en Legend Zone est sur le Board (107.4) et n'est à aucune des deux Locations de la 141.1.a.1,
     * donc la 359.3.f.2.a s'applique — le référent ne trouve rien, l'instruction est ignorée. C'est
     * la stance de `RiftboundTargetView` `#source-introuvable`, et elle applique **moins** que la
     * carte plutôt que partout.
     *
     * <a id="un-compte-et-pas-un-booleen"></a>
     * **Elle rend un ENTIER depuis la task-113**, et une seule des sept clauses s'en sert : la
     * 719 fait donner CHAQUE Equipment attaché (`FriendlyGrant` `#each-give`), donc deux gears
     * donnent deux fois (807.2). Toutes les autres formes rendent `0` ou `1`, exactement comme le
     * booléen qu'elles rendaient avant — le type a changé, pas leur réponse.
     */
    private function timesReached(
        Boardgame $game,
        FriendlyGrant $friendly,
        CardInstance $source,
        CardInstance $card,
    ): int {
        // « *Other* » — la source est hors de sa propre passive.
        if ($friendly->excludesSource && $source->instanceId === $card->instanceId) {
            return 0;
        }

        // `FriendlyGrant` `#tant-que-je-suis-mighty` — relu par `of()` sur la Might de la passe, jamais ici.
        if ($friendly->whileSourceMighty) {
            return 0;
        }

        // <a id="la-portee-self"></a>
        // « *I have +1 [M]* » — l'exact inverse du test ci-dessus, et c'est pour ça que la portée
        // `self` entre sans un second chemin de collecte (`FriendlyGrant` `#la-portee-self`) : le
        // balayage voit déjà la source, puisqu'elle est un objet ami du même siège.
        if ($friendly->sourceOnly && $source->instanceId !== $card->instanceId) {
            return 0;
        }

        // 363 — « *While …* » : la condition est relue À CHAQUE calcul, jamais posée en
        // `ActiveEffect`, et elle s'évalue relativement à la SOURCE — son contrôleur pour la
        // 740.1.a, son instance pour le « *here* » de la 359.3.f.1. C'est le régime de `[Level N]`
        // (`#sept-sources`), et il tombe juste pour la même raison : une condition de plateau peut
        // cesser d'être vraie sans qu'aucun chemin ait à retirer quoi que ce soit.
        //
        // **Aucune condition lisible ne demande une Might RÉSOLUE**, et c'est ce qui empêche cette
        // ligne de relancer le point fixe de la 478 : `PassiveAbility` `#la-condition-est-lue`
        // refuse `condition:comparison:*` par son nom, précisément parce qu'on est ICI en train de
        // calculer une Might.
        // <a id="la-condition-peut-porter-sur-le-visite"></a>
        // **ET elle peut parler de l'objet VISÉ** (task-131, {@see FriendlyGrant}
        // `#la-condition-porte-sur-le-visite`) : « *While a friendly unit defends alone, **it**
        // gets +2 [M]* » pose la question une fois par destinataire, là où les six formes d'avant
        // la posaient une fois par passive. Le sujet ET le siège suivent le même objet — la 740.2.a
        // compte les unités amies **de celle-là**, donc lire le siège de la source aurait répondu
        // sur le mauvais camp le jour où une passive vise d'en face.
        $subject = $friendly->conditionOnTarget ? $card : $source;

        if ($friendly->condition !== null
            && !$friendly->condition->isSatisfiedBy($game, $subject->controllerIndex(), $subject->instanceId, EventFacts::none())
        ) {
            return 0;
        }

        // 141.1 — « *units* », lu à la couche 0 : `null` veut dire « ce n'est pas une Unit »
        // (`PrintedCharacteristics`), et un Gear attaché tombe ici sans qu'une garde d'attache soit
        // écrite.
        if ($friendly->unitsOnly && $this->printed->mightOf($card) === null) {
            return 0;
        }

        // 133.4.a.2 (task-211) — « *Your gear* » (`FriendlyGrant` `#les-gear`), lu sur le type imprimé.
        if ($friendly->gearOnly && !in_array('gear', $this->printed->cardTypesOf($card), true)) {
            return 0;
        }

        // 133.7.a (task-215) — « *Champion units* » (`FriendlyGrant` `#un-supertype`), lu sur les classifications imprimées.
        if ($friendly->superTypes !== [] && array_diff($friendly->superTypes, $this->printed->cardTypesOf($card)) !== []) {
            return 0;
        }

        // 704 / 185.1 — « *Friendly **buffed** units* » (`FriendlyGrant` `#un-etat`) : un compteur ou
        // une nature de token, stockés sur l'instance — aucune Might n'est lue, donc la 478 tient.
        if ($friendly->state !== null && !$friendly->state->admits($card)) {
            return 0;
        }

        // 816.3 (task-187) — « *Units here WITH [Temporary]* » (`FriendlyGrant` `#avec-ce-mot-clef`).
        if ($friendly->keyword !== null && !$this->carriesKeyword($game, $card, $friendly->keyword)) {
            return 0;
        }

        if ($friendly->atSourceLocation) {
            // 199.1 — un Battlefield est sa propre Location (`#le-carton-du-lieu`).
            $here = $game->locationOfDesignated($source->instanceId);

            if ($here === null || $here !== $game->locationOf($card->instanceId)) {
                return 0;
            }
        }

        // 719 / 137.3 — « *Your Equipment each give …* » : la population est l'ATTACHÉ, le visité
        // est son porteur (`FriendlyGrant` `#each-give`). Lu en DERNIER parce que c'est le seul
        // critère qui interroge une seconde carte.
        if ($friendly->givenByAttachment) {
            return $this->attachedGivers($game, $friendly, $source, $card);
        }

        return $this->carriesTags($card, $friendly->tags) ? 1 : 0;
    }

    /**
     * `FriendlyGrant` `#avec-ce-mot-clef` — le mot-clef imprimé (couche 0), ou accordé par un effet à
     * durée de la couche Ability (479.3) ; jamais une Might n'est lue, donc la 478 tient.
     */
    private function carriesKeyword(Boardgame $game, CardInstance $card, GrantableKeyword $keyword): bool
    {
        $printed = match (true) {
            $keyword instanceof MightKeyword, $keyword instanceof AdditionalCostKeyword
                => $this->printed->keywordValue($card, $keyword) !== null,
            $keyword instanceof MoveKeyword, $keyword instanceof PlayKeyword,
            $keyword instanceof AssignmentKeyword, $keyword instanceof TriggeredKeyword
                => $this->printed->hasKeyword($card, $keyword),
            default => false,
        };

        if ($printed) {
            return true;
        }

        foreach ($game->activeEffectsOn($card->instanceId) as $effect) {
            if ($effect->layer === EffectLayer::Ability && $effect->keyword === $keyword) {
                return true;
            }
        }

        return false;
    }

    /**
     * **719 — combien de cartes ATTACHÉES à cet objet appartiennent à la population de la
     * passive**, et donnent donc leur accord à leur porteur.
     *
     * ```
     * 719.3.   An Attached card is placed under the card it is Attached to.
     * 718.5.f. An Attached card keeps its own controller.
     * 740.1.a. A "friendly" object is an object controlled by the same player.
     * ```
     *
     * **Le contrôleur de l'ATTACHÉ est relu**, et il le fallait : la 718.5.f en fait une propriété
     * de la carte attachée et non de son porteur, donc « *YOUR Equipment* » se lit sur le gear
     * relativement au contrôleur de la SOURCE (740.1.a) — un Equipment adverse posé sur une unité
     * amie ne donne rien.
     *
     * Un objet **sans rien d'attaché** rend `0`, ce qui est la 137.3.a sans une garde écrite pour
     * elle : « *stops applying as soon as the card … is no longer Attached* ».
     */
    private function attachedGivers(
        Boardgame $game,
        FriendlyGrant $friendly,
        CardInstance $source,
        CardInstance $card,
    ): int {
        $givers = 0;

        foreach ($game->attachedTo($card->instanceId) as $attached) {
            if ($attached->controllerIndex() === $source->controllerIndex()
                && $this->carriesTags($attached, $friendly->tags)
            ) {
                $givers++;
            }
        }

        return $givers;
    }

    /**
     * **150.2 — cet objet porte-t-il TOUS les tags que la passive nomme ?**
     *
     * `[]` veut dire « la carte n'en nomme aucun », donc `true` : c'est la population entière, ce
     * que les six formes d'avant la task-113 décrivaient déjà. Plusieurs tags valent **ET**
     * (`FriendlyGrant` `#les-tags`), et la comparaison porte sur l'`originId` du corpus — jamais
     * sur l'étiquette imprimée, que `TagVocabulary` a traduite à la compilation.
     *
     * @param list<string> $tags
     */
    private function carriesTags(CardInstance $card, array $tags): bool
    {
        if ($tags === []) {
            return true;
        }

        $carried = $this->printed->tagsOf($card);

        foreach ($tags as $tag) {
            if (!in_array($tag, $carried, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * **107 — les objets que ce siège contrôle SUR LE BOARD**, dans l'ordre du plateau
     * (`#chaque-ami`).
     *
     * @return list<CardInstance>
     */
    private function boardObjectsOf(Boardgame $game, int $seatIndex): array
    {
        $objects = [];

        // 718.5.e — les DEUX Bases et les DEUX Legend Zones, filtrées par le contrôleur : un objet
        // peut vivre dans la zone d'un siège et être contrôlé par l'autre, donc chercher dans la
        // seule zone du siège manquerait une passive qui lui appartient.
        foreach ($game->players() as $player) {
            foreach ([...$player->base->cards(), ...$player->legendZone->cards()] as $object) {
                if ($object->controllerIndex() === $seatIndex) {
                    $objects[] = $object;
                }
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                // 718.5.e — le contrôleur est relu sur l'objet et jamais déduit de la zone : une
                // carte peut vivre dans la zone d'un siège et être contrôlée par l'autre.
                if ($unit->controllerIndex() === $seatIndex) {
                    $objects[] = $unit;
                }
            }
        }

        return $objects;
    }

    /**
     * **479.4.e — la somme des accords CONTINUS d'une sous-couche**, la cinquième source.
     *
     * Sa place parmi les hausses ne se décide pas, et c'est le motif de `#buff` : la 482.3 ne fait
     * dépendre l'ordre d'une sous-couche que pour des effets qui **lisent** la valeur qu'ils
     * modifient, et aucun n'est exécutable — une somme d'entiers ne dépend pas de son ordre.
     *
     * @param list<ContinuousGrant> $grants
     */
    private function continuous(array $grants, ModifierOperation $operation): int
    {
        $total = 0;

        foreach ($grants as $grant) {
            // 479 — chaque couche a sa boucle, et un `match` exhaustif plutôt qu'un `!==`, la
            // discipline d'`arithmetic()` : le jour où `EffectLayer` gagne un troisième `case`,
            // c'est ici que l'analyse statique le dira.
            $applies = match ($grant->layer) {
                EffectLayer::Arithmetic => $grant->operation === $operation,
                // 479.3 — un mot-clef accordé a déjà été lu par `abilityLayer()`, et son montant
                // est un X : le sommer ici l'appliquerait une seconde fois, sans désignation.
                EffectLayer::Ability => false,
                // 479.2 — aucune passive ne POSE une Might (`ContinuousGrantShape` le refuse), et
                // une Might posée n'est pas une somme (`#la-couche-trait`).
                EffectLayer::Trait => false,
            };

            // `#le-plancher-dune-passive` — une baisse bornée se lit à part, en dernier.
            // 479.4.e (task-187) — le SENS est l'opération, jamais le signe du montant
            // (`ContinuousGrant`) : une baisse se retranche. Aucune baisse sans plancher n'avait
            // d'occupant avant `Forbidding Waste` (« *-2 [M]* »), et elle s'ajoutait.
            if ($applies && $grant->minimum === null) {
                $total += $grant->operation->applyTo($grant->amount);
            }
        }

        return $total;
    }

    /**
     * **137.3 / 718.4 — ce que les cartes ATTACHÉES à cet objet lui ajoutent**, la quatrième source
     * de l'Arithmetic.
     *
     * ```
     * 137.3.   A card's Might Bonus modulates the Might of the card to which the card that has the
     *          Might Bonus is Attached.
     * 137.3.a. The Might Bonus is applied while Attached and stops applying as soon as the card
     *          with the Might Bonus is no longer Attached.
     * 137.3.b. If the card to which a card with a Might Bonus is Attached has no Might value, the
     *          Might Bonus is ignored.
     * 718.4.   While in this state, the card's Might Bonus modulates the Top-Most Card's Might by
     *          the value listed.
     * 435.1.d. The Top-Most Card has its Might modulated by the Might Bonus of ALL cards Attached.
     * ```
     *
     * <a id="might-bonus"></a>
     * ## Une SOURCE, et surtout pas un `ActiveEffect` — ⚖️ n°1 de la task-30 (Raulnet, option A)
     *
     * Il aurait pu être posé sur `activeEffects` à l'attache et retiré au détachement ; ce serait
     * écrire **deux fois la même vérité**, l'attache et l'effet, exactement le défaut que la 1.16
     * refusait en n'écrivant aucun timestamp. La 137.3.a le dit d'ailleurs sans laisser de choix :
     * le bonus « *stops applying **as soon as** the card … is no longer Attached* », donc sa durée
     * n'est pas une durée mais **l'attache elle-même**. Un effet stocké aurait eu à être retiré par
     * quelqu'un, et le jour où ce quelqu'un aurait manqué un chemin de détachement, le bonus aurait
     * survécu à son gear.
     *
     * C'est donc le même régime que le compteur de Buff (`#buff`) : une **source lue sur l'objet**,
     * recalculée à chaque lecture, dont rien n'a à être nettoyé. La seule différence est l'endroit
     * où elle est lue — le Buff est sur l'unité, le Might Bonus est sur les cartes **attachées** à
     * elle —, et c'est ce qui oblige cette méthode à prendre le `Boardgame` quand `buffIncrease()`
     * n'a besoin que de la carte.
     *
     * <a id="137-3-b"></a>
     * ## La 137.3.b est tenue par la STRUCTURE et non par une garde
     *
     * « *If the card … has no Might value, the Might Bonus is ignored.* » `of()` rend `null` et
     * court-circuite tout le calcul dès que la Might imprimée est `null`, donc un Gear équipé —
     * ou un Battlefield, si quelque chose pouvait s'y attacher — n'atteint jamais cette méthode. Y
     * écrire un `if` de plus aurait donné une seconde réponse à la même question.
     *
     * <a id="bonus-signe"></a>
     * ## Il est rangé par son SIGNE entre les deux sous-couches de la 479.4.e
     *
     * La 137.1 dit « *an operator plus an integer* », donc un Might Bonus peut être une soustraction
     * — et la 479.4.e applique « *increases … before decreases* ». Le sommer en bloc dans les
     * hausses donnerait le même total aujourd'hui (aucun Might Bonus négatif au corpus) et serait
     * faux le jour d'une limitation qui lit la valeur entre les deux (479.4.b, `#snapshotting`).
     * Même argument que la tranche 1 de la task-23 a fait valoir pour Assault et Shield, qui ne
     * sont que des hausses et sont appliqués dans l'ordre quand même.
     *
     * **Le `+0` de la 137.2 traverse sans rien faire**, ce qui est exact : il est rangé du côté des
     * hausses (`0 >= 0`) et y ajoute zéro. Il n'a pas de branche à lui parce qu'il n'a pas de
     * comportement à lui — c'est un bonus qui vaut zéro, pas une absence de bonus (`null`).
     *
     * **Elle somme TOUS les attachés** (435.1.d, « *of all cards Attached to it* ») et ne s'arrête
     * pas au premier : la 435.1.b.1 prévoit explicitement plusieurs cartes attachées et dit que
     * « *the order of the Attached cards has no bearing on the application of effects* », donc une
     * somme est la seule lecture qui ne dépende pas de l'ordre.
     */
    private function mightBonus(Boardgame $game, CardInstance $card, ModifierOperation $operation): int
    {
        $total = 0;
        // <a id="le-facteur"></a>
        // 137.1 / 479.4.d (task-166) — « *Each Equipment attached to me gives double its base Might
        // bonus* » (`Gearhead`) : la passive du PORTEUR multiplie la valeur imprimée de chaque
        // attaché, et ce terme seul ({@see \App\Plugin\Riftbound\Service\GameSetup\AttachedMightBonusShape}
        // `#un-facteur-sur-un-terme`). Relue à chaque calcul (363) ; `1` sans passive.
        $factor = $this->printed->attachedMightBonusFactor($card->cardId);

        foreach ($game->attachedTo($card->instanceId) as $attached) {
            $bonus = $this->printed->mightBonusOf($attached);

            // 137.2 — `null` est « pas de Might Bonus », `0` en est un qui vaut zéro
            // (`PrintedCharacteristics` `#bonus`). Seul le premier est ignoré.
            if ($bonus === null) {
                continue;
            }

            $applies = match ($operation) {
                ModifierOperation::Increase => $bonus >= 0,
                ModifierOperation::Decrease => $bonus < 0,
                // 137.1 — un Might Bonus est « *an operator plus an integer* », donc un NOMBRE :
                // il n'accorde jamais de mot-clef et ne retire aucune permission, et il n'est pas
                // non plus lu par la couche Ability. Un `match` exhaustif plutôt qu'un `default`
                // pour la raison d'`arithmetic()` : le jour où `ModifierOperation` gagne un `case`,
                // c'est ici que l'analyse statique le dit — et elle l'a fait, à la task-76.
                ModifierOperation::GrantKeyword, ModifierOperation::RestrictPermission, ModifierOperation::SetTrait,
                ModifierOperation::Prevent, ModifierOperation::GainControl, ModifierOperation::GrantAbility,
                ModifierOperation::DoubleDamage => false,
            };

            if ($applies) {
                $total += $bonus * $factor;
            }
        }

        return $total;
    }

    /**
     * **479.3 — la couche Ability** : quels mots-clefs de Might cet objet a, et pour combien.
     *
     * ```
     * 479.3.   Ability-Altering Effects … grant, remove, or replace the abilities of Game Objects.
     * 479.3.b. Effects that use the words "give", "have", or "has" to describe keywords and
     *          abilities are Ability-Altering Effects.
     * 807.2.   If an object has multiple instances of Assault, the values are summed.
     * 814.2.   If an object has multiple instances of Shield, the values are summed.
     * ```
     *
     * <a id="ability"></a>
     * ## Deux sources, une somme, et l'imprimé n'est pas privilégié
     *
     * Un mot-clef vient soit de la carte (couche 0, `PrintedCharacteristics` `#mots-clefs`), soit
     * d'un effet actif de cette couche (« *give a unit [Assault 2] this turn* »). La 807.2 dit
     * « *multiple instances* » sans distinguer les deux origines, donc ils s'**additionnent** :
     * une unité à `[Assault 2]` imprimé qui reçoit `[Assault 2]` attaque à +4. Prendre le plus
     * grand, ou laisser l'accordé écraser l'imprimé, serait un choix que rien ne fonde.
     *
     * **Ce que cette méthode ne fait PAS est aussi une décision** : elle ne retire ni ne remplace
     * rien, alors que la 479.3 nomme les trois gestes. Aucun effet du corpus ne retire un mot-clef
     * de Might, et l'écrire d'avance donnerait une branche que rien n'atteint.
     *
     * @param list<ActiveEffect>    $effects
     * @param list<ContinuousGrant> $grants  828.1.c — la TROISIÈME origine d'un mot-clef, depuis la
     *                                       task-41 : la 807.2 dit « *multiple instances* » sans
     *                                       distinguer laquelle, donc elle s'ajoute aux deux autres
     *
     * @return array<string, int> `keywordId => X`, les mots-clefs que l'objet A — une clef absente
     *                            veut dire « il ne l'a pas », jamais « il l'a pour 0 »
     */
    private function abilityLayer(CardInstance $card, array $effects, array $grants, int $copies = 1): array
    {
        $keywords = [];

        foreach (MightKeyword::cases() as $keyword) {
            // 807.2 / 814.2 (task-190) — un texte présent N fois porte N instances du mot-clef
            // imprimé, et leurs valeurs se somment (`TextCopies` `#la-source-unique`).
            $printed = $this->printed->keywordValue($card, $keyword);
            $printed = $printed === null ? null : $printed * $copies;
            $granted = null;

            foreach ($grants as $grant) {
                // 828.1.b.1 — « *this card gains [Assault 2]* » : un accord continu se somme
                // exactement comme un effet à durée, parce que la 807.2 ne regarde pas d'où vient
                // une instance. Le `===` fait le même travail que dans la boucle voisine — un
                // `MoveKeyword` accordé ne peut pas entrer dans une somme de Might, par le type.
                if ($grant->layer === EffectLayer::Ability && $grant->keyword === $keyword) {
                    $granted = ($granted ?? 0) + $grant->amount;
                }
            }

            foreach ($effects as $effect) {
                // 479 — chaque couche a sa boucle, et un `match` exhaustif plutôt qu'un `!==` :
                // le jour où `EffectLayer` gagne un troisième `case`, c'est ici que l'analyse
                // statique le dira (`#arithmetique` tient la même discipline).
                $applies = match ($effect->layer) {
                    // 479.3.b (task-214) — un X lu sur un autre mot-clef s'ajoute après la couche (`#un-x-lu-sur-un-autre`).
                    EffectLayer::Ability => $effect->keyword === $keyword && $effect->valueOf === null,
                    EffectLayer::Arithmetic, EffectLayer::Trait => false,
                };

                if ($applies) {
                    $granted = ($granted ?? 0) + $effect->amount;
                }
            }

            if ($printed === null && $granted === null) {
                continue;
            }

            $keywords[$keyword->value] = ($printed ?? 0) + ($granted ?? 0);
        }

        return $keywords;
    }

    /**
     * <a id="un-x-lu-sur-un-autre"></a>
     * **479.3.b / 807.1.b.2 / 814.1.b.2 — « *I have [Assault] equal to my [Shield]* »** (`Pride of Nazumah`,
     * task-214) : l'accord est un mot-clef dont le X est la valeur SOMMÉE (814.2) d'un autre mot-clef de la même
     * cible, relue à chaque calcul comme le reste du texte que l'unité porte. Il s'ajoute APRÈS la couche, la
     * valeur lue étant celle qu'elle vient de sommer — un X lu sur un X lu ne compte pas (une dépendance de la
     * 480 sans occupant), ce qui ferme le point fixe. Une famille hors des Mights (`[Deflect]`) se lit par
     * `keywordValueOf()`. La clef ajoutée existe même à `0` : l'unité A le mot-clef (479.3.b, « *have* »).
     *
     * @param list<ActiveEffect>  $effects
     * @param array<string, int>  $keywords
     *
     * @return array<string, int>
     */
    private function valuesReadOnAnother(Boardgame $game, CardInstance $card, array $effects, array $keywords): array
    {
        $added = [];

        foreach ($effects as $effect) {
            if ($effect->layer !== EffectLayer::Ability || $effect->valueOf === null
                || !$effect->keyword instanceof MightKeyword
            ) {
                continue;
            }

            $value = $effect->valueOf instanceof MightKeyword
                ? ($keywords[$effect->valueOf->value] ?? 0)
                : $this->keywordValueOf($game, $card, $effect->valueOf, false);
            $added[$effect->keyword->value] = ($added[$effect->keyword->value] ?? 0) + $value;
        }

        foreach ($added as $keyword => $value) {
            $keywords[$keyword] = ($keywords[$keyword] ?? 0) + $value;
        }

        return $keywords;
    }

    /**
     * **703 — les hausses que le COMPTEUR de Buff apporte**, la troisième source d'Arithmetic.
     *
     * ```
     * 703.   Each Buff individually contributes +1 Might to a Unit.
     * 702.3. There can only be one Buff on a Unit at a time.
     * ```
     *
     * <a id="buff"></a>
     * ## Une hausse, donc la sous-couche 479.4.e.1 — et rien de plus à décider
     *
     * La 703 dit « *contributes +1 Might* », et la 479.4.a range dans Arithmetic « *the mathematics
     * of increasing and decreasing the numeric values* ». Un Buff est donc une **hausse**, à la
     * même sous-couche que les mots-clefs de désignation et que les `increase` des effets actifs —
     * ce que la 479.4.e.1.a applique en premier. Sa place **parmi** les hausses ne se décide pas,
     * et c'est la 482.3 qui le dit : l'ordre à l'intérieur d'une sous-couche n'existe que pour des
     * effets qui **lisent** la valeur qu'ils modifient (une limitation, un doublement), et aucun
     * n'est exécutable — une somme d'entiers ne dépend pas de son ordre.
     *
     * **Ce n'est PAS un `ActiveEffect`**, et confondre les deux ferait deux fautes de règle d'un
     * coup : la 317.2.c le ferait expirer en fin de tour, alors qu'un compteur reste tant que la
     * 702.2.b ne le dépense pas ou que la 705 ne l'emporte pas ; et la 427.1.b.1 ne pourrait plus
     * être tenue, une liste acceptant deux entrées identiques là où la 702.3 en interdit une
     * seconde. Le compteur vit sur l'objet (`CardInstance::$buffed`) et cette méthode le lit.
     *
     * **Un compte depuis la task-148** (schéma 1.58) : la 427.1.b.2 accorde la permission d'en
     * poser plusieurs (`Lee Sin, Ascetic`), et la 703 était déjà écrite pour ça (« *individually* »).
     */
    private function buffIncrease(CardInstance $card): int
    {
        // 703 — « *Each Buff individually contributes +1 Might* » : un compte depuis le schéma
        // 1.58 (`CardInstance` `#un-compteur`), que la 702.3 borne à un sauf permission (427.1.b.2).
        return $card->buffCount();
    }

    /**
     * **479.4.e / 482.3** — la somme d'une sous-couche, dans l'ordre où les effets sont arrivés.
     *
     * L'ordre ne change rien à une somme d'entiers, et il est suivi quand même : c'est celui que la
     * 482.3 impose, et il deviendra observable au premier effet qui **lise** la valeur qu'il
     * modifie — une limitation (479.4.b, `#snapshotting`), un doublement (`double_attribute`). La
     * boucle est écrite maintenant pour que ce jour-là soit un ajout et non une reprise.
     *
     * @param list<ActiveEffect> $effects
     */
    private function arithmetic(array $effects, ModifierOperation $operation): int
    {
        $total = 0;

        foreach ($effects as $effect) {
            // 479 — chaque couche a sa boucle, et il y en a deux d'écrites. Un `match` exhaustif
            // plutôt qu'un `!==` : le jour où `EffectLayer` gagne un TROISIÈME `case`, c'est **ici**
            // que l'analyse statique le dira, là où une comparaison l'aurait laissé passer en le
            // rangeant silencieusement du mauvais côté.
            $applies = match ($effect->layer) {
                EffectLayer::Arithmetic => $effect->operation === $operation,
                // 479.2 — la couche Trait a déjà POSÉ la base (`#la-couche-trait`) : la sommer
                // ajouterait la Might posée à elle-même.
                EffectLayer::Trait => false,
                // 479.3 — la couche Ability a déjà été lue par `abilityLayer()`, et son montant
                // est le X d'un mot-clef : le sommer ici l'appliquerait une seconde fois, sans
                // désignation et hors de sa règle.
                EffectLayer::Ability => false,
            };

            if (!$applies) {
                continue;
            }

            $total += $effect->signedAmount();
        }

        return $total;
    }

    /**
     * **479.4.e.1 — les hausses que les MOTS-CLEFS apportent**, la première des trois sources.
     *
     * Les mots-clefs de Might sont parcourus dans l'ordre de leur énumération et **sommés**, ce
     * que la 807.2 impose (« *the values are summed* ») et qui vaut aussi entre les deux : un
     * objet à la fois attaquant et défenseur est impossible aujourd'hui — le Cleanup pose une
     * seule désignation par unité (323.2) — mais additionner est ce que la règle dirait s'il
     * existait, là où prendre le premier trouvé serait un choix que rien ne fonde.
     *
     * **Ce qu'elle lit n'est plus le corpus depuis la tranche 4** mais le résultat de la couche
     * Ability (`#ability`), qui a déjà sommé l'imprimé et l'accordé : c'est toute la différence
     * entre « la carte porte `[Assault 2]` » et « cet objet A `[Assault 2]` », et seule la seconde
     * question a une réponse en 479.4.
     *
     * @param array<string, int> $keywords ce que la 479.3 a établi
     */
    private function keywordIncreases(CardInstance $card, array $keywords): int
    {
        $increase = 0;
        $markers = $card->statusMarkers();

        foreach (MightKeyword::cases() as $keyword) {
            if (!in_array($keyword->marker(), $markers, true)) {
                continue;
            }

            $increase += $keywords[$keyword->value] ?? 0;
        }

        return $increase;
    }
}
