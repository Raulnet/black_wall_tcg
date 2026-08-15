<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;

/**
 * La règle 117 répondue par une machine : résoudre la politique du siège, lui montrer ce qu'un
 * joueur verrait, appliquer ce qu'elle répond.
 *
 * **La politique lit une `MulliganView`, jamais le plateau**, et c'est la même vue que le
 * simulateur construit. Le masquage n'a donc pas deux définitions — celle-ci ne serait pas relue
 * par les tests d'information, et l'IA finirait par voir l'ordre d'un deck sans que rien ne le
 * dise.
 *
 * Extrait de la boucle d'avance le jour où celle-ci a cessé d'être une boucle : un pas d'avance
 * peut désormais être une tâche du tour aussi bien qu'une décision de mulligan, et mêler les deux
 * dans une même classe aurait donné neuf dépendances à un service qui n'en orchestre que trois
 * gestes.
 */
final readonly class RiftboundCpuMulligan
{
    public function __construct(
        private RiftboundSeatPolicyResolver $policies,
        private MulliganViewFactory $views,
        private RiftboundDeckCompositionBuilder $compositions,
        private PerformMulligan $mulligan,
        private RiftboundMulliganActions $actions,
    ) {
    }

    /**
     * **Un siège incapable de décider laisse la partie en attente plutôt que de décider mal.**
     * Un siège CPU sans comportement est refusé dès la création, et un siège sans deck ne peut pas
     * décrire sa propre main ; inventer un défaut à leur place produirait une partie mesurée dont
     * personne ne pourrait nommer la stratégie. L'attente se voit, un défaut non.
     *
     * @throws SessionActionRefusedException
     */
    public function decide(Boardgame $board, int $seat, ?string $behaviour, ?Deck $deck): CpuMulliganStep
    {
        if ($behaviour === null || $deck === null) {
            throw new SessionActionRefusedException(
                sprintf('Seat %d cannot decide: it has %s.', $seat, $behaviour === null ? 'no behaviour' : 'no deck'),
                '117',
                RefusalCode::SeatCannotDecide->value,
            );
        }

        $resolved = $this->policies->resolve(
            $behaviour,
            $deck,
            $seat,
            onThePlay: $seat === $board->firstPlayerIndex(),
        );

        $view = $this->views->build($board, $seat, $this->compositions->build($deck), $board->firstPlayerIndex());
        $handSize = $board->player($seat)->hand->count();
        $decision = $resolved->policy->decide($view);

        return new CpuMulliganStep(
            outcome: $this->mulligan->apply($board, $seat, $decision),
            actionId: $this->actions->idFor($decision->handIndices),
            // `$resolved->policy->name()`, jamais `$behaviour` : le siège dit ce qu'on lui a
            // **demandé** (`deck_plan`), ceci dit ce qui a **décidé** — donc
            // `unplayable_first_turn` quand le plan manquait. C'est le seul endroit où le repli de
            // `deck_plan` devient visible.
            decidedBy: $resolved->policy->name(),
            handSize: $handSize,
            // Et ceci dit sous QUELLE VERSION du plan, ce que le nom du critère ne porte pas
            // (`CpuMulliganStep` `#plan`). Vide quand le repli a joué.
            plan: $resolved->planDetail(),
        );
    }
}
