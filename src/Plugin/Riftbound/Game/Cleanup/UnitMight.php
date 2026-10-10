<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\AssignmentKeyword;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;

/**
 * **Combien de Might a cet objet** — la seule chose que la 142.4.b demande et que le plateau ne
 * sait pas dire.
 *
 * ```
 * 142.4.b. Lethal Damage for a Unit is a non-zero amount greater than or equal to that Unit's
 *          Might.
 * ```
 *
 * <a id="pourquoi-une-couture"></a>
 * ## Pourquoi une interface, et pas un champ sur `CardInstance`
 *
 * Parce que la règle ne compare pas au Might **imprimé** mais au Might **courant**, et que
 * l'exemple de la 142.4.b ne dit rien d'autre : « *A unit has 5 [M] and 3 damage marked on it.
 * Frigid Touch is played targeting that unit. When it resolves, the unit's Might becomes 3, and it
 * will have lethal damage marked on it.* » Un nombre rangé sur l'instance serait donc le nombre que
 * la règle n'utilise pas, et `CardInstance` refuse déjà de porter des statistiques résolues par
 * couches (475-482, `PROJECT_GUIDELINES` §7.3) pour cette raison exacte.
 *
 * **C'est donc l'emplacement du futur `LayersResolver`**, pas un contournement en attendant : le
 * jour où il existe, il implémente cette interface et les modificateurs entrent par là sans qu'un
 * seul appelant du Cleanup change.
 *
 * <a id="il-existe"></a>
 * ## Il existe depuis le 2026-08-25, et la phrase ci-dessus a tenu mot pour mot
 *
 * `LayersResolver` (task-23, tranche 0) est la **seule** implémentation de moteur de cette
 * interface, et ni `Cleanup::outstandingBoardState()` ni `CombatProcess::totalMight()`/`assign()`
 * n'ont changé d'une ligne — c'était la prédiction, et c'est la recette de la tranche. Ce qui
 * était derrière l'interface s'est dédoublé : la question **de sortie** reste ici (« combien de
 * Might a cet objet »), la question **d'entrée** est partie dans `PrintedCharacteristics`
 * `#couche-zero` (« qu'est-ce que la carte imprime »), avec ses deux sources — le corpus
 * (`RiftboundPrintedCharacteristics`) et la map d'un scénario (`DeclaredCharacteristics`).
 *
 * L'interface **n'a pas déménagé dans `Game/Layers/`**, et c'est délibéré : elle est la question
 * que la 142.4.b pose au Cleanup, et deux lecteurs la nomment depuis leur propre dossier. Ce qui
 * la déplacerait serait un troisième lecteur qui ne soit ni le Cleanup ni le Combat, pas un
 * rangement.
 *
 * <a id="le-plateau-entre"></a>
 * ## Elle prend le PLATEAU depuis le 2026-08-25, et c'était inévitable
 *
 * La tranche 2 de la task-23 fait entrer les effets à durée (« *A unit gets +2 [M] this turn* »),
 * et le ⚖️ n°1 les range sur `Boardgame::$activeEffects` — parce qu'un effet « *units you control
 * here* » n'a pas **une** cible et que §7.3 refuse que l'instance porte ce qui se résout par
 * couches. La Might courante d'un objet dépend donc de l'état de la partie, et une signature qui ne
 * prendrait qu'une `CardInstance` ne pourrait plus y répondre.
 *
 * Le cadrage l'avait écrit avant la première ligne de code — « *le résolveur est une fonction pure
 * de (Boardgame, lecteur d'imprimés)* » —, donc ce n'est pas une reprise mais l'arrivée du second
 * argument annoncé. **Aucun lecteur n'a changé de rôle** : les quatre appels du dépôt avaient déjà
 * un `Boardgame` sous la main, le Cleanup parce qu'il en constate un, le Combat parce qu'il en
 * déroule un, la projection parce qu'elle en décrit un.
 *
 * <a id="frontiere"></a>
 * ## Ce que ça dit de la frontière `Game/` ↔ `Service/`
 *
 * L'interface vit ici, l'implémentation qui lit le corpus vit dehors — la dépendance pointe vers
 * l'intérieur, comme `MulliganCriterion` ou `PaymentPolicy`. C'est la même frontière que `CardCost`
 * `#source` (« que **coûte** cette carte » est une donnée imprimée que l'appelant résout), à une
 * différence près qui justifie l'interface plutôt qu'un paramètre : un coût se résout **une fois**,
 * au moment où un siège joue une carte, là où un Cleanup se produit à onze endroits du moteur et
 * n'a jamais d'appelant qui sache quoi lui passer.
 *
 * <a id="null"></a>
 * ## `null` veut dire « ce n'est pas une Unit », jamais « je ne sais pas »
 *
 * Une rune, un battlefield, un gear, une Legend n'ont pas de Might imprimé, et la 142.4.b ne parle
 * que des **Units** : rien d'autre ne peut porter de Lethal Damage. Une carte que le corpus ne
 * connaît pas rend donc `null` elle aussi, ce qui la met hors de portée du 323.4 — même stance que
 * `RiftboundTriggerDetector` `#introuvable` : ne pas savoir décrire un objet n'autorise pas à agir
 * dessus.
 *
 * <a id="hasTank"></a>
 * ## Elle gagne une SECONDE question depuis la task-54 (2026-08-31) — Tank et l'assignation
 *
 * ```
 * 467.2.c.   Starting with the Attacker, players must assign damage equal to the total Might of
 *            their Units to the opposing Units.
 * 815.1.b.   [Tank] is functionally short for "I must be assigned lethal damage before any other
 *            unit with the same controller as me that does not have [Tank]."
 * 815.1.c.2. If more than one unit with Tank is present with the same controller in Combat,
 *            damage may be assigned to any of them. Units without Tank are invalid assignments
 *            until all units with Tank have lethal damage assigned to them.
 * ```
 *
 * `CombatProcess::assign()` (467.2.c.3/c.4) répartissait ses cibles dans l'ordre du plateau, arbitraire
 * et documenté comme tel (`CombatProcess` `#ecarte`). Ce n'est plus tout à fait vrai : il doit
 * d'abord épuiser les porteurs de Tank d'un camp avant d'atteindre les autres, ce qui est une
 * question sur les objets à assigner et non sur leur Might — d'où une **seconde** méthode plutôt
 * qu'un paramètre de plus sur `of()`, qui reste la seule question de la 142.4.b.
 *
 * **Elle vit sur cette interface et pas sur une seconde**, pour la raison qui garde `Cleanup` et
 * `Combat` d'accord sur un seul résolveur : les deux questions naissent du même appareil (475-482,
 * `PrintedCharacteristics`, les accords continus), et les séparer en deux dépendances aurait ouvert
 * la possibilité qu'un appelant en tienne une à jour sans l'autre. `false` pour une carte que la
 * source ne connaît pas, même stance que `#null`.
 *
 * @see \App\Plugin\Riftbound\Game\Layers\LayersResolver           la seule implémentation de moteur
 * @see \App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics   ce qu'elle interroge (la couche 0)
 * @see \App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics  pour les chemins sans corpus
 * @see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics pour celui qui l'a
 * @see \App\Plugin\Riftbound\Game\Layers\AssignmentKeyword        815 — le vocabulaire de `hasTank()`
 * @see \App\Plugin\Riftbound\Game\Combat\CombatProcess            le seul appelant de `hasTank()`
 */
