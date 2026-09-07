<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\ActivationRecycle;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;

/**
 * **La question qu'un COÛT DE RECYCLAGE pose** (416.3, 416.6) — quelles cartes du Trash du
 * contrôleur sont désignables pour payer sa capacité activée, et combien il en reste à désigner.
 *
 * Le TROISIÈME énumérateur du genre `choice` à décrire des cartes, après {@see
 * RiftboundDiscardChoice} (la main, 422.1.a) et {@see RiftboundPredictChoice} (le dessus du Main
 * Deck, 436.1) — et le premier dont la zone soit **publique** :
 *
 * | | 422.1.a — la défausse | 436.1 — la prédiction | **416.6 — le coût** |
 * |---|---|---|---|
 * | la zone | la main (108.7) | le dessus du deck (108.2.a) | le **Trash** (108.2.d) |
 * | privée ? | oui | oui | **non** — rien n'est masqué |
 * | quand | pendant une résolution (340.1) | idem | **avant** : l'item est Pending (329) |
 * | ce que la réponse fait | la carte part au Trash | elle part sous le deck | elle part sous le deck |
 *
 * <a id="pourquoi-un-troisieme"></a>
 * ## Pourquoi un troisième énumérateur et pas un paramètre du premier
 *
 * C'est le `stage` qui dit quel énumérateur répond ({@see SuspensionStage} `#deux-axes`), et les
 * trois prédicats de zone sont **mutuellement exclusifs** : une question porte sur une zone et une
 * seule. Ajouter une zone à `RiftboundDiscardChoice` aurait fait de `asksForACardInHand()` une
 * question à poser au plateau au lieu d'une propriété de l'arrêt — c'est-à-dire exactement ce que
 * ces prédicats existent pour éviter.
 *
 * <a id="la-contrainte-se-recompile"></a>
 * ## La contrainte est RECOMPILÉE, et le Trash est balayé par le lecteur des cibles
 *
 * Ce que le plateau porte est le seul morceau qu'aucun calcul ne retrouve — l'item qui attend, le
 * siège, et combien de désignations restent dues. La **population**, elle, se recompile : une
 * compilation est une fonction pure d'un `cardId` et d'un rang de capacité, donc la recalculer rend
 * la même réponse (`RiftboundDiscardChoice` `#recompile`).
 *
 * Le balayage passe par {@see RiftboundTargetView::legalFor()}, qui sait déjà lire une zone hors
 * Board depuis la task-88. **Ce n'est pas un ciblage pour autant** — la 416.6 écrit « *does not
 * target the recycled cards* » — et rien de ce qui est désigné ici n'entre dans la table de la
 * 355.15 : ce qui est réemployé est le **balayage**, jamais la table. C'est `#jamais-deux-listes`
 * posé sur une population plutôt que sur une liste.
 *
 * <a id="lordre-du-trash"></a>
 * **L'ordre servi est celui de la ZONE**, et il ne dit rien : le Trash n'est pas empilé pour la
 * 416.6, qui laisse le choix entier au joueur. C'est ce qui le distingue de la prédiction, dont
 * l'ordre EST la question (la carte du dessus d'abord).
 */
final readonly class RiftboundTrashChoice
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundTargetView $targets,
        private RiftboundChoiceActions $actions,
    ) {
    }

    /**
     * **416.6** — ce que le siège attendu doit désigner dans son Trash, ou `null` quand rien
     * n'attend.
     *
     * Trois façons de rendre `null`, et aucune n'est une erreur : aucun arrêt n'est ouvert, il l'est
     * mais toutes les désignations sont faites (c'est alors le moteur qui referme), ou l'arrêt
     * ouvert n'est pas celui-ci. La quatrième que l'on attendrait — « le Trash est trop court » —
     * n'existe pas : la 416.3 l'a écartée de l'offre avant que l'item soit déclaré
     * ({@see RiftboundActivations} `#completable`).
     *
     * @return array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForACardInTheTrash()) {
            return null;
        }

        $recycle = $this->recycleOf($board, $suspended);

        if ($recycle === null) {
            return null;
        }

        $candidates = $this->targets->legalFor($board, $suspended->seatIndex, $recycle->requirement);

        return [
            'suspended' => $suspended,
            'actions' => $this->actions->forHand($suspended->stepIndex, $candidates),
        ];
    }

    /**
     * **403.1.a / 416.6 — le coût de recyclage que l'item suspendu porte**, recompilé
     * (`#la-contrainte-se-recompile`).
     *
     * `null` dit « cet item n'a pas de coût de recyclage », ce qui ne peut arriver que si le corpus
     * a bougé sous la partie — la même compilation a autorisé la déclaration quelques pas plus tôt.
     * L'appelant se tait alors plutôt que de lever : une attente sans candidate se lit à
     * `awaiting`, et lever ici tuerait une partie pour un artefact réécrit.
     */
    private function recycleOf(Boardgame $board, SuspendedResolution $suspended): ?ActivationRecycle
    {
        $item = $board->chain()->oldestPending();

        if ($item === null || $item->sourceAbilityIndex === null) {
            return null;
        }

        $source = $board->findCard($suspended->instanceId);

        if ($source === null) {
            return null;
        }

        foreach ($this->effects->activations($source->cardId, $source->instanceId) as $activation) {
            if ($activation->abilityIndex === $item->sourceAbilityIndex) {
                return $activation->costs->recycle;
            }
        }

        return null;
    }
}
