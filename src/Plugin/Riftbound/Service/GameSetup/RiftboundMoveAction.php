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
 */
final readonly class RiftboundMoveAction
{
    public function __construct(
        private StandardMove $move,
        private RiftboundEffectCompiler $compiler,
    ) {
    }

    /**
     * **144 / 453 — ce Move ferait-il mentir la carte qui bouge ?**
     *
     * <a id="avant-lappartenance"></a>
     * ## Le pendant exact d'`assertExecutable()` pour la 353
     *
     * Elle est appelée **avant** `assertLegal()`, et pour la raison que
     * `RiftboundDiscretionaryAction` `#deux-controles` donne déjà de l'autre côté : l'unité retenue
     * n'est pas dans la liste, donc l'appartenance la refuserait de toute façon — mais par
     * `ActionNotOffered`, qui ne dit que « elle n'y était pas ». Le joueur qui clique une unité
     * parfaitement prête mérite de savoir que c'est le **moteur** qui ne suit pas, et lequel de ses
     * faits n'est pas crié.
     *
     * C'est la contrepartie de la décision du 2026-08-16 (`EventProducer` `#grain`) : la carte est
     * jouable *parce que* ce refus existe. Sans lui, `Traveling Merchant` bougerait et sa capacité
     * ne partirait pas, en silence — exactement ce que `EffectCompilationRefusal::UnemittedEvent`
     * existe pour empêcher.
     *
     * **Une carte absente du plateau n'est pas refusée ici** : `StandardMove::perform()` a déjà son
     * refus pour ça (446.1, `CardNotOnBoard`), et en écrire un second ferait deux réponses à une
     * question.
     *
     * @throws TurnRuleViolationException
     */
    public function assertMovable(Boardgame $board, string $instanceId): void
    {
        $unit = $board->findCard($instanceId);
        if ($unit === null) {
            return;
        }

        $withheld = $this->compiler->standardMoveWithheldFor($unit->cardId);
        if ($withheld === null) {
            return;
        }

        throw new TurnRuleViolationException(
            sprintf(
                '"%s" cannot Move: its ability listens for "%s", which this engine never emits.',
                $unit->cardId,
                $withheld->event->value,
            ),
            $withheld->event->rule(),
            RefusalCode::ListenerEventUnemitted,
        );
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