interface UnitMight
{
    /**
     * 142.4.b / 475-482 — le Might de cet objet, ou `null` si ce n'est pas une Unit (`#null`).
     *
     * @param Boardgame $game l'état d'où sortent les effets qui s'appliquent (`#le-plateau-entre`)
     */
    public function of(Boardgame $game, CardInstance $card): ?int;

    /**
     * 815 — cet objet a-t-il Tank ? (`#hasTank`), un booléen jamais un compte (815.2).
     *
     * @param Boardgame $game l'état d'où sortent les accords continus (`#hasTank`)
     */
    public function hasTank(Boardgame $game, CardInstance $card): bool;

    /**
     * 826 — cet objet a-t-il Backline ? Le jumeau inversé de `hasTank()` (task-148), un booléen
     * jamais un compte (826.5).
     *
     * @param Boardgame $game l'état d'où sortent les accords continus (`#hasTank`)
     */
    public function hasBackline(Boardgame $game, CardInstance $card): bool;

    /**
     * 807.2 / 809.2 / 814.2 — la VALEUR de ce mot-clef sur cet objet, toutes instances sommées, `0`
     * quand il ne le porte pas (task-164, `LayersResolver` `#la-valeur-dun-mot-clef`).
     */
    public function keywordValueOf(Boardgame $game, CardInstance $card, MightKeyword|AdditionalCostKeyword|TriggeredKeyword $keyword): int;

    /**
     * <a id="tout-degat-suffit"></a>
     * **142.4.c — une passive du siège `$seat` rend-elle LÉTAL tout dégât qu'il marque sur cette unité ?**
     * (`Elder Dragon`, task-193 : « *Any amount of your damage is enough to kill enemy units* »). Lue par
     * {@see LethalDamage} (142.4.b, 323.4) et par l'assignation de Combat (467.2.c.5) ; `false` pour une
     * unité que `$seat` contrôle — la passive parle d'unités ENNEMIES.
     */
    public function killedByAnyDamageOf(Boardgame $game, CardInstance $unit, int $seat): bool;

    /**
     * **815.1.c / 826.4 — le siège `$seat` ignore-t-il ce mot-clef d'assignation en assignant les dégâts de
     * Combat à ce Battlefield ?** (`Dune Surfer`, task-194, `LayersResolver` `#ignorer-a-lassignation`). Lue
     * par l'ordre d'assignation de Combat (467.2.c.6).
     */
    public function ignoresAssignmentKeyword(
        Boardgame $game,
        int $seat,
        int $battlefieldIndex,
        AssignmentKeyword $keyword,
    ): bool;
}
