<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Hide;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * Le **Hide** (421) tel qu'un **pas** le raconte — la couche mince entre l'identifiant d'action et
 * la règle, le pendant de {@see RiftboundMoveAction} pour la 421.
 *
 * Elle n'ajoute **aucune règle** : elle demande le coût au site unique ({@see RiftboundHideView}
 * `#le-cout-est-le-meme-pour-toutes`), appelle {@see Hide}, et emballe le résultat. Tout ce qui
 * refuse est dans la Game Action.
 *
 * <a id="le-cout-traverse"></a>
 * ## Le coût traverse, et c'est la frontière `Game/` ↔ `Service/GameSetup/`
 *
 * `Game/` ne lit aucun corpus (§7.3), or le coût d'un Hide peut être **écrit par une carte**
 * (`Swift Scout`, 002). Cette couche est donc la seule à pouvoir le chiffrer, et elle le demande à
 * la **même** méthode que l'offre — sans quoi un `hide:` énuméré à une Energy se paierait en Power
 * universel, ce que `#jamais-deux-listes` interdit ailleurs sur une liste et ici sur un nombre.
 *
 * <a id="un-pas"></a>
 * **Un Hide est UN pas**, et c'est la 811.1.c.2 en toutes lettres — « *Hiding a card does not open
 * a chain* ». Aucune fenêtre ne s'ouvre, donc le critère de découpe de
 * l'[ADR 0008](../../../../../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md) n'a rien à
 * couper ({@see Hide} `#un-pas`).
 */
final readonly class RiftboundHideAction
{
    public function __construct(
        private Hide $hide,
        private RiftboundHideView $view,
    ) {
    }

    /**
     * @throws TurnRuleViolationException
     */
    public function perform(
        Boardgame $board,
        int $seatIndex,
        string $instanceId,
        int $battlefieldIndex,
    ): TurnTaskOutcome {
        $phase = $board->currentPhase();
        $step = $board->currentStep();

        $hidden = $this->hide->perform(
            $board,
            $seatIndex,
            $instanceId,
            $battlefieldIndex,
            $this->view->costOf($board, $seatIndex),
        );

        $destination = PlayLocation::battlefield($battlefieldIndex)->id();

        return new TurnTaskOutcome(
            actionId: RiftboundTurnActions::hideActionId($instanceId, $destination),
            rule: '421',
            seatIndex: $seatIndex,
            phase: $phase,
            step: $step,
            detail: [
                'hidden' => $hidden->instanceId,
                'destination' => $destination,
                // 107.3.f — la ZONE est publique, la carte ne l'est pas. Le journal, lui, porte des
                // identifiants de cartes **déjà jouées** et suit la porte de l'écran qui le montre
                // (`.agent/database.md`), donc l'identifiant de corpus y voyage comme partout
                // ailleurs — ce que le payload de `projection` masque, c'est une autre question et
                // un autre site ({@see RiftboundBattlefieldView} `#la-facedown-zone`).
                'cardId' => $hidden->cardId,
            ],
        );
    }
}
