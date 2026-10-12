<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * **371.2.a — le point d'interception rencontre un Replacement OPTIONNEL sans décision** (task-160).
 *
 * Ce n'est ni une erreur ni un refus de règle : c'est l'ARRÊT du pas. Le moteur ne répond jamais
 * « oui » à la place du joueur (371.2.a : le contrôleur choisit au moment de l'événement), donc le
 * pas en cours est abandonné — son plateau n'est jamais écrit — et la session repart de l'état
 * d'avant le pas avec la question posée ({@see ReplacementChoices} `#rejouer-le-pas`). Levée par
 * {@see \App\Plugin\Riftbound\Game\Action\Kill::isReplaced()} — et, depuis la task-209, par
 * {@see \App\Plugin\Riftbound\Game\Action\CreateToken} `#le-site-de-creation` — et attrapée aux deux seuls points
 * d'entrée d'un pas : `RiftboundAdvanceSession::advance()` et `RiftboundApplySessionAction::apply()`.
 */
final class ReplacementChoiceRequired extends \RuntimeException
{
    public function __construct(
        public readonly string $instanceId,
        public readonly int $seatIndex,
        /** 371.2.a — le coût du Replacement optionnel ; `null` sur une question d'ORDRE (372). */
        public readonly ?ReplacementCost $cost,
        public readonly ?string $sourceInstanceId,
        /**
         * **372 (task-175) — les Replacements parmi lesquels le contrôleur de l'objet choisit celui qui
         * s'applique**, par leur clef ({@see ApplicableDeathReplacement::key()}) ; vide sur la question
         * oui/non d'un seul Replacement optionnel.
         *
         * @var list<string>
         */
        public readonly array $options = [],
        /** 371.2.a (task-209) — l'événement qui attend sa décision ({@see ReplacementSite} `#deux-sites`). */
        public readonly ReplacementSite $site = ReplacementSite::Death,
    ) {
        parent::__construct(sprintf(
            $site === ReplacementSite::AppliedCost
                ? 'Rule 204.4.c: seat %d decides whether to pay the applied cost of the move "%s".'
                : ($site->servesNoCost()
                ? 'Rule 371.2.a: seat %d decides whether a replacement applies to the '
                    .($site === ReplacementSite::TokenCreation ? 'creation' : 'entry').' of "%s".'
                : ($options === []
                ? 'Rule 371.2.a: seat %d decides whether a replacement applies to the death of "%s".'
                : 'Rule 372: seat %d decides which replacement applies to the death of "%s".')),
            $seatIndex,
            $instanceId,
        ));
    }
}
