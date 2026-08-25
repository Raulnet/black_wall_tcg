<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * Le Standard Move (144) tel qu'un **pas** le raconte — la couche mince entre l'identifiant
 * d'action et la règle, le pendant de `RiftboundAddAbilityAction` pour la 429.2.
 *
 * Elle n'ajoute **aucune règle** : elle traduit une Location écrite (`battlefield:1`) en
 * `PlayLocation`, appelle `StandardMove`, et emballe le résultat. Tout ce qui refuse est dans
 * `StandardMove` — cette classe ne refuse que ce que la règle ne connaît pas, une Location qui
 * n'existe dans aucun vocabulaire.
 *
 * <a id="un-pas"></a>
 * **Un Move est UN pas**, sans exception ni découpe, et c'est le critère de la task-02 appliqué au
 * cas le plus simple qu'il y ait : *un pas se termine là où une fenêtre d'opportunité s'ouvre*, et
 * la 446.3.c dit qu'un Move n'en ouvre aucune — « *Moving does not use the Chain, nor is it able to
 * be Reacted to.* » Le Cleanup de la 453 est **dans** ce pas, pas après lui : il ne demande rien à
 * personne (`Cleanup` `#ne-decide-rien`), et c'est lui qui posera la fenêtre suivante quand la
 * 323.13 fera commencer un Combat.
 *
 * <a id="plus-de-retenue"></a>
 * ## `assertMovable()` a été RETIRÉE le 2026-08-25 (task-37)
 *
 * Elle portait le seul `throw` de `RefusalCode::ListenerEventUnemitted` du dépôt — la contrepartie
 * du **cas 2** de `EventProducer` `#grain` : `Traveling Merchant` était jouable *parce que* son Move
 * était refusé, faute d'un émetteur pour `move_completed`. L'émetteur existe
 * (`GameEvent::MoveCompleted` `#le-cas-2`), donc il n'y a plus rien à retenir, et le code de refus
 * est parti avec son unique site.
 *
 * **La phrase « elle n'ajoute aucune règle » ci-dessus redevient vraie sans réserve**, ce qu'elle
 * n'était plus depuis le 2026-08-16 : cette classe ne lit plus le compilateur, donc plus aucun
 * artefact — sa dépendance a été retirée avec la méthode.
 */
final readonly class RiftboundMoveAction
{
    public function __construct(
        private StandardMove $move,
    ) {
    }

    /**
     * @throws TurnRuleViolationException
     */
    public function perform(Boardgame $board, int $seatIndex, string $instanceId, string $destination): TurnTaskOutcome
    {
        $phase = $board->currentPhase();
        $step = $board->currentStep();

        try {
            $location = PlayLocation::fromId($destination);
        } catch (\InvalidArgumentException) {
            throw new TurnRuleViolationException(
                sprintf('"%s" names no Location a Unit could Move to.', $destination),
                '355.2',
                RefusalCode::IllegalLocation,
            );
        }

        $moved = $this->move->perform($board, $seatIndex, $instanceId, $location);

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::moveActionId($instanceId, $destination),
            rule: '144',
            seatIndex: $seatIndex,
            phase: $phase,
            step: $step,
            detail: [
                'moved' => $moved,
                'destination' => $destination,
                // Servi à côté du reste parce qu'un journal doit pouvoir dire d'où l'unité vient
                // sans relire l'état d'avant — et l'état d'avant est précisément ce qu'un snapshot
                // ne porte plus une fois le pas écrit.
                'contested' => $this->contestedAfter($board, $location),
            ],
        );
    }

    /**
     * 450 — le Battlefield d'arrivée est-il Contested, et par qui ?
     *
     * `null` pour un retour à la Base (144.4.b), qui ne conteste rien : la 190.3.a ne parle que
     * d'un Battlefield.
     */
    private function contestedAfter(Boardgame $board, PlayLocation $location): ?int
    {
        if ($location->battlefieldIndex === null) {
            return null;
        }

        return $board->battlefieldAt($location->battlefieldIndex)->contestedBy();
    }
}
