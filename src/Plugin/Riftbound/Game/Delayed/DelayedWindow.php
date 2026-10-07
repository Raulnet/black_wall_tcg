<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Delayed;

/**
 * **390 — la fenêtre d'applicabilité d'une capacité retardée**, en vocabulaire fermé.
 *
 * ```
 * 390.     Delayed Abilities are a type of Ability that specifies a window of applicability during
 *          which they are active.
 * 317.2.c. Insert "3d. All "this turn" effects expire simultaneously."
 * ```
 *
 <a id="deux-valeurs"></a>
 * ## DEUX valeurs depuis la task-90, et le filtre cesse d'être une tautologie
 *
 * 17 des 19 nœuds `delayed` du corpus écrivent `scope: this_turn` ; les deux autres n'écrivent
 * **rien** (`Fizz, Trickster`, `Astral Heron`), ce qui est une fenêtre non dite et non une fenêtre
 * de plus — elle est refusée par son nom (`delayed:scope:none`) plutôt que rangée ici.
 *
 * La seconde vient d'une écriture NICHÉE (390.2) : « *at the start of your **next** Main Phase* »
 * (`Iascylla`, unl-050-219) est la seule fenêtre du corpus qui **traverse un tour**, donc la seule
 * que la 317.2.c ne doit PAS refermer. `Boardgame::expireDelayedAbilities()` gagne son filtre au
 * même commit — « une comparaison à une énumération d'une seule valeur serait une tautologie »
 * cesse d'être vrai à la seconde valeur, ce que le ⚖️ n°1 de la task-86 annonçait.
 *
 * **⚠️ AUCUNE CARTE NE L'INSCRIT AUJOURD'HUI, et c'est mesuré** : `Iascylla` est refusée un cran
 * plus loin (`delayed:applied:suspends:optional` — son effet est un « *you may* », et un arrêt de
 * résolution est clefé par l'instance de l'item suspendu, qu'une capacité retardée n'a pas). La
 * valeur est écrite ici plutôt qu'attendue parce que la version du schéma monte de toute façon à
 * la 1.39 : la porter séparément aurait coûté une 1.40 pour une carte.
 *
 * **`from()` LÈVE sur une valeur inconnue**, la stance de `SuspensionStage::from()` : une fenêtre
 * qu'un moteur plus récent sait tenir ne doit pas se relire comme celle du tour.
 */
enum DelayedWindow: string
{
    /** 317.2.c — elle tombe au 3d du ménage de fin de tour, avec les effets « *this turn* ». */
    case ThisTurn = 'this_turn';

    /**
     * 390.2 — elle dure jusqu'au `main_phase_started` du contrôleur qui SUIT sa pose, donc elle
     * **traverse** la 317.2.c. Rien ne l'expire à part son propre départ : le quantificateur est
     * `first`, donc l'entrée quitte le plateau en partant.
     */
    case UntilNextMainPhase = 'until_next_main_phase';

    /**
     * <a id="tant-quelle-reste-bannie"></a>
     * **390.5.a / 390.5.c.1 — une capacité retardée LIÉE dure tant que l'objet qu'elle vise reste
     * dans la zone où sa capacité génératrice l'a mis** (task-185, schéma 1.82, `Ashe, Focused` :
     * « *Choose a card revealed this way and banish it. When they hold, return it to their hand (even
     * if I'm no longer on the board)* ») — ici le Bannissement, la seule zone qu'une capacité liée du
     * corpus atteigne. Ni la 317.2.c ni un tour ne la ferment : l'entrée tombe quand son objet n'est
     * plus banni (relu au détecteur, `RiftboundTriggerDetector` `#la-fenetre-liee`) ou en partant
     * (`first`).
     */
    case WhileTargetBanished = 'while_target_banished';

    /**
     * <a id="jusqua-son-usage"></a>
     * **390.4 — « *your NEXT card costs [2][A][A] less* »** (task-195, schéma 1.86, `Astral Heron`) : une
     * passive retardée dont la carte n'écrit AUCUNE borne de temps, seulement son usage. Ni la 317.2.c ni un
     * tour ne la ferment ; elle tombe quand la carte qu'elle remise est jouée (`first`, consommée par
     * `CostResolver` `#consommer-une-fenetre`). La grammaire l'écrit `scope: null`, et seule la forme d'une
     * passive de COÛT consommée par la première carte la reçoit (`DelayedAbilityShape` `#sans-borne`).
     */
    case UntilConsumed = 'until_consumed';
}
