<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\Effect\CreatedToken;

/**
 * <a id="le-jeton-et-sa-copie"></a>
 * **370.1.b / 371 — « *Once each turn, if you would play a token unit while I'm at a battlefield, you may play
 * that token and an additional copy of it instead* »** (`Zilean, Time Mage`, unl-086-219, task-209).
 *
 * ```
 * 370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
 * 371.1.   These Replacement Effects may only be applied to the specified number of events each turn.
 * 371.2.a. When an event the Replacement Effect could apply to occurs, the player who controls the
 *          Replacement Effect may choose to apply it to the event.
 * 371.2.b. If they do not, it has not been applied this turn.
 * 374.     A Replacement Effect's controller is the player that controls the source …
 * ```
 *
 * Un Replacement d'ÉVÉNEMENT au site de création d'un jeton (440, `CreateToken` `#le-site-de-creation`) : la
 * création qualifiante — un jeton UNIT du contrôleur de la source — est remplacée par elle-même plus
 * `$additionalCopies` jetons identiques, à la même case (355.2.b ne s'y applique pas : la case est celle de
 * l'événement remplacé). Rien n'est stocké de la capacité : la carte est relue à chaque création (363) ; ce qui
 * est stocké est l'application, au registre du tour (371.1, `TurnLedger` `#les-capacites-utilisees`, schéma
 * 1.94), et la décision du contrôleur (371.2.a, `ReplacementChoices`, sous `ReplacementSite::TokenCreation`).
 *
 * @see \App\Plugin\Riftbound\Service\GameSetup\TokenCopyReplacementShape le seul lecteur
 */
final readonly class TokenCopyReplacement
{
    /** 371.1 — un Replacement sans « *once/N times each turn* » s'applique à chaque événement qualifiant. */
    public const UNLIMITED = PHP_INT_MAX;

    /**
     * @param int  $abilityIndex                le rang de la capacité dans le Rules Text — la clef du registre
     * @param int  $additionalCopies            370.1.b — combien de jetons de PLUS la création remplacée pose
     * @param int  $usesPerTurn                 371.1 — « *once each turn* » vaut 1
     * @param bool $requiresSourceAtBattlefield « *while I'm at a battlefield* » — relu à l'événement (370.1.c)
     */
    public function __construct(
        public int $abilityIndex,
        public int $additionalCopies,
        public int $usesPerTurn,
        public bool $requiresSourceAtBattlefield,
        /**
         * <a id="un-autre-jeton"></a>
         * 370.1.b (task-213, `Heimerdinger, Academy Instructor` : « *you may play a 3 [M] Mech unit token to that same
         * location instead* ») — le jeton qui REMPLACE celui de l'événement, à la même case : son nom (le tag en tête du
         * descripteur, 187) et sa Might imprimée. `null` pour la forme des copies (`Zilean`).
         */
        public ?string $insteadName = null,
        public ?int $insteadMight = null,
        /** Le même jeton, résolu en identité par le lecteur du corpus ; `null` tant qu'il ne l'a pas été. */
        public ?CreatedToken $insteadToken = null,
    ) {
        if (($additionalCopies < 1 && $insteadName === null) || $usesPerTurn < 1) {
            throw new \LogicException('Rule 370.1.b: a token creation replacement replaces it with at least one token, at least once a turn.');
        }
    }

    /** `#un-autre-jeton` — la même capacité, son jeton de remplacement résolu. */
    public function withInsteadToken(CreatedToken $token): self
    {
        return new self(
            $this->abilityIndex,
            $this->additionalCopies,
            $this->usesPerTurn,
            $this->requiresSourceAtBattlefield,
            $this->insteadName,
            $this->insteadMight,
            $token,
        );
    }
}
