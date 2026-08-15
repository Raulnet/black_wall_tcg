<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;

/**
 * La règle 117 répondue par une machine : montrer au profil du siège ce qu'un joueur verrait, et
 * appliquer ce qu'il répond.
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
 *
 * <a id="profil-recu"></a>
 * **Elle ne résout plus le profil, elle le reçoit** (task-07). Le ⚖️ fait d'un `behaviour` un
 * profil complet, dont quatre genres sur cinq n'ont rien à voir avec la 117 : le résoudre ici
 * obligerait chaque autre genre d'attente à le re-résoudre pour son compte, et deux résolutions du
 * même siège dans le même pas pourraient un jour ne pas rendre le même plan
 * (`ResolvedSeatProfile` `#ensemble`). `RiftboundAdvanceSession` le résout **une fois** par pas et
 * le distribue — c'est aussi ce qui a fait tomber le refus `SeatCannotDecide` d'ici à là-bas, là
 * où la question « ce siège peut-il décider ? » est posée pour les cinq genres et pas pour un.
 */
final readonly class RiftboundCpuMulligan
{
    public function __construct(
        private MulliganViewFactory $views,
        private RiftboundDeckCompositionBuilder $compositions,
        private PerformMulligan $mulligan,
        private RiftboundMulliganActions $actions,
    ) {
    }

    public function decide(Boardgame $board, int $seat, ResolvedSeatProfile $profile, Deck $deck): CpuMulliganStep
    {
        $view = $this->views->build($board, $seat, $this->compositions->build($deck), $board->firstPlayerIndex());
        $handSize = $board->player($seat)->hand->count();
        $decision = $profile->mulligan->decide($view);

        return new CpuMulliganStep(
            outcome: $this->mulligan->apply($board, $seat, $decision),
            actionId: $this->actions->idFor($decision->handIndices),
            // `$profile->mulligan->name()`, jamais le `behaviour` : le siège dit ce qu'on lui a
            // **demandé** (`deck_plan`), ceci dit ce qui a **décidé** — donc
            // `unplayable_first_turn` quand le plan manquait. C'est le seul endroit où le repli de
            // `deck_plan` devient visible.
            decidedBy: $profile->mulligan->name(),
            handSize: $handSize,
            // Les alternatives de la main d'**avant** (`CpuMulliganStep` `#alternatives`), donc
            // énumérées ici, où cette main est encore intacte.
            alternatives: $this->actions->forHandSize($handSize),
            // Et ceci dit sous QUELLE VERSION du plan, ce que le nom du critère ne porte pas
            // (`CpuMulliganStep` `#plan`). Vide quand le repli a joué.
            plan: $profile->planDetail(),
        );
    }
}
