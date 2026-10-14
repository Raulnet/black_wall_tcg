<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * Les **genres** d'action que la Main Phase ouvre (411.1) — le vocabulaire dans lequel une
 * politique raisonne, et le seul.
 *
 * <a id="pourquoi-pas-le-prefixe"></a>
 * ## Pourquoi ce n'est pas le préfixe de l'identifiant
 *
 * `RiftboundTurnActions` porte déjà `play:`, `move:`, `add:` et `pass`, et une politique pourrait
 * les découper elle-même. Elle ne doit pas, pour deux raisons qui tiennent toutes deux à des
 * frontières que ce dépôt garde ailleurs :
 *
 * - **`Game/` ne connaît pas `Service/`.** Un identifiant d'action est du transport — c'est ce que
 *   le navigateur rejoue — et le découper ici ferait de `Game/Decision/` un second lecteur du
 *   format, qui divergerait au premier préfixe ajouté. `MainPhaseViewFactory` est l'unique
 *   traducteur, exactement comme `MulliganViewFactory` l'est pour la 117 ;
 * - **le genre est ce qu'une politique ordonne**, pas l'identifiant. `FirstPlayThenFirstMovePolicy`
 *   déclare son ordre comme une **liste de ces valeurs** ; écrit en préfixes, ce même ordre se
 *   lirait comme une convention d'écriture plutôt que comme la décision qu'il est.
 *
 * Chaque valeur cite la règle qui l'ouvre, comme partout ici.
 */
enum MainPhaseActionKind: string
{
    /** 305 — ne rien faire, et finir la phase. La seule qui n'ait pas de carte. */
    case Pass = 'pass';

    /** 430.2 / 164.2 — activer une capacité `[Add]` d'une carte du plateau. */
    case Add = 'add';

    /**
     * L'**ANNULATION** d'un `[Add]` que ce siège vient de faire — `add:ready:` (430.1) et
     * `add:takeback:` (164.2.b).
     *
     * <a id="pourquoi-pas-add"></a>
     * ## Pourquoi ce n'est pas un `Add`, alors que l'identifiant en porte le préfixe
     *
     * Les deux ne sont pas le même geste vu dans deux sens : un `[Add]` **produit** une ressource,
     * une annulation **reprend** ce qu'on vient de produire, et elle n'est possible que tant que
     * rien ne l'a dépensé — la 430.1 et la 164.2.b le refusent nommément sinon
     * (`AddAbilities::readyBack()`). Ce n'est donc pas une action de jeu mais une **correction de
     * geste**, l'affordance qu'un joueur qui a mal cliqué doit trouver.
     *
     * Le distinguer est ce qui empêche une politique qui note d'osciller : reprendre sa propre
     * rune n'est un coup dans aucune partie, et c'est la découverte de la task-31 — le score la
     * choisissait, puis le moteur la refusait, et le siège rejouait la même
     * ({@see MainPhaseView::candidates()} `#pas-une-annulation`).
     *
     * **Aucune politique existante ne change de comportement** : `FirstPlayThenFirstMovePolicy`
     * n'ordonne que `Play` et `Move`, et l'offre du moteur n'a pas bougé d'une entrée — seule sa
     * **traduction** en vocabulaire de décision distingue désormais les deux.
     */
    case Undo = 'undo';

    /** 353 — jouer une carte de la main. */
    case Play = 'play';

    /** 144 — le Standard Move d'une unité vers une Location. */
    case Move = 'move';

    /**
     * 144.3 — le Standard Move SIMULTANÉ de plusieurs unités vers une même Location (task-232).
     *
     * <a id="le-cpu-ne-le-choisit-pas"></a>
     * **Aucune politique ne le nomme, et c'est l'aveu de la task-232 (ADR 0065)** : les ordres de
     * `OrderedMainPhasePolicy` et de `FirstPlayThenFirstMovePolicy` ne nomment que `Move`, et
     * {@see MainPhaseView::candidates()} le retire de ce qu'un scoreur classe — la stance de `Hide`
     * (`#aucune-politique-ne-la-nomme`). Un siège CPU déplace donc ses unités une par une ; quand grouper vaut la
     * peine (une taxe payée une fois, `Seraphine, Inspiring`) est une décision du plan et des simulations, pas de ce
     * mécanisme. L'offre le porte, le journal le consigne dans ses `alternatives`, un humain y accède par
     * `POST /action`.
     */
    case MoveGroup = 'move_group';

    /**
     * 377 / 381 — activer une capacité d'une carte du Board, qui pose son propre item (402.1).
     *
     * **Distincte d'`Add`, et c'est une frontière de règle et non de vocabulaire** : la 430.2 fait
     * résoudre une capacité `[Add]` **hors** de la Chain et sans qu'aucune fenêtre ne s'ouvre,
     * celle-ci y pose un Pending Item et ouvre la fenêtre de la 407.4. Une politique qui les
     * confondrait prendrait pour un remplissage de Rune Pool un geste que l'adversaire peut
     * contrer.
     */
    case Activate = 'activate';

    /**
     * <a id="hide"></a>
     * 422 / 811.1.b — **cacher** une carte face cachée à un Battlefield qu'on contrôle.
     *
     * **Distincte de `Play`, et c'est la règle qui le dit** : la 811.1.c.1 écrit « *Hide is not a
     * subset of Play* ». Aucun Chain Item n'est posé (811.1.c.2), aucun `card_played` n'est crié
     * (420.4.a), donc une politique qui la confondrait avec un acte de jeu compterait un coup que
     * l'adversaire ne peut pas contrer pour un coup qu'il peut contrer.
     *
     * <a id="aucune-politique-ne-la-nomme"></a>
     * ## ⚠️ AUCUNE politique ne la nomme, et l'aveu est publié plutôt que caché
     *
     * Les trois ordres de `OrderedMainPhasePolicy` n'énumèrent que `Play`, `Activate` et `Move`, et
     * {@see MainPhaseView::candidates()} la **retire** de ce qu'un scoreur classe. Un siège CPU ne
     * cache donc **jamais** — c'est le mécanisme qui est livré, la décision étant un produit du plan
     * de jeu et des simulations
     * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
     *
     * **Ce n'est pas une omission mais un refus mesuré** : aucune `ActionFeature` ne lit quoi que ce
     * soit d'un Hide — pas de coût imprimé (163.1, le coût vient de la RÈGLE), pas d'objet sur le
     * Board (106), pas de Might (142.4.b) —, donc la noter la classerait sur un vecteur **nul**,
     * c'est-à-dire par l'ordre de l'offre. Ce serait `first_*` déguisé sur un geste qu'aucune mesure
     * ne justifie, exactement ce que `MainPhaseView` `#pas-une-annulation` refuse pour l'annulation.
     *
     * **L'offre, elle, n'a rien perdu** : `hide:` est énuméré, le journal le consigne dans ses
     * `alternatives` — donc « il n'avait rien à cacher » se distingue après coup de « il a choisi de
     * ne pas » —, et un joueur humain y accède par `POST /action`.
     */
    case Hide = 'hide';
}
