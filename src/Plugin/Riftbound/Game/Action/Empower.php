<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **441 — Empower**, la Game Action qui pose le statut Empowered sur un Game Object du Board.
 *
 * ```
 * 441.1.   Empowering is the act of rendering one or more Game Objects Empowered.
 * 441.1.a. Empowered is a binary state. A Game Object is Empowered or it isn't.
 * 441.1.b. An Empowered Game Object can not be Empowered.
 * 441.1.c. If a Game Object is instructed to be Empowered when it is already Empowered, nothing
 *          additional happens.
 * 441.2.a. When a Game Object becomes Empowered as a result of the Empower game action, that is an
 *          event that can similarly be referenced by game effects and abilities.
 * 441.3.   Empowering is a Limited Action.
 * 441.3.a. Players may only Empower Game Objects when directed to by Game Effects.
 * ```
 *
 * <a id="le-buff-rejoue"></a>
 * ## Le Buff de la task-23 rejoué, et la règle est plus explicite d'un cran
 *
 * `Buff::place()` a dû ARGUMENTER son booléen : la 426.1.c décrit un exemple (« *its ability will
 * not trigger* ») dont il fallait tirer que le cri suit le geste. Ici la règle donne les deux
 * moitiés séparément — la 441.1.c dit « *nothing additional happens* » et la 441.2.a fait de
 * **devenir** Empowered l'événement. Un cri inconditionnel ferait donc partir une capacité
 * « *When I become Empowered* » (828.1.d) sur un objet qui l'était déjà, c'est-à-dire dirait qu'il
 * est devenu ce qu'il était.
 *
 * D'où la forme de cette classe : elle rend un booléen, et **l'événement suit ce booléen**. C'est
 * le troisième geste de ce moteur dont le fait ne se produit pas à chaque fois qu'on le demande,
 * après `Buff::place()` (426.1.b.1) et `Buff::spend()` (702.2.b.1).
 *
 * <a id="pas-de-refus"></a>
 * ## Elle ne lève JAMAIS, et pour une raison de plus que le Buff
 *
 * `Buff::place()` ne refuse rien parce que la 426.2.a laisse un Game Effect buffer n'importe
 * quelle unité. Ici la 441.3.a dit exactement la même chose (« *only … when directed to by Game
 * Effects* ») **et** la 827.1.b.1 retire le seul contrôle qui resterait à faire : « *The source
 * game object is not a target of the Empower ability* » — il n'y a donc, pour la forme du
 * mot-clef, aucune désignation à vérifier. Le contrôle de zone est fait par l'appelant
 * (`EffectExecutor` `#ignorees`), comme pour toutes les autres Game Actions.
 *
 * **Aucune contrepartie de la 702.2.b.2 non plus** : rien dans la 441 ne borne l'Empower aux
 * objets qu'on contrôle, et l'inventer refuserait des cartes que le règlement autorise.
 *
 * <a id="qui-empower"></a>
 * ## Le siège est celui qui EXÉCUTE, jamais le contrôleur de l'objet
 *
 * 441.3.a : « *Players may only Empower Game Objects when directed to by Game Effects* » — c'est
 * donc le contrôleur de l'item qui résout, ce que `EffectExecutor::execute()` reçoit et transmet.
 * C'est la stance de `Buff` `#qui-buffe`, et elle décide de ce qu'un « *when **you** empower* »
 * entendrait le jour où une carte en écrira un.
 *
 * <a id="pas-encore-atteinte"></a>
 * ## Écrite et INATTEIGNABLE depuis le corpus, mesuré avant d'écrire
 *
 * Les **67** cartes du corpus dont un nœud porte `effectId: empower` sont toutes refusées **plus
 * tôt** — 54 par la restriction d'usage de leur capacité activée (`activated:use_restriction`,
 * 377.2.b), les 13 autres par un mot-clef, un déclencheur ou un nœud. Le refus
 * `unsupported_effect: empower` vaut donc **zéro** avant cette tranche comme après, et aucune
 * carte n'entre.
 *
 * C'est le quatrième « écrit et inatteignable » de ce dossier après `discard` (task-19, 7b),
 * `buff` (task-23, tranche 3) et `spend_buff` (task-26), et il est **daté** : ce qui l'ouvrira est
 * la tranche 2, qui lit la restriction d'usage que `[Empower]` porte intrinsèquement (827.1.c.1).
 *
 * @see \App\Plugin\Riftbound\Game\CardInstance::empower()   l'état, et ce que son retour dit
 * @see \App\Plugin\Riftbound\Game\Trigger\GameEvent::BecameEmpowered  le cri, et sa condition
 */
final readonly class Empower
{
    /**
     * <a id="sous-permission"></a>
     * **441.1.c.1** — « *Some effects may grant a Game Object permission to be Empowered multiple
     * times. Such an effect ignores this restriction.* » La borne est lue ici, jamais par l'objet
     * (`PermissionGrants` `#la-borne`) : la stance de `Buff` `#plusieurs`. Sans lecteur (un test
     * qui construit l'action nue), elle vaut 1 et la 441.1.b est la phrase d'avant.
     */
    public function __construct(
        private ?PermissionGrants $grants = null,
    ) {
    }

    /**
     * **441.1** — poser le statut, puis crier **si** on l'a posé (`#le-buff-rejoue`).
     *
     * L'événement part **après**, comme celui d'un Buff (426) et d'une défausse (422.1.b), et à
     * l'inverse de celui d'une mort (808.1.d.2) : rien dans la 441 ne demande d'annoncer avant, et
     * l'objet ne bouge pas — il n'y a donc aucune note à prendre au sens de la 808.1.d.3, d'où un
     * `GameEvent::BecameEmpowered` qui ne regarde pas en arrière.
     *
     * @param int $seatIndex le siège qui **exécute** l'action (`#qui-empower`)
     *
     * @return bool `true` si le statut a été posé, `false` si l'objet le portait déjà — l'issue
     *              que la 441.1.c décrit, et qui n'annonce rien
     */
    public function perform(Boardgame $game, int $seatIndex, CardInstance $object): bool
    {
        if (!$object->empower($this->grants?->empowermentBound($game, $object) ?? 1)) {
            return false;
        }

        // 441.2.a — l'événement porte l'objet qui vient de le devenir, pour la raison de tous les
        // autres : un déclenchement qui dit « *When I become Empowered* » (828.1.d) a besoin de
        // savoir lequel (383.4.a, `EmittedEvent` `#a-quoi`).
        $game->emit(new EmittedEvent(GameEvent::BecameEmpowered, $seatIndex, $object->instanceId));

        return true;
    }
}
